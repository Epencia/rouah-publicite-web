<?php
require 'database/database.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("<script>alert('Transaction non spécifiée'); window.location.href='https://rouah.net';</script>");
}

$numero = trim($_GET['id']);

// --- 1 : Vérifier la transaction ---
try {
    $req = $con->prepare("SELECT * FROM transactions WHERE numero_transaction = ? LIMIT 1");
    $req->execute([$numero]);
    $t = $req->fetch(PDO::FETCH_ASSOC);

    if (!$t) {
        die("<script>alert('Transaction introuvable'); window.location.href='https://rouah.net';</script>");
    }

    // Déjà validée → rediriger
    if ($t['etat_transaction'] === 'Succes') {
        header('Location: ' . (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on" ? "https://" : "http://")
        . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['PHP_SELF']), '/\\') . '/paiement/initial/'.$numero);
        exit();
    }
    if ($t['etat_transaction'] === 'Echec') {
        header('Location: ' . (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on" ? "https://" : "http://")
        . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['PHP_SELF']), '/\\') . '/paiement/echec/'.$numero);
        exit();
    }

} catch (Exception $e) { die("Erreur interne."); }


// --- 2 : Enregistrer succès ---
try {
    $con->prepare("UPDATE transactions SET etat_transaction='Succes' WHERE numero_transaction=?")
        ->execute([$numero]);

    if ($t['type_transaction'] === 'Rechargement') {
        $con->prepare("UPDATE utilisateurs SET solde = solde + ? WHERE utilisateur_id = ?")
            ->execute([$t['montant_total'], $t['utilisateur_id']]);
    }

    if ($t['type_transaction'] === 'Retrait') {
        $con->prepare("UPDATE utilisateurs SET solde = solde - ? WHERE utilisateur_id = ?")
            ->execute([$t['montant_total'], $t['utilisateur_id']]);
    }

    $msg = "<div class='alert alert-success'>Paiement confirmé avec succès.</div>";

} catch (Exception $e) {
    $msg = "<div class='alert alert-danger'>Erreur lors de la validation.</div>";
}


// --- 3 : Génération PDF ---
if (isset($_POST['btn_pdf'])) {

    $pdf = new FPDF();
    $pdf->AddPage();
    $pdf->SetFont('Arial','B',16);
    $pdf->Cell(0,10,'Recu de Paiement',0,1,'C');
    $pdf->Ln(5);

    $pdf->SetFont('Arial','',12);
    $pdf->Cell(0,8,'Transaction : '.$t['numero_transaction'],0,1);
    $pdf->Cell(0,8,'Date : '.date('d/m/Y H:i', strtotime($t['date_transaction'])),0,1);
    $pdf->Cell(0,8,'Type : '.$t['type_transaction'],0,1);
    $pdf->Cell(0,8,'Montant : '.number_format($t['montant_total']).' FCFA',0,1);

    $pdf->Output('D', 'Recu_'.$t['numero_transaction'].'.pdf');
    exit();
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rouah | Paiement Réussi</title>
    <?php include 'config/content.php'; ?>
    <style>
        body {
            background:#f5f6fa;
            display:flex;
            justify-content:center;
            align-items:center;
            min-height:100vh;
            font-family:Arial, sans-serif;
        }
        .card-box {
            background:#fff;
            padding:30px;
            border-radius:12px;
            width:100%;
            max-width:480px;
            box-shadow:0 4px 20px rgba(0,0,0,0.1);
        }
        .icon {
            font-size:4rem;
            color:#28a745;
        }
        .amount {
            font-size:2rem;
            color:#28a745;
            font-weight:bold;
        }
    </style>
</head>
<body>

<div class="card-box text-center">

    <div class="icon">✔️</div>
    <h2 class="mt-3">Paiement Réussi</h2>
    <?= $msg ?>

    <div class="mt-4 text-start bg-light p-3 rounded">
        <p><strong>N° Transaction :</strong> <?= $t['numero_transaction'] ?></p>
        <p><strong>Type :</strong> <?= $t['type_transaction'] ?></p>
        <p><strong>Date :</strong> <?= date('d/m/Y H:i', strtotime($t['date_transaction'])) ?></p>
        <p><strong>Mode :</strong> <?= $t['mode_reglement'] ?></p>
    </div>

    <div class="amount mt-3">
        + <?= number_format($t['montant_total']) ?> FCFA
    </div>

    <form method="POST" class="mt-4">
        <button name="btn_pdf" class="btn btn-success px-4">Imprimer le reçu</button>
    </form>

    <a href="https://rouah.net" class="btn btn-outline-secondary mt-3 px-4">
        Retour à l'accueil
    </a>

</div>

</body>
</html>
