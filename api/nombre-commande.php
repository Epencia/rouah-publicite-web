<?php
date_default_timezone_set('UTC');
require '../database/database.php';

if(isset($_GET['matricule']))
    { 
$req = $con->prepare('SELECT * FROM commandes WHERE boutique_id=:matricule AND etat_commande="En attente"');
$req->bindParam(':matricule', $_GET['matricule']);
$req->execute();
$sol = $req->rowCount();

 print_r(json_encode($sol));

 }    

?>