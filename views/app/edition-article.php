<?php
////session_start();
header("Content-Type: text/html; charset=utf-8");
date_default_timezone_set('UTC');

// Check if user is authenticated
if (!isset($_SESSION['utilisateur_id'])) {
    header("Location: login.php");
    exit;
}

try {
    require 'database/database.php';
    if (!isset($con) || !$con) {
        throw new Exception('Connexion à la base de données introuvable');
    }
} catch (Exception $e) {
    die("Erreur de connexion à la base de données: " . $e->getMessage());
}

// Handle form submissions
$message = '';
$message_type = ''; // success, error

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add':
            // Handle Add article
            if (
                isset($_POST['titre']) && !empty($_POST['titre']) &&
                isset($_POST['description']) && !empty($_POST['description']) &&
                isset($_POST['prix']) && is_numeric($_POST['prix']) &&
                isset($_POST['devise']) && !empty($_POST['devise']) &&
                isset($_POST['quantite']) && is_numeric($_POST['quantite'])
            ) {
                $article_id = "ART".uniqid().time();
                $titre = $_POST['titre'];
                $description = $_POST['description'];
                $prix = (float)$_POST['prix'];
                $devise = $_POST['devise'];
                $quantite = (int)$_POST['quantite'];
                $youtube_url = $_POST['youtube_url'] ?? '';
                $etat = $_POST['etat'] ?? 'Actif';
                $utilisateur_id = $_SESSION['utilisateur_id'];

                // verifier si l'utilisateur a une licence et possède 4 produits
                    $stmt = $con->prepare("SELECT 
    u.utilisateur_id,
    u.nom_prenom,
    u.matricule,
    COUNT(a.article_id) AS nombre_articles
FROM utilisateurs u
LEFT JOIN articles a 
    ON u.utilisateur_id = a.utilisateur_id
LEFT JOIN licences l 
    ON u.utilisateur_id = l.utilisateur_id
    AND CURDATE() BETWEEN l.date_debut AND l.date_fin
WHERE 
    u.matricule = :matricule
    AND (l.code_licence IS NULL)
GROUP BY 
    u.utilisateur_id, u.nom_prenom, u.matricule
HAVING 
    COUNT(a.article_id) >= 4");
                    $stmt->bindParam(':matricule',$_SESSION['utilisateur_id']);
                    $stmt->execute();
                    $sol = $stmt->fetchAll();
                    if(empty($sol))
                    { 

                try {
                    
                    // Handle main image upload
                    $photo = null;
                    $type_photo = 'image/jpeg';
                    if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === UPLOAD_ERR_OK) {
                        $photo = file_get_contents($_FILES['main_image']['tmp_name']);
                        $type_photo = $_FILES['main_image']['type'] ?? 'image/jpeg';
                    }

                    $stmt = $con->prepare("
                        INSERT INTO articles 
                        (article_id, titre, description, prix, devise, quantite, youtube_url, photo, type_photo, utilisateur_id, etat)
                        VALUES (:article_id, :titre, :description, :prix, :devise, :quantite, :youtube_url, :photo, :type_photo, :utilisateur_id, :etat)
                    ");
                    $success = $stmt->execute([
                        ':article_id' => $article_id,
                        ':titre' => $titre,
                        ':description' => $description,
                        ':prix' => $prix,
                        ':devise' => $devise,
                        ':quantite' => $quantite,
                        ':youtube_url' => $youtube_url,
                        ':photo' => $photo,
                        ':type_photo' => $type_photo,
                        ':utilisateur_id' => $utilisateur_id,
                        ':etat' => $etat
                    ]);

                    // Handle album images
                    if ($success) {
                        for ($i = 1; $i <= 3; $i++) {
                            if (isset($_FILES["album_image_$i"]) && $_FILES["album_image_$i"]['error'] === UPLOAD_ERR_OK) {
                                $image_data = file_get_contents($_FILES["album_image_$i"]['tmp_name']);
                                $image_type = $_FILES["album_image_$i"]['type'] ?? 'image/jpeg';
                                
                                $albumStmt = $con->prepare("
                                    INSERT INTO albums (code_annonce, image, type, statut)
                                    VALUES (:code, :image, :type, 'Actif')
                                ");
                                $albumStmt->execute([
                                    ':code' => $article_id,
                                    ':image' => $image_data,
                                    ':type' => $image_type
                                ]);
                            }
                        }
                    }

                    $message = 'Article ajouté avec succès';
                    $message_type = 'success';
                
                } catch (Exception $e) {
                    $message = 'Erreur lors de l\'ajout: ' . $e->getMessage();
                    $message_type = 'error';
                }
                }else{
                    $message = 'Vous avez atteint la limite de 4 articles autorisés avec le forfait gratuit. Pour continuer à ajouter de nouveaux produits, veuillez passer au forfait premium à 2 000 FCFA par mois.';
                    $message_type = 'error';
                }
            } else {
                $message = 'Veuillez remplir tous les champs obligatoires';
                $message_type = 'error';
            }
            break;

        case 'update':
            // Handle Update article
            if (isset($_POST['article_id']) && !empty($_POST['article_id'])) {
                $article_id = $_POST['article_id'];
                $titre = $_POST['titre'] ?? '';
                $description = $_POST['description'] ?? '';
                $prix = isset($_POST['prix']) ? (float)$_POST['prix'] : null;
                $devise = $_POST['devise'] ?? '';
                $quantite = isset($_POST['quantite']) ? (int)$_POST['quantite'] : null;
                $youtube_url = $_POST['youtube_url'] ?? '';
                $etat = $_POST['etat'] ?? 'Actif';

                try {
                    $fields = [];
                    $params = [':article_id' => $article_id];
                    
                    if (!empty($titre)) {
                        $fields[] = "titre = :titre";
                        $params[':titre'] = $titre;
                    }
                    if (!empty($description)) {
                        $fields[] = "description = :description";
                        $params[':description'] = $description;
                    }
                    if ($prix !== null) {
                        $fields[] = "prix = :prix";
                        $params[':prix'] = $prix;
                    }
                    if (!empty($devise)) {
                        $fields[] = "devise = :devise";
                        $params[':devise'] = $devise;
                    }
                    if ($quantite !== null) {
                        $fields[] = "quantite = :quantite";
                        $params[':quantite'] = $quantite;
                    }
                    $fields[] = "youtube_url = :youtube_url";
                    $params[':youtube_url'] = $youtube_url;
                    $fields[] = "etat = :etat";
                    $params[':etat'] = $etat;

                    // Handle main image update
                    if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === UPLOAD_ERR_OK) {
                        $photo = file_get_contents($_FILES['main_image']['tmp_name']);
                        $type_photo = $_FILES['main_image']['type'] ?? 'image/jpeg';
                        $fields[] = "photo = :photo";
                        $fields[] = "type_photo = :type_photo";
                        $params[':photo'] = $photo;
                        $params[':type_photo'] = $type_photo;
                    }

                    if (!empty($fields)) {
                        // Delete existing albums
                        $stmt = $con->prepare("DELETE FROM albums WHERE code_annonce = :code");
                        $stmt->execute([':code' => $article_id]);

                        // Update article
                        $sql = "UPDATE articles SET " . implode(', ', $fields) . " WHERE article_id = :article_id";
                        $stmt = $con->prepare($sql);
                        $success = $stmt->execute($params);

                        // Handle album images update
                        if ($success) {
                            for ($i = 1; $i <= 3; $i++) {
                                if (isset($_FILES["album_image_$i"]) && $_FILES["album_image_$i"]['error'] === UPLOAD_ERR_OK) {
                                    $image_data = file_get_contents($_FILES["album_image_$i"]['tmp_name']);
                                    $image_type = $_FILES["album_image_$i"]['type'] ?? 'image/jpeg';
                                    
                                    $albumStmt = $con->prepare("
                                        INSERT INTO albums (code_annonce, image, type, statut)
                                        VALUES (:code, :image, :type, 'Actif')
                                    ");
                                    $albumStmt->execute([
                                        ':code' => $article_id,
                                        ':image' => $image_data,
                                        ':type' => $image_type
                                    ]);
                                }
                            }
                        }

                        $message = 'Article mis à jour avec succès';
                        $message_type = 'success';
                    }
                } catch (Exception $e) {
                    $message = 'Erreur lors de la mise à jour: ' . $e->getMessage();
                    $message_type = 'error';
                }
            }
            break;

        case 'delete':
            // Handle Delete article
            if (isset($_POST['article_id']) && !empty($_POST['article_id'])) {
                $article_id = $_POST['article_id'];
                
                try {
                    // Delete albums
                    $stmt = $con->prepare("DELETE FROM albums WHERE code_annonce = :code");
                    $stmt->execute([':code' => $article_id]);

                    // Delete article
                    $stmt = $con->prepare("DELETE FROM articles WHERE article_id = :id");
                    $stmt->execute([':id' => $article_id]);

                    if ($stmt->rowCount() > 0) {
                        $message = 'Article supprimé avec succès';
                        $message_type = 'success';
                    } else {
                        $message = 'Article non trouvé';
                        $message_type = 'error';
                    }
                } catch (Exception $e) {
                    $message = 'Erreur lors de la suppression: ' . $e->getMessage();
                    $message_type = 'error';
                }
            }
            break;
    }
    
   }

// Check for message from redirect
if (isset($_GET['message']) && isset($_GET['type'])) {
    $message = $_GET['message'];
    $message_type = $_GET['type'];
}

// Utility functions
function formatAmount($value) {
    if (!$value) return '0';
    return number_format((float)$value, 0, ',', ' ');
}

// Fetch articles for display
$utilisateur_id = $_SESSION['utilisateur_id'];
$articles = [];
try {
    $stmt = $con->prepare("
        SELECT a.*, u.nom_prenom, u.telephone
        FROM articles a
        LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id
        WHERE a.etat = 'Actif' AND a.utilisateur_id = :utilisateur_id
    ");
    $stmt->execute(['utilisateur_id' => $utilisateur_id]);
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Process images and albums
    foreach ($articles as &$article) {
        if ($article['photo'] && !empty($article['photo'])) {
            $article['photo_base64'] = base64_encode($article['photo']);
        } else {
            $article['photo_base64'] = null;
        }
        unset($article['photo']);

        $albumQuery = $con->prepare("SELECT image, type FROM albums WHERE code_annonce = :code AND statut = 'Actif'");
        $albumQuery->execute(['code' => $article['article_id']]);
        $albums = $albumQuery->fetchAll(PDO::FETCH_ASSOC);
        $article['albums'] = array_map(function($m) {
            return [
                'uri' => 'data:' . $m['type'] . ';base64,' . base64_encode($m['image']),
                'type' => $m['type']
            ];
        }, $albums);
    }
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des articles: " . $e->getMessage());
    $articles = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | Edition d'Articles</title>
    <!-- Bootstrap 5 CSS -->
    <?php include 'config/content.php'; ?>
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://unpkg.com/swiper@9/swiper-bundle.min.css" />
    <style>
        body { background-color: #f5f5f5; }
        .container { max-width: 1200px; margin: auto; padding: 15px; }
        .search-bar { display: flex; align-items: center; background-color: #fff; border-radius: 6px; padding: 10px; margin-bottom: 15px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .search-icon { margin-right: 10px; color: #888; }
        .search-input { flex: 1; border: none; outline: none; font-size: 16px; }
        .article-container { background-color: #fff; border-radius: 10px; padding: 10px; margin-bottom: 15px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); position: relative; }
        
        /* CORRECTION DES SLIDERS */
        .swiper-container { 
            width: 100%; 
            height: 200px; 
            margin-bottom: 8px; 
            border-radius: 8px;
            overflow: hidden;
        }
        .swiper-slide { 
            display: flex; 
            justify-content: center; 
            align-items: center;
            background: #f8f9fa;
        }
        .swiper-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 8px;
        }
        .swiper-pagination { 
            bottom: 10px !important;
        }
        .swiper-pagination-bullet {
            background: #fff;
            opacity: 0.7;
            width: 8px;
            height: 8px;
        }
        .swiper-pagination-bullet-active {
            background: #fa4447;
            opacity: 1;
            width: 10px;
            height: 10px;
        }
        
        .youtube-button { 
            position: absolute; 
            top: 15px; 
            right: 15px; 
            background-color: #FF0000; 
            padding: 8px; 
            border-radius: 20px; 
            color: #fff;
            z-index: 10;
            text-decoration: none;
        }
        .article-title { 
            font-size: 14px; 
            font-weight: 600; 
            color: #333; 
            margin-bottom: 5px; 
            height: 40px; 
            overflow: hidden; 
            text-overflow: ellipsis;
            line-height: 1.2;
        }
        .article-price { font-size: 14px; font-weight: bold; color: #1E90FF; margin-bottom: 5px; }
        .article-quantity { font-size: 12px; color: #666; margin-bottom: 8px; }
        .button-container { display: flex; flex-direction: column; gap: 5px; }
        .view-details-btn, .edit-btn, .delete-btn { 
            padding: 8px; 
            border-radius: 5px; 
            text-align: center; 
            color: #fff; 
            font-size: 12px; 
            font-weight: bold;
            border: none;
            cursor: pointer;
            width: 100%; /* CORRECTION : Même largeur pour tous les boutons */
        }
        .view-details-btn { background-color: #fa4447; }
        .edit-btn { background-color: #6c757d; }
        .delete-btn { background-color: #dc3545; }
        .fab { 
            position: fixed; 
            bottom: 30px; 
            right: 20px; 
            background-color: #fa4447; 
            width: 50px; 
            height: 50px; 
            border-radius: 25px; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.2); 
            cursor: pointer; 
            z-index: 1000;
        }
        
        .modal-content { border-radius: 10px; max-height: 80vh; overflow-y: auto; }
        .modal-title { font-size: 18px; font-weight: bold; margin-bottom: 10px; }
        .modal-swiper-container { 
            width: 100%; 
            height: 250px; 
            margin-bottom: 15px;
            border-radius: 8px;
            overflow: hidden;
        }
        .modal-swiper-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 8px;
        }
        .modal-description { 
            font-size: 14px; 
            color: #666; 
            margin-bottom: 10px; 
            line-height: 20px; 
            text-align: justify; 
        }
        .modal-price, .modal-quantity, .modal-status, .modal-devise { 
            font-size: 14px; 
            color: #666; 
            margin-bottom: 10px; 
        }
        .modal-price { font-weight: bold; color: #1E90FF; }
        .modal-youtube-btn { 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            background-color: #FF0000; 
            padding: 10px; 
            border-radius: 5px; 
            color: #fff; 
            margin-bottom: 15px;
            text-decoration: none;
        }
        
        .image-picker-btn { 
            background-color: #414d63; 
            padding: 10px; 
            border-radius: 5px; 
            text-align: center; 
            color: #fff; 
            margin-bottom: 10px;
            border: none;
            width: 100%;
            cursor: pointer;
        }
        .preview-image { 
            width: 100%; 
            height: 150px; 
            object-fit: cover; 
            border-radius: 8px; 
            margin-bottom: 10px; 
        }
        .album-image-container {
            position: relative;
            display: inline-block;
            margin-right: 5px;
            margin-bottom: 10px;
        }
        .album-image { 
            width: 95px; 
            height: 95px; 
            object-fit: cover; 
            border-radius: 8px; 
        }
        .album-placeholder { 
            width: 95px; 
            height: 95px; 
            background-color: #e5e5ea; 
            border-radius: 8px; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            color: #414d63; 
            margin-right: 5px; 
        }
        .input { 
            border: 1px solid #ccc; 
            padding: 10px; 
            border-radius: 6px; 
            margin-bottom: 10px; 
            width: 100%; 
        }
        .multiline-input { min-height: 100px; resize: vertical; }
        .submit-btn { 
            background-color: #fa4447; 
            padding: 15px; 
            border-radius: 5px; 
            text-align: center; 
            color: #fff; 
            font-weight: bold;
            border: none;
            width: 100%;
            cursor: pointer;
        }
        .close-btn { 
            background-color: #6c757d; 
            padding: 15px; 
            border-radius: 5px; 
            text-align: center; 
            color: #fff; 
            font-weight: bold;
            border: none;
            width: 100%;
            cursor: pointer;
        }
        
        .no-data-container { 
            background-color: #fff; 
            border-radius: 6px; 
            padding: 15px; 
            text-align: center; 
            color: #888; 
            margin-bottom: 15px; 
        }
        
        .alert { position: fixed; top: 20px; left: 50%; transform: translateX(-50%); max-width: 90%; z-index: 1050; }
    </style>
</head>
<body>
     <h2 class="fw-bold text-dark">
            <a class="btn btn-outline-secondary me-2 float-end" href="<?php echo rtrim((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER["PHP_SELF"]), '/'); ?>/app/dashboard">
                <i class="bi bi-arrow-left me-2"></i>Retour
            </a>
        </h2><br>
    <div class="container">

        <!-- Message Alert -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

       

        <!-- Search Bar -->
        <?php if (count($articles) > 0): ?>
            <div class="search-bar">
                <i class="bi bi-search search-icon"></i>
                <input type="text" id="searchInput" class="search-input" placeholder="Rechercher un article...">
            </div>
        <?php else: ?>
            <div class="no-data-container">
                <p class="no-data-text">Aucune donnée disponible</p>
            </div>
        <?php endif; ?>

        <!-- Article List -->
        <div id="articleList" class="row">
            <?php if (count($articles) > 0): ?>
                <?php foreach ($articles as $item): ?>
                    <?php
                    $albumImages = $item['albums'] ?? [];
                    $sliderImages = $item['photo_base64'] ? [['uri' => 'data:' . ($item['type_photo'] ?? 'image/jpeg') . ';base64,' . $item['photo_base64'], 'type' => $item['type_photo'] ?? 'image/jpeg']] : [];
                    $sliderImages = array_merge($sliderImages, $albumImages);
                    $youtubeId = !empty($item['youtube_url']) && strpos($item['youtube_url'], 'youtube.com') !== false ? explode('v=', $item['youtube_url'])[1] : $item['youtube_url'];
                    ?>
                    <div class="col-6 col-md-6 col-lg-3 mb-3">
                        <div class="article-container">
                            <div class="image-container position-relative">
                                <?php if (!empty($sliderImages)): ?>
                                    <div class="swiper-container">
                                        <div class="swiper-wrapper">
                                            <?php foreach ($sliderImages as $media): ?>
                                                <div class="swiper-slide">
                                                    <img src="<?php echo htmlspecialchars($media['uri']); ?>" alt="Article Image">
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php if (count($sliderImages) > 1): ?>
                                            <div class="swiper-pagination"></div>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="swiper-container">
                                        <div class="swiper-wrapper">
                                            <div class="swiper-slide">
                                                <img src="/assets/logo.png" alt="Default Image">
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <?php if ($youtubeId): ?>
                                    <a href="<?php echo htmlspecialchars($item['youtube_url']); ?>" target="_blank" class="youtube-button">
                                        <i class="bi bi-youtube"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                            <div class="article-title"><?php echo htmlspecialchars($item['titre']); ?></div>
                            <div class="article-price"><?php echo $item['prix'] ? formatAmount($item['prix']) . ' ' . htmlspecialchars($item['devise']) : 'Prix non spécifié'; ?></div>
                            <div class="article-quantity">Stock : <?php echo formatAmount($item['quantite']) ?: 'N/A'; ?></div>
                            <div class="button-container">
                                <button class="view-details-btn" onclick="showArticleDetails(<?php echo htmlspecialchars(json_encode($item)); ?>)">Voir détails</button>
                                <button class="edit-btn" onclick="editArticle(<?php echo htmlspecialchars(json_encode($item)); ?>)">Modifier</button>
                                <form method="POST" style="display: inline; width: 100%;" onsubmit="return confirm('Voulez-vous vraiment supprimer cet article ?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="article_id" value="<?php echo htmlspecialchars($item['article_id']); ?>">
                                    <button type="submit" class="delete-btn">Supprimer</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <p class="text-center empty-text">Aucun article disponible</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- View Modal -->
        <div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="viewModalTitle"></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div id="viewModalSlider" class="modal-swiper-container">
                            <div class="swiper-wrapper"></div>
                            <div class="swiper-pagination"></div>
                        </div>
                        <div class="modal-description"></div>
                        <div class="modal-price"></div>
                        <div class="modal-devise"></div>
                        <div class="modal-quantity"></div>
                        <div class="modal-status"></div>
                        <a id="viewModalYoutube" class="modal-youtube-btn d-none" target="_blank">
                            <i class="bi bi-youtube me-2"></i>Voir la vidéo
                        </a>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="close-btn" data-bs-dismiss="modal">Fermer</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add/Edit Modal -->
        <div class="modal fade" id="addEditModal" tabindex="-1" aria-labelledby="addEditModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" id="formAction" value="add">
                        <input type="hidden" name="article_id" id="article_id">
                        
                        <div class="modal-header">
                            <h5 class="modal-title" id="addEditModalTitle">Ajouter un article</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="image-picker-btn">
                                    <i class="bi bi-image me-2"></i>Sélectionner l'image principale
                                    <input type="file" name="main_image" accept="image/*" style="display: none;" onchange="previewImage(this, 'mainImagePreview')">
                                </label>
                                <img id="mainImagePreview" class="preview-image d-none" alt="Main Image Preview">
                            </div>
                            <div class="d-flex justify-content-between mb-3">
                                <?php for ($i = 1; $i <= 3; $i++): ?>
                                    <div class="album-image-container">
                                        <label class="image-picker-btn">
                                            <small>Photo <?php echo $i; ?></small>
                                            <input type="file" name="album_image_<?php echo $i; ?>" accept="image/*" style="display: none;" onchange="previewAlbumImage(this, <?php echo $i; ?>)">
                                        </label>
                                        <div id="albumImagePreview<?php echo $i; ?>" class="album-placeholder">Vide</div>
                                    </div>
                                <?php endfor; ?>
                            </div>
                            <input type="text" name="titre" id="titre" class="input" placeholder="Titre *" required>
                            <textarea name="description" id="description" class="input multiline-input" placeholder="Description *" required></textarea>
                            <input type="number" name="prix" id="prix" class="input" placeholder="Prix *" step="0.01" required>
                            <input type="text" name="devise" id="devise" class="input" placeholder="Devise *" required>
                            <input type="number" name="quantite" id="quantite" class="input" placeholder="Stock *" required>
                            <input type="text" name="youtube_url" id="youtube_url" class="input" placeholder="URL YouTube">
                            <select name="etat" id="etat" class="input">
                                <option value="Actif">Actif</option>
                                <option value="Inactif">Inactif</option>
                            </select>
                        </div>
                        <div class="modal-footer">
                            <button type="submit" class="submit-btn" id="submitBtn">Ajouter</button>
                            <button type="button" class="close-btn" data-bs-dismiss="modal">Annuler</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- FAB -->
        <div class="fab" data-bs-toggle="modal" data-bs-target="#addEditModal">
            <i class="bi bi-plus" style="font-size: 28px; color: #fff;"></i>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Swiper JS -->
    <script src="https://unpkg.com/swiper@9/swiper-bundle.min.js"></script>
    <script>
        // Initialize Swiper with better configuration
        function initializeSwiper(element) {
            return new Swiper(element, {
                loop: true,
                autoplay: { 
                    delay: 4000,
                    disableOnInteraction: false 
                },
                pagination: { 
                    el: '.swiper-pagination', 
                    clickable: true,
                    dynamicBullets: true
                },
                effect: 'slide',
                speed: 500,
                grabCursor: true,
                observer: true, // CORRECTION : Observer les changements
                observeParents: true // CORRECTION : Observer les parents
            });
        }

        // Show article details
        function showArticleDetails(article) {
            const sliderImages = article.photo_base64
                ? [{ uri: `data:${article.type_photo || 'image/jpeg'};base64,${article.photo_base64}`, type: article.type_photo || 'image/jpeg' }, ...(article.albums || [])]
                : (article.albums || []);
            
            document.getElementById('viewModalTitle').textContent = article.titre;
            
            const sliderWrapper = document.getElementById('viewModalSlider').querySelector('.swiper-wrapper');
            sliderWrapper.innerHTML = sliderImages.length > 0
                ? sliderImages.map(media => `
                    <div class="swiper-slide">
                        <img src="${media.uri}" class="modal-image" alt="Article Image">
                    </div>
                `).join('')
                : '<div class="swiper-slide"><img src="/assets/logo.png" class="modal-image" alt="Default Image"></div>';
            
            document.querySelector('.modal-description').textContent = article.description || 'Non spécifié';
            document.querySelector('.modal-price').textContent = article.prix ? `Prix : ${article.prix} ${article.devise}` : 'Prix : Non spécifié';
            document.querySelector('.modal-devise').textContent = article.devise ? `Devise : ${article.devise}` : 'Devise : Non spécifié';
            document.querySelector('.modal-quantity').textContent = `Stock : ${article.quantite || 'Non spécifié'}`;
            document.querySelector('.modal-status').textContent = `Statut : ${article.etat || 'Non spécifié'}`;
            
            const youtubeBtn = document.getElementById('viewModalYoutube');
            if (article.youtube_url) {
                youtubeBtn.href = article.youtube_url;
                youtubeBtn.classList.remove('d-none');
            } else {
                youtubeBtn.classList.add('d-none');
            }
            
            // Réinitialiser et redémarrer le swiper
            const viewModalSlider = document.getElementById('viewModalSlider');
            if (viewModalSlider.swiper) {
                viewModalSlider.swiper.destroy(true, true);
            }
            
            // Petit délai pour s'assurer que le DOM est mis à jour
            setTimeout(() => {
                initializeSwiper(viewModalSlider);
            }, 100);
            
            new bootstrap.Modal(document.getElementById('viewModal')).show();
        }

        // Edit article
        function editArticle(article) {
            document.getElementById('formAction').value = 'update';
            document.getElementById('article_id').value = article.article_id;
            document.getElementById('titre').value = article.titre;
            document.getElementById('description').value = article.description || '';
            document.getElementById('prix').value = article.prix || '';
            document.getElementById('devise').value = article.devise || '';
            document.getElementById('quantite').value = article.quantite || '';
            document.getElementById('youtube_url').value = article.youtube_url || '';
            document.getElementById('etat').value = article.etat || 'Actif';
            document.getElementById('addEditModalTitle').textContent = 'Modifier l\'article';
            document.getElementById('submitBtn').textContent = 'Mettre à jour';
            
            // Reset image previews
            document.getElementById('mainImagePreview').classList.add('d-none');
            for (let i = 1; i <= 3; i++) {
                document.getElementById(`albumImagePreview${i}`).innerHTML = 'Vide';
                document.getElementById(`albumImagePreview${i}`).classList.add('album-placeholder');
            }
            
            new bootstrap.Modal(document.getElementById('addEditModal')).show();
        }

        // Preview main image
        function previewImage(input, previewId) {
            const preview = document.getElementById(previewId);
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.classList.remove('d-none');
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Preview album image
        function previewAlbumImage(input, index) {
            const preview = document.getElementById(`albumImagePreview${index}`);
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" class="album-image">`;
                    preview.classList.remove('album-placeholder');
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Reset modal when closed
        document.getElementById('addEditModal').addEventListener('hidden.bs.modal', function() {
            document.getElementById('formAction').value = 'add';
            document.getElementById('article_id').value = '';
            document.getElementById('titre').value = '';
            document.getElementById('description').value = '';
            document.getElementById('prix').value = '';
            document.getElementById('devise').value = '';
            document.getElementById('quantite').value = '';
            document.getElementById('youtube_url').value = '';
            document.getElementById('etat').value = 'Actif';
            document.getElementById('addEditModalTitle').textContent = 'Ajouter un article';
            document.getElementById('submitBtn').textContent = 'Ajouter';
            
            // Reset file inputs and previews
            const fileInputs = document.querySelectorAll('input[type="file"]');
            fileInputs.forEach(input => input.value = '');
            
            document.getElementById('mainImagePreview').classList.add('d-none');
            for (let i = 1; i <= 3; i++) {
                document.getElementById(`albumImagePreview${i}`).innerHTML = 'Vide';
                document.getElementById(`albumImagePreview${i}`).classList.add('album-placeholder');
            }
        });

        // Initialize Swipers on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Initialiser tous les sliders avec un petit délai
            setTimeout(() => {
                const sliders = document.querySelectorAll('.article-container .swiper-container');
                sliders.forEach((slider, index) => {
                    setTimeout(() => {
                        initializeSwiper(slider);
                    }, index * 100); // Délai progressif pour éviter les conflits
                });
            }, 1000);

            // Search functionality
            document.getElementById('searchInput').addEventListener('input', function(e) {
                const searchTerm = e.target.value.toLowerCase();
                const articles = document.querySelectorAll('.article-container');
                
                articles.forEach(article => {
                    const title = article.querySelector('.article-title').textContent.toLowerCase();
                    const description = article.querySelector('.article-description')?.textContent.toLowerCase() || '';
                    
                    if (title.includes(searchTerm) || description.includes(searchTerm)) {
                        article.closest('.col-md-6').style.display = 'block';
                    } else {
                        article.closest('.col-md-6').style.display = 'none';
                    }
                });
            });
        });
    </script>
</body>
</html>