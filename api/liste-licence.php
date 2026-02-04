<?php
header("Content-Type: application/json; charset=utf-8");
require '../database/database.php'; // Connexion PDO

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        // ✅ Lister toutes les licences
        $stmt = $con->query("SELECT * FROM licences ORDER BY date_debut DESC");
        $licences = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'licences' => $licences]);
        exit;
    }

    elseif ($method === 'POST') {
        // ✅ Ajouter une nouvelle licence
        $data = json_decode(file_get_contents("php://input"), true);

        $code = uniqid("LIC-");
        $formule = $data['formule'] ?? null;
        $prix = (float)($data['prix_licence'] ?? 0);
        $dateDebut = $data['date_debut'] ?? null;
        $duree = (int)($data['duree'] ?? 0);
        $utilisateur_id = $data['utilisateur_id'] ?? null;
        $etat = "Actif";

        if (!$formule || !$prix || !$dateDebut || !$duree || !$utilisateur_id) {
            echo json_encode(['success' => false, 'message' => 'Champs manquants']);
            exit;
        }

        // ✅ Montant total à payer
        $montantTotal = $prix * $duree;

        // ✅ Vérifier le solde de l’utilisateur
        $check = $con->prepare("SELECT solde FROM utilisateurs WHERE matricule = :id");
        $check->execute([':id' => $utilisateur_id]);
        $user = $check->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'Utilisateur introuvable']);
            exit;
        }

        $soldeActuel = (float)$user['solde'];

        if ($soldeActuel < $montantTotal) {
            echo json_encode([
                'success' => false,
                'code' => 'solde_insuffisant',
                'message' => 'Solde insuffisant. Veuillez vous recharger.'
            ]);
            exit;
        }

        // ✅ Déduire le solde
        $nouveauSolde = $soldeActuel - $montantTotal;
        $updateSolde = $con->prepare("UPDATE utilisateurs SET solde = :solde WHERE matricule = :id");
        $updateSolde->execute([':solde' => $nouveauSolde, ':id' => $utilisateur_id]);

        // ✅ Insérer la transaction
        $numeroTransaction = uniqid("TRX-");
        $dateTransaction = date("Y-m-d");
        $heureTransaction = date("H:i:s");

        $insertTransaction = $con->prepare("
            INSERT INTO transactions (
                numero_transaction, date_transaction, heure_transaction,
                montant_transaction, frais_transaction, montant_total,
                type_transaction, motif_transaction, mode_reglement,
                utilisateur_id, etat_transaction
            ) VALUES (
                :num, :date, :heure, :montant, '0', :total,
                'Paiement', 'Paiement licence', 'Solde',
                :user, 'Succes'
            )
        ");

        $insertTransaction->execute([
            ':num' => $numeroTransaction,
            ':date' => $dateTransaction,
            ':heure' => $heureTransaction,
            ':montant' => $montantTotal,
            ':total' => $montantTotal,
            ':user' => $utilisateur_id
        ]);

        // ✅ Calcul de la date de fin
        $dateFin = date('Y-m-d', strtotime("$dateDebut +$duree months"));

        // ✅ Ajouter la licence
        $stmt = $con->prepare("
            INSERT INTO licences (
                code_licence, formule, prix_licence, date_debut, date_fin,
                duree, utilisateur_id, etat_licence
            ) VALUES (
                :code, :formule, :prix, :date_debut, :date_fin,
                :duree, :utilisateur_id, :etat
            )
        ");

        $ok = $stmt->execute([
            ':code' => $code,
            ':formule' => $formule,
            ':prix' => $prix,
            ':date_debut' => $dateDebut,
            ':date_fin' => $dateFin,
            ':duree' => $duree,
            ':utilisateur_id' => $utilisateur_id,
            ':etat' => $etat,
        ]);

        if ($ok) {
            echo json_encode([
                'success' => true,
                'message' => 'Licence ajoutée avec succès',
                'nouveau_solde' => $nouveauSolde
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'insertion']);
        }
    }

    else {
        echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur serveur: ' . $e->getMessage()]);
}
