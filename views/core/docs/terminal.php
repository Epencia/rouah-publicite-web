<?php
//session_start();
require 'database/database.php'; // $con pointe vers la base contenant la table base_acces

/*********************************
 * AUTH & DÉCONNEXION
 *********************************/
if (isset($_POST['deconnexion'])) {
    session_destroy();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}
$isLoggedIn = isset($_SESSION['utilisateur_id']);
$showLoginModal = !$isLoggedIn;
$errors = [];
$login = '';
$mdp = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_submit'])) {
    $login = trim($_POST['login'] ?? '');
    $mdp = trim($_POST['mdp'] ?? '');
    if (!$login) $errors['login'] = 'Le champ Utilisateur est obligatoire';
    if (!$mdp) $errors['mdp'] = 'Le champ Mot de passe est obligatoire';
    if (empty($errors)) {
        $req = $con->prepare('SELECT u.* FROM utilisateurs u WHERE (u.login = :login OR u.telephone = :login OR u.matricule = :login) AND u.mdp = :mdp AND u.etat = "Actif"');
        $req->bindParam(':login', $login);
        $req->bindParam(':mdp', $mdp);
        $req->execute();
        $user = $req->fetch();
        if ($user) {
            foreach ($user as $k => $v) $_SESSION[$k] = $v;
            $isLoggedIn = true;
            $showLoginModal = false;
        } else {
            $errors['general'] = 'Nom d\'utilisateur ou mot de passe incorrect';
            $showLoginModal = true;
        }
    } else {
        $showLoginModal = true;
    }
}

/*********************************
 * FONCTION DE CONNEXION À UNE BASE VIA base_acces
 *********************************/
function connectToDb($con,$code) {
    //global $con;
    $stmt = $con->prepare("SELECT * FROM base_acces WHERE code = ?");
    $stmt->execute([$code]);
    $db = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$db) return null;

    $dsn = "mysql:host={$db['hote']};dbname={$db['nom_base']};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];
    try {
        return new PDO($dsn, $db['utilisateur'], $db['mot_passe'], $options);
    } catch (Exception $e) {
        return null;
    }
}

/*********************************
 * ACTIONS SCANNER & SAUVEGARDE
 *********************************/
$scanOutput = '';
$basesAccess = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Récupérer toutes les bases définies dans base_acces
    $basesAccess = $con->query("SELECT code, nom_base FROM base_acces ORDER BY nom_base")->fetchAll(PDO::FETCH_ASSOC);

    if ($_POST['action'] === 'scan_db') {
        $scanOutput = "Scan des bases accessibles terminé :\n\n";
        foreach ($basesAccess as $dbInfo) {
            $dbCon = connectToDb($con,$dbInfo['code']);
            $nom = $dbInfo['nom_base'];
            $code = $dbInfo['code'];

            if ($dbCon) {
                try {
                    // Nombre de tables
                    $tables = $dbCon->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
                    $nbTables = count($tables);

                    // Taille totale de la base (en Mo)
                    $sizeStmt = $dbCon->query("
                        SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb 
                        FROM information_schema.TABLES 
                        WHERE table_schema = DATABASE()
                    ");
                    $totalSize = $sizeStmt->fetchColumn() ?: '0';

                    $scanOutput .= "→ Base accessible : $nom [$nbTables tables] [≈ $totalSize Mo]\n";

                    foreach ($tables as $table) {
                        // Nombre d'enregistrements
                        $count = $dbCon->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();

                        // Taille de la table
                        $sizeStmt = $dbCon->query("
                            SELECT ROUND((data_length + index_length) / 1024, 2) AS size_kb 
                            FROM information_schema.TABLES 
                            WHERE table_schema = DATABASE() AND table_name = '$table'
                        ");
                        $tableSize = $sizeStmt->fetchColumn() ?: '0';

                        $scanOutput .= "    • $table [$count enreg.] [≈ $tableSize Ko]\n";
                    }
                    $scanOutput .= "\n";
                } catch (Exception $e) {
                    $scanOutput .= "→ Base accessible : $nom [tables: OK | détails: indisponibles]\n\n";
                }
            } else {
                $scanOutput .= "→ Base INACCESSIBLE : $nom (code: $code)\n\n";
            }
        }
    }

    if ($_POST['action'] === 'download_dump' && isset($_POST['code'])) {
        $code = $_POST['code'];
        $dbCon = connectToDb($con,$code);
        if (!$dbCon) {
            $scanOutput = "Erreur : Impossible de se connecter à la base (code: $code)";
        } else {
            $stmt = $con->prepare("SELECT nom_base FROM base_acces WHERE code = ?");
            $stmt->execute([$code]);
            $dbName = $stmt->fetchColumn() ?: 'unknown';

            $tables = $dbCon->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            $dump = "-- Dump de la base $dbName (code: $code) généré le " . date('Y-m-d H:i:s') . "\n\n";

            foreach ($tables as $table) {
                $create = $dbCon->query("SHOW CREATE TABLE `$table`")->fetchColumn(1);
                $dump .= "DROP TABLE IF EXISTS `$table`;\n";
                $dump .= $create . ";\n\n";

                $rows = $dbCon->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($rows)) {
                    $dump .= "INSERT INTO `$table` VALUES \n";
                    $values = [];
                    foreach ($rows as $row) {
                        $escaped = [];
                        foreach ($row as $val) {
                            $escaped[] = $val === null ? 'NULL' : $dbCon->quote($val);
                        }
                        $values[] = '(' . implode(',', $escaped) . ')';
                    }
                    $dump .= implode(",\n", $values) . ";\n\n";
                }
            }

            header('Content-Type: application/sql');
            header('Content-Disposition: attachment; filename="' . $dbName . '_dump_' . date('Y-m-d') . '.sql"');
            echo $dump;
            exit;
        }
    }
}

// Liste des bases pour la modale (même que pour le scan)
try {
    $basesAccess = $con->query("SELECT code, nom_base FROM base_acces ORDER BY nom_base")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $basesAccess = [];
}

/*********************************
 * OUTILS & DONNÉES (inchangés)
 *********************************/
$columnsCache = [];
function getColumns(PDO $con, string $table, array &$cache): array {
    if (!isset($cache[$table])) {
        $cache[$table] = $con->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN);
    }
    return $cache[$table];
}
function sanitize(array $row): array {
    unset($row['password'], $row['token'], $row['secret'], $row['api_key']);
    return $row;
}

$users = $con->query("SELECT utilisateur_id, matricule, nom_prenom FROM utilisateurs ORDER BY nom_prenom")->fetchAll(PDO::FETCH_ASSOC);
$selected_id = $_POST['utilisateur_id'] ?? null;
$user = null;
$stats = [];
$tablesData = [];
$tables = ['annonces','articles','transactions','contacts','commandes','user_tokens','caisses','cartes','licences'];

if ($selected_id) {
    $stmt = $con->prepare("SELECT * FROM utilisateurs WHERE utilisateur_id = ?");
    $stmt->execute([$selected_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $matricule = $user['matricule'] ?? null;
        foreach ($tables as $table) {
            try {
                $cols = getColumns($con, $table, $columnsCache);
                $where = []; $params = [];
                if (in_array('utilisateur_id', $cols)) { $where[] = 'utilisateur_id = ?'; $params[] = $selected_id; }
                if ($matricule && in_array('matricule', $cols)) { $where[] = 'matricule = ?'; $params[] = $matricule; }
                if ($where) {
                    $sqlWhere = implode(' OR ', $where);
                    $countStmt = $con->prepare("SELECT COUNT(*) FROM `$table` WHERE $sqlWhere");
                    $countStmt->execute($params);
                    $stats[$table] = $countStmt->fetchColumn();
                    $dataStmt = $con->prepare("SELECT * FROM `$table` WHERE $sqlWhere LIMIT 10");
                    $dataStmt->execute($params);
                    $tablesData[$table] = array_map('sanitize', $dataStmt->fetchAll(PDO::FETCH_ASSOC));
                } else {
                    $stats[$table] = 0;
                }
            } catch (Exception $e) {
                $stats[$table] = 0;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah Contrôle | Système de Surveillance</title>
    <?php include 'config/content.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Mono:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        :root{
            --bg:#010214;--panel:#0a1a2f;--neon:#00ffea;--red:#ff3366;--muted:#94a3b8;
            --success:#39ff14;--accent:#00ff9d;--cyan:#00f5ff;--primary-color:#00ff00;
            --bg-dark:#000000;--bg-darker:#111111;--bg-light:#222222;--text-light:#cccccc;
        }
        *{box-sizing:border-box;}
        body,html{height:100%;margin:0;background:var(--bg);color:#e0f7fa;font-family:'Segoe UI',sans-serif;overflow:auto;}
        .header{background:rgba(10,26,47,0.8);backdrop-filter:blur(10px);border-bottom:1px solid rgba(0,255,234,0.1);padding:12px 20px;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;z-index:1000;}
        .logo{width:46px;height:46px;border-radius:12px;background:linear-gradient(135deg,#003366,#00ffea);display:flex;align-items:center;justify-content:center;box-shadow:0 0 20px rgba(0,255,234,0.3);}
        .main{padding:20px;}
        .panel{background:var(--panel);border:1px solid rgba(0,255,234,0.1);border-radius:12px;padding:16px;box-shadow:0 4px 20px rgba(0,0,0,0.4);}
        .neon-btn{background:linear-gradient(90deg,var(--neon),#00aaff);color:#000;font-weight:bold;border:none;border-radius:6px;}
        .neon-btn:hover{box-shadow:0 0 20px rgba(0,255,234,0.6);}
        #radar-container {
        position: relative;
        width: 100%;
        height: 280px;
        background:
            radial-gradient(circle at center, rgba(10, 26, 47, 0.9) 0%, rgba(0, 0, 0, 0.95) 70%),
            repeating-linear-gradient(0deg, transparent 0px, transparent 1px, rgba(0, 255, 157, 0.03) 2px, transparent 3px);
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid rgba(0, 255, 157, 0.3);
        box-shadow:
            inset 0 0 50px rgba(0,255,234,0.3)
            0 0 30px rgba(0,255,234,0.3);
    }
    #radarCanvas {
        width: 100%;
        height: 100%;
        image-rendering: crisp-edges;
        filter:
            drop-shadow(0 0 10px #00ff9d)
            drop-shadow(0 0 20px rgba(0, 255, 157, 0.3));
    }        .rouah-console-container{height:490px;display:flex;flex-direction:column;background:var(--bg-dark);border-radius:6px;overflow:hidden;border:1px solid rgba(0,255,234,0.3);}
        .rouah-log-container{flex:1;overflow-y:auto;padding:15px;background-color:var(--bg-dark);font-family:'Roboto Mono',monospace;}
        .rouah-log-line{margin-bottom:5px;line-height:1;font-size:0.9rem;white-space:pre-wrap;word-break:break-word;color:var(--text-light);cursor:pointer;}
        .rouah-log-line:hover{background:rgba(0,255,234,0.05);}
        .rouah-command-log{color:var(--primary-color);font-weight:bold;}
        .rouah-success-log{color:var(--success);}
        .rouah-input-container{background-color:var(--bg-darker);border-top:1px solid var(--bg-light);padding:10px 15px;display:flex;align-items:center;}
        .rouah-prompt{color:var(--primary-color);font-weight:bold;margin-right:10px;font-size:1rem;font-family:'Roboto Mono',monospace;}
        .rouah-command-input{flex:1;background-color:var(--bg-darker);border:1px solid #333333;border-radius:4px;color:var(--primary-color);padding:8px 12px;font-family:'Roboto Mono',monospace;font-size:0.9rem;}
        .rouah-command-input:focus{outline:none;border-color:var(--primary-color);box-shadow:0 0 0 1px rgba(0,255,0,0.25);}
        .rouah-send-button{color:var(--primary-color);margin-left:10px;cursor:pointer;padding:5px 10px;}
        .rouah-send-button:hover{color:#ffffff;}
        .stat-item{padding:6px;background:rgba(0,0,0,0.3);border-radius:6px;border:1px solid rgba(0,255,234,0.2);text-align:center;}
        .stat-value{color:var(--neon);font-size:1rem;font-weight:bold;}
        .stat-label{font-size:0.7rem;color:var(--muted);}
        footer{padding:12px;text-align:center;font-size:0.8rem;color:var(--muted);background:rgba(0,0,0,0.3);}
        .login-modal{background:rgba(5,5,5,0.98);z-index:9999;position:fixed;top:0;left:0;width:100%;height:100%;display:flex;align-items:center;justify-content:center;}
        .modal-content2{background:var(--panel);border:2px solid var(--cyan);box-shadow:0 0 30px rgba(0,255,234,0.1);color:#e0f7fa;border-radius:8px;overflow:hidden;width:90%;max-width:400px;}
        .modal-header2{border-bottom:1px solid rgba(0,255,234,0.1);background:var(--bg);padding:16px;}
        .modal-body{padding:2rem;}
        .login-logo{text-align:center;margin-bottom:2rem;}
        .login-logo h2{color:var(--cyan);font-family:'Segoe UI',sans-serif;text-shadow:0 0 10px rgba(57,255,20,0.5);margin-bottom:0.5rem;}
        .form-control-login{background:var(--panel);border:1px solid var(--cyan);color:#e0f7fa;padding:12px 15px;margin-bottom:1rem;font-family:'Consolas',monospace;width:100%;box-sizing:border-box;border-radius:4px;}
        .form-control-login:focus{outline:none;box-shadow:0 0 10px rgba(0,234,255,0.5);background:var(--bg);border-color:var(--accent);}
        .btn-login{background:transparent;border:1px solid var(--cyan);color:var(--cyan);padding:12px;width:100%;font-size:1.1rem;transition:all 0.3s ease;cursor:pointer;border-radius:4px;font-family:'Segoe UI',sans-serif;}
        .btn-login:hover{background:rgba(0,255,76,0.1);box-shadow:0 0 15px rgba(0,255,76,0.5);}
        .terminal-modal .modal-content{background:var(--bg-dark);border:1px solid var(--muted);}
        .terminal-modal .modal-header{background:var(--bg-darker);border-bottom:1px solid var(--bg-light);color:var(--primary-color);}
        .terminal-modal .modal-body{padding:15px;font-family:'Roboto Mono',monospace;font-size:0.9rem;color:var(--text-light);}
        .terminal-table{width:100%;border-collapse:collapse;}
        .terminal-table td{padding:6px 10px;border-bottom:1px solid rgba(0,255,234,0.1);}
        .terminal-prop{color:var(--cyan);}
        .terminal-val{color:#ffffff;}
        .incident-avatar{width:70px;height:70px;border-radius:50%;border:2px solid var(--neon);object-fit:cover;}
    </style>
</head>
<body>
<!-- Modal de Connexion -->
<?php if (!$isLoggedIn): ?>
<div class="login-modal">
    <div class="modal-content2">
        <div class="modal-header2">
            <h5 class="modal-title" style="text-align:center;color:var(--cyan);font-family:'Segoe UI',sans-serif;">
                <i class="fas fa-user-shield"></i> ACCÈS SÉCURISÉ
            </h5>
        </div>
        <div class="modal-body">
            <div class="login-logo">
                <h2>Rouah Contrôle</h2>
                <p style="color:white">Système de Surveillance Avancée</p>
            </div>
            <?php if (isset($errors['general'])): ?>
                <div style="background:rgba(255,0,0,0.1);border:1px solid var(--red);padding:10px;margin-bottom:1rem;color:#ff4a4a;border-radius:4px">
                    <i class="fas fa-exclamation-triangle"></i> <?= $errors['general'] ?>
                </div>
            <?php endif; ?>
            <form method="POST">
                <div class="mb-3">
                    <label style="color:var(--cyan)">Identifiant</label>
                    <input type="text" name="login" class="form-control-login" value="<?= htmlspecialchars($login) ?>" placeholder="Votre identifiant" required autofocus>
                </div>
                <div class="mb-3">
                    <label style="color:var(--cyan)">Mot de passe</label>
                    <input type="password" name="mdp" class="form-control-login" placeholder="Votre mot de passe" required>
                </div>
                <button type="submit" name="login_submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> SE CONNECTER
                </button>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($isLoggedIn): ?>
<div class="header">
    <div class="d-flex align-items-center gap-3">
        <div class="logo"><i class="fas fa-shield-halved fa-xl" style="color:white"></i></div>
        <div>
            <div style="font-weight:800;font-size:1.4rem;">Rouah Contrôle</div>
            <div style="font-size:0.8rem;opacity:0.8;">
                Connecté : <?= htmlspecialchars($_SESSION['nom_prenom'] ?? 'Opérateur') ?>
                | <span id="clock"><?= date('H:i:s') ?></span>
            </div>
        </div>
    </div>
    <div>
        <form method="POST" class="d-inline">
            <button name="deconnexion" class="btn btn-sm btn-outline-danger">
                <i class="fas fa-sign-out-alt"></i> Déconnexion
            </button>
        </form>
    </div>
</div>

<div class="main container-fluid">
    <div class="row g-4">
        <!-- LEFT COLUMN -->
        <div class="col-lg-4">
            <div class="panel text-center">
                <h5><i class="fas fa-satellite-dish"></i> Radar de Surveillance</h5>
                <div id="radarContainer">
                    <div id="radar-container">
                        <canvas id="radarCanvas"></canvas>
                    </div>
                </div>
                <form method="POST" class="mt-3">
                    <div class="input-group">
                        <input type="text" name="utilisateur_id" class="form-control bg-dark text-light" placeholder="ID utilisateur" list="userList" required>
                        <datalist id="userList">
                            <?php foreach ($users as $u): ?>
                                <option value="<?= $u['utilisateur_id'] ?>"><?= htmlspecialchars($u['nom_prenom']) ?></option>
                            <?php endforeach; ?>
                        </datalist>
                        <button type="submit" class="btn btn-outline-info"><i class="fas fa-qrcode"></i></button>
                    </div>
                </form>
            </div>

            <!-- Panneau de contrôle -->
            <div class="panel mt-4">
                <h6><i class="fas fa-bolt"></i> Panneau de Contrôle</h6>
                <div class="row mt-3 g-2">
                    <div class="col-6">
                        <button type="button" class="btn btn-outline-warning w-100" data-bs-toggle="modal" data-bs-target="#backupModal">
                            <i class="fas fa-database"></i> Sauvegarder DB
                        </button>
                    </div>
                    <div class="col-6">
                        <form method="POST" class="d-inline w-100">
                            <input type="hidden" name="action" value="scan_db">
                            <button type="submit" class="btn btn-outline-success w-100">
                                <i class="fas fa-play-circle"></i> Scanner DB
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- CENTER COLUMN - Terminal -->
        <div class="col-lg-5">
            <div class="panel">
                <h6><i class="fas fa-terminal"></i> Terminal</h6>
                <div class="rouah-console-container">
                    <div class="rouah-log-container" id="rouahLogContainer">
                        <div class="rouah-log-line">🚀 Terminal prêt - Sélectionnez un utilisateur</div>
                        <?php if ($scanOutput): ?>
                            <div class="rouah-log-line rouah-success-log">Résultats du scan :</div>
                            <?php foreach (explode("\n", $scanOutput) as $line): if(trim($line)): ?>
                                <div class="rouah-log-line"><?= htmlspecialchars($line) ?></div>
                            <?php endif; endforeach; ?>
                        <?php endif; ?>
                        <?php if ($user): ?>
                            <div class="rouah-log-line rouah-success-log">✅ Cible chargée : <?= htmlspecialchars($user['nom_prenom']) ?></div>
                            <?php foreach ($tablesData as $table => $rows): ?>
                                <?php if (!empty($rows)): ?>
                                    <div class="rouah-log-line">📋 <?= strtoupper($table) ?> : <?= count($rows) ?> enregistrement(s)</div>
                                    <?php foreach ($rows as $i => $row): ?>
                                        <div class="rouah-log-line" onclick="showDetails(<?= htmlspecialchars(json_encode($row), ENT_QUOTES) ?>)">
                                            → [Détails] Enregistrement <?= $i + 1 ?>
                                        </div>
                                    <?php endforeach ?>
                                <?php endif ?>
                            <?php endforeach ?>
                        <?php endif ?>
                    </div>
                    <div class="rouah-input-container">
                        <span class="rouah-prompt">$</span>
                        <input type="text" class="rouah-command-input" id="commandInput" placeholder="help | clear">
                        <div class="rouah-send-button">
                            <i class="fas fa-paper-plane"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN -->
        <div class="col-lg-3">
            <!-- Profil Utilisateur -->
            <div class="panel text-center mb-4">
                <?php if (!$user): ?>
                <h5><i class="fas fa-user-shield"></i> <?php echo htmlspecialchars($_SESSION['nom_prenom'] ?? 'Utilisateur'); ?></h5>
                <?php if (!empty($_SESSION['photo'])): ?>
                  <img src="data:<?php echo $_SESSION['type']; ?>;base64,<?php echo base64_encode($_SESSION['photo']); ?>"
                       class="incident-avatar mb-3" width="100" style="border:3px solid var(--neon);">
                <?php else: ?>
                  <div class="incident-avatar mb-3 mx-auto d-flex align-items-center justify-content-center"
                       style="width:70px;height:70px;border:3px solid var(--neon);background:var(--panel);">
                    <i class="fas fa-user fa-3x" style="color:var(--neon);"></i>
                  </div>
                <?php endif; ?>
                <p class="mb-1"><strong>Rôle :</strong> <?php echo htmlspecialchars($_SESSION['role'] ?? 'N/A'); ?></p>
                <p class="mb-1"><strong>Matricule :</strong> <?php echo htmlspecialchars($_SESSION['matricule'] ?? 'N/A'); ?></p>
                <p class="mb-3"><strong>Téléphone :</strong> <?php echo htmlspecialchars($_SESSION['telephone'] ?? 'N/A'); ?></p>
                <?php else: ?>
                <h5><i class="fas fa-user-shield"></i> <?php echo htmlspecialchars($user['nom_prenom'] ?? 'Utilisateur'); ?></h5>
                <?php if (!empty($user['photo'])): ?>
                  <img src="data:<?php echo $user['type']; ?>;base64,<?php echo base64_encode($user['photo']); ?>"
                       class="incident-avatar mb-3" width="100" style="border:3px solid var(--neon);">
                <?php else: ?>
                  <div class="incident-avatar mb-3 mx-auto d-flex align-items-center justify-content-center"
                       style="width:70px;height:70px;border:3px solid var(--neon);background:var(--panel);">
                    <i class="fas fa-user fa-2x" style="color:var(--neon);"></i>
                  </div>
                <?php endif; ?>
                <p class="mb-1"><strong>Rôle :</strong> <?php echo htmlspecialchars($user['role'] ?? 'N/A'); ?></p>
                <p class="mb-1"><strong>Matricule :</strong> <?php echo htmlspecialchars($user['matricule'] ?? 'N/A'); ?></p>
                <p class="mb-3"><strong>Téléphone :</strong> <?php echo htmlspecialchars($user['telephone'] ?? 'N/A'); ?></p>
                <?php endif ?>
            </div>
            <div class="panel">
                <h6><i class="fas fa-chart-bar"></i> Statistiques</h6>
                <div class="row text-center mt-3">
                    <?php foreach ($tables as $t): ?>
                        <div class="col-4 mb-3">
                            <div class="stat-item">
                                <div class="stat-value"><?= $stats[$t] ?? 0 ?></div>
                                <div class="stat-label"><?= $t ?></div>
                            </div>
                        </div>
                    <?php endforeach ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Sauvegarde DB -->
<div class="modal fade terminal-modal" id="backupModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 style="text-align:center;color:white;font-family:'Segoe UI',sans-serif;" class="modal-title"><i class="fas fa-download"></i> Sauvegarde des Bases</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?php if (empty($basesAccess)): ?>
                    <p class="text-center text-muted">Aucune base définie dans la table base_acces.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="terminal-table table-dark table-striped">
                            <thead>
                                <tr>
                                    <th style="width: 20%;">Bases</th>
                                    <th style="width: 65%;">Tables</th>
                                    <th style="width: 15%; text-align:center;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($basesAccess as $db): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($db['nom_base']) ?></strong>
                                        </td>
                                       <td>
    <?php
    $dbCon = connectToDb($con,$db['code']);
    $tablesList = [];
    if ($dbCon) {
        try {
            $tablesList = $dbCon->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        } catch (Exception $e) {}
    }
    if (!empty($tablesList)):
    ?>
        <div style="display: flex; flex-wrap: wrap; gap: 5px;">
            <?php foreach ($tablesList as $table): ?>
                <span style="background: rgba(0, 255, 157, 0.1); padding: 2px 6px; border-radius: 3px; font-size: 0.8rem; border: 1px solid rgba(0, 255, 157, 0.2);">
                    <?= htmlspecialchars($table) ?>
                </span>
            <?php endforeach; ?>
        </div>
        <small class="text-success"><?= count($tablesList) ?> table(s)</small>
    <?php else: ?>
        <span class="text-danger"><?= $dbCon ? 'Aucune table' : 'Inaccessible' ?></span>
    <?php endif; ?>
</td>
                                        <td class="text-center">
                                            <?php if ($dbCon): ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="download_dump">
                                                    <input type="hidden" name="code" value="<?= htmlspecialchars($db['code']) ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-success">
                                                        <i class="fas fa-download"></i> Télécharge
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-secondary" disabled>
                                                    <i class="fas fa-lock"></i> Inaccessible
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Détails -->
<div class="modal fade terminal-modal" id="detailModal">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 style="text-align:center;color:white;font-family:'Segoe UI',sans-serif;" class="modal-title">Détails Enregistrement</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="terminal-table">
                    <tbody id="detailContent"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<footer>© Rouah Contrôle — Système de Surveillance Avancée</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Horloge
setInterval(() => document.getElementById('clock').textContent = new Date().toLocaleTimeString('fr-FR', {hour12: false}), 1000);

// Terminal
const logContainer = document.getElementById('rouahLogContainer');
const input = document.getElementById('commandInput');
input.addEventListener('keydown', e => {
    if (e.key === 'Enter') {
        const cmd = input.value.trim();
        if (cmd) {
            addLog(`$ ${cmd}`, 'rouah-command-log');
            if (cmd === 'clear') logContainer.innerHTML = '<div class="rouah-log-line">Terminal réinitialisé</div>';
            else if (cmd === 'help') addLog('Commandes : clear, help');
            else addLog('Commande inconnue');
            input.value = '';
        }
    }
});

function addLog(text, className = '') {
    const line = document.createElement('div');
    line.className = 'rouah-log-line ' + className;
    line.textContent = text;
    logContainer.appendChild(line);
    logContainer.scrollTop = logContainer.scrollHeight;
}

// Modal détails
function showDetails(record) {
    const tbody = document.getElementById('detailContent');
    tbody.innerHTML = '';
    for (const [key, value] of Object.entries(record)) {
        const tr = document.createElement('tr');
        tr.innerHTML = `<td class="terminal-prop">${key}</td><td class="terminal-val">${value ?? 'NULL'}</td>`;
        tbody.appendChild(tr);
    }
    new bootstrap.Modal(document.getElementById('detailModal')).show();
}

// Radar
const canvas = document.getElementById('radarCanvas');
const ctx = canvas.getContext('2d');
let angle = 0;

function resizeCanvas() {
    canvas.width = canvas.offsetWidth;
    canvas.height = canvas.offsetHeight;
}

function drawRadar() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    const cx = canvas.width / 2;
    const cy = canvas.height / 2;
    const maxR = Math.min(cx, cy) - 20;

    ctx.strokeStyle = 'rgba(0, 255, 157, 0.3)';
    ctx.lineWidth = 1;
    ctx.beginPath();
    ctx.moveTo(cx - maxR, cy);
    ctx.lineTo(cx + maxR, cy);
    ctx.moveTo(cx, cy - maxR);
    ctx.lineTo(cx, cy + maxR);
    ctx.stroke();

    ctx.strokeStyle = 'rgba(0, 255, 157, 0.2)';
    for (let i = 1; i <= 4; i++) {
        ctx.beginPath();
        ctx.arc(cx, cy, maxR * i / 4, 0, Math.PI * 2);
        ctx.stroke();
    }

    ctx.strokeStyle = 'rgba(0, 255, 157, 0.8)';
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.moveTo(cx, cy);
    ctx.lineTo(cx + Math.cos(angle) * maxR, cy + Math.sin(angle) * maxR);
    ctx.stroke();

    const grad = ctx.createRadialGradient(cx, cy, 0, cx, cy, maxR);
    grad.addColorStop(0, 'rgba(0, 255, 157, 0.1)');
    grad.addColorStop(1, 'rgba(0, 255, 157, 0)');
    ctx.fillStyle = grad;
    ctx.beginPath();
    ctx.moveTo(cx, cy);
    ctx.arc(cx, cy, maxR, angle - 0.3, angle + 0.3);
    ctx.closePath();
    ctx.fill();

    angle += 0.02;
    requestAnimationFrame(drawRadar);
}

resizeCanvas();
window.addEventListener('resize', resizeCanvas);
drawRadar();
</script>
<?php endif; ?>
</body>
</html>