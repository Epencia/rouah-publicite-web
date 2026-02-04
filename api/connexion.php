<?php
date_default_timezone_set('UTC');
require '../database/database.php';


$out = "";

     $json = file_get_contents('php://input');
     $obj = json_decode($json,true);

 

     $login = $obj['login'];   
     $mdp = $obj['mdp'];

$req = $con->prepare('SELECT utilisateur_id,email,telephone,nom_prenom,login,mdp,matricule,etat,role,solde,type,date_saisie,TO_BASE64(photo) AS photo64 FROM utilisateurs WHERE (login=:login OR telephone=:login OR matricule=:login) AND mdp=:mdp AND etat="Actif"');
        $req->bindParam(':login', $login);
        $req->bindParam(':mdp', $mdp);
        $req->execute();
        $sol = $req->fetchAll();
        if(!empty($sol))
        {
           $out = $sol;
           // visiteurs
           $reference = $sol[0]['matricule']; 
           $stmt = $con->prepare('
                    INSERT INTO visiteurs 
                    (date_connexion, heure_connexion, reference, etat_connexion) 
                    VALUES (CURDATE(), CURTIME(), ?, "En ligne")
                ');
                $stmt->execute([$reference]);

        }else{
            $out = "Nom d'utilisateur et mot de passe incorrectes";
        }

   print_r(json_encode($out));
       


?>