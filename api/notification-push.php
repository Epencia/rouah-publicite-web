<?php
date_default_timezone_set('UTC');
require '../database/database.php';


// Récupérer les utilisateur_id distincts de la table geolocalisation
$sql = "SELECT DISTINCT utilisateur_id FROM geolocalisation";
$stmt = $con->query($sql);
$sol = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Récupérer les tokens push associés
$tokens = [];
foreach ($sol as $utilisateur_id) {
    $sql = "SELECT push_token FROM user_tokens WHERE utilisateur_id = :utilisateur_id";
    $stmt = $con->prepare($sql);
    $stmt->execute(['utilisateur_id' => $utilisateur_id]);
    $token = $stmt->fetchColumn();
    if ($token) {
        $tokens[] = $token;
    }
}

// Vérifier s'il y a des tokens à envoyer
if (empty($tokens)) {
    die("Aucun token push trouvé pour les utilisateurs.");
}

// Préparer les notifications (par lots de 100 pour respecter les limites d'Expo)
$messages = [];
foreach ($tokens as $token) {
    $messages[] = [
        'to' => $token,
        'sound' => 'default',
        'title' => 'Nouvelle mise à jour de géolocalisation',
        'body' => 'Une nouvelle donnée de géolocalisation a été enregistrée.',
        'data' => ['extraData' => 'Données supplémentaires ici'],
    ];
}

// Diviser les messages en lots de 100
$batches = array_chunk($messages, 100);

// URL de l'API Expo
$expo_url = 'https://exp.host/--/api/v2/push/send';

// Envoyer les notifications par lots
foreach ($batches as $batch) {
    $ch = curl_init($expo_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: application/json',
        'Content-Type: application/json',
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($batch));

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200) {
        echo "Erreur lors de l'envoi des notifications : " . $response . "\n";
    } else {
        echo "Notifications envoyées avec succès pour ce lot.\n";
    }

    // Ajouter un délai pour respecter la limite de débit (600 notifications/seconde)
    usleep(200000); // 200ms de délai entre les lots
}

echo "Envoi des notifications terminé.\n";
?>