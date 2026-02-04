<?php
// session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add Licence
        if (isset($_POST['btn_ajouter'])) {
            $code_licence = uniqid('LIC_');
            $formule = htmlspecialchars($_POST['sai_formule']);
            $prix_licence = htmlspecialchars($_POST['sai_prix_licence'] ?? '0');
            $date_preavis = !empty($_POST['sai_date_preavis']) ? $_POST['sai_date_preavis'] : null;
            $date_debut = !empty($_POST['sai_date_debut']) ? $_POST['sai_date_debut'] : null;
            $date_fin = !empty($_POST['sai_date_fin']) ? $_POST['sai_date_fin'] : null;
            $duree = htmlspecialchars($_POST['sai_duree']);
            $utilisateur_id = htmlspecialchars($_POST['sai_utilisateur_id']);
            $etat_licence = htmlspecialchars($_POST['sai_etat_licence']);

            // Validate inputs
            if (empty($formule) || empty($prix_licence) || empty($utilisateur_id) || empty($etat_licence)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }
            if (!is_numeric($prix_licence) || $prix_licence < 0) {
                throw new Exception('Le prix de la licence doit être un nombre positif.');
            }
            if ($date_debut && $date_fin && $date_debut > $date_fin) {
                throw new Exception('La date de début doit être antérieure à la date de fin.');
            }

            // Insert new licence
            $stmt = $con->prepare('INSERT INTO licences (code_licence, formule, prix_licence, date_preavis, date_debut, date_fin, duree, utilisateur_id, etat_licence) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$code_licence, $formule, $prix_licence, $date_preavis, $date_debut, $date_fin, $duree, $utilisateur_id, $etat_licence]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout licence', 'Licences', "Licence ajoutée: $code_licence", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Licence ajoutée avec succès.';

        }

        // Update Licence
        if (isset($_POST['btn_modifier'])) {
            $code_licence = $_POST['code_licence'];
            $formule = htmlspecialchars($_POST['sai_formule']);
            $prix_licence = htmlspecialchars($_POST['sai_prix_licence'] ?? '0');
            $date_preavis = !empty($_POST['sai_date_preavis']) ? $_POST['sai_date_preavis'] : null;
            $date_debut = !empty($_POST['sai_date_debut']) ? $_POST['sai_date_debut'] : null;
            $date_fin = !empty($_POST['sai_date_fin']) ? $_POST['sai_date_fin'] : null;
            $duree = htmlspecialchars($_POST['sai_duree']);
            $utilisateur_id = htmlspecialchars($_POST['sai_utilisateur_id']);
            $etat_licence = htmlspecialchars($_POST['sai_etat_licence']);

            // Validate inputs
            if (empty($formule) || empty($prix_licence) || empty($utilisateur_id) || empty($etat_licence)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }
            if (!is_numeric($prix_licence) || $prix_licence < 0) {
                throw new Exception('Le prix de la licence doit être un nombre positif.');
            }
            if ($date_debut && $date_fin && $date_debut > $date_fin) {
                throw new Exception('La date de début doit être antérieure à la date de fin.');
            }

            // Update licence
            $stmt = $con->prepare('UPDATE licences SET formule = ?, prix_licence = ?, date_preavis = ?, date_debut = ?, date_fin = ?, duree = ?, utilisateur_id = ?, etat_licence = ? WHERE code_licence = ?');
            $stmt->execute([$formule, $prix_licence, $date_preavis, $date_debut, $date_fin, $duree, $utilisateur_id, $etat_licence, $code_licence]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Modification licence', 'Licences', "Licence modifiée: $code_licence", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Licence modifiée avec succès.';

        }

        // Delete Licence
        if (isset($_POST['btn_supprimer'])) {
            $code_licence = $_POST['code_licence'];
            $stmt = $con->prepare('DELETE FROM licences WHERE code_licence = ?');
            $stmt->execute([$code_licence]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression licence', 'Licences', "Licence supprimée: $code_licence", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Licence supprimée avec succès.';

        }

        // Search Licence
        if (isset($_POST['btn_rechercher'])) {
            $search_code = $_POST['sai_rechercher'] ?? '';
            if (!empty($search_code)) {
                $stmt = $con->prepare('SELECT * FROM licences WHERE code_licence = ?');
                $stmt->execute([$search_code]);
                $edit_licence = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$edit_licence) {
                    $error = 'Aucune licence trouvée avec ce code.';
                }
            } else {
                $error = 'Veuillez sélectionner un code de licence pour la recherche.';
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch all licences for search dropdown
$stmt = $con->prepare('SELECT code_licence, formule FROM licences ORDER BY formule');
$stmt->execute();
$liste_licences = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all users for utilisateur_id dropdown
$stmt = $con->prepare('SELECT utilisateur_id, nom_prenom FROM utilisateurs ORDER BY nom_prenom');
$stmt->execute();
$liste_utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Initialize form values
$code_licence = $edit_licence['code_licence'] ?? '';
$formule = $edit_licence['formule'] ?? '';
$prix_licence = $edit_licence['prix_licence'] ?? '0';
$date_preavis = $edit_licence['date_preavis'] ?? '';
$date_debut = $edit_licence['date_debut'] ?? '';
$date_fin = $edit_licence['date_fin'] ?? '';
$duree = $edit_licence['duree'] ?? '';
$utilisateur_id = $edit_licence['utilisateur_id'] ?? '';
$etat_licence = $edit_licence['etat_licence'] ?? '';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Enregistrement des licences</title>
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
            border-color: rgba(27, 31, 36, 0.15);
        }

        .github-btn-danger {
            background-color: #cf222e;
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn-danger:hover {
            background-color: #dc3545;
            border-color: rgba(27, 31, 36, 0.15);
        }

        .github-btn-outline {
            background-color: transparent;
            color: var(--light-text);
            border: 1px solid var(--light-border);
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn-outline:hover {
            background-color: var(--light-hover);
            border-color: var(--light-text);
        }

        .github-content::-webkit-scrollbar {
            width: 8px;
        }

        .github-content::-webkit-scrollbar-track {
            background: transparent;
        }

        .github-content::-webkit-scrollbar-thumb {
            background-color: var(--light-border);
            border-radius: 4px;
        }

        .github-content::-webkit-scrollbar-thumb:hover {
            background-color: var(--light-text-secondary);
        }

        @media (max-width: 991.98px) {
            .github-main {
                margin-left: 0;
            }
            .github-card {
                width: 100%;
                max-width: 100%;
            }
        }

        /* Hide buttons based on role */
        <?php if (!empty($_SESSION['role']) && $_SESSION['role'] != 'Administrateur' && $_SESSION['role'] != 'Superviseur'): ?>
            #ajouter, #modifier, #supprimer { display: none; }
        <?php endif; ?>
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Enregistrement des licences</h4>
                <div></div>
            </div>

            <?php if (isset($message)): ?>
                <div class="alert alert-success text-center"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger text-center"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Search Section -->
            <div class="github-card mb-4">
                <h5 class="github-card-title mb-4">Recherche de licence</h5>
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label for="sai_rechercher" class="form-label">Rechercher par code</label>
                            <select name="sai_rechercher" id="sai_rechercher" class="selectpicker form-control" data-live-search="true" data-width="100%">
                                <option value="">=== Faites votre choix ===</option>
                                <?php foreach ($liste_licences as $licence): ?>
                                    <option value="<?php echo htmlspecialchars($licence['code_licence']); ?>" <?php echo ($code_licence === $licence['code_licence']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($licence['code_licence'] . ' - ' . $licence['formule']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" name="btn_rechercher" class="btn github-btn w-100">
                            <i class="bi bi-search me-2"></i>Rechercher
                        </button>
                    </div>
                </form>
            </div>

            <!-- Licence Form -->
            <div class="github-card">
                <div class="d-flex align-items-center mb-4">
                    <div class="bg-light border rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 100px; height: 100px;">
                        <i class="bi bi-shield-lock fs-1 text-muted"></i>
                    </div>
                    <h5 class="github-card-title mb-0"><?php echo isset($edit_licence) ? 'Modifier Licence' : 'Ajouter Licence'; ?></h5>
                </div>
                <form method="POST">
                    <?php if (isset($edit_licence)): ?>
                        <input type="hidden" name="code_licence" value="<?php echo htmlspecialchars($edit_licence['code_licence']); ?>">
                    <?php endif; ?>
                    
                    <div class="row g-3">
                        <!-- Colonne 1 -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="sai_formule" class="form-label">Formule</label>
                                <input type="text" class="form-control" id="sai_formule" name="sai_formule" value="<?php echo htmlspecialchars($formule); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="sai_prix_licence" class="form-label">Prix de la licence</label>
                                <input type="number" class="form-control" id="sai_prix_licence" name="sai_prix_licence" value="<?php echo htmlspecialchars($prix_licence); ?>" step="0.01" required>
                            </div>
                            <div class="form-group">
                                <label for="sai_date_preavis" class="form-label">Date de préavis</label>
                                <input type="date" class="form-control" id="sai_date_preavis" name="sai_date_preavis" value="<?php echo htmlspecialchars($date_preavis); ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_date_debut" class="form-label">Date de début</label>
                                <input type="date" class="form-control" id="sai_date_debut" name="sai_date_debut" value="<?php echo htmlspecialchars($date_debut); ?>">
                            </div>
                        </div>
                        
                        <!-- Colonne 2 -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="sai_date_fin" class="form-label">Date de fin</label>
                                <input type="date" class="form-control" id="sai_date_fin" name="sai_date_fin" value="<?php echo htmlspecialchars($date_fin); ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_duree" class="form-label">Durée (ex: 12 mois)</label>
                                <input type="text" class="form-control" id="sai_duree" name="sai_duree" value="<?php echo htmlspecialchars($duree); ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_utilisateur_id" class="form-label">Utilisateur</label>
                                <select name="sai_utilisateur_id" id="sai_utilisateur_id" class="form-control" required>
                                    <option value="">=== Faites votre choix ===</option>
                                    <?php foreach ($liste_utilisateurs as $user): ?>
                                        <option value="<?php echo htmlspecialchars($user['utilisateur_id']); ?>" <?php echo ($utilisateur_id === $user['utilisateur_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($user['nom_prenom']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="sai_etat_licence" class="form-label">État de la licence</label>
                                <select name="sai_etat_licence" id="sai_etat_licence" class="form-control" required>
                                    <option value="">=== Faites votre choix ===</option>
                                    <option value="Active" <?php echo $etat_licence === 'Active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="Expirée" <?php echo $etat_licence === 'Expirée' ? 'selected' : ''; ?>>Expirée</option>
                                    <option value="Suspendue" <?php echo $etat_licence === 'Suspendue' ? 'selected' : ''; ?>>Suspendue</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Buttons -->
                    <div class="d-flex justify-content-center gap-2 mt-4">
                        <button id="ajouter" class="btn github-btn" name="btn_ajouter" <?php echo isset($edit_licence) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-check-circle me-1"></i>Ajouter
                        </button>
                        <button id="modifier" class="btn github-btn" name="btn_modifier" <?php echo !isset($edit_licence) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-pencil me-1"></i>Modifier
                        </button>
                        <button id="supprimer" class="btn github-btn-danger" name="btn_supprimer" <?php echo !isset($edit_licence) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-trash me-1"></i>Supprimer
                        </button>
                        <?php if (isset($edit_licence)): ?>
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