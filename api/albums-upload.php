<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Autoriser toutes les origines (à ajuster pour plus de sécurité)
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type, Accept');

require '../database/database.php';

try {
    // Vérifier méthode POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Méthode non autorisée");
    }
    // Champs obligatoires
    if (empty($_POST['code_annonce']) || empty($_POST['type']) || empty($_FILES['image']['tmp_name'])) {
        throw new Exception("Champs obligatoires manquants");
    }
   
    $code_annonce = $_POST['code_annonce'];
    $type = $_POST['type'];
   
    // Lire le fichier image
    $imageContent = file_get_contents($_FILES['image']['tmp_name']);
    if (!$imageContent) {
        throw new Exception("Erreur lors de la lecture de l'image");
    }
    // Vérifier taille max 15 Mo
    if (strlen($imageContent) > 15 * 1024 * 1024) {
        throw new Exception("La taille du fichier ne doit pas dépasser 15 Mo.");
    }
    // Insertion en base
    $stmt = $con->prepare("INSERT INTO albums (titre, code_annonce, image, type, statut) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute(['Photo', $code_annonce, $imageContent, $type, 'Actif']);
    echo json_encode(['success' => true, 'message' => 'Image enregistrée avec succès']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur SQL : ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>