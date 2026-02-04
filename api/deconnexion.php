<?php
// api/deconnexion.php
header("Content-Type: application/json; charset=UTF-8");
date_default_timezone_set('UTC');
require '../database/database.php';

$data = json_decode(file_get_contents("php://input"), true);
$reference = $data['utilisateur_id'] ?? null;

if (!$reference) {
    echo json_encode(["success" => false, "message" => "Utilisateur non identifié"]);
    exit;
}

try {
    // Trouver la session "En ligne"
    $stmt = $con->prepare("
        SELECT date_connexion, heure_connexion 
        FROM visiteurs 
        WHERE reference = ? AND etat_connexion = 'En ligne'
        ORDER BY id DESC LIMIT 1
    ");
    $stmt->execute([$reference]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($session) {
        $date_connexion = $session['date_connexion'];
        $heure_connexion = $session['heure_connexion'];

        $date_deconnexion = date('Y-m-d');
        $heure_deconnexion = date('H:i:s');

        // Calcul durée
        $start = new DateTime("$date_connexion $heure_connexion");
        $end = new DateTime("$date_deconnexion $heure_deconnexion");
        $interval = $start->diff($end);

        $duree_date = (new DateTime($date_deconnexion))->diff(new DateTime($date_connexion))->days;
        $duree_heure = $duree_date > 0 
            ? "$duree_date jour" . ($duree_date > 1 ? 's' : '')
            : ($interval->h > 0 ? $interval->h . 'h ' : '') . $interval->i . 'm';

        // Mise à jour
        $stmt = $con->prepare("
            UPDATE visiteurs 
            SET 
                etat_connexion = 'Hors ligne',
                date_deconnexion = ?, 
                heure_deconnexion = ?, 
                duree_date = ?, 
                duree_heure = ?
            WHERE reference = ? AND etat_connexion = 'En ligne'
            ORDER BY id DESC LIMIT 1
        ");
        $stmt->execute([
            $date_deconnexion,
            $heure_deconnexion,
            $duree_date,
            $duree_heure,
            $reference
        ]);
    }

    echo json_encode(["success" => true, "message" => "Déconnexion enregistrée"]);

} catch (Exception $e) {
    error_log("Erreur déconnexion API: " . $e->getMessage());
    echo json_encode(["success" => false, "message" => "Erreur serveur"]);
}
?>