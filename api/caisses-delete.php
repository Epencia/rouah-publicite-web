<?php
header('Content-Type: application/json; charset=UTF-8');
date_default_timezone_set('UTC');
require '../database/database.php';

$response = ['success' => false, 'message' => 'Erreur inconnue'];

try {
    $numero = $_POST['numero_caisse'] ?? $_GET['numero_caisse'] ?? null;

    if (!$numero) {
        echo json_encode(['success' => false, 'message' => 'caisse non spécifiée']);
        exit;
    }

    $stmt = $con->prepare("DELETE FROM caisses WHERE numero_caisse = :numero");
    $stmt->bindValue(':numero', $numero, PDO::PARAM_STR);

    if ($stmt->execute()) {
        if ($stmt->rowCount() > 0) {
            $response = ['success' => true, 'message' => 'caisse supprimée'];
        } else {
            $response = ['success' => false, 'message' => "Aucune caisse trouvée avec ce numéro"];
        }
    } else {
        $response = ['success' => false, 'message' => 'Erreur lors de l’exécution'];
    }
} catch (Exception $e) {
    $response = ['success' => false, 'message' => 'Erreur serveur: ' . $e->getMessage()];
}

echo json_encode($response);
exit;
