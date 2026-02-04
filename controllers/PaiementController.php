<?php
require 'models/paiement.php';


class paiement {

       //Rechargement
        public function retrait(){

        $paiement = new paiementModel();
        $utilisateur = new utilisateurModel();
        $carte = new carteModel();

        $message = "";

        if (!empty($_SESSION['user_id'])) {
            $nnl = $paiement->notification_Non_Lue($_SESSION['user_id']);
            $nbre = $paiement->nbre_notification_Non_Lue($_SESSION['user_id']);
            $notif = new paiementModel();

            $ListeCarte = $carte->ListeCarte();
        }

        if (isset($_POST['btn_valider'])) {

             // verification du solde
            $sol = $carte->RechercherCarte($_POST['sai_carte_id']);

             if(!empty($sol))
             {
                if($sol[0]['solde_carte']>$_POST['sai_montant'])
                {

            $paiement->numero_paiement = $_POST['sai_numero'];
            $paiement->date_paiement = date("Y-m-d");
            $paiement->heure_paiement = date("H:i:s");
            $paiement->montant_paiement = $_POST['sai_montant'];
            $paiement->frais_paiement = 0;
            $paiement->montant_total = $_POST['sai_montant'];
            $paiement->type_paiement = "Retrait";
            $paiement->carte_id = $_POST['sai_carte_id'];
            $paiement->facture_id = "";
            $paiement->utilisateur_id = $_SESSION['utilisateur_id'];
            $paiement->mode_reglement = $_POST['sai_mode_reglement'];
            $paiement->numero_reglement = $_POST['sai_numero_reglement'];
            $paiement->reference_reglement = "";
            $paiement->valider_par = $_SESSION['matricule'];
            $paiement->etat_paiement = "En cours";

            $exec = $paiement->Ajouterpaiement();

            if ($exec==true) {
                // retrait du solde
                $RetraitSolde = $paiement->RetraitSoldeCarte($_POST['sai_carte_id'],$_POST['sai_montant']);

                 if($RetraitSolde==true){
                    // API Payout
                    $curl = curl_init();

                    $idempotencyKey = uniqid($_POST['sai_numero'], true); 

                    curl_setopt_array($curl, [
                      CURLOPT_URL => "https://api.wave.com/v1/payout",
                      CURLOPT_RETURNTRANSFER => true,
                      CURLOPT_ENCODING => "",
                      CURLOPT_MAXREDIRS => 10,
                      CURLOPT_TIMEOUT => 0,
                      CURLOPT_FOLLOWLOCATION => true,
                      CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                      CURLOPT_CUSTOMREQUEST => "POST",
                      CURLOPT_POSTFIELDS => json_encode([
                        "client_reference"=> $_POST['sai_carte_id'],
                        "currency" => "XOF",
                        "receive_amount" => $_POST['sai_montant'],
                        "national_id"=> "225",
                        "mobile" => "+225".$_POST['sai_numero_reglement'],
                        "name" => "",
                        "payment_reason"=> "Retrait"
                    ]),
                      CURLOPT_HTTPHEADER => [
                        "Authorization: Bearer wave_ci_prod_KeFGhwmG2xBwU0lKNvmfsaf24tJ8vuqn2GNFhwQv-zPMSW8N76v8aKxrWi7ccwpvWg6bzwNzekhwC0e-6qDY6jVW20w1RgVojg",
                        "Content-Type: application/json",
                        "Idempotency-Key: $idempotencyKey"
                    ],
                ]);
                    $response = curl_exec($curl);

                    $responseData = json_decode($response, true);
//var_dump($responseData['error']); die();
//var_dump($responseData['message']); die();

                    if ($responseData['error']==200) {

                        echo "Succès";
                    }else{
                        echo $responseData['message'];
                    }
                    curl_close($curl);

                    $message = "<p style='color: green;'>Votre demande de retrait a été effectué avec succès  !.</p>";

                 }else {

                $message = "<p style='color: red'>Echec de la demande du retrait  !.</p>";
            }

            } else {
                $message = "<p style='color: red'>Echec de la paiement  !.</p>";
            }

            }else{
               $message = "<p style='color: red'>Le solde de votre compte est insuffisant  !.</p>"; 
            }

            }else{
               $message = "<p style='color: red'>Votre compte n'existe pas  !.</p>"; 
            }

        }

        

// debut de la protection

         if (!isset($_SESSION['login']) and ! isset($_SESSION['mdp'])) {

            ?>
            <script type='text/javascript'>document.location.replace('<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/utilisateur/deconnexion');</script>";
            <?php
        }


        if(!empty($_SESSION['role'])){ if ($_SESSION['role'] != 'Superviseur' and $_SESSION['role'] != 'Administrateur' and $_SESSION['role'] != 'Proprietaire' and $_SESSION['role'] != 'Gerant') {

            session_destroy();
            ?>
            <script type='text/javascript'>document.location.replace('<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/utilisateur/deconnexion');</script>";
            <?php
        } }

      

        include "views/paiement/paiement-retrait.php";
    }

    // API

    public function initial() {
          
        


        include "views/paiement/paiement-initial.php";
    }

    public function succes() {
        

        include "views/paiement/paiement-succes.php";
    }


  // Echec
    public function echec() {

        

        include "views/paiement/paiement-echec.php";
    }


}
