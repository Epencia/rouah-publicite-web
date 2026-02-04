<?php
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add Audit
        if (isset($_POST['btn_ajouter'])) {
            $action = trim($_POST['sai_action']);
            $module = trim($_POST['sai_module']);
            $details = trim($_POST['sai_details']);
            $etat_audit = $_POST['sai_etat'];

            if (empty($action) || empty($module) || empty($etat_audit)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }

            $date_action = date('Y-m-d H:i:s');
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], $action, $module, $details, $date_action, $etat_audit]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout audit', 'Audits', "Ajout d'un audit: $action", date('Y-m-d H:i:s'), 'Succès']);

            $message = 'Audit ajouté avec succès.';
        }

        // Update Audit
        if (isset($_POST['btn_modifier'])) {
            $id_audit = $_POST['id_audit'];
            $action = trim($_POST['sai_action']);
            $module = trim($_POST['sai_module']);
            $details = trim($_POST['sai_details']);
            $etat_audit = $_POST['sai_etat'];

            if (empty($action) || empty($module) || empty($etat_audit)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }

            $stmt = $con->prepare('UPDATE audits SET action = ?, module = ?, details = ?, etat_audit = ? WHERE id_audit = ?');
            $stmt->execute([$action, $module, $details, $etat_audit, $id_audit]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Modification audit', 'Audits', "Modification de l'audit ID: $id_audit", date('Y-m-d H:i:s'), 'Succès']);

            $message = 'Audit modifié avec succès.';
        }

        // Delete Audit
        if (isset($_POST['btn_supprimer'])) {
            $id_audit = $_POST['id_audit'];
            $stmt = $con->prepare('DELETE FROM audits WHERE id_audit = ?');
            $stmt->execute([$id_audit]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression audit', 'Audits', "Suppression de l'audit ID: $id_audit", date('Y-m-d H:i:s'), 'Succès']);

            $message = 'Audit supprimé avec succès.';
        }

        // Search Audit
        if (isset($_POST['btn_rechercher'])) {
            $search_action = trim($_POST['sai_rechercher']);
            if (!empty($search_action)) {
                $stmt = $con->prepare('SELECT audits.*, utilisateurs.nom_prenom FROM audits LEFT JOIN utilisateurs ON audits.utilisateur_id = utilisateurs.utilisateur_id WHERE audits.action = ? ORDER BY date_action DESC LIMIT 1');
                $stmt->execute([$search_action]);
                $edit_audit = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$edit_audit) {
                    $error = 'Aucun audit trouvé avec cette action.';
                }
            } else {
                $error = 'Veuillez sélectionner une action.';
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch all actions for dropdown
$stmt = $con->prepare('SELECT DISTINCT action FROM audits ORDER BY action');
$stmt->execute();
$liste_actions = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Initialize form values
$id_audit = $edit_audit['id_audit'] ?? '';
$utilisateur_id = $edit_audit['utilisateur_id'] ?? '';
$nom_prenom = $edit_audit['nom_prenom'] ?? '';
$action = $edit_audit['action'] ?? '';
$module = $edit_audit['module'] ?? '';
$details = $edit_audit['details'] ?? '';
$date_action = $edit_audit['date_action'] ?? '';
$etat_audit = $edit_audit['etat_audit'] ?? '';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Enregistrement des audits</title>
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

        .github-content::-webkit-scrollbar {
            width: 8px;
        }

        .github-content::-webkit-scrollbar-thumb {
            background-color: var(--light-border);
            border-radius: 4px;
        }

        @media (max-width: 991.98px) {
            .github-main { margin-left: 0; }
        }

        /* Hide buttons for non-authorized roles */
        <?php if ($_SESSION['role'] !== 'Administrateur' && $_SESSION['role'] !== 'Superviseur'): ?>
            #ajouter, #modifier, #supprimer { display: none; }
        <?php endif; ?>
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Enregistrement des audits</h4>
            </div>

            <?php if (isset($message)): ?>
                <div class="alert alert-success text-center"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger text-center"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Search Section -->
            <div class="github-card mb-4">
                <h5 class="github-card-title mb-4">Recherche d'audit</h5>
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label for="sai_rechercher" class="form-label">Rechercher par action</label>
                            <select name="sai_rechercher" id="sai_rechercher" class="selectpicker form-control" data-live-search="true" data-width="100%">
                                <option value="">=== Faites votre choix ===</option>
                                <?php foreach ($liste_actions as $act): ?>
                                    <option value="<?php echo htmlspecialchars($act); ?>" <?php echo ($action === $act) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($act); ?>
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

            <!-- Audit Form -->
            <div class="github-card">
                <h5 class="github-card-title mb-4">
                    <?php echo isset($edit_audit) ? 'Modifier l\'audit' : 'Ajouter un audit'; ?>
                </h5>
                <form method="POST" enctype="multipart/form-data">
                    <?php if (isset($edit_audit)): ?>
                        <input type="hidden" name="id_audit" value="<?php echo htmlspecialchars($id_audit); ?>">
                    <?php endif; ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Action <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="sai_action" value="<?php echo htmlspecialchars($action); ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Module <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="sai_module" value="<?php echo htmlspecialchars($module); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">État <span class="text-danger">*</span></label>
                                <select name="sai_etat" class="form-control" required>
                                    <option value="">=== Choisir ===</option>
                                    <option value="Succès" <?php echo $etat_audit === 'Succès' ? 'selected' : ''; ?>>Succès</option>
                                    <option value="Échec" <?php echo $etat_audit === 'Échec' ? 'selected' : ''; ?>>Échec</option>
                                    <option value="En cours" <?php echo $etat_audit === 'En cours' ? 'selected' : ''; ?>>En cours</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Utilisateur</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($nom_prenom ?: $utilisateur_id); ?>" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mt-2">
                        <div class="col-12">
                            <div class="form-group">
                                <label class="form-label">Détails</label>
                                <textarea class="form-control" name="sai_details" rows="4"><?php echo htmlspecialchars($details); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <?php if (isset($edit_audit)): ?>
                        <div class="row g-3 mt-2">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Date d'action</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($date_action); ?>" readonly>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-center gap-2 mt-4">
                        <button id="ajouter" type="submit" name="btn_ajouter" class="btn github-btn" <?php echo isset($edit_audit) ? 'style="display:none;"' : ''; ?>>
                            Ajouter
                        </button>
                        <button id="modifier" type="submit" name="btn_modifier" class="btn github-btn" <?php echo !isset($edit_audit) ? 'style="display:none;"' : ''; ?>>
                            Modifier
                        </button>
                        <button id="supprimer" type="submit" name="btn_supprimer" class="btn github-btn-danger" <?php echo !isset($edit_audit) ? 'style="display:none;"' : ''; ?>
                                onclick="return confirm('Voulez-vous vraiment supprimer cet audit ?');">
                            Supprimer
                        </button>
                        <?php if (isset($edit_audit)): ?>
                            <a href="audits-crud.php" class="btn github-btn-outline">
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