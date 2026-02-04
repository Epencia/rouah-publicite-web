<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

date_default_timezone_set('UTC');
require '../database/database.php';


 
$req = $con->prepare('SELECT * FROM annonces,utilisateurs WHERE utilisateurs.matricule=annonces.utilisateur_id AND annonces.etat="Actif"');
$req->execute();
$sol = $req->rowCount();

 print_r(json_encode($sol));

     

?>