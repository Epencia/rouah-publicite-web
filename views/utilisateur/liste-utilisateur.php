<?php
////session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add or Update User
        if (isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
            $utilisateur_id = $_POST['utilisateur_id'] ?? uniqid('USR_');
            $matricule = htmlspecialchars($_POST['matricule']);
            $nom_prenom = htmlspecialchars($_POST['nom_prenom']);
            $login = htmlspecialchars($_POST['login']);
            $mdp = !empty($_POST['mdp']) ? password_hash($_POST['mdp'], PASSWORD_BCRYPT) : null;
            $telephone = htmlspecialchars($_POST['telephone']);
            $email = htmlspecialchars($_POST['email']);
            $solde = htmlspecialchars($_POST['solde'] ?? '0');
            $role = htmlspecialchars($_POST['role']);
            $date_saisie = date('Y-m-d');
            $etat = htmlspecialchars($_POST['etat']);
            $photo = null;
            $type = !empty($_FILES['photo']['name']) ? $_FILES['photo']['type'] : null;

            // Handle photo upload
            if (!empty($_FILES['photo']['name'])) {
                $photo = file_get_contents($_FILES['photo']['tmp_name']);
            }

            // Validate inputs
            if (empty($matricule) || empty($nom_prenom) || empty($login) || empty($role) || empty($etat)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) && !empty($email)) {
                throw new Exception('Adresse email invalide.');
            }


            // Check for unique matricule and login
            $stmt = $con->prepare('SELECT COUNT(*) FROM utilisateurs WHERE matricule = ? AND utilisateur_id != ?');
            $stmt->execute([$matricule, $utilisateur_id]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Matricule déjà utilisé.');
            }
            $stmt = $con->prepare('SELECT COUNT(*) FROM utilisateurs WHERE login = ? AND utilisateur_id != ?');
            $stmt->execute([$login, $utilisateur_id]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Login déjà utilisé.');
            }

            if ($_POST['action'] === 'add') {
                // Insert new user
                $stmt = $con->prepare('INSERT INTO utilisateurs (utilisateur_id, matricule, nom_prenom, login, mdp, telephone, email, solde, role, date_saisie, photo, type, etat) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$utilisateur_id, $matricule, $nom_prenom, $login, $mdp, $telephone, $email, $solde, $role, $date_saisie, $photo, $type, $etat]);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout utilisateur', 'Utilisateurs', "Utilisateur ajouté: $utilisateur_id", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Utilisateur ajouté avec succès.';
            } else {
                // Update existing user
                $sql = 'UPDATE utilisateurs SET matricule = ?, nom_prenom = ?, login = ?, telephone = ?, email = ?, solde = ?, role = ?, etat = ?';
                $params = [$matricule, $nom_prenom, $login, $telephone, $email, $solde, $role, $etat];
                if ($mdp) {
                    $sql .= ', mdp = ?';
                    $params[] = $mdp;
                }
                if ($photo) {
                    $sql .= ', photo = ?, type = ?';
                    $params[] = $photo;
                    $params[] = $type;
                }
                $sql .= ' WHERE utilisateur_id = ?';
                $params[] = $utilisateur_id;

                $stmt = $con->prepare($sql);
                $stmt->execute($params);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Modification utilisateur', 'Utilisateurs', "Utilisateur modifié: $utilisateur_id", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Utilisateur modifié avec succès.';
            }
        }

        // Delete User
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $utilisateur_id = $_POST['utilisateur_id'];
            $stmt = $con->prepare('DELETE FROM utilisateurs WHERE utilisateur_id = ?');
            $stmt->execute([$utilisateur_id]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression utilisateur', 'Utilisateurs', "Utilisateur supprimé: $utilisateur_id", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Utilisateur supprimé avec succès.';
        }

        // Search User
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

// Fetch user data for editing
$edit_user = null;
if (isset($_POST['edit_user_id'])) {
    $stmt = $con->prepare('SELECT * FROM utilisateurs WHERE utilisateur_id = ?');
    $stmt->execute([$_POST['edit_user_id']]);
    $edit_user = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Pagination parameters
$search = $_POST['search'] ?? '';
$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$limit = 10; // Number of records per page
$offset = ($page - 1) * $limit;

// Build query for users with search and pagination
$where = '';
$params = [];
if (!empty($search)) {
    $where = 'WHERE matricule LIKE ? OR nom_prenom LIKE ? OR login LIKE ? OR telephone LIKE ? OR email LIKE ?';
    $searchTerm = "%$search%";
    $params = array_fill(0, 5, $searchTerm);
}

// Get total count for pagination
$countStmt = $con->prepare("SELECT COUNT(*) FROM utilisateurs $where");
$countStmt->execute($params);
$totalUsers = $countStmt->fetchColumn();
$totalPages = ceil($totalUsers / $limit);

// Fetch users with pagination
$query = "SELECT * FROM utilisateurs $where ORDER BY date_saisie DESC LIMIT $limit OFFSET $offset";
$stmt = $con->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Liste des utilisateurs</title>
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
            padding: 16px; /* Reduced padding */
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
            padding: 5px 10px; /* Smaller button padding */
            font-size: 12px; /* Smaller font */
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
            padding: 5px 10px; /* Smaller button padding */
            font-size: 12px; /* Smaller font */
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

        .user-avatar-sm {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid var(--light-border);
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

        @media (max-width: 991.98px) {
            .github-main {
                margin-left: 0;
            }
            .github-card {
                width: 100%;
                max-width: 100%;
            }
        }

        /* Simplified search bar styling */
        .search-form .input-group {
            max-width: 500px; /* Limit width */
        }

        .search-form .form-control {
            font-size: 13px; /* Smaller font */
            padding: 5px 10px; /* Reduced padding */
        }

        .search-form .github-btn-outline {
            padding: 5px 10px; /* Match button size */
            font-size: 12px;
        }

        .total-users {
            font-size: 12px;
            margin-top: 8px;
            color: var(--light-text-secondary);
        }
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Liste des utilisateurs</h4>
                <div>
                    <button class="github-btn" data-bs-toggle="modal" data-bs-target="#userModal">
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



             <!-- Search Section -->
            <div class="github-card mb-4">
                <form method="POST" class="row align-items-center">
                    <div class="col-md-12">
                        <div class="input-group">
                            <input type="text" class="form-control" name="search" placeholder="Rechercher par matricule, nom, login, téléphone ou email..." value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn github-btn-outline" type="submit" name="search_action">
                                <i class="bi bi-search"></i> Rechercher
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4 text-end">
                        <span class="text-muted"><?php echo $totalUsers; ?> utilisateur(s) trouvé(s)</span>
                    </div>
                </form>
            </div>

            <!-- Users Table -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Photo</th>
                                <th>Matricule</th>
                                <th>Nom & Prénom</th>
                                <th>Login</th>
                                <th>Téléphone</th>
                                <th>Email</th>
                                <th>Rôle</th>
                                <th>Solde</th>
                                <th>État</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="11" class="text-center text-muted py-4">
                                        <i class="bi bi-people display-4 d-block mb-2"></i>
                                        Aucun utilisateur trouvé
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td>
                                            <?php if ($user['photo']): ?>
                                                <img src="data:<?php echo htmlspecialchars($user['type']); ?>;base64,<?php echo base64_encode($user['photo']); ?>" alt="Photo" class="user-avatar-sm">
                                            <?php else: ?>
                                                <div class="user-avatar-sm bg-light d-flex align-items-center justify-content-center">
                                                    <i class="bi bi-person text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?php echo htmlspecialchars($user['matricule']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($user['nom_prenom']); ?></td>
                                        <td><?php echo htmlspecialchars($user['login']); ?></td>
                                        <td><?php echo htmlspecialchars($user['telephone']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td>
                                            <span class="badge badge-secondary"><?php echo htmlspecialchars($user['role']); ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars($user['solde']); ?></td>
                                        <td>
                                            <span class="badge <?php echo $user['etat'] === 'Actif' ? 'badge-success' : 'badge-danger'; ?>">
                                                <?php echo htmlspecialchars($user['etat']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($user['date_saisie'])); ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="edit_user_id" value="<?php echo $user['utilisateur_id']; ?>">
                                                    <button type="submit" class="btn github-btn-warning">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                </form>
                                                <button type="button" class="btn github-btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" data-user-id="<?php echo $user['utilisateur_id']; ?>" data-user-name="<?php echo htmlspecialchars($user['nom_prenom']); ?>">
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
                        (<?php echo $totalUsers; ?> utilisateur(s) au total)
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Add/Edit User Modal -->
    <div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $edit_user ? 'Modifier Utilisateur' : 'Ajouter Utilisateur'; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?php echo $edit_user ? 'edit' : 'add'; ?>">
                        <input type="hidden" name="utilisateur_id" value="<?php echo $edit_user['utilisateur_id'] ?? ''; ?>">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="matricule" class="form-label">Matricule</label>
                                    <input type="text" class="form-control" id="matricule" name="matricule" value="<?php echo $edit_user['matricule'] ?? ''; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="nom_prenom" class="form-label">Nom et Prénom</label>
                                    <input type="text" class="form-control" id="nom_prenom" name="nom_prenom" value="<?php echo $edit_user['nom_prenom'] ?? ''; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="login" class="form-label">Login</label>
                                    <input type="text" class="form-control" id="login" name="login" value="<?php echo $edit_user['login'] ?? ''; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="mdp" class="form-label">Mot de passe <?php echo $edit_user ? '(laisser vide pour ne pas modifier)' : ''; ?></label>
                                    <input type="text" class="form-control" id="mdp" name="mdp" value="<?php echo $edit_user['mdp'] ?? ''; ?>" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="telephone" class="form-label">Téléphone</label>
                                    <input type="text" class="form-control" id="telephone" name="telephone" value="<?php echo $edit_user['telephone'] ?? ''; ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?php echo $edit_user['email'] ?? ''; ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="solde" class="form-label">Solde</label>
                                    <input readonly type="text" class="form-control" id="solde" name="solde" value="<?php echo $edit_user['solde'] ?? '0'; ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="role" class="form-label">Rôle</label>
                                    <select class="form-control" id="role" name="role" required>
                                        <option value="Administrateur" <?php echo ($edit_user['role'] ?? '') === 'Administrateur' ? 'selected' : ''; ?>>Administrateur</option>
                                        <option value="Utilisateur" <?php echo ($edit_user['role'] ?? '') === 'Utilisateur' ? 'selected' : ''; ?>>Utilisateur</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="etat" class="form-label">État</label>
                                    <select class="form-control" id="etat" name="etat" required>
                                        <option value="Actif" <?php echo ($edit_user['etat'] ?? '') === 'Actif' ? 'selected' : ''; ?>>Actif</option>
                                        <option value="Inactif" <?php echo ($edit_user['etat'] ?? '') === 'Inactif' ? 'selected' : ''; ?>>Inactif</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="photo" class="form-label">Photo</label>
                                    <input type="file" class="form-control" id="photo" name="photo" accept="image/*">
                                    <?php if ($edit_user && $edit_user['photo']): ?>
                                        <div class="mt-2">
                                            <img src="data:<?php echo htmlspecialchars($edit_user['type']); ?>;base64,<?php echo base64_encode($edit_user['photo']); ?>" alt="Photo" style="max-width: 100px; border-radius: 4px;">
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn github-btn-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn"><?php echo $edit_user ? 'Modifier' : 'Ajouter'; ?></button>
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
                        <input type="hidden" name="utilisateur_id" id="deleteUserId">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <p>Êtes-vous sûr de vouloir supprimer l'utilisateur <strong id="deleteUserName"></strong> ?</p>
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
        <?php if (isset($edit_user)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                var modal = new bootstrap.Modal(document.getElementById('userModal'));
                modal.show();
            });
        <?php endif; ?>

        // Handle delete modal
        var deleteModal = document.getElementById('deleteModal');
        deleteModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var userId = button.getAttribute('data-user-id');
            var userName = button.getAttribute('data-user-name');
            
            document.getElementById('deleteUserId').value = userId;
            document.getElementById('deleteUserName').textContent = userName;
        });

        // Clear form when closing modal (for new entries)
        var userModal = document.getElementById('userModal');
        userModal.addEventListener('hidden.bs.modal', function () {
            // Reset the form if it was for adding new user
            if (!<?php echo isset($edit_user) ? 'true' : 'false'; ?>) {
                document.querySelector('#userModal form').reset();
            }
        });
    </script>
</body>
</html>