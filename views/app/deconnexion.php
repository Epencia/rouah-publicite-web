<?php
require 'database/database.php';
// Initialize variables
$user = isset($_SESSION['utilisateur_id']) ? $_SESSION['utilisateur_id'] : null;
$nom_prenom = $user['nom_prenom'] ?? 'Déconnexion';

// Handle logout
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['logout'])) {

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

header("Location: $base/app/connexion");
exit;

}

// Handle cancel
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel'])) {
    header('Location: ' 
        . (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on" ? "https://" : "http://")
        . $_SERVER['HTTP_HOST']
        . rtrim(dirname($_SERVER['PHP_SELF']), '/\\')
        . '/app/dashboard'
    );
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | Déconnexion</title>
    <!-- Bootstrap CSS -->
    <?php include 'config/content.php'; ?>
    <!-- Material Icons (for MaterialCommunityIcons replacement) -->
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        body {
            background-color: #fff;
            font-family: Arial, sans-serif;
        }
        .container {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 24px;
        }
        .container2 {
            padding: 10px;
            
        }
        .empty-img {
            width: 300px;
            height: 300px;
            margin-bottom: 24px;
        }
        .empty-title {
            font-size: 22px;
            font-weight: 700;
            color: #1d1d1d;
            margin-bottom: 14px;
            text-align: center;
        }
        .empty-description {
            font-size: 15px;
            line-height: 22px;
            font-weight: 500;
            color: #8c9197;
            text-align: center;
            max-width: 80%;
            margin-bottom: 24px;
        }
        .empty-footer {
            width: 100%;
            max-width: 400px;
        }
        .btn {
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            padding: 10px 20px;
            background-color: #000;
            border: 1px solid #000;
            color: #fff;
            font-size: 18px;
            font-weight: 600;
            line-height: 26px;
            text-align: center;
            text-decoration: none;
            margin-bottom: 8px;
        }
        .btn i {
            margin-left: 12px;
            font-size: 17px;
        }
        .btn-secondary {
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            padding: 8px 16px;
            background-color: transparent;
            border: 1px solid #000;
            color: #000;
            font-size: 17px;
            font-weight: 600;
            line-height: 24px;
            text-align: center;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container2">
         <h2 class="fw-bold">Déconnexion
                        <a style="float:right;" class="btn btn-light me-2" href="<?php echo rtrim((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER["PHP_SELF"]), '/'); ?>/app/dashboard">
                            <i class="bi bi-arrow-left me-2"></i> <--  Retour
                        </a>
                    </h2><br>

    </div>
    <div class="container">
        <img src="../assets/img/images/EmptyState.png" alt="Empty State" class="empty-img">
        <div class="empty-title"><?php echo htmlspecialchars($nom_prenom); ?></div>
        <div class="empty-description">
            Vous serez déconnecté si vous cliquez sur le bouton 'Se déconnecter' !
        </div>
        <div class="empty-footer">
            <form method="POST">
                <button type="submit" name="logout" class="btn">
                    Se déconnecter
                    <i class="material-icons">arrow_forward</i>
                </button>
            </form>
            <form method="POST">
                <button type="submit" name="cancel" class="btn-secondary">
                    Annuler
                </button>
            </form>
        </div>
    </div>

    <!-- Bootstrap JS and Popper.js -->
    
</body>
</html>