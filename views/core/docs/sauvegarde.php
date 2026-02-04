<?php
// sauvegarde.php - Interface de sauvegarde des bases de données
//session_start();

// Vérification de l'authentification
if (!isset($_SESSION['utilisateur_id'])) {
    header('HTTP/1.1 403 Forbidden');
    exit('Accès non autorisé');
}

// Connexion à la base principale
require 'database/database.php';


// Récupérer toutes les bases configurées
$allDatabases = [];
try {
    $basesStmt = $con->query("SELECT * FROM base_acces");
    $allDatabases = $basesStmt->fetchAll();
} catch (Exception $e) {
    $error = "Erreur lors de la récupération des bases: " . $e->getMessage();
}

// Récupérer les tables pour chaque base
$database_tables = [];
$failedDatabases = [];

foreach ($allDatabases as $db) {
    try {
        $dsn = "mysql:host={$db['hote']};dbname={$db['nom_base']};charset=utf8mb4";
        $pdo = new PDO($dsn, $db['utilisateur'], $db['mot_passe'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
        
        $tablesStmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
        $tables = $tablesStmt->fetchAll(PDO::FETCH_COLUMN);
        $database_tables[$db['nom_base']] = $tables;
        
        $pdo = null;
    } catch (PDOException $e) {
        $database_tables[$db['nom_base']] = [];
        $failedDatabases[] = $db['nom_base'];
    }
}

// Fonction de sauvegarde d'une table
function backup_table($pdo, $table) {
    $return = "-- --------------------------------------------------------\n\n";
    $return .= "--\n-- Structure de la table `$table`\n--\n\n";
    $return .= "DROP TABLE IF EXISTS `$table`;\n";

    try {
        $stmt = $pdo->query("SHOW CREATE TABLE `$table`");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $return .= $row['Create Table'] . ";\n\n";

        $return .= "--\n-- Contenu de la table `$table`\n--\n\n";
        $stmt = $pdo->query("SELECT * FROM `$table`");
        $count = 0;
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $return .= "INSERT INTO `$table` VALUES (";
            $values = [];
            foreach ($row as $value) {
                if ($value === null) {
                    $values[] = 'NULL';
                } elseif (is_numeric($value)) {
                    $values[] = $value;
                } else {
                    $values[] = "'" . str_replace("'", "''", $value) . "'";
                }
            }
            $return .= implode(', ', $values) . ");\n";
            $count++;
        }
        $return .= "-- Total: {$count} enregistrements\n\n";
    } catch (Exception $e) {
        $return .= "-- ERREUR : Impossible de sauvegarder la table $table\n";
        $return .= "-- " . $e->getMessage() . "\n\n";
    }
    
    return $return;
}

// Fonction de sauvegarde d'une base complète
function backup_database($pdo, $database_name) {
    $sql_content = "-- phpMyAdmin SQL Dump\n";
    $sql_content .= "-- version 5.2.1\n";
    $sql_content .= "-- https://www.phpmyadmin.net/\n";
    $sql_content .= "--\n";
    $sql_content .= "-- Hôte : " . $_SERVER['HTTP_HOST'] . "\n";
    $sql_content .= "-- Généré le : " . date('D d M Y à H:i:s') . "\n";
    $sql_content .= "-- Version du serveur : " . $pdo->query('SELECT VERSION()')->fetchColumn() . "\n";
    $sql_content .= "-- Version de PHP : " . phpversion() . "\n\n";
    $sql_content .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
    $sql_content .= "START TRANSACTION;\n";
    $sql_content .= "SET time_zone = \"+00:00\";\n\n";
    
    $sql_content .= "/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;\n";
    $sql_content .= "/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;\n";
    $sql_content .= "/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;\n";
    $sql_content .= "/*!40101 SET NAMES utf8mb4 */;\n\n";
    
    $sql_content .= "--\n";
    $sql_content .= "-- Base de données : `$database_name`\n";
    $sql_content .= "--\n\n";
    
    $sql_content .= "CREATE DATABASE IF NOT EXISTS `$database_name`;\n";
    $sql_content .= "USE `$database_name`;\n\n";
    
    // Récupérer toutes les tables de cette base
    $tablesStmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
    $tables = $tablesStmt->fetchAll(PDO::FETCH_COLUMN);
    
    $total_tables = 0;
    foreach ($tables as $table) {
        $sql_content .= backup_table($pdo, $table);
        $total_tables++;
    }
    
    $sql_content .= "--\n";
    $sql_content .= "-- Résumé de la sauvegarde\n";
    $sql_content .= "-- Base de données : $database_name\n";
    $sql_content .= "-- Tables totales : $total_tables\n";
    $sql_content .= "-- Généré le : " . date('Y-m-d H:i:s') . "\n";
    $sql_content .= "--\n\n";
    
    $sql_content .= "COMMIT;\n\n";
    $sql_content .= "/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;\n";
    $sql_content .= "/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;\n";
    $sql_content .= "/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;\n";
    
    return $sql_content;
}

// Gestion du téléchargement d'une base spécifique
if (isset($_POST['download_database'])) {
    $database_name = $_POST['database_name'] ?? '';
    $db_config = null;
    
    foreach ($allDatabases as $db) {
        if ($db['nom_base'] === $database_name) {
            $db_config = $db;
            break;
        }
    }
    
    if ($db_config) {
        try {
            $dsn = "mysql:host={$db_config['hote']};dbname={$db_config['nom_base']};charset=utf8mb4";
            $pdo = new PDO($dsn, $db_config['utilisateur'], $db_config['mot_passe'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            
            $sql_content = backup_database($pdo, $database_name);
            
            header('Content-Type: application/sql');
            header('Content-Disposition: attachment; filename="' . $database_name . '_backup_' . date('Y-m-d_H-i-s') . '.sql"');
            echo $sql_content;
            exit;
            
        } catch (PDOException $e) {
            $error = "Erreur lors de la sauvegarde de la base $database_name: " . $e->getMessage();
        }
    }
}

// Gestion du téléchargement d'une table spécifique
if (isset($_POST['download_table'])) {
    $database_name = $_POST['database_name'] ?? '';
    $table_name = $_POST['table_name'] ?? '';
    $db_config = null;
    
    foreach ($allDatabases as $db) {
        if ($db['nom_base'] === $database_name) {
            $db_config = $db;
            break;
        }
    }
    
    if ($db_config) {
        try {
            $dsn = "mysql:host={$db_config['hote']};dbname={$db_config['nom_base']};charset=utf8mb4";
            $pdo = new PDO($dsn, $db_config['utilisateur'], $db_config['mot_passe'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            
            $sql_content = "-- phpMyAdmin SQL Dump\n";
            $sql_content .= "-- version 5.2.1\n";
            $sql_content .= "-- https://www.phpmyadmin.net/\n";
            $sql_content .= "--\n";
            $sql_content .= "-- Hôte : " . $_SERVER['HTTP_HOST'] . "\n";
            $sql_content .= "-- Généré le : " . date('D d M Y à H:i:s') . "\n";
            $sql_content .= "-- Base de données : $database_name\n";
            $sql_content .= "-- Table : $table_name\n\n";
            
            $sql_content .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
            $sql_content .= "START TRANSACTION;\n";
            $sql_content .= "SET time_zone = \"+00:00\";\n\n";
            
            $sql_content .= backup_table($pdo, $table_name);
            
            $sql_content .= "COMMIT;\n";
            
            header('Content-Type: application/sql');
            header('Content-Disposition: attachment; filename="' . $database_name . '_' . $table_name . '_backup_' . date('Y-m-d_H-i-s') . '.sql"');
            echo $sql_content;
            exit;
            
        } catch (PDOException $e) {
            $error = "Erreur lors de la sauvegarde de la table $table_name: " . $e->getMessage();
        }
    }
}

// Gestion du téléchargement de TOUTES les bases de données
if (isset($_POST['download_all_databases'])) {
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="all_databases_backup_' . date('Y-m-d_H-i-s') . '.sql"');
    
    // En-tête phpMyAdmin
    $sql_content = "-- phpMyAdmin SQL Dump\n";
    $sql_content .= "-- version 5.2.1\n";
    $sql_content .= "-- https://www.phpmyadmin.net/\n";
    $sql_content .= "--\n";
    $sql_content .= "-- Hôte : " . $_SERVER['HTTP_HOST'] . "\n";
    $sql_content .= "-- Généré le : " . date('D d M Y à H:i:s') . "\n";
    $sql_content .= "-- Version du serveur : " . $con->query('SELECT VERSION()')->fetchColumn() . "\n";
    $sql_content .= "-- Version de PHP : " . phpversion() . "\n\n";
    $sql_content .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
    $sql_content .= "START TRANSACTION;\n";
    $sql_content .= "SET time_zone = \"+00:00\";\n\n";
    
    $sql_content .= "/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;\n";
    $sql_content .= "/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;\n";
    $sql_content .= "/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;\n";
    $sql_content .= "/*!40101 SET NAMES utf8mb4 */;\n\n";
    
    $total_tables = 0;
    $total_databases = 0;
    
    foreach ($allDatabases as $db) {
        try {
            $dsn = "mysql:host={$db['hote']};dbname={$db['nom_base']};charset=utf8mb4";
            $pdo = new PDO($dsn, $db['utilisateur'], $db['mot_passe'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            
            $sql_content .= "--\n";
            $sql_content .= "-- Base de données : `{$db['nom_base']}`\n";
            $sql_content .= "-- Hôte : {$db['hote']}\n";
            $sql_content .= "-- Utilisateur : {$db['utilisateur']}\n";
            $sql_content .= "--\n\n";
            
            $sql_content .= "CREATE DATABASE IF NOT EXISTS `{$db['nom_base']}`;\n";
            $sql_content .= "USE `{$db['nom_base']}`;\n\n";
            
            // Récupérer toutes les tables de cette base
            $tablesStmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
            $tables = $tablesStmt->fetchAll(PDO::FETCH_COLUMN);
            
            foreach ($tables as $table) {
                $sql_content .= backup_table($pdo, $table);
                $total_tables++;
            }
            
            $total_databases++;
            $pdo = null;
            
        } catch (PDOException $e) {
            $sql_content .= "-- ERREUR : Impossible de se connecter à la base {$db['nom_base']}\n";
            $sql_content .= "-- " . $e->getMessage() . "\n\n";
            continue;
        }
    }
    
    $sql_content .= "--\n";
    $sql_content .= "-- Résumé de la sauvegarde\n";
    $sql_content .= "-- Bases de données : {$total_databases}\n";
    $sql_content .= "-- Tables totales : {$total_tables}\n";
    $sql_content .= "-- Généré le : " . date('Y-m-d H:i:s') . "\n";
    $sql_content .= "--\n\n";
    
    $sql_content .= "COMMIT;\n\n";
    $sql_content .= "/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;\n";
    $sql_content .= "/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;\n";
    $sql_content .= "/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;\n";
    
    echo $sql_content;
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | Backup</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700&family=Roboto+Mono:wght@400;700&display=swap" rel="stylesheet">
    <?php include 'config/content.php'; ?>
    <style>
        :root {
            --bg-dark: #0a0a0a;
            --bg-darker: #050505;
            --bg-card: #111;
            --text: #f0f6fc;
            --green: #39ff14;
            --cyan: #00f5ff;
            --panel: #161b22;
            --border: #30363d;
            --red: #ff4757;
        }
        
        body {
            background: var(--bg-dark);
            color: var(--text);
            font-family: 'Consolas', 'Courier New', monospace;
            margin: 0;
            }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
.header { text-align:center; padding:30px 20px; position:relative; }
.header::before { content:""; position:absolute; top:0; left:0; right:0; height:3px; background: linear-gradient(90deg, transparent, var(--green), transparent); }
h1 { font-family:'Orbitron',sans-serif; font-size:2.4em; color:var(--green); text-shadow:0 0 10px rgba(57,255,20,0.5); letter-spacing:3px; }
.subtitle { color:var(--cyan); margin-top:8px; font-size:0.9em; opacity:0.8; }

/* Heure */
.system-time {
    background: var(--bg-card);
    border: 1px solid var(--primary);
    padding: 10px 15px;
    font-size: 18px;
    z-index: 1050;
    box-shadow: 0 0 10px rgba(0, 234, 255, 0.3);
}        
        .database-list {
            margin-bottom: 30px;
        }
        
        .database-item {
            margin-bottom: 15px;
            border: 1px solid var(--border);
            border-radius: 8px;
            overflow: hidden;
        }
        
        .database-header {
            background: rgba(0, 245, 255, 0.1);
            padding: 12px 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
        }
        
        .tables-container {
            background: var(--bg-darker);
            padding: 15px;
        }
        
        .tables-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 8px;
        }
        
        .table-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px;
            background: var(--panel);
            border-radius: 4px;
            border: 1px solid var(--border);
        }
        
        .btn-save {
            background: var(--green);
            color: black;
            border: none;
            padding: 12px 24px;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            font-family: 'Consolas', monospace;
            font-size: 1.1em;
        }
        
        .btn-save:hover {
            background: #39ff14dd;
            transform: scale(1.05);
            box-shadow: 0 0 15px rgba(57, 255, 20, 0.6);
        }
        
        .btn-save-small {
            background: var(--cyan);
            color: black;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            font-family: 'Consolas', monospace;
            font-size: 0.8em;
        }
        
        .btn-save-small:hover {
            background: #00f5ffdd;
            transform: scale(1.05);
            box-shadow: 0 0 10px rgba(0, 245, 255, 0.6);
        }
        
        .btn-save-table {
            background: var(--green);
            color: black;
            border: none;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 0.7em;
            cursor: pointer;
        }
        
        .btn-save-table:hover {
            background: #39ff14dd;
        }
        
        .status-indicator {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            margin-right: 5px;
        }
        
        .status-connected { background: var(--green); }
        .status-failed { background: var(--red); }
        
        .download-all {
            text-align: center;
            margin-top: 30px;
            padding: 20px;
            background: var(--bg-card);
            border: 1px solid var(--green);
            border-radius: 8px;
        }
    </style>
</head>
<body>

	<div class="header">
    <h1>ROUAH BACKUP</h1>
    <div class="subtitle">Système de Surveillance des Bases de Données <div  id="system-time">--:--:--</div></div>
</div>

    <div class="container">
        

        <?php if (isset($error)): ?>
            <div style="background: rgba(255,71,87,0.1); border: 1px solid var(--red); padding: 15px; border-radius: 6px; margin-bottom: 20px;">
                <strong style="color: var(--red);">❌ Erreur:</strong> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="database-list">
            <h3 style="color: var(--cyan); margin-bottom: 20px;">📊 Bases de données configurées</h3>
            
            <?php if (empty($allDatabases)): ?>
                <div style="text-align: center; padding: 40px; color: var(--red);">
                    ❌ Aucune base de données configurée
                </div>
            <?php else: ?>
                <?php foreach ($allDatabases as $db): ?>
                <div class="database-item">
                    <div class="database-header" onclick="toggleTables('<?= $db['nom_base'] ?>')">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <span class="status-indicator <?= in_array($db['nom_base'], $failedDatabases) ? 'status-failed' : 'status-connected' ?>"></span>
                            <span style="color: var(--cyan); font-weight: bold;"><?= htmlspecialchars($db['nom_base']) ?></span>
                            <span style="color: var(--text); font-size: 0.9em;"><?= htmlspecialchars($db['hote']) ?></span>
                            <?php if (in_array($db['nom_base'], $failedDatabases)): ?>
                                <span style="color: var(--red); font-size: 0.8em;">❌ Échec connexion</span>
                            <?php else: ?>
                                <span style="color: var(--green); font-size: 0.8em;">✅ Connecté</span>
                            <?php endif; ?>
                        </div>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <?php if (!in_array($db['nom_base'], $failedDatabases)): ?>
                            <form method="POST" style="margin: 0;">
                                <input type="hidden" name="database_name" value="<?= htmlspecialchars($db['nom_base']) ?>">
                                <button type="submit" name="download_database" class="btn-save-small" onclick="event.stopPropagation()">
                                    <i class="fas fa-download"></i> Télécharger la base
                                </button>
                            </form>
                            <?php endif; ?>
                            <i class="fas fa-chevron-down" id="icon-<?= $db['nom_base'] ?>" style="transition: transform 0.3s;"></i>
                        </div>
                    </div>
                    
                    <!-- Section tables (cachée par défaut) -->
                    <div id="tables-<?= $db['nom_base'] ?>" class="tables-container" style="display: none;">
                        <?php if (!in_array($db['nom_base'], $failedDatabases) && !empty($database_tables[$db['nom_base']])): ?>
                            <div style="margin-bottom: 10px;">
                                <strong style="color: var(--cyan); font-size: 0.9em;">📋 Tables de <?= htmlspecialchars($db['nom_base']) ?>:</strong>
                            </div>
                            <div class="tables-grid">
                                <?php foreach ($database_tables[$db['nom_base']] as $table): ?>
                                <div class="table-item">
                                    <span style="color: var(--green); font-family: 'Consolas', monospace; font-size: 0.8em;"><?= htmlspecialchars($table) ?></span>
                                    <form method="POST" style="margin: 0;">
                                        <input type="hidden" name="database_name" value="<?= htmlspecialchars($db['nom_base']) ?>">
                                        <input type="hidden" name="table_name" value="<?= htmlspecialchars($table) ?>">
                                        <button type="submit" name="download_table" class="btn-save-table" title="Télécharger cette table" onclick="event.stopPropagation()">
                                            <i class="fas fa-download"></i> SQL
                                        </button>
                                    </form>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div style="color: var(--red); font-size: 0.9em; text-align: center; padding: 10px;">
                                ❌ Aucune table accessible ou erreur de connexion
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($allDatabases)): ?>
        <div class="download-all">
            <form method="POST">
                <button type="submit" name="download_all_databases" class="btn-save">
                    <i class="fas fa-database"></i> TÉLÉCHARGER TOUTES LES BASES DE DONNÉES
                </button>
            </form>
            <p style="color: var(--cyan); margin-top: 10px; font-size: 0.9em;">
                Génère un fichier SQL unique avec toutes les structures et données de <?= count($allDatabases) ?> base(s) configurée(s)
            </p>
        </div>
        <?php endif; ?>
    </div>

    <script>
    function toggleTables(databaseName) {
        const tablesContainer = document.getElementById('tables-' + databaseName);
        const icon = document.getElementById('icon-' + databaseName);
        
        if (tablesContainer.style.display === 'none') {
            tablesContainer.style.display = 'block';
            icon.style.transform = 'rotate(180deg)';
        } else {
            tablesContainer.style.display = 'none';
            icon.style.transform = 'rotate(0deg)';
        }
    }
    // Mise à jour de l'heure système
function updateSystemTime() {
    const now = new Date();
    const timeString = now.toLocaleTimeString('fr-FR', {hour12: false});
    const systemTime = document.getElementById('system-time');
    if (systemTime) {
        systemTime.textContent = timeString;
    }
}
setInterval(updateSystemTime, 1000);
updateSystemTime();

    </script>
</body>
</html>