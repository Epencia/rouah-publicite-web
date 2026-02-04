<?php
date_default_timezone_set('UTC');
require '../database/database.php';

// Vérification de la présence des données
$json = file_get_contents('php://input');
if (empty($json)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Aucune donnée reçue']);
    exit;
}

$obj = json_decode($json, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données JSON invalides']);
    exit;
}

// Validation des entrées
$telephone = filter_var($obj['telephone'] ?? null, FILTER_SANITIZE_STRING);
$login = filter_var($obj['login'] ?? null, FILTER_SANITIZE_STRING);
$nom_prenom = filter_var($obj['nom_prenom'] ?? null, FILTER_SANITIZE_STRING);
$mdp = filter_var($obj['mdp'] ?? null, FILTER_SANITIZE_STRING);
$push_token = filter_var($obj['push_token'] ?? null, FILTER_SANITIZE_STRING);

if (!$telephone || !$login || !$nom_prenom || !$mdp) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Tous les champs (telephone, login, nom_prenom, mdp) sont requis']);
    exit;
}

try {
    // Vérification si le téléphone existe déjà
    $req = $con->prepare('SELECT * FROM utilisateurs WHERE telephone = :telephone');
    $req->bindValue(':telephone', $telephone, PDO::PARAM_STR);
    $req->execute();
    $VerifBene = $req->fetchAll();
    if (!empty($VerifBene)) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Vous êtes déjà inscrit avec ce numéro de téléphone. En cas de difficulté, veuillez contacter par SMS ou WhatsApp le superviseur au +225 0709107849 ou par email à info@rouah.net']);
        exit;
    }

    // Génération du matricule
    $req = $con->prepare('SELECT MAX(utilisateur_id) AS nbre FROM utilisateurs WHERE utilisateur_id REGEXP "^[0-9]+$"');
    $req->execute();
    $nombre = $req->fetch(PDO::FETCH_ASSOC);
    $maxId = isset($nombre['nbre']) && is_numeric($nombre['nbre']) ? (int)$nombre['nbre'] : 0;
    $matricule = ($maxId >= 100000) ? $maxId + 1 : 100000 + $maxId + 1;

    // Préparation des données pour l'utilisateur
    $utilisateur_id = $matricule;
    $telephone = $telephone;
    $date_saisie = date('Y-m-d');
    $email = "";
    $solde = "0";
    $photo = "";
    $type = "";
    $etat = "Actif";
    $role = "Beneficiaire";

    // Insertion dans la table utilisateur
    $req = $con->prepare('INSERT INTO utilisateurs
                         (utilisateur_id, matricule, nom_prenom, login, mdp, telephone, email, solde, role, date_saisie, photo, type, etat)
                         VALUES
                         (:id, :matricule, :nom_prenom, :login, :mdp, :telephone, :email, :solde, :role, :date_saisie, :photo, :type, :etat)');
   
    $req->bindParam(':id', $utilisateur_id, PDO::PARAM_INT);
    $req->bindParam(':matricule', $matricule, PDO::PARAM_STR); // Traiter matricule comme une chaîne
    $req->bindParam(':nom_prenom', $nom_prenom, PDO::PARAM_STR);
    $req->bindParam(':login', $login, PDO::PARAM_STR);
    $req->bindParam(':mdp', $mdp, PDO::PARAM_STR);
    $req->bindParam(':telephone', $telephone, PDO::PARAM_STR);
    $req->bindParam(':email', $email, PDO::PARAM_STR);
    $req->bindParam(':solde', $solde, PDO::PARAM_STR);
    $req->bindParam(':role', $role, PDO::PARAM_STR);
    $req->bindParam(':date_saisie', $date_saisie, PDO::PARAM_STR);
    $req->bindParam(':photo', $photo, PDO::PARAM_STR);
    $req->bindParam(':type', $type, PDO::PARAM_STR);
    $req->bindParam(':etat', $etat, PDO::PARAM_STR);

    if ($req->execute()) {
        // Si un push_token est fourni, l'enregistrer dans user_tokens
        if ($push_token) {
            error_log("Tentative d'insertion du token : utilisateur_id=$matricule, push_token=$push_token");
            $req = $con->prepare('SELECT * FROM user_tokens WHERE utilisateur_id = :utilisateur_id AND push_token = :push_token');
            $req->bindParam(':utilisateur_id', $matricule, PDO::PARAM_STR);
            $req->bindParam(':push_token', $push_token, PDO::PARAM_STR);
            $req->execute();
            $existingToken = $req->fetchAll();

            if (empty($existingToken)) {
                $sql = "INSERT INTO user_tokens (utilisateur_id, push_token) VALUES (:utilisateur_id, :push_token)";
                $stmt = $con->prepare($sql);
                $stmt->bindParam(':utilisateur_id', $matricule, PDO::PARAM_STR);
                $stmt->bindParam(':push_token', $push_token, PDO::PARAM_STR);
                if ($stmt->execute()) {
                    error_log("Token inséré avec succès pour utilisateur_id=$matricule");
                } else {
                    error_log("Échec de l'insertion du token pour utilisateur_id=$matricule");
                }
            } else {
                error_log("Token déjà existant pour utilisateur_id=$matricule");
            }
        } else {
            error_log("Aucun push_token fourni pour utilisateur_id=$matricule");
        }

        // Réponse avec matricule
        echo json_encode([
            'success' => true,
            'message' => 'Félicitations ! Votre compte a été créé avec succès',
            'matricule' => (string)$matricule // Convertir en chaîne pour correspondre à VARCHAR
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Échec de la création de votre compte. Veuillez réessayer ou contacter notre équipe au +225 0709107849 ou info@adores.tech']);
    }
} catch (PDOException $e) {
    // Loguer l'erreur pour le débogage
    error_log("Erreur base de données: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Une erreur technique est survenue. Veuillez réessayer plus tard.']);

}
?>