<?php
require 'database/database.php';

date_default_timezone_set('UTC');

// Récupérer l'utilisateur connecté
$matricule = $_SESSION['utilisateur_id'] ?? null;
$code = $_GET['id'] ?? null;

$annonce = null;
$albums = [];
$error = null;

// === Gestion de la notification push (POST) ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_notification') {
    header('Content-Type: application/json');

    // Fonction pour envoyer une notification push via Expo
    function sendPushNotification($expo_push_token, $title, $body, $data = []) {
        $url = 'https://exp.host/--/api/v2/push/send';
        $payload = [
            'to' => $expo_push_token,
            'sound' => 'default',
            'title' => $title,
            'body' => $body,
            'data' => (object)$data,
            'priority' => 'high'
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'Accept-encoding: gzip, deflate',
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http_code !== 200) {
            error_log("Erreur Expo HTTP $http_code: $response");
            return ['status' => 'error', 'error' => "HTTP $http_code"];
        }

        $result = json_decode($response, true);
        if (isset($result['errors'])) {
            return ['status' => 'error', 'errors' => $result['errors']];
        }

        return ['status' => 'ok', 'receiptId' => $result['data']['id'] ?? null];
    }

    try {
        $utilisateur_id = $_POST['utilisateur_id'] ?? '';
        $titre = $_POST['titre'] ?? '';
        $description = $_POST['description'] ?? '';

        if (empty($utilisateur_id) || empty($titre) || empty($description)) {
            echo json_encode(['status' => 'error', 'message' => 'Données manquantes']);
            exit;
        }

        // Récupérer les tokens Expo de l'utilisateur (vendeur)
        $req = $con->prepare("
            SELECT ut.push_token 
            FROM utilisateurs u
            INNER JOIN user_tokens ut ON u.matricule = ut.utilisateur_id
            WHERE u.matricule = :matricule AND ut.push_token IS NOT NULL
        ");
        $req->bindParam(':matricule', $utilisateur_id);
        $req->execute();
        $tokens = $req->fetchAll(PDO::FETCH_COLUMN);

        if (empty($tokens)) {
            echo json_encode(['status' => 'error', 'message' => 'Aucun appareil trouvé pour cet utilisateur']);
            exit;
        }

        $results = [];
        foreach ($tokens as $token) {
            $results[] = sendPushNotification($token, $titre, $description, [
                'type' => 'commande',
                'article_id' => $code
            ]);
        }

        echo json_encode([
            'status' => 'success',
            'message' => 'Notification envoyée avec succès',
            'results' => $results
        ]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// === Récupération des détails de l'article (GET) ===
if ($code) {
    try {
        $req = $con->prepare('
            SELECT 
                u.utilisateur_id,
                u.email,
                u.telephone,
                u.nom_prenom,
                u.matricule,
                u.solde,
                u.type AS user_type,
                u.photo AS user_photo,
                a.article_id,
                a.titre,
                a.description,
                a.devise,
                a.prix,
                a.quantite,
                a.youtube_url,
                a.type_photo AS type_article,
                a.photo AS photo64_article,
                a.etat
            FROM utilisateurs u
            JOIN articles a ON u.matricule = a.utilisateur_id
            WHERE a.article_id = :code
        ');
        $req->bindParam(':code', $code);
        $req->execute();
        $annonce = $req->fetch(PDO::FETCH_ASSOC);

        if ($annonce) {
            // Albums
            $reqAlbums = $con->prepare('
                SELECT image AS image64, type 
                FROM albums 
                WHERE code_annonce = :code AND statut = "Actif"
            ');
            $reqAlbums->bindValue(':code', $code);
            $reqAlbums->execute();
            $albums = $reqAlbums->fetchAll(PDO::FETCH_ASSOC);

            $annonce['albums'] = array_map(function($album) {
                return [
                    'uri' => 'data:' . $album['type'] . ';base64,' . base64_encode($album['image64']),
                    'type' => $album['type']
                ];
            }, $albums);

            // Photo principale
            if ($annonce['photo64_article']) {
                $annonce['primaryMedia'] = [
                    'uri' => 'data:' . ($annonce['type_article'] ?: 'image/jpeg') . ';base64,' . base64_encode($annonce['photo64_article']),
                    'type' => $annonce['type_article'] ?: 'image/jpeg'
                ];
            }

            // Photo utilisateur
            if ($annonce['user_photo']) {
                $annonce['user_photo'] = 'data:image/jpeg;base64,' . base64_encode($annonce['user_photo']);
            }
        } else {
            $error = 'Article non trouvé.';
        }
    } catch (PDOException $e) {
        $error = 'Erreur de base de données.';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | Détails de l'article</title>
    <?php include 'config/content.php'; ?>    
    <style>
        body { font-family: Arial, sans-serif; background:#fff; margin:0; padding:0; }
        .container { max-width:1200px; margin:0 auto; padding:20px; }
        .media-container { position:relative; width:100%; height:250px; overflow:hidden; background:#000; border-radius:8px; }
        .media-container img, .media-container video { width:100%; height:250px; object-fit:cover; }
        .publisher-container { display:flex; align-items:center; background:#f8f9fa; border-radius:8px; padding:10px; margin-bottom:20px; }
        .publisher-image { width:40px; height:40px; border-radius:50%; margin-right:10px; background:#f0f0f0; }
        .publisher-name { font-size:16px; font-weight:bold; margin-bottom:4px; }
        .publisher-rating { font-size:14px; color:#f39c12; display:flex; align-items:center; }
        .title { font-size:23px; font-weight:bold; margin-bottom:8px; }
        .price-container { display:flex; justify-content:space-between; margin-bottom:16px; }
        .quantity { font-size:16px; color:#7f8c8d; }
        .section { margin-bottom:20px; }
        .section-title { font-size:18px; font-weight:600; margin-bottom:8px; color:#2c3e50; }
        .description { font-size:16px; line-height:24px; color:#34495e; }
        .contact-container { margin:20px 0 40px; }
        .contact-title { font-size:18px; font-weight:600; margin-bottom:15px; color:#2c3e50; }
        .contact-title2 { font-size:18px; font-weight:600; margin-bottom:15px; color:#2c3e50; text-align:center; }
        .contact-buttons { display:flex; gap:10px; }
        .contact-button { flex:1; display:flex; justify-content:center; align-items:center; padding:12px; border-radius:8px; color:#fff; font-weight:bold; text-decoration:none; }
        .call-button { background:#2ecc71; }
        .sms-button { background:#3498db; }
        .whatsapp-button { background:#25D366; }
        .jai-lu-button { background:#fa4447; padding:15px 20px; border-radius:8px; text-align:center; color:#fff; font-size:16px; font-weight:bold; margin:20px 0; border:none; width:100%; }
        .skeleton { background:#e0e0e0; height:250px; border-radius:8px; margin-bottom:10px; }
        .skeleton-text { height:14px; background:#e0e0e0; border-radius:4px; margin:6px 0; }
        .skeleton-user { display:flex; align-items:center; background:#f8f9fa; border-radius:8px; padding:10px; margin-bottom:20px; }
        .skeleton-user-img { width:40px; height:40px; border-radius:50%; background:#ccc; margin-right:10px; }
    </style>
</head>
<body>
<div class="container">
    <?php if ($error): ?>
        <div class="text-center py-5 text-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php elseif (!$annonce): ?>
        <!-- Squelette -->
        <div class="skeleton"></div>
        <div class="skeleton-user">
            <div class="skeleton-user-img"></div>
            <div style="flex:1;">
                <div class="skeleton-text" style="width:50%;"></div>
                <div class="skeleton-text" style="width:30%;"></div>
            </div>
        </div>
        <div style="padding:0 12px;">
            <div class="skeleton-text" style="width:80%; margin-bottom:10px;"></div>
            <div class="skeleton-text" style="width:60%;"></div>
        </div>
    <?php else: ?>
        <!-- Carrousel -->
        <?php
        $medias = [];
        if (!empty($annonce['primaryMedia'])) $medias[] = $annonce['primaryMedia'];
        $medias = array_merge($medias, $annonce['albums'] ?? []);
        ?>
        <?php if (!empty($medias)): ?>
            <div id="mediaCarousel" class="carousel slide mb-4" data-bs-ride="carousel" data-bs-interval="3000">
                <div class="carousel-inner">
                    <?php foreach ($medias as $i => $m): ?>
                        <div class="carousel-item <?php echo $i === 0 ? 'active' : ''; ?>">
                            <div class="media-container">
                                <?php if (strpos($m['type'], 'video') === 0): ?>
                                    <video controls src="<?php echo htmlspecialchars($m['uri']); ?>"></video>
                                <?php else: ?>
                                    <img src="<?php echo htmlspecialchars($m['uri']); ?>" alt="Média" data-bs-toggle="modal" data-bs-target="#mediaModal" data-media="<?php echo htmlspecialchars($m['uri']); ?>" data-is-video="false">
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if (count($medias) > 1): ?>
                    <button class="carousel-control-prev" type="button" data-bs-target="#mediaCarousel" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon"></span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#mediaCarousel" data-bs-slide="next">
                        <span class="carousel-control-next-icon"></span>
                    </button>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Vendeur -->
        <div class="publisher-container">
            <img src="<?php echo $annonce['user_photo'] ?? '../assets/logo.png'; ?>" class="publisher-image" alt="Vendeur"
                 data-bs-toggle="modal" data-bs-target="#mediaModal" data-media="<?php echo $annonce['user_photo'] ?? '/assets/logo.png'; ?>" data-is-video="false">
            <div>
                <div class="publisher-name"><?php echo htmlspecialchars($annonce['nom_prenom']); ?></div>
                <div class="publisher-rating">
                    <i class="bi bi-star-fill"></i> <?php echo htmlspecialchars($annonce['user_type'] ?: 'Utilisateur'); ?>
                </div>
            </div>
        </div>

        <!-- Titre & Prix -->
        <h1 class="title"><?php echo htmlspecialchars($annonce['titre']); ?></h1>
        <div class="price-container">
            <span class="quantity">Prix : <?php echo number_format($annonce['prix'], 0, ',', ' ') . ' ' . htmlspecialchars($annonce['devise']); ?></span>
        </div>

        <!-- Description -->
        <div class="section">
            <h2 class="section-title">Description</h2>
            <p class="description"><?php echo nl2br(htmlspecialchars($annonce['description'] ?: 'Aucune description')); ?></p>
        </div>

        <!-- Infos -->
        <div class="section">
            <h2 class="section-title">Informations</h2>
            <p>Stock : <?php echo number_format($annonce['quantite'], 0, ',', ' '); ?></p>
            <p>Statut : <?php echo htmlspecialchars($annonce['etat']); ?></p>
        </div>

        <!-- Contact -->
        <?php if ($matricule !== $annonce['matricule'] && $annonce['telephone']): ?>
            <div class="contact-container">
                <h2 class="contact-title">Contacter le vendeur</h2>
                <div class="contact-buttons">
                    <a href="tel:<?php echo htmlspecialchars($annonce['telephone']); ?>" class="contact-button call-button">
                        <i class="bi bi-telephone-fill"></i> Appel
                    </a>
                    <a href="sms:<?php echo htmlspecialchars($annonce['telephone']); ?>" class="contact-button sms-button">
                        <i class="bi bi-chat-fill"></i> SMS
                    </a>
                    <a href="https://wa.me/<?php echo htmlspecialchars($annonce['telephone']); ?>" class="contact-button whatsapp-button">
                        <i class="bi bi-whatsapp"></i> WhatsApp
                    </a>
                </div>
            </div>
        <?php else: ?>
            <p class="contact-title2">Vous êtes le propriétaire de cet article</p>
        <?php endif; ?>

        <!-- Bouton Commander -->
        <?php if ($matricule !== $annonce['matricule'] && $annonce['etat'] === 'Actif'): ?>
            <button class="jai-lu-button" onclick="commanderArticle()">
                Je commande
            </button>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Modal plein écran -->
<div class="modal fade" id="mediaModal" tabindex="-1">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content bg-dark">
            <div class="modal-header border-0">
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body d-flex justify-content-center align-items-center">
                <div id="modalMediaContent"></div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Modale plein écran
    document.getElementById('mediaModal').addEventListener('show.bs.modal', function (e) {
        const btn = e.relatedTarget;
        const uri = btn.getAttribute('data-media');
        const isVideo = btn.getAttribute('data-is-video') === 'true';
        const content = document.getElementById('modalMediaContent');
        content.innerHTML = isVideo
            ? `<video controls src="${uri}" style="max-height:80vh; width:auto;"></video>`
            : `<img src="${uri}" style="max-height:80vh; width:auto;" alt="Média">`;
    });

    // Fonction de commande avec notification push
    async function commanderArticle() {
        if (!confirm('Voulez-vous vraiment commander cet article ?')) return;

        const formData = new URLSearchParams();
        formData.append('action', 'send_notification');
        formData.append('utilisateur_id', '<?php echo addslashes($annonce['matricule']); ?>');
        formData.append('titre', 'Nouvelle commande');
        formData.append('description', 'Un client souhaite commander l\'article: <?php echo addslashes($annonce['titre']); ?>');

        try {
            const response = await fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            });
            const result = await response.json();

            if (result.status === 'success') {
                alert('Notification envoyée au vendeur !');
            } else {
                alert('Erreur : ' + (result.message || 'Échec de l\'envoi'));
            }
        } catch (err) {
            alert('Erreur réseau');
            console.error(err);
        }
    }
</script>
</body>
</html>