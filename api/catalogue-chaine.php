<?php
header('Content-Type: application/json');
date_default_timezone_set('UTC');

try {
    require '../database/database.php';
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur de connexion à la base de données']);
    exit;
}

try {

    // Vérifier si un utilisateur_id est passé en GET
    $utilisateurId = isset($_GET['utilisateur_id']) ? $_GET['utilisateur_id'] : null;

    // Requête avec ou sans filtre
    $sql = "
        SELECT a.*, u.nom_prenom, u.telephone, u.photo AS user_photo, u.type AS user_type
        FROM articles a
        LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id
        LEFT JOIN licences l 
            ON u.utilisateur_id = l.utilisateur_id
            AND l.etat_licence = 'Actif'
            AND CURDATE() BETWEEN l.date_debut AND l.date_fin
        WHERE a.etat = 'Actif' AND u.utilisateur_id=:utilisateur_id
    ";
    $stmt = $con->prepare($sql);
    $stmt->bindValue(':utilisateur_id', $utilisateurId, PDO::PARAM_INT);
    $stmt->execute();
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Traiter les images pour les convertir en base64
    foreach ($articles as &$article) {

        // Photo de l'article
        if (!empty($article['photo'])) {
            $article['photo_base64'] = base64_encode($article['photo']);
        } else {
            $article['photo_base64'] = null;
        }
        unset($article['photo']);

        // Photo de l'utilisateur
        if (!empty($article['user_photo'])) {
            $article['user_photo_base64'] = base64_encode($article['user_photo']);
        } else {
            $article['user_photo_base64'] = null;
        }
        unset($article['user_photo']);

        // Récupération des médias depuis albums
        $albumQuery = $con->prepare("SELECT image, type FROM albums WHERE code_annonce = :code AND statut='Actif'");
        $albumQuery->bindValue(':code', $article['article_id'], PDO::PARAM_STR);
        $albumQuery->execute();
        $albums = $albumQuery->fetchAll(PDO::FETCH_ASSOC);

        $article['albums'] = array_map(function($m) {
            return [
                'uri' => 'data:' . $m['type'] . ';base64,' . base64_encode($m['image']),
                'type' => $m['type']
            ];
        }, $albums);
    }

    echo json_encode([
        'success' => true,
        'data' => $articles
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur de requête : ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur inattendue : ' . $e->getMessage()]);
}
?>