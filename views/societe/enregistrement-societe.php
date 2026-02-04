<?php
//session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add Société
        if (isset($_POST['btn_ajouter'])) {
            $code_societe = uniqid('SOC_');
            $nom_societe = htmlspecialchars($_POST['sai_nom_societe']);
            $sigle_societe = htmlspecialchars($_POST['sai_sigle_societe']);
            $type_societe = htmlspecialchars($_POST['sai_type_societe']);
            $etat_societe = htmlspecialchars($_POST['sai_etat_societe']);
            $logo = null;
            $type_logo = !empty($_FILES['sai_logo']['name']) ? $_FILES['sai_logo']['type'] : null;

            // Handle logo upload
            if (!empty($_FILES['sai_logo']['name'])) {
                $logo = file_get_contents($_FILES['sai_logo']['tmp_name']);
            }

            // Validate inputs
            if (empty($nom_societe) || empty($type_societe) || empty($etat_societe)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }

            // Check for unique code
            $stmt = $con->prepare('SELECT COUNT(*) FROM societes WHERE code_societe = ?');
            $stmt->execute([$code_societe]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Code société déjà utilisé.');
            }

            // Insert new société
            $stmt = $con->prepare('INSERT INTO societes (code_societe, nom_societe, sigle_societe, type_societe, logo_societe, type_logo, etat_societe) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$code_societe, $nom_societe, $sigle_societe, $type_societe, $logo, $type_logo, $etat_societe]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout société', 'Sociétés', "Société ajoutée: $code_societe", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Société ajoutée avec succès.';
        }

        // Update Société
        if (isset($_POST['btn_modifier'])) {
            $code_societe = $_POST['code'];
            $nom_societe = htmlspecialchars($_POST['sai_nom_societe']);
            $sigle_societe = htmlspecialchars($_POST['sai_sigle_societe']);
            $type_societe = htmlspecialchars($_POST['sai_type_societe']);
            $etat_societe = htmlspecialchars($_POST['sai_etat_societe']);
            $logo = null;
            $type_logo = !empty($_FILES['sai_logo']['name']) ? $_FILES['sai_logo']['type'] : null;

            if (!empty($_FILES['sai_logo']['name'])) {
                $logo = file_get_contents($_FILES['sai_logo']['tmp_name']);
            }

            if (empty($nom_societe) || empty($type_societe) || empty($etat_societe)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }

            $sql = 'UPDATE societes SET nom_societe = ?, sigle_societe = ?, type_societe = ?, etat_societe = ?';
            $params = [$nom_societe, $sigle_societe, $type_societe, $etat_societe];
            if ($logo) {
                $sql .= ', logo_societe = ?, type_logo = ?';
                $params[] = $logo;
                $params[] = $type_logo;
            }
            $sql .= ' WHERE code_societe = ?';
            $params[] = $code_societe;

            $stmt = $con->prepare($sql);
            $stmt->execute($params);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Modification société', 'Sociétés', "Société modifiée: $code_societe", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Société modifiée avec succès.';
        }

        // Delete Société
        if (isset($_POST['btn_supprimer'])) {
            $code_societe = $_POST['code'];
            $stmt = $con->prepare('DELETE FROM societes WHERE code_societe = ?');
            $stmt->execute([$code_societe]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression société', 'Sociétés', "Société supprimée: $code_societe", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Société supprimée avec succès.';
        }

        // Search Société
        if (isset($_POST['btn_rechercher'])) {
            $search_titre = $_POST['sai_rechercher'] ?? '';
            if (!empty($search_titre)) {
                $stmt = $con->prepare('SELECT * FROM societes WHERE code_societe = ?');
                $stmt->execute([$search_titre]);
                $edit_societe = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$edit_societe) {
                    $error = 'Aucune société trouvée avec ce nom.';
                }
            } else {
                $error = 'Veuillez sélectionner un nom pour la recherche.';
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch all societes for search dropdown
$stmt = $con->prepare('SELECT code_societe, nom_societe FROM societes ORDER BY nom_societe');
$stmt->execute();
$liste_societes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Initialize form values
$code = $edit_societe['code_societe'] ?? '';
$nom_societe = $edit_societe['nom_societe'] ?? '';
$sigle_societe = $edit_societe['sigle_societe'] ?? '';
$type_societe = $edit_societe['type_societe'] ?? '';
$etat_societe = $edit_societe['etat_societe'] ?? '';
$logo = $edit_societe['logo_societe'] ?? '';
$type_logo = $edit_societe['type_logo'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Enregistrement des sociétés</title>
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
        .user-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--light-border);
            margin-bottom: 16px;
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
                <h4 class="mb-0">Enregistrement des sociétés</h4>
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
                <h5 class="github-card-title mb-4">Recherche de société</h5>
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label for="sai_rechercher" class="form-label">Rechercher par nom</label>
                            <select name="sai_rechercher" id="sai_rechercher" class="selectpicker form-control" data-live-search="true" data-width="100%">
                                <option value="">=== Faites votre choix ===</option>
                                <?php foreach ($liste_societes as $societe): ?>
                                    <option value="<?php echo htmlspecialchars($societe['code_societe']); ?>" <?php echo ($nom_societe === $societe['nom_societe']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($societe['code_societe']).' | '.htmlspecialchars($societe['nom_societe']); ?>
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
            <!-- Société Form -->
            <div class="github-card">
                <div class="d-flex align-items-center mb-4">
                    <img src="<?php echo isset($edit_societe) && $edit_societe['logo_societe'] ? 'data:' . htmlspecialchars($edit_societe['type_logo']) . ';base64,' . base64_encode($edit_societe['logo_societe']) : 'https://via.placeholder.com/100'; ?>" alt="Logo société" class="user-photo me-3">
                    <h5 class="github-card-title mb-0"><?php echo isset($edit_societe) ? 'Modifier Société' : 'Ajouter Société'; ?></h5>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <?php if (isset($edit_societe)): ?>
                        <input type="hidden" name="code" value="<?php echo htmlspecialchars($edit_societe['code_societe']); ?>">
                    <?php endif; ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="sai_nom_societe" class="form-label">Nom société</label>
                                <input type="text" class="form-control" id="sai_nom_societe" name="sai_nom_societe" value="<?php echo htmlspecialchars($nom_societe); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="sai_sigle_societe" class="form-label">Sigle société</label>
                                <input type="text" class="form-control" id="sai_sigle_societe" name="sai_sigle_societe" value="<?php echo htmlspecialchars($sigle_societe); ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="sai_type_societe" class="form-label">Type société</label>
                                <select name="sai_type_societe" id="sai_type_societe" class="form-control" required>
                                    <option value="">=== Faites votre choix ===</option>
                                    <option value="Ecole" <?php echo $type_societe == 'Ecole' ? 'selected' : ''; ?>>Ecole</option>
                                    <option value="Entreprise" <?php echo $type_societe == 'Entreprise' ? 'selected' : ''; ?>>Entreprise</option>
                                    <option value="Association" <?php echo $type_societe == 'Association' ? 'selected' : ''; ?>>Association</option>
                                    <option value="ONG" <?php echo $type_societe == 'ONG' ? 'selected' : ''; ?>>ONG</option>
                                    <option value="Autres" <?php echo $type_societe == 'Autres' ? 'selected' : ''; ?>>Autres</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="sai_etat_societe" class="form-label">État société</label>
                                <select name="sai_etat_societe" id="sai_etat_societe" class="form-control" required>
                                    <option value="">=== Faites votre choix ===</option>
                                    <option value="Actif" <?php echo $etat_societe == 'Actif' ? 'selected' : ''; ?>>Actif</option>
                                    <option value="Inactif" <?php echo $etat_societe == 'Inactif' ? 'selected' : ''; ?>>Inactif</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="sai_logo" class="form-label">Logo société</label>
                                <input type="file" class="form-control" id="sai_logo" name="sai_logo" accept="image/*">
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-center gap-2 mt-4">
                        <button id="ajouter" class="btn github-btn" name="btn_ajouter" <?php echo isset($edit_societe) ? 'style="display:none;"' : ''; ?>>
                            Ajouter
                        </button>
                        <button id="modifier" class="btn github-btn" name="btn_modifier" <?php echo !isset($edit_societe) ? 'style="display:none;"' : ''; ?>>
                            Modifier
                        </button>
                        <button id="supprimer" class="btn github-btn-danger" name="btn_supprimer" <?php echo !isset($edit_societe) ? 'style="display:none;"' : ''; ?>>
                            Supprimer
                        </button>
                        <?php if (isset($edit_societe)): ?>
                            <a href="" class="btn github-btn-outline">
                                Annuler
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>