<?php
//session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add or Update Article
        if (isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
            $article_id = $_POST['article_id'] ?? uniqid('ART_');
            $titre = htmlspecialchars($_POST['titre']);
            $description = htmlspecialchars($_POST['description']);
            $prix = htmlspecialchars($_POST['prix'] ?? '0');
            $devise = htmlspecialchars($_POST['devise']);
            $quantite = htmlspecialchars($_POST['quantite'] ?? '0');
            $youtube_url = htmlspecialchars($_POST['youtube_url']);
            $utilisateur_id = $_POST['utilisateur_id'];
            $etat = htmlspecialchars($_POST['etat']);
            $photo = null;
            $type_photo = !empty($_FILES['photo']['name']) ? $_FILES['photo']['type'] : null;

            // Handle photo upload
            if (!empty($_FILES['photo']['name'])) {
                // Validate image type
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                if (!in_array($_FILES['photo']['type'], $allowed_types)) {
                    throw new Exception('Type de fichier non autorisé. Seuls JPEG, PNG, GIF et WebP sont acceptés.');
                }
                
                // Check file size (max 5MB)
                if ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
                    throw new Exception('La taille de l\'image ne doit pas dépasser 5MB.');
                }
                
                $photo = file_get_contents($_FILES['photo']['tmp_name']);
            }

            // Validate inputs
            if (empty($titre) || empty($prix) || empty($quantite) || empty($devise) || empty($etat) || empty($utilisateur_id)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }

            if (!is_numeric($prix) || $prix < 0) {
                throw new Exception('Le prix doit être un nombre positif.');
            }

            if (!is_numeric($quantite) || $quantite < 0) {
                throw new Exception('La quantité doit être un nombre positif.');
            }

            // Validate YouTube URL if provided
            if (!empty($youtube_url) && !preg_match('/^(https?\:\/\/)?(www\.)?(youtube\.com|youtu\.?be)\/.+$/', $youtube_url)) {
                throw new Exception('URL YouTube invalide.');
            }

            if ($_POST['action'] === 'add') {
                // Insert new article
                $stmt = $con->prepare('INSERT INTO articles (article_id, titre, description, prix, devise, quantite, youtube_url, photo, type_photo, utilisateur_id, etat) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$article_id, $titre, $description, $prix, $devise, $quantite, $youtube_url, $photo, $type_photo, $utilisateur_id, $etat]);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout article', 'Articles', "Article ajouté: $article_id", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Article ajouté avec succès.';
            } else {
                // Update existing article
                $sql = 'UPDATE articles SET titre = ?, description = ?, prix = ?, devise = ?, quantite = ?, youtube_url = ?, utilisateur_id = ?, etat = ?';
                $params = [$titre, $description, $prix, $devise, $quantite, $youtube_url, $utilisateur_id, $etat];
                
                if ($photo) {
                    $sql .= ', photo = ?, type_photo = ?';
                    $params[] = $photo;
                    $params[] = $type_photo;
                }
                
                $sql .= ' WHERE article_id = ?';
                $params[] = $article_id;

                $stmt = $con->prepare($sql);
                $stmt->execute($params);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Modification article', 'Articles', "Article modifié: $article_id", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Article modifié avec succès.';
            }
        }

        // Delete Article
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $article_id = $_POST['article_id'];
            $stmt = $con->prepare('DELETE FROM articles WHERE article_id = ?');
            $stmt->execute([$article_id]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression article', 'Articles', "Article supprimé: $article_id", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Article supprimé avec succès.';
        }

        // Search Article
        if (isset($_POST['search_action'])) {
            $search = $_POST['search'] ?? '';
            $selected_user = $_POST['selected_user'] ?? '';
            $page = $_POST['page'] ?? 1;
        }

        // Pagination
        if (isset($_POST['page_action'])) {
            $page = $_POST['page'] ?? 1;
            $search = $_POST['search'] ?? '';
            $selected_user = $_POST['selected_user'] ?? '';
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch article data for editing
$edit_article = null;
if (isset($_POST['edit_article_id'])) {
    $stmt = $con->prepare('SELECT * FROM articles WHERE article_id = ?');
    $stmt->execute([$_POST['edit_article_id']]);
    $edit_article = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Récupérer la liste des utilisateurs pour le sélecteur
$stmt = $con->prepare('SELECT utilisateur_id, nom_prenom FROM utilisateurs ORDER BY nom_prenom');
$stmt->execute();
$utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les articles par prix croissant (du plus bas au plus élevé)
$prixBasQuery = "
    SELECT 
        a.article_id,
        a.titre,
        a.description,
        a.prix,
        a.devise,
        a.quantite,
        a.youtube_url,
        a.photo,
        a.type_photo,
        a.etat,
        u.nom_prenom
    FROM 
        articles a
    LEFT JOIN 
        utilisateurs u ON a.utilisateur_id = u.utilisateur_id
    WHERE 
        a.etat = 'Actif'
    ORDER BY 
        CAST(a.prix AS DECIMAL(10,2)) ASC,
        a.titre ASC
    LIMIT 10
";

$stmt = $con->prepare($prixBasQuery);
$stmt->execute();
$prixBas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les articles par prix décroissant (du plus élevé au plus bas)
$prixEleveQuery = "
    SELECT 
        a.article_id,
        a.titre,
        a.description,
        a.prix,
        a.devise,
        a.quantite,
        a.youtube_url,
        a.photo,
        a.type_photo,
        a.etat,
        u.nom_prenom
    FROM 
        articles a
    LEFT JOIN 
        utilisateurs u ON a.utilisateur_id = u.utilisateur_id
    WHERE 
        a.etat = 'Actif'
    ORDER BY 
        CAST(a.prix AS DECIMAL(10,2)) DESC,
        a.titre ASC
    LIMIT 10
";

$stmt = $con->prepare($prixEleveQuery);
$stmt->execute();
$prixEleve = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les statistiques générales des prix
$statsPrixQuery = "
    SELECT 
        COUNT(*) as total_articles,
        MIN(CAST(prix AS DECIMAL(10,2))) as prix_min,
        MAX(CAST(prix AS DECIMAL(10,2))) as prix_max,
        AVG(CAST(prix AS DECIMAL(10,2))) as prix_moyen,
        COUNT(DISTINCT devise) as devises_différentes
    FROM 
        articles
    WHERE 
        etat = 'Actif'
";

$stmt = $con->prepare($statsPrixQuery);
$stmt->execute();
$statsPrix = $stmt->fetch(PDO::FETCH_ASSOC);

// Pagination parameters pour la liste normale
$search = $_POST['search'] ?? '';
$selected_user = $_POST['selected_user'] ?? '';
$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build query for articles with search, user filter and pagination
$where = 'WHERE 1=1';
$params = [];
if (!empty($search)) {
    $where .= ' AND (a.titre LIKE ? OR a.description LIKE ?)';
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}
if (!empty($selected_user)) {
    $where .= ' AND a.utilisateur_id = ?';
    $params[] = $selected_user;
}

// Get total count for pagination
$countStmt = $con->prepare("SELECT COUNT(*) FROM articles a $where");
$countStmt->execute($params);
$totalArticles = $countStmt->fetchColumn();
$totalPages = ceil($totalArticles / $limit);

// Fetch articles with pagination
$query = "SELECT a.*, u.nom_prenom 
          FROM articles a 
          LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id 
          $where 
          ORDER BY a.prix ASC 
          LIMIT $limit OFFSET $offset";
$stmt = $con->prepare($query);
$stmt->execute($params);
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Top prix</title>

    <!-- Bootstrap 5 CSS -->
    <?php include 'config/content.php'; ?>
    <style>
        :root {
            --light-bg: #f6f8fa;
            --light-card-bg: #ffffff;
            --light-border: #d0d7de;
            --light-text: #1f2328;
            --light-hover: #f3f4f6;
            --light-blue: #0969da;
            --light-green: #1a7f37;
            --light-orange: #d4a72c;
            --light-purple: #8250df;
            --light-red: #cf222e;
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

        .github-btn {
            background-color: var(--light-green);
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 6px 12px;
            font-size: 13px;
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
            padding: 6px 12px;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn-outline:hover {
            background-color: var(--light-hover);
            border-color: var(--light-text);
        }

        .github-btn-danger {
            background-color: var(--light-red);
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 6px 12px;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn-danger:hover {
            background-color: #dc3545;
            border-color: rgba(27, 31, 36, 0.15);
        }

        .github-btn-warning {
            background-color: var(--light-orange);
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 6px 12px;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn-warning:hover {
            background-color: #e0b429;
            border-color: rgba(27, 31, 36, 0.15);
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

        .article-image-sm {
            width: 50px;
            height: 50px;
            border-radius: 4px;
            object-fit: cover;
            border: 1px solid var(--light-border);
        }

        .badge-success {
            background-color: var(--light-green);
        }

        .badge-danger {
            background-color: var(--light-red);
        }

        .badge-warning {
            background-color: var(--light-orange);
        }

        .badge-info {
            background-color: var(--light-blue);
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

        .price-tag {
            font-weight: bold;
            color: var(--light-green);
        }

        .price-tag-low {
            font-weight: bold;
            color: var(--light-green);
            background-color: #d1f7e4;
            padding: 4px 8px;
            border-radius: 4px;
        }

        .price-tag-high {
            font-weight: bold;
            color: var(--light-red);
            background-color: #ffe0e0;
            padding: 4px 8px;
            border-radius: 4px;
        }

        .stats-card {
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            color: white;
        }

        .stats-card-min {
            background: linear-gradient(135deg, #1a7f37 0%, #2ea043 100%);
        }

        .stats-card-max {
            background: linear-gradient(135deg, #cf222e 0%, #dc3545 100%);
        }

        .stats-card-avg {
            background: linear-gradient(135deg, #0969da 0%, #1b8efa 100%);
        }

        .stats-card-count {
            background: linear-gradient(135deg, #8250df 0%, #a375f5 100%);
        }

        .stats-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .stats-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .price-rank {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: var(--light-green);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 0.9rem;
        }

        .rank-1 { background: #FFD700; color: #000; }
        .rank-2 { background: #C0C0C0; color: #000; }
        .rank-3 { background: #CD7F32; color: #000; }

        .price-category {
            font-size: 0.8rem;
            padding: 2px 6px;
            border-radius: 3px;
            margin-left: 5px;
        }

        .category-low {
            background-color: #d1f7e4;
            color: var(--light-green);
        }

        .category-high {
            background-color: #ffe0e0;
            color: var(--light-red);
        }

        @media (max-width: 991.98px) {
            .github-main {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Top Prix</h4>
                <div>
                    <button class="github-btn" data-bs-toggle="modal" data-bs-target="#articleModal">
                        <i class="bi bi-plus-circle me-1"></i> Ajouter un article
                    </button>
                </div>
            </div>

            <?php if (isset($message)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Statistiques des Prix -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="stats-card stats-card-min">
                        <div class="stats-number"><?php echo number_format($statsPrix['prix_min'] ?? 0, 0, ',', ' '); ?> FCFA</div>
                        <div class="stats-label">Prix Minimum</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card stats-card-max">
                        <div class="stats-number"><?php echo number_format($statsPrix['prix_max'] ?? 0, 0, ',', ' '); ?> FCFA</div>
                        <div class="stats-label">Prix Maximum</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card stats-card-avg">
                        <div class="stats-number"><?php echo number_format($statsPrix['prix_moyen'] ?? 0, 0, ',', ' '); ?> FCFA</div>
                        <div class="stats-label">Prix Moyen</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card stats-card-count">
                        <div class="stats-number"><?php echo $statsPrix['total_articles'] ?? 0; ?></div>
                        <div class="stats-label">Articles Actifs</div>
                    </div>
                </div>
            </div>

            <!-- Classement par Prix -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="github-card">
                        <h5 class="github-card-title">
                            <i class="bi bi-arrow-down-circle-fill text-success me-2"></i>
                            Top 10 des Prix les Plus Bas
                        </h5>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Article</th>
                                        <th>Prix</th>
                                        <th>Quantité</th>
                                        <th>Vendeur</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($prixBas)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-3">
                                                Aucun article actif trouvé
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($prixBas as $index => $article): ?>
                                            <tr>
                                                <td>
                                                    <div class="price-rank <?php echo $index < 3 ? 'rank-' . ($index + 1) : ''; ?>">
                                                        <?php echo $index + 1; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <?php if ($article['photo']): ?>
                                                            <img src="data:<?php echo htmlspecialchars($article['type_photo']); ?>;base64,<?php echo base64_encode($article['photo']); ?>" alt="Image article" class="article-image-sm me-2">
                                                        <?php else: ?>
                                                            <div class="article-image-sm bg-light d-flex align-items-center justify-content-center me-2">
                                                                <i class="bi bi-image text-muted"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($article['titre']); ?></strong>
                                                            <br>
                                                            <small class="text-muted">
                                                                <?php 
                                                                $description = htmlspecialchars($article['description']);
                                                                echo strlen($description) > 30 ? substr($description, 0, 30) . '...' : $description;
                                                                ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="price-tag-low">
                                                        <?php echo number_format($article['prix'], 0, ',', ' '); ?> <?php echo htmlspecialchars($article['devise']); ?>
                                                    </span>
                                                    <span class="price-category category-low">Bas</span>
                                                </td>
                                                <td>
                                                    <span class="badge <?php echo $article['quantite'] > 0 ? 'badge-success' : 'badge-danger'; ?>">
                                                        <?php echo htmlspecialchars($article['quantite']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <small><?php echo htmlspecialchars($article['nom_prenom'] ?? 'N/A'); ?></small>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="github-card">
                        <h5 class="github-card-title">
                            <i class="bi bi-arrow-up-circle-fill text-danger me-2"></i>
                            Top 10 des Prix les Plus Élevés
                        </h5>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Article</th>
                                        <th>Prix</th>
                                        <th>Quantité</th>
                                        <th>Vendeur</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($prixEleve)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-3">
                                                Aucun article actif trouvé
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($prixEleve as $index => $article): ?>
                                            <tr>
                                                <td>
                                                    <div class="price-rank <?php echo $index < 3 ? 'rank-' . ($index + 1) : ''; ?>">
                                                        <?php echo $index + 1; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <?php if ($article['photo']): ?>
                                                            <img src="data:<?php echo htmlspecialchars($article['type_photo']); ?>;base64,<?php echo base64_encode($article['photo']); ?>" alt="Image article" class="article-image-sm me-2">
                                                        <?php else: ?>
                                                            <div class="article-image-sm bg-light d-flex align-items-center justify-content-center me-2">
                                                                <i class="bi bi-image text-muted"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($article['titre']); ?></strong>
                                                            <br>
                                                            <small class="text-muted">
                                                                <?php 
                                                                $description = htmlspecialchars($article['description']);
                                                                echo strlen($description) > 30 ? substr($description, 0, 30) . '...' : $description;
                                                                ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="price-tag-high">
                                                        <?php echo number_format($article['prix'], 0, ',', ' '); ?> <?php echo htmlspecialchars($article['devise']); ?>
                                                    </span>
                                                    <span class="price-category category-high">Élevé</span>
                                                </td>
                                                <td>
                                                    <span class="badge <?php echo $article['quantite'] > 0 ? 'badge-success' : 'badge-danger'; ?>">
                                                        <?php echo htmlspecialchars($article['quantite']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <small><?php echo htmlspecialchars($article['nom_prenom'] ?? 'N/A'); ?></small>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Search and Filter Section -->
            <div class="github-card mb-4">
                <form method="POST" class="row align-items-center">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="selected_user" class="form-label">Filtrer par utilisateur</label>
                            <select class="form-control" id="selected_user" name="selected_user">
                                <option value="">Tous les utilisateurs</option>
                                <?php foreach ($utilisateurs as $utilisateur): ?>
                                    <option value="<?php echo htmlspecialchars($utilisateur['utilisateur_id']); ?>" 
                                        <?php echo $selected_user === $utilisateur['utilisateur_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($utilisateur['nom_prenom']); ?>
                                    </option>
                                <?php endforeach; ?>
                                ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="search" class="form-label">Recherche</label>
                            <div class="input-group">
                                <input type="text" class="form-control" name="search" placeholder="Rechercher par titre ou description..." value="<?php echo htmlspecialchars($search); ?>">
                                <button class="btn github-btn-outline" type="submit" name="search_action">
                                    <i class="bi bi-search"></i> Rechercher
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 text-end">
                        <div class="mb-3">
                            <label class="form-label">&nbsp;</label>
                            <div>
                                <span class="text-muted"><?php echo $totalArticles; ?> article(s)</span>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Articles Table -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Titre</th>
                                <th>Description</th>
                                <th>Prix</th>
                                <th>Quantité</th>
                                <th>Vidéo YouTube</th>
                                <th>Créé par</th>
                                <th>État</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($articles)): ?>
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">
                                        <i class="bi bi-box display-4 d-block mb-2"></i>
                                        Aucun article trouvé
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($articles as $article): ?>
                                    <tr>
                                        <td>
                                            <?php if ($article['photo']): ?>
                                                <img src="data:<?php echo htmlspecialchars($article['type_photo']); ?>;base64,<?php echo base64_encode($article['photo']); ?>" alt="Image article" class="article-image-sm">
                                            <?php else: ?>
                                                <div class="article-image-sm bg-light d-flex align-items-center justify-content-center">
                                                    <i class="bi bi-image text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($article['titre']); ?></strong>
                                        </td>
                                        <td>
                                            <?php 
                                            $description = htmlspecialchars($article['description']);
                                            echo strlen($description) > 50 ? substr($description, 0, 50) . '...' : $description;
                                            ?>
                                        </td>
                                        <td>
                                            <span class="price-tag">
                                                <?php echo number_format($article['prix'], 0, ',', ' '); ?> <?php echo htmlspecialchars($article['devise']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $article['quantite'] > 0 ? 'badge-success' : 'badge-danger'; ?>">
                                                <?php echo htmlspecialchars($article['quantite']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($article['youtube_url']): ?>
                                                <a href="<?php echo htmlspecialchars($article['youtube_url']); ?>" target="_blank" class="btn github-btn-outline btn-sm">
                                                    <i class="bi bi-youtube me-1"></i>Voir
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small><?php echo htmlspecialchars($article['nom_prenom'] ?? 'N/A'); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $article['etat'] === 'Actif' ? 'badge-success' : 'badge-danger'; ?>">
                                                <?php echo htmlspecialchars($article['etat']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="edit_article_id" value="<?php echo $article['article_id']; ?>">
                                                    <input type="hidden" name="selected_user" value="<?php echo htmlspecialchars($selected_user); ?>">
                                                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                                    <input type="hidden" name="page" value="<?php echo $page; ?>">
                                                    <button type="submit" class="btn github-btn-warning">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                </form>
                                                <button type="button" class="btn github-btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" data-article-id="<?php echo $article['article_id']; ?>" data-article-name="<?php echo htmlspecialchars($article['titre']); ?>">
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
                                    <input type="hidden" name="selected_user" value="<?php echo htmlspecialchars($selected_user); ?>">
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
                                        <input type="hidden" name="selected_user" value="<?php echo htmlspecialchars($selected_user); ?>">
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
                                    <input type="hidden" name="selected_user" value="<?php echo htmlspecialchars($selected_user); ?>">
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
                        (<?php echo $totalArticles; ?> article(s) au total)
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Les modals (articleModal et deleteModal) restent identiques -->
    <!-- Add/Edit Article Modal -->
    <div class="modal fade" id="articleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $edit_article ? 'Modifier Article' : 'Ajouter Article'; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?php echo $edit_article ? 'edit' : 'add'; ?>">
                        <input type="hidden" name="article_id" value="<?php echo $edit_article['article_id'] ?? ''; ?>">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="selected_user" value="<?php echo htmlspecialchars($selected_user); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="titre" class="form-label">Titre <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="titre" name="titre" value="<?php echo $edit_article['titre'] ?? ''; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="prix" class="form-label">Prix <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="prix" name="prix" step="0.01" min="0" value="<?php echo $edit_article['prix'] ?? '0'; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="devise" class="form-label">Devise <span class="text-danger">*</span></label>
                                    <select class="form-control" id="devise" name="devise" required>
                                        <option value="FCFA" <?php echo ($edit_article['devise'] ?? '') === 'FCFA' ? 'selected' : ''; ?>>FCFA</option>
                                        <option value="EUR" <?php echo ($edit_article['devise'] ?? '') === 'EUR' ? 'selected' : ''; ?>>EUR</option>
                                        <option value="USD" <?php echo ($edit_article['devise'] ?? '') === 'USD' ? 'selected' : ''; ?>>USD</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="utilisateur_id" class="form-label">Utilisateur <span class="text-danger">*</span></label>
                                    <select class="form-control" id="utilisateur_id" name="utilisateur_id" required>
                                        <option value="">Sélectionner un utilisateur</option>
                                        <?php foreach ($utilisateurs as $utilisateur): ?>
                                            <option value="<?php echo htmlspecialchars($utilisateur['utilisateur_id']); ?>" 
                                                <?php echo ($edit_article['utilisateur_id'] ?? '') === $utilisateur['utilisateur_id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($utilisateur['nom_prenom']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="quantite" class="form-label">Quantité <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="quantite" name="quantite" min="0" value="<?php echo $edit_article['quantite'] ?? '0'; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="youtube_url" class="form-label">URL YouTube</label>
                                    <input type="url" class="form-control" id="youtube_url" name="youtube_url" placeholder="https://www.youtube.com/watch?v=..." value="<?php echo $edit_article['youtube_url'] ?? ''; ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="etat" class="form-label">État <span class="text-danger">*</span></label>
                                    <select class="form-control" id="etat" name="etat" required>
                                        <option value="Actif" <?php echo ($edit_article['etat'] ?? '') === 'Actif' ? 'selected' : ''; ?>>Actif</option>
                                        <option value="Inactif" <?php echo ($edit_article['etat'] ?? '') === 'Inactif' ? 'selected' : ''; ?>>Inactif</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"><?php echo $edit_article['description'] ?? ''; ?></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="photo" class="form-label">Image de l'article</label>
                                    <input type="file" class="form-control" id="photo" name="photo" accept="image/*">
                                    <div class="form-text">Formats acceptés: JPEG, PNG, GIF, WebP (max 5MB)</div>
                                    <?php if ($edit_article && $edit_article['photo']): ?>
                                        <div class="mt-2">
                                            <img src="data:<?php echo htmlspecialchars($edit_article['type_photo']); ?>;base64,<?php echo base64_encode($edit_article['photo']); ?>" alt="Image article" style="max-width: 200px; border-radius: 4px;">
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn github-btn-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn"><?php echo $edit_article ? 'Modifier' : 'Ajouter'; ?></button>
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
                        <input type="hidden" name="article_id" id="deleteArticleId">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="selected_user" value="<?php echo htmlspecialchars($selected_user); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <p>Êtes-vous sûr de vouloir supprimer l'article <strong id="deleteArticleName"></strong> ?</p>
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
        <?php if (isset($edit_article)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                var modal = new bootstrap.Modal(document.getElementById('articleModal'));
                modal.show();
            });
        <?php endif; ?>

        // Handle delete modal
        var deleteModal = document.getElementById('deleteModal');
        deleteModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var articleId = button.getAttribute('data-article-id');
            var articleName = button.getAttribute('data-article-name');
            
            document.getElementById('deleteArticleId').value = articleId;
            document.getElementById('deleteArticleName').textContent = articleName;
        });

        // Clear form when closing modal (for new entries)
        var articleModal = document.getElementById('articleModal');
        articleModal.addEventListener('hidden.bs.modal', function () {
            // Reset the form if it was for adding new article
            if (!<?php echo isset($edit_article) ? 'true' : 'false'; ?>) {
                document.querySelector('#articleModal form').reset();
            }
        });
    </script>
</body>
</html>