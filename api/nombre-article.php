<?php
date_default_timezone_set('UTC');
require '../database/database.php';
 
$req = $con->prepare("SELECT a.*, u.nom_prenom, u.telephone
FROM articles a
LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id
LEFT JOIN licences l 
       ON u.utilisateur_id = l.utilisateur_id
       AND l.etat_licence = 'Actif'
       AND CURDATE() BETWEEN l.date_debut AND l.date_fin
WHERE a.etat = 'Actif'
  AND l.code_licence IS NOT NULL");
$req->execute();
$sol = $req->rowCount();

 print_r(json_encode($sol));

?>