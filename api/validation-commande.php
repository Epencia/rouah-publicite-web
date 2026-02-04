<?php
date_default_timezone_set('UTC');
require '../database/database.php';

header('Content-Type: application/json');

// Fonction pour envoyer une notification push via l'API d'Expo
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
        error_log("Erreur lors de l'envoi de la notification à $expo_push_token: HTTP $http_code - $response");
        return ['status' => 'error', 'error' => "Erreur HTTP $http_code: $response"];
    }

    $result = json_decode($response, true);
    if (isset($result['errors'])) {
        error_log("Erreur API Expo pour $expo_push_token: " . json_encode($result['errors']));
        return ['status' => 'error', 'errors' => $result['errors']];
    }

    return [
        'status' => 'ok',
        'receiptId' => $result['data']['id'] ?? null
    ];
}

try {
    // Vérification des champs obligatoires
    if (empty($_POST['utilisateur_id']) || empty($_POST['titre']) || empty($_POST['description'])) {
        throw new Exception("Les champs utilisateur_id, titre et description sont obligatoires");
    }

    $utilisateur_id = $_POST['utilisateur_id'];
    $titre = $_POST['titre'];
    $description = $_POST['description'];

    // Récupérer les tokens depuis la base
    $req = $con->prepare("
        SELECT ut.push_token 
        FROM utilisateurs u
        INNER JOIN user_tokens ut ON u.matricule = ut.utilisateur_id
        WHERE u.matricule = :matricule
    ");
    $req->bindParam(':matricule', $utilisateur_id);
    $req->execute();
    $tokens = $req->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($tokens)) {
        $notification_results = [];
        foreach ($tokens as $row) {
            // Vérifier que le token existe
            if (!empty($row['push_token'])) {
                $result = sendPushNotification(
                    $row['push_token'],
                    $titre,
                    $description,
                    [] // data optionnel
                );
                $notification_results[] = $result;
            }
        }

        echo json_encode([
            'status' => 'success',
            'message' => "Notifications envoyées",
            'notifications' => $notification_results
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => "Aucun token trouvé pour cet utilisateur ou utilisateur inexistant"
        ]);
    }
} catch (PDOException $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Erreur de base de données: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>