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
    // Récupérer les articles actifs avec les informations de l'utilisateur
    $stmt = $con->prepare("
        SELECT a.*, u.nom_prenom, u.telephone,u.photo AS user_photo,u.type AS user_type
FROM articles a
LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id
LEFT JOIN licences l 
       ON u.utilisateur_id = l.utilisateur_id
       AND l.etat_licence = 'Actif'
       AND CURDATE() BETWEEN l.date_debut AND l.date_fin
WHERE a.etat = 'Actif'
  AND l.code_licence IS NOT NULL
    ");
    $stmt->execute();
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Traiter les images pour les convertir en base64
    foreach ($articles as &$article) {
        if ($article['photo'] && !empty($article['photo'])) {
            $article['photo_base64'] = base64_encode($article['photo']);
        } else {
            $article['photo_base64'] = null;
        }
        unset($article['photo']); // Supprimer le champ binaire pour réduire la taille de la réponse

         // Process user photo
        if ($article['user_photo'] && !empty($article['user_photo'])) {
            $article['user_photo_base64'] = base64_encode($article['user_photo']);
        } else {
            $article['user_photo_base64'] = null;
        }
        unset($article['user_photo']); // Remove binary field to reduce response size

        // Récupération des médias depuis albums
    $albumQuery = $con->prepare("SELECT image, type FROM albums WHERE code_annonce = :code AND statut='Actif'");
    $albumQuery->bindValue(':code', $article['article_id'], PDO::PARAM_STR);
    $albumQuery->execute();
    $albums = $albumQuery->fetchAll(PDO::FETCH_ASSOC);

    $article['albums'] = array_map(function($m) {
        return [
            'uri' => 'data:' . $m['type'] . ';base64,' . base64_encode($m['image']),
            'type' => $m['type']  // type peut être 'image/png' ou 'video/mp4'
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