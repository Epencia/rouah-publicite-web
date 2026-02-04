<?php
//session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add or Update Album
        if (isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
            $titre = htmlspecialchars($_POST['titre']);
            $code_annonce = htmlspecialchars($_POST['code_annonce']);
            $statut = htmlspecialchars($_POST['statut']);
            $image = null;
            $type = !empty($_FILES['image']['name']) ? $_FILES['image']['type'] : 'image/png';

            // Handle image upload
            if (!empty($_FILES['image']['name'])) {
                // Check if file is an image
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                if (!in_array($_FILES['image']['type'], $allowed_types)) {
                    throw new Exception('Seules les images JPEG, PNG, GIF et WebP sont autorisées.');
                }
                
                // Check file size (max 5MB)
                if ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                    throw new Exception('La taille de l\'image ne doit pas dépasser 5MB.');
                }
                
                $image = file_get_contents($_FILES['image']['tmp_name']);
            }

            // Validate inputs
            if (empty($titre) || empty($code_annonce) || empty($statut)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }

            // Check if annonce exists
            $stmt = $con->prepare('SELECT COUNT(*) FROM annonces WHERE code = ?');
            $stmt->execute([$code_annonce]);
            if ($stmt->fetchColumn() === 0) {
                throw new Exception('L\'annonce spécifiée n\'existe pas.');
            }

            if ($_POST['action'] === 'add') {
                // Check if image is provided for new album
                if (!$image) {
                    throw new Exception('Une image est obligatoire pour créer un album.');
                }

                // Insert new album
                $stmt = $con->prepare('INSERT INTO albums (titre, code_annonce, image, type, statut) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$titre, $code_annonce, $image, $type, $statut]);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout album', 'Albums', "Album ajouté: $titre", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Album ajouté avec succès.';
            } else {
                // Update existing album
                $id = $_POST['id'];
                
                if ($image) {
                    $stmt = $con->prepare('UPDATE albums SET titre = ?, code_annonce = ?, image = ?, type = ?, statut = ? WHERE id = ?');
                    $stmt->execute([$titre, $code_annonce, $image, $type, $statut, $id]);
                } else {
                    $stmt = $con->prepare('UPDATE albums SET titre = ?, code_annonce = ?, statut = ? WHERE id = ?');
                    $stmt->execute([$titre, $code_annonce, $statut, $id]);
                }

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Modification album', 'Albums', "Album modifié: $titre", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Album modifié avec succès.';
            }
        }

        // Delete Album
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $id = $_POST['id'];
            
            // Get album info for audit
            $stmt = $con->prepare('SELECT titre FROM albums WHERE id = ?');
            $stmt->execute([$id]);
            $album_titre = $stmt->fetchColumn();

            $stmt = $con->prepare('DELETE FROM albums WHERE id = ?');
            $stmt->execute([$id]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression album', 'Albums', "Album supprimé: $album_titre", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Album supprimé avec succès.';
        }

        // Search Album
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

// Fetch album data for editing
$edit_album = null;
if (isset($_POST['edit_album_id'])) {
    $stmt = $con->prepare('SELECT a.*, ann.titre as annonce_titre 
                          FROM albums a 
                          LEFT JOIN annonces ann ON a.code_annonce = ann.code 
                          WHERE a.id = ?');
    $stmt->execute([$_POST['edit_album_id']]);
    $edit_album = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Fetch annonces for dropdown
$stmt = $con->prepare('SELECT code, titre FROM annonces ORDER BY titre');
$stmt->execute();
$annonces = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pagination parameters
$search = $_POST['search'] ?? '';
$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$limit = 10; // Number of records per page
$offset = ($page - 1) * $limit;

// Build query for albums with search and pagination
$where = '';
$params = [];
if (!empty($search)) {
    $where = 'WHERE a.titre LIKE ? OR a.code_annonce LIKE ? OR a.statut LIKE ? OR ann.titre LIKE ?';
    $searchTerm = "%$search%";
    $params = array_fill(0, 4, $searchTerm);
}

// Get total count for pagination
$countStmt = $con->prepare("SELECT COUNT(*) FROM albums a LEFT JOIN annonces ann ON a.code_annonce = ann.code $where");
$countStmt->execute($params);
$totalAlbums = $countStmt->fetchColumn();
$totalPages = ceil($totalAlbums / $limit);

// Fetch albums with pagination
$query = "SELECT a.*, ann.titre as annonce_titre 
          FROM albums a 
          LEFT JOIN annonces ann ON a.code_annonce = ann.code 
          $where 
          ORDER BY a.id DESC 
          LIMIT $limit OFFSET $offset";
$stmt = $con->prepare($query);
$stmt->execute($params);
$albums = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Liste des albums</title>
    <!-- Bootstrap 5 CSS -->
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

        .album-image {
            width: 80px;
            height: 60px;
            border-radius: 6px;
            object-fit: cover;
            border: 1px solid var(--light-border);
            transition: transform 0.2s ease;
        }

        .album-image:hover {
            transform: scale(1.8);
            z-index: 1000;
            position: relative;
        }

        .image-preview-container {
            max-height: 200px;
            overflow: hidden;
            border-radius: 6px;
            border: 1px solid var(--light-border);
        }

        .image-preview {
            max-width: 100%;
            max-height: 200px;
            object-fit: contain;
        }

        @media (max-width: 991.98px) {
            .github-main {
                margin-left: 0;
            }
            .github-card {
                width: 100%;
                max-width: 100%;
            }
            .album-image:hover {
                transform: scale(1.2);
            }
        }
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Liste des albums</h4>
                <div>
                    <button class="github-btn" data-bs-toggle="modal" data-bs-target="#albumModal">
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
                            <input type="text" class="form-control" name="search" placeholder="Rechercher par titre, code annonce, statut..." value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn github-btn-outline" type="submit" name="search_action">
                                <i class="bi bi-search"></i> Rechercher
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4 text-end">
                        <span class="text-muted"><?php echo $totalAlbums; ?> album(s) trouvé(s)</span>
                    </div>
                </form>
            </div>

            <!-- Albums Table -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Titre</th>
                                <th>Code Annonce</th>
                                <th>Annonce</th>
                                <th>Type</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($albums)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        <i class="bi bi-images display-4 d-block mb-2"></i>
                                        Aucun album trouvé
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($albums as $album): ?>
                                    <tr>
                                        <td>
                                            <?php if ($album['image']): ?>
                                                <img src="data:<?php echo htmlspecialchars($album['type']); ?>;base64,<?php echo base64_encode($album['image']); ?>" 
                                                     alt="Image album" 
                                                     class="album-image"
                                                     title="Cliquer pour agrandir">
                                            <?php else: ?>
                                                <div class="album-image bg-light d-flex align-items-center justify-content-center">
                                                    <i class="bi bi-image text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($album['titre']); ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge badge-primary"><?php echo htmlspecialchars($album['code_annonce']); ?></span>
                                        </td>
                                        <td>
                                            <small><?php echo htmlspecialchars($album['annonce_titre'] ?? 'N/A'); ?></small>
                                        </td>
                                        <td>
                                            <small class="text-muted"><?php echo htmlspecialchars($album['type']); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge <?php 
                                                echo $album['statut'] === 'Actif' ? 'badge-success' : 
                                                    ($album['statut'] === 'Inactif' ? 'badge-danger' : 'badge-warning'); 
                                            ?>">
                                                <?php echo htmlspecialchars($album['statut']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="edit_album_id" value="<?php echo $album['id']; ?>">
                                                    <button type="submit" class="btn github-btn-warning">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                </form>
                                                <button type="button" class="btn github-btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" data-album-id="<?php echo $album['id']; ?>" data-album-titre="<?php echo htmlspecialchars($album['titre']); ?>">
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
                        (<?php echo $totalAlbums; ?> album(s) au total)
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Add/Edit Album Modal -->
    <div class="modal fade" id="albumModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $edit_album ? 'Modifier Album' : 'Ajouter Album'; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?php echo $edit_album ? 'edit' : 'add'; ?>">
                        <input type="hidden" name="id" value="<?php echo $edit_album['id'] ?? ''; ?>">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="titre" class="form-label">Titre <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="titre" name="titre" value="<?php echo $edit_album['titre'] ?? ''; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="code_annonce" class="form-label">Code Annonce <span class="text-danger">*</span></label>
                                    <select class="form-control" id="code_annonce" name="code_annonce" required>
                                        <option value="">Sélectionnez une annonce</option>
                                        <?php foreach ($annonces as $annonce): ?>
                                            <option value="<?php echo htmlspecialchars($annonce['code']); ?>" 
                                                <?php echo ($edit_album['code_annonce'] ?? '') === $annonce['code'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($annonce['code'] . ' - ' . $annonce['titre']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="statut" class="form-label">Statut <span class="text-danger">*</span></label>
                                    <select class="form-control" id="statut" name="statut" required>
                                        <option value="Actif" <?php echo ($edit_album['statut'] ?? '') === 'Actif' ? 'selected' : ''; ?>>Actif</option>
                                        <option value="Inactif" <?php echo ($edit_album['statut'] ?? '') === 'Inactif' ? 'selected' : ''; ?>>Inactif</option>
                                        <option value="En attente" <?php echo ($edit_album['statut'] ?? '') === 'En attente' ? 'selected' : ''; ?>>En attente</option>
                                        <option value="Archivé" <?php echo ($edit_album['statut'] ?? '') === 'Archivé' ? 'selected' : ''; ?>>Archivé</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="image" class="form-label">Image <?php echo !$edit_album ? '<span class="text-danger">*</span>' : ''; ?></label>
                                    <input type="file" class="form-control" id="image" name="image" accept="image/*" <?php echo !$edit_album ? 'required' : ''; ?>>
                                    <div class="form-text">Formats acceptés: JPEG, PNG, GIF, WebP (max 5MB)</div>
                                </div>
                            </div>
                        </div>

                        <!-- Image Preview -->
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label class="form-label">Aperçu de l'image</label>
                                    <div class="image-preview-container" id="imagePreviewContainer">
                                        <?php if ($edit_album && $edit_album['image']): ?>
                                            <img src="data:<?php echo htmlspecialchars($edit_album['type']); ?>;base64,<?php echo base64_encode($edit_album['image']); ?>" 
                                                 alt="Preview" 
                                                 class="image-preview"
                                                 id="imagePreview">
                                        <?php else: ?>
                                            <div class="d-flex align-items-center justify-content-center h-100 text-muted" id="imagePreviewPlaceholder">
                                                <i class="bi bi-image me-2"></i>Aperçu de l'image
                                            </div>
                                            <img src="" alt="Preview" class="image-preview d-none" id="imagePreview">
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn github-btn-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn"><?php echo $edit_album ? 'Modifier' : 'Ajouter'; ?></button>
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
                        <input type="hidden" name="id" id="deleteAlbumId">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <p>Êtes-vous sûr de vouloir supprimer l'album <strong id="deleteAlbumTitre"></strong> ?</p>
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
    
    <script>
        // Auto-open modal if in edit mode
        <?php if (isset($edit_album)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                var modal = new bootstrap.Modal(document.getElementById('albumModal'));
                modal.show();
            });
        <?php endif; ?>

        // Handle delete modal
        var deleteModal = document.getElementById('deleteModal');
        deleteModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var albumId = button.getAttribute('data-album-id');
            var albumTitre = button.getAttribute('data-album-titre');
            
            document.getElementById('deleteAlbumId').value = albumId;
            document.getElementById('deleteAlbumTitre').textContent = albumTitre;
        });

        // Clear form when closing modal (for new entries)
        var albumModal = document.getElementById('albumModal');
        albumModal.addEventListener('hidden.bs.modal', function () {
            // Reset the form if it was for adding new album
            if (!<?php echo isset($edit_album) ? 'true' : 'false'; ?>) {
                document.querySelector('#albumModal form').reset();
                resetImagePreview();
            }
        });

        // Image preview functionality
        document.getElementById('image')?.addEventListener('change', function(e) {
            const file = e.target.files[0];
            const preview = document.getElementById('imagePreview');
            const placeholder = document.getElementById('imagePreviewPlaceholder');
            
            if (file) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.classList.remove('d-none');
                    if (placeholder) placeholder.classList.add('d-none');
                }
                
                reader.readAsDataURL(file);
            } else {
                resetImagePreview();
            }
        });

        function resetImagePreview() {
            const preview = document.getElementById('imagePreview');
            const placeholder = document.getElementById('imagePreviewPlaceholder');
            
            preview.classList.add('d-none');
            preview.src = '';
            if (placeholder) placeholder.classList.remove('d-none');
        }

        // File validation
        document.querySelector('#albumModal form')?.addEventListener('submit', function(e) {
            const fileInput = document.getElementById('image');
            const file = fileInput.files[0];
            
            // For new albums, file is required
            if (!<?php echo isset($edit_album) ? 'true' : 'false'; ?> && !file) {
                e.preventDefault();
                alert('Veuillez sélectionner une image pour l\'album.');
                return;
            }
            
            if (file) {
                // Check file type
                const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                if (!allowedTypes.includes(file.type)) {
                    e.preventDefault();
                    alert('Seules les images JPEG, PNG, GIF et WebP sont autorisées.');
                    return;
                }
                
                // Check file size (5MB)
                if (file.size > 5 * 1024 * 1024) {
                    e.preventDefault();
                    alert('La taille de l\'image ne doit pas dépasser 5MB.');
                    return;
                }
            }
        });
    </script>
</body>
</html>