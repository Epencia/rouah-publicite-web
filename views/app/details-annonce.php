<?php
require 'database/database.php'; // Adjust path as needed
$isAjax = isset($_GET['ajax']) && $_GET['ajax'] == 1;
if ($isAjax) {
    // API logic: Fetch details of a single annonce by code
    date_default_timezone_set('UTC');
    try {
        if (!isset($_GET['code'])) {
            echo json_encode([
                'success' => false,
                'error' => 'Code de l\'annonce manquant'
            ]);
            exit;
        }
        $code = $_GET['code'];
        // Fetch annonce and user info
        $req = $con->prepare('
            SELECT
                u.utilisateur_id,
                u.email,
                u.telephone,
                u.nom_prenom,
                u.matricule,
                u.solde,
                u.type AS user_role,
                u.photo AS user_photo,
                COALESCE(u.type, "image/jpeg") AS user_type_photo,
                a.code,
                a.titre,
                a.description,
                a.date,
                a.heure,
                a.prix,
                a.quantite,
                a.montant,
                a.vues,
                a.categorie,
                a.type AS type_annonce,
                a.photo AS photo_annonce,
                a.etat
            FROM utilisateurs u
            JOIN annonces a ON u.utilisateur_id = a.utilisateur_id
            WHERE a.code = :code AND a.etat = "Actif"
        ');
        $req->bindParam(':code', $code, PDO::PARAM_STR);
        $req->execute();
        $annonce = $req->fetch(PDO::FETCH_ASSOC);
        if (!$annonce) {
            echo json_encode([
                'success' => false,
                'error' => 'Annonce non trouvée ou inactive'
            ]);
            exit;
        }
        // Format photos
        $annonce['photo_annonce'] = $annonce['photo_annonce'] ? 'data:' . ($annonce['type_annonce'] ?? 'image/jpeg') . ';base64,' . base64_encode($annonce['photo_annonce']) : null;
        $annonce['type_annonce'] = $annonce['type_annonce'] ?? 'image/jpeg';
        $annonce['user_photo'] = $annonce['user_photo'] ? 'data:' . ($annonce['user_type_photo'] ?? 'image/jpeg') . ';base64,' . base64_encode($annonce['user_photo']) : null;
        // Fetch associated albums
        $reqAlbums = $con->prepare('
            SELECT image, type
            FROM albums
            WHERE code_annonce = :code AND statut = "Actif"
        ');
        $reqAlbums->bindParam(':code', $code, PDO::PARAM_STR);
        $reqAlbums->execute();
        $albums = $reqAlbums->fetchAll(PDO::FETCH_ASSOC);
        $annonce['albums'] = array_map(function($album) {
            $type = $album['type'] ?? 'image/jpeg';
            if (!in_array($type, ['image/jpeg', 'image/png', 'video/mp4'])) {
                error_log("Invalid media type for album: " . $type); // Debugging
                $type = 'image/jpeg'; // Fallback
            }
            return [
                'uri' => $album['image'] ? 'data:' . $type . ';base64,' . base64_encode($album['image']) : null,
                'type' => $type
            ];
        }, $albums);
        echo json_encode([
            'success' => true,
            'data' => [$annonce]
        ]);
    } catch (Exception $e) {
        error_log("API Error: " . $e->getMessage()); // Debugging
        echo json_encode([
            'success' => false,
            'error' => 'Erreur serveur: ' . $e->getMessage()
        ]);
    }
    exit;
}
// If not AJAX, render HTML
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | Détails de l'Annonce</title>
    <!-- Bootstrap 5 CSS -->
    <?php include 'config/content.php'; ?>
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f5f5f5;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        .container {
            padding: 16px;
        }
        /* Skeleton Loading */
        .skeleton {
            background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
        }
        @keyframes loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        .skeleton-card {
            background: #fff;
            margin: 8px 10px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .skeleton-header {
            display: flex;
            align-items: center;
            padding: 10px;
        }
        .skeleton-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: #ccc;
            margin-right: 10px;
        }
        .skeleton-text {
            height: 10px;
            background-color: #e0e0e0;
            margin-bottom: 5px;
            border-radius: 4px;
        }
        .skeleton-title {
            width: 80%;
            height: 15px;
            margin-bottom: 5px;
        }
        .skeleton-media {
            width: 100%;
            height: 250px;
            background-color: #ccc;
            border-radius: 8px;
        }
        /* Publisher */
        .publisher-container {
            display: flex;
            align-items: center;
            background: #f8f9fa;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .publisher-image {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 10px;
            cursor: pointer;
        }
        .publisher-name {
            font-size: 16px;
            font-weight: bold;
            color: #333;
        }
        .publisher-rating {
            font-size: 14px;
            color: #f39c12;
            display: flex;
            align-items: center;
        }
        .publisher-rating i {
            margin-right: 5px;
        }
        /* Media Carousel */
        .carousel {
            margin-bottom: 12px;
        }
        .carousel-item img, .carousel-item video {
            width: 100%;
            height: 250px;
            object-fit: cover;
            border-radius: 8px;
        }
        .media-content.loaded {
            opacity: 1;
            transition: opacity 0.4s;
        }
        /* Content */
        .title {
            font-size: 23px;
            font-weight: bold;
            margin-bottom: 8px;
            color: #333;
        }
        .info-container {
            display: flex;
            justify-content: space-between;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }
        .quantity, .date-info, .price, .montant, .solde {
            font-size: 16px;
            color: #7f8c8d;
        }
        .price, .montant, .solde {
            color: #1E90FF;
            font-weight: bold;
        }
        .section {
            margin-bottom: 20px;
        }
        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
        }
        .description {
            font-size: 16px;
            line-height: 24px;
            color: #34495e;
        }
        /* Contact Buttons */
        .contact-container {
            margin-top: 20px;
            margin-bottom: 40px;
        }
        .contact-title {
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 15px;
        }
        .contact-title.owner {
            text-align: center;
        }
        .contact-buttons {
            display: flex;
            justify-content: space-between;
            gap: 10px;
        }
        .contact-button {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 12px;
            border-radius: 8px;
            color: #fff;
            text-decoration: none;
            font-weight: bold;
        }
        .call-button {
            background-color: #2ecc71;
        }
        .sms-button {
            background-color: #3498db;
        }
        .whatsapp-button {
            background-color: #25D366;
        }
        .contact-button i {
            margin-right: 8px;
        }
        /* J'ai Lu Button */
        .jai-lu-button {
            background-color: #fa4447;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            color: #fff;
            font-size: 16px;
            font-weight: bold;
            margin: 20px 16px;
            border: none;
            width: 100%;
        }
        /* Modal Styles */
        .modal-content {
            border-radius: 10px;
            max-height: 80vh;
            overflow-y: auto;
        }
        .modal-media {
            width: 100%;
            height: 80vh;
            object-fit: contain;
            border-radius: 8px;
        }
        .modal-close-btn {
            position: absolute;
            top: 20px;
            right: 20px;
            background-color: rgba(0,0,0,0.5);
            border-radius: 50%;
            padding: 5px;
            color: #fff;
            z-index: 10;
        }
        /* Error Container */
        .error-container {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 20px;
            min-height: 300px;
        }
        .error-icon {
            font-size: 150px;
            color: #fa4447;
            margin-bottom: 20px;
        }
        .error-text {
            font-size: 16px;
            color: #fa4447;
            text-align: center;
            margin-bottom: 20px;
        }
        /* Floating Button */
        .floating-btn {
            position: fixed;
            bottom: 30px;
            right: 20px;
            background: #fa4447;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(250,68,71,0.3);
            z-index: 1000;
        }
        .floating-btn:hover {
            color: white;
            box-shadow: 0 6px 16px rgba(250,68,71,0.4);
        }
    </style>
</head>
<body>
    <div class="container">

         <h2 class="fw-bold text-dark">
                        <a style="float:right;" class="btn btn-outline-secondary me-2" href="<?php echo rtrim((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER["PHP_SELF"]), '/'); ?>/app/annonce">
                            <i class="bi bi-arrow-left me-2"></i>Retour
                        </a>
                    </h2><br>

        <!-- Skeleton Loader -->
        <div id="skeletonLoader" class="skeleton-card">
            <div class="skeleton-header">
                <div class="skeleton-avatar skeleton"></div>
                <div style="flex: 1;">
                    <div class="skeleton-text" style="width: 50%;"></div>
                </div>
            </div>
            <div style="padding: 10px;">
                <div class="skeleton-title skeleton"></div>
                <div class="skeleton-media skeleton"></div>
            </div>
        </div>
        <!-- Main Content -->
        <div id="mainContent" class="d-none">
            <!-- Media Carousel -->
            <div id="mediaCarousel" class="carousel slide" data-bs-ride="false">
                <div class="carousel-inner"></div>
                <button class="carousel-control-prev" type="button" data-bs-target="#mediaCarousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Précédent</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#mediaCarousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Suivant</span>
                </button>
            </div>
            <!-- Publisher -->
            <div class="publisher-container">
                <img id="publisherImage" class="publisher-image" alt="Photo de l'utilisateur" onerror="console.error('User photo load error:', this.src)">
                <div class="publisher-info">
                    <div id="publisherName" class="publisher-name"></div>
                    <div id="publisherRating" class="publisher-rating d-none">
                        <i class="bi bi-star-fill"></i>
                    </div>
                </div>
            </div>
            <!-- Content -->
            <h1 id="title" class="title"></h1>
            <div class="info-container">
                <span id="vues" class="quantity"></span>
                <span id="audience" class="quantity"></span>
                <span hidden id="prix" class="price"></span>
                <span hidden id="montant" class="montant"></span>
                <span hidden id="solde" class="solde"></span>
            </div>
            <div class="section">
                <h2 class="section-title">Description</h2>
                <p id="description" class="description"></p>
            </div>
            <div class="section">
                <h2 class="section-title">Informations</h2>
                <p id="dateInfo" class="date-info"></p>
                <p id="emailInfo" class="date-info"></p>
            </div>
            <!-- Contact Buttons -->
            <div id="contactContainer" class="contact-container d-none">
                <h2 class="contact-title">Contacter l'annonceur</h2>
                <div class="contact-buttons">
                    <a id="callButton" class="contact-button call-button" href="#">
                        <i class="bi bi-telephone-fill"></i> Appel
                    </a>
                    <a id="smsButton" class="contact-button sms-button" href="#">
                        <i class="bi bi-chat-fill"></i> SMS
                    </a>
                    <a id="whatsappButton" class="contact-button whatsapp-button" href="#">
                        <i class="bi bi-whatsapp"></i> WhatsApp
                    </a>
                </div>
            </div>
            <div id="ownerMessage" class="contact-container d-none">
                <h2 class="contact-title owner">Vous êtes le propriétaire de cette annonce</h2>
            </div>
            <!-- J'ai Lu Button -->
            <button id="jaiLuButton" class="jai-lu-button d-none">J'ai lu</button>
        </div>
        <!-- Error Container -->
        <div id="errorContainer" class="error-container d-none">
            <i class="bi bi-wifi-off error-icon"></i>
            <p id="errorText" class="error-text"></p>
            <button id="retryBtn" class="btn btn-danger">Réessayer</button>
        </div>
    </div>
    <!-- Floating Button (Back to List) -->
    <a href="annonces.php" class="floating-btn" title="Retour à la liste">
        <i class="bi bi-arrow-left"></i>
    </a>
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz" crossorigin="anonymous"></script>
    <script>
        // Global State
        let annonce = null;
        let matricule = '<?php echo isset($_SESSION['matricule']) ? addslashes($_SESSION['matricule']) : null; ?>';
        let loading = true;
        let error = '';
        const API_URL = window.location.href.split('?')[0] + '?ajax=1';
        const PLACEHOLDER_IMAGE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        const code = new URLSearchParams(window.location.search).get('code');

        // Skeleton Card HTML
        function getSkeletonCard() {
            return document.getElementById('skeletonLoader').outerHTML;
        }

        // Fetch Initial Data
        async function fetchInitialData() {
            if (!code) {
                error = 'Code d\'annonce manquant';
                showError();
                return;
            }
            loading = true;
            document.getElementById('skeletonLoader').classList.remove('d-none');
            document.getElementById('mainContent').classList.add('d-none');
            document.getElementById('errorContainer').classList.add('d-none');
            try {
                const response = await fetch(`${API_URL}&code=${encodeURIComponent(code)}`);
                const json = await response.json();
                if (json.success && json.data && json.data.length > 0 && json.data[0]) {
                    annonce = json.data[0];
                    // Normalize media: primaryMedia + albums
                    annonce.primaryMedia = annonce.photo_annonce ? {
                        uri: annonce.photo_annonce,
                        type: annonce.type_annonce || 'image/jpeg'
                    } : null;
                    annonce.albums = (annonce.albums || []).filter(m => m.uri); // Filter out invalid media
                    error = '';
                    renderContent();
                } else {
                    throw new Error(json.error || 'Aucune donnée disponible pour cette annonce.');
                }
            } catch (err) {
                error = err.message || 'Impossible de charger les détails de l\'annonce.';
                console.error('Load error:', err);
                showError();
            } finally {
                loading = false;
                document.getElementById('skeletonLoader').classList.add('d-none');
            }
        }

        // Render Content
        function renderContent() {
            if (!annonce) {
                showError();
                return;
            }
            // Media Carousel
            const carouselInner = document.querySelector('#mediaCarousel .carousel-inner');
            const medias = annonce.primaryMedia ? [annonce.primaryMedia, ...annonce.albums] : annonce.albums;
            carouselInner.innerHTML = medias.length > 0 ? medias.map((m, idx) => {
                if (!m.uri) return ''; // Skip invalid media
                const isVideo = m.type?.startsWith('video');
                return `
                    <div class="carousel-item ${idx === 0 ? 'active' : ''}">
                        ${isVideo ? `
                            <video src="${m.uri}" class="media-content" controls loop onerror="console.error('Video load error:', this.src)">
                                <source src="${m.uri}" type="${m.type}">
                            </video>
                        ` : `
                            <img src="${m.uri}" class="media-content" alt="Media" onload="this.classList.add('loaded')" onclick="openMediaModal('${m.uri}', ${isVideo})" onerror="console.error('Image load error:', this.src)">
                        `}
                    </div>
                `;
            }).join('') : `
                <div class="carousel-item active">
                    <img src="${PLACEHOLDER_IMAGE}" class="media-content loaded" alt="No Media">
                </div>
            `;
            // Initialize Bootstrap Carousel
            new bootstrap.Carousel(document.getElementById('mediaCarousel'), { ride: false });
            // Publisher
            document.getElementById('publisherImage').src = annonce.user_photo || PLACEHOLDER_IMAGE;
            document.getElementById('publisherImage').onclick = () => openMediaModal(annonce.user_photo || PLACEHOLDER_IMAGE, false);
            document.getElementById('publisherName').textContent = annonce.nom_prenom || 'Utilisateur';
            const ratingEl = document.getElementById('publisherRating');
            if (annonce.vues !== annonce.quantite && annonce.categorie) {
                ratingEl.textContent = annonce.categorie || 'Sponsorisé';
                ratingEl.classList.remove('d-none');
            } else {
                ratingEl.classList.add('d-none');
            }
            // Content
            document.getElementById('title').textContent = annonce.titre || '';
            document.getElementById('vues').textContent = `Vues : ${annonce.vues || 0}`;
            document.getElementById('audience').textContent = `Audience : ${annonce.quantite || 0}`;
            document.getElementById('prix').textContent = annonce.prix ? `Prix : ${annonce.prix} F` : '';
            document.getElementById('montant').textContent = annonce.montant ? `Montant : ${annonce.montant} F` : '';
            document.getElementById('solde').textContent = annonce.solde ? `Solde : ${annonce.solde} F` : '';
            document.getElementById('description').textContent = annonce.description || '';
            document.getElementById('dateInfo').textContent = `Publiée le : ${annonce.date || ''} à ${annonce.heure || ''}`;
            document.getElementById('emailInfo').textContent = annonce.email ? `Email : ${annonce.email}` : '';
            // Contact Buttons
            if (matricule && matricule !== annonce.matricule && annonce.telephone) {
                document.getElementById('callButton').href = `tel:${annonce.telephone}`;
                document.getElementById('smsButton').href = `sms:${annonce.telephone}`;
                document.getElementById('whatsappButton').href = `https://wa.me/${annonce.telephone}`;
                document.getElementById('contactContainer').classList.remove('d-none');
                document.getElementById('ownerMessage').classList.add('d-none');
            } else {
                document.getElementById('contactContainer').classList.add('d-none');
                document.getElementById('ownerMessage').classList.remove('d-none');
            }
            // J'ai Lu Button
            if (matricule && matricule !== annonce.matricule && annonce.etat === 'Actif') {
                document.getElementById('jaiLuButton').classList.remove('d-none');
            } else {
                document.getElementById('jaiLuButton').classList.add('d-none');
            }
            document.getElementById('mainContent').classList.remove('d-none');
            document.getElementById('errorContainer').classList.add('d-none');
        }

        // J'ai Lu Handler
        async function handleJaiLu() {
            if (!matricule || !annonce.code) return;
            try {
                const res = await fetch('https://rouah.net/api/annonces-lu.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        code: annonce.code,
                        matricule: matricule
                    })
                });
                const data = await res.json();
                if (data.success) {
                    annonce.vues = data.vues;
                    annonce.etat = data.etat;
                    annonce.propriete_json = data.propriete_json;
                    renderContent();
                    alert('✅ Vous avez lu cette annonce');
                } else {
                    throw new Error(data.message || 'Impossible de marquer comme lu');
                }
            } catch (err) {
                alert('Erreur : ' + (err.message || 'Impossible de se connecter au serveur'));
            }
        }

        // Open Media Modal
        function openMediaModal(uri, isVideo) {
            const modalMediaContainer = document.getElementById('modalMediaContainer');
            modalMediaContainer.innerHTML = isVideo ? `
                <video class="modal-media" controls autoplay>
                    <source src="${uri}" type="video/mp4">
                </video>
            ` : `
                <img src="${uri}" class="modal-media" alt="Media">
            `;
            const modal = new bootstrap.Modal(document.getElementById('mediaModal'));
            modal.show();
        }

        // Show Error
        function showError() {
            document.getElementById('skeletonLoader').classList.add('d-none');
            document.getElementById('mainContent').classList.add('d-none');
            document.getElementById('errorText').textContent = error;
            document.getElementById('errorContainer').classList.remove('d-none');
        }

        // Init
        document.addEventListener('DOMContentLoaded', () => {
            fetchInitialData();
            document.getElementById('retryBtn').addEventListener('click', fetchInitialData);
            document.getElementById('jaiLuButton').addEventListener('click', handleJaiLu);
        });
    </script>
</body>
</html>