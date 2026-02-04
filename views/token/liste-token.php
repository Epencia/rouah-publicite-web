<?php
//session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add or Update Token
        if (isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
            $utilisateur_id = htmlspecialchars($_POST['utilisateur_id']);
            $push_token = htmlspecialchars($_POST['push_token']);

            // Validate inputs
            if (empty($utilisateur_id) || empty($push_token)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }

            // Check if user exists
            $stmt = $con->prepare('SELECT COUNT(*) FROM utilisateurs WHERE utilisateur_id = ?');
            $stmt->execute([$utilisateur_id]);
            if ($stmt->fetchColumn() === 0) {
                throw new Exception('L\'utilisateur spécifié n\'existe pas.');
            }

            // Check for duplicate token
            $stmt = $con->prepare('SELECT COUNT(*) FROM user_tokens WHERE push_token = ? AND id != ?');
            $stmt->execute([$push_token, $_POST['id'] ?? 0]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Ce token est déjà utilisé par un autre utilisateur.');
            }

            if ($_POST['action'] === 'add') {
                // Check if user already has a token
                $stmt = $con->prepare('SELECT COUNT(*) FROM user_tokens WHERE utilisateur_id = ?');
                $stmt->execute([$utilisateur_id]);
                if ($stmt->fetchColumn() > 0) {
                    throw new Exception('Cet utilisateur possède déjà un token.');
                }

                // Insert new token
                $stmt = $con->prepare('INSERT INTO user_tokens (utilisateur_id, push_token) VALUES (?, ?)');
                $stmt->execute([$utilisateur_id, $push_token]);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout token', 'Tokens', "Token ajouté pour: $utilisateur_id", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Token ajouté avec succès.';
            } else {
                // Update existing token
                $id = $_POST['id'];
                $stmt = $con->prepare('UPDATE user_tokens SET utilisateur_id = ?, push_token = ? WHERE id = ?');
                $stmt->execute([$utilisateur_id, $push_token, $id]);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Modification token', 'Tokens', "Token modifié pour: $utilisateur_id", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Token modifié avec succès.';
            }
        }

        // Delete Token
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $id = $_POST['id'];
            
            // Get token info for audit
            $stmt = $con->prepare('SELECT utilisateur_id FROM user_tokens WHERE id = ?');
            $stmt->execute([$id]);
            $user_id = $stmt->fetchColumn();

            $stmt = $con->prepare('DELETE FROM user_tokens WHERE id = ?');
            $stmt->execute([$id]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression token', 'Tokens', "Token supprimé pour: $user_id", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Token supprimé avec succès.';
        }

        // Search Token
        if (isset($_POST['search_action'])) {
            $search = $_POST['search'] ?? '';
            $page = $_POST['page'] ?? 1;
        }

        // Pagination
        if (isset($_POST['page_action'])) {
            $page = $_POST['page'] ?? 1;
            $search = $_POST['search'] ?? '';
        }

        // Bulk Delete Tokens
        if (isset($_POST['bulk_delete_action'])) {
            $selected_tokens = $_POST['selected_tokens'] ?? [];
            
            if (empty($selected_tokens)) {
                throw new Exception('Aucun token sélectionné pour la suppression.');
            }

            // Prepare placeholders for IN clause
            $placeholders = str_repeat('?,', count($selected_tokens) - 1) . '?';
            
            // Get tokens info for audit
            $stmt = $con->prepare("SELECT utilisateur_id FROM user_tokens WHERE id IN ($placeholders)");
            $stmt->execute($selected_tokens);
            $deleted_users = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Delete tokens
            $stmt = $con->prepare("DELETE FROM user_tokens WHERE id IN ($placeholders)");
            $stmt->execute($selected_tokens);

            // Log audit
            $users_list = implode(', ', $deleted_users);
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression multiple tokens', 'Tokens', "Tokens supprimés pour: $users_list", date('Y-m-d H:i:s'), 'Succès']);
            $message = count($selected_tokens) . ' token(s) supprimé(s) avec succès.';
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch token data for editing
$edit_token = null;
if (isset($_POST['edit_token_id'])) {
    $stmt = $con->prepare('SELECT ut.*, u.nom_prenom 
                          FROM user_tokens ut 
                          LEFT JOIN utilisateurs u ON ut.utilisateur_id = u.utilisateur_id 
                          WHERE ut.id = ?');
    $stmt->execute([$_POST['edit_token_id']]);
    $edit_token = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Fetch users for dropdown
$stmt = $con->prepare('SELECT utilisateur_id, nom_prenom, email FROM utilisateurs ORDER BY nom_prenom');
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pagination parameters
$search = $_POST['search'] ?? '';
$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$limit = 10; // Number of records per page
$offset = ($page - 1) * $limit;

// Build query for tokens with search and pagination
$where = '';
$params = [];
if (!empty($search)) {
    $where = 'WHERE u.nom_prenom LIKE ? OR u.email LIKE ? OR ut.utilisateur_id LIKE ? OR ut.push_token LIKE ?';
    $searchTerm = "%$search%";
    $params = array_fill(0, 4, $searchTerm);
}

// Get total count for pagination
$countStmt = $con->prepare("SELECT COUNT(*) FROM user_tokens ut LEFT JOIN utilisateurs u ON ut.utilisateur_id = u.utilisateur_id $where");
$countStmt->execute($params);
$totalTokens = $countStmt->fetchColumn();
$totalPages = ceil($totalTokens / $limit);

// Fetch tokens with pagination
$query = "SELECT ut.*, u.nom_prenom, u.email 
          FROM user_tokens ut 
          LEFT JOIN utilisateurs u ON ut.utilisateur_id = u.utilisateur_id 
          $where 
          ORDER BY u.nom_prenom ASC 
          LIMIT $limit OFFSET $offset";
$stmt = $con->prepare($query);
$stmt->execute($params);
$tokens = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Liste des tokens</title>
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
            background-color: #0366d6;
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn-info:hover {
            background-color: #0256b9;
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

        .badge-secondary {
            background-color: var(--light-text-secondary);
        }

        .badge-primary {
            background-color: var(--light-blue);
        }

        .badge-warning {
            background-color: #d4a72c;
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

        .token-cell {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .token-cell:hover {
            white-space: normal;
            overflow: visible;
            background: var(--light-hover);
            padding: 4px;
            border-radius: 4px;
            position: relative;
            z-index: 10;
        }

        .user-info {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 500;
            color: var(--light-text);
        }

        .user-email {
            font-size: 11px;
            color: var(--light-text-secondary);
        }

        .stats-card {
            text-align: center;
            padding: 15px;
        }

        .stats-number {
            font-size: 24px;
            font-weight: bold;
            color: var(--light-blue);
        }

        .stats-label {
            font-size: 12px;
            color: var(--light-text-secondary);
            text-transform: uppercase;
        }

        .bulk-actions {
            background: var(--light-hover);
            padding: 12px;
            border-bottom: 1px solid var(--light-border);
        }

        @media (max-width: 991.98px) {
            .github-main {
                margin-left: 0;
            }
            .github-card {
                width: 100%;
                max-width: 100%;
            }
            .token-cell:hover {
                position: static;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
        }
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Liste des tokens</h4>
                <div>
                    <button class="github-btn" data-bs-toggle="modal" data-bs-target="#tokenModal">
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

            <!-- Stats Section -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="github-card stats-card">
                        <div class="stats-number"><?php echo $totalTokens; ?></div>
                        <div class="stats-label">Tokens actifs</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="github-card stats-card">
                        <div class="stats-number">
                            <?php 
                            $stmt = $con->prepare("SELECT COUNT(DISTINCT utilisateur_id) FROM utilisateurs");
                            $stmt->execute();
                            $total_users = $stmt->fetchColumn();
                            echo $total_users;
                            ?>
                        </div>
                        <div class="stats-label">Utilisateurs total</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="github-card stats-card">
                        <div class="stats-number">
                            <?php 
                            $stmt = $con->prepare("SELECT COUNT(*) FROM utilisateurs u WHERE NOT EXISTS (SELECT 1 FROM user_tokens ut WHERE ut.utilisateur_id = u.utilisateur_id)");
                            $stmt->execute();
                            echo $stmt->fetchColumn();
                            ?>
                        </div>
                        <div class="stats-label">Sans token</div>
                    </div>
                </div>
            </div>

            <!-- Search Section -->
            <div class="github-card mb-4">
                <form method="POST" class="row align-items-center">
                    <div class="col-md-12">
                        <div class="input-group">
                            <input type="text" class="form-control" name="search" placeholder="Rechercher par nom, email, ID utilisateur ou token..." value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn github-btn-outline" type="submit" name="search_action">
                                <i class="bi bi-search"></i> Rechercher
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4 text-end">
                        <span class="text-muted"><?php echo $totalTokens; ?> token(s) trouvé(s)</span>
                    </div>
                </form>
            </div>

            <!-- Tokens Table -->
            <div class="table-container">
                <!-- Bulk Actions -->
                <form method="POST" id="bulkForm">
                    <div class="bulk-actions d-none" id="bulkActions">
                        <div class="d-flex justify-content-between align-items-center">
                            <span id="selectedCount">0 token(s) sélectionné(s)</span>
                            <div>
                                <button type="button" class="btn github-btn-outline btn-sm me-2" onclick="clearSelection()">
                                    <i class="bi bi-x-circle"></i> Annuler
                                </button>
                                <button type="submit" name="bulk_delete_action" class="btn github-btn-danger btn-sm" onclick="return confirm('Êtes-vous sûr de vouloir supprimer les tokens sélectionnés ?')">
                                    <i class="bi bi-trash"></i> Supprimer la sélection
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th width="40">
                                        <input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)">
                                    </th>
                                    <th>Utilisateur</th>
                                    <th>ID Utilisateur</th>
                                    <th>Token Push</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($tokens)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            <i class="bi bi-key display-4 d-block mb-2"></i>
                                            Aucun token trouvé
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($tokens as $token): ?>
                                        <tr>
                                            <td>
                                                <input type="checkbox" name="selected_tokens[]" value="<?php echo $token['id']; ?>" class="token-checkbox" onchange="updateBulkActions()">
                                            </td>
                                            <td>
                                                <div class="user-info">
                                                    <span class="user-name"><?php echo htmlspecialchars($token['nom_prenom']); ?></span>
                                                    <span class="user-email"><?php echo htmlspecialchars($token['email'] ?? 'N/A'); ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge badge-secondary"><?php echo htmlspecialchars($token['utilisateur_id']); ?></span>
                                            </td>
                                            <td>
                                                <div class="token-cell" title="<?php echo htmlspecialchars($token['push_token']); ?>">
                                                    <code><?php echo htmlspecialchars($token['push_token']); ?></code>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="edit_token_id" value="<?php echo $token['id']; ?>">
                                                        <button type="submit" class="btn github-btn-warning">
                                                            <i class="bi bi-pencil"></i>
                                                        </button>
                                                    </form>
                                                    <button type="button" class="btn github-btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" data-token-id="<?php echo $token['id']; ?>" data-user-name="<?php echo htmlspecialchars($token['nom_prenom']); ?>">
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
                </form>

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
                        (<?php echo $totalTokens; ?> token(s) au total)
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Add/Edit Token Modal -->
    <div class="modal fade" id="tokenModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $edit_token ? 'Modifier Token' : 'Ajouter Token'; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?php echo $edit_token ? 'edit' : 'add'; ?>">
                        <input type="hidden" name="id" value="<?php echo $edit_token['id'] ?? ''; ?>">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="utilisateur_id" class="form-label">Utilisateur <span class="text-danger">*</span></label>
                                    <select class="form-control" id="utilisateur_id" name="utilisateur_id" required <?php echo $edit_token ? 'disabled' : ''; ?>>
                                        <option value="">Sélectionnez un utilisateur</option>
                                        <?php foreach ($users as $user): ?>
                                            <?php 
                                            // Check if user already has a token (for new tokens only)
                                            $has_token = false;
                                            if (!$edit_token) {
                                                $stmt = $con->prepare('SELECT COUNT(*) FROM user_tokens WHERE utilisateur_id = ?');
                                                $stmt->execute([$user['utilisateur_id']]);
                                                $has_token = $stmt->fetchColumn() > 0;
                                            }
                                            ?>
                                            <option value="<?php echo htmlspecialchars($user['utilisateur_id']); ?>" 
                                                <?php echo ($edit_token['utilisateur_id'] ?? '') === $user['utilisateur_id'] ? 'selected' : ''; ?>
                                                <?php echo $has_token ? 'disabled style="color: #ccc;"' : ''; ?>>
                                                <?php echo htmlspecialchars($user['nom_prenom'] . ' (' . $user['email'] . ')'); ?>
                                                <?php echo $has_token ? ' (Déjà un token)' : ''; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if ($edit_token): ?>
                                        <input type="hidden" name="utilisateur_id" value="<?php echo $edit_token['utilisateur_id']; ?>">
                                        <div class="form-text">L'utilisateur ne peut pas être modifié pour un token existant.</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="push_token" class="form-label">Token Push <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="push_token" name="push_token" 
                                           value="<?php echo $edit_token['push_token'] ?? ''; ?>" 
                                           placeholder="Ex: fcm_token_abc123..." 
                                           required>
                                    <div class="form-text">Token unique pour les notifications push</div>
                                </div>
                            </div>
                        </div>

                        <!-- Current User Info -->
                        <?php if ($edit_token): ?>
                        <div class="row">
                            <div class="col-12">
                                <div class="github-card">
                                    <h6>Informations de l'utilisateur</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <strong>Nom:</strong> <?php echo htmlspecialchars($edit_token['nom_prenom']); ?>
                                        </div>
                                        <div class="col-md-6">
                                            <strong>ID:</strong> <code><?php echo htmlspecialchars($edit_token['utilisateur_id']); ?></code>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn github-btn-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn"><?php echo $edit_token ? 'Modifier' : 'Ajouter'; ?></button>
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
                        <input type="hidden" name="id" id="deleteTokenId">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <p>Êtes-vous sûr de vouloir supprimer le token de <strong id="deleteUserName"></strong> ?</p>
                        <p class="text-danger"><small>Cette action est irréversible. Les notifications push ne fonctionneront plus pour cet utilisateur.</small></p>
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
        <?php if (isset($edit_token)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                var modal = new bootstrap.Modal(document.getElementById('tokenModal'));
                modal.show();
            });
        <?php endif; ?>

        // Handle delete modal
        var deleteModal = document.getElementById('deleteModal');
        deleteModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var tokenId = button.getAttribute('data-token-id');
            var userName = button.getAttribute('data-user-name');
            
            document.getElementById('deleteTokenId').value = tokenId;
            document.getElementById('deleteUserName').textContent = userName;
        });

        // Clear form when closing modal (for new entries)
        var tokenModal = document.getElementById('tokenModal');
        tokenModal.addEventListener('hidden.bs.modal', function () {
            // Reset the form if it was for adding new token
            if (!<?php echo isset($edit_token) ? 'true' : 'false'; ?>) {
                document.querySelector('#tokenModal form').reset();
            }
        });

        // Bulk selection functionality
        function toggleSelectAll(source) {
            const checkboxes = document.querySelectorAll('.token-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = source.checked;
            });
            updateBulkActions();
        }

        function updateBulkActions() {
            const checkboxes = document.querySelectorAll('.token-checkbox');
            const selectedCount = document.querySelectorAll('.token-checkbox:checked').length;
            const bulkActions = document.getElementById('bulkActions');
            const selectedCountElement = document.getElementById('selectedCount');
            
            if (selectedCount > 0) {
                bulkActions.classList.remove('d-none');
                selectedCountElement.textContent = selectedCount + ' token(s) sélectionné(s)';
            } else {
                bulkActions.classList.add('d-none');
            }
            
            // Update select all checkbox
            document.getElementById('selectAll').checked = selectedCount === checkboxes.length && checkboxes.length > 0;
        }

        function clearSelection() {
            const checkboxes = document.querySelectorAll('.token-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
            });
            document.getElementById('selectAll').checked = false;
            updateBulkActions();
        }

        // Generate random token (for testing)
        document.getElementById('push_token')?.addEventListener('focus', function() {
            if (!this.value) {
                // Generate a random token for convenience
                const randomToken = 'fcm_token_' + Math.random().toString(36).substr(2, 16) + '_' + Date.now().toString(36);
                this.value = randomToken;
            }
        });
    </script>
</body>
</html>