<?php
header('Content-Type: application/json');
require '../database/database.php';

try {
    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data['titre']) || empty($data['utilisateur_id'])) {
        echo json_encode(['success' => false, 'message' => 'Titre et utilisateur requis']);
        exit;
    }

    // Vérifier si l'utilisateur a une licence et possède 4 produits
    $stmt = $con->prepare("SELECT 
        u.utilisateur_id,
        u.nom_prenom,
        u.matricule,
        COUNT(a.article_id) AS nombre_articles
    FROM utilisateurs u
    LEFT JOIN articles a 
        ON u.utilisateur_id = a.utilisateur_id
    LEFT JOIN licences l 
        ON u.utilisateur_id = l.utilisateur_id
        AND CURDATE() BETWEEN l.date_debut AND l.date_fin
    WHERE 
        u.utilisateur_id = :utilisateur_id
        AND (l.code_licence IS NULL)
    GROUP BY 
        u.utilisateur_id, u.nom_prenom, u.matricule
    HAVING 
        COUNT(a.article_id) >= 4");
    
    $stmt->bindParam(':utilisateur_id', $data['utilisateur_id']);
    $stmt->execute();
    $sol = $stmt->fetchAll();
    
    if (!empty($sol)) {
        echo json_encode(['success' => false, 'message' => 'Vous avez atteint la limite de 4 articles autorisés avec le forfait gratuit. Pour continuer à ajouter de nouveaux produits, veuillez passer au forfait premium à 2 000 FCFA par mois.']);
        exit;
    }

    // Si la vérification passe, continuer avec l'ajout de l'article

    $article_id = $data['article_id']; // Génération d'un ID unique pour l'article
    $titre = $data['titre'];
    $description = $data['description'] ?? null;
    $prix = isset($data['prix']) ? (float)$data['prix'] : null;
    $devise = $data['devise'] ?? null;
    $statut = isset($data['statut']) ? (int)$data['statut'] : null;
    $youtube_url = $data['youtube_url'] ?? null;
    $photo_base64 = $data['photo_base64'] ?? null;
    $type_photo = $data['type_photo'] ?? 'jpeg';
    $utilisateur_id = $data['utilisateur_id'];
    $etat = $data['etat'] ?? 'Actif';

    $photo = null;
    if ($photo_base64) {
        $photo = base64_decode($photo_base64);
    }

    $stmt = $con->prepare("INSERT INTO articles 
        (article_id, titre, description, prix, devise, statut, youtube_url, photo, type_photo, utilisateur_id, etat)
        VALUES (:article_id, :titre, :description, :prix, :devise, :statut, :youtube_url, :photo, :type_photo, :utilisateur_id, :etat)");
    $stmt->bindParam(':article_id', $article_id);
    $stmt->bindParam(':titre', $titre);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':prix', $prix);
    $stmt->bindParam(':devise', $devise);
    $stmt->bindParam(':statut', $statut, PDO::PARAM_INT);
    $stmt->bindParam(':youtube_url', $youtube_url);
    $stmt->bindParam(':photo', $photo, PDO::PARAM_LOB);
    $stmt->bindParam(':type_photo', $type_photo);
    $stmt->bindParam(':utilisateur_id', $utilisateur_id);
    $stmt->bindParam(':etat', $etat);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Article ajouté avec succès']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Impossible d\'ajouter l\'article']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
