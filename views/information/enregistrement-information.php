<?php
//session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add Information
        if (isset($_POST['btn_ajouter'])) {
            $question = htmlspecialchars($_POST['sai_question']);
            $reponse = htmlspecialchars($_POST['sai_reponse']);
            $video = htmlspecialchars($_POST['sai_video']);
            $etat = htmlspecialchars($_POST['sai_etat']);

            // Validate inputs
            if (empty($question) || empty($reponse) || empty($etat)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }
            if (!empty($video) && !filter_var($video, FILTER_VALIDATE_URL)) {
                throw new Exception('L’URL de la vidéo est invalide.');
            }

            // Check for unique question
            $stmt = $con->prepare('SELECT COUNT(*) FROM informations WHERE question = ?');
            $stmt->execute([$question]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Cette question est déjà utilisée.');
            }

            // Insert new information
            $stmt = $con->prepare('INSERT INTO informations (question, reponse, video, etat) VALUES (?, ?, ?, ?)');
            $stmt->execute([$question, $reponse, $video ?: null, $etat]);

            // Get the inserted ID
            $id = $con->lastInsertId();

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout information', 'Informations', "Information ajoutée: ID $id, Question $question", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Information ajoutée avec succès.';

        }

        // Update Information
        if (isset($_POST['btn_modifier'])) {
            $id = $_POST['id'];
            $question = htmlspecialchars($_POST['sai_question']);
            $reponse = htmlspecialchars($_POST['sai_reponse']);
            $video = htmlspecialchars($_POST['sai_video']);
            $etat = htmlspecialchars($_POST['sai_etat']);

            // Validate inputs
            if (empty($question) || empty($reponse) || empty($etat)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }
            if (!empty($video) && !filter_var($video, FILTER_VALIDATE_URL)) {
                throw new Exception('L’URL de la vidéo est invalide.');
            }

            // Check for unique question
            $stmt = $con->prepare('SELECT COUNT(*) FROM informations WHERE question = ? AND id != ?');
            $stmt->execute([$question, $id]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Cette question est déjà utilisée.');
            }

            // Update existing information
            $stmt = $con->prepare('UPDATE informations SET question = ?, reponse = ?, video = ?, etat = ? WHERE id = ?');
            $stmt->execute([$question, $reponse, $video ?: null, $etat, $id]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Modification information', 'Informations', "Information modifiée: ID $id, Question $question", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Information modifiée avec succès.';

        }

        // Delete Information
        if (isset($_POST['btn_supprimer'])) {
            $id = $_POST['id'];
            $stmt = $con->prepare('DELETE FROM informations WHERE id = ?');
            $stmt->execute([$id]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression information', 'Informations', "Information supprimée: ID $id", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Information supprimée avec succès.';

        }

        // Search Information
        if (isset($_POST['btn_rechercher'])) {
            $search_question = $_POST['sai_rechercher'] ?? '';
            if (!empty($search_question)) {
                $stmt = $con->prepare('SELECT * FROM informations WHERE question = ?');
                $stmt->execute([$search_question]);
                $edit_information = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$edit_information) {
                    $error = 'Aucune information trouvée avec cette question.';
                }
            } else {
                $error = 'Veuillez sélectionner une question pour la recherche.';
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch all informations for search dropdown
$stmt = $con->prepare('SELECT id, question FROM informations ORDER BY question');
$stmt->execute();
$liste_informations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Initialize form values
$id = $edit_information['id'] ?? '';
$question = $edit_information['question'] ?? '';
$reponse = $edit_information['reponse'] ?? '';
$video = $edit_information['video'] ?? '';
$etat = $edit_information['etat'] ?? '';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Enregistrement des informations</title>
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

        .video-preview {
            max-width: 100%;
            height: auto;
            margin-bottom: 16px;
            border-radius: 8px;
            border: 2px solid var(--light-border);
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
                <h4 class="mb-0">Enregistrement des informations</h4>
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
                <h5 class="github-card-title mb-4">Recherche d'information</h5>
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label for="sai_rechercher" class="form-label">Rechercher par question</label>
                            <select name="sai_rechercher" id="sai_rechercher" class="selectpicker form-control" data-live-search="true" data-width="100%">
                                <option value="">=== Faites votre choix ===</option>
                                <?php foreach ($liste_informations as $info): ?>
                                    <option value="<?php echo htmlspecialchars($info['question']); ?>" <?php echo ($question === $info['question']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($info['question']); ?>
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

            <!-- Information Form -->
            <div class="github-card">
                <div class="d-flex align-items-center mb-4">
                    <?php if (!empty($video) && filter_var($video, FILTER_VALIDATE_URL)): ?>
                        <video src="<?php echo htmlspecialchars($video); ?>" controls class="video-preview me-3" style="width: 200px;"></video>
                    <?php endif; ?>
                    <h5 class="github-card-title mb-0"><?php echo isset($edit_information) ? 'Modifier Information' : 'Ajouter Information'; ?></h5>
                </div>
                <form method="POST">
                    <?php if (isset($edit_information)): ?>
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($edit_information['id']); ?>">
                    <?php endif; ?>
                    
                    <div class="row g-3">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="sai_question" class="form-label">Question</label>
                                <textarea class="form-control" id="sai_question" name="sai_question" rows="4" required><?php echo htmlspecialchars($question); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label for="sai_reponse" class="form-label">Réponse</label>
                                <textarea class="form-control" id="sai_reponse" name="sai_reponse" rows="6" required><?php echo htmlspecialchars($reponse); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label for="sai_video" class="form-label">URL Vidéo (optionnel)</label>
                                <input type="url" class="form-control" id="sai_video" name="sai_video" value="<?php echo htmlspecialchars($video); ?>" placeholder="https://example.com/video.mp4">
                            </div>
                            <div class="form-group">
                                <label for="sai_etat" class="form-label">État</label>
                                <select name="sai_etat" id="sai_etat" class="form-control" required>
                                    <option value="">=== Faites votre choix ===</option>
                                    <option value="Actif" <?php echo $etat === 'Actif' ? 'selected' : ''; ?>>Actif</option>
                                    <option value="Inactif" <?php echo $etat === 'Inactif' ? 'selected' : ''; ?>>Inactif</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Buttons -->
                    <div class="d-flex justify-content-center gap-2 mt-4">
                        <button id="ajouter" class="btn github-btn" name="btn_ajouter" <?php echo isset($edit_information) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-check-circle me-1"></i>Ajouter
                        </button>
                        <button id="modifier" class="btn github-btn" name="btn_modifier" <?php echo !isset($edit_information) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-pencil me-1"></i>Modifier
                        </button>
                        <button id="supprimer" class="btn github-btn-danger" name="btn_supprimer" <?php echo !isset($edit_information) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-trash me-1"></i>Supprimer
                        </button>
                        <?php if (isset($edit_information)): ?>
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