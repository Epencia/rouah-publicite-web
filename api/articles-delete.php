<?php
// articles-delete.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Autoriser toutes les origines (à ajuster pour plus de sécurité)
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type, Accept');

require '../database/database.php';

try {
    if (!isset($_GET['id'])) {
        echo json_encode(['success' => false, 'message' => 'ID de l\'article manquant']);
        exit;
    }

    $article_id = $_GET['id'];

    // Récupérer le code_annonce
    $stmt = $con->prepare("SELECT article_id FROM articles WHERE article_id = :id");
    $stmt->bindParam(':id', $article_id);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        echo json_encode(['success' => false, 'message' => 'Article non trouvé']);
        exit;
    }

    $code_annonce = $row['article_id'];

    // Supprimer les albums associés
    $stmt = $con->prepare("UPDATE albums SET statut='Supprimé' WHERE code_annonce = :code");
    $stmt->bindParam(':code', $code_annonce);
    $stmt->execute();

    // Supprimer l'article
    $stmt = $con->prepare("UPDATE articles SET etat='Supprimé' WHERE article_id = :id");
    $stmt->bindParam(':id', $article_id);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Article supprimé avec succès']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Impossible de supprimer l\'article']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>