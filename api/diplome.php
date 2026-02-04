<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

try {
    require '../database/database.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if (isset($_GET['numero_carte'])) {
            $numero_carte = $_GET['numero_carte'];
            
            // Vérifier si le numéro de carte ne contient que des chiffres
            if (!preg_match('/^\d+$/', $numero_carte)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Le numéro de carte doit contenir uniquement des chiffres'
                ]);
                exit;
            }
            
            // Récupérer le utilisateur_id à partir de la table cartes
            $sqlCartes = "SELECT utilisateur_id FROM cartes WHERE numero_carte = :numero_carte";
            $stmtCartes = $con->prepare($sqlCartes);
            $stmtCartes->execute(['numero_carte' => $numero_carte]);
            $carte = $stmtCartes->fetch(PDO::FETCH_ASSOC);
            
            if (!$carte) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Carte non trouvée'
                ]);
                exit;
            }
            
            $utilisateur_id = $carte['utilisateur_id'];
            
            // Récupérer les informations de la carte pour le nom et date de naissance
            $sqlCarteInfo = "SELECT nom_prenom, date_naissance, lieu_naissance FROM cartes WHERE utilisateur_id = :utilisateur_id";
            $stmtCarteInfo = $con->prepare($sqlCarteInfo);
            $stmtCarteInfo->execute(['utilisateur_id' => $utilisateur_id]);
            $infoCarte = $stmtCarteInfo->fetch(PDO::FETCH_ASSOC);
            
            // Récupérer les registres pour cet utilisateur avec jointure sur sociétés
            $sqlRegistres = "
                SELECT 
                    r.code,
                    r.matricule,
                    r.titre,
                    r.diplome,
                    r.categorie,
                    r.niveau,
                    r.annee,
                    r.qrcode,
                    r.observation as description,
                    DATE_FORMAT(r.date, '%d %M %Y') as date_formatted,
                    r.signature,
                    s.nom_societe as organisme,
                    s.logo_societe,
                    s.type_logo
                FROM registres r
                LEFT JOIN societes s ON r.organisme = s.code_societe
                WHERE r.utilisateur_id = :utilisateur_id
                AND r.etat = 'Actif'
                ORDER BY r.date DESC
            ";
            
            $stmtRegistres = $con->prepare($sqlRegistres);
            $stmtRegistres->execute(['utilisateur_id' => $utilisateur_id]);
            $registres = $stmtRegistres->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($registres)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Aucun diplôme trouvé pour cette carte'
                ]);
                exit;
            }
            
            // Combiner les données
            $resultats = [];
            foreach ($registres as $registre) {
                $resultats[] = [
                    'id' => $registre['code'],
                    'matricule' => $registre['matricule'],
                    'titre' => $registre['titre'],
                    'diplome' => $registre['diplome'],
                    'categorie' => $registre['categorie'],
                    'niveau' => $registre['niveau'],
                    'annee' => $registre['annee'],
                    'qrcode' => $registre['qrcode'],
                    'description' => $registre['description'],
                    'date' => $registre['date_formatted'],
                    'signature' => $registre['signature'],
                    'organisme' => $registre['organisme'],
                    'nom_prenom' => $infoCarte['nom_prenom'] ?? '',
                    'date_naissance' => $infoCarte['date_naissance'] ?? '',
                    'lieu_naissance' => $infoCarte['lieu_naissance'] ?? '',
                    'logo_societe' => $registre['logo_societe'] ? base64_encode($registre['logo_societe']) : null,
                    'type_logo' => $registre['type_logo'] ?? ''
                ];
            }
            
            echo json_encode([
                'success' => true,
                'data' => $resultats,
                'carte_info' => $infoCarte
            ]);
            
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Paramètre numero_carte manquant'
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Méthode non autorisée'
        ]);
    }
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur: ' . $e->getMessage()
    ]);
}
?>