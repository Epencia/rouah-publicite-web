<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require '../database/database.php';


$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!isset($data['push_token'])) {
    echo json_encode(['error' => 'Données manquantes']);
    exit;
}

$utilisateur_id = $data['utilisateur_id'];
$push_token = $data['push_token'];
$device = $data['device'];

try {
    
    // Vérifier si le token existe déjà pour cet utilisateur
    $checkQuery = "SELECT id FROM user_tokens WHERE utilisateur_id = ? AND push_token = ?";
    $checkStmt = $con->prepare($checkQuery);
    $checkStmt->execute([$utilisateur_id, $push_token]);
    
    if ($checkStmt->rowCount() > 0) {
        // Mettre à jour les informations du device
        $updateQuery = "UPDATE user_tokens SET device = ?, date = NOW() 
                       WHERE utilisateur_id = ? AND push_token = ?";
        $updateStmt = $con->prepare($updateQuery);
        $updateStmt->execute([$device, $utilisateur_id, $push_token]);
        
        echo json_encode(['success' => true, 'message' => 'Token déjà existant, informations mises à jour']);
        exit;
    }
    
    // Vérifier si l'utilisateur a déjà d'autres tokens (limiter à 3 devices max)
    $countQuery = "SELECT COUNT(*) as count FROM user_tokens WHERE utilisateur_id = ?";
    $countStmt = $con->prepare($countQuery);
    $countStmt->execute([$utilisateur_id]);
    $result = $countStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['count'] >= 3) {
        // Supprimer le token le plus ancien
        $deleteOldQuery = "DELETE FROM user_tokens WHERE utilisateur_id = ? 
                          ORDER BY date ASC LIMIT 1";
        $deleteOldStmt = $con->prepare($deleteOldQuery);
        $deleteOldStmt->execute([$utilisateur_id]);
    }
    
    // Insérer le nouveau token avec les informations du device
    $insertQuery = "INSERT INTO user_tokens (utilisateur_id, push_token, device, date) 
                   VALUES (?, ?, ?, NOW())";
    $insertStmt = $con->prepare($insertQuery);
    $insertStmt->execute([$utilisateur_id, $push_token, $device]);
    
    if ($insertStmt->rowCount() > 0) {
        echo json_encode([
            'success' => true, 
            'message' => 'Token enregistré avec succès',
            'device' => json_decode($device, true)
        ]);
    } else {
        echo json_encode(['error' => 'Échec de l\'enregistrement']);
    }
} catch (PDOException $e) {
    error_log('Erreur PDO: ' . $e->getMessage());
    echo json_encode(['error' => 'Erreur de base de données: ' . $e->getMessage()]);
} catch (Exception $e) {
    error_log('Erreur: ' . $e->getMessage());
    echo json_encode(['error' => 'Erreur inattendue: ' . $e->getMessage()]);
}
?>