<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
date_default_timezone_set('UTC');
require '../database/database.php';

try {

    // Récupérer utilisateur_id en GET
    $utilisateur_id = isset($_GET['utilisateur_id']) ? $_GET['utilisateur_id'] : null;

    if (!$utilisateur_id) {
        echo json_encode(["success" => false, "message" => "Utilisateur ID requis"]);
        exit;
    }

    // Récupérer les caisses (Achat & Vente)
    $sql = "SELECT numero_caisse, date_caisse, heure_caisse, 
                   montant_total, type_caisse, motif_caisse, mode_reglement 
            FROM caisses 
            WHERE utilisateur_id = :utilisateur_id 
              AND type_caisse IN ('Achat', 'Vente')
            ORDER BY date_caisse DESC, heure_caisse DESC";
    $stmt = $con->prepare($sql);
    $stmt->execute(['utilisateur_id' => $utilisateur_id]);
    $caisses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Totaux Achat et Vente
    $sqlTotal = "SELECT type_caisse, SUM(montant_total) as total 
                 FROM caisses 
                 WHERE utilisateur_id = :utilisateur_id 
                   AND type_caisse IN ('Achat','Vente') 
                 GROUP BY type_caisse";
    $stmtTotal = $con->prepare($sqlTotal);
    $stmtTotal->execute(['utilisateur_id' => $utilisateur_id]);
    $totaux = $stmtTotal->fetchAll(PDO::FETCH_ASSOC);

    $totalAchat = 0;
    $totalVente = 0;
    foreach ($totaux as $t) {
        if ($t['type_caisse'] === 'Achat') {
            $totalAchat = (float)$t['total'];
        } elseif ($t['type_caisse'] === 'Vente') {
            $totalVente = (float)$t['total'];
        }
    }

    // ✅ Calcul du solde
    $solde = $totalVente - $totalAchat;

    echo json_encode([
        "success" => true,
        "transactions" => $transactions,
        "totalAchat" => $totalAchat,
        "totalVente" => $totalVente,
        "solde" => $solde
    ]);

} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
