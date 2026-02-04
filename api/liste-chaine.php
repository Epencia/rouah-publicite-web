<?php
date_default_timezone_set('UTC'); 
require '../database/database.php';

$req = $con->prepare("SELECT u.utilisateur_id, 
            u.nom_prenom, 
            u.telephone, 
            TO_BASE64(u.photo) AS user_photo, 
            u.type AS user_type
        FROM utilisateurs u
        INNER JOIN articles a ON u.utilisateur_id = a.utilisateur_id
        WHERE u.etat = 'Actif' 
          AND u.role = 'Beneficiaire'
          AND a.etat = 'Actif' GROUP BY u.utilisateur_id
    ");
        $req->execute();
        $sol = $req->fetchAll();

        print_r(json_encode($sol));
     
?>