<?php
header('Content-Type: application/json');
date_default_timezone_set('UTC');
require '../database/database.php';

// Vérifier que les paramètres nécessaires sont présents
if (!isset($_GET['code']) || !isset($_GET['matricule'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Paramètres code et matricule requis'
    ]);
    exit;
}

$code = $_GET['code'];
$matricule = $_GET['matricule'];

try {
    // Vérifier d'abord si l'annonce existe et répond aux critères
    $checkReq = $con->prepare("
        SELECT code, utilisateur_id, reception_json 
        FROM annonces 
        WHERE code = :code 
        AND utilisateur_id != :matricule
        AND etat = 'Actif'
    ");
    $checkReq->bindParam(':code', $code);
    $checkReq->bindParam(':matricule', $matricule);
    $checkReq->execute();
    
    $annonce = $checkReq->fetch(PDO::FETCH_ASSOC);

    if (!$annonce) {
        echo json_encode([
            'success' => false,
            'message' => 'Annonce non trouvée ou non éligible'
        ]);
        exit;
    }

    // Vérifier si le matricule est déjà présent
    $dejaPresent = false;
    if ($annonce['reception_json']) {
        $matricules = explode(';', $annonce['reception_json']);
        $dejaPresent = in_array($matricule, $matricules);
    }

    if ($dejaPresent) {
        echo json_encode([
            'success' => true,
            'message' => 'Matricule déjà présent',
            'updated' => false
        ]);
        exit;
    }

    // Mise à jour de reception_json
    $newValue = $annonce['reception_json'] 
        ? $annonce['reception_json'] . ';' . $matricule 
        : $matricule;

    $updateReq = $con->prepare("
        UPDATE annonces 
        SET reception_json = :new_value
        WHERE code = :code
    ");
    $updateReq->bindParam(':new_value', $newValue);
    $updateReq->bindParam(':code', $code);
    $updateSuccess = $updateReq->execute();

    if ($updateSuccess) {
        echo json_encode([
            'success' => true,
            'message' => 'Mise à jour réussie',
            'updated' => true,
            'new_value' => $newValue
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Échec de la mise à jour'
        ]);
    }

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données: ' . $e->getMessage()
    ]);
}
?>