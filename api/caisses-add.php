<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

date_default_timezone_set('UTC');
require '../database/database.php';


$data = json_decode(file_get_contents("php://input"), true);

if (
    !isset($data['utilisateur_id']) ||
    !isset($data['motif_caisse']) ||
    !isset($data['montant_caisse']) ||
    !isset($data['type_caisse']) ||
    !isset($data['date_caisse']) ||
    !isset($data['heure_caisse'])
) {
    echo json_encode(["success" => false, "message" => "Champs manquants"]);
    exit;
}

$numero_caisse = uniqid("TRX");
$montant = $data['montant_caisse'];
$frais = 0;
$total = $montant + $frais;

$stmt = $con->prepare("INSERT INTO caisses 
    (numero_caisse, date_caisse, heure_caisse, montant_caisse, frais_caisse, montant_total, type_caisse, motif_caisse, mode_reglement, utilisateur_id, etat_caisse) 
    VALUES (?,?,?,?,?,?,?,?,?,?,?)");

$success = $stmt->execute([
    $numero_caisse,
    $data['date_caisse'],
    $data['heure_caisse'],
    $montant,
    $frais,
    $total,
    $data['type_caisse'],
    $data['motif_caisse'],
    "Espèce", // Par défaut
    $data['utilisateur_id'],
    "Succes"
]);

if ($success) {
    echo json_encode(["success" => true, "message" => "caisse ajoutée"]);
} else {
    echo json_encode(["success" => false, "message" => "Erreur lors de l'ajout"]);
}
