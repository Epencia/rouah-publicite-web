<?php
date_default_timezone_set('UTC');
require '../database/database.php';


 
$req = $con->prepare('SELECT * FROM annonces,utilisateurs WHERE utilisateurs.matricule=annonces.utilisateur_id and annonces.categorie="Avis de recherche" AND annonces.etat="Actif"');
$req->execute();
$sol = $req->rowCount();

 print_r(json_encode($sol));

     

?>