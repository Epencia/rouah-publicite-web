<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');
date_default_timezone_set('UTC');

try {
    require '../database/database.php';
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur de connexion à la base de données : ' . $e->getMessage()]);
    exit;
}

try {
    $matricule = $_GET['matricule'] ?? '';
    if (empty($matricule)) {
        echo json_encode(['success' => false, 'message' => 'Matricule requis']);
        exit;
    }

    // Récupérer l'utilisateur
    $stmt = $con->prepare("SELECT * FROM utilisateurs WHERE matricule = ?");
    $stmt->execute([$matricule]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Utilisateur non trouvé']);
        exit;
    }

    // Gérer la photo de l'utilisateur
    if ($user['photo']) {
        $user['photo_base64'] = base64_encode($user['photo']);
        $user['photo_type'] = $user['photo_type'] ?? 'jpeg'; // Utiliser le champ photo_type s'il existe
    } else {
        $user['photo_base64'] = null;
        $user['photo_type'] = null;
    }
    unset($user['photo']);
    unset($user['mdp']); // Supprimer le mot de passe pour la sécurité
    
    $utilisateur_id = $user['utilisateur_id'];

    // Récupérer les annonces
    $stmt = $con->prepare("SELECT * FROM annonces WHERE utilisateur_id = ? AND etat = 'Actif'");
    $stmt->execute([$utilisateur_id]);
    $annonces = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($annonces as &$annonce) {
        if ($annonce['photo']) {
            $annonce['photo_base64'] = base64_encode($annonce['photo']);
            $annonce['photo_type'] = $annonce['photo_type'] ?? 'jpeg';
        } else {
            $annonce['photo_base64'] = null;
            $annonce['photo_type'] = null;
        }
        unset($annonce['photo']);
    }

    // Récupérer les articles au lieu des boutiques
    $stmt = $con->prepare("
        SELECT article_id, titre, description, prix, statut,devise, 
               youtube_url, photo, type_photo, etat
        FROM articles 
        WHERE utilisateur_id = ? AND etat = 'Actif'
        ORDER BY article_id DESC
    ");
    $stmt->execute([$utilisateur_id]);
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($articles as &$article) {
        if ($article['photo']) {
            $article['photo_base64'] = base64_encode($article['photo']);
        } else {
            $article['photo_base64'] = null;
        }
        // S'assurer que type_photo est toujours défini
        $article['type_photo'] = $article['type_photo'] ?? 'jpeg';
        unset($article['photo']);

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
        'data' => [
            'user' => $user,
            'annonces' => $annonces,
            'articles' => $articles
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur de requête : ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur inattendue : ' . $e->getMessage()]);
}
?>