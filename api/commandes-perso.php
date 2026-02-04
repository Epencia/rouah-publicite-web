<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

require '../database/database.php';

$etat = isset($_GET['etat']) ? trim($_GET['etat']) : null;
$boutique = isset($_GET['boutique']) ? trim($_GET['boutique']) : null;

try {
    // Requête de base
    $sql = "SELECT c.*, a.titre, a.prix AS prix_vente, a.devise, a.photo, a.type_photo, u.nom_prenom
            FROM commandes c
            LEFT JOIN articles a ON a.article_id = c.article_id
            LEFT JOIN utilisateurs u ON u.utilisateur_id = c.boutique_id";

    $params = [];
    $conditions = [];

    // Filtrer par boutique si précisé
    if (!empty($boutique)) {
        $conditions[] = "c.utilisateur_id = :boutique";
        $params[':boutique'] = $boutique;
    }

    // Filtrer par état si précisé
    if (!empty($etat)) {
        $conditions[] = "c.etat_commande = :etat";
        $params[':etat'] = $etat;
    }

    // Ajouter les conditions à la requête
    if (!empty($conditions)) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $sql .= ' ORDER BY c.date_commande DESC, c.heure_commande DESC LIMIT 200';

    $stmt = $con->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Conversion de la photo en base64
    $data = array_map(function($r) {
        $r['photo_base64'] = !empty($r['photo']) ? base64_encode($r['photo']) : null;
        unset($r['photo']); // pour alléger la réponse
        return $r;
    }, $rows);

    echo json_encode(['success' => true, 'data' => $data]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>
