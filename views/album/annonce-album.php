<?php
// session_start();
require 'database/database.php';

// Gérer les soumissions de formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // === AJOUT D'ALBUM ===
        if (isset($_POST['action']) && $_POST['action'] === 'add') {
            $titre = htmlspecialchars($_POST['titre']);
            $code_annonce = htmlspecialchars($_POST['code_annonce']);
            $statut = htmlspecialchars($_POST['statut']);
            
            // Gestion de l'upload d'image
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $image = file_get_contents($_FILES['image']['tmp_name']);
                $type = $_FILES['image']['type'];
            } else {
                throw new Exception('Veuillez sélectionner une image.');
            }

            if (empty($titre) || empty($code_annonce) || empty($statut)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }

            // Vérifier si l'annonce existe
            $stmt = $con->prepare('SELECT COUNT(*) FROM annonces WHERE code = ?');
            $stmt->execute([$code_annonce]);
            if ($stmt->fetchColumn() == 0) {
                throw new Exception('L\'annonce sélectionnée n\'existe pas.');
            }

            $stmt = $con->prepare('INSERT INTO albums (titre, code_annonce, image, type, statut) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$titre, $code_annonce, $image, $type, $statut]);

            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout album', 'Albums', "Album ajouté: $titre", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Album ajouté avec succès.';
        }

        // === MODIFICATION D'ALBUM ===
        if (isset($_POST['action']) && $_POST['action'] === 'edit') {
            $id = $_POST['id'];
            $titre = htmlspecialchars($_POST['titre']);
            $code_annonce = htmlspecialchars($_POST['code_annonce']);
            $statut = htmlspecialchars($_POST['statut']);

            if (empty($titre) || empty($code_annonce) || empty($statut)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }

            // Gestion de l'image (optionnelle lors de l'édition)
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $image = file_get_contents($_FILES['image']['tmp_name']);
                $type = $_FILES['image']['type'];
                $sql = 'UPDATE albums SET titre = ?, code_annonce = ?, image = ?, type = ?, statut = ? WHERE id = ?';
                $params = [$titre, $code_annonce, $image, $type, $statut, $id];
            } else {
                $sql = 'UPDATE albums SET titre = ?, code_annonce = ?, statut = ? WHERE id = ?';
                $params = [$titre, $code_annonce, $statut, $id];
            }

            $stmt = $con->prepare($sql);
            $stmt->execute($params);

            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Modification album', 'Albums', "Album modifié: $titre", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Album modifié avec succès.';
        }

        // === SUPPRESSION D'ALBUM ===
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $id = $_POST['id'];
            
            $stmt = $con->prepare('SELECT titre FROM albums WHERE id = ?');
            $stmt->execute([$id]);
            $album = $stmt->fetch(PDO::FETCH_ASSOC);
            $titre_album = $album['titre'];

            $stmt = $con->prepare('DELETE FROM albums WHERE id = ?');
            $stmt->execute([$id]);

            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression album', 'Albums', "Album supprimé: $titre_album", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Album supprimé avec succès.';
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// === RECHERCHE ===
$search = $_POST['search'] ?? '';

// === PAGINATION ===
$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// === CONSTRUCTION WHERE ===
$where = '';
$params = [];

if (!empty($search)) {
    $where = "WHERE a.titre LIKE ? OR a.code_annonce LIKE ? OR an.titre LIKE ? OR a.statut LIKE ?";
    $searchTerm = "%$search%";
    $params = array_fill(0, 4, $searchTerm);
}

// === TOTAL & PAGINATION ===
$countStmt = $con->prepare("SELECT COUNT(*) FROM albums a 
                           LEFT JOIN annonces an ON a.code_annonce = an.code 
                           $where");
$countStmt->execute($params);
$totalAlbums = $countStmt->fetchColumn();
$totalPages = ceil($totalAlbums / $limit);

// === LISTE DES ALBUMS GROUPÉS PAR ANNONCE ===
$query = "SELECT a.*, an.titre as titre_annonce, an.description as description_annonce,
                 COUNT(a.id) as total_images,
                 MIN(a.id) as first_image_id
          FROM albums a 
          LEFT JOIN annonces an ON a.code_annonce = an.code 
          $where 
          GROUP BY a.code_annonce 
          ORDER BY an.titre ASC, a.titre ASC 
          LIMIT $limit OFFSET $offset";
$stmt = $con->prepare($query);
$stmt->execute($params);
$albumsGroupes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// === LISTE DES ANNONCES POUR SELECT ===
$stmt = $con->prepare('SELECT * FROM annonces ORDER BY titre');
$stmt->execute();
$annonces = $stmt->fetchAll(PDO::FETCH_ASSOC);

// === ÉDITION ===
$edit_album = null;
if (isset($_POST['edit_album_id'])) {
    $stmt = $con->prepare('SELECT a.*, an.titre as titre_annonce FROM albums a LEFT JOIN annonces an ON a.code_annonce = an.code WHERE a.id = ?');
    $stmt->execute([$_POST['edit_album_id']]);
    $edit_album = $stmt->fetch(PDO::FETCH_ASSOC);
}

// === DÉTAILS D'UNE ANNONCE ===
$details_annonce = null;
if (isset($_POST['view_annonce_code'])) {
    // Récupérer les détails de l'annonce
    $stmt = $con->prepare('SELECT * FROM annonces WHERE code = ?');
    $stmt->execute([$_POST['view_annonce_code']]);
    $details_annonce = $stmt->fetch(PDO::FETCH_ASSOC);

    // Récupérer tous les albums de cette annonce
    $stmt = $con->prepare('SELECT * FROM albums WHERE code_annonce = ? ORDER BY titre');
    $stmt->execute([$_POST['view_annonce_code']]);
    $albums_annonce = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Albums Groupés par Annonce</title>
    <?php include 'config/content.php'; ?>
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
            --light-red: #dc3545;
            --light-teal: #20c997;
        }

        .github-main { margin-left: 280px; padding: 0; background-color: var(--light-bg); flex: 1; display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        .github-content { padding: 24px; overflow-y: auto; margin-top: 70px; height: calc(100vh - 70px); }
        .github-header { padding-bottom: 16px; border-bottom: 1px solid var(--light-border); margin-bottom: 24px; }
        .github-card { background-color: var(--light-card-bg); border: 1px solid var(--light-border); border-radius: 8px; padding: 16px; transition: all 0.2s ease; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .github-card:hover { border-color: var(--light-blue); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }

        .github-btn { background-color: var(--light-green); color: white; border-radius: 6px; padding: 5px 10px; font-size: 12px; font-weight: 500; }
        .github-btn:hover { background-color: #2ea043; }
        .github-btn-outline { background-color: transparent; color: var(--light-text); border: 1px solid var(--light-border); border-radius: 6px; padding: 5px 10px; font-size: 12px; }
        .github-btn-outline:hover { background-color: var(--light-hover); }
        .github-btn-danger { background-color: #cf222e; color: white; border-radius: 6px; padding: 5px 10px; font-size: 12px; }
        .github-btn-danger:hover { background-color: #dc3545; }
        .github-btn-warning { background-color: #d4a72c; color: white; border-radius: 6px; padding: 5px 10px; font-size: 12px; }
        .github-btn-warning:hover { background-color: #e0b429; }
        .github-btn-info { background-color: var(--light-blue); color: white; border-radius: 6px; padding: 5px 10px; font-size: 12px; }
        .github-btn-info:hover { background-color: #0256c9; }

        .table-container { background: white; border-radius: 8px; border: 1px solid var(--light-border); overflow: hidden; }
        .table th { background-color: var(--light-hover); border-bottom: 2px solid var(--light-border); font-weight: 600; font-size: 14px; }
        .table td { font-size: 13px; vertical-align: middle; }

        .badge-success { background-color: var(--light-green); }
        .badge-danger { background-color: #cf222e; }
        .badge-warning { background-color: var(--light-orange); }
        .badge-info { background-color: var(--light-blue); }
        .badge-secondary { background-color: var(--light-text-secondary); }
        .badge-primary { background-color: var(--light-purple); }
        .badge-teal { background-color: var(--light-teal); }

        .pagination-container { background: white; border: 1px solid var(--light-border); border-top: none; border-radius: 0 0 8px 8px; padding: 16px; }
        .page-link { color: var(--light-text); border: 1px solid var(--light-border); }
        .page-link:hover { background-color: var(--light-hover); }
        .page-item.active .page-link { background-color: var(--light-green); border-color: var(--light-green); }

        .annonce-card { border-left: 4px solid var(--light-blue); transition: all 0.3s ease; }
        .annonce-card:hover { transform: translateX(5px); border-left-color: var(--light-green); }
        
        .image-preview { width: 80px; height: 60px; object-fit: cover; border-radius: 4px; border: 1px solid var(--light-border); }
        .image-preview-lg { width: 120px; height: 90px; object-fit: cover; border-radius: 6px; border: 2px solid var(--light-border); }
        
        .stats-card { background: linear-gradient(135deg, var(--light-blue), var(--light-purple)); color: white; border-radius: 8px; padding: 15px; margin-bottom: 16px; }
        .stats-number { font-size: 24px; font-weight: bold; margin-bottom: 5px; }
        .stats-label { font-size: 12px; opacity: 0.9; }

        @media (max-width: 991.98px) { .github-main { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">
                    <i class="bi bi-images text-primary"></i> Albums Groupés par Annonce
                </h4>
                <button class="github-btn" data-bs-toggle="modal" data-bs-target="#albumModal">
                    <i class="bi bi-plus-circle me-1"></i> Ajouter Album
                </button>
            </div>

            <?php if (isset($message)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Statistiques -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="stats-card">
                        <div class="stats-number"><?php echo number_format($totalAlbums); ?></div>
                        <div class="stats-label">Total Albums</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card" style="background: linear-gradient(135deg, var(--light-green), var(--light-teal));">
                        <div class="stats-number"><?php echo count($albumsGroupes); ?></div>
                        <div class="stats-label">Annonces avec Albums</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card" style="background: linear-gradient(135deg, var(--light-orange), #e0b429);">
                        <div class="stats-number"><?php echo count($annonces); ?></div>
                        <div class="stats-label">Total Annonces</div>
                    </div>
                </div>
            </div>

            <!-- Recherche -->
            <div class="github-card mb-4">
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <label class="form-label">Rechercher</label>
                        <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Rechercher par titre, code annonce, statut...">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn github-btn w-100">
                            <i class="bi bi-search"></i> Rechercher
                        </button>
                    </div>
                    <div class="col-md-2">
                        <a href="?clear=1" class="btn github-btn-outline w-100">
                            <i class="bi bi-arrow-clockwise"></i> Actualiser
                        </a>
                    </div>
                </form>
            </div>

            <!-- Liste des albums groupés par annonce -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Annonce</th>
                                <th>Code Annonce</th>
                                <th>Description</th>
                                <th>Nombre d'Images</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($albumsGroupes)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                        Aucun album trouvé
                                    </td>
                                </tr>
                            <?php else: foreach ($albumsGroupes as $groupe): ?>
                                <tr class="annonce-card">
                                    <td>
                                        <strong><?php echo htmlspecialchars($groupe['titre_annonce'] ?? 'N/A'); ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge badge-secondary"><?php echo htmlspecialchars($groupe['code_annonce']); ?></span>
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            <?php 
                                            $description = $groupe['description_annonce'] ?? 'Aucune description';
                                            echo strlen($description) > 100 ? substr(htmlspecialchars($description), 0, 100) . '...' : htmlspecialchars($description);
                                            ?>
                                        </small>
                                    </td>
                                    <td>
                                        <span class="badge badge-info"><?php echo $groupe['total_images']; ?> image(s)</span>
                                    </td>
                                    <td>
                                        <?php
                                        $statut_class = match($groupe['statut']) {
                                            'Actif' => 'badge-success',
                                            'Inactif' => 'badge-danger',
                                            'En attente' => 'badge-warning',
                                            default => 'badge-secondary'
                                        };
                                        ?>
                                        <span class="badge <?php echo $statut_class; ?>"><?php echo htmlspecialchars($groupe['statut']); ?></span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <!-- Voir les détails de l'annonce -->
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="view_annonce_code" value="<?php echo $groupe['code_annonce']; ?>">
                                                <button type="submit" class="btn github-btn-info" title="Voir les images">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </form>
                                            
                                            <!-- Ajouter un album à cette annonce -->
                                            <button type="button" class="btn github-btn" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#albumModal"
                                                    data-annonce-code="<?php echo $groupe['code_annonce']; ?>"
                                                    data-annonce-titre="<?php echo htmlspecialchars($groupe['titre_annonce'] ?? ''); ?>">
                                                <i class="bi bi-plus-lg"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="pagination-container">
                    <nav>
                        <ul class="pagination justify-content-center mb-0">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="page" value="<?php echo $page - 1; ?>">
                                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                    <button type="submit" class="page-link">Précédent</button>
                                </form>
                            </li>
                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="page" value="<?php echo $i; ?>">
                                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                        <button type="submit" class="page-link"><?php echo $i; ?></button>
                                    </form>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="page" value="<?php echo $page + 1; ?>">
                                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                    <button type="submit" class="page-link">Suivant</button>
                                </form>
                            </li>
                        </ul>
                    </nav>
                    <div class="text-center text-muted mt-2">
                        Page <?php echo $page; ?> sur <?php echo $totalPages; ?> - 
                        <?php echo $totalAlbums; ?> album(s) au total
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Section Détails Annonce -->
            <?php if (isset($details_annonce) && isset($albums_annonce)): ?>
            <div class="mt-5">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5>
                        <i class="bi bi-collection-play text-primary"></i>
                        Détails de l'annonce: <?php echo htmlspecialchars($details_annonce['titre']); ?>
                    </h5>
                    <span class="badge badge-secondary"><?php echo count($albums_annonce); ?> image(s)</span>
                </div>

                <div class="github-card mb-3">
                    <div class="row">
                        <div class="col-md-8">
                            <h6>Description:</h6>
                            <p class="text-muted"><?php echo htmlspecialchars($details_annonce['description'] ?? 'Aucune description'); ?></p>
                        </div>
                        <div class="col-md-4">
                            <div class="row text-center">
                                <div class="col-6">
                                    <small class="text-muted">Prix</small>
                                    <div class="fw-bold"><?php echo htmlspecialchars($details_annonce['prix'] ?? 'N/A'); ?></div>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted">Catégorie</small>
                                    <div class="fw-bold"><?php echo htmlspecialchars($details_annonce['categorie'] ?? 'N/A'); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Galerie d'images de l'annonce -->
                <div class="row">
                    <?php foreach ($albums_annonce as $album): ?>
                    <div class="col-md-3 mb-3">
                        <div class="card">
                            <img src="data:<?php echo $album['type']; ?>;base64,<?php echo base64_encode($album['image']); ?>" 
                                 class="card-img-top image-preview-lg" 
                                 alt="<?php echo htmlspecialchars($album['titre']); ?>">
                            <div class="card-body">
                                <h6 class="card-title"><?php echo htmlspecialchars($album['titre']); ?></h6>
                                <p class="card-text">
                                    <small class="text-muted">Statut: </small>
                                    <span class="badge <?php echo $album['statut'] === 'Actif' ? 'badge-success' : 'badge-danger'; ?>">
                                        <?php echo htmlspecialchars($album['statut']); ?>
                                    </span>
                                </p>
                                <div class="btn-group btn-group-sm w-100">
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="edit_album_id" value="<?php echo $album['id']; ?>">
                                        <button type="submit" class="btn github-btn-warning">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    </form>
                                    <button type="button" class="btn github-btn-danger" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#deleteModal"
                                            data-album-id="<?php echo $album['id']; ?>"
                                            data-album-titre="<?php echo htmlspecialchars($album['titre']); ?>">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Modal Ajout/Modification Album -->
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
                        <?php if ($edit_album): ?>
                            <input type="hidden" name="id" value="<?php echo $edit_album['id']; ?>">
                        <?php endif; ?>
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="titre" class="form-label">Titre de l'album <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="titre" name="titre" 
                                           value="<?php echo $edit_album['titre'] ?? ''; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="code_annonce" class="form-label">Annonce associée <span class="text-danger">*</span></label>
                                    <select class="form-control" id="code_annonce" name="code_annonce" required>
                                        <option value="">Sélectionner une annonce</option>
                                        <?php foreach ($annonces as $annonce): ?>
                                            <option value="<?php echo $annonce['code']; ?>" 
                                                <?php echo ($edit_album['code_annonce'] ?? '') === $annonce['code'] ? 'selected' : ''; ?>
                                                data-titre="<?php echo htmlspecialchars($annonce['titre']); ?>">
                                                <?php echo htmlspecialchars($annonce['titre']); ?> (<?php echo $annonce['code']; ?>)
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
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="image" class="form-label">
                                        Image <?php if (!$edit_album): ?><span class="text-danger">*</span><?php endif; ?>
                                    </label>
                                    <input type="file" class="form-control" id="image" name="image" 
                                           accept="image/*" <?php echo !$edit_album ? 'required' : ''; ?>>
                                    <div class="form-text">
                                        Formats acceptés: JPG, PNG, GIF. Taille max: 5MB.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Aperçu de l'image -->
                        <?php if ($edit_album && !empty($edit_album['image'])): ?>
                        <div class="row mt-3">
                            <div class="col-12">
                                <label class="form-label">Image actuelle:</label>
                                <div>
                                    <img src="data:<?php echo $edit_album['type']; ?>;base64,<?php echo base64_encode($edit_album['image']); ?>" 
                                         class="image-preview-lg" 
                                         alt="<?php echo htmlspecialchars($edit_album['titre']); ?>">
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn github-btn-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn"><?php echo $edit_album ? 'Modifier' : 'Ajouter'; ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Suppression -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmer la suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" id="deleteAlbumId">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <p>Supprimer l'album <strong id="deleteAlbumTitre"></strong> ?</p>
                        <p class="text-muted small">Cette action est irréversible.</p>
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
        <?php if ($edit_album): ?>
        document.addEventListener('DOMContentLoaded', () => new bootstrap.Modal('#albumModal').show());
        <?php endif; ?>

        // Pré-remplir le formulaire d'ajout avec l'annonce sélectionnée
        document.getElementById('albumModal').addEventListener('show.bs.modal', function (e) {
            const btn = e.relatedTarget;
            if (btn && btn.dataset.annonceCode) {
                document.getElementById('code_annonce').value = btn.dataset.annonceCode;
                document.getElementById('titre').focus();
            }
        });

        document.getElementById('deleteModal').addEventListener('show.bs.modal', function (e) {
            const btn = e.relatedTarget;
            this.querySelector('#deleteAlbumId').value = btn.dataset.albumId;
            this.querySelector('#deleteAlbumTitre').textContent = btn.dataset.albumTitre;
        });

        // Aperçu de l'image avant upload
        document.getElementById('image')?.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    // Créer ou mettre à jour l'aperçu
                    let preview = document.querySelector('.image-preview');
                    if (!preview) {
                        preview = document.createElement('img');
                        preview.className = 'image-preview-lg mt-2';
                        document.getElementById('image').parentNode.appendChild(preview);
                    }
                    preview.src = e.target.result;
                }
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html>