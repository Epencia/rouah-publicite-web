<?php
date_default_timezone_set('UTC');
require 'database/database.php';
////session_start();

// Initialize variables
$user = isset($_SESSION['utilisateur_id']) ? $_SESSION['utilisateur_id'] : null;
$matricule = $_SESSION['utilisateur_id'] ?? null;
$errors = [];
$successMessage = '';
$montantEnvoye = '';
$montantRecu = '';
$waveUrl = '';

// Redirect if no user

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $montantEnvoye = isset($_POST['MontantEnvoye']) ? trim($_POST['MontantEnvoye']) : '';
    $montantRecu = isset($_POST['MontantRecu']) ? trim($_POST['MontantRecu']) : '';

    // Validate inputs
    if (!$montantEnvoye) $errors['MontantEnvoye'] = 'Le champ Montant envoyé est requis';
    if (!$montantRecu) $errors['MontantRecu'] = 'Le champ Montant reçu est requis';
    if ($montantEnvoye && !is_numeric($montantEnvoye) || $montantEnvoye <= 0) {
        $errors['MontantEnvoye'] = 'Le montant envoyé doit être un nombre positif';
    }
    if ($montantRecu && !is_numeric($montantRecu) || $montantRecu <= 0) {
        $errors['MontantRecu'] = 'Le montant reçu doit être un nombre positif';
    }

    // Process transaction if no errors
    if (empty($errors)) {
        try {
            // Verify user
            $req = $con->prepare('SELECT * FROM utilisateurs WHERE matricule = :matricule');
            $req->bindParam(':matricule', $matricule);
            $req->execute();
            $sol = $req->fetchAll();

            if (empty($sol)) {
                $errors['general'] = "Ce compte n'existe pas";
            } elseif ($sol[0]['etat'] !== "Actif") {
                $errors['general'] = "Ce compte a été désactivé. Veuillez contacter le superviseur au +225 0709107849";
            } else {
                // Prepare transaction
                $numero = "RECHARGEMENT" . date("dmYHis");
                $date = date('Y-m-d');
                $heure = date('H:i:s');
                $frais = 2;
                $type = "Rechargement";
                $motif = "";
                $mode_reglement = "Wave";
                $etat = "En cours";

                // Insert transaction
                $req = $con->prepare('
                    INSERT INTO transactions VALUES (:numero, :date, :heure, :montant, :frais, :montant_total, :type,:motif, :mode_reglement, :numero_reglement, :reference_reglement, :utilisateur_id, :etat)
                ');
                $req->bindParam(':numero', $numero);
                $req->bindParam(':date', $date);
                $req->bindParam(':heure', $heure);
                $req->bindParam(':montant', $montantEnvoye);
                $req->bindParam(':frais', $frais);
                $req->bindParam(':montant_total', $montantRecu);
                $req->bindParam(':type', $type);
                $req->bindParam(':motif', $motif);
                $req->bindParam(':mode_reglement', $mode_reglement);
                $req->bindValue(':numero_reglement', '');
                $req->bindValue(':reference_reglement', '');
                $req->bindParam(':utilisateur_id', $matricule);
                $req->bindParam(':etat', $etat);

                if ($req->execute()) {
                    // Call Wave API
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
                            "amount" => $montantEnvoye,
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
                        $errors['general'] = "Erreur de connexion à Wave: $error";
                    } else {
                        $responseData = json_decode($response, true);
                        if (!empty($responseData['wave_launch_url'])) {
                            $waveUrl = $responseData['wave_launch_url'];
                        } else {
                            $errors['general'] = "Échec de la création de la session Wave";
                        }
                    }
                } else {
                    $errors['general'] = "Échec de l'enregistrement de la transaction";
                }
            }
        } catch (PDOException $e) {
            $errors['general'] = "Erreur de base de données: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | Rechargement</title>
    <!-- Bootstrap CSS -->
    <?php include 'config/content.php'; ?>
    <style>
        body {
            background-color: #fff;
            font-family: Arial, sans-serif;
        }
        .container {
            padding: 16px;
            min-height: 100vh;
        }
        .user-container {
            display: flex;
            align-items: center;
            padding: 16px;
            border: 1px solid #ccc;
            border-radius: 8px;
            background-color: #fff;
            margin-bottom: 20px;
        }
        .user-info {
            flex: 1;
        }
        .user-name {
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            color: #000;
        }
        .user-code {
            font-size: 14px;
            color: #000;
            text-align: justify;
        }
        .profile-image {
            width: 150px;
            height: 125px;
            border-radius: 10px;
            border: 1px solid #ccc;
            overflow: hidden;
            margin: 0 auto 20px;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .profile-image img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .form {
            width: 100%;
            max-width: 400px;
            margin: 0 auto;
        }
        .label {
            font-size: 16px;
            margin-bottom: 4px;
            color: #000;
        }
        .input {
            width: 100%;
            height: 40px;
            border: 1px solid #ccc;
            border-radius: 5px;
            padding: 0 8px;
            font-size: 16px;
            margin-bottom: 16px;
            outline: none;
        }
        .input.error {
            border-color: red;
        }
        .error-text {
            color: red;
            font-size: 12px;
            margin-bottom: 8px;
            margin-top: -10px;
        }
        .button {
            width: 100%;
            padding: 12px;
            background-color: #fa4447;
            border-radius: 8px;
            color: #fff;
            font-size: 16px;
            font-weight: bold;
            text-align: center;
            border: none;
            margin-top: 20px;
            cursor: pointer;
        }
        .button:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }
        .note {
            font-size: 14px;
            color: #000;
            margin-bottom: 16px;
        }
        .error-general {
            color: red;
            font-size: 14px;
            text-align: center;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">

         <h2 class="fw-bold text-dark">
                        <a style="float:right;" class="btn btn-outline-secondary me-2" href="<?php echo rtrim((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER["PHP_SELF"]), '/'); ?>/app/menu">
                            <i class="bi bi-arrow-left me-2"></i>Retour
                        </a>
                    </h2><br>

        <?php if (isset($errors['general'])) { ?>
            <div class="error-general"><?php echo htmlspecialchars($errors['general']); ?></div>
        <?php } ?>

        <div class="user-container">
            <div class="user-info">
                <div class="user-name">CONSIGNES</div>
                <div class="user-code" style="text-align:center;">
                    Pour le rechargement, veuillez saisir le montant (envoyé ou reçu) et vous serez redirigé vers votre compte Wave.
                </div>
            </div>
        </div>

        <div class="profile-image">
            <img src="../assets/img/images/wave.png" alt="Wave Logo">
        </div>

        <form method="POST" class="form">
            <label class="label">Montant envoyé * :</label>
            <input
                type="number"
                name="MontantEnvoye"
                class="input <?php echo isset($errors['MontantEnvoye']) ? 'error' : ''; ?>"
                placeholder="Saisir le montant à envoyer"
                maxLength="10"
                value="<?php echo htmlspecialchars($montantEnvoye); ?>"
                oninput="calculateReceivedAmount(this.value)"
            >
            <?php if (isset($errors['MontantEnvoye'])) { ?>
                <div class="error-text"><?php echo htmlspecialchars($errors['MontantEnvoye']); ?></div>
            <?php } ?>

            <label class="label">Montant reçu * :</label>
            <input
                type="number"
                name="MontantRecu"
                class="input <?php echo isset($errors['MontantRecu']) ? 'error' : ''; ?>"
                placeholder="Saisir le montant reçu"
                maxLength="10"
                value="<?php echo htmlspecialchars($montantRecu); ?>"
                oninput="calculateSentAmount(this.value)"
            >
            <?php if (isset($errors['MontantRecu'])) { ?>
                <div class="error-text"><?php echo htmlspecialchars($errors['MontantRecu']); ?></div>
            <?php } ?>

            <div class="note">Frais = 2%</div>

            <button type="submit" class="button" <?php echo $_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors) && !$waveUrl ? 'disabled' : ''; ?>>Valider</button>
        </form>
    </div>

    <!-- Bootstrap JS and Popper.js -->
    
    <script>
        const feePercentage = 2;

        function calculateReceivedAmount(sentAmount) {
            const montantEnvoye = parseFloat(sentAmount) || 0;
            const fee = (montantEnvoye * feePercentage) / 100;
            const montantRecu = (montantEnvoye - fee).toFixed(0);
            document.querySelector('input[name="MontantRecu"]').value = montantRecu;
        }

        function calculateSentAmount(receivedAmount) {
            const montantRecu = parseFloat(receivedAmount) || 0;
            const montantEnvoye = (montantRecu / (1 - feePercentage / 100)).toFixed(0);
            document.querySelector('input[name="MontantEnvoye"]').value = montantEnvoye;
        }

        <?php if ($waveUrl) { ?>
            window.location.href = '<?php echo addslashes($waveUrl); ?>';
        <?php } ?>
    </script>
</body>
</html>