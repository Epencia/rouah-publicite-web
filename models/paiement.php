<?php

class PaiementModel {

    public $numero_transaction;
    public $date_transaction;
    public $heure_transaction;
    public $montant_transaction;
    public $frais_transaction;
    public $montant_total;
    public $type_transaction;
    public $mode_reglement;
    public $numero_reglement;
    public $reference_reglement;
    public $utilisateur_id;
    public $etat_transaction;

    public $con;

    public function __construct() {
        require "database/connexion.php";
    }

    // Ajouter une transaction
    public function AjouterTransaction() {
        $req = $this->con->prepare('INSERT INTO transaction VALUES (
            :numero_transaction, :date_transaction, :heure_transaction, :montant_transaction, 
            :frais_transaction, :montant_total, :type_transaction, :mode_reglement, :numero_reglement, 
            :reference_reglement, :utilisateur_id, :etat_transaction
        )');
        $req->bindParam(':numero_transaction', $this->numero_transaction);
        $req->bindParam(':date_transaction', $this->date_transaction);
        $req->bindParam(':heure_transaction', $this->heure_transaction);
        $req->bindParam(':montant_transaction', $this->montant_transaction);
        $req->bindParam(':frais_transaction', $this->frais_transaction);
        $req->bindParam(':montant_total', $this->montant_total);
        $req->bindParam(':type_transaction', $this->type_transaction);
        $req->bindParam(':utilisateur_id', $this->utilisateur_id);
        $req->bindParam(':mode_reglement', $this->mode_reglement);
        $req->bindParam(':numero_reglement', $this->numero_reglement);
        $req->bindParam(':reference_reglement', $this->reference_reglement);
        $req->bindParam(':etat_transaction', $this->etat_transaction);
        $sol = $req->execute();
        return $sol;
    }

    // Modifier une transaction
    public function ModifierTransaction() {
        $req = $this->con->prepare('UPDATE transaction SET 
            date_transaction = :date_transaction, 
            heure_transaction = :heure_transaction, 
            montant_transaction = :montant_transaction, 
            frais_transaction = :frais_transaction, 
            montant_total = :montant_total, 
            type_transaction = :type_transaction,  
            utilisateur_id = :utilisateur_id, 
            mode_reglement = :mode_reglement, 
            numero_reglement = :numero_reglement, 
            reference_reglement = :reference_reglement, 
            etat_transaction = :etat_transaction 
            WHERE numero_transaction = :numero_transaction');

        $req->bindParam(':numero_transaction', $this->numero_transaction);
        $req->bindParam(':date_transaction', $this->date_transaction);
        $req->bindParam(':heure_transaction', $this->heure_transaction);
        $req->bindParam(':montant_transaction', $this->montant_transaction);
        $req->bindParam(':frais_transaction', $this->frais_transaction);
        $req->bindParam(':montant_total', $this->montant_total);
        $req->bindParam(':type_transaction', $this->type_transaction);
        $req->bindParam(':utilisateur_id', $this->utilisateur_id);
        $req->bindParam(':mode_reglement', $this->mode_reglement);
        $req->bindParam(':numero_reglement', $this->numero_reglement);
        $req->bindParam(':reference_reglement', $this->reference_reglement);
        $req->bindParam(':etat_transaction', $this->etat_transaction);
        $sol = $req->execute();
        return $sol;
    }

    // Rechercher une transaction
    public function RechercherTransaction($numero_transaction) {
        $req = $this->con->prepare('SELECT * FROM transaction WHERE numero_transaction = :numero_transaction');
        $req->bindParam(':numero_transaction', $numero_transaction);
        $req->execute();
        $sol = $req->fetchAll();
        return $sol;
    }

    // Supprimer une transaction
    public function SupprimerTransaction() {
        $req = $this->con->prepare('DELETE FROM transaction WHERE numero_transaction = :numero_transaction');
        $req->bindParam(':numero_transaction', $this->numero_transaction);
        $sol = $req->execute();
        return $sol;
    }

    // Liste des transactions
    public function ListeTransaction() {
        $req = $this->con->prepare('SELECT * FROM transaction');
        $req->execute();
        $sol = $req->fetchAll();
        return $sol;
    }


     
    public function UpdateTransactionEtat($id,$etat)
    {
        $req = $this->con->prepare('UPDATE transaction SET etat_transaction=:etat WHERE numero_transaction=:id');
        $req->bindParam(':etat', $etat);
        $req->bindParam(':id', $id);
        $l = $req->execute();
        return $l;
    }

    
    public function DepotSolde($id,$montant)
    {
        $req = $this->con->prepare('UPDATE utilisateur SET solde=solde+:montant WHERE matricule=:id');
        $req->bindParam(':montant', $montant);
        $req->bindParam(':id', $id);
        $l = $req->execute();
        return $l;
    }


    public function RetraitSolde($id,$montant)
    {
        $req = $this->con->prepare('UPDATE utilisateur SET solde=solde-:montant WHERE matricule=:id');
        $req->bindParam(':montant', $montant);
        $req->bindParam(':id', $id);
        $l = $req->execute();
        return $l;
    }



}

?>
