<?php
//session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add or Update Verset
        if (isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
            $id = $_POST['id'] ?? null;
            $reference = htmlspecialchars($_POST['reference']);
            $texte = htmlspecialchars($_POST['texte']);
            $etat = htmlspecialchars($_POST['etat']);

            // Validate inputs
            if (empty($reference) || empty($texte) || empty($etat)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }

            // Validate reference format (ex: Jean 3:16)
            if (!preg_match('/^[1-9A-Za-zÀ-ÿ\s]+ \d+:\d+$/', $reference)) {
                throw new Exception('Format de référence invalide. Exemple: Jean 3:16');
            }

            // Check for unique reference (excluding current verset in edit mode)
            $stmt = $con->prepare('SELECT COUNT(*) FROM versets WHERE reference = ? AND id != ?');
            $stmt->execute([$reference, $id]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Cette référence existe déjà.');
            }

            if ($_POST['action'] === 'add') {
                // Insert new verset
                $stmt = $con->prepare('INSERT INTO versets (reference, texte, etat) VALUES (?, ?, ?)');
                $stmt->execute([$reference, $texte, $etat]);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout verset', 'Verset', "Verset ajouté: $reference", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Verset ajouté avec succès.';
            } else {
                // Update existing verset
                $sql = 'UPDATE versets SET reference = ?, texte = ?, etat = ? WHERE id = ?';
                $params = [$reference, $texte, $etat, $id];

                $stmt = $con->prepare($sql);
                $stmt->execute($params);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Modification verset', 'Verset', "Verset modifié: $reference", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Verset modifié avec succès.';
            }
        }

        // Delete Verset
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $id = $_POST['id'];
            
            // Get verset info for audit
            $stmt = $con->prepare('SELECT reference FROM versets WHERE id = ?');
            $stmt->execute([$id]);
            $verset = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $stmt = $con->prepare('DELETE FROM versets WHERE id = ?');
            $stmt->execute([$id]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression verset', 'Verset', "Verset supprimé: " . ($verset['reference'] ?? $id), date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Verset supprimé avec succès.';
        }

        // Search Verset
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

// Fetch verset data for editing
$edit_verset = null;
if (isset($_POST['edit_verset_id'])) {
    $stmt = $con->prepare('SELECT * FROM versets WHERE id = ?');
    $stmt->execute([$_POST['edit_verset_id']]);
    $edit_verset = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Pagination parameters
$search = $_POST['search'] ?? '';
$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$limit = 10; // Number of records per page
$offset = ($page - 1) * $limit;

// Build query for versets with search and pagination
$where = '';
$params = [];
if (!empty($search)) {
    $where = 'WHERE reference LIKE ? OR texte LIKE ? OR etat LIKE ?';
    $searchTerm = "%$search%";
    $params = array_fill(0, 3, $searchTerm);
}

// Get total count for pagination
$countStmt = $con->prepare("SELECT COUNT(*) FROM versets $where");
$countStmt->execute($params);
$totalVerset = $countStmt->fetchColumn();
$totalPages = ceil($totalVerset / $limit);

// Fetch versets with pagination
$query = "SELECT * FROM versets $where ORDER BY reference ASC LIMIT $limit OFFSET $offset";
$stmt = $con->prepare($query);
$stmt->execute($params);
$versets = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Liste des versets</title>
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
            --light-gold: #ffd700;
            --light-purple: #6f42c1;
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

        .github-btn-gold {
            background-color: var(--light-gold);
            color: var(--light-text);
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn-gold:hover {
            background-color: #e6c200;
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
            background-color: #d4a72c;
        }

        .badge-info {
            background-color: var(--light-blue);
        }

        .badge-secondary {
            background-color: var(--light-text-secondary);
        }

        .badge-gold {
            background-color: var(--light-gold);
            color: var(--light-text);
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

        .verset-reference {
            font-weight: bold;
            color: var(--light-purple);
            font-family: 'Georgia', serif;
        }

        .verset-texte {
            font-style: italic;
            color: var(--light-text);
            line-height: 1.4;
            font-family: 'Georgia', serif;
        }

        .verset-container {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-left: 4px solid var(--light-gold);
            padding: 12px;
            border-radius: 4px;
            margin: 5px 0;
        }

        .stats-card {
            background: linear-gradient(135deg, var(--light-purple), var(--light-blue));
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

        .bible-icon {
            color: var(--light-gold);
            font-size: 18px;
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
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">📖 Liste des versets bibliques</h4>
                <div>
                    <button class="github-btn" data-bs-toggle="modal" data-bs-target="#versetModal">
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
                <div class="col-md-4">
                    <div class="stats-card">
                        <div class="stats-number"><?php echo $totalVerset; ?></div>
                        <div class="stats-label">Total des versets</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card" style="background: linear-gradient(135deg, var(--light-green), var(--light-blue));">
                        <div class="stats-number">
                            <?php
                            $stmt = $con->prepare("SELECT COUNT(*) FROM versets WHERE etat = 'Actif'");
                            $stmt->execute();
                            echo $stmt->fetchColumn();
                            ?>
                        </div>
                        <div class="stats-label">Verset Actifs</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card" style="background: linear-gradient(135deg, var(--light-gold), #d4a72c);">
                        <div class="stats-number">
                            <?php
                            $stmt = $con->prepare("SELECT COUNT(DISTINCT SUBSTRING_INDEX(reference, ' ', 1)) FROM versets");
                            $stmt->execute();
                            echo $stmt->fetchColumn();
                            ?>
                        </div>
                        <div class="stats-label">Livres de la Bible</div>
                    </div>
                </div>
            </div>

            <!-- Search Section -->
            <div class="github-card mb-4">
                <form method="POST" class="row align-items-center">
                    <div class="col-md-12">
                        <div class="input-group">
                            <input type="text" class="form-control" name="search" placeholder="Rechercher par référence, texte ou état..." value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn github-btn-outline" type="submit" name="search_action">
                                <i class="bi bi-search"></i> Rechercher
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4 text-end">
                        <span class="text-muted"><?php echo $totalVerset; ?> verset(s) trouvé(s)</span>
                    </div>
                </form>
            </div>

            <!-- Versets Table -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Référence</th>
                                <th>Texte du verset</th>
                                <th>État</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($versets)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        <i class="bi bi-book display-4 d-block mb-2"></i>
                                        Aucun verset trouvé
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($versets as $verset): ?>
                                    <tr>
                                        <td>
                                            <strong>#<?php echo htmlspecialchars($verset['id']); ?></strong>
                                        </td>
                                        <td>
                                            <span class="verset-reference">
                                                <i class="bi bi-bookmark-fill bible-icon me-2"></i>
                                                <?php echo htmlspecialchars($verset['reference']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="verset-container">
                                                <span class="verset-texte">
                                                    "<?php echo htmlspecialchars($verset['texte']); ?>"
                                                </span>
                                            </div>
                                        </td>
                                        <td>
                                            <?php
                                            $etat_class = 'badge-secondary';
                                            $etat = $verset['etat'];
                                            if ($etat === 'Actif') $etat_class = 'badge-success';
                                            elseif ($etat === 'Inactif') $etat_class = 'badge-danger';
                                            elseif ($etat === 'Archivé') $etat_class = 'badge-warning';
                                            elseif ($etat === 'Favori') $etat_class = 'badge-gold';
                                            ?>
                                            <span class="badge <?php echo $etat_class; ?>">
                                                <?php echo htmlspecialchars($etat); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="edit_verset_id" value="<?php echo $verset['id']; ?>">
                                                    <button type="submit" class="btn github-btn-warning">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                </form>
                                                <button type="button" class="btn github-btn-gold" onclick="copyVerset('<?php echo htmlspecialchars($verset['reference']); ?>', '<?php echo htmlspecialchars($verset['texte']); ?>')">
                                                    <i class="bi bi-clipboard"></i>
                                                </button>
                                                <button type="button" class="btn github-btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" data-verset-id="<?php echo $verset['id']; ?>" data-verset-reference="<?php echo htmlspecialchars($verset['reference']); ?>">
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
                        (<?php echo $totalVerset; ?> verset(s) au total)
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Add/Edit Verset Modal -->
    <div class="modal fade" id="versetModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $edit_verset ? 'Modifier Verset' : 'Ajouter Verset'; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?php echo $edit_verset ? 'edit' : 'add'; ?>">
                        <input type="hidden" name="id" value="<?php echo $edit_verset['id'] ?? ''; ?>">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="reference" class="form-label">Référence <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="reference" name="reference" 
                                           value="<?php echo $edit_verset['reference'] ?? ''; ?>" 
                                           required 
                                           placeholder="Exemple: Jean 3:16">
                                    <div class="form-text">Format: Livre Chapitre:Verset (ex: Psaumes 23:1)</div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="etat" class="form-label">État <span class="text-danger">*</span></label>
                                    <select class="form-control" id="etat" name="etat" required>
                                        <option value="Actif" <?php echo ($edit_verset['etat'] ?? '') === 'Actif' ? 'selected' : ''; ?>>Actif</option>
                                        <option value="Inactif" <?php echo ($edit_verset['etat'] ?? '') === 'Inactif' ? 'selected' : ''; ?>>Inactif</option>
                                        <option value="Archivé" <?php echo ($edit_verset['etat'] ?? '') === 'Archivé' ? 'selected' : ''; ?>>Archivé</option>
                                        <option value="Favori" <?php echo ($edit_verset['etat'] ?? '') === 'Favori' ? 'selected' : ''; ?>>Favori</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="texte" class="form-label">Texte du verset <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="texte" name="texte" rows="4" 
                                              required 
                                              placeholder="Entrez le texte complet du verset..."
                                              style="font-family: 'Georgia', serif; font-size: 14px; line-height: 1.6;"><?php echo $edit_verset['texte'] ?? ''; ?></textarea>
                                    <div class="form-text">Le texte complet du verset biblique</div>
                                </div>
                            </div>
                        </div>

                        <!-- Preview Section -->
                        <?php if ($edit_verset): ?>
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label class="form-label">Aperçu</label>
                                    <div class="verset-container">
                                        <strong class="verset-reference"><?php echo htmlspecialchars($edit_verset['reference']); ?></strong>
                                        <p class="verset-texte mt-2 mb-0">"<?php echo htmlspecialchars($edit_verset['texte']); ?>"</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn github-btn-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn"><?php echo $edit_verset ? 'Modifier' : 'Ajouter'; ?></button>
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
                        <input type="hidden" name="id" id="deleteVersetId">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <p>Êtes-vous sûr de vouloir supprimer le verset <strong id="deleteVersetReference"></strong> ?</p>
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
        <?php if (isset($edit_verset)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                var modal = new bootstrap.Modal(document.getElementById('versetModal'));
                modal.show();
            });
        <?php endif; ?>

        // Handle delete modal
        var deleteModal = document.getElementById('deleteModal');
        deleteModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var versetId = button.getAttribute('data-verset-id');
            var versetReference = button.getAttribute('data-verset-reference');
            
            document.getElementById('deleteVersetId').value = versetId;
            document.getElementById('deleteVersetReference').textContent = versetReference;
        });

        // Clear form when closing modal (for new entries)
        var versetModal = document.getElementById('versetModal');
        versetModal.addEventListener('hidden.bs.modal', function () {
            // Reset the form if it was for adding new verset
            if (!<?php echo isset($edit_verset) ? 'true' : 'false'; ?>) {
                document.querySelector('#versetModal form').reset();
            }
        });

        // Copy verset to clipboard
        function copyVerset(reference, texte) {
            const versetComplet = `${reference} - "${texte}"`;
            navigator.clipboard.writeText(versetComplet).then(function() {
                // Show success message
                const originalText = event.target.innerHTML;
                event.target.innerHTML = '<i class="bi bi-check"></i>';
                event.target.classList.remove('github-btn-gold');
                event.target.classList.add('github-btn-success');
                
                setTimeout(function() {
                    event.target.innerHTML = originalText;
                    event.target.classList.remove('github-btn-success');
                    event.target.classList.add('github-btn-gold');
                }, 2000);
            }).catch(function(err) {
                console.error('Erreur lors de la copie: ', err);
                alert('Erreur lors de la copie du verset');
            });
        }

        // Live preview for reference format validation
        document.getElementById('reference')?.addEventListener('blur', function(e) {
            const reference = e.target.value.trim();
            const pattern = /^[1-9A-Za-zÀ-ÿ\s]+ \d+:\d+$/;
            
            if (reference && !pattern.test(reference)) {
                e.target.classList.add('is-invalid');
                // Show example tooltip
                const tooltip = new bootstrap.Tooltip(e.target, {
                    title: 'Exemple: Jean 3:16 ou Psaumes 23:1',
                    placement: 'top',
                    trigger: 'manual'
                });
                tooltip.show();
                setTimeout(() => tooltip.hide(), 3000);
            } else {
                e.target.classList.remove('is-invalid');
            }
        });
    </script>
</body>
</html>