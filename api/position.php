<?php
date_default_timezone_set('UTC');
require '../database/database.php';


if (isset($_GET['matricule']) || isset($_GET['latitude']) || isset($_GET['longitude'])) {

    $id_geoip = $_GET['matricule'];
    $utilisateur_id = $_GET['matricule'];
    $date = date('Y-m-d');
    $heure = date('H:i:s');
    $latitude = $_GET['latitude'];
    $longitude = $_GET['longitude'];
    $ip = "";
    $ville = "";
    $pays = "";
    $adresse = "";
    $couleur = "blue";
    $observation = "Position habituelle";
    $etat_geoip = "Actif";

    // Géocodage inversé avec Nominatim
    try {
        $url = "https://nominatim.openstreetmap.org/reverse?format=json&lat={$latitude}&lon={$longitude}&addressdetails=1";
        $response = file_get_contents($url, false, stream_context_create([
            'http' => [
                'header' => "User-Agent: Rouah/1.0 (infoseric35@gmail.com)\r\n",
                'timeout' => 5,
            ]
        ]));

        if ($response !== false) {
            $data = json_decode($response, true);
            if (isset($data['address'])) {
                $pays = $data['address']['country'] ?? "Inconnu";
                $ville = $data['address']['city'] ?? $data['address']['town'] ?? $data['address']['village'] ?? "Inconnu";
                $adresse = $data['display_name'] ?? ($data['address']['road'] ?? "Inconnue");
            } else {
                error_log("Erreur Nominatim: Réponse invalide pour lat={$latitude}, lon={$longitude}");
            }
        } else {
            error_log("Erreur Nominatim: Impossible de se connecter à l'API");
        }
    } catch (Exception $e) {
        error_log("Erreur Nominatim: " . $e->getMessage());
        $pays = "Inconnu";
        $ville = "Inconnu";
        $adresse = "Inconnue";
    }

    try {
        // Verification de la localisation
        $req = $con->prepare('SELECT * FROM geolocalisation WHERE id_geoip=:id_geoip');
        $req->bindParam(':id_geoip', $utilisateur_id);
        $req->execute();
        $solLocation = $req->fetchAll();

         if (empty($solLocation)) {

        // Insertion dans la base de données
        $req = $con->prepare(
            'INSERT INTO geolocalisation (id_geoip, utilisateur_id, longitude, latitude, ip, pays, ville, adresse, couleur, date, heure, observation, etat_geoip) 
             VALUES (:id_geoip, :utilisateur_id,:longitude, :latitude, :ip, :pays, :ville, :adresse, :couleur, :date, :heure, :observation, :etat_geoip)'
        );
        $req->bindParam(':id_geoip', $id_geoip);
        $req->bindParam(':utilisateur_id', $utilisateur_id);
        $req->bindParam(':longitude', $longitude);
        $req->bindParam(':latitude', $latitude);
        $req->bindParam(':ip', $ip);
        $req->bindParam(':pays', $pays);
        $req->bindParam(':ville', $ville);
        $req->bindParam(':adresse', $adresse);
        $req->bindParam(':couleur', $couleur);
        $req->bindParam(':date', $date);
        $req->bindParam(':heure', $heure);
        $req->bindParam(':observation', $observation);
        $req->bindParam(':etat_geoip', $etat_geoip);
        $sol = $req->execute();

        if ($sol==true) {
            $message = "Félicitation, votre position GPS a été envoyé avec succès.";

            echo json_encode([
                'status' => 'ok',
                'message' => $message
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Erreur lors de l\'insertion de la position GPS']);
        }
        } else {
            // Update des données
            $req = $con->prepare(
            'UPDATE geolocalisation SET utilisateur_id=:utilisateur_id,longitude=:longitude, latitude=:latitude, ip=:ip, pays=:pays, ville=:ville, adresse=:adresse, couleur=:couleur, date=:date, heure=:heure, observation=:observation, etat_geoip=:etat_geoip WHERE id_geoip=:id_geoip');
        $req->bindParam(':id_geoip', $id_geoip);
        $req->bindParam(':utilisateur_id', $utilisateur_id);
        $req->bindParam(':longitude', $longitude);
        $req->bindParam(':latitude', $latitude);
        $req->bindParam(':ip', $ip);
        $req->bindParam(':pays', $pays);
        $req->bindParam(':ville', $ville);
        $req->bindParam(':adresse', $adresse);
        $req->bindParam(':couleur', $couleur);
        $req->bindParam(':date', $date);
        $req->bindParam(':heure', $heure);
        $req->bindParam(':observation', $observation);
        $req->bindParam(':etat_geoip', $etat_geoip);
        $sol = $req->execute();
        
        if ($sol==true) {
            $message = "Félicitation, votre position GPS a été envoyé avec succès.";

            echo json_encode([
                'status' => 'ok',
                'message' => $message
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Erreur lors de l\'insertion de la position GPS']);
        }

        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Erreur lors de l\'insertion de la position GPS : ' . $e->getMessage()]);
    }
} else {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Paramètres matricule, latitude et longitude requis']);
}
?>