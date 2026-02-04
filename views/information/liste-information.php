<?php
//session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add or Update Information
        if (isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
            $id = $_POST['id'] ?? null;
            $question = htmlspecialchars($_POST['question']);
            $reponse = htmlspecialchars($_POST['reponse']);
            $video = htmlspecialchars($_POST['video']);
            $etat = htmlspecialchars($_POST['etat']);

            // Validate inputs
            if (empty($question) || empty($reponse) || empty($etat)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }

            // Validate YouTube URL if provided
            if (!empty($video) && !preg_match('/^(https?\:\/\/)?(www\.)?(youtube\.com|youtu\.?be)\/.+$/', $video)) {
                throw new Exception('URL YouTube invalide.');
            }

            if ($_POST['action'] === 'add') {
                // Insert new information
                $stmt = $con->prepare('INSERT INTO informations (question, reponse, video, etat) VALUES (?, ?, ?, ?)');
                $stmt->execute([$question, $reponse, $video, $etat]);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout information', 'Informations', "Information ajoutée: " . substr($question, 0, 50) . "...", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Information ajoutée avec succès.';
            } else {
                // Update existing information
                $sql = 'UPDATE informations SET question = ?, reponse = ?, video = ?, etat = ? WHERE id = ?';
                $params = [$question, $reponse, $video, $etat, $id];

                $stmt = $con->prepare($sql);
                $stmt->execute($params);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Modification information', 'Informations', "Information modifiée: " . substr($question, 0, 50) . "...", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Information modifiée avec succès.';
            }
        }

        // Delete Information
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $id = $_POST['id'];
            
            // Get information info for audit
            $stmt = $con->prepare('SELECT question FROM informations WHERE id = ?');
            $stmt->execute([$id]);
            $info = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $stmt = $con->prepare('DELETE FROM informations WHERE id = ?');
            $stmt->execute([$id]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression information', 'Informations', "Information supprimée: " . ($info['question'] ?? $id), date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Information supprimée avec succès.';
        }

        // Search Information
        if (isset($_POST['search_action'])) {
            $search = $_POST['search'] ?? '';
            $page = $_POST['page'] ?? 1;
        }

        // Pagination
        if (isset($_POST['page_action'])) {
            $page = $_POST['page'] ?? 1;
            $search = $_POST['search'] ?? '';
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch information data for editing
$edit_info = null;
if (isset($_POST['edit_info_id'])) {
    $stmt = $con->prepare('SELECT * FROM informations WHERE id = ?');
    $stmt->execute([$_POST['edit_info_id']]);
    $edit_info = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Pagination parameters
$search = $_POST['search'] ?? '';
$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$limit = 10; // Number of records per page
$offset = ($page - 1) * $limit;

// Build query for informations with search and pagination
$where = '';
$params = [];
if (!empty($search)) {
    $where = 'WHERE question LIKE ? OR reponse LIKE ? OR etat LIKE ?';
    $searchTerm = "%$search%";
    $params = array_fill(0, 3, $searchTerm);
}

// Get total count for pagination
$countStmt = $con->prepare("SELECT COUNT(*) FROM informations $where");
$countStmt->execute($params);
$totalInfos = $countStmt->fetchColumn();
$totalPages = ceil($totalInfos / $limit);

// Fetch informations with pagination
$query = "SELECT * FROM informations $where ORDER BY id DESC LIMIT $limit OFFSET $offset";
$stmt = $con->prepare($query);
$stmt->execute($params);
$informations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Liste des informations</title>
    <!-- Bootstrap 5 CSS -->
    <?php include 'config/content.php'; ?>
    <!-- Bootstrap Icons -->
    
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
            --light-orange: #fd7e14;
            --light-purple: #6f42c1;
            --light-teal: #20c997;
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
            padding: 16px;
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
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn:hover {
            background-color: #2ea043;
            border-color: rgba(27, 31, 36, 0.15);
        }

        .github-btn-outline {
            background-color: transparent;
            color: var(--light-text);
            border: 1px solid var(--light-border);
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn-outline:hover {
            background-color: var(--light-hover);
            border-color: var(--light-text);
        }

        .github-btn-danger {
            background-color: #cf222e;
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn-danger:hover {
            background-color: #dc3545;
            border-color: rgba(27, 31, 36, 0.15);
        }

        .github-btn-warning {
            background-color: #d4a72c;
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn-warning:hover {
            background-color: #e0b429;
            border-color: rgba(27, 31, 36, 0.15);
        }

        .github-btn-info {
            background-color: var(--light-teal);
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn-info:hover {
            background-color: #1ba87e;
            border-color: rgba(27, 31, 36, 0.15);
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

        .table-container {
            background: white;
            border-radius: 8px;
            border: 1px solid var(--light-border);
            overflow: hidden;
        }

        .table th {
            background-color: var(--light-hover);
            border-bottom: 2px solid var(--light-border);
            font-weight: 600;
            font-size: 14px;
        }

        .table td {
            font-size: 13px;
            vertical-align: middle;
        }

        .badge-success {
            background-color: var(--light-green);
        }

        .badge-danger {
            background-color: #cf222e;
        }

        .badge-warning {
            background-color: var(--light-orange);
        }

        .badge-info {
            background-color: var(--light-blue);
        }

        .badge-secondary {
            background-color: var(--light-text-secondary);
        }

        .badge-purple {
            background-color: var(--light-purple);
        }

        .pagination-container {
            background: white;
            border: 1px solid var(--light-border);
            border-top: none;
            border-radius: 0 0 8px 8px;
            padding: 16px;
        }

        .page-link {
            color: var(--light-text);
            border: 1px solid var(--light-border);
        }

        .page-link:hover {
            background-color: var(--light-hover);
            border-color: var(--light-border);
        }

        .page-item.active .page-link {
            background-color: var(--light-green);
            border-color: var(--light-green);
        }

        .info-id {
            font-weight: bold;
            color: var(--light-purple);
        }

        .question-text {
            font-weight: 500;
            color: var(--light-text);
            line-height: 1.4;
        }

        .reponse-text {
            color: var(--light-text-secondary);
            line-height: 1.4;
            font-style: italic;
        }

        .info-container {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-left: 4px solid var(--light-blue);
            padding: 12px;
            border-radius: 4px;
            margin: 5px 0;
        }

        .question-container {
            background: linear-gradient(135deg, #fff3cd, #ffeaa7);
            border-left: 4px solid var(--light-orange);
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 8px;
        }

        .stats-card {
            background: linear-gradient(135deg, var(--light-blue), var(--light-purple));
            color: white;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 16px;
        }

        .stats-number {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .stats-label {
            font-size: 12px;
            opacity: 0.9;
        }

        .video-badge {
            background-color: var(--light-teal);
            color: white;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 10px;
        }

        .text-preview {
            max-width: 300px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        @media (max-width: 991.98px) {
            .github-main {
                margin-left: 0;
            }
            .github-card {
                width: 100%;
                max-width: 100%;
            }
            .text-preview {
                max-width: 200px;
            }
        }
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">📚 Centre d'information & FAQ</h4>
                <div>
                    <button class="github-btn" data-bs-toggle="modal" data-bs-target="#infoModal">
                        <i class="bi bi-plus-circle me-1"></i> Ajouter
                    </button>
                </div>
            </div>

            <?php if (isset($message)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stats-number"><?php echo $totalInfos; ?></div>
                        <div class="stats-label">Total des informations</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card" style="background: linear-gradient(135deg, var(--light-green), var(--light-teal));">
                        <div class="stats-number">
                            <?php
                            $stmt = $con->prepare("SELECT COUNT(*) FROM informations WHERE etat = 'Actif'");
                            $stmt->execute();
                            echo $stmt->fetchColumn();
                            ?>
                        </div>
                        <div class="stats-label">Informations Actives</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card" style="background: linear-gradient(135deg, var(--light-orange), #e0b429);">
                        <div class="stats-number">
                            <?php
                            $stmt = $con->prepare("SELECT COUNT(*) FROM informations WHERE video IS NOT NULL AND video != ''");
                            $stmt->execute();
                            echo $stmt->fetchColumn();
                            ?>
                        </div>
                        <div class="stats-label">Avec vidéos</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card" style="background: linear-gradient(135deg, var(--light-purple), #6f42c1);">
                        <div class="stats-number">
                            <?php
                            $stmt = $con->prepare("SELECT COUNT(*) FROM informations WHERE LENGTH(reponse) > 200");
                            $stmt->execute();
                            echo $stmt->fetchColumn();
                            ?>
                        </div>
                        <div class="stats-label">Réponses détaillées</div>
                    </div>
                </div>
            </div>

            <!-- Search Section -->
            <div class="github-card mb-4">
                <form method="POST" class="row align-items-center">
                    <div class="col-md-12">
                        <div class="input-group">
                            <input type="text" class="form-control" name="search" placeholder="Rechercher par question, réponse ou état..." value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn github-btn-outline" type="submit" name="search_action">
                                <i class="bi bi-search"></i> Rechercher
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4 text-end">
                        <span class="text-muted"><?php echo $totalInfos; ?> information(s) trouvée(s)</span>
                    </div>
                </form>
            </div>

            <!-- Informations Table -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Question</th>
                                <th>Réponse</th>
                                <th>Vidéo</th>
                                <th>État</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($informations)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        <i class="bi bi-info-circle display-4 d-block mb-2"></i>
                                        Aucune information trouvée
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($informations as $info): ?>
                                    <tr>
                                        <td>
                                            <span class="info-id">#<?php echo htmlspecialchars($info['id']); ?></span>
                                        </td>
                                        <td>
                                            <div class="question-container">
                                                <span class="question-text">
                                                    <i class="bi bi-question-circle me-2"></i>
                                                    <?php echo htmlspecialchars($info['question']); ?>
                                                </span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="text-preview" title="<?php echo htmlspecialchars($info['reponse']); ?>">
                                                <span class="reponse-text">
                                                    <?php echo htmlspecialchars($info['reponse']); ?>
                                                </span>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if (!empty($info['video'])): ?>
                                                <span class="video-badge">
                                                    <i class="bi bi-play-btn me-1"></i> Vidéo
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            $etat_class = 'badge-secondary';
                                            $etat = $info['etat'];
                                            if ($etat === 'Actif') $etat_class = 'badge-success';
                                            elseif ($etat === 'Inactif') $etat_class = 'badge-danger';
                                            elseif ($etat === 'Brouillon') $etat_class = 'badge-warning';
                                            elseif ($etat === 'Archivé') $etat_class = 'badge-info';
                                            elseif ($etat === 'En révision') $etat_class = 'badge-purple';
                                            ?>
                                            <span class="badge <?php echo $etat_class; ?>">
                                                <?php echo htmlspecialchars($etat); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="edit_info_id" value="<?php echo $info['id']; ?>">
                                                    <button type="submit" class="btn github-btn-warning">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                </form>
                                                <?php if (!empty($info['video'])): ?>
                                                    <a href="<?php echo htmlspecialchars($info['video']); ?>" target="_blank" class="btn github-btn-info">
                                                        <i class="bi bi-play-circle"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <button type="button" class="btn github-btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" data-info-id="<?php echo $info['id']; ?>" data-info-question="<?php echo htmlspecialchars($info['question']); ?>">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="pagination-container">
                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center mb-0">
                            <!-- Previous Page -->
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="page" value="<?php echo $page - 1; ?>">
                                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                    <input type="hidden" name="page_action" value="1">
                                    <button type="submit" class="page-link" <?php echo $page <= 1 ? 'disabled' : ''; ?>>
                                        <i class="bi bi-chevron-left"></i>
                                    </button>
                                </form>
                            </li>

                            <!-- Page Numbers -->
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="page" value="<?php echo $i; ?>">
                                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                        <input type="hidden" name="page_action" value="1">
                                        <button type="submit" class="page-link"><?php echo $i; ?></button>
                                    </form>
                                </li>
                            <?php endfor; ?>

                            <!-- Next Page -->
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="page" value="<?php echo $page + 1; ?>">
                                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                    <input type="hidden" name="page_action" value="1">
                                    <button type="submit" class="page-link" <?php echo $page >= $totalPages ? 'disabled' : ''; ?>>
                                        <i class="bi bi-chevron-right"></i>
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </nav>
                    <div class="text-center text-muted mt-2">
                        Page <?php echo $page; ?> sur <?php echo $totalPages; ?>
                        (<?php echo $totalInfos; ?> information(s) au total)
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Add/Edit Information Modal -->
    <div class="modal fade" id="infoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $edit_info ? 'Modifier Information' : 'Ajouter Information'; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?php echo $edit_info ? 'edit' : 'add'; ?>">
                        <input type="hidden" name="id" value="<?php echo $edit_info['id'] ?? ''; ?>">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="question" class="form-label">Question <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="question" name="question" rows="3" 
                                              required 
                                              placeholder="Entrez la question ou le titre de l'information..."
                                              style="font-weight: 500;"><?php echo $edit_info['question'] ?? ''; ?></textarea>
                                    <div class="form-text">Formulez une question claire et concise</div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="reponse" class="form-label">Réponse <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="reponse" name="reponse" rows="5" 
                                              required 
                                              placeholder="Entrez la réponse détaillée..."
                                              style="line-height: 1.6;"><?php echo $edit_info['reponse'] ?? ''; ?></textarea>
                                    <div class="form-text">Fournissez une réponse complète et informative</div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="video" class="form-label">Lien vidéo (YouTube)</label>
                                    <input type="url" class="form-control" id="video" name="video" 
                                           value="<?php echo $edit_info['video'] ?? ''; ?>" 
                                           placeholder="https://www.youtube.com/watch?v=...">
                                    <div class="form-text">URL YouTube optionnelle pour illustrer la réponse</div>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="etat" class="form-label">État <span class="text-danger">*</span></label>
                                    <select class="form-control" id="etat" name="etat" required>
                                        <option value="Actif" <?php echo ($edit_info['etat'] ?? '') === 'Actif' ? 'selected' : ''; ?>>Actif</option>
                                        <option value="Inactif" <?php echo ($edit_info['etat'] ?? '') === 'Inactif' ? 'selected' : ''; ?>>Inactif</option>
                                        <option value="Brouillon" <?php echo ($edit_info['etat'] ?? '') === 'Brouillon' ? 'selected' : ''; ?>>Brouillon</option>
                                        <option value="Archivé" <?php echo ($edit_info['etat'] ?? '') === 'Archivé' ? 'selected' : ''; ?>>Archivé</option>
                                        <option value="En révision" <?php echo ($edit_info['etat'] ?? '') === 'En révision' ? 'selected' : ''; ?>>En révision</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Preview Section -->
                        <?php if ($edit_info): ?>
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label class="form-label">Aperçu</label>
                                    <div class="info-container">
                                        <div class="question-container mb-3">
                                            <strong class="question-text">
                                                <i class="bi bi-question-circle me-2"></i>
                                                <?php echo htmlspecialchars($edit_info['question']); ?>
                                            </strong>
                                        </div>
                                        <p class="reponse-text mb-0"><?php echo htmlspecialchars($edit_info['reponse']); ?></p>
                                        <?php if (!empty($edit_info['video'])): ?>
                                            <div class="mt-2">
                                                <span class="video-badge">
                                                    <i class="bi bi-play-btn me-1"></i> Vidéo disponible
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn github-btn-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn"><?php echo $edit_info ? 'Modifier' : 'Ajouter'; ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmer la suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" id="deleteInfoId">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <p>Êtes-vous sûr de vouloir supprimer l'information :</p>
                        <p><strong id="deleteInfoQuestion"></strong></p>
                        <p class="text-danger"><small>Cette action est irréversible.</small></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn github-btn-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn-danger">Supprimer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    
    
    <script>
        // Auto-open modal if in edit mode
        <?php if (isset($edit_info)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                var modal = new bootstrap.Modal(document.getElementById('infoModal'));
                modal.show();
            });
        <?php endif; ?>

        // Handle delete modal
        var deleteModal = document.getElementById('deleteModal');
        deleteModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var infoId = button.getAttribute('data-info-id');
            var infoQuestion = button.getAttribute('data-info-question');
            
            document.getElementById('deleteInfoId').value = infoId;
            document.getElementById('deleteInfoQuestion').textContent = infoQuestion;
        });

        // Clear form when closing modal (for new entries)
        var infoModal = document.getElementById('infoModal');
        infoModal.addEventListener('hidden.bs.modal', function () {
            // Reset the form if it was for adding new information
            if (!<?php echo isset($edit_info) ? 'true' : 'false'; ?>) {
                document.querySelector('#infoModal form').reset();
            }
        });

        // YouTube URL validation
        document.getElementById('video')?.addEventListener('blur', function(e) {
            const url = e.target.value.trim();
            if (url && !url.match(/^(https?\:\/\/)?(www\.)?(youtube\.com|youtu\.?be)\/.+$/)) {
                e.target.classList.add('is-invalid');
                // Show example tooltip
                const tooltip = new bootstrap.Tooltip(e.target, {
                    title: 'Format attendu: https://www.youtube.com/watch?v=...',
                    placement: 'top',
                    trigger: 'manual'
                });
                tooltip.show();
                setTimeout(() => tooltip.hide(), 3000);
            } else {
                e.target.classList.remove('is-invalid');
            }
        });

        // Character counter for question and response
        document.getElementById('question')?.addEventListener('input', function(e) {
            const length = e.target.value.length;
            const counter = e.target.parentNode.querySelector('.char-counter') || 
                           createCharCounter(e.target.parentNode);
            counter.textContent = length + ' caractères';
        });

        document.getElementById('reponse')?.addEventListener('input', function(e) {
            const length = e.target.value.length;
            const counter = e.target.parentNode.querySelector('.char-counter') || 
                           createCharCounter(e.target.parentNode);
            counter.textContent = length + ' caractères';
        });

        function createCharCounter(parent) {
            const counter = document.createElement('div');
            counter.className = 'form-text char-counter';
            counter.style.fontSize = '12px';
            counter.style.color = 'var(--light-text-secondary)';
            parent.appendChild(counter);
            return counter;
        }
    </script>
</body>
</html>