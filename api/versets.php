<?php
header('Content-Type: application/json');

try {
    require '../database/database.php'; // adapte le chemin si nécessaire

    $stmt = $con->prepare("SELECT reference, texte FROM versets WHERE etat = :etat");
    $stmt->execute(['etat' => 'Actif']);

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Transformer sous forme : "Référence - Texte"
    $versets = array_map(function($v) {
        return $v['texte'];
    }, $rows);

    echo json_encode([
        'success' => true,
        'versets' => $versets
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'versets' => [],
        'message' => $e->getMessage()
    ]);
}
