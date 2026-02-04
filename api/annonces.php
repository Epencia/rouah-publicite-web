<?php
header('Content-Type: application/json');
require '../database/database.php';

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 2;
$offset = ($page - 1) * $limit;

// Récupération des annonces avec info utilisateur
$query = $con->prepare("
    SELECT a.*, u.nom_prenom,u.telephone,u.email,u.solde,u.matricule, u.photo AS user_photo
    FROM annonces a
    LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id
    WHERE a.etat = 'Actif'
    ORDER BY a.date DESC, a.heure DESC
    LIMIT :limit OFFSET :offset
");
$query->bindValue(':limit', $limit, PDO::PARAM_INT);
$query->bindValue(':offset', $offset, PDO::PARAM_INT);
$query->execute();
$annonces = $query->fetchAll(PDO::FETCH_ASSOC);

foreach ($annonces as &$a) {
    // Photo principale de l'annonce
    $a['photo'] = $a['photo'] ? 'data:' . $a['type'] . ';base64,' . base64_encode($a['photo']) : null;
    $a['type_annonce'] = $a['type'];

    // Photo utilisateur
    $a['user_photo'] = $a['user_photo'] ? 'data:' . $a['type'] . ';base64,' . base64_encode($a['user_photo']) : null;

    // Récupération des médias depuis albums
    $albumQuery = $con->prepare("SELECT image, type FROM albums WHERE code_annonce = :code AND statut='Actif'");
    $albumQuery->bindValue(':code', $a['code'], PDO::PARAM_STR);
    $albumQuery->execute();
    $albums = $albumQuery->fetchAll(PDO::FETCH_ASSOC);

    $a['albums'] = array_map(function($m) {
        return [
            'uri' => 'data:' . $m['type'] . ';base64,' . base64_encode($m['image']),
            'type' => $m['type']  // type peut être 'image/png' ou 'video/mp4'
        ];
    }, $albums);
}

echo json_encode([
    'success' => true,
    'data' => $annonces
]);
