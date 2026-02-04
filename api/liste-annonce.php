<?php
header('Content-Type: application/json');
require '../database/database.php';

// Vérifier si matricule est fourni
if (!isset($_GET['matricule'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Matricule requis.'
    ]);
    exit;
}

$matricule = $_GET['matricule'];
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 2;
$offset = ($page - 1) * $limit;

$query = $con->prepare("
    SELECT a.*, u.nom_prenom, u.telephone, u.email, u.solde, u.matricule, u.photo AS user_photo
    FROM annonces a
    LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id
    WHERE a.etat = 'Actif' AND u.matricule = :matricule
    ORDER BY a.date DESC, a.heure DESC
    LIMIT :limit OFFSET :offset
");
$query->bindValue(':limit', $limit, PDO::PARAM_INT);
$query->bindValue(':offset', $offset, PDO::PARAM_INT);
$query->bindParam(':matricule', $matricule, PDO::PARAM_STR);
$query->execute();
$annonces = $query->fetchAll(PDO::FETCH_ASSOC);

foreach ($annonces as &$a) {
    // Conversion image principale
    $a['photo'] = $a['photo'] ? 'data:' . $a['type'] . ';base64,' . base64_encode($a['photo']) : null;

    // Photo utilisateur
    $a['user_photo'] = $a['user_photo'] ? 'data:' . $a['type'] . ';base64,' . base64_encode($a['user_photo']) : null;

    // Récupération des autres images depuis albums
    $albumQuery = $con->prepare("SELECT image, type FROM albums WHERE code_annonce = :code");
    $albumQuery->bindValue(':code', $a['code'], PDO::PARAM_STR);
    $albumQuery->execute();
    $albums = $albumQuery->fetchAll(PDO::FETCH_ASSOC);

    $a['albums'] = array_map(function($img) {
        return 'data:' . $img['type'] . ';base64,' . base64_encode($img['image']);
    }, $albums);
}

echo json_encode([
    'success' => true,
    'data' => $annonces
]);
