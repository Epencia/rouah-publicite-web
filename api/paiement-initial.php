<?php
date_default_timezone_set('UTC');
require '../database/database.php';

// Vérification du contenu JSON
$json = file_get_contents('php://input');
if (empty($json)) {
    die(json_encode("Aucune donnée reçue"));
}

$obj = json_decode($json, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    die(json_encode("Données JSON invalides"));
}

// Validation des entrées
$matricule = filter_var($obj['utilisateur_id'] ?? null, FILTER_SANITIZE_STRING);
$MontantEnvoye = filter_var($obj['MontantEnvoye'] ?? null, FILTER_VALIDATE_FLOAT);
$MontantRecu = filter_var($obj['MontantRecu'] ?? null, FILTER_VALIDATE_FLOAT);

if (!$matricule || !$MontantEnvoye || !$MontantRecu) {
    die(json_encode("Données invalides"));
}

try {
    // Recherche de l'utilisateur
    $req = $con->prepare('SELECT * FROM utilisateurs WHERE matricule = :matricule');
    $req->bindParam(':matricule', $matricule);
    $req->execute();
    $sol = $req->fetchAll();
            
    if (empty($sol)) {
        die(json_encode("Ce compte n'existe pas"));
    }

    if ($sol[0]['etat'] !== "Actif") {
        die(json_encode("Ce compte a été désactivé. Veuillez contacter le superviseur au +225 0709107849"));
    }

    // Préparation de la transaction
    $numero = "RECHARGEMENT".date("dmYHis");
    $date = date('Y-m-d');
    $heure = date('H:i:s');
    $frais = 2;
    $type = "Rechargement"; 
    $motif="";
    $mode_reglement = "Wave";
    $commande_id = "";
    $etat = "En cours";

    // Insertion de la transaction
    $req = $con->prepare('INSERT INTO transactions VALUES(:numero,:date,:heure,:montant,:frais,:montant_total,:type,:motif,:mode_reglement,:numero_reglement,:reference_reglement,:utilisateur_id,:commande_id,:etat)');
    $req->bindParam(':numero', $numero);
    $req->bindParam(':date', $date);
    $req->bindParam(':heure', $heure);
    $req->bindParam(':montant', $MontantEnvoye);
    $req->bindParam(':frais', $frais);
    $req->bindParam(':montant_total', $MontantRecu);
    $req->bindParam(':type', $type);
    $req->bindParam(':motif', $motif);
    $req->bindParam(':mode_reglement', $mode_reglement);
    $req->bindValue(':numero_reglement', ''); 
    $req->bindValue(':reference_reglement', '');
    $req->bindParam(':utilisateur_id', $matricule);
    $req->bindParam(':commande_id', $commande_id);
    $req->bindParam(':etat', $etat);
    
    if (!$req->execute()) {
        die(json_encode("Échec de l'enregistrement de la transaction"));
    }

    // Appel API Wave
    $waveApiKey = "wave_ci_prod_KeFGhwmG2xBwU0lKNvmfsaf24tJ8vuqn2GNFhwQv-zPMSW8N76v8aKxrWi7ccwpvWg6bzwNzekhwC0e-6qDY6jVW20w1RgVojg";
    
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => "https://api.wave.com/v1/checkout/sessions",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => "",
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => "POST",
        CURLOPT_POSTFIELDS => json_encode([
            "amount" => $MontantEnvoye,
            "currency" => "XOF",
            "error_url" => "https://rouah.net/paiement/echec/$numero",
            "success_url" => "https://rouah.net/paiement/succes/$numero"
        ]),
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer $waveApiKey",
            "Content-Type: application/json"
        ],
    ]);
    
    $response = curl_exec($curl);
    $error = curl_error($curl);
    curl_close($curl);
    
    if ($error) {
        die(json_encode("Erreur de connexion à Wave: $error"));
    }
    
    $responseData = json_decode($response, true);
    
    if (!empty($responseData['wave_launch_url'])) {
        // Retourne l'URL pour que le frontend gère la redirection
        echo json_encode($responseData['wave_launch_url']);
        exit();
    }
    
    die(json_encode("Échec de la création de la session Wave"));
    
} catch (PDOException $e) {
    die(json_encode("Erreur de base de données: " . $e->getMessage()));
}
?>