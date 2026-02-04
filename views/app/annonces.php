<?php
// Configuration de la base de données et récupération des données
require 'database/database.php';

// Variables de pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 2;
$offset = ($page - 1) * $limit;

// Récupération des annonces
$query = $con->prepare("
    SELECT a.*, u.nom_prenom,u.telephone,u.email,u.solde,u.matricule, u.photo AS user_photo
    FROM annonces a
    LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id
    WHERE a.etat = 'Actif'
    ORDER BY a.date DESC, a.heure DESC
    LIMIT :limit OFFSET :offset
");
$query->bindValue(':limit', $limit, PDO::PARAM_INT);
$query->bindValue(':offset', $offset, PDO::PARAM_INT);
$query->execute();
$annonces = $query->fetchAll(PDO::FETCH_ASSOC);

foreach ($annonces as &$a) {
    // Photo principale de l'annonce
    $a['photo'] = $a['photo'] ? 'data:' . $a['type'] . ';base64,' . base64_encode($a['photo']) : null;
    $a['type_annonce'] = $a['type'];

    // Photo utilisateur
    $a['user_photo'] = $a['user_photo'] ? 'data:' . $a['type'] . ';base64,' . base64_encode($a['user_photo']) : null;

    // Récupération des médias depuis albums
    $albumQuery = $con->prepare("SELECT image, type FROM albums WHERE code_annonce = :code AND statut='Actif'");
    $albumQuery->bindValue(':code', $a['code'], PDO::PARAM_STR);
    $albumQuery->execute();
    $albums = $albumQuery->fetchAll(PDO::FETCH_ASSOC);

    $a['albums'] = array_map(function($m) {
        return [
            'uri' => 'data:' . $m['type'] . ';base64,' . base64_encode($m['image']),
            'type' => $m['type']
        ];
    }, $albums);
}


?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | Annonces</title>
    <?php include 'config/content.php'; ?>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/swiper@9.0.0/swiper-bundle.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #fa4447;
            --card-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        body {
            background-color: #f5f5f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-bottom: 80px;
        }
        
        /* Header Styles */
        .custom-header {
            background-color: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        /* Search Bar */
        .search-bar {
            background-color: white;
            border-radius: 6px;
            margin: 10px;
            padding: 8px 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .search-input {
            border: none;
            outline: none;
            width: 100%;
            padding: 5px 10px;
            font-size: 16px;
        }
        
        /* Card Styles */
        .annonce-card {
            background-color: white;
            margin: 8px 10px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            transition: transform 0.2s;
        }
        
        .annonce-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        
        .card-header {
            padding: 10px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .user-photo {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 10px;
            background-color: #ccc;
        }
        
        .user-name {
            font-weight: 700;
            font-size: 14px;
            margin: 0;
        }
        
        .annonce-date {
            font-size: 12px;
            color: #888;
            margin: 0;
        }
        
        .card-content {
            padding: 10px;
        }
        
        .annonce-titre {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .annonce-description {
            font-size: 14px;
            color: #555;
            margin-bottom: 10px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        /* Media Slider */
        .media-slider {
            height: 337.5px; /* (16:9 ratio pour 600px de largeur) */
            border-radius: 8px;
            overflow: hidden;
            background-color: #eee;
            margin-bottom: 10px;
        }
        
        .media-slide {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .media-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .media-video {
            width: 100%;
            height: 100%;
            background-color: #000;
        }
        
        /* Card Footer */
        .card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 5px;
        }
        
        .annonce-categorie {
            font-size: 12px;
            color: #888;
        }
        
        .annonce-vues {
            font-size: 12px;
            font-weight: 700;
        }
        
        /* Skeleton Loading */
        .skeleton-card {
            background-color: white;
            margin: 8px 10px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
        }
        
        .skeleton-header {
            padding: 10px;
            display: flex;
            align-items: center;
        }
        
        .skeleton-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: #e0e0e0;
            margin-right: 10px;
        }
        
        .skeleton-text {
            flex: 1;
        }
        
        .skeleton-line {
            height: 10px;
            background-color: #e0e0e0;
            margin-bottom: 5px;
            border-radius: 2px;
        }
        
        .skeleton-line.short {
            width: 50%;
        }
        
        .skeleton-line.medium {
            width: 80%;
        }
        
        .skeleton-media {
            height: 337.5px;
            background-color: #ccc;
            margin: 10px;
            border-radius: 8px;
        }
        
        /* Error State */
        .error-container {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
            text-align: center;
        }
        
        .error-icon {
            font-size: 150px;
            color: var(--primary-color);
            margin-bottom: 20px;
        }
        
        .error-text {
            font-size: 16px;
            color: var(--primary-color);
            margin-bottom: 20px;
        }
        
        .retry-button {
            background-color: var(--primary-color);
            color: white;
            padding: 10px 30px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 700;
            border: none;
        }
        
        /* Floating Button */
        .floating-button {
            position: fixed;
            bottom: 30px;
            right: 20px;
            background-color: var(--primary-color);
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            box-shadow: 0 4px 8px rgba(0,0,0,0.3);
            z-index: 1000;
        }
        
        /* Swiper Customization */
        .swiper-pagination-bullet {
            width: 8px;
            height: 8px;
            background-color: rgba(255,255,255,0.5);
        }
        
        .swiper-pagination-bullet-active {
            background-color: white;
        }
        
        /* Loading Spinner */
        .loading-spinner {
            display: flex;
            justify-content: center;
            padding: 20px 0;
        }
    </style>
</head>
<body>

    <h2 class="fw-bold text-dark" style="padding:20px">
                        <a style="float:right;" class="btn btn-outline-secondary me-2" href="<?php echo rtrim((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER["PHP_SELF"]), '/'); ?>/app/dashboard">
                            <i class="bi bi-arrow-left me-2"></i>Retour
                        </a>
                    </h2><br>
  

    <!-- Search Bar -->
    <div class="search-bar d-flex align-items-center">
        <i class="fas fa-search text-muted me-2"></i>
        <input type="text" class="search-input" placeholder="Rechercher une annonce..." id="searchInput">
    </div>

    <!-- Content -->
    <main id="annoncesContent">
        <?php if (empty($annonces)): ?>
            <!-- Error State -->
            <div class="error-container">
                <i class="fas fa-wifi error-icon"></i>
                <p class="error-text">Aucune annonce disponible pour le moment.</p>
                <button class="retry-button" onclick="location.reload()">Réessayer</button>
            </div>
        <?php else: ?>
            <!-- Annonces List -->
            <div id="annoncesList">
                <?php foreach ($annonces as $item): ?>
                    <div class="annonce-card" data-searchable="<?= htmlspecialchars(strtolower($item['titre'] . ' ' . $item['categorie'] . ' ' . $item['nom_prenom'])) ?>">
                        <!-- Header -->
                        <div class="card-header d-flex align-items-center">
                            <?php if ($item['user_photo']): ?>
                                <img src="<?= $item['user_photo'] ?>" alt="Photo utilisateur" class="user-photo">
                            <?php else: ?>
                                <img src="logo.png" alt="Photo utilisateur" class="user-photo">
                            <?php endif; ?>
                            <div>
                                <p class="user-name"><?= htmlspecialchars($item['nom_prenom'] ?? 'Utilisateur') ?></p>
                                <p class="annonce-date"><?= htmlspecialchars($item['date'] ?? '') ?> <?= htmlspecialchars($item['heure'] ?? '') ?></p>
                            </div>
                        </div>

                        <!-- Content -->
                        <div class="card-content">
                            <?php if (!empty($item['titre'])): ?>
                                <h6 class="annonce-titre"><?= htmlspecialchars($item['titre']) ?></h6>
                            <?php endif; ?>
                            
                            <?php if (!empty($item['description'])): ?>
                                <p class="annonce-description"><?= htmlspecialchars($item['description']) ?></p>
                            <?php endif; ?>

                            <!-- Media Slider -->
                            <?php 
                            $medias = [];
                            if ($item['photo']) {
                                $medias[] = ['uri' => $item['photo'], 'type' => $item['type_annonce']];
                            }
                            if (!empty($item['albums'])) {
                                $medias = array_merge($medias, $item['albums']);
                            }
                            ?>

                            <?php if (!empty($medias)): ?>
                                <div class="media-slider">
                                    <div class="swiper">
                                        <div class="swiper-wrapper">
                                            <?php foreach ($medias as $index => $media): ?>
                                                <div class="swiper-slide media-slide">
                                                    <?php if (strpos($media['type'], 'video') !== false): ?>
                                                        <video class="media-video" controls>
                                                            <source src="<?= $media['uri'] ?>" type="<?= $media['type'] ?>">
                                                            Votre navigateur ne supporte pas la lecture vidéo.
                                                        </video>
                                                    <?php else: ?>
                                                        <img src="<?= $media['uri'] ?>" alt="Media annonce" class="media-image">
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php if (count($medias) > 1): ?>
                                            <div class="swiper-pagination"></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Footer -->
                            <div class="card-footer">
                                <?php if (!empty($item['categorie'])): ?>
                                    <span class="annonce-categorie"><?= htmlspecialchars($item['categorie']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($item['vues'])): ?>
                                    <span class="annonce-vues"><?= htmlspecialchars($item['vues']) ?> vues</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Load More Spinner -->
            <div class="loading-spinner d-none" id="loadingSpinner">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Chargement...</span>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <!-- Floating Button -->
    <?php if ($_SESSION['matricule'] && isset($_SESSION['matricule'])): ?>
        <a href="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/app/MesAnnonces" class="floating-button">
            <i class="fas fa-copy"></i>
        </a>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@9.0.0/swiper-bundle.min.js"></script>
    <script>
        // Initialisation des sliders Swiper
        document.addEventListener('DOMContentLoaded', function() {
            const swipers = document.querySelectorAll('.swiper');
            swipers.forEach(swiperEl => {
                new Swiper(swiperEl, {
                    autoplay: {
                        delay: 4000,
                    },
                    pagination: {
                        el: '.swiper-pagination',
                        clickable: true,
                    },
                    loop: true
                });
            });

            // Recherche en temps réel
            const searchInput = document.getElementById('searchInput');
            searchInput.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                const annonces = document.querySelectorAll('.annonce-card');
                
                annonces.forEach(annonce => {
                    const searchableText = annonce.getAttribute('data-searchable');
                    if (searchableText.includes(searchTerm)) {
                        annonce.style.display = 'block';
                    } else {
                        annonce.style.display = 'none';
                    }
                });
            });

            // Chargement infini (simulé)
            window.addEventListener('scroll', function() {
                if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 100) {
                    loadMoreAnnonces();
                }
            });
        });

        function loadMoreAnnonces() {
            const loadingSpinner = document.getElementById('loadingSpinner');
            if (loadingSpinner.classList.contains('d-none')) {
                loadingSpinner.classList.remove('d-none');
                
                // Simuler le chargement de nouvelles données
                setTimeout(() => {
                    loadingSpinner.classList.add('d-none');
                    // Ici vous feriez un appel AJAX pour charger plus d'annonces
                    // et les ajouter au DOM
                }, 1000);
            }
        }

        function navigateTo(destination) {
            alert('Navigation vers: ' + destination);
            // Implémentez votre logique de navigation ici
        }
    </script>
</body>
</html>