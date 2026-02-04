<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

date_default_timezone_set('UTC');
require '../database/database.php';

// Activer les erreurs PDO
$con->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) {
    echo json_encode(["success" => false, "message" => "Données JSON invalides"]);
    exit;
}

// === CHAMPS REQUIS ===
$required = ['numero_commande', 'article_id', 'boutique_id', 'prix_vente', 'quantite_commande', 'montant_commande'];
foreach ($required as $field) {
    if (!isset($data[$field]) || trim($data[$field]) === '') {
        echo json_encode(["success" => false, "message" => "Champ requis manquant: $field"]);
        exit;
    }
}

// === RÉCUPÉRATION DES DONNÉES ===
$numero_commande      = $data['numero_commande'];
$article_id           = $data['article_id'];
$boutique_id          = $data['boutique_id'];
$prix_vente           = $data['prix_vente'];
$quantite_commande    = $data['quantite_commande'];
$montant_commande     = $data['montant_commande'];
$date_commande        = $data['date_commande'] ?? date('Y-m-d');
$heure_commande       = $data['heure_commande'] ?? date('H:i');
$delai_validation     = $data['delai_validation'] ?? date('Y-m-d', strtotime('+7 days'));
$etat_commande        = $data['etat_commande'] ?? 'En attente';

$utilisateur_id = $data['utilisateur_id'] ?? null;
$login          = $data['login'] ?? null;
$mdp            = $data['mdp'] ?? null;

// === AUTHENTIFICATION ===
if (!$utilisateur_id && (!$login || !$mdp)) {
    echo json_encode(["success" => false, "message" => "Authentification requise"]);
    exit;
}

if (!$utilisateur_id) {
    $stmt = $con->prepare("SELECT utilisateur_id, solde FROM utilisateurs WHERE login = ? AND mdp = ?");
    $stmt->execute([$login, $mdp]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        echo json_encode(["success" => false, "message" => "Identifiants incorrects"]);
        exit;
    }
    $utilisateur_id = $user['utilisateur_id'];
    $solde_actuel = floatval($user['solde'] ?? 0);
} else {
    $stmt = $con->prepare("SELECT solde FROM utilisateurs WHERE utilisateur_id = ?");
    $stmt->execute([$utilisateur_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        echo json_encode(["success" => false, "message" => "Utilisateur introuvable"]);
        exit;
    }
    $solde_actuel = floatval($user['solde'] ?? 0);
}

$montant_float = floatval($montant_commande);

// === VÉRIFICATION SOLDE ===
if ($solde_actuel < $montant_float) {
    echo json_encode([
        "success" => false,
        "message" => "Solde insuffisant",
        "solde_actuel" => $solde_actuel,
        "montant_requis" => $montant_float
    ]);
    exit;
}

// === DÉBUT DE TRANSACTION ===
try {
    $con->beginTransaction();

    // 1. INSERTION DANS `commandes`
    $sql_commande = "INSERT INTO commandes (
        numero_commande, article_id, boutique_id, utilisateur_id,
        prix_vente, prix_commande, quantite_commande, montant_commande,
        date_commande, heure_commande, delai_validation, etat_commande
    ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
    )";

    $stmt = $con->prepare($sql_commande);
    $stmt->execute([
        $numero_commande,
        $article_id,
        $boutique_id,
        $utilisateur_id,
        $prix_vente,
        $prix_vente,
        $quantite_commande,
        $montant_commande,
        $date_commande,
        $heure_commande,
        $delai_validation,
        $etat_commande
    ]);

    // 2. INSERTION DANS `transactions`
    $numero_transaction = "TRX-" . time() . "-" . rand(100, 999);
    $sql_transaction = "INSERT INTO transactions (
        numero_transaction, date_transaction, heure_transaction,
        montant_transaction,frais_transaction, montant_total, type_transaction, motif_transaction,
        utilisateur_id, commande_id, etat_transaction
    ) VALUES (
        ?, ?, ?, ?,'0',?,'Paiement', ?, ?, ?, 'En attente'
    )";

    $stmt = $con->prepare($sql_transaction);
    $stmt->execute([
        $numero_transaction,
        $date_commande,
        $heure_commande,
        $montant_commande,
        $montant_commande,
        "Paiement commande #$numero_commande",
        $utilisateur_id,
        $numero_commande
    ]);

    // 3. DÉBIT DU SOLDE
    $nouveau_solde = $solde_actuel - $montant_float;
    $sql_update = "UPDATE utilisateurs SET solde = ? WHERE utilisateur_id = ?";
    $stmt = $con->prepare($sql_update);
    $stmt->execute([$nouveau_solde, $utilisateur_id]);

    // === VALIDATION FINALE ===
    $con->commit();

    echo json_encode([
        "success" => true,
        "message" => "Commande validée, paiement en attente",
        "numero_transaction" => $numero_transaction,
        "nouveau_solde" => $nouveau_solde
    ]);

} catch (Exception $e) {
    $con->rollBack();
    error_log("Erreur commande-add.php: " . $e->getMessage());
    echo json_encode(["success" => false, "message" => "Erreur système, veuillez réessayer"]);
}
?>