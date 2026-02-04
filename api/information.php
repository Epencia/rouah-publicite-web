<?php
date_default_timezone_set('UTC');
require '../database/database.php';


$req = $con->prepare('SELECT * FROM informations WHERE etat="Actif"');
        $req->execute();
        $sol = $req->fetchAll();

        print_r(json_encode($sol));


?>