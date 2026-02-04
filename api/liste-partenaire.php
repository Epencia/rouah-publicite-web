<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
require '../database/database.php';

$sql = "
SELECT 
    s.code_societe,
    s.nom_societe,
    s.sigle_societe,
    s.type_societe,
    s.telephone_societe,
    s.email_societe,
    s.pays_societe,
    s.ville_societe,
    s.adresse_societe,
    s.coordonnee_gps,
    s.type_logo,
    s.logo_societe,
    s.utilisateur_id
FROM societes s
WHERE s.etat_societe = 'Actif'
ORDER BY s.nom_societe ASC
";

$stmt = $con->query($sql);
$societes = [];

while ($s = $stmt->fetch(PDO::FETCH_ASSOC)) {

    // Convertir logo → Base64
    if (!empty($s["logo_societe"])) {
        $s["logo_societe"] = "data:" . $s["type_logo"] . ";base64," . base64_encode($s["logo_societe"]);
    } else {
        $s["logo_societe"] = null;
    }

    // Charger les articles du propriétaire de la société
    $articleSQL = "
        SELECT 
            article_id, titre, description, prix, devise, statut,
            youtube_url, type_photo,
            CASE WHEN photo IS NOT NULL 
              THEN CONCAT('data:', type_photo, ';base64,', TO_BASE64(photo))
              ELSE NULL
            END AS photo
        FROM articles
        WHERE utilisateur_id = :uid
        AND etat = 'Actif' AND statut='Privé'
    ";

    $st2 = $con->prepare($articleSQL);
    $st2->execute(["uid" => $s["utilisateur_id"]]);
    $articles = $st2->fetchAll(PDO::FETCH_ASSOC);

    $s["articles"] = $articles;

    $societes[] = $s;
}

echo json_encode([
    "status" => "success",
    "count" => count($societes),
    "data" => $societes
], JSON_UNESCAPED_UNICODE);
