<?php
// Démarrer la session
//session_start();

// Connexion à la base de données
require 'database/database.php';

// Vérifier si l'utilisateur est déjà connecté
$isLoggedIn = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;

// Si l'utilisateur demande la déconnexion
if (isset($_POST['logout'])) {
    session_destroy();
    $isLoggedIn = false;
}

// Si le formulaire de connexion est soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $login = trim($_POST['login'] ?? '');
    $mdp = trim($_POST['mdp'] ?? '');

    // Vérifier les identifiants
    $req = $con->prepare('SELECT u.* FROM utilisateurs u WHERE (u.login = :login OR u.telephone = :login OR u.matricule = :login) AND u.mdp = :mdp AND u.etat = "Actif" AND u.role="Superviseur"');
    $req->bindParam(':login', $login);
    $req->bindParam(':mdp', $mdp);
    $req->execute();
    $user = $req->fetch();
    
    if ($user) {
        $_SESSION['loggedin'] = true;


$_SESSION['utilisateur_id'] = $user['utilisateur_id'];
$_SESSION['matricule']      = $user['matricule'];
$_SESSION['nom_prenom']     = $user['nom_prenom'];
$_SESSION['login']          = $user['login'];
$_SESSION['mdp']            = $user['mdp'];          // ⚠️ hash uniquement
$_SESSION['telephone']      = $user['telephone'];
$_SESSION['email']          = $user['email'];
$_SESSION['solde']          = $user['solde'];
$_SESSION['role']           = $user['role'];
$_SESSION['date_saisie']    = $user['date_saisie'];
$_SESSION['photo']          = $user['photo'];        // ⚠️ LONGBLOB
$_SESSION['type']           = $user['type'];
$_SESSION['etat']           = $user['etat'];


            $isLoggedIn = true;
    } else {
        $loginError = "Identifiants invalides";
    }
}

// Si l'utilisateur n'est pas connecté, afficher uniquement la page de connexion
if (!$isLoggedIn) {
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Rouah | Système de Surveillance</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<style>
body {
    background: radial-gradient(circle at top, #0b1a2a, #02070d);
    color: #7fd3ff;
    font-family: Consolas, "Courier New", monospace;
    height: 100vh;
    overflow: hidden;
    position: relative;
}

/* Effet de scanlines */
.scanlines {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(to bottom, transparent 50%, rgba(0, 255, 0, 0.03) 50%);
    background-size: 100% 4px;
    pointer-events: none;
    z-index: 1000;
    animation: scan 8s linear infinite;
}

@keyframes scan {
    0% { top: -5px; }
    100% { top: 100%; }
}

/* Login container */
.login-box {
    background: rgba(5, 15, 30, 0.95);
    border: 1px solid rgba(127,211,255,0.3);
    padding: 32px;
    border-radius: 6px;
    backdrop-filter: blur(10px);
    box-shadow: 0 0 30px rgba(0, 150, 255, 0.2);
}

/* Inputs */
.form-control {
    background: transparent;
    border: 1px solid rgba(127,211,255,0.4);
    color: #7fd3ff;
    border-radius: 0;
    padding: 12px 15px;
}

.form-control:focus {
    box-shadow: 0 0 0 2px rgba(127,211,255,0.3);
    border-color: #7fd3ff;
    background: rgba(127,211,255,0.05);
    color: #7fd3ff;
}

/* Button */
.btn-secure {
    background: rgba(127,211,255,0.9);
    color: #02070d;
    font-weight: 600;
    letter-spacing: 1px;
    border-radius: 0;
    padding: 12px;
    border: none;
    transition: all 0.3s ease;
}

.btn-secure:hover {
    background: #7fd3ff;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(127,211,255,0.4);
}

/* Legal text */
.legal {
    font-size: 10px;
    color: rgba(127,211,255,0.6);
    margin-top: 10px;
    text-align: center;
    line-height: 1.4;
}

/* Alert */
.alert-danger {
    background: rgba(220, 53, 69, 0.2);
    border: 1px solid rgba(220, 53, 69, 0.5);
    color: #ff6b6b;
    border-radius: 0;
    padding: 10px 15px;
    font-size: 13px;
}

/* Logo animation */
@keyframes pulse {
    0% { opacity: 0.7; }
    50% { opacity: 1; }
    100% { opacity: 0.7; }
}

.logo {
    animation: pulse 3s infinite;
}
</style>
</head>
<body>
<div class="scanlines"></div>
<div class="container h-100 d-flex justify-content-center align-items-center">
    <div class="col-md-5">
        <div class="login-box">
            <center>
                <img class="logo text-center mb-3" style="width:100px;height:100px" src="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/assets/securite.png" alt="Security Logo">
            </center>

            <h6 class="text-center mb-3">
                <i class="fas fa-shield-halved"></i>
                SYSTEME DE SURVEILLANCE
            </h6>
            
            <?php if (isset($loginError)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?php echo htmlspecialchars($loginError); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" style="filter: invert(1);"></button>
            </div>
            <?php endif; ?>

            <form method="POST" action="" id="loginForm">
                <div class="mb-3">
                    <label class="small">UTILISATEUR</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0">
                            <i class="fas fa-user text-muted"></i>
                        </span>
                        <input type="text" class="form-control border-start-0" name="login" required placeholder="Enter security ID">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="small">MOT DE PASSE</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0">
                            <i class="fas fa-key text-muted"></i>
                        </span>
                        <input type="password" class="form-control border-start-0" name="mdp" required placeholder="Enter security token">
                        <button class="btn btn-outline-secondary bg-transparent border-start-0" type="button" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-secure w-100 mt-2">
                    <i class="fas fa-fingerprint me-2"></i>
                    AUTHENTIFICATION
                </button>
            </form>

            <div class="legal">
                <i class="fas fa-exclamation-triangle me-1"></i>
                WARNING: This system is the property of GEOTRACK SECURITY.<br>
                Unauthorized access is prohibited and subject to legal prosecution.<br>
                All activities are monitored and logged.
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Toggle password visibility
document.getElementById('togglePassword').addEventListener('click', function() {
    const passwordInput = document.querySelector('input[name="mdp"]');
    const icon = this.querySelector('i');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        passwordInput.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
});
</script>
</body>
</html>
<?php
    exit;
}

// Si l'utilisateur est connecté, afficher l'interface principale

// Fonctions PHP
function getAllGeolocations($con, $filter = null) {
    $query = "SELECT g.*, c.nom_prenom, c.profession 
              FROM geolocalisation g 
              LEFT JOIN cartes c ON g.utilisateur_id = c.numero_carte 
              WHERE g.etat_geoip = 'Actif'";
    
    $params = [];
    
    if ($filter) {
        $query .= " AND g.utilisateur_id = :numero_carte";
        $params[':numero_carte'] = $filter;
    }
    
    $query .= " ORDER BY g.date DESC, g.heure DESC";
    
    $stmt = $con->prepare($query);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getStats($con, $numero_carte = null) {
    $stats = [];
    
    // Nombre total de positions
    $query = "SELECT COUNT(*) as total FROM geolocalisation WHERE etat_geoip = 'Actif'";
    $params = [];
    
    if ($numero_carte) {
        $query .= " AND utilisateur_id = :numero_carte";
        $params[':numero_carte'] = $numero_carte;
    }
    
    $stmt = $con->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $stats['total_positions'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Nombre de jours distincts
    $query = "SELECT COUNT(DISTINCT date) as jours FROM geolocalisation WHERE etat_geoip = 'Actif'";
    if ($numero_carte) {
        $query .= " AND utilisateur_id = :numero_carte";
    }
    
    $stmt = $con->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $stats['jours'] = $stmt->fetch(PDO::FETCH_ASSOC)['jours'];
    
    // Première et dernière position
    $query = "SELECT MIN(date) as premiere, MAX(date) as derniere FROM geolocalisation WHERE etat_geoip = 'Actif'";
    if ($numero_carte) {
        $query .= " AND utilisateur_id = :numero_carte";
    }
    
    $stmt = $con->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $dates = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['premiere'] = $dates['premiere'];
    $stats['derniere'] = $dates['derniere'];
    
    // Villes visitées
    $query = "SELECT COUNT(DISTINCT ville) as villes FROM geolocalisation 
              WHERE etat_geoip = 'Actif' AND ville != 'Inconnue' AND ville != ''";
    if ($numero_carte) {
        $query .= " AND utilisateur_id = :numero_carte";
    }
    
    $stmt = $con->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $stats['villes'] = $stmt->fetch(PDO::FETCH_ASSOC)['villes'];
    
    return $stats;
}

// Récupérer le paramètre de recherche POST
$numero_carte = $_POST['search'] ?? '';
$geolocations = getAllGeolocations($con, $numero_carte ? $numero_carte : null);
$stats = getStats($con, $numero_carte ? $numero_carte : null);

// Récupérer toutes les cartes pour l'autocomplétion
$cartesQuery = $con->query("SELECT numero_carte, nom_prenom FROM cartes ORDER BY nom_prenom");
$cartes = $cartesQuery->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Rouah | Système de Surveillance Géolocalisée</title>
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
          crossorigin=""/>
    
    <!-- Leaflet Marker Cluster CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" />
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2c3e50;
            --success-color: #2ecc71;
            --danger-color: #e74c3c;
            --warning-color: #f39c12;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --gray-color: #7f8c8d;
            --border-radius: 12px;
            --box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            --transition: all 0.3s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            font-size: 14px;
            line-height: 1.5;
        }
        
        /* Header de sécurité */
        .security-header {
            background: linear-gradient(135deg, #0b1a2a 0%, #02070d 100%);
            color: #7fd3ff;
            padding: 8px 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(127,211,255,0.3);
            font-family: Consolas, "Courier New", monospace;
            font-size: 12px;
        }
        
        .security-header .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .security-header .status {
            color: #2ecc71;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { opacity: 0.7; }
            50% { opacity: 1; }
            100% { opacity: 0.7; }
        }
        
        .logout-btn {
            background: rgba(127,211,255,0.9);
            color: #02070d;
            border: none;
            padding: 5px 15px;
            border-radius: 3px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-family: Consolas, "Courier New", monospace;
            text-decoration: none;
            display: inline-block;
        }
        
        .logout-btn:hover {
            background: #7fd3ff;
            transform: translateY(-1px);
        }
        
        .container {
            display: flex;
            flex-direction: column;
            height: calc(100vh - 40px);
            padding: 10px;
            gap: 10px;
        }
        
        /* Header */
        .header {
            background: white;
            padding: 15px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .header-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .header h1 {
            color: var(--secondary-color);
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
        }
        
        .header h1 i {
            color: var(--primary-color);
            font-size: 1.8rem;
        }
        
        /* Search Container */
        .search-container {
            display: grid;
            grid-template-columns: 1fr auto auto auto;
            gap: 8px;
            align-items: center;
        }
        
        .search-box {
            position: relative;
            width: 100%;
        }
        
        .search-box input {
            width: 100%;
            padding: 12px 15px 12px 45px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            transition: var(--transition);
            background: #f8f9fa;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
            background: white;
        }
        
        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-color);
            font-size: 18px;
        }

        .actions {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
        }

        .actions button {
            width: 100%;
            padding: 10px;
            font-size: 14px;
        }
        
        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            white-space: nowrap;
            height: 46px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), #2980b9);
            color: white;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #2980b9, #1c5a80);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .btn-danger {
            background: var(--danger-color);
            color: white;
        }
        
        .btn-danger:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--success-color), #27ae60);
            color: white;
        }
        
        .btn-success:hover {
            background: linear-gradient(135deg, #27ae60, #219653);
            transform: translateY(-2px);
        }
        
        /* Stats Container */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 12px;
            margin-top: 10px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 15px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            display: flex;
            align-items: center;
            gap: 12px;
            min-height: 85px;
        }
        
        .stat-icon {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, var(--primary-color), #2980b9);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
            flex-shrink: 0;
        }
        
        .stat-info {
            flex: 1;
            min-width: 0;
        }
        
        .stat-info h3 {
            font-size: 13px;
            color: var(--gray-color);
            margin-bottom: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .stat-info p {
            font-size: 16px;
            font-weight: bold;
            color: var(--secondary-color);
        }
        
        /* Main Content */
        .main-content {
            display: flex;
            flex: 1;
            min-height: 0;
            gap: 10px;
            flex-direction: column;
        }
        
        @media (min-width: 1024px) {
            .main-content {
                flex-direction: row;
            }
        }
        
        /* Map Container */
        .map-container {
            flex: 3;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow: hidden;
            position: relative;
            min-height: 400px;
            order: 2;
        }
        
        @media (min-width: 1024px) {
            .map-container {
                order: 1;
            }
        }
        
        #map {
            width: 100%;
            height: 100%;
            border-radius: var(--border-radius);
        }
        
        /* Sidebar */
        .sidebar {
            flex: 1;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 15px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            min-height: 300px;
            order: 1;
        }
        
        @media (min-width: 1024px) {
            .sidebar {
                order: 2;
                min-width: 350px;
                max-width: 400px;
            }
        }
        
        .sidebar-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #ecf0f1;
        }
        
        .sidebar h2 {
            color: var(--secondary-color);
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0;
        }
        
        .positions-list {
            flex: 1;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 10px;
            padding-right: 5px;
        }
        
        .positions-list::-webkit-scrollbar {
            width: 6px;
        }
        
        .positions-list::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }
        
        .positions-list::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 3px;
        }
        
        .position-card {
            background: var(--light-color);
            border-radius: 8px;
            padding: 12px;
            border-left: 4px solid var(--primary-color);
            transition: var(--transition);
            cursor: pointer;
        }
        
        .position-card:hover {
            background: #e8f4fc;
            transform: translateX(3px);
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        .position-card.active {
            background: #e8f4fc;
            border-left-color: var(--danger-color);
        }
        
        .position-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 8px;
            gap: 10px;
        }
        
        .position-title {
            font-weight: 600;
            color: var(--secondary-color);
            font-size: 15px;
            line-height: 1.3;
            flex: 1;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }
        
        .position-date {
            background: var(--primary-color);
            color: white;
            padding: 4px 8px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }
        
        .position-details {
            font-size: 13px;
            color: var(--gray-color);
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 6px;
        }
        
        .detail-item {
            display: flex;
            align-items: center;
            gap: 5px;
            min-width: 0;
        }
        
        .detail-item i {
            color: var(--primary-color);
            width: 14px;
            font-size: 12px;
            flex-shrink: 0;
        }
        
        .detail-item span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        /* Legend */
        .legend {
            position: absolute;
            bottom: 15px;
            right: 15px;
            background: white;
            padding: 12px;
            border-radius: 8px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
            z-index: 1000;
            max-width: 200px;
        }
        
        .legend h4 {
            margin-bottom: 8px;
            color: var(--secondary-color);
            font-size: 14px;
        }
        
        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 6px;
        }
        
        .legend-color {
            width: 16px;
            height: 16px;
            border-radius: 50%;
            flex-shrink: 0;
        }
        
        .legend-text {
            font-size: 12px;
            color: var(--gray-color);
        }
        
        /* No Results */
        .no-results {
            text-align: center;
            padding: 30px 15px;
            color: var(--gray-color);
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        .no-results i {
            font-size: 40px;
            margin-bottom: 15px;
            color: #bdc3c7;
        }
        
        .no-results h3 {
            margin-bottom: 10px;
            color: var(--secondary-color);
        }
        
        /* Suggestions */
        .suggestions {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            border-radius: 0 0 10px 10px;
            max-height: 200px;
            overflow-y: auto;
            z-index: 1001;
            display: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .suggestion-item {
            padding: 10px 12px;
            cursor: pointer;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: var(--transition);
        }
        
        .suggestion-item:hover {
            background: #f5f5f5;
        }
        
        .suggestion-numero {
            font-weight: 600;
            color: var(--secondary-color);
            font-size: 13px;
        }
        
        .suggestion-nom {
            color: var(--gray-color);
            font-size: 12px;
            text-align: right;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 150px;
        }
        
        /* Mobile Menu Button */
        .mobile-menu-btn {
            display: none;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 10px 15px;
            cursor: pointer;
            font-size: 16px;
            align-items: center;
            gap: 8px;
        }
        
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1999;
        }
        
        .sidebar-overlay.active {
            display: block;
        }
        
        /* Responsive */
        @media (max-width: 1200px) {
            .search-container {
                grid-template-columns: 1fr;
            }
            
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 8px;
                gap: 8px;
                height: calc(100vh - 50px);
            }
            
            .security-header {
                font-size: 10px;
                padding: 5px 10px;
            }
            
            .header {
                padding: 12px;
            }
            
            .header h1 {
                font-size: 1.3rem;
            }
            
            .mobile-menu-btn {
                display: flex;
            }
            
            .btn {
                padding: 10px 15px;
                font-size: 14px;
                height: 42px;
            }
            
            .search-container {
                display: flex;
                flex-direction: column;
            }
            
            .search-box input {
                padding: 10px 15px 10px 40px;
                font-size: 14px;
            }
            
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
                gap: 8px;
            }
            
            .stat-card {
                padding: 10px;
                min-height: 70px;
            }
            
            .stat-icon {
                width: 35px;
                height: 35px;
                font-size: 16px;
            }
            
            .stat-info h3 {
                font-size: 11px;
            }
            
            .stat-info p {
                font-size: 14px;
            }
            
            .sidebar {
                position: fixed;
                top: 0;
                right: -100%;
                height: 100vh;
                width: 90%;
                max-width: 400px;
                z-index: 2000;
                border-radius: 0;
                transition: var(--transition);
                box-shadow: -5px 0 15px rgba(0,0,0,0.2);
            }
            
            .sidebar.active {
                right: 0;
            }
            
            .map-container {
                min-height: 300px;
            }
            
            .legend {
                bottom: 10px;
                right: 10px;
                padding: 10px;
                max-width: 150px;
            }
            
            .legend h4 {
                font-size: 12px;
            }
            
            .legend-text {
                font-size: 11px;
            }
        }
        
        @media (max-width: 480px) {
            .header h1 {
                font-size: 1.1rem;
            }
            
            .position-details {
                grid-template-columns: 1fr;
            }
            
            .detail-item {
                min-width: 100%;
            }
            
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
                gap: 6px;
            }
            
            .stat-card {
                padding: 8px;
                min-height: 65px;
                flex-direction: column;
                text-align: center;
            }
            
            .stat-icon {
                margin-bottom: 5px;
            }
            
            .stat-info h3 {
                font-size: 10px;
                white-space: normal;
                line-height: 1.2;
            }
            
            .stat-info p {
                font-size: 13px;
            }
        }
    </style>
</head>
<body>
    <!-- En-tête de sécurité -->
    <div class="security-header">
        <div class="system-info">
            <i class="fas fa-shield-halved"></i>
            ROUAH SYSTEME DE SURVEILLANCE | 
            <span class="status">
                <i class="fas fa-circle"></i> EN LIGNE
            </span>
        </div>
        <div class="user-info">
            <span>
                <i class="fas fa-user-secret"></i>
                Connecté : <?php //echo htmlspecialchars($_SESSION['nom_prenom']); ?>
            </span>
            <span>
                <i class="fas fa-clock"></i>
                <?php echo date('Y-m-d H:i:s'); ?>
            </span>
            <form method="POST">
            <button name="logout" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                DECONNEXION
            </button>
        </form>
        </div>
    </div>
    
    <div class="container">
        <div class="header">
            <div class="header-title">
                <h1><i class="fas fa-map-marked-alt"></i> Système de Surveillance Géolocalisée</h1>
                <button class="mobile-menu-btn" onclick="toggleSidebar()">
                    <i class="fas fa-list"></i>
                    <span>Liste</span>
                </button>
            </div>
            
            <form method="POST" id="searchForm">
                <div class="search-container">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchInput" name="search"
                               placeholder="Rechercher par numéro de carte ou nom..." 
                               value="<?php echo htmlspecialchars($numero_carte); ?>"
                               autocomplete="off">
                        <div class="suggestions" id="suggestions"></div>
                    </div>
                    
                    <div class="actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Rechercher
                        </button>

                        <button type="button" class="btn btn-danger" onclick="clearSearch()">
                            <i class="fas fa-times"></i> Effacer
                        </button>

                        <button type="button" class="btn btn-success" onclick="exportToCSV()">
                            <i class="fas fa-download"></i> Exporter
                        </button>
                    </div>
                </div>
            </form>
            
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-map-pin"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Positions totales</h3>
                        <p><?php echo $stats['total_positions']; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Jours d'activité</h3>
                        <p><?php echo $stats['jours']; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-city"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Villes visitées</h3>
                        <p><?php echo $stats['villes']; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-history"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Période</h3>
                        <p><?php 
                            $premiere = $stats['premiere'] ? date('d/m/Y', strtotime($stats['premiere'])) : 'N/A';
                            $derniere = $stats['derniere'] ? date('d/m/Y', strtotime($stats['derniere'])) : 'N/A';
                            echo $premiere . ' - ' . $derniere; 
                        ?></p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="main-content">
            <div class="map-container">
                <div id="map"></div>
                
                <div class="legend">
                    <h4>Légende</h4>
                    <div class="legend-item">
                        <div class="legend-color" style="background-color: var(--danger-color);"></div>
                        <span class="legend-text">Position active</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background-color: var(--primary-color);"></div>
                        <span class="legend-text">Position sélectionnée</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background-color: var(--success-color);"></div>
                        <span class="legend-text">Position récente</span>
                    </div>
                </div>
            </div>
            
            <div class="sidebar" id="sidebar">
                <div class="sidebar-header">
                    <h2><i class="fas fa-list"></i> Liste des Positions</h2>
                    <button class="btn btn-danger btn-sm" onclick="toggleSidebar()" style="padding: 8px 12px; height: auto;">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <div class="positions-list" id="positionsList">
                    <?php if (empty($geolocations)): ?>
                        <div class="no-results">
                            <i class="fas fa-map-marked-alt"></i>
                            <h3>Aucune position trouvée</h3>
                            <p><?php echo $numero_carte ? "Aucune position pour le numéro de carte : " . htmlspecialchars($numero_carte) : "Aucune position enregistrée"; ?></p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($geolocations as $index => $geo): ?>
                            <div class="position-card" data-index="<?php echo $index; ?>" 
                                 data-lat="<?php echo $geo['latitude']; ?>" 
                                 data-lng="<?php echo $geo['longitude']; ?>"
                                 onclick="centerMap(<?php echo $geo['latitude']; ?>, <?php echo $geo['longitude']; ?>, <?php echo $index; ?>)">
                                <div class="position-header">
                                    <div class="position-title">
                                        <?php echo htmlspecialchars($geo['nom_prenom'] ?? 'Inconnu'); ?>
                                    </div>
                                    <div class="position-date">
                                        <?php echo date('d/m/Y', strtotime($geo['date'])); ?>
                                    </div>
                                </div>
                                <div class="position-details">
                                    <div class="detail-item">
                                        <i class="fas fa-id-card"></i>
                                        <span><?php echo htmlspecialchars($geo['utilisateur_id']); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-briefcase"></i>
                                        <span><?php echo htmlspecialchars($geo['profession'] ?? 'Non spécifié'); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-clock"></i>
                                        <span><?php echo $geo['heure']; ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <span><?php echo htmlspecialchars($geo['ville'] ?: 'Inconnue'); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
        </div>
    </div>
    
    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
            crossorigin=""></script>
    
    <!-- Leaflet Marker Cluster -->
    <script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
    
    <!-- PapaParse pour CSV -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/PapaParse/5.3.2/papaparse.min.js"></script>
    
    <script>
        // Données PHP converties en JavaScript
        const geolocations = <?php echo json_encode($geolocations, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        const cartes = <?php echo json_encode($cartes, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        
        // Variables globales
        let map;
        let markers = [];
        let markerClusters;
        let selectedMarker = null;
        let currentSearch = '<?php echo $numero_carte; ?>';
        
        // Initialisation de la carte
        function initMap() {
            // Centrer la carte sur la première position si elle existe
            let center = [14.6937, -17.4441]; // Dakar par défaut
            let zoom = 2;
            
            if (geolocations.length > 0) {
                const firstGeo = geolocations[0];
                center = [parseFloat(firstGeo.latitude), parseFloat(firstGeo.longitude)];
                zoom = 8;
            }
            
            // Créer la carte
            map = L.map('map').setView(center, zoom);
            
            // Ajouter la couche OpenStreetMap
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                maxZoom: 19
            }).addTo(map);
            
            // Créer un cluster de marqueurs
            markerClusters = L.markerClusterGroup({
                spiderfyOnMaxZoom: true,
                showCoverageOnHover: false,
                zoomToBoundsOnClick: true,
                maxClusterRadius: 50
            });
            
            // Ajouter les marqueurs
            addMarkers();
            
            // Ajouter le cluster à la carte
            map.addLayer(markerClusters);
            
            // Ajuster la carte lorsque la fenêtre est redimensionnée
            window.addEventListener('resize', function() {
                setTimeout(() => {
                    map.invalidateSize();
                }, 200);
            });
        }
        
        // Ajouter des marqueurs sur la carte
        function addMarkers() {
            markers = [];
            
            geolocations.forEach((geo, index) => {
                const lat = parseFloat(geo.latitude);
                const lng = parseFloat(geo.longitude);
                
                if (isNaN(lat) || isNaN(lng)) return;
                
                // Déterminer la couleur du marqueur en fonction de la date
                let markerColor = getComputedStyle(document.documentElement).getPropertyValue('--danger-color');
                const positionDate = new Date(geo.date + ' ' + geo.heure);
                const now = new Date();
                const diffDays = Math.floor((now - positionDate) / (1000 * 60 * 60 * 24));
                
                if (diffDays < 1) {
                    markerColor = getComputedStyle(document.documentElement).getPropertyValue('--success-color');
                } else if (diffDays < 7) {
                    markerColor = getComputedStyle(document.documentElement).getPropertyValue('--primary-color');
                }
                
                // Créer l'icône personnalisée
                const customIcon = L.divIcon({
                    html: `<div style="background-color: ${markerColor}; 
                                      width: 18px; 
                                      height: 18px; 
                                      border-radius: 50%; 
                                      border: 2px solid white;
                                      box-shadow: 0 0 5px rgba(0,0,0,0.5);
                                      cursor: pointer;"></div>`,
                    className: 'custom-marker',
                    iconSize: [18, 18]
                });
                
                // Créer le contenu du popup
                const popupContent = `
                    <div style="max-width: 280px;">
                        <h3 style="margin-top: 0; color: #2c3e50; border-bottom: 2px solid #ecf0f1; padding-bottom: 5px; font-size: 16px;">
                            <i class="fas fa-user"></i> ${escapeHtml(geo.nom_prenom || 'Inconnu')}
                        </h3>
                        <div style="font-size: 13px; margin-bottom: 10px; line-height: 1.5;">
                            <strong><i class="fas fa-id-card"></i> N° Carte:</strong> ${escapeHtml(geo.utilisateur_id)}<br>
                            <strong><i class="fas fa-briefcase"></i> Profession:</strong> ${escapeHtml(geo.profession || 'Non spécifié')}<br>
                            <strong><i class="fas fa-calendar"></i> Date:</strong> ${geo.date}<br>
                            <strong><i class="fas fa-clock"></i> Heure:</strong> ${geo.heure}<br>
                            <strong><i class="fas fa-map-marker-alt"></i> Ville:</strong> ${escapeHtml(geo.ville || 'Inconnue')}<br>
                            <strong><i class="fas fa-globe"></i> Pays:</strong> ${escapeHtml(geo.pays || 'Inconnu')}<br>
                            <strong><i class="fas fa-info-circle"></i> Observation:</strong><br>
                            <small>${escapeHtml((geo.observation || 'Aucune observation').substring(0, 100))}${geo.observation && geo.observation.length > 100 ? '...' : ''}</small>
                        </div>
                        <div style="text-align: center;">
                            <button onclick="showDetails(${index})" style="background: #3498db; color: white; border: none; padding: 6px 12px; border-radius: 5px; cursor: pointer; font-size: 13px;">
                                <i class="fas fa-eye"></i> Voir détails
                            </button>
                        </div>
                    </div>
                `;
                
                // Créer le marqueur
                const marker = L.marker([lat, lng], { icon: customIcon })
                    .bindPopup(popupContent)
                    .on('click', function() {
                        highlightPositionCard(index);
                        if (window.innerWidth < 768) {
                            toggleSidebar(false);
                        }
                    })
                    .on('popupopen', function() {
                        selectedMarker = marker;
                        highlightPositionCard(index);
                    });
                
                markers.push(marker);
                markerClusters.addLayer(marker);
                
                // Stocker l'index dans le marqueur pour référence
                marker._index = index;
            });
        }
        
        // Centrer la carte sur une position spécifique
        function centerMap(lat, lng, index) {
            map.setView([lat, lng], 13);
            
            // Ouvrir le popup du marqueur correspondant
            if (markers[index]) {
                markers[index].openPopup();
                highlightPositionCard(index);
            }
            
            // Fermer le sidebar sur mobile
            if (window.innerWidth < 768) {
                toggleSidebar(false);
            }
        }
        
        // Mettre en surbrillance la carte de position
        function highlightPositionCard(index) {
            // Retirer la classe active de toutes les cartes
            document.querySelectorAll('.position-card').forEach(card => {
                card.classList.remove('active');
            });
            
            // Ajouter la classe active à la carte correspondante
            const card = document.querySelector(`.position-card[data-index="${index}"]`);
            if (card) {
                card.classList.add('active');
                card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }
        
        // Afficher les détails complets d'une position
        function showDetails(index) {
            const geo = geolocations[index];
            const details = `
                ID Géolocalisation: ${geo.id_geoip}
                Utilisateur ID: ${geo.utilisateur_id}
                Nom: ${geo.nom_prenom || 'Inconnu'}
                Profession: ${geo.profession || 'Non spécifié'}
                Date: ${geo.date}
                Heure: ${geo.heure}
                Latitude: ${geo.latitude}
                Longitude: ${geo.longitude}
                Adresse IP: ${geo.ip || 'Non disponible'}
                Ville: ${geo.ville || 'Inconnue'}
                Pays: ${geo.pays || 'Inconnu'}
                Adresse: ${geo.adresse || 'Non disponible'}
                Observation: ${geo.observation || 'Aucune observation'}
                État: ${geo.etat_geoip}
            `;
            
            alert(details);
        }
        
        // Effacer la recherche
        function clearSearch() {
            document.getElementById('searchInput').value = '';
            document.getElementById('searchForm').submit();
        }
        
        // Basculer le sidebar sur mobile
        function toggleSidebar(show) {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            
            if (typeof show === 'undefined') {
                sidebar.classList.toggle('active');
                overlay.classList.toggle('active');
            } else {
                if (show) {
                    sidebar.classList.add('active');
                    overlay.classList.add('active');
                } else {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                }
            }
        }
        
        // Échapper les caractères HTML pour la sécurité
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Gestion de l'autocomplétion
        function setupAutocomplete() {
            const searchInput = document.getElementById('searchInput');
            const suggestions = document.getElementById('suggestions');
            const searchForm = document.getElementById('searchForm');
            
            searchInput.addEventListener('input', function() {
                const query = this.value.toLowerCase().trim();
                suggestions.innerHTML = '';
                
                if (query.length < 2) {
                    suggestions.style.display = 'none';
                    return;
                }
                
                const filtered = cartes.filter(carte => 
                    carte.numero_carte.toLowerCase().includes(query) || 
                    (carte.nom_prenom && carte.nom_prenom.toLowerCase().includes(query))
                );
                
                if (filtered.length > 0) {
                    filtered.slice(0, 8).forEach(carte => {
                        const div = document.createElement('div');
                        div.className = 'suggestion-item';
                        div.innerHTML = `
                            <span class="suggestion-numero">${escapeHtml(carte.numero_carte)}</span>
                            <span class="suggestion-nom">${escapeHtml(carte.nom_prenom || '')}</span>
                        `;
                        div.addEventListener('click', function() {
                            searchInput.value = carte.numero_carte;
                            suggestions.style.display = 'none';
                            searchForm.submit();
                        });
                        suggestions.appendChild(div);
                    });
                    suggestions.style.display = 'block';
                } else {
                    suggestions.style.display = 'none';
                }
            });
            
            // Fermer les suggestions quand on clique ailleurs
            document.addEventListener('click', function(e) {
                if (!searchInput.contains(e.target) && !suggestions.contains(e.target)) {
                    suggestions.style.display = 'none';
                }
            });
            
            // Rechercher avec Enter
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    searchForm.submit();
                }
            });
        }
        
        // Exporter les données en CSV
        function exportToCSV() {
            if (geolocations.length === 0) {
                alert('Aucune donnée à exporter');
                return;
            }
            
            // Préparer les données pour l'export
            const exportData = geolocations.map(geo => ({
                'ID Géolocalisation': geo.id_geoip,
                'Numéro Carte': geo.utilisateur_id,
                'Nom Prénom': geo.nom_prenom || '',
                'Profession': geo.profession || '',
                'Date': geo.date,
                'Heure': geo.heure,
                'Latitude': geo.latitude,
                'Longitude': geo.longitude,
                'Adresse IP': geo.ip || '',
                'Pays': geo.pays || '',
                'Ville': geo.ville || '',
                'Observation': geo.observation || '',
                'État': geo.etat_geoip
            }));
            
            // Convertir en CSV
            const csv = Papa.unparse(exportData);
            
            // Créer et télécharger le fichier
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            const filename = `geolocations_${currentSearch || 'all'}_${new Date().toISOString().split('T')[0]}.csv`;
            link.setAttribute('download', filename);
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
        
        // Initialiser la carte et l'autocomplétion au chargement
        document.addEventListener('DOMContentLoaded', function() {
            initMap();
            setupAutocomplete();
            
            // Si une recherche est active, mettre en surbrillance le premier résultat
            if (currentSearch && geolocations.length > 0) {
                setTimeout(() => {
                    centerMap(
                        parseFloat(geolocations[0].latitude), 
                        parseFloat(geolocations[0].longitude), 
                        0
                    );
                }, 1000);
            }
            
            // Fermer le sidebar par défaut sur mobile
            if (window.innerWidth < 768) {
                toggleSidebar(false);
            }
            
            // Gérer le redimensionnement de la fenêtre
            let resizeTimer;
            window.addEventListener('resize', function() {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(function() {
                    map.invalidateSize();
                    if (window.innerWidth >= 768) {
                        toggleSidebar(true);
                    }
                }, 250);
            });
            
            // Mettre à jour l'heure dans l'en-tête
            function updateTime() {
                const now = new Date();
                const timeElements = document.querySelectorAll('.user-info span:last-child');
                timeElements.forEach(el => {
                    el.innerHTML = `<i class="fas fa-clock"></i> ${now.toLocaleString('fr-FR')}`;
                });
            }
            setInterval(updateTime, 1000);
        });
    </script>
</body>
</html>
