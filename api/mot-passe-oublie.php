<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, Accept');

date_default_timezone_set('UTC');
require '../database/database.php';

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
        error_log("Erreur notification push: HTTP $http_code - $response");
        return ['status' => 'error', 'error' => "Erreur HTTP $http_code"];
    }

    $result = json_decode($response, true);
    if (isset($result['errors'])) {
        error_log("Erreur API Expo: " . json_encode($result['errors']));
        return ['status' => 'error', 'errors' => $result['errors']];
    }

    return [
        'status' => 'ok',
        'receiptId' => $result['data']['id'] ?? null
    ];
}

// Gérer les requêtes OPTIONS pour CORS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // MÉTHODE ULTRA SIMPLE - Testez d'abord avec GET
    $telephone = '';
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['telephone'])) {
        $telephone = trim($_GET['telephone']);
    }
    elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Pour POST, essayer toutes les méthodes possibles
        if (isset($_POST['telephone'])) {
            $telephone = trim($_POST['telephone']);
        } else {
            $input = file_get_contents('php://input');
            if (!empty($input)) {
                $data = json_decode($input, true);
                if (json_last_error() === JSON_ERROR_NONE && isset($data['telephone'])) {
                    $telephone = trim($data['telephone']);
                }
            }
        }
    }

    // DEBUG: Envoyer ce qu'on a reçu
    error_log("Méthode: " . $_SERVER['REQUEST_METHOD']);
    error_log("Téléphone reçu: '" . $telephone . "'");
    error_log("POST: " . print_r($_POST, true));
    error_log("GET: " . print_r($_GET, true));

    if (empty($telephone)) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Le numéro de téléphone est obligatoire',
            'debug' => [
                'method' => $_SERVER['REQUEST_METHOD'],
                'post_data' => $_POST,
                'get_data' => $_GET,
                'raw_input' => file_get_contents('php://input')
            ]
        ]);
        exit;
    }

    // Recherche de l'utilisateur par téléphone
    $req = $con->prepare("
        SELECT u.utilisateur_id, u.matricule, u.login, u.mdp 
        FROM utilisateurs u 
        WHERE u.telephone = :telephone AND u.etat = 'Actif'
    ");
    $req->bindParam(':telephone', $telephone);
    $req->execute();
    $user = $req->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Aucun compte trouvé avec ce numéro de téléphone: ' . $telephone
        ]);
        exit;
    }

    // Récupération du token push
    $tokenReq = $con->prepare("
        SELECT push_token 
        FROM user_tokens 
        WHERE utilisateur_id = :utilisateur_id
    ");
    $tokenReq->bindParam(':utilisateur_id', $user['utilisateur_id']);
    $tokenReq->execute();
    $tokenData = $tokenReq->fetch(PDO::FETCH_ASSOC);

    if (!$tokenData || empty($tokenData['push_token'])) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Aucun appareil enregistré pour la réception de notifications'
        ]);
        exit;
    }

    // Préparation du message
    $title = "Récupération de mot de passe";
    $message = "Votre identifiant: {$user['login']}\nVotre mot de passe: {$user['mdp']}";

    // Envoi de la notification
    $notificationResult = sendPushNotification(
        $tokenData['push_token'],
        $title,
        $message,
        [
            'type' => 'password_recovery',
            'utilisateur_id' => $user['utilisateur_id']
        ]
    );

    if ($notificationResult['status'] === 'ok') {
        echo json_encode([
            'status' => 'success',
            'message' => 'Vos identifiants ont été envoyés par notification push'
        ]);
    } else {
        throw new Exception("Erreur lors de l'envoi de la notification");
    }

} catch (PDOException $e) {
    error_log("Erreur DB: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => 'Erreur de base de données'
    ]);
} catch (Exception $e) {
    error_log("Erreur: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>