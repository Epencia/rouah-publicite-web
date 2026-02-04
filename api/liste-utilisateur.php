<?php
header('Content-Type: application/json');
require '../database/database.php';

try {
    $query = "
        SELECT utilisateur_id, nom_prenom, email, telephone
        FROM utilisateurs 
        WHERE etat = 'Actif'
        ORDER BY nom_prenom ASC
    ";
    
    $stmt = $con->prepare($query);
    $stmt->execute();
    
    $utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $utilisateurs
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur: ' . $e->getMessage()
    ]);
}
?>