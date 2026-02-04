<?php
date_default_timezone_set('UTC');
require '../database/database.php';

header('Content-Type: application/json');

// Fonction pour envoyer une notification push via l'API d'Expo
function sendPushNotification($con, $expo_push_token, $title, $body, $data = []) {
    $url = 'https://exp.host/--/api/v2/push/send';
    $payload = [
        'to' => $expo_push_token,
        'sound' => 'default',
        'title' => $title,
        'body' => $body,
        'data' => $data,
        'priority' => 'high'
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: application/json',
        'Accept-encoding: gzip, deflate',
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200) {
        error_log("Erreur lors de l'envoi de la notification à $expo_push_token: HTTP $http_code - $response");
        return ['status' => 'error', 'error' => "Erreur HTTP $http_code: $response"];
    }

    $result = json_decode($response, true);
    if (isset($result['errors'])) {
        error_log("Erreur API Expo pour $expo_push_token: " . json_encode($result['errors']));
        return ['status' => 'error', 'errors' => $result['errors']];
    }

    return ['status' => 'ok', 'receiptId' => $result['data']['id'] ?? null];
}

try {
    // Vérification des champs obligatoires
    if (empty($_POST['code']) || empty($_POST['titre']) || empty($_POST['description']) || empty($_POST['quantite']) || empty($_POST['utilisateur_id']) || empty($_POST['type']) || empty($_POST['categorie']) || empty($_POST['telephone'])) {
        throw new Exception("Tous les champs obligatoires doivent être remplis");
    }

    // Gestion du fichier envoyé
    $photo = null;
    if (!empty($_FILES['photo']['tmp_name'])) {
        $photo = file_get_contents($_FILES['photo']['tmp_name']);
        error_log("Taille du fichier reçu : " . strlen($photo));
        // Vérification de la taille (15 Mo max)
        if (strlen($photo) > 15 * 1024 * 1024) {
            throw new Exception("La taille du fichier ne doit pas dépasser 15 Mo.");
        }
    }
    $type = $_POST['type'];

    // Validation du type MIME
    $allowedTypes = [
        'image/jpeg', 'image/png',
        'image/jpg', 'image/bmp'
    ];
    if (!in_array($type, $allowedTypes)) {
        throw new Exception("Type de média non supporté : " . $type);
    }

    // Vérification de l'utilisateur
    $req = $con->prepare('SELECT * FROM utilisateurs WHERE matricule = :matricule');
    $req->bindParam(':matricule', $_POST['utilisateur_id']);
    $req->execute();
    $User = $req->fetchAll();

    if (!empty($User)) {
        // Admin
        if ($User[0]['role'] == "Superviseur" || $User[0]['role'] == "Administrateur") {
            // Insertion dans la base de données
            $code = $_POST['code'];
            $titre = $_POST['titre'];
            $description = $_POST['description'];
            $date = date("Y-m-d");
            $heure = date("H:i:s");
            $categorie = "Publicité";
            $prix = 0;
            $quantite = $_POST['quantite'];
            $montant = 0;
            $vues = 0;
            $telephone = $_POST['telephone'];
            $utilisateur_id = $_POST['utilisateur_id'];
            $etat = "Actif";

            $req = $con->prepare('INSERT INTO annonces (code, titre, description, date, heure, categorie, prix, quantite, montant, vues, telephone, utilisateur_id, photo, type, etat) VALUES (:code, :titre, :description, :date, :heure, :categorie, :prix, :quantite, :montant, :vues, :telephone, :utilisateur_id, :photo, :type, :etat)');
            $req->bindParam(':code', $code);
            $req->bindParam(':titre', $titre);
            $req->bindParam(':description', $description);
            $req->bindParam(':date', $date);
            $req->bindParam(':heure', $heure);
            $req->bindParam(':categorie', $categorie);
            $req->bindParam(':prix', $prix);
            $req->bindParam(':quantite', $quantite);
            $req->bindParam(':montant', $montant);
            $req->bindParam(':vues', $vues);
            $req->bindParam(':telephone', $telephone);
            $req->bindParam(':utilisateur_id', $utilisateur_id);
            $req->bindParam(':photo', $photo, $photo ? PDO::PARAM_LOB : PDO::PARAM_NULL);
            $req->bindParam(':type', $type);
            $req->bindParam(':etat', $etat);

            $sol = $req->execute();

            if ($sol) {
                $message = "Félicitation ! Votre annonce a été publiée avec succès.";

                // Récupérer tous les tokens push
                $stmt = $con->query('SELECT push_token FROM user_tokens');
                $tokens = $stmt->fetchAll(PDO::FETCH_COLUMN);

                // Envoyer une notification à chaque token
                $notification_results = [];
                foreach ($tokens as $token) {
                    $result = sendPushNotification(
                        $con,
                        $token,
                        $titre,
                        $description,
                        [
                            'screen' => "Details d'annonce",
                            'params' => [
                                'code' => $code,
                                'utilisateur_id' => $utilisateur_id,
                                'titre' => $titre,
                                'description' => $description,
                                'vues' => $vues,
                                'quantite' => $quantite,
                                'date' => $date,
                                'heure' => $heure,
                                'click_action' => 'OPEN_ALERT_SCREEN'
                            ],
                            'url' => "rouah://annonce/$code?" . http_build_query([
                                'utilisateur_id' => $utilisateur_id,
                                'titre' => rawurlencode($titre),
                                'description' => rawurlencode($description),
                                'vues' => $vues,
                                'quantite' => $quantite,
                                'date' => $date,
                                'heure' => $heure
                            ])
                        ]
                    );
                    $notification_results[] = $result;
                }

                // ✅ Met à jour la colonne envoi_json dans la table annonces
$envoi_json = implode(';', $tokens);
$update = $con->prepare('UPDATE annonces SET envoi_json = :envoi_json WHERE code = :code');
$update->bindParam(':envoi_json', $envoi_json);
$update->bindParam(':code', $code);
$update->execute();

                echo json_encode([
                    'status' => 'success',
                    'message' => $message,
                    'code' => $code,
                    'notifications' => $notification_results
                ]);
            } else {
                throw new Exception("Erreur lors de l'insertion dans la base de données");
            }
        } else {
            // Non Admin
            if ($User[0]['solde'] != "0" && $User[0]['solde'] != "") {
                $code = $_POST['code'];
                $titre = $_POST['titre'];
                $description = $_POST['description'];
                $date = date("Y-m-d");
                $heure = date("H:i:s");
                $categorie = "Publicité";
                $prix = 20;
                $quantite = $_POST['quantite'];
                $montant = $prix * $quantite;
                $vues = 0;
                $telephone = $_POST['telephone'];
                $utilisateur_id = $_POST['utilisateur_id'];
                $etat = "Actif";

                if ($User[0]['solde'] >= $montant) {
                    $stmt = $con->prepare('SELECT COUNT(DISTINCT push_token) AS nombre FROM user_tokens');
                    $stmt->execute();
                    $RowCount = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!empty($RowCount)) {
                        if ($quantite <= $RowCount['nombre']) {
                            $req = $con->prepare('INSERT INTO annonces (code, titre, description, date, heure, categorie, prix, quantite, montant, vues, telephone, utilisateur_id, photo, type, etat) VALUES (:code, :titre, :description, :date, :heure, :categorie, :prix, :quantite, :montant, :vues,:telephone, :utilisateur_id, :photo, :type, :etat)');
                            $req->bindParam(':code', $code);
                            $req->bindParam(':titre', $titre);
                            $req->bindParam(':description', $description);
                            $req->bindParam(':date', $date);
                            $req->bindParam(':heure', $heure);
                            $req->bindParam(':categorie', $categorie);
                            $req->bindParam(':prix', $prix);
                            $req->bindParam(':quantite', $quantite);
                            $req->bindParam(':montant', $montant);
                            $req->bindParam(':vues', $vues);
                            $req->bindParam(':telephone', $telephone);
                            $req->bindParam(':utilisateur_id', $utilisateur_id);
                            $req->bindParam(':photo', $photo, $photo ? PDO::PARAM_LOB : PDO::PARAM_NULL);
                            $req->bindParam(':type', $type);
                            $req->bindParam(':etat', $etat);

                            $sol = $req->execute();

                            if ($sol) {
                                $message = "Félicitation ! Votre annonce a été publiée avec succès.";

                                $stmt = $con->prepare('SELECT DISTINCT push_token FROM user_tokens ORDER BY RAND() LIMIT :quantite');
                                $stmt->bindParam(':quantite', $quantite, PDO::PARAM_INT);
                                $stmt->execute();
                                $tokens = $stmt->fetchAll(PDO::FETCH_COLUMN);

                                $notification_results = [];
                                foreach ($tokens as $token) {
                                    $result = sendPushNotification(
                                        $con,
                                        $token,
                                        $titre,
                                        $description,
                                        [
                                            'screen' => "Details d'annonce",
                                            'params' => [
                                                'code' => $code,
                                                'utilisateur_id' => $utilisateur_id,
                                                'titre' => $titre,
                                                'description' => $description,
                                                'vues' => $vues,
                                                'quantite' => $quantite,
                                                'date' => $date,
                                                'heure' => $heure,
                                                'click_action' => 'OPEN_ALERT_SCREEN'
                                            ],
                                            'url' => "rouah://annonce/$code?" . http_build_query([
                                                'utilisateur_id' => $utilisateur_id,
                                                'titre' => rawurlencode($titre),
                                                'description' => rawurlencode($description),
                                                'vues' => $vues,
                                                'quantite' => $quantite,
                                                'date' => $date,
                                                'heure' => $heure
                                            ])
                                        ]
                                    );
                                    $notification_results[] = $result;
                                }

                                // ✅ Met à jour la colonne envoi_json dans la table annonces
$envoi_json = implode(';', $tokens);
$update = $con->prepare('UPDATE annonces SET envoi_json = :envoi_json WHERE code = :code');
$update->bindParam(':envoi_json', $envoi_json);
$update->bindParam(':code', $code);
$update->execute();

                                echo json_encode([
                                    'status' => 'success',
                                    'message' => $message,
                                    'code' => $code,
                                    'notifications' => $notification_results
                                ]);

                                // Ajout de transaction et débit du compte
                                $numero = time();
                                $date = date('Y-m-d');
                                $heure = date('H:i:s');
                                $montant = $prix * $quantite;
                                $type = "Paiement";
                                $motif="Publication d'annonce";
                                $frais = 0;
                                $montant_total = $prix * $quantite;
                                $mode_reglement = "";
                                $numero_reglement = "";
                                $reference_reglement = '';
                                $utilisateur_id = $_POST['utilisateur_id'];
                                $commande_id = "";
                                $etat = "Succes";

                                $req = $con->prepare('INSERT INTO transactions VALUES (:numero, :date, :heure, :montant, :frais, :montant_total, :type,:motif, :mode_reglement, :numero_reglement, :reference_reglement, :utilisateur_id, :commande_id, :etat)');
                                $req->bindParam(':numero', $numero);
                                $req->bindParam(':date', $date);
                                $req->bindParam(':heure', $heure);
                                $req->bindParam(':montant', $montant);
                                $req->bindParam(':frais', $frais);
                                $req->bindParam(':montant_total', $montant_total);
                                $req->bindParam(':type', $type);
                                $req->bindParam(':motif', $motif);
                                $req->bindParam(':mode_reglement', $mode_reglement);
                                $req->bindParam(':numero_reglement', $numero_reglement);
                                $req->bindParam(':reference_reglement', $reference_reglement);
                                $req->bindParam(':utilisateur_id', $utilisateur_id);
                                $req->bindParam(':commande_id', $commande_id);
                                $req->bindParam(':etat', $etat);
                                $exec = $req->execute();

                                if ($exec) {
                                    $req = $con->prepare('UPDATE utilisateurs SET solde = solde - :montant WHERE matricule = :matricule');
                                    $req->bindParam(':matricule', $utilisateur_id);
                                    $req->bindParam(':montant', $montant_total);
                                    $RetraitSoldeCarte = $req->execute();

                                    if (!$RetraitSoldeCarte) {
                                        echo json_encode([
                                            'status' => 'error',
                                            'message' => "Échec du débit du solde de votre compte."
                                        ]);
                                    }
                                } else {
                                    echo json_encode([
                                        'status' => 'error',
                                        'message' => "Échec de la transaction. Veuillez réessayer. Nous vous remercions."
                                    ]);
                                }
                            } else {
                                throw new Exception("Erreur lors de l'insertion dans la base de données");
                            }
                        } else {
                            echo json_encode([
                                'status' => 'error',
                                'message' => "L'audience que vous voulez atteindre est supérieure à l'audience maximum ! Veuillez réduire votre audience !"
                            ]);
                        }
                    } else {
                        echo json_encode([
                            'status' => 'error',
                            'message' => "Impossible de déterminer l'audience maximum ! Veuillez réessayer !"
                        ]);
                    }
                } else {
                    echo json_encode([
                        'status' => 'error',
                        'message' => "Le solde de votre compte est insuffisant ! Veuillez le recharger avant toute publication d'annonce !"
                    ]);
                }
            } else {
                echo json_encode([
                    'status' => 'error',
                    'message' => "Le solde de votre compte est vide ! Veuillez le recharger avant toute publication d'annonce !"
                ]);
            }
        }
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => "Cet utilisateur n'existe pas ! Veuillez créer un compte !"
        ]);
    }
} catch (PDOException $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Erreur de base de données: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>