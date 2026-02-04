<?php
require_once 'database/database.php';

$message = "";
$transactionTrouvee = false;
$numero = isset($_GET['id']) ? trim($_GET['id']) : "";

if ($numero === "") {
    $message = "Aucune référence de transaction fournie.";
} else {
    try {
        $req = $con->prepare("SELECT * FROM transactions WHERE numero_transaction = ? LIMIT 1");
        $req->execute([$numero]);
        $trans = $req->fetch(PDO::FETCH_ASSOC);

        if ($trans) {
            $transactionTrouvee = true;

            // Marquer échec si pas déjà marqué Succes/Echec
            if (!in_array($trans['etat_transaction'], ['Succes', 'Echec'])) {
                $upd = $con->prepare("UPDATE transactions SET etat_transaction='Echec' WHERE numero_transaction=?");
                $upd->execute([$numero]);
            }
        } else {
            $message = "Transaction non trouvée.";
        }
    } catch (Exception $e) {
        $message = "Erreur technique. Réessayez plus tard.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Rouah | Paiement échoué</title>
<?php include 'config/content.php'; ?>
</head>

<body class="bg-light d-flex align-items-center" style="min-height:100vh;">

<div class="container" style="max-width:500px;">
    <div class="card shadow-sm">
        <div class="card-body text-center">

            <div class="text-danger mb-3" style="font-size:60px;">
                <i class="fas fa-times-circle"></i>
            </div>

            <h3 class="text-danger">Paiement échoué</h3>
            <p class="text-muted">Votre paiement n’a pas pu être finalisé.</p>

            <div class="alert alert-danger">
                <?= $message ?: "La transaction a été interrompue ou refusée." ?>
            </div>

            <?php if ($transactionTrouvee): ?>
                <div class="border rounded p-3 text-start bg-light mb-3">
                    <p><strong>Référence :</strong> <?= htmlspecialchars($numero) ?></p>
                    <p><strong>Statut :</strong> <span class="text-danger">Échec</span></p>
                    <p><strong>Date :</strong> <?= date('d/m/Y H:i') ?></p>
                </div>

                <a href="/paiement/initial/<?= htmlspecialchars($numero) ?>" class="btn btn-primary w-100 mb-2">
                    Réessayer le paiement
                </a>
            <?php endif; ?>

            <a href="https://rouah.net" class="btn btn-outline-primary w-100">Retour à l'accueil</a>

        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/js/all.min.js"></script>
</body>
</html>
