<?php
// deconnexion.php
date_default_timezone_set('UTC');
require 'database/database.php';
session_start();

// Récupérer la référence (utilisateur_id ou matricule)
$reference = $_SESSION['utilisateur_id'] ?? null;
if (empty($reference) && !empty($_SESSION['matricule'])) {
    $reference = $_SESSION['matricule'];
}

if ($reference) {
    try {
        // Récupérer la dernière session "En ligne"
        $stmt = $con->prepare('
            SELECT date_connexion, heure_connexion 
            FROM visiteurs 
            WHERE reference = ? 
              AND etat_connexion = "En ligne"
            ORDER BY id DESC 
            LIMIT 1
        ');
        $stmt->execute([$reference]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($session) {
            $date_connexion = $session['date_connexion'];
            $heure_connexion = $session['heure_connexion'];

            // Calculer la durée
            $date_deconnexion = date('Y-m-d');
            $heure_deconnexion = date('H:i:s');

            // Durée en jours (différence entre dates)
            $duree_date = (new DateTime($date_deconnexion))->diff(new DateTime($date_connexion))->days;

            // Durée en heures/minutes (différence entre heures)
            $start = new DateTime("$date_connexion $heure_connexion");
            $end = new DateTime("$date_deconnexion $heure_deconnexion");
            $interval = $start->diff($end);

            // Format: "Xh Ym" ou "Y jours" si > 1 jour
            if ($duree_date > 0) {
                $duree_heure = "$duree_date jour" . ($duree_date > 1 ? 's' : '');
            } else {
                $heures = $interval->h;
                $minutes = $interval->i;
                $duree_heure = ($heures > 0 ? $heures . 'h ' : '') . $minutes . 'm';
            }

            // Mise à jour finale
            $stmt = $con->prepare('
                UPDATE visiteurs 
                SET 
                    etat_connexion = "Hors ligne",
                    date_deconnexion = CURDATE(),
                    heure_deconnexion = CURTIME(),
                    duree_date = ?,
                    duree_heure = ?
                WHERE reference = ? 
                  AND etat_connexion = "En ligne"
                ORDER BY id DESC 
                LIMIT 1
            ');
            $stmt->execute([$duree_date, $duree_heure, $reference]);
        }
    } catch (Exception $e) {
        error_log("Erreur déconnexion : " . $e->getMessage());
    }
}

// --- Destruction complète de la session ---
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

// --- Redirection sécurisée ---
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'];
$dir = dirname($_SERVER['PHP_SELF']);
$base = $protocol . $host . ($dir === '/' ? '' : rtrim($dir, '/'));

header("Location: $base/utilisateur/connexion");
exit;
?>