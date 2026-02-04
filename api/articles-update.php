<?php
header('Content-Type: application/json');
require '../database/database.php';

try {
    if (!isset($_GET['id'])) {
        echo json_encode(['success' => false, 'message' => 'ID de l\'article manquant']);
        exit;
    }

    $article_id = $_GET['id'];
    $data = json_decode(file_get_contents('php://input'), true);

    // Construire dynamiquement la requête
    $fields = [];
    $params = [];

    if (isset($data['titre'])) { $fields[] = "titre = :titre"; $params[':titre'] = $data['titre']; }
    if (isset($data['description'])) { $fields[] = "description = :description"; $params[':description'] = $data['description']; }
    if (isset($data['prix'])) { $fields[] = "prix = :prix"; $params[':prix'] = $data['prix']; }
     if (isset($data['devise'])) { $fields[] = "devise = :devise"; $params[':devise'] = $data['devise']; }
    if (isset($data['statut'])) { $fields[] = "statut = :statut"; $params[':statut'] = $data['statut']; }
    if (isset($data['youtube_url'])) { $fields[] = "youtube_url = :youtube_url"; $params[':youtube_url'] = $data['youtube_url']; }
    if (isset($data['etat'])) { $fields[] = "etat = :etat"; $params[':etat'] = $data['etat']; }

    if (isset($data['photo_base64']) && !empty($data['photo_base64'])) {
        $fields[] = "photo = :photo";
        $params[':photo'] = base64_decode($data['photo_base64']);
        $fields[] = "type_photo = :type_photo";
        $params[':type_photo'] = $data['type_photo'] ?? 'jpeg';
    }

    if (empty($fields)) {
        echo json_encode(['success' => false, 'message' => 'Aucune donnée à mettre à jour']);
        exit;
    }

    $sql = "UPDATE articles SET " . implode(', ', $fields) . " WHERE article_id = :article_id";
    $params[':article_id'] = $article_id;

    $stmt = $con->prepare($sql);

    if ($stmt->execute($params)) {
        echo json_encode(['success' => true, 'message' => 'Article mis à jour avec succès']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Impossible de mettre à jour l\'article']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
