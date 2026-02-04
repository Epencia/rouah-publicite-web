<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require '../database/database.php';

try {
    $videoCode = isset($_GET['code']) ? $_GET['code'] : null;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 1; // lazy load 1 vidéo par page

    if ($videoCode) {
        $update = $con->prepare("UPDATE chaines SET vues = vues + 1 WHERE code = :code");
        $update->execute(['code' => $videoCode]);
    }

    $sql = "SELECT c.code, c.titre, c.description, c.url, c.vues, c.likes AS video_likes,
                   u.nom_prenom, u.photo, u.type
            FROM chaines c
            LEFT JOIN utilisateurs u ON c.utilisateur_id = u.utilisateur_id
            WHERE c.etat = 'Actif'
            ORDER BY c.date DESC
            LIMIT :limit OFFSET :offset";

    $stmt = $con->prepare($sql);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $videos = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $videos[] = [
            'code' => $row['code'],
            'url' => $row['url'],
            'user' => $row['nom_prenom'],
            'userPhoto' => $row['photo'] ? 'data:' . $row['type'] . ';base64,' . base64_encode($row['photo']) : null,
            'description' => $row['description'],
            'likes' => (int)$row['video_likes'],
            'views' => (int)$row['vues'],
        ];
    }

    echo json_encode(['success' => true, 'videos' => $videos]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur base de données: ' . $e->getMessage()]);
}
