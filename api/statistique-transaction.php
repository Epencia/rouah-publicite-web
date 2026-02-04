<?php
date_default_timezone_set('UTC');
require '../database/database.php';

if(isset($_GET['matricule'])) { 
    $req = $con->prepare("SELECT 
        type_transaction AS label,
        SUM(montant_total) AS value,
        SUM(montant_total) * 100.0 / SUM(SUM(montant_total)) OVER () AS pourcentage,
        CASE type_transaction
            WHEN 'Recharge' THEN 'rgba(131, 167, 234, 1)'
            WHEN 'Retrait' THEN '#F00'
            WHEN 'Revenu' THEN 'green'
            ELSE 'rgba(169, 169, 169, 1)'
        END AS color
    FROM 
        transactions
    WHERE 
        type_transaction IN ('Recharge', 'Revenu', 'Retrait')
        AND utilisateur_id = :matricule
        AND etat_transaction = 'Succes'
    GROUP BY 
        type_transaction, color
    ORDER BY 
        value DESC");  // J'ai changé 'nombre_transactions' par 'value' ici
    
    $req->bindParam(':matricule', $_GET['matricule']);
    $req->execute();
    $sol = $req->fetchAll();

    print_r(json_encode($sol));
}
?>