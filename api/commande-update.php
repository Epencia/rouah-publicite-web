<?php
// commande-update.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');


try {
    // Connexion PDO
    require '../database/database.php';

    // Récupération des paramètres
    $numero_commande = $_GET['numero_commande'] ?? null;
    $etat = $_GET['etat'] ?? null;
    $date_livraison = $_GET['date_livraison'] ?? null;
    $delai_validation = $_GET['delai_validation'] ?? null;

    // Validation des paramètres obligatoires
    if (!$numero_commande || !$etat) {
        throw new Exception('Paramètres manquants: numero_commande et etat sont obligatoires');
    }

    // Préparation de la requête de mise à jour
    $sql = "UPDATE commandes SET etat_commande = :etat";
    $params = [
        ':etat' => $etat,
        ':numero_commande' => $numero_commande
    ];

    // Ajout des dates si fournies
    if ($date_livraison) {
        $sql .= ", date_livraison = :date_livraison";
        $params[':date_livraison'] = $date_livraison;
    }

    if ($delai_validation) {
        $sql .= ", delai_validation = :delai_validation";
        $params[':delai_validation'] = $delai_validation;
    }

    $sql .= " WHERE numero_commande = :numero_commande";

    // Exécution de la requête
    $stmt = $con->prepare($sql);
    $stmt->execute($params);

    // Vérification si des lignes ont été modifiées
    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Commande mise à jour avec succès',
            'numero_commande' => $numero_commande,
            'etat' => $etat,
            'date_livraison' => $date_livraison,
            'delai_validation' => $delai_validation
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Aucune commande trouvée ou aucune modification effectuée'
        ]);
    }

} catch (PDOException $e) {
    error_log("Erreur PDO: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Erreur: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>