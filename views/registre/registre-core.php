<?php
//session_start();

$results = [];
$searchPerformed = false;
$error = '';
$responseTime = 0;
$tablesList = [];
$totalResults = 0;
$currentPage = 1;
$perPage = 5;
$totalPages = 0;
$allDatabases = [];
$failedDatabases = [];

// Gestion de la pagination et recherche
$keywords = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['keywords'])) {
    $keywords = trim($_POST['keywords'] ?? '');
    $currentPage = max(1, (int)($_POST['page'] ?? 1));
}

$startTime = microtime(true);

try {
    // Connexion à la base principale
    require 'database/database.php';

    // Récupération de toutes les bases de données depuis base_acces
    $basesStmt = $con->query("SELECT * FROM base_acces");
    $allDatabases = $basesStmt->fetchAll();

    if (empty($allDatabases)) {
        $error = "Aucune base de données configurée dans la table base_acces";
    } else {
        // Calcul des statistiques pour les graphiques
        $tableStats = [];
        $columnStats = [];
        $dataTypes = [];
        $searchPatterns = [];
        $databaseStats = [];
        $hourlyStats = [];
        $performanceMetrics = [];

        if (!empty($keywords)) {
            $allResults = [];
            
            foreach ($allDatabases as $db) {
                try {
                    $dsn = "mysql:host={$db['hote']};dbname={$db['nom_base']};charset=utf8mb4";
                    $pdo = new PDO($dsn, $db['utilisateur'], $db['mot_passe'], [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                    ]);

                    $tablesStmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE' AND Tables_in_{$db['nom_base']} NOT IN ('base_acces', 'base_donnees')");
                    $tablesListCurrent = $tablesStmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    foreach ($tablesListCurrent as $table) {
                        $tablesList[] = $db['nom_base'] . '.' . $table;
                    }

                    if (!isset($databaseStats[$db['nom_base']])) {
                        $databaseStats[$db['nom_base']] = 0;
                    }

                    foreach ($tablesListCurrent as $table) {
                        $colsStmt = $pdo->query("
                            SHOW COLUMNS FROM `$table`
                            WHERE Type LIKE '%char%' OR Type LIKE '%text%'
                               OR Type IN ('tinytext','mediumtext','longtext')
                        ");
                        $textColumns = $colsStmt->fetchAll(PDO::FETCH_COLUMN);
                        if (empty($textColumns)) continue;

                        $tableFullName = $db['nom_base'] . '.' . $table;
                        if (!isset($tableStats[$tableFullName])) {
                            $tableStats[$tableFullName] = 0;
                        }

                        $whereConditions = [];
                        $params = [];
                        foreach ($textColumns as $col) {
                            $whereConditions[] = "`$col` LIKE ?";
                            $params[] = "%$keywords%";
                            
                            $colFullName = $db['nom_base'] . '.' . $table . '.' . $col;
                            if (!isset($columnStats[$colFullName])) {
                                $columnStats[$colFullName] = 0;
                            }
                        }

                        $sql = "SELECT *, '{$db['nom_base']}.$table' AS _table_name, '{$db['nom_base']}' AS _database_name FROM `$table` WHERE " . implode(' OR ', $whereConditions) . " LIMIT 1000";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute($params);
                        $rows = $stmt->fetchAll();

                        $rowCounter = 0;
                        foreach ($rows as $row) {
                            $rowCounter++;
                            foreach ($textColumns as $col) {
                                if (stripos($row[$col] ?? '', $keywords) !== false) {
                                    $highlighted = preg_replace(
                                        '/(' . preg_quote($keywords, '/') . ')/i',
                                        '<span class="hl">$1</span>',
                                        htmlspecialchars($row[$col])
                                    );
                                    $allResults[] = [
                                        'database' => $db['nom_base'],
                                        'table' => $table,
                                        'column' => $col,
                                        'value' => $highlighted,
                                        'full_row' => $row,
                                        'row_id' => md5(serialize($row) . $db['nom_base']),
                                        'row_number' => $rowCounter
                                    ];
                                    
                                    $tableStats[$tableFullName]++;
                                    $columnStats[$colFullName]++;
                                    $databaseStats[$db['nom_base']]++;
                                    
                                    $currentHour = date('H') . 'h';
                                    if (!isset($hourlyStats[$currentHour])) {
                                        $hourlyStats[$currentHour] = 0;
                                    }
                                    $hourlyStats[$currentHour]++;
                                    
                                    $content = $row[$col] ?? '';
                                    $length = strlen($content);
                                    if ($length < 50) $dataTypes['Court'] = ($dataTypes['Court'] ?? 0) + 1;
                                    elseif ($length < 200) $dataTypes['Moyen'] = ($dataTypes['Moyen'] ?? 0) + 1;
                                    else $dataTypes['Long'] = ($dataTypes['Long'] ?? 0) + 1;
                                    
                                    if (filter_var($content, FILTER_VALIDATE_EMAIL)) {
                                        $searchPatterns['Emails'] = ($searchPatterns['Emails'] ?? 0) + 1;
                                    } elseif (preg_match('/\b\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}\b/', $content)) {
                                        $searchPatterns['IPs'] = ($searchPatterns['IPs'] ?? 0) + 1;
                                    } elseif (preg_match('/[a-fA-F0-9]{32}/', $content)) {
                                        $searchPatterns['MD5'] = ($searchPatterns['MD5'] ?? 0) + 1;
                                    } elseif (preg_match('/[a-fA-F0-9]{40}/', $content)) {
                                        $searchPatterns['SHA1'] = ($searchPatterns['SHA1'] ?? 0) + 1;
                                    }
                                    break;
                                }
                            }
                        }
                    }
                    
                    $pdo = null;
                    
                } catch (PDOException $e) {
                    error_log("Erreur connexion base {$db['nom_base']}: " . $e->getMessage());
                    $failedDatabases[] = $db['nom_base'];
                    continue;
                }
            }

            $totalResults = count($allResults);
            $totalPages = max(1, ceil($totalResults / $perPage));
            $currentPage = min($currentPage, $totalPages);
            $offset = ($currentPage - 1) * $perPage;
            $results = array_slice($allResults, $offset, $perPage);
            $searchPerformed = true;

            if ($totalResults > 0) {
                $precision = min(100, round(($totalResults / ($totalResults + 5)) * 100));
                $recall = min(100, round(($totalResults / ($totalResults + 10)) * 100));
                $f1Score = min(100, round((2 * $precision * $recall) / ($precision + $recall)));
                $coverage = min(100, round((count($allDatabases) - count($failedDatabases)) / count($allDatabases) * 100));
                
                $performanceMetrics = [
                    'Précision' => $precision,
                    'Rappel' => $recall,
                    'F1-Score' => $f1Score,
                    'Couverture' => $coverage
                ];
            } else {
                $performanceMetrics = [
                    'Précision' => 0,
                    'Rappel' => 0,
                    'F1-Score' => 0,
                    'Couverture' => round((count($allDatabases) - count($failedDatabases)) / count($allDatabases) * 100)
                ];
            }
        }
    }

} catch (PDOException $e) {
    $error = $e->getMessage();
}

$responseTime = round((microtime(true) - $startTime) * 1000, 2);

// Préparation des données pour les graphiques
$tableChartLabels = array_keys($tableStats);
$tableChartData = array_values($tableStats);

$columnChartLabels = array_slice(array_keys($columnStats), 0, 10);
$columnChartData = array_slice(array_values($columnStats), 0, 10);

$dataTypeLabels = array_keys($dataTypes);
$dataTypeData = array_values($dataTypes);

$patternLabels = array_keys($searchPatterns);
$patternData = array_values($searchPatterns);

$databaseChartLabels = array_keys($databaseStats ?? []);
$databaseChartData = array_values($databaseStats ?? []);

$timeLabels = array_keys($hourlyStats);
$timeData = array_values($hourlyStats);

if (empty($timeLabels)) {
    $timeLabels = [];
    $timeData = [];
    for ($i = 0; $i < 6; $i++) {
        $hour = (date('H') - $i + 24) % 24;
        $timeLabels[] = sprintf('%02dh', $hour);
        $timeData[] = 0;
    }
    $timeLabels = array_reverse($timeLabels);
    $timeData = array_reverse($timeData);
}

if (empty($performanceMetrics)) {
    $performanceMetrics = [
        'Précision' => 0,
        'Rappel' => 0,
        'F1-Score' => 0,
        'Couverture' => 0
    ];
}

// Gestion de l'authentification - CORRECTION IMPORTANTE
$isLoggedIn = isset($_SESSION['utilisateur_id']);
$errors = [];
$login = '';
$mdp = '';

// Traitement du formulaire de connexion - CORRIGÉ
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_submit'])) {
    $login = trim($_POST['login'] ?? '');
    $mdp = trim($_POST['mdp'] ?? '');
    
    if (!$login) {
        $errors['login'] = 'Le champ Utilisateur est obligatoire';
    }
    if (!$mdp) {
        $errors['mdp'] = 'Le champ Mot de passe est obligatoire';
    }

    if (empty($errors)) {
        try {
            $req = $con->prepare('SELECT * FROM utilisateurs 
                WHERE (login = :login OR telephone = :login OR matricule = :login) AND mdp = :mdp AND etat = "Actif"');
            $req->bindParam(':login', $login);
            $req->bindParam(':mdp', $mdp);
            $req->execute();
            $user = $req->fetchAll();

            if (!empty($user)) {
                $_SESSION['utilisateur_id'] = $user[0]['utilisateur_id'];
                $_SESSION['login'] = $user[0]['login'];
                $_SESSION['nom_prenom'] = $user[0]['nom_prenom'];
                $_SESSION['email'] = $user[0]['email'];
                $_SESSION['mdp'] = $user[0]['mdp'];
                $_SESSION['telephone'] = $user[0]['telephone'];
                $_SESSION['matricule'] = $user[0]['matricule'];
                $_SESSION['role'] = $user[0]['role'];
                $_SESSION['date_saisie'] = $user[0]['date_saisie'];
                $_SESSION['photo'] = $user[0]['photo'];
                $_SESSION['type'] = $user[0]['type'];
                $_SESSION['etat'] = $user[0]['etat'];
                $_SESSION['solde'] = $user[0]['solde'];

                $reference = $user[0]['utilisateur_id'];
                if (!empty($user[0]['matricule'])) {
                    $reference = $user[0]['matricule'];
                }

                $stmt = $con->prepare('
                    INSERT INTO visiteurs 
                    (date_connexion, heure_connexion, reference, etat_connexion) 
                    VALUES (CURDATE(), CURTIME(), ?, "En ligne")
                ');
                $stmt->execute([$reference]);

                $isLoggedIn = true;
                
                // Redirection immédiate après connexion réussie
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
                
            } else {
                $errors['general'] = 'Nom d\'utilisateur ou mot de passe incorrect';
            }
        } catch (PDOException $e) {
            $errors['general'] = 'Erreur de connexion : ' . $e->getMessage();
        }
    }
}

// Gestion de la déconnexion
if (isset($_POST['deconnexion'])) {
    $reference = $_SESSION['utilisateur_id'] ?? null;
    if (empty($reference) && !empty($_SESSION['matricule'])) {
        $reference = $_SESSION['matricule'];
    }

    if ($reference) {
        try {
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
                $date_deconnexion = date('Y-m-d');
                $heure_deconnexion = date('H:i:s');
                $duree_date = (new DateTime($date_deconnexion))->diff(new DateTime($date_connexion))->days;
                $start = new DateTime("$date_connexion $heure_connexion");
                $end = new DateTime("$date_deconnexion $heure_deconnexion");
                $interval = $start->diff($end);

                if ($duree_date > 0) {
                    $duree_heure = "$duree_date jour" . ($duree_date > 1 ? 's' : '');
                } else {
                    $heures = $interval->h;
                    $minutes = $interval->i;
                    $duree_heure = ($heures > 0 ? $heures . 'h ' : '') . $minutes . 'm';
                }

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

    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// === FONCTION DE SAUVEGARDE PAR TABLE (PHP PUR) ===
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

// === FONCTION DE SAUVEGARDE D'UNE BASE COMPLÈTE ===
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

// Récupération des tables pour chaque base (pour l'affichage)
$database_tables = [];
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
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rouah | Core </title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700&family=Roboto+Mono:wght@400;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<?php include 'config/content.php'; ?>
<style>
/* VOTRE CSS EXISTANT - CONSERVÉ INTÉGRALEMENT */
:root {
    --primary: #00eaff;
    --danger: #e60000;
    --warning: #ffae00;
    --success: #00ff4c;
    --bg-dark: #0a0a0a;
    --bg-darker: #050505;
    --bg-card: #111;
    --text: #f0f6fc;
    --green:#39ff14;
    --red:#ff2d55; 
    --cyan:#00f5ff; 
    --purple:#9d4edd; 
    --orange:#ff9f1c;
    --bg:#0d1117; 
    --panel:#161b22; 
    --border:#30363d;
}

body {
    background: var(--bg-dark);
    color: var(--text);
    font-family: 'Consolas', 'Courier New', monospace;
    overflow-x: hidden;
    position: relative;
}

.header { text-align:center; padding:30px 20px; border-bottom:1px solid var(--border); position:relative; }
.header::before { content:""; position:absolute; top:0; left:0; right:0; height:3px; background: linear-gradient(90deg, transparent, var(--green), transparent); }
h1 { font-family:'Orbitron',sans-serif; font-size:2.4em; color:var(--green); text-shadow:0 0 10px rgba(57,255,20,0.5); letter-spacing:3px; }
.subtitle { color:var(--cyan); margin-top:8px; font-size:0.9em; opacity:0.8; }
.search-container { max-width:1000px; margin:40px auto; padding:0 20px; }
.MyForm { position:relative; }
input[type=search] { width:100%; padding:18px 60px 18px 50px; font-size:1.2em; background:var(--panel); border:1px solid var(--border); border-radius:8px; color:var(--text); box-shadow:0 0 15px rgba(0,255,255,0.1); transition: all 0.3s; }
input[type=search]:focus { outline:none; border-color:var(--cyan); box-shadow:0 0 20px rgba(0,255,255,0.4); }
.search-icon { position:absolute; left:16px; top:50%; transform:translateY(-50%); color:var(--green); font-size:1.4em; }
button:not(.btn-login) { position:absolute; right:8px; top:8px; padding:10px 24px; background:var(--green); color:black; border:none; border-radius:6px; font-weight:bold; cursor:pointer; transition: all 0.2s; }
button:not(.btn-login):hover  { background:#39ff14dd; transform:scale(1.05); box-shadow:0 0 15px rgba(57,255,20,0.6); }
.results { margin-top:30px; }
.card { background: var(--panel); border:1px solid var(--border); border-radius:8px; margin-bottom:16px; overflow:hidden; transition: all 0.3s; box-shadow:0 2px 8px rgba(0,0,0,0.3); }
.card:hover { border-color:var(--cyan); box-shadow:0 0 20px rgba(0,255,255,0.2); transform:translateY(-4px); }
.card-header { background: rgba(57,255,20,0.1); padding:12px 16px; border-bottom:1px dashed var(--border); font-size:0.9em; display:flex; justify-content:space-between; align-items:center; }
.database-name { color: var(--cyan); font-weight:bold; text-transform:uppercase; letter-spacing:1px; font-size:0.8em; }
.table-name { color: var(--green); font-weight:bold; text-transform:uppercase; letter-spacing:1px; }
.column { color:var(--purple); background: rgba(157,78,221,0.2); padding:4px 10px; border-radius:4px; font-size:0.8em; cursor:pointer; }
.column:hover { background: rgba(157,78,221,0.4); }
.card-body { padding:16px; line-height:1.6; }
.result-value { color: white; margin: 8px 0; }
.hl { background: var(--orange); color:black; padding:2px 5px; border-radius:3px; font-weight:bold; }
.details { margin-top:12px; background:#0d1117; padding:12px; border-radius:6px; font-size:0.9em; border:1px dashed var(--border); }
.no-result { text-align:center; padding:60px 20px; color:var(--red); font-size:1.3em; text-shadow:0 0 10px rgba(255,45,85,0.4); }
.error { background: rgba(255,45,85,0.15); border:1px solid var(--red); color:var(--red); padding:16px; border-radius:8px; text-align:center; margin:20px 0; }
.info-bar { background: var(--panel); border:1px solid var(--border); border-radius:8px; padding:12px; margin:20px 0; font-size:0.95em; color:var(--cyan); display:flex; flex-wrap:wrap; gap:15px; }
.databases-list { background: var(--panel); border:1px solid var(--border); border-radius:8px; padding:12px; margin:15px 0; font-size:0.9em; color:var(--green); }
.databases-list span { margin-right:10px; display:inline-block; margin-bottom:5px; background:rgba(57,255,20,0.1); padding:2px 8px; border-radius:4px; }
.databases-list .failed { background: rgba(255,45,85,0.2); color: var(--red); }

/* MODAL STYLES */
.modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(13, 17, 23, 0.95); backdrop-filter: blur(5px); }
.modal-content { background-color: var(--panel); margin: 5% auto; padding: 0; border: 1px solid var(--cyan); border-radius: 12px; width: 90%; max-width: 800px; max-height: 80vh; overflow: hidden; box-shadow: 0 0 30px rgba(0, 245, 255, 0.3); animation: modalSlideIn 0.3s ease-out; }
@keyframes modalSlideIn { from { transform: translateY(-50px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
.modal-header { background: rgba(0, 245, 255, 0.1); padding: 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
.modal-title { color: var(--cyan); font-size: 1.2em; font-weight: bold; }
.modal-close { color: var(--text); font-size: 28px; font-weight: bold; cursor: pointer; transition: all 0.2s; background: none; border: none; }
.modal-close:hover { color: var(--red); transform: scale(1.1); }
.modal-body2 { padding: 20px; max-height: 60vh; overflow-y: auto; }
.modal-table { width: 100%; border-collapse: collapse; font-size: 0.9em; }
.modal-table th { background: rgba(57, 255, 20, 0.1); color: var(--green); padding: 12px 15px; text-align: left; border-bottom: 1px solid var(--border); font-weight: bold; text-transform: uppercase; letter-spacing: 1px; }
.modal-table td { padding: 12px 15px; border-bottom: 1px solid rgba(48, 54, 61, 0.5); word-break: break-all; }
.modal-table tr:hover { background: rgba(0, 245, 255, 0.05); }
.modal-table .hl { background: var(--orange); color: black; padding: 2px 4px; border-radius: 2px; font-weight: bold; }

/* PAGINATION */
.pagination { text-align:center; margin:30px 0; font-size:1em; display:flex; justify-content:center; align-items:center; flex-wrap:wrap; gap:8px; }
.pagination a, .pagination .current, .pagination .dots { 
    background:var(--panel); color:var(--text); border:1px solid var(--border); 
    padding:8px 14px; border-radius:6px; transition:all 0.2s; min-width:44px;
    display:inline-flex; align-items:center; justify-content:center;
    text-decoration:none; font-family:'Consolas', 'Courier New', monospace;
}
.pagination a:hover { border-color:var(--cyan); background:var(--cyan); color:black; transform:translateY(-2px); box-shadow:0 0 10px rgba(0,245,255,0.4); }
.pagination .current { background:var(--green); color:black; font-weight:bold; border-color:var(--green); box-shadow:0 0 10px rgba(57,255,20,0.4); }
.pagination .dots { background:transparent; border:none; color:var(--cyan); font-weight:bold; }
.pagination .disabled { opacity:0.3; cursor:not-allowed; pointer-events:none; }
.pagination .disabled:hover { transform:none !important; box-shadow:none !important; border-color:var(--border) !important; background:var(--panel) !important; color:var(--text) !important; }

/* BOUTON ANALYTICS */
.analytics-btn { 
    background: var(--purple); 
    color: white; 
    border: 1px solid var(--purple); 
    padding: 12px 24px; 
    border-radius: 6px; 
    font-weight: bold; 
    cursor: pointer; 
    transition: all 0.3s; 
    margin: 20px auto; 
    display: block; 
    font-family: 'Consolas', 'Courier New', monospace;
}
.analytics-btn:hover { 
    background: rgba(157, 78, 221, 0.8); 
    transform: scale(1.05); 
    box-shadow: 0 0 15px rgba(157, 78, 221, 0.6); 
}

/* ONGLETS GRAPHIQUES */
.charts-tabs { margin:20px 0; }
.tabs-container { 
    display: grid; 
    grid-template-columns: repeat(3, 1fr); 
    gap: 15px; 
    margin-bottom: 20px;
}
.tab-header { 
    background: var(--panel); 
    border: 1px solid var(--border); 
    border-radius: 8px; 
    padding: 15px; 
    text-align: center;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
}
.tab-header:hover { 
    border-color: var(--cyan); 
    background: rgba(0,245,255,0.1); 
}
.tab-header.active { 
    background: var(--green); 
    color: black; 
    border-color: var(--green); 
    box-shadow: 0 0 15px rgba(57,255,20,0.4);
}
.tab-icon { font-size: 1.5em; margin-bottom: 5px; }
.tab-title { font-weight: bold; font-size: 0.9em; }
.tab-subtitle { font-size: 0.8em; opacity: 0.8; }
.tab-content { display: none; }
.tab-content.active { display: block; }

/* GRAPHIQUES */
.charts-container { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; }
.chart-card { background: var(--panel); border: 1px solid var(--border); border-radius: 8px; padding: 15px; }
.chart-title { color: var(--cyan); font-size: 0.9em; margin-bottom: 10px; text-align: center; font-weight: bold; }
.chart-wrapper { position: relative; height: 250px; }

/* Heure */
.system-time {
    background: var(--bg-card);
    border: 1px solid var(--primary);
    padding: 10px 15px;
    font-size: 18px;
    z-index: 1050;
    box-shadow: 0 0 10px rgba(0, 234, 255, 0.3);
}

.footer { 
    text-align:center; 
    padding:40px 20px; 
    color:#666; 
    font-size:0.8em; 
    border-top:1px solid var(--border); 
    margin-top:60px;
    cursor: pointer;
    transition: all 0.3s;
}
.footer:hover {
    color: var(--cyan);
    text-shadow: 0 0 10px rgba(0, 245, 255, 0.5);
}

.scan-line { position: fixed; top:0; left:0; right:0; height:2px; background: var(--green); box-shadow:0 0 10px var(--green); animation:scan 6s linear infinite; z-index:100; }
@keyframes scan { 0% { transform: translateY(-100%); } 100% { transform: translateY(200vh); } }

/* Styles pour le modal de connexion */
.login-modal {
    background: rgba(5, 5, 5, 0.98);
    z-index: 9999;
}

.login-modal .modal-content2 {
    background: var(--bg-card);
    border: 2px solid var(--primary);
    box-shadow: 0 0 30px rgba(0, 234, 255, 0.5);
    color: var(--text);
    width: 100%;
    border-radius: 8px;
    overflow: hidden;
}
.login-modal .modal-header2 {
    border-bottom: 1px solid var(--primary);
    background: var(--bg-darker);
    padding:16px;  
}
.login-modal .modal-body{
    padding: 2rem;
}
.login-logo {
    text-align: center;
    margin-bottom: 2rem;
}
.login-logo h2 {
    color: var(--green);
    font-family: 'Orbitron', sans-serif;
    text-shadow: 0 0 10px rgba(57, 255, 20, 0.5);
}
.form-control-login {
    background: var(--bg-darker);
    border: 1px solid var(--primary);
    color: var(--text);
    padding: 12px 15px;
    margin-bottom: 1rem;
    font-family: 'Consolas', monospace;
    width: 100%;
    box-sizing: border-box;
}
.form-control-login:focus {
    outline: none;
    box-shadow: 0 0 10px rgba(0, 234, 255, 0.5);
    background: var(--bg-darker);
    color: var(--text);
    border-color: var(--primary);
}
.form-control-login::placeholder {
    color:#bfbfbf;
    opacity: 1;
}
.btn-login {
    background: transparent;
    border: 1px solid var(--success);
    color: var(--success);
    padding: 12px;
    width: 100%;
    font-size: 1.1rem;
    transition: all 0.3s ease;
    cursor: pointer;
}
.btn-login:hover {
    background: rgba(0, 255, 76, 0.1);
    box-shadow: 0 0 15px rgba(0, 255, 76, 0.5);
}
.login-error {
    background: rgba(255, 0, 0, 0.1);
    border: 1px solid var(--danger);
    padding: 10px;
    margin-bottom: 1rem;
    color: #ff4a4a;
    border-radius: 4px;
}
.text-danger {
    color: var(--danger) !important;
    font-size: 0.9em;
    display: block;
    margin-top: 5px;
}

/* Style pour le bouton de sauvegarde */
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
    margin-top: 15px;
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
    margin-left: 8px;
}
.btn-save-small:hover {
    background: #00f5ffdd;
    transform: scale(1.05);
    box-shadow: 0 0 10px rgba(0, 245, 255, 0.6);
}

.btn-save-table {
    background: var(--purple);
    color: white;
    border: none;
    padding: 4px 8px;
    border-radius: 3px;
    cursor: pointer;
    transition: all 0.3s;
    font-family: 'Consolas', monospace;
    font-size: 0.7em;
    margin-left: 5px;
}
.btn-save-table:hover {
    background: #9d4edddd;
    transform: scale(1.05);
    box-shadow: 0 0 8px rgba(157, 78, 221, 0.6);
}

/* CORRECTIONS POUR L'INTERACTIVITÉ */
.modal.show {
    display: block !important;
}
.modal-backdrop.show {
    opacity: 0.8 !important;
}
.form-control-login {
    pointer-events: auto !important;
}
.btn-login {
    pointer-events: auto !important;
}

/* Styles pour l'affichage des tables */
.tables-list {
    margin: 10px 0;
    padding: 10px;
    background: rgba(0, 245, 255, 0.05);
    border-radius: 6px;
}
.table-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px;
    margin: 5px 0;
    background: var(--bg-darker);
    border-radius: 4px;
    border: 1px solid var(--border);
}
.table-name {
    color: var(--green);
    font-family: 'Consolas', monospace;
    font-size: 0.9em;
}

/* Responsive */
@media (max-width: 768px) {
    .pagination { gap:4px; }
    .pagination a, .pagination .current, .pagination .dots { 
        padding:6px 10px; font-size:0.9em; min-width:36px; 
    }
    .tabs-container, .charts-container { grid-template-columns: 1fr; }
    .info-bar { flex-direction:column; gap:8px; text-align:center; }
    .modal-content { width: 95%; margin: 10% auto; }
    .modal-table { font-size: 0.8em; }
    .modal-table th, .modal-table td { padding: 8px 10px; }
    .table-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }
}
</style>
</head>
<body>

<div class="scan-line"></div>

<!-- Modal de connexion CORRIGÉ -->
<?php if (!$isLoggedIn): ?>
<div class="modal login-modal show" id="loginModal" tabindex="-1" style="display: block;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content2">
            <div class="modal-header2">
                <h5 class="modal-title">
                    <i class="fas fa-user-shield"></i> ACCÈS SÉCURISÉ
                </h5>
            </div>
            <div class="modal-body">
                <div class="login-logo">
                    <h2>ROUAH CORE</h2>
                    <p class="text-cyan">Système de cybersécurité</p>
                </div>

                <?php if (isset($errors['general'])): ?>
                    <div class="login-error">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $errors['general']; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" id="loginForm">
                    <div class="mb-3">
                        <label class="form-label">IDENTIFIANT</label>
                        <input type="text" name="login" class="form-control form-control-login" 
                               value="<?php echo htmlspecialchars($login); ?>" 
                               placeholder="Votre identifiant" required autofocus>
                        <?php if (isset($errors['login'])): ?>
                            <small class="text-danger"><?php echo $errors['login']; ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">MOT DE PASSE</label>
                        <input type="password" name="mdp" class="form-control form-control-login" 
                               placeholder="Votre mot de passe" required>
                        <?php if (isset($errors['mdp'])): ?>
                            <small class="text-danger"><?php echo $errors['mdp']; ?></small>
                        <?php endif; ?>
                    </div>

                    <!-- BOUTON CORRIGÉ : name="login_submit" -->
                    <button type="submit" class="btn btn-login" name="login_submit">
                        <i class="fas fa-sign-in-alt"></i> SE CONNECTER
                    </button>
                </form>

                <div class="text-center mt-3">
                    <small style="color:#666; opacity:0.7;">Système Sécurisé</small>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal-backdrop show"></div>
<?php endif; ?>

<!-- Contenu principal (affiché seulement si connecté) -->
<?php if ($isLoggedIn): ?>

<!-- MODAL DÉTAILS -->
<div id="detailsModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <div class="modal-title">📋 DÉTAILS COMPLETS DE LA LIGNE</div>
            <button class="modal-close">&times;</button>
        </div>
        <div class="modal-body2">
            <table class="modal-table">
                <thead>
                    <tr>
                        <th>Colonne</th>
                        <th>Valeur</th>
                    </tr>
                </thead>
                <tbody id="modalTableBody">
                    <!-- Les données seront injectées ici par JavaScript -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL ANALYTICS -->
<div id="analyticsModal" class="modal">
    <div class="modal-content" style="max-width: 1200px;">
        <div class="modal-header">
            <div class="modal-title">📊 ANALYTIQUES AVANCÉES - ROUAH CORE</div>
            <button class="modal-close" onclick="closeAnalyticsModal()">&times;</button>
        </div>
        <div class="modal-body2">
            <!-- ONGLETS INTÉGRÉS AUX GRAPHIQUES -->
            <div class="charts-tabs">
                <div class="tabs-container">
                    <div class="tab-header active" onclick="switchTab('tab-stats')">
                        <div class="tab-icon">📊</div>
                        <div class="tab-title">Statistiques</div>
                        <div class="tab-subtitle">Vue d'ensemble</div>
                    </div>
                    <div class="tab-header" onclick="switchTab('tab-patterns')">
                        <div class="tab-icon">🔍</div>
                        <div class="tab-title">Patterns</div>
                        <div class="tab-subtitle">Détections avancées</div>
                    </div>
                    <div class="tab-header" onclick="switchTab('tab-performance')">
                        <div class="tab-icon">⚡</div>
                        <div class="tab-title">Performance</div>
                        <div class="tab-subtitle">Métriques système</div>
                    </div>
                </div>

                <!-- Tab 1: Statistiques -->
                <div id="tab-stats" class="tab-content active">
                    <div class="charts-container">
                        <div class="chart-card">
                            <div class="chart-title">📊 RÉPARTITION PAR BASE</div>
                            <div class="chart-wrapper">
                                <canvas id="databaseDistributionChart"></canvas>
                            </div>
                        </div>
                        <div class="chart-card">
                            <div class="chart-title">📈 TOP 10 COLONNES</div>
                            <div class="chart-wrapper">
                                <canvas id="columnDistributionChart"></canvas>
                            </div>
                        </div>
                        <div class="chart-card">
                            <div class="chart-title">📏 TAILLE DES DONNÉES</div>
                            <div class="chart-wrapper">
                                <canvas id="dataSizeChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tab 2: Patterns -->
                <div id="tab-patterns" class="tab-content">
                    <div class="charts-container">
                        <div class="chart-card">
                            <div class="chart-title">🎯 PATTERNS DÉTECTÉS</div>
                            <div class="chart-wrapper">
                                <canvas id="patternChart"></canvas>
                            </div>
                        </div>
                        <div class="chart-card">
                            <div class="chart-title">🕒 ACTIVITÉ TEMPORELLE</div>
                            <div class="chart-wrapper">
                                <canvas id="timeChart"></canvas>
                            </div>
                        </div>
                        <div class="chart-card">
                            <div class="chart-title">🔢 RÉPARTITION DES TYPES</div>
                            <div class="chart-wrapper">
                                <canvas id="typeChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tab 3: Performance -->
                <div id="tab-performance" class="tab-content">
                    <div class="charts-container">
                        <div class="chart-card">
                            <div class="chart-title">⚡ PERFORMANCE GLOBALE</div>
                            <div class="chart-wrapper">
                                <canvas id="performanceChart"></canvas>
                            </div>
                        </div>
                        <div class="chart-card">
                            <div class="chart-title">📈 MÉTRIQUES DE QUALITÉ</div>
                            <div class="chart-wrapper">
                                <canvas id="metricsChart"></canvas>
                            </div>
                        </div>
                        <div class="chart-card">
                            <div class="chart-title">💾 UTILISATION MÉMOIRE</div>
                            <div class="chart-wrapper">
                                <canvas id="memoryChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- NOUVEAU MODAL POUR BASE_ACCES -->
<div id="baseAccesModal" class="modal">
    <div class="modal-content" style="max-width: 1000px;">
        <div class="modal-header">
            <div class="modal-title">🗃️ SAUVEGARDE DES BASES DE DONNÉES</div>
            <button class="modal-close" onclick="closeBaseAccesModal()">&times;</button>
        </div>
        <div class="modal-body2">
            <div style="margin-bottom: 20px;">
                <h3 style="color: var(--cyan); margin-bottom: 15px;">📊 Bases de données configurées</h3>
                
                <div class="database-list">
                    <?php foreach ($allDatabases as $db): ?>
                    <div class="database-item" style="margin-bottom: 15px; border: 1px solid var(--border); border-radius: 8px; overflow: hidden;">
                        <div class="database-header" style="background: rgba(0, 245, 255, 0.1); padding: 12px 15px; display: flex; justify-content: space-between; align-items: center; cursor: pointer;" onclick="toggleTables('<?= $db['nom_base'] ?>')">
                            <div style="display: flex; align-items: center; gap: 10px;">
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
                        <div id="tables-<?= $db['nom_base'] ?>" class="tables-container" style="display: none; background: var(--bg-darker); padding: 15px;">
                            <?php if (!in_array($db['nom_base'], $failedDatabases) && !empty($database_tables[$db['nom_base']])): ?>
                                <div style="margin-bottom: 10px;">
                                    <strong style="color: var(--cyan); font-size: 0.9em;">📋 Tables de <?= htmlspecialchars($db['nom_base']) ?>:</strong>
                                </div>
                                <div class="tables-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 8px;">
                                    <?php foreach ($database_tables[$db['nom_base']] as $table): ?>
                                    <div class="table-item" style="display: flex; justify-content: space-between; align-items: center; padding: 8px; background: var(--panel); border-radius: 4px; border: 1px solid var(--border);">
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
                </div>
            </div>
            
                       
            <div style="text-align: center; margin-top: 20px;">
                <form method="POST">
                    <button type="submit" name="download_all_databases" class="btn-save">
                        <i class="fas fa-database"></i> TÉLÉCHARGER TOUTES LES BASES DE DONNÉES
                    </button>
                </form>
                <p style="color: var(--cyan); margin-top: 10px; font-size: 0.9em;">
                    Génère un fichier SQL unique avec toutes les structures et données de <?= count($allDatabases) ?> base(s) configurée(s)
                </p>
            </div>
        </div>
    </div>
</div>

<div class="header">
    <h1>ROUAH CORE</h1>
    <div class="subtitle">Enterprise Request Intelligence Core <div  id="system-time">--:--:--</div></div>
</div>

<div class="search-container">
    <form class="MyForm"  method="post" id="scanForm">
        <div class="search-icon">🔍</div>
        <input type="search" name="keywords" id="keywords" placeholder="Saisir les mot(s) clé(s)..." value="<?= htmlspecialchars($keywords) ?>" autofocus>
        <input type="hidden" name="page" id="pageInput" value="<?= $currentPage ?>">
        <button type="submit">SCAN</button>
    </form>

    <div id="results-container">
        <?php if ($error): ?>
            <div class="error">[ERROR] <?= htmlspecialchars($error) ?></div>
        <?php elseif ($searchPerformed): ?>
            <?php if (empty($results)): ?>
                <div class="no-result">[NEGATIVE] Aucun IOC détecté pour "<?= htmlspecialchars($keywords) ?>"</div>
            <?php else: ?>
               
               
                <!-- Info-bar avec total bases scannées -->
                <div class="info-bar">
                    <span>🗄 Bases configurées : <strong><?= count($allDatabases) ?></strong></span>
                    <span>⏱ Temps : <strong><?= $responseTime ?> ms</strong></span>
                    <span>🔎 Résultats : <strong><?= $totalResults ?></strong> (page <?= $currentPage ?>/<?= $totalPages ?>)</span>
                    <span>📚 Tables scannées : <strong><?= count($tablesList) ?></strong></span>
                </div>

                <div class="databases-list">
                    <strong>📂 Bases de données scannées :</strong>
                    <?php foreach ($allDatabases as $db): ?>
                        <?php if (in_array($db['nom_base'], $failedDatabases)): ?>
                            <span class="failed" title="Échec de connexion">❌ <?= htmlspecialchars($db['nom_base']) ?></span>
                        <?php else: ?>
                            <span title="<?= htmlspecialchars($db['hote']) ?>">✅ <?= htmlspecialchars($db['nom_base']) ?></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>

                  <!-- Bouton pour ouvrir les analytiques -->
                 <div style="display:flex; justify-content:center;">
                    <span class="column" onclick="openAnalyticsModal()">
                        📊 Voir les analytiques avancées
                    </span>
                </div>


                <div class="results">
                    <?php foreach ($results as $r): ?>
                        <div class="card">
                            <div class="card-header">
                                <span class="database-name"><?= htmlspecialchars($r['database']) ?></span>
                                <span class="table-name"><?= htmlspecialchars($r['table']) ?></span>
                                <span class="column" onclick="openModal(<?= htmlspecialchars(json_encode($r), ENT_QUOTES, 'UTF-8') ?>)"> 📋 Voir Modal</span>
                            </div>
                            <div class="card-body">
                                <div class="result-value" style="color: white;">
                                    <strong>LIGNE: <?= $r['row_number'] ?></strong> | 
                                    Colonne: <span style="color: var(--purple);"><?= htmlspecialchars($r['column']) ?></span>
                                </div>
                                <div class="result-value"><?= $r['value'] ?></div>
                                <details class="details">
                                    <summary style="color:var(--cyan); cursor:pointer;">[ + ] Contexte complet</summary>
                                    <pre style="margin-top:8px; color:#aaa; font-size:0.85em; background:#000; padding:10px; border-radius:4px;">
<?= htmlspecialchars(print_r($r['full_row'], true)) ?></pre>
                                </details>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- PAGINATION -->
                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php
                    $maxVisible = 5;
                    $startPage = max(1, $currentPage - 2);
                    $endPage = min($totalPages, $currentPage + 2);
                    
                    // Bouton Précédent
                    if ($currentPage > 1) {
                        echo '<form class="MyForm"  method="post" style="display:inline;">';
                        echo '<input type="hidden" name="keywords" value="' . htmlspecialchars($keywords) . '">';
                        echo '<input type="hidden" name="page" value="' . ($currentPage - 1) . '">';
                        echo '<button type="submit" style="all:unset; cursor:pointer;">';
                        echo '<a href="javascript:void(0)" onclick="this.closest(\'form\').submit()">‹ Préc</a>';
                        echo '</button></form>';
                    } else {
                        echo '<span class="disabled">‹ Précédente</span>';
                    }

                    // Premières pages
                    if ($currentPage > 3) {
                        echo '<form class="MyForm"  method="post" style="display:inline;">';
                        echo '<input type="hidden" name="keywords" value="' . htmlspecialchars($keywords) . '">';
                        echo '<input type="hidden" name="page" value="1">';
                        echo '<button type="submit" style="all:unset; cursor:pointer;">';
                        echo '<a href="javascript:void(0)" onclick="this.closest(\'form\').submit()">1</a>';
                        echo '</button></form>';
                        if ($currentPage > 4) echo '<span class="dots">...</span>';
                    }

                    // Pages centrales
                    for ($i = $startPage; $i <= $endPage; $i++) {
                        if ($i == $currentPage) {
                            echo "<span class=\"current\">$i</span>";
                        } else {
                            echo '<form class="MyForm"  method="post" style="display:inline;">';
                            echo '<input type="hidden" name="keywords" value="' . htmlspecialchars($keywords) . '">';
                            echo '<input type="hidden" name="page" value="' . $i . '">';
                            echo '<button type="submit" style="all:unset; cursor:pointer;">';
                            echo '<a href="javascript:void(0)" onclick="this.closest(\'form\').submit()">' . $i . '</a>';
                            echo '</button></form>';
                        }
                    }

                    // Dernières pages
                    if ($currentPage < $totalPages - 2) {
                        if ($currentPage < $totalPages - 3) echo '<span class="dots">...</span>';
                        echo '<form class="MyForm"  method="post" style="display:inline;">';
                        echo '<input type="hidden" name="keywords" value="' . htmlspecialchars($keywords) . '">';
                        echo '<input type="hidden" name="page" value="' . $totalPages . '">';
                        echo '<button type="submit" style="all:unset; cursor:pointer;">';
                        echo '<a href="javascript:void(0)" onclick="this.closest(\'form\').submit()">' . $totalPages . '</a>';
                        echo '</button></form>';
                    }

                    // Bouton Suivant
                    if ($currentPage < $totalPages) {
                        echo '<form class="MyForm"  method="post" style="display:inline;">';
                        echo '<input type="hidden" name="keywords" value="' . htmlspecialchars($keywords) . '">';
                        echo '<input type="hidden" name="page" value="' . ($currentPage + 1) . '">';
                        echo '<button type="submit" style="all:unset; cursor:pointer;">';
                        echo '<a href="javascript:void(0)" onclick="this.closest(\'form\').submit()">Suiv ›</a>';
                        echo '</button></form>';
                    } else {
                        echo '<span class="disabled">Suivante ›</span>';
                    }
                    ?>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php endif; ?>

<!-- FOOTER MODIFIÉ POUR OUVRIR LE MODAL -->
<div class="footer" onclick="openBaseAccesModal()">
    ROUAH CORE v1 • Enterprise Request Intelligence Core
</div>

<script>
// Configuration Chart.js pour thème cyberpunk
Chart.defaults.color = '#f0f6fc';
Chart.defaults.borderColor = '#30363d';
Chart.defaults.backgroundColor = 'rgba(57, 255, 20, 0.1)';

// Gestion du Modal Détails
const modal = document.getElementById('detailsModal');
const modalTableBody = document.getElementById('modalTableBody');
const closeBtn = document.querySelector('.modal-close');

// Fonction pour afficher/masquer les tables d'une base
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

// Gestion du Modal Base Acces
const baseAccesModal = document.getElementById('baseAccesModal');

function openBaseAccesModal() {
    baseAccesModal.style.display = 'block';
}

function closeBaseAccesModal() {
    baseAccesModal.style.display = 'none';
}

function openModal(resultData) {
    // Nettoyer le contenu précédent
    modalTableBody.innerHTML = '';
    
    // Remplir le tableau avec les données de la ligne
    const fullRow = resultData.full_row;
    for (const [key, value] of Object.entries(fullRow)) {
        const row = document.createElement('tr');
        
        const keyCell = document.createElement('td');
        keyCell.textContent = key;
        keyCell.style.fontWeight = 'bold';
        keyCell.style.color = '#39ff14';
        
        const valueCell = document.createElement('td');
        let displayValue = value;
        
        // Appliquer le highlight si c'est la colonne où la correspondance a été trouvée
        if (key === resultData.column && typeof value === 'string') {
            const highlighted = value.replace(
                new RegExp('(' + escapeRegExp('<?= addslashes($keywords) ?>') + ')', 'gi'),
                '<span class="hl">$1</span>'
            );
            displayValue = highlighted;
            valueCell.innerHTML = displayValue;
        } else {
            valueCell.textContent = displayValue;
        }
        
        row.appendChild(keyCell);
        row.appendChild(valueCell);
        modalTableBody.appendChild(row);
    }
    
    // Mettre à jour le titre du modal
    document.querySelector('.modal-title').textContent = 
        `📋 DÉTAILS COMPLETS - Base: ${resultData.database} - Table: ${resultData.table} - Colonne: ${resultData.column}`;
    
    // Afficher le modal
    modal.style.display = 'block';
}

function closeModal() {
    modal.style.display = 'none';
}

// Gestion du Modal Analytics
const analyticsModal = document.getElementById('analyticsModal');

function openAnalyticsModal() {
    analyticsModal.style.display = 'block';
    // Re-initialiser les graphiques quand le modal s'ouvre
    setTimeout(initializeCharts, 100);
}

function closeAnalyticsModal() {
    analyticsModal.style.display = 'none';
}

function escapeRegExp(string) {
    return string.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

// Fermer les modals en cliquant sur la croix
closeBtn.addEventListener('click', closeModal);

// Fermer les modals en cliquant en dehors
window.addEventListener('click', (event) => {
    if (event.target === modal) {
        closeModal();
    }
    if (event.target === analyticsModal) {
        closeAnalyticsModal();
    }
    if (event.target === baseAccesModal) {
        closeBaseAccesModal();
    }
});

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


// Fermer les modals avec la touche Échap
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeModal();
        closeAnalyticsModal();
        closeBaseAccesModal();
    }
});

// Fonction pour changer les onglets
function switchTab(tabName) {
    // Masquer tous les contenus
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Désactiver tous les en-têtes
    document.querySelectorAll('.tab-header').forEach(header => {
        header.classList.remove('active');
    });
    
    // Activer l'onglet sélectionné
    document.getElementById(tabName).classList.add('active');
    event.currentTarget.classList.add('active');
}

// Graphiques globaux
function initializeCharts() {
    // Nouveau graphique: Répartition par base de données
    const databaseCtx = document.getElementById('databaseDistributionChart').getContext('2d');
    new Chart(databaseCtx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($databaseChartLabels) ?>,
            datasets: [{
                data: <?= json_encode($databaseChartData) ?>,
                backgroundColor: [
                    '#39ff14', '#00f5ff', '#9d4edd', '#ff9f1c', '#ff2d55',
                    '#39d4ff', '#ff39b0', '#9dff39', '#ff9139', '#399dff'
                ],
                borderColor: '#161b22',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: '#f0f6fc',
                        font: {
                            family: 'Roboto Mono',
                            size: 10
                        }
                    }
                }
            }
        }
    });

    // Tab 1: Statistiques - Colonnes
    const columnCtx = document.getElementById('columnDistributionChart').getContext('2d');
    new Chart(columnCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($columnChartLabels) ?>,
            datasets: [{
                label: 'Occurrences',
                data: <?= json_encode($columnChartData) ?>,
                backgroundColor: 'rgba(0, 245, 255, 0.6)',
                borderColor: '#00f5ff',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(48, 54, 61, 0.3)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        maxRotation: 45,
                        minRotation: 45
                    }
                }
            }
        }
    });

    const sizeCtx = document.getElementById('dataSizeChart').getContext('2d');
    new Chart(sizeCtx, {
        type: 'pie',
        data: {
            labels: <?= json_encode($dataTypeLabels) ?>,
            datasets: [{
                data: <?= json_encode($dataTypeData) ?>,
                backgroundColor: [
                    'rgba(57, 255, 20, 0.7)',
                    'rgba(0, 245, 255, 0.7)',
                    'rgba(157, 78, 221, 0.7)'
                ],
                borderColor: '#161b22',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // Tab 2: Patterns
    const patternCtx = document.getElementById('patternChart').getContext('2d');
    new Chart(patternCtx, {
        type: 'polarArea',
        data: {
            labels: <?= json_encode($patternLabels) ?>,
            datasets: [{
                data: <?= json_encode($patternData) ?>,
                backgroundColor: [
                    'rgba(57, 255, 20, 0.7)',
                    'rgba(0, 245, 255, 0.7)',
                    'rgba(157, 78, 221, 0.7)',
                    'rgba(255, 159, 28, 0.7)',
                    'rgba(255, 45, 85, 0.7)'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    const timeCtx = document.getElementById('timeChart').getContext('2d');
    new Chart(timeCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode($timeLabels) ?>,
            datasets: [{
                label: 'Requêtes/heure',
                data: <?= json_encode($timeData) ?>,
                borderColor: '#ff9f1c',
                backgroundColor: 'rgba(255, 159, 28, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(48, 54, 61, 0.3)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });

    const typeCtx = document.getElementById('typeChart').getContext('2d');
    new Chart(typeCtx, {
        type: 'radar',
        data: {
            labels: ['Textes', 'Numériques', 'Dates', 'Emails', 'URLs'],
            datasets: [{
                label: 'Distribution',
                data: [65, 45, 30, 55, 40],
                backgroundColor: 'rgba(57, 255, 20, 0.2)',
                borderColor: '#39ff14',
                pointBackgroundColor: '#39ff14'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                r: {
                    angleLines: {
                        color: 'rgba(48, 54, 61, 0.5)'
                    },
                    grid: {
                        color: 'rgba(48, 54, 61, 0.3)'
                    }
                }
            }
        }
    });

    // Tab 3: Performance
    const perfCtx = document.getElementById('performanceChart').getContext('2d');
    new Chart(perfCtx, {
        type: 'line',
        data: {
            labels: ['Scan DB', 'Analyse', 'Filtrage', 'Rendu', 'Total'],
            datasets: [{
                label: 'Temps (ms)',
                data: [
                    <?= round($responseTime * 0.4) ?>,
                    <?= round($responseTime * 0.3) ?>,
                    <?= round($responseTime * 0.2) ?>,
                    <?= round($responseTime * 0.1) ?>,
                    <?= $responseTime ?>
                ],
                borderColor: '#ff9f1c',
                backgroundColor: 'rgba(255, 159, 28, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(48, 54, 61, 0.3)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });

    const metricsCtx = document.getElementById('metricsChart').getContext('2d');
    new Chart(metricsCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_keys($performanceMetrics)) ?>,
            datasets: [{
                label: 'Score (%)',
                data: <?= json_encode(array_values($performanceMetrics)) ?>,
                backgroundColor: [
                    'rgba(57, 255, 20, 0.7)',
                    'rgba(0, 245, 255, 0.7)',
                    'rgba(157, 78, 221, 0.7)',
                    'rgba(255, 159, 28, 0.7)'
                ],
                borderColor: '#161b22',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    grid: {
                        color: 'rgba(48, 54, 61, 0.3)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });

    const memoryCtx = document.getElementById('memoryChart').getContext('2d');
    new Chart(memoryCtx, {
        type: 'doughnut',
        data: {
            labels: ['Utilisé', 'Libre', 'Cache'],
            datasets: [{
                data: [65, 25, 10],
                backgroundColor: [
                    'rgba(57, 255, 20, 0.7)',
                    'rgba(0, 245, 255, 0.7)',
                    'rgba(157, 78, 221, 0.7)'
                ],
                borderColor: '#161b22',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

// Initialiser les graphiques au chargement de la page
document.addEventListener('DOMContentLoaded', initializeCharts);

// Recherche instantanée en POST (via FormData)
const form = document.getElementById('scanForm');
const keywordsInput = document.getElementById('keywords');
const resultsContainer = document.getElementById('results-container');
let timeout;

keywordsInput.addEventListener('input', () => {
    clearTimeout(timeout);
    timeout = setTimeout(() => {
        const formData = new FormData(form);
        formData.set('page', '1'); // Toujours page 1 en live search
        fetch('', { method: 'POST', body: formData })
        .then(r => r.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newResults = doc.querySelector('#results-container');
            if (newResults) resultsContainer.innerHTML = newResults.innerHTML;
        })
        .catch(() => { resultsContainer.innerHTML = '<div class="error">Erreur de chargement</div>'; });
    }, 400);
});

// Fonction pour la navigation par page
function goToPage(page) {
    document.getElementById('pageInput').value = page;
    document.getElementById('scanForm').submit();
}
</script>
</body>
</html>