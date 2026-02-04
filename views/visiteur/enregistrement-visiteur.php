<?php
// session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add Visiteur
        if (isset($_POST['btn_ajouter'])) {
            $reference = htmlspecialchars($_POST['sai_reference']);
            $etat_connexion = htmlspecialchars($_POST['sai_etat_connexion']);
            $date_connexion = $_POST['sai_date_connexion'] ?: null;
            $heure_connexion = $_POST['sai_heure_connexion'] ?: null;
            $date_deconnexion = $_POST['sai_date_deconnexion'] ?: null;
            $heure_deconnexion = $_POST['sai_heure_deconnexion'] ?: null;
            $duree_date = htmlspecialchars($_POST['sai_duree_date'] ?: '');
            $duree_heure = htmlspecialchars($_POST['sai_duree_heure'] ?: '');

            // Validation
            if (empty($reference) || empty($etat_connexion)) {
                throw new Exception('Utilisateur et état sont obligatoires.');
            }

            // Vérifier que l'utilisateur existe
            $stmt = $con->prepare('SELECT COUNT(*) FROM utilisateurs WHERE utilisateur_id = ?');
            $stmt->execute([$reference]);
            if ($stmt->fetchColumn() == 0) {
                throw new Exception('Cet utilisateur n\'existe pas.');
            }

            // Insérer
            $stmt = $con->prepare('INSERT INTO visiteurs (
                reference, etat_connexion, date_connexion, heure_connexion,
                date_deconnexion, heure_deconnexion, duree_date, duree_heure
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $reference, $etat_connexion, $date_connexion, $heure_connexion,
                $date_deconnexion, $heure_deconnexion, $duree_date, $duree_heure
            ]);

            $id = $con->lastInsertId();

            // Audit
            $stmt = $con->prepare('SELECT nom_prenom FROM utilisateurs WHERE utilisateur_id = ?');
            $stmt->execute([$reference]);
            $nom = $stmt->fetchColumn() ?: 'Inconnu';

            $details = "Ajout visiteur ID $id | $nom | État: $etat_connexion";
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout visiteur', 'Visiteurs', $details, date('Y-m-d H:i:s'), 'Succès']);

            $message = 'Visiteur ajouté avec succès.';

        }

        // Update Visiteur
        if (isset($_POST['btn_modifier'])) {
            $id = $_POST['visiteur_id'];
            $reference = htmlspecialchars($_POST['sai_reference']);
            $etat_connexion = htmlspecialchars($_POST['sai_etat_connexion']);
            $date_connexion = $_POST['sai_date_connexion'] ?: null;
            $heure_connexion = $_POST['sai_heure_connexion'] ?: null;
            $date_deconnexion = $_POST['sai_date_deconnexion'] ?: null;
            $heure_deconnexion = $_POST['sai_heure_deconnexion'] ?: null;
            $duree_date = htmlspecialchars($_POST['sai_duree_date'] ?: '');
            $duree_heure = htmlspecialchars($_POST['sai_duree_heure'] ?: '');

            if (empty($reference) || empty($etat_connexion)) {
                throw new Exception('Utilisateur et état sont obligatoires.');
            }

            $stmt = $con->prepare('SELECT COUNT(*) FROM utilisateurs WHERE utilisateur_id = ?');
            $stmt->execute([$reference]);
            if ($stmt->fetchColumn() == 0) {
                throw new Exception('Cet utilisateur n\'existe pas.');
            }

            $stmt = $con->prepare('UPDATE visiteurs SET
                reference = ?, etat_connexion = ?, date_connexion = ?, heure_connexion = ?,
                date_deconnexion = ?, heure_deconnexion = ?, duree_date = ?, duree_heure = ?
                WHERE id = ?');
            $stmt->execute([
                $reference, $etat_connexion, $date_connexion, $heure_connexion,
                $date_deconnexion, $heure_deconnexion, $duree_date, $duree_heure, $id
            ]);

            $stmt = $con->prepare('SELECT nom_prenom FROM utilisateurs WHERE utilisateur_id = ?');
            $stmt->execute([$reference]);
            $nom = $stmt->fetchColumn() ?: 'Inconnu';

            $details = "Modif visiteur ID $id | $nom | État: $etat_connexion";
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Modification visiteur', 'Visiteurs', $details, date('Y-m-d H:i:s'), 'Succès']);

            $message = 'Visiteur modifié avec succès.';
        }

        // Delete Visiteur
        if (isset($_POST['btn_supprimer'])) {
            $id = $_POST['visiteur_id'];
            $stmt = $con->prepare('DELETE FROM visiteurs WHERE id = ?');
            $stmt->execute([$id]);

            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression visiteur', 'Visiteurs', "Suppr: ID $id", date('Y-m-d H:i:s'), 'Succès']);

            $message = 'Visiteur supprimé avec succès.';

        }

        // Search Visiteur
        if (isset($_POST['btn_rechercher'])) {
            $search_id = $_POST['sai_rechercher'] ?? '';
            if (!empty($search_id)) {
                $stmt = $con->prepare('SELECT v.*, u.nom_prenom FROM visiteurs v LEFT JOIN utilisateurs u ON v.reference = u.utilisateur_id WHERE v.id = ?');
                $stmt->execute([$search_id]);
                $edit_visiteur = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$edit_visiteur) {
                    $error = 'Aucun visiteur trouvé avec cet ID.';
                }
            } else {
                $error = 'Veuillez entrer un ID pour la recherche.';
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Liste des visiteurs pour recherche
$stmt = $con->prepare('SELECT id, reference FROM visiteurs ORDER BY id DESC');
$stmt->execute();
$liste_visiteurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Liste des utilisateurs
$stmt = $con->prepare('SELECT utilisateur_id, nom_prenom FROM utilisateurs ORDER BY nom_prenom');
$stmt->execute();
$liste_utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Valeurs du formulaire
$reference = $edit_visiteur['reference'] ?? '';
$etat_connexion = $edit_visiteur['etat_connexion'] ?? '';
$date_connexion = $edit_visiteur['date_connexion'] ?? '';
$heure_connexion = $edit_visiteur['heure_connexion'] ?? '';
$date_deconnexion = $edit_visiteur['date_deconnexion'] ?? '';
$heure_deconnexion = $edit_visiteur['heure_deconnexion'] ?? '';
$duree_date = $edit_visiteur['duree_date'] ?? '';
$duree_heure = $edit_visiteur['duree_heure'] ?? '';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Enregistrement des Visiteurs</title>
    <?php include 'config/content.php'; ?>
    
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <style>
        :root {
            --light-bg: #f5f5f5;
            --light-border: #e0e0e0;
            --light-blue: #0366d6;
            --light-text: #24292e;
            --light-green: #28a745;
            --light-hover: #f6f8fa;
            --light-text-secondary: #6a737d;
            --light-card-bg: #ffffff;
        }

        .github-main {
            margin-left: 280px;
            padding: 0;
            background-color: var(--light-bg);
            flex: 1;
            display: flex;
            flex-direction: column;
            height: 100vh;
            overflow: hidden;
        }

        .github-content {
            padding: 24px;
            overflow-y: auto;
            margin-top: 70px;
            height: calc(100vh - 70px);
        }

        .github-header {
            padding-bottom: 16px;
            border-bottom: 1px solid var(--light-border);
            margin-bottom: 24px;
        }

        .github-card {
            background-color: var(--light-card-bg);
            border: 1px solid var(--light-border);
            border-radius: 8px;
            padding: 20px;
            width: 100%;
            max-width: 100%;
            transition: all 0.2s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .github-card:hover {
            border-color: var(--light-blue);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .github-card-title {
            font-size: 16px;
            font-weight: 500;
            margin-bottom: 8px;
            color: var(--light-text);
        }

        .github-btn {
            background-color: var(--light-green);
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn:hover {
            background-color: #2ea043;
        }

        .github-btn-danger {
            background-color: #cf222e;
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
        }

        .github-btn-danger:hover {
            background-color: #dc3545;
        }

        .github-btn-outline {
            background-color: transparent;
            color: var(--light-text);
            border: 1px solid var(--light-border);
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
        }

        .github-btn-outline:hover {
            background-color: var(--light-hover);
            border-color: var(--light-text);
        }

        .user-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--light-border);
            margin-bottom: 16px;
        }

        @media (max-width: 991.98px) {
            .github-main { margin-left: 0; }
            .github-card { width: 100%; max-width: 100%; }
        }

        <?php if (!in_array($_SESSION['role'] ?? '', ['Administrateur', 'Superviseur'])): ?>
            #ajouter, #modifier, #supprimer { display: none; }
        <?php endif; ?>
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Enregistrement des Visiteurs</h4>
            </div>

            <?php if (isset($message)): ?>
                <div class="alert alert-success text-center"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger text-center"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Search Section -->
            <div class="github-card mb-4">
                <h5 class="github-card-title mb-4">Recherche de visiteur</h5>
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label for="sai_rechercher" class="form-label">Rechercher par ID</label>
                            <select name="sai_rechercher" id="sai_rechercher" class="selectpicker form-control" data-live-search="true" data-width="100%">
                                <option value="">=== Faites votre choix ===</option>
                                <?php foreach ($liste_visiteurs as $v): ?>
                                    <option value="<?php echo $v['id']; ?>" <?php echo ($edit_visiteur['id'] ?? '') == $v['id'] ? 'selected' : ''; ?>>
                                        ID <?php echo $v['id']; ?> - <?php echo htmlspecialchars($v['reference']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" name="btn_rechercher" class="btn github-btn w-100">
                            Rechercher
                        </button>
                    </div>
                </form>
            </div>

            <!-- Visiteur Form -->
            <div class="github-card">
                <div class="d-flex align-items-center mb-4">
                    <h5 class="github-card-title mb-0"><?php echo isset($edit_visiteur) ? 'Modifier Visiteur' : 'Ajouter Visiteur'; ?></h5>
                </div>
                <form method="POST">
                    <?php if (isset($edit_visiteur)): ?>
                        <input type="hidden" name="visiteur_id" value="<?php echo $edit_visiteur['id']; ?>">
                    <?php endif; ?>

                    <div class="row g-3">
                        <!-- Colonne 1 -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="sai_reference" class="form-label">Utilisateur <span class="text-danger">*</span></label>
                                <select name="sai_reference" id="sai_reference" class="form-control" required>
                                    <option value="">=== Choisir ===</option>
                                    <?php foreach ($liste_utilisateurs as $user): ?>
                                        <option value="<?php echo $user['utilisateur_id']; ?>" <?php echo $reference === $user['utilisateur_id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($user['nom_prenom']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="sai_etat_connexion" class="form-label">État <span class="text-danger">*</span></label>
                                <select name="sai_etat_connexion" id="sai_etat_connexion" class="form-control" required>
                                    <option value="">=== Choisir ===</option>
                                    <option value="Connecté" <?php echo $etat_connexion === 'Connecté' ? 'selected' : ''; ?>>Connecté</option>
                                    <option value="Déconnecté" <?php echo $etat_connexion === 'Déconnecté' ? 'selected' : ''; ?>>Déconnecté</option>
                                    <option value="En attente" <?php echo $etat_connexion === 'En attente' ? 'selected' : ''; ?>>En attente</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="sai_date_connexion" class="form-label">Date Connexion</label>
                                <input type="date" class="form-control" id="sai_date_connexion" name="sai_date_connexion" value="<?php echo $date_connexion; ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_heure_connexion" class="form-label">Heure Connexion</label>
                                <input type="time" class="form-control" id="sai_heure_connexion" name="sai_heure_connexion" value="<?php echo $heure_connexion; ?>">
                            </div>
                        </div>

                        <!-- Colonne 2 -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="sai_date_deconnexion" class="form-label">Date Déconnexion</label>
                                <input type="date" class="form-control" id="sai_date_deconnexion" name="sai_date_deconnexion" value="<?php echo $date_deconnexion; ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_heure_deconnexion" class="form-label">Heure Déconnexion</label>
                                <input type="time" class="form-control" id="sai_heure_deconnexion" name="sai_heure_deconnexion" value="<?php echo $heure_deconnexion; ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_duree_date" class="form-label">Durée (jours)</label>
                                <input type="text" class="form-control" id="sai_duree_date" name="sai_duree_date" placeholder="ex: 2 jours" value="<?php echo htmlspecialchars($duree_date); ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_duree_heure" class="form-label">Durée (heures)</label>
                                <input type="text" class="form-control" id="sai_duree_heure" name="sai_duree_heure" placeholder="ex: 03:45:12" value="<?php echo htmlspecialchars($duree_heure); ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Buttons -->
                    <div class="d-flex justify-content-center gap-2 mt-4">
                        <button id="ajouter" class="btn github-btn" name="btn_ajouter" <?php echo isset($edit_visiteur) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-check-circle me-1"></i>Ajouter
                        </button>
                        <button id="modifier" class="btn github-btn" name="btn_modifier" <?php echo !isset($edit_visiteur) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-pencil me-1"></i>Modifier
                        </button>
                        <button id="supprimer" class="btn github-btn-danger" name="btn_supprimer" <?php echo !isset($edit_visiteur) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-trash me-1"></i>Supprimer
                        </button>
                        <?php if (isset($edit_visiteur)): ?>
                            <a href="" class="btn github-btn-outline">
                               <i class="bi bi-x-circle me-1"></i>Annuler
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </main>

    
</body>
</html>