<?php
class utilisateurModel {

            public $id = "";
            public $login = "";
            public $nom_prenom = "";
            public $email = "";
            public $telephone = "";
            public $mdp = "";
            public $role = "";
            public $matricule = "";
            public $societe_id = "";
            public $date_saisie = "";
            public $etat = "";
            public $photo = "";
            public $type = "";
            public $con;
  
    public function __construct() {
        require "database/connexion.php";
    }



   public function NombreCommandesLitige()
{
    $req = $this->con->prepare("SELECT COUNT(*) AS nombre FROM commandes WHERE etat_commande = 'Litige'");
    $req->execute();
    return $req->fetchAll();
}

public function NombreAnnoncesSignalees()
{
    $req = $this->con->prepare("SELECT COUNT(*) AS nombre FROM annonces WHERE signal_json IS NOT NULL AND TRIM(signal_json) <> ''");
    $req->execute();
    return $req->fetchAll();
}

public function NombreUtilisateurs1Semaine()
{
    $req = $this->con->prepare("SELECT COUNT(*) AS nombre FROM utilisateurs WHERE date_saisie >= (CURDATE() - INTERVAL 7 DAY)");
    $req->execute();
    return $req->fetchAll();
}

public function TotalGlobal()
{
    $req = $this->con->prepare("
        SELECT 
            (SELECT COUNT(*) FROM commandes WHERE etat_commande = 'Litige') +
            (SELECT COUNT(*) FROM annonces WHERE signal_json IS NOT NULL AND TRIM(signal_json) <> '') +
            (SELECT COUNT(*) FROM utilisateurs WHERE date_saisie <= (CURDATE() - INTERVAL 7 DAY))
        AS total
    ");
    $req->execute();
    return $req->fetchAll();
}
  

}
?>