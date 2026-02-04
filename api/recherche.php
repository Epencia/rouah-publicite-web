<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Configuration de la base de données
require '../database/database.php';

// Récupération des données POST
$input = json_decode(file_get_contents('php://input'), true);
$search_term = isset($input['search_term']) ? trim($input['search_term']) : '';

if (empty($search_term)) {
    echo json_encode(['success' => false, 'message' => 'Terme de recherche vide']);
    exit;
}

try {
    // Recherche dans les articles avec jointure sur les utilisateurs et albums
    $sql_articles = "
        SELECT 
            'article' as result_type,
            a.article_id,
            a.titre,
            a.description,
            a.prix,
            a.devise,
            a.statut,
            a.youtube_url,
            a.photo as photo_principale,
            a.type_photo as type_photo,
            a.utilisateur_id,
            a.etat,
            u.nom_prenom,
            u.photo as user_photo,
            u.type as user_type_photo
        FROM articles a
        LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id
        WHERE a.etat = 'Actif' 
          AND (a.titre LIKE :search OR a.description LIKE :search OR u.nom_prenom LIKE :search)
    ";

    // Recherche dans les annonces avec jointure sur les utilisateurs et albums
    $sql_annonces = "
        SELECT 
            'annonce' as result_type,
            an.code,
            an.titre,
            an.description,
            an.date,
            an.heure,
            an.categorie,
            an.prix,
            an.quantite,
            an.montant,
            an.vues,
            an.photo as photo_principale,
            an.type as type_photo,
            an.utilisateur_id,
            an.etat,
            u.nom_prenom,
            u.photo as user_photo,
            u.type as user_type_photo
        FROM annonces an
        LEFT JOIN utilisateurs u ON an.utilisateur_id = u.utilisateur_id
        WHERE an.etat = 'Actif' 
          AND (an.titre LIKE :search OR an.description LIKE :search OR an.categorie LIKE :search OR u.nom_prenom LIKE :search)
    ";

    // Préparation et exécution pour les articles
    $stmt_articles = $con->prepare($sql_articles);
    $search_param = "%$search_term%";
    $stmt_articles->bindParam(':search', $search_param);
    $stmt_articles->execute();
    $articles = $stmt_articles->fetchAll(PDO::FETCH_ASSOC);

    // Préparation et exécution pour les annonces
    $stmt_annonces = $con->prepare($sql_annonces);
    $stmt_annonces->bindParam(':search', $search_param);
    $stmt_annonces->execute();
    $annonces = $stmt_annonces->fetchAll(PDO::FETCH_ASSOC);

    // Combiner et trier les résultats
    $all_results = array_merge($articles, $annonces);
    
    // Trier par pertinence
    usort($all_results, function($a, $b) use ($search_term) {
        $a_score = 0;
        $b_score = 0;
        
        // Priorité aux correspondances exactes dans le titre
        if (stripos($a['titre'], $search_term) === 0) $a_score += 3;
        if (stripos($b['titre'], $search_term) === 0) $b_score += 3;
        
        // Priorité aux correspondances dans le titre
        if (stripos($a['titre'], $search_term) !== false) $a_score += 2;
        if (stripos($b['titre'], $search_term) !== false) $b_score += 2;
        
        // Priorité aux correspondances dans le nom d'utilisateur
        if (stripos($a['nom_prenom'], $search_term) !== false) $a_score += 2;
        if (stripos($b['nom_prenom'], $search_term) !== false) $b_score += 2;
        
        // Priorité aux correspondances dans la description
        if (stripos($a['description'], $search_term) !== false) $a_score += 1;
        if (stripos($b['description'], $search_term) !== false) $b_score += 1;
        
        return $b_score - $a_score;
    });

    // Formater les résultats
    $formatted_results = [];
    foreach ($all_results as $row) {
        $base_item = [
            'titre' => $row['titre'],
            'description' => $row['description'],
            'utilisateur_id' => $row['utilisateur_id'],
            'etat' => $row['etat'],
            'nom_prenom' => $row['nom_prenom']
        ];

        // Traitement de la photo utilisateur
        $user_photo = null;
        if ($row['user_photo']) {
            $user_photo = 'data:'.$row['user_type_photo'].';base64,' . base64_encode($row['user_photo']);
        }

        // Récupération des albums
        $albums_data = [];
        $code_annonce = $row['result_type'] === 'article' ? $row['article_id'] : $row['code'];
        
        $albumQuery = $con->prepare("SELECT image, type FROM albums WHERE code_annonce = :code AND statut='Actif'");
        $albumQuery->bindValue(':code', $code_annonce, PDO::PARAM_STR);
        $albumQuery->execute();
        $albums = $albumQuery->fetchAll(PDO::FETCH_ASSOC);

        foreach ($albums as $album) {
            $albums_data[] = [
                'id' => uniqid(),
                'image' => 'data:' . $album['type'] . ';base64,' . base64_encode($album['image']),
                'type' => $album['type']
            ];
        }

        // Traitement de la photo principale
        $photo_principale = null;
        if ($row['photo_principale']) {
            $photo_principale = 'data:' . $row['type_photo'] . ';base64,' . base64_encode($row['photo_principale']);
        }

        if ($row['result_type'] === 'article') {
            $formatted_results[] = array_merge($base_item, [
                'resultType' => 'article',
                'id' => $row['article_id'],
                'article_id' => $row['article_id'],
                'prix' => $row['prix'],
                'devise' => $row['devise'],
                'statut' => $row['statut'],
                'youtube_url' => $row['youtube_url'],
                'photo_principale' => $photo_principale,
                'type_photo' => $row['type_photo'],
                'user_photo' => $user_photo,
                'albums' => $albums_data
            ]);
            
        } else {

            $formatted_results[] = array_merge($base_item, [
                'resultType' => 'annonce',
                'id' => $row['code'],
                'code' => $row['code'],
                'date' => $row['date'],
                'heure' => $row['heure'],
                'categorie' => $row['categorie'],
                'prix' => $row['prix'],
                'quantite' => $row['quantite'],
                'montant' => $row['montant'],
                'vues' => $row['vues'],
                'photo_principale' => $photo_principale,
                'type_photo' => $row['type_photo'],
                'user_photo' => $user_photo,
                'albums' => $albums_data
            ]);
        }
    }

    echo json_encode([
        'success' => true,
        'data' => $formatted_results,
        'count' => count($formatted_results),
        'search_term' => $search_term
    ]);

} catch (PDOException $e) {
    error_log("Erreur recherche: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur de requête: ' . $e->getMessage()]);
}
?>