<?php 
try {
    $con = new PDO("mysql:host=localhost;dbname=rouah;charset=utf8mb4", "root", "");
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1); // Protège contre l'accès JS
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS'])); // Secure si HTTPS
    ini_set('session.use_strict_mode', 1); // Empêche la fixation de session
    session_start();
}
 ?>