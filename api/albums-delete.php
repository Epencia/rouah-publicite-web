<?php
header('Content-Type: application/json');
require '../database/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Méthode POST requise']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$code_annonce = $input['code_annonce'] ?? '';

if (empty($code_annonce)) {
    echo json_encode(['success' => false, 'message' => 'code_annonce requis']);
    exit;
}

try {
    $stmt = $con->prepare("DELETE FROM albums WHERE code_annonce = ?");
    $deleted = $stmt->execute([$code_annonce]);
    echo json_encode([
        'success' => true, 
        'message' => 'Albums supprimés (' . $pdo->rowCount() . ' supprimé(s))'
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>