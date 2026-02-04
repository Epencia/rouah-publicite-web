<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *"); // Ajuster en production
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Accept");

date_default_timezone_set('UTC');

// Répondre aux preflight OPTIONS (CORS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    echo json_encode(['success' => true, 'message' => 'OK']);
    exit;
}

// Charger la connexion (doit exposer $con comme instance PDO)
try {
    require '../database/database.php';
    if (!isset($con) || !$con) {
        throw new Exception('Connexion à la base de données introuvable');
    }
} catch (Exception $e) {
    error_log("Erreur de connexion à la base: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur de connexion à la base de données']);
    exit;
}

try {
    $input = file_get_contents("php://input");
    if (empty($input)) {
        echo json_encode(['success' => false, 'message' => 'Aucune donnée reçue']);
        exit;
    }

    $data = json_decode($input, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo json_encode(['success' => false, 'message' => 'Erreur de format JSON: ' . json_last_error_msg()]);
        exit;
    }

    // Champs requis
    $required = ['numero_caisse', 'motif_caisse', 'montant_total', 'type_caisse', 'date_caisse', 'heure_caisse'];
    $missing = [];
    foreach ($required as $f) {
        if (!isset($data[$f]) || $data[$f] === null || $data[$f] === '') $missing[] = $f;
    }
    if (!empty($missing)) {
        echo json_encode(['success' => false, 'message' => 'Champs manquants: ' . implode(', ', $missing)]);
        exit;
    }

    // Récupération et nettoyage
    $numero = trim($data['numero_caisse']);
    $motif = trim($data['motif_caisse']);
    $montant = $data['montant_total'];
    $type = trim($data['type_caisse']);
    $date = trim($data['date_caisse']);
    $heure = trim($data['heure_caisse']);
    $mode_reglement = isset($data['mode_reglement']) ? $data['mode_reglement'] : null;

    // Validations simples
    if (!is_numeric($montant) || $montant <= 0) {
        echo json_encode(['success' => false, 'message' => 'Montant invalide (doit être un nombre > 0)']);
        exit;
    }
    if (!is_string($numero) || $numero === '') {
        echo json_encode(['success' => false, 'message' => 'Numero de caisse invalide']);
        exit;
    }
    if (!in_array($type, ['Vente', 'Achat'])) {
        echo json_encode(['success' => false, 'message' => 'Type invalide (Vente ou Achat attendu)']);
        exit;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        echo json_encode(['success' => false, 'message' => 'Format de date invalide (AAAA-MM-JJ requis)']);
        exit;
    }
    if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $heure)) {
        echo json_encode(['success' => false, 'message' => 'Format d\'heure invalide (HH:MM ou HH:MM:SS requis)']);
        exit;
    }
    if ($mode_reglement !== null && !in_array($mode_reglement, ['Espèce', 'Chèque', 'Virement', 'Mobile'])) {
        echo json_encode(['success' => false, 'message' => 'Mode de règlement invalide']);
        exit;
    }

    // Préparer l'UPDATE en PDO
    $sql = "UPDATE caisses SET 
                motif_caisse = :motif, 
                montant_total = :montant, 
                type_caisse = :type, 
                date_caisse = :date, 
                heure_caisse = :heure, 
                mode_reglement = :mode
            WHERE numero_caisse = :numero";

    $stmt = $con->prepare($sql);
    if (!$stmt) {
        throw new Exception("Erreur de préparation SQL");
    }

    // Exécuter avec paramètres
    $params = [
        ':motif'  => $motif,
        ':montant'=> $montant,
        ':type'   => $type,
        ':date'   => $date,
        ':heure'  => $heure,
        ':mode'   => $mode_reglement,
        ':numero' => $numero,
    ];

    $stmt->execute($params);

    $affected = $stmt->rowCount();

    if ($affected > 0) {
        echo json_encode(['success' => true, 'message' => 'caisse mise à jour avec succès', 'affected_rows' => $affected]);
    } else {
        // 0 ligne affectée : soit le numéro n'existe pas, soit les données sont identiques
        // On vérifie si la caisse existe
        $check = $con->prepare("SELECT 1 FROM caisses WHERE numero_caisse = :numero LIMIT 1");
        $check->execute([':numero' => $numero]);
        if ($check->fetch()) {
            echo json_encode(['success' => true, 'message' => 'Aucune modification (les données étaient identiques)', 'affected_rows' => 0]);
        } else {
            echo json_encode(['success' => false, 'message' => "Aucune caisse trouvée avec le numéro '$numero'"]);
        }
    }
} catch (PDOException $e) {
    error_log("Erreur PDO caisses-update.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur base de données: ' . $e->getMessage()]);
} catch (Exception $e) {
    error_log("Erreur caisses-update.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur: ' . $e->getMessage()]);
} finally {
    // Fermer la connexion PDO si nécessaire
    if (isset($con)) $con = null;
}
?>