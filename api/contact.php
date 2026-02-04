<?php
date_default_timezone_set('UTC');
require '../database/database.php';

header('Content-Type: application/json');

// Vérification de méthode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['message' => 'Méthode non autorisée']);
    exit;
}

// Recuperation du JSON
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// ✅ Vérifier que les contacts existent et que le proprietaire est envoyé
if (!isset($data['contacts']) || !is_array($data['contacts'])) {
    echo json_encode(['message' => 'Contacts invalides']);
    exit;
}

if (!isset($data['proprietaire'])) {
    echo json_encode(['message' => 'Propriétaire manquant']);
    exit;
}

$proprietaire = $data['proprietaire']; // ✅ récupéré et utilisé

// Préparation des requêtes
$checkStmt = $con->prepare("SELECT COUNT(*) FROM contacts WHERE telephone_contact = :telephone_contact");
$stmt = $con->prepare("
    INSERT INTO contacts (code_contact, nom_prenom_contact, telephone_contact, proprietaire, etat_contact)
    VALUES (:code_contact, :nom_prenom_contact, :telephone_contact, :proprietaire, :etat_contact)
");

$successCount = 0;
$skippedCount = 0;

foreach ($data['contacts'] as $contact) {
    $name = $contact['name'] ?? 'Inconnu';
    $phoneNumbers = $contact['phoneNumbers'] ?? [];

    foreach ($phoneNumbers as $phone) {
        try {
            // Normalisation du numéro (optionnel mais conseillé)
            $phone = preg_replace('/\s+/', '', $phone);

            // Vérifier si le numéro existe déjà
            $checkStmt->execute([':telephone_contact' => $phone]);
            if ($checkStmt->fetchColumn() > 0) {
                $skippedCount++;
                continue;
            }

            $stmt->execute([
                ':code_contact' => uniqid('contact_'),
                ':nom_prenom_contact' => $name,
                ':telephone_contact' => $phone,
                ':proprietaire' => $proprietaire,
                ':etat_contact' => 'Actif'
            ]);

            $successCount++;

        } catch (PDOException $e) {
            error_log("Erreur insertion contact : " . $e->getMessage());
        }
    }
}

// Réponse finale
echo json_encode([
    'message' => "$successCount contact(s) enregistré(s), $skippedCount déjà existant(s)",
    'total' => count($data['contacts']),
    'inserted' => $successCount,
    'skipped' => $skippedCount
]);
?>