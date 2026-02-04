<?php
ob_start();
header('Content-Type: application/json');
date_default_timezone_set('UTC');

require '../database/database.php';

$response = ['success' => false, 'message' => 'Erreur inconnue'];

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $code = $input['code'] ?? null;
    $matricule = $input['matricule'] ?? null;

    if (!$code || !$matricule) {
        $response['message'] = 'Paramètres manquants';
        echo json_encode($response);
        ob_end_flush();
        exit;
    }

    // Récupérer l'annonce
    $stmt = $con->prepare("SELECT vues, quantite, reception_json, etat FROM annonces WHERE code = :code");
    $stmt->bindValue(':code', $code);
    $stmt->execute();
    $annonce = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$annonce) {
        $response['message'] = "Annonce introuvable";
        echo json_encode($response);
        ob_end_flush();
        exit;
    }

    $vues = intval($annonce['vues']);
    $quantite = intval($annonce['quantite']);
    $reception_json = $annonce['reception_json'] ?? '';
    $etat = $annonce['etat'];

    // Ajouter matricule si non présent
    $mat_array = array_filter(explode(';', $reception_json));

    // debut

    if (!in_array($matricule, $mat_array)) {
        $mat_array[] = $matricule;
        $reception_json = implode(';', $mat_array);
   
    // Incrémenter vues si < quantite
    if ($vues < $quantite) {
        $vues++;
        if ($vues >= $quantite) {
            $etat = 'Inactif';
        }
    }

    // Mettre à jour l'annonce
    $updateStmt = $con->prepare("UPDATE annonces SET vues = :vues, etat = :etat, reception_json = :prop WHERE code = :code");
    $updateStmt->bindValue(':vues', $vues, PDO::PARAM_INT);
    $updateStmt->bindValue(':etat', $etat);
    $updateStmt->bindValue(':prop', $reception_json);
    $updateStmt->bindValue(':code', $code);
    $success = $updateStmt->execute();

    if ($success) {
        $response = [
            'success' => true,
            'vues' => $vues,
            'etat' => $etat,
            'reception_json' => $reception_json
        ];
    } else {
        $response['message'] = "Erreur lors de la mise à jour";
    }

    } else {
        // Matricule déjà présent, ne rien faire
        $response = [
            'success' => true,
            'vues' => $vues,
            'etat' => $etat,
            'reception_json' => $reception_json,
            'message' => 'Matricule déjà enregistré, vues non incrémentées'
        ];
    }
    // fin


} catch (Exception $e) {
    $response['message'] = "Erreur serveur: " . $e->getMessage();
}

echo json_encode($response);
ob_end_flush();
?>