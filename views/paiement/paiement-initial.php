<?php
require 'database/database.php';

$message = "";
$transactionTrouvee = false;
$transaction = null;

// --- Vérifier l'ID ---
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $message = "Aucune transaction spécifiée.";
} else {
    $numero = trim($_GET['id']);

    try {
        $req = $con->prepare("SELECT * FROM transactions WHERE numero_transaction = ? LIMIT 1");
        $req->execute([$numero]);
        $transaction = $req->fetch(PDO::FETCH_ASSOC);

        if ($transaction) {
            $transactionTrouvee = true;
        } else {
            $message = "Transaction non trouvée.";
        }
    } catch (Exception $e) {
        $message = "Erreur base de données.";
    }
}

// --- Traitement paiement Wave ---
if ($transactionTrouvee && isset($_POST['btn_valider'])) {

    $montant = (int)$transaction['montant_total'];

    if ($montant <= 0) {
        $message = "Montant invalide.";
    } else {

// debut
    # Specify your API KEY
$api_key = "wave_ci_prod_KeFGhwmG2xBwU0lKNvmfsaf24tJ8vuqn2GNFhwQv-zPMSW8N76v8aKxrWi7ccwpvWg6bzwNzekhwC0e-6qDY6jVW20w1RgVojg";

$checkout_params = [
    "amount" => $montant,
    "currency" => "XOF",
    "error_url" => "https://rouah.net/paiement/echec/$numero",
    "success_url" => "https://rouah.net/paiement/succes/$numero",
];

# Define the request options
$curlOptions = [
  CURLOPT_URL => "https://api.wave.com/v1/checkout/sessions",
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_TIMEOUT => 5,
  CURLOPT_POST => true,
  CURLOPT_POSTFIELDS => json_encode($checkout_params),
  CURLOPT_HTTPHEADER => [
    "Authorization: Bearer {$api_key}",
    "Content-Type: application/json"
  ],
];

# Execute the request and get a response
$curl = curl_init();
curl_setopt_array($curl, $curlOptions);
$response = curl_exec($curl);
$err = curl_error($curl);
curl_close($curl);


if ($err) {
  echo "cURL Error #:" . $err;
} else {
    # You can now decode the response and use the checkout session. Happy coding ;)
    $checkout_session = json_decode($response);

    # You can redirect the user by using the 'wave_launch_url' field.
    $wave_launch_url = $checkout_session->wave_launch_url;
    header('Location:'.$wave_launch_url);
    exit;
}

    // fin
    
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rouah | Confirmation Paiement</title>
<?php include 'config/content.php'; ?>

<style>
    body {
        background: #f5f6fa;
        display:flex;
        justify-content:center;
        align-items:center;
        height:100vh;
        padding:20px;
        font-family:Arial, sans-serif;
    }
    .box {
        background:#fff;
        width:100%;
        max-width:420px;
        padding:30px;
        border-radius:12px;
        box-shadow:0 4px 20px rgba(0,0,0,0.1);
        text-align:center;
    }
    .icon {
        font-size:3rem;
        color:#0d6efd;
        margin-bottom:10px;
    }
    .amount {
        font-size:2rem;
        font-weight:bold;
        color:#198754;
    }
    .btn-wave {
        background:#0d6efd;
        border:none;
        padding:12px 25px;
        font-size:1.1rem;
        border-radius:8px;
        color:#fff;
        width:100%;
        margin-top:20px;
    }
</style>
</head>

<body>

<div class="box">

    <div class="icon"><i class="fas fa-shield-alt"></i></div>
    <h3>Paiement sécurisé</h3>

    <?php if ($message): ?>
        <div class="alert alert-danger mt-3"><?= $message ?></div>
    <?php endif; ?>

    <?php if ($transactionTrouvee): ?>

        <div class="text-start bg-light p-3 rounded mt-3">
            <p><strong>Transaction :</strong> <?= $transaction['numero_transaction'] ?></p>
            <p><strong>Motif :</strong> <?= $transaction['motif'] ?? "Paiement" ?></p>
        </div>

        <div class="amount mt-3">
            <?= number_format($transaction['montant_total']) ?> FCFA
        </div>

        <p class="mt-3 text-muted">Vous serez redirigé pour finaliser le paiement.</p>

        <form method="POST">
            <button name="btn_valider" class="btn-wave">
                <i class="fas fa-mobile-alt"></i> Payer maintenant
            </button>
        </form>

    <?php else: ?>
        <a href="https://rouah.net" class="btn btn-outline-primary mt-3">Retour</a>
    <?php endif; ?>

</div>

</body>
</html>
