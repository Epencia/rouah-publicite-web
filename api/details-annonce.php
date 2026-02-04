<?php
date_default_timezone_set('UTC');
require '../database/database.php';

header('Content-Type: application/json');

if (isset($_GET['code'])) {

    $code = $_GET['code'];

    try {
        // Récupérer les informations de l'annonce et de l'utilisateur
        $req = $con->prepare('
            SELECT 
                u.utilisateur_id,
                u.email,
                u.telephone AS TelephoneUser,
                u.nom_prenom,
                u.matricule,
                u.solde,
                u.type AS type,
                TO_BASE64(u.photo) AS photo64,
                a.code,
                a.titre,
                a.description,
                a.date,
                a.heure,
                a.prix,
                a.quantite,
                a.telephone,
                a.montant,
                a.vues,
                a.categorie,
                a.type AS type_annonce,
                TO_BASE64(a.photo) AS photo64_annonce,
                a.etat
            FROM utilisateurs u
            JOIN annonces a ON u.matricule = a.utilisateur_id
            WHERE a.code = :code
        ');
        $req->bindParam(':code', $code);
        $req->execute();
        $annonce = $req->fetch(PDO::FETCH_ASSOC);

        if (!$annonce) {
            echo json_encode([]);
            exit;
        }

        // Récupérer les albums associés
        $reqAlbums = $con->prepare('
            SELECT 
                TO_BASE64(image) AS image64,
                type
            FROM albums
            WHERE code_annonce = :code
        ');
        $reqAlbums->bindParam(':code', $code);
        $reqAlbums->execute();
        $albums = $reqAlbums->fetchAll(PDO::FETCH_ASSOC);

        // Préparer le tableau JSON
        $annonce['albums'] = [];
        foreach ($albums as $album) {
            $annonce['albums'][] = [
                'uri' => 'data:' . $album['type'] . ';base64,' . $album['image64']
            ];
        }

        echo json_encode([$annonce]);

    } catch (PDOException $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }

} else {
    echo json_encode(['error' => 'Code de l\'annonce manquant']);
}
