<?php
require 'database/database.php';

function sendPushNotification($con, $expo_push_token, $title, $body, $data = []) {
    $url = 'https://exp.host/--/api/v2/push/send';
    $payload = [
        'to' => $expo_push_token,
        'sound' => 'default',
        'title' => $title,
        'body' => $body,
        'data' => $data,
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
        error_log("Erreur lors de l'envoi de la notification à $expo_push_token: HTTP $http_code - $response");
        return ['status' => 'error', 'error' => "Erreur HTTP $http_code: $response"];
    }
    $result = json_decode($response, true);
    if (isset($result['errors'])) {
        error_log("Erreur API Expo pour $expo_push_token: " . json_encode($result['errors']));
        return ['status' => 'error', 'errors' => $result['errors']];
    }
    return ['status' => 'ok', 'receiptId' => $result['data']['id'] ?? null];
}

$isAjax = isset($_GET['ajax']) && $_GET['ajax'] == 1;
if ($isAjax) {
    try {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new Exception("Méthode non autorisée");
        }
        if (empty($_SESSION['matricule'])) {
            throw new Exception("Utilisateur non connecté");
        }
        $action = $_POST['action'] ?? '';
        if ($action === 'save_annonce') {
            if (empty($_POST['code']) || empty($_POST['titre']) || empty($_POST['description']) || empty($_POST['quantite']) || empty($_POST['categorie']) || empty($_POST['type'])) {
                throw new Exception("Tous les champs obligatoires doivent être remplis");
            }
            $photo = null;
            if (!empty($_FILES['photo']['tmp_name'])) {
                $photo = file_get_contents($_FILES['photo']['tmp_name']);
                if (strlen($photo) > 15 * 1024 * 1024) {
                    throw new Exception("La taille du fichier ne doit pas dépasser 15 Mo.");
                }
            }
            $type = $_POST['type'];
            $allowedTypes = ['image/jpeg', 'image/png', 'video/mp4', 'video/quicktime', 'video/x-msvideo', 'video/x-matroska', 'video/webm', 'audio/mpeg', 'audio/wav'];
            if (!in_array($type, $allowedTypes)) {
                throw new Exception("Type de média non supporté : $type");
            }
            $req = $con->prepare('SELECT * FROM utilisateurs WHERE matricule = :matricule');
            $req->bindParam(':matricule', $_SESSION['matricule']);
            $req->execute();
            $user = $req->fetch(PDO::FETCH_ASSOC);
            if (!$user) {
                throw new Exception("Cet utilisateur n'existe pas");
            }
            $code = $_POST['code'];
            $titre = $_POST['titre'];
            $description = $_POST['description'];
            $quantite = (int)$_POST['quantite'];
            $categorie = $_POST['categorie'];
            $date = date("Y-m-d");
            $heure = date("H:i:s");
            $utilisateur_id = $_SESSION['matricule'];
            $propriete_json = "";
            $etat = "Actif";
            if ($user['role'] === 'Superviseur' || $user['role'] === 'Administrateur') {
                $prix = 0;
                $montant = 0;
                $vues = 0;
                $req = $con->prepare('INSERT INTO annonces (code, titre, description, date, heure, categorie, prix, quantite, montant, vues, utilisateur_id, propriete_json, photo, type, etat) VALUES (:code, :titre, :description, :date, :heure, :categorie, :prix, :quantite, :montant, :vues, :utilisateur_id, :propriete_json, :photo, :type, :etat)');
                $req->bindParam(':code', $code);
                $req->bindParam(':titre', $titre);
                $req->bindParam(':description', $description);
                $req->bindParam(':date', $date);
                $req->bindParam(':heure', $heure);
                $req->bindParam(':categorie', $categorie);
                $req->bindParam(':prix', $prix);
                $req->bindParam(':quantite', $quantite);
                $req->bindParam(':montant', $montant);
                $req->bindParam(':vues', $vues);
                $req->bindParam(':utilisateur_id', $utilisateur_id);
                $req->bindParam(':propriete_json', $propriete_json);
                $req->bindParam(':photo', $photo, $photo ? PDO::PARAM_LOB : PDO::PARAM_NULL);
                $req->bindParam(':type', $type);
                $req->bindParam(':etat', $etat);
                if (!$req->execute()) {
                    throw new Exception("Erreur lors de l'insertion de l'annonce");
                }
                $stmt = $con->query('SELECT push_token FROM user_tokens');
                $tokens = $stmt->fetchAll(PDO::FETCH_COLUMN);
                $notification_results = [];
                foreach ($tokens as $token) {
                    $result = sendPushNotification(
                        $con,
                        $token,
                        $titre,
                        $description,
                        [
                            'screen' => "Details d'annonce",
                            'params' => [
                                'code' => $code,
                                'utilisateur_id' => $utilisateur_id,
                                'titre' => $titre,
                                'description' => $description,
                                'vues' => $vues,
                                'quantite' => $quantite,
                                'date' => $date,
                                'heure' => $heure,
                                'click_action' => 'OPEN_ALERT_SCREEN'
                            ],
                            'url' => "rouah://annonce/$code?" . http_build_query([
                                'utilisateur_id' => $utilisateur_id,
                                'titre' => rawurlencode($titre),
                                'description' => rawurlencode($description),
                                'vues' => $vues,
                                'quantite' => $quantite,
                                'date' => $date,
                                'heure' => $heure
                            ])
                        ]
                    );
                    $notification_results[] = $result;
                }
                echo json_encode([
                    'success' => true,
                    'message' => "Félicitation ! Votre annonce a été publiée avec succès.",
                    'code' => $code,
                    'notifications' => $notification_results
                ]);
            } else {
                if (empty($user['solde']) || $user['solde'] == 0) {
                    throw new Exception("Le solde de votre compte est vide ! Veuillez le recharger avant toute publication d'annonce !");
                }
                $prix = 20;
                $montant = $prix * $quantite;
                $vues = 0;
                if ($user['solde'] < $montant) {
                    throw new Exception("Le solde de votre compte est insuffisant ! Veuillez le recharger avant toute publication d'annonce !");
                }
                $stmt = $con->prepare('SELECT COUNT(DISTINCT push_token) AS nombre FROM user_tokens');
                $stmt->execute();
                $rowCount = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$rowCount || $quantite > $rowCount['nombre']) {
                    throw new Exception("L'audience que vous voulez atteindre est supérieure à l'audience maximum ! Veuillez réduire votre audience !");
                }
                $req = $con->prepare('INSERT INTO annonces (code, titre, description, date, heure, categorie, prix, quantite, montant, vues, utilisateur_id, propriete_json, photo, type, etat) VALUES (:code, :titre, :description, :date, :heure, :categorie, :prix, :quantite, :montant, :vues, :utilisateur_id, :propriete_json, :photo, :type, :etat)');
                $req->bindParam(':code', $code);
                $req->bindParam(':titre', $titre);
                $req->bindParam(':description', $description);
                $req->bindParam(':date', $date);
                $req->bindParam(':heure', $heure);
                $req->bindParam(':categorie', $categorie);
                $req->bindParam(':prix', $prix);
                $req->bindParam(':quantite', $quantite);
                $req->bindParam(':montant', $montant);
                $req->bindParam(':vues', $vues);
                $req->bindParam(':utilisateur_id', $utilisateur_id);
                $req->bindParam(':propriete_json', $propriete_json);
                $req->bindParam(':photo', $photo, $photo ? PDO::PARAM_LOB : PDO::PARAM_NULL);
                $req->bindParam(':type', $type);
                $req->bindParam(':etat', $etat);
                if (!$req->execute()) {
                    throw new Exception("Erreur lors de l'insertion de l'annonce");
                }
                $stmt = $con->prepare('SELECT DISTINCT push_token FROM user_tokens ORDER BY RAND() LIMIT :quantite');
                $stmt->bindParam(':quantite', $quantite, PDO::PARAM_INT);
                $stmt->execute();
                $tokens = $stmt->fetchAll(PDO::FETCH_COLUMN);
                $notification_results = [];
                foreach ($tokens as $token) {
                    $result = sendPushNotification(
                        $con,
                        $token,
                        $titre,
                        $description,
                        [
                            'screen' => "Details d'annonce",
                            'params' => [
                                'code' => $code,
                                'utilisateur_id' => $utilisateur_id,
                                'titre' => $titre,
                                'description' => $description,
                                'vues' => $vues,
                                'quantite' => $quantite,
                                'date' => $date,
                                'heure' => $heure,
                                'click_action' => 'OPEN_ALERT_SCREEN'
                            ],
                            'url' => "rouah://annonce/$code?" . http_build_query([
                                'utilisateur_id' => $utilisateur_id,
                                'titre' => rawurlencode($titre),
                                'description' => rawurlencode($description),
                                'vues' => $vues,
                                'quantite' => $quantite,
                                'date' => $date,
                                'heure' => $heure
                            ])
                        ]
                    );
                    $notification_results[] = $result;
                }
                $numero = time();
                $date = date('Y-m-d');
                $heure = date('H:i:s');
                $frais = 0;
                $montant_total = $montant;
                $type_transaction = "Paiement";
                $motif = "Publication d'annonce";
                $mode_reglement = "";
                $numero_reglement = "";
                $reference_reglement = '';
                $etat_transaction = "Succes";
                $req = $con->prepare('INSERT INTO transactions (numero, date, heure, montant, frais, montant_total, type, motif, mode_reglement, numero_reglement, reference_reglement, utilisateur_id, etat) VALUES (:numero, :date, :heure, :montant, :frais, :montant_total, :type, :motif, :mode_reglement, :numero_reglement, :reference_reglement, :utilisateur_id, :etat)');
                $req->bindParam(':numero', $numero);
                $req->bindParam(':date', $date);
                $req->bindParam(':heure', $heure);
                $req->bindParam(':montant', $montant);
                $req->bindParam(':frais', $frais);
                $req->bindParam(':montant_total', $montant_total);
                $req->bindParam(':type', $type_transaction);
                $req->bindParam(':motif', $motif);
                $req->bindParam(':mode_reglement', $mode_reglement);
                $req->bindParam(':numero_reglement', $numero_reglement);
                $req->bindParam(':reference_reglement', $reference_reglement);
                $req->bindParam(':utilisateur_id', $utilisateur_id);
                $req->bindParam(':etat', $etat_transaction);
                if (!$req->execute()) {
                    throw new Exception("Erreur lors de l'enregistrement de la transaction");
                }
                $req = $con->prepare('UPDATE utilisateurs SET solde = solde - :montant WHERE matricule = :matricule');
                $req->bindParam(':matricule', $utilisateur_id);
                $req->bindParam(':montant', $montant_total);
                if (!$req->execute()) {
                    throw new Exception("Échec du débit du solde");
                }
                echo json_encode([
                    'success' => true,
                    'message' => "Félicitation ! Votre annonce a été publiée avec succès.",
                    'code' => $code,
                    'notifications' => $notification_results
                ]);
            }
        } elseif ($action === 'save_album') {
            if (empty($_POST['code_annonce']) || empty($_POST['type']) || empty($_FILES['image']['tmp_name'])) {
                throw new Exception("Champs obligatoires manquants");
            }
            $code_annonce = $_POST['code_annonce'];
            $type = $_POST['type'];
            $imageContent = file_get_contents($_FILES['image']['tmp_name']);
            if (strlen($imageContent) > 15 * 1024 * 1024) {
                throw new Exception("La taille de l'image ne doit pas dépasser 15 Mo.");
            }
            $allowedTypes = ['image/jpeg', 'image/png'];
            if (!in_array($type, $allowedTypes)) {
                throw new Exception("Type d'image non supporté : $type");
            }
            $stmt = $con->prepare("INSERT INTO albums (titre, code_annonce, image, type, statut) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute(['Photo', $code_annonce, $imageContent, $type, 'Actif']);
            echo json_encode(['success' => true, 'message' => 'Image enregistrée avec succès']);
        } else {
            throw new Exception("Action non spécifiée");
        }
    } catch (Exception $e) {
        error_log("API Error: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
    exit;
}
header('Content-Type: text/html; charset=utf-8');
if (empty($_SESSION['matricule'])) {
    header('Location: connexion.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | Publier une annonce</title>
    <?php include 'config/content.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f5f5f5; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        .container { padding: 20px; }
        .skeleton { background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%); background-size: 200% 100%; animation: loading 1.5s infinite; }
        @keyframes loading { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }
        .skeleton-card { background: #fff; margin: 8px 10px; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .skeleton-text { height: 10px; background-color: #e0e0e0; margin-bottom: 5px; border-radius: 4px; }
        .skeleton-input { height: 38px; background-color: #e0e0e0; margin-bottom: 15px; border-radius: 8px; }
        .skeleton-textarea { height: 100px; background-color: #e0e0e0; margin-bottom: 15px; border-radius: 8px; }
        .header { margin-bottom: 20px; }
        .header-title { font-size: 24px; font-weight: bold; color: #414d63; }
        .header-subtitle { font-size: 14px; color: #414d63; margin-top: 4px; }
        .form-group { margin-bottom: 15px; }
        .form-label { margin-bottom: 6px; color: #414d63; font-weight: 500; }
        .form-control, .form-select { border: 1px solid #E5E5EA; border-radius: 8px; padding: 10px; font-size: 14px; background-color: #fff; color: #000; }
        .form-control:focus, .form-select:focus { border-color: #414d63; box-shadow: none; }
        .textarea { height: 100px; resize: none; }
        .media-buttons { display: flex; justify-content: space-between; margin-top: 10px; }
        .icon-button {
            background-color: #414d63;
            padding: 12px;
            border-radius: 8px;
            flex: 1;
            margin: 0 5px;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #fff;
            font-weight: 500;
        }
        .preview-container { position: relative; margin-top: 10px; }
        .selected-media { width: 100%; height: 200px; border-radius: 8px; object-fit: cover; }
        .selected-media.loaded { opacity: 1; transition: opacity 0.4s; }
        .remove-button { position: absolute; top: 10px; right: 10px; background-color: #ff0000; border-radius: 20px; padding: 4px; }
        .publish-button {
            background-color: #414d63;
            padding: 12px 20px;
            border-radius: 8px;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #fff;
            font-weight: 500;
            margin-top: 20px;
            border: none;
            width: 100%;
        }
        .error-container { display: flex; flex-direction: column; justify-content: center; align-items: center; padding: 20px; min-height: 300px; }
        .error-icon { font-size: 150px; color: #fa4447; margin-bottom: 20px; }
        .error-text { font-size: 16px; color: #fa4447; text-align: center; margin-bottom: 20px; }
        .modal-content { border-radius: 12px; max-height: 80vh; overflow-y: auto; }
        .modal-title { font-size: 20px; font-weight: bold; margin-bottom: 10px; color: #414d63; }
        .modal-label { font-weight: 600; margin-top: 10px; color: #414d63; }
        .modal-text { font-size: 14px; margin-top: 2px; color: #000; }
        .modal-button { flex: 1; padding: 12px; border-radius: 8px; text-align: center; color: #fff; font-weight: 600; margin: 5px; }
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
        .floating-btn:hover { color: white; box-shadow: 0 6px 16px rgba(250,68,71,0.4); }
    </style>
</head>
<body>
    <div class="container">

         <h2 class="fw-bold text-dark">
                        <a style="float:right;" class="btn btn-outline-secondary me-2" href="<?php echo rtrim((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER["PHP_SELF"]), '/'); ?>/app/dashboard">
                            <i class="bi bi-arrow-left me-2"></i>Retour
                        </a>
                    </h2><br>

        <!-- Skeleton Loader -->
        <div id="skeletonLoader" class="skeleton-card">
            <div class="header">
                <div class="skeleton-text" style="width: 50%; height: 24px; margin-bottom: 4px;"></div>
                <div class="skeleton-text" style="width: 70%; height: 14px;"></div>
            </div>
            <div style="padding: 10px;">
                <div class="skeleton-input"></div>
                <div class="skeleton-textarea"></div>
                <div class="skeleton-input"></div>
                <div class="skeleton-input"></div>
                <div class="skeleton-input"></div>
            </div>
        </div>
        <!-- Main Content -->
        <div id="mainContent" class="d-none">
            <div class="header">
                <h1 class="header-title">Publier une annonce</h1>
                <p class="header-subtitle">Partagez votre annonce avec la communauté</p>
            </div>
            <form id="annonceForm" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="titre" class="form-label">Titre *</label>
                    <input type="text" id="titre" name="titre" class="form-control" placeholder="Entrez le titre de votre annonce" required>
                </div>
                <div class="form-group">
                    <label for="description" class="form-label">Description *</label>
                    <textarea id="description" name="description" class="form-control textarea" placeholder="Entrez la description" required></textarea>
                </div>
                <div class="form-group">
                    <label for="quantite" class="form-label">Audience *</label>
                    <input type="number" id="quantite" name="quantite" class="form-control" placeholder="Nombre de personnes" min="5" required>
                </div>
                <div class="form-group">
                    <label for="categorie" class="form-label">Catégorie *</label>
                    <select id="categorie" name="categorie" class="selectpicker form-control" data-live-search="true" data-width="100%" required>
                        <option value="Publicité">Publicité</option>
                        <option value="Avis de recherche">Avis de recherche</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Images supplémentaires (max 3)</label>
                    <div class="d-flex justify-content-between mb-3">
                        <button type="button" class="icon-button" onclick="document.getElementById('album1').click()">Photo 1 <i class="bi bi-image ms-2"></i></button>
                        <button type="button" class="icon-button" onclick="document.getElementById('album2').click()">Photo 2 <i class="bi bi-image ms-2"></i></button>
                        <button type="button" class="icon-button" onclick="document.getElementById('album3').click()">Photo 3 <i class="bi bi-image ms-2"></i></button>
                    </div>
                    <input type="file" id="album1" accept="image/*" class="d-none" onchange="previewAlbumImage(1, this)">
                    <input type="file" id="album2" accept="image/*" class="d-none" onchange="previewAlbumImage(2, this)">
                    <input type="file" id="album3" accept="image/*" class="d-none" onchange="previewAlbumImage(3, this)">
                    <div id="albumPreviews" class="d-flex justify-content-between mb-3">
                        <div id="albumPreview1" class="text-center" style="width: 100px; height: 100px; border-radius: 8px; background-color: #e5e5ea; display: flex; justify-content: center; align-items: center;">Vide</div>
                        <div id="albumPreview2" class="text-center" style="width: 100px; height: 100px; border-radius: 8px; background-color: #e5e5ea; display: flex; justify-content: center; align-items: center;">Vide</div>
                        <div id="albumPreview3" class="text-center" style="width: 100px; height: 100px; border-radius: 8px; background-color: #e5e5ea; display: flex; justify-content: center; align-items: center;">Vide</div>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Média principal</label>
                    <div class="media-buttons">
                        <button type="button" class="icon-button" onclick="document.getElementById('mediaInput').click()">Galerie <i class="bi bi-image ms-2"></i></button>
                        <button type="button" class="icon-button" onclick="document.getElementById('mediaInput').click()">Photo <i class="bi bi-camera ms-2"></i></button>
                        <button type="button" class="icon-button" onclick="document.getElementById('mediaInput').click()">Vidéo <i class="bi bi-camera-video ms-2"></i></button>
                    </div>
                    <input type="file" id="mediaInput" accept="image/*,video/*" class="d-none" onchange="previewMedia(this)">
                    <div id="mediaPreview" class="preview-container d-none"></div>
                </div>
                <button type="button" id="publishButton" class="publish-button" onclick="confirmPublication()">Publier <i class="bi bi-send ms-2"></i></button>
            </form>
        </div>
        <!-- Error Container -->
        <div id="errorContainer" class="error-container d-none">
            <i class="bi bi-wifi-off error-icon"></i>
            <p id="errorText" class="error-text"></p>
            <button id="retryBtn" class="btn btn-danger">Réessayer</button>
        </div>
    </div>
    <!-- Modal Recap -->
    <div class="modal fade" id="recapModal" tabindex="-1" aria-labelledby="recapModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="recapModalLabel">Récapitulatif de l'annonce</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="modal-label">Titre :</div>
                    <div id="modalTitre" class="modal-text"></div>
                    <div class="modal-label">Description :</div>
                    <div id="modalDescription" class="modal-text"></div>
                    <div class="modal-label">Audience :</div>
                    <div id="modalQuantite" class="modal-text"></div>
                    <div class="modal-label">Catégorie :</div>
                    <div id="modalCategorie" class="modal-text"></div>
                    <div id="modalMediaPreview" class="mt-3"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="modal-button" style="background-color: #ff4d4d;" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" id="validateButton" class="modal-button" style="background-color: #414d63;">Valider</button>
                </div>
            </div>
        </div>
    </div>
    <!-- Floating Button -->
    <a href="annonces.php" class="floating-btn" title="Retour à la liste"><i class="bi bi-arrow-left"></i></a>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz" crossorigin="anonymous"></script>
    <script>
        const API_URL = window.location.href.split('?')[0] + '?ajax=1';
        const PLACEHOLDER_IMAGE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        let mediaFile = null;
        let albumFiles = [null, null, null];
        let loading = false;
        let error = '';
        function previewMedia(input) {
            if (input.files && input.files[0]) {
                const file = input.files[0];
                if (file.size > 15 * 1024 * 1024) {
                    alert('Erreur : La taille du fichier ne doit pas dépasser 15 Mo.');
                    input.value = '';
                    return;
                }
                const reader = new FileReader();
                reader.onload = function(e) {
                    const type = file.type || 'image/jpeg';
                    const preview = document.getElementById('mediaPreview');
                    preview.classList.remove('d-none');
                    if (type.startsWith('image/')) {
                        preview.innerHTML = `
                            <img src="${e.target.result}" class="selected-media loaded" alt="Media">
                            <button type="button" class="remove-button" onclick="removeMedia()"><i class="bi bi-x-circle"></i></button>
                        `;
                    } else if (type.startsWith('video/')) {
                        preview.innerHTML = `
                            <video src="${e.target.result}" class="selected-media" controls loop><source src="${e.target.result}" type="${type}"></video>
                            <button type="button" class="remove-button" onclick="removeMedia()"><i class="bi bi-x-circle"></i></button>
                        `;
                    }
                    mediaFile = { file, type };
                };
                reader.readAsDataURL(file);
            }
        }
        function removeMedia() {
            document.getElementById('mediaPreview').classList.add('d-none');
            document.getElementById('mediaPreview').innerHTML = '';
            document.getElementById('mediaInput').value = '';
            mediaFile = null;
        }
        function previewAlbumImage(index, input) {
            if (input.files && input.files[0]) {
                const file = input.files[0];
                if (file.size > 15 * 1024 * 1024) {
                    alert('Erreur : La taille de l’image ne doit pas dépasser 15 Mo.');
                    input.value = '';
                    return;
                }
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById(`albumPreview${index}`);
                    preview.innerHTML = `
                        <img src="${e.target.result}" style="width: 100px; height: 100px; border-radius: 8px; object-fit: cover;">
                        <button type="button" style="position: absolute; top: 5px; right: 5px; background-color: #ff0000; border-radius: 12px; padding: 2px;" onclick="removeAlbumImage(${index})"><i class="bi bi-x-circle"></i></button>
                    `;
                    albumFiles[index - 1] = { file, type: file.type || 'image/jpeg' };
                };
                reader.readAsDataURL(file);
            }
        }
        function removeAlbumImage(index) {
            const preview = document.getElementById(`albumPreview${index}`);
            preview.innerHTML = 'Vide';
            preview.style.backgroundColor = '#e5e5ea';
            preview.style.display = 'flex';
            preview.style.justifyContent = 'center';
            preview.style.alignItems = 'center';
            document.getElementById(`album${index}`).value = '';
            albumFiles[index - 1] = null;
        }
        function confirmPublication() {
            const titre = document.getElementById('titre').value.trim();
            const description = document.getElementById('description').value.trim();
            const quantite = parseInt(document.getElementById('quantite').value);
            const categorie = document.getElementById('categorie').value;
            if (!titre || !description || !quantite || isNaN(quantite) || quantite < 5) {
                alert('Erreur : Veuillez remplir correctement tous les champs (audience ≥ 5).');
                return;
            }
            document.getElementById('modalTitre').textContent = titre;
            document.getElementById('modalDescription').textContent = description;
            document.getElementById('modalQuantite').textContent = quantite;
            document.getElementById('modalCategorie').textContent = categorie;
            const modalMediaPreview = document.getElementById('modalMediaPreview');
            if (mediaFile) {
                modalMediaPreview.innerHTML = mediaFile.type.startsWith('image/') ?
                    `<img src="${document.querySelector('#mediaPreview .selected-media')?.src || PLACEHOLDER_IMAGE}" style="width: 100%; height: 200px; border-radius: 8px;">` :
                    `<video src="${document.querySelector('#mediaPreview .selected-media')?.src}" style="width: 100%; height: 200px; border-radius: 8px;" controls><source src="${document.querySelector('#mediaPreview .selected-media')?.src}" type="${mediaFile.type}"></video>`;
            } else {
                modalMediaPreview.innerHTML = '';
            }
            const modal = new bootstrap.Modal(document.getElementById('recapModal'));
            modal.show();
        }
        async function saveAnnonce() {
            if (loading) return;
            loading = true;
            document.getElementById('publishButton').disabled = true;
            document.getElementById('publishButton').textContent = 'Publication...';
            const formData = new FormData();
            const code = Math.floor(100000000000 + Math.random() * 900000000000).toString();
            formData.append('action', 'save_annonce');
            formData.append('code', code);
            formData.append('titre', document.getElementById('titre').value);
            formData.append('description', document.getElementById('description').value);
            formData.append('quantite', document.getElementById('quantite').value);
            formData.append('categorie', document.getElementById('categorie').value);
            formData.append('type', mediaFile?.type || 'image/jpeg');
            if (mediaFile) {
                formData.append('photo', mediaFile.file);
            }
            try {
                const response = await fetch(API_URL, {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                if (!result.success) {
                    throw new Error(result.message || 'Erreur lors de la publication');
                }
                for (let i = 0; i < albumFiles.length; i++) {
                    if (albumFiles[i]) {
                        const albumFormData = new FormData();
                        albumFormData.append('action', 'save_album');
                        albumFormData.append('code_annonce', result.code);
                        albumFormData.append('type', albumFiles[i].type);
                        albumFormData.append('image', albumFiles[i].file);
                        const albumResponse = await fetch(API_URL, {
                            method: 'POST',
                            body: albumFormData
                        });
                        const albumResult = await albumResponse.json();
                        if (!albumResult.success) {
                            console.error(`Erreur upload album ${i + 1}: ${albumResult.message}`);
                        }
                    }
                }
                alert('Succès : ' + result.message);
                document.getElementById('annonceForm').reset();
                removeMedia();
                for (let i = 1; i <= 3; i++) removeAlbumImage(i);
                const modal = bootstrap.Modal.getInstance(document.getElementById('recapModal'));
                modal.hide();
            } catch (err) {
                error = err.message || 'Une erreur est survenue';
                showError();
            } finally {
                loading = false;
                document.getElementById('publishButton').disabled = false;
                document.getElementById('publishButton').textContent = 'Publier';
            }
        }
        function showError() {
            document.getElementById('skeletonLoader').classList.add('d-none');
            document.getElementById('mainContent').classList.add('d-none');
            document.getElementById('errorText').textContent = error;
            document.getElementById('errorContainer').classList.remove('d-none');
        }
        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('skeletonLoader').classList.add('d-none');
            document.getElementById('mainContent').classList.remove('d-none');
            document.getElementById('validateButton').addEventListener('click', saveAnnonce);
            document.getElementById('retryBtn').addEventListener('click', () => {
                document.getElementById('errorContainer').classList.add('d-none');
                document.getElementById('mainContent').classList.remove('d-none');
            });
        });
    </script>
</body>
</html>