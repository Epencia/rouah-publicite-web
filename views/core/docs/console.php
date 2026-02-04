<?php
// Script de surveillance des bases de données pour le SOC - Version unifiée
//session_start();

// === VERROU ANTI-DOUBLE EXÉCUTION ===
$lockFile = sys_get_temp_dir() . '/rouah_monitor.lock';

if (file_exists($lockFile)) {
    $age = time() - filemtime($lockFile);
    if ($age < 120) { // si verrou de moins de 2 minutes → on bloque
        die(json_encode(['error' => 'Monitoring déjà en cours...']));
    } else {
        // verrou ancien → on le supprime (process mort)
        unlink($lockFile);
    }
}

// Créer le verrou
touch($lockFile);
register_shutdown_function(function() use ($lockFile) {
    if (file_exists($lockFile)) unlink($lockFile);
});

class DatabaseMonitor {
    private $con;
    private $reports = [];
    private $alerts = [];
    private $performanceData = [];
    private $startTime;

    public function __construct() {
        $this->startTime = microtime(true);
        $this->connectToMainDatabase();
        require 'database/connexion.php';
    }

    private function connectToMainDatabase() {
        require 'database/database.php';
    }

    public function monitorAllDatabases() {
        try {
            require 'database/database.php';
            // Récupération de toutes les bases de données depuis base_acces
            $basesStmt = $this->con->prepare("SELECT ba.* FROM utilisateurs u JOIN base_users bu ON bu.utilisateur_id = u.utilisateur_id JOIN base_acces ba ON ba.code = bu.code WHERE u.utilisateur_id=:id");
        $basesStmt->bindParam(':id', $_SESSION['utilisateur_id']);
        $basesStmt->execute();
            $allDatabases = $basesStmt->fetchAll();

            if (empty($allDatabases)) {
                $this->addAlert("Aucune base de données configurée dans la table base_acces", "ALERTE");
                return;
            }

            $totalTables = 0;
            $totalRecords = 0;
            $totalSize = 0;
            $failedConnections = 0;

            foreach ($allDatabases as $db) {
                try {
                    $dbReport = $this->analyzeDatabase($db);
                    
                    $totalTables += $dbReport['table_count'];
                    $totalRecords += $dbReport['total_records'];
                    $totalSize += $dbReport['total_size'];
                    
                    // Générer un rapport pour cette base
                    $this->generateDatabaseReport($dbReport, $db);
                    
                } catch (PDOException $e) {
                    $failedConnections++;
                    $this->addAlert("Erreur connexion {$db['nom_base']}: " . $e->getMessage(), "CRITIQUE");
                    $this->generateErrorReport($db, $e->getMessage());
                }
            }

            // Générer les métriques globales
            $this->performanceData = [
                'databases_monitored' => count($allDatabases),
                'total_tables' => $totalTables,
                'total_records' => $totalRecords,
                'total_size_mb' => round($totalSize, 2),
                'failed_connections' => $failedConnections,
                'success_rate' => round((count($allDatabases) - $failedConnections) / count($allDatabases) * 100, 2),
                'execution_time' => round((microtime(true) - $this->startTime) * 1000, 2)
            ];

        } catch (Exception $e) {
            $this->addAlert("Erreur générale monitoring: " . $e->getMessage(), "CRITIQUE");
        }
    }

    private function analyzeDatabase($dbConfig) {
        $dsn = "mysql:host={$dbConfig['hote']};dbname={$dbConfig['nom_base']};charset=utf8mb4";
        $pdo = new PDO($dsn, $dbConfig['utilisateur'], $dbConfig['mot_passe'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);

        $report = [
            'database_name' => $dbConfig['nom_base'],
            'host' => $dbConfig['hote'],
            'user' => $dbConfig['utilisateur'],
            'password' => $dbConfig['mot_passe'],
            'code' => $dbConfig['code'],
            'table_count' => 0,
            'total_records' => 0,
            'total_size' => 0,
            'engine' => '',
            'tables' => [],
            'issues' => [],
            'performance_metrics' => []
        ];

        // Récupérer le moteur de base de données
        try {
            $engineStmt = $pdo->query("SELECT ENGINE FROM information_schema.ENGINES WHERE SUPPORT = 'DEFAULT'");
            $engineResult = $engineStmt->fetch();
            $report['engine'] = $engineResult['ENGINE'] ?? 'InnoDB';
        } catch (Exception $e) {
            $report['engine'] = 'Inconnu';
        }

        // Récupérer la liste des tables
        try {
            $tablesStmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
            $tables = $tablesStmt->fetchAll(PDO::FETCH_COLUMN);

            $report['table_count'] = count($tables);

            foreach ($tables as $table) {
                $tableAnalysis = $this->analyzeTable($pdo, $dbConfig['nom_base'], $table);
                $report['tables'][] = $tableAnalysis;
                $report['total_records'] += $tableAnalysis['record_count'];
                $report['total_size'] += $tableAnalysis['size_mb'];
            }
        } catch (Exception $e) {
            $report['issues'][] = [
                'type' => 'TABLE_ACCESS_ERROR',
                'severity' => 'ALERTE',
                'message' => "Erreur d'accès aux tables: " . $e->getMessage(),
                'table' => 'N/A',
                'value' => 0
            ];
        }

        // Vérifier les problèmes de performance
        $this->checkPerformanceIssues($pdo, $report);

        $pdo = null;
        return $report;
    }

    private function analyzeTable($pdo, $database, $table) {
        $tableAnalysis = [
            'table_name' => $table,
            'record_count' => 0,
            'size_mb' => 0,
            'column_count' => 0,
            'primary_key' => 'Aucune',
            'index_count' => 0,
            'columns' => []
        ];

        try {
            // Compter les enregistrements
            $countStmt = $pdo->query("SELECT COUNT(*) as count FROM `$table`");
            $countResult = $countStmt->fetch();
            $tableAnalysis['record_count'] = $countResult['count'] ?? 0;

            // Obtenir la taille de la table
            $sizeStmt = $pdo->query("
                SELECT 
                    ROUND((DATA_LENGTH + INDEX_LENGTH) / 1024 / 1024, 2) as size_mb,
                    TABLE_ROWS as estimated_rows
                FROM information_schema.TABLES 
                WHERE TABLE_SCHEMA = '$database' AND TABLE_NAME = '$table'
            ");
            $sizeResult = $sizeStmt->fetch();
            $tableAnalysis['size_mb'] = $sizeResult['size_mb'] ?? 0;

            // Analyser la structure de la table
            $structureStmt = $pdo->query("DESCRIBE `$table`");
            $columns = $structureStmt->fetchAll();
            $tableAnalysis['column_count'] = count($columns);
            $tableAnalysis['columns'] = array_column($columns, 'Field');

            // Récupérer la clé primaire
            try {
                $primaryKeyStmt = $pdo->query("SHOW KEYS FROM `$table` WHERE Key_name = 'PRIMARY'");
                $primaryKeys = $primaryKeyStmt->fetchAll();
                $tableAnalysis['primary_key'] = !empty($primaryKeys) ? $primaryKeys[0]['Column_name'] : 'Aucune';
            } catch (Exception $e) {
                $tableAnalysis['primary_key'] = 'Erreur';
            }

            // Compter les index
            try {
                $indexStmt = $pdo->query("SHOW INDEX FROM `$table`");
                $indexes = $indexStmt->fetchAll();
                $tableAnalysis['index_count'] = count(array_unique(array_column($indexes, 'Key_name')));
            } catch (Exception $e) {
                $tableAnalysis['index_count'] = 0;
            }

        } catch (Exception $e) {
            $tableAnalysis['error'] = $e->getMessage();
        }

        return $tableAnalysis;
    }

    private function checkPerformanceIssues($pdo, &$report) {
        $issues = [];

        foreach ($report['tables'] as $table) {
            if ($table['size_mb'] > 100) {
                $issues[] = [
                    'type' => 'LARGE_TABLE',
                    'severity' => 'ALERTE',
                    'message' => "Table {$table['table_name']} trop volumineuse: {$table['size_mb']}MB",
                    'table' => $table['table_name'],
                    'value' => $table['size_mb']
                ];
            }

            if ($table['record_count'] > 100000) {
                $issues[] = [
                    'type' => 'LARGE_RECORD_COUNT',
                    'severity' => 'ALERTE', 
                    'message' => "Table {$table['table_name']} a trop d'enregistrements: " . number_format($table['record_count']),
                    'table' => $table['table_name'],
                    'value' => $table['record_count']
                ];
            }

            if ($table['primary_key'] === 'Aucune') {
                $issues[] = [
                    'type' => 'NO_PRIMARY_KEY',
                    'severity' => 'ALERTE',
                    'message' => "Table {$table['table_name']} n'a pas de clé primaire",
                    'table' => $table['table_name'],
                    'value' => 0
                ];
            }
        }

        try {
            $processStmt = $pdo->query("SHOW PROCESSLIST");
            $processes = $processStmt->fetchAll();
            
            $longRunning = array_filter($processes, function($process) {
                return $process['Time'] > 30;
            });

            if (count($longRunning) > 0) {
                $issues[] = [
                    'type' => 'LONG_RUNNING_QUERIES',
                    'severity' => 'ÉLEVÉ',
                    'message' => count($longRunning) . " requêtes en cours d'exécution depuis plus de 30 secondes",
                    'value' => count($longRunning)
                ];
            }
        } catch (Exception $e) {
            // Ignorer si pas les permissions
        }

        if (!isset($report['issues'])) {
            $report['issues'] = [];
        }
        
        $report['issues'] = array_merge($report['issues'], $issues);
        $report['performance_metrics']['issue_count'] = count($report['issues']);
    }

    private function generateDatabaseReport($dbReport, $dbConfig) {
        $issueCount = isset($dbReport['issues']) ? count($dbReport['issues']) : 0;
        $status = ($issueCount === 0) ? 'NORMAL' : 'PROBLÈMES_DÉTECTÉS';

        $report = [
            'id' => uniqid(),
            'timestamp' => date('Y-m-d H:i:s'),
            'database' => $dbReport['database_name'],
            'host' => $dbReport['host'],
            'user' => $dbReport['user'],
            'password' => $dbReport['password'],
            'code' => $dbReport['code'],
            'table_count' => $dbReport['table_count'],
            'total_records' => $dbReport['total_records'],
            'total_size_mb' => round($dbReport['total_size'], 2),
            'engine' => $dbReport['engine'],
            'issue_count' => $issueCount,
            'status' => $status,
            'execution_time' => round((microtime(true) - $this->startTime) * 1000, 2),
            'tables' => $dbReport['tables'],
            'issues' => $dbReport['issues'] ?? []
        ];

        if (isset($dbReport['issues']) && is_array($dbReport['issues'])) {
            foreach ($dbReport['issues'] as $issue) {
                $this->addAlert($issue['message'], $issue['severity']);
            }
        }

        $this->reports[] = $report;
    }

    private function generateErrorReport($dbConfig, $error) {
        $this->reports[] = [
            'id' => uniqid(),
            'timestamp' => date('Y-m-d H:i:s'),
            'database' => $dbConfig['nom_base'],
            'host' => $dbConfig['hote'],
            'user' => $dbConfig['utilisateur'],
            'password' => $dbConfig['mot_passe'],
            'code' => $dbConfig['code'],
            'table_count' => 0,
            'total_records' => 0,
            'total_size_mb' => 0,
            'engine' => 'Inconnu',
            'issue_count' => 1,
            'status' => 'ERREUR_CONNEXION',
            'error_message' => $error,
            'execution_time' => 0,
            'tables' => [],
            'issues' => []
        ];
    }

    private function addAlert($message, $severity) {
        $this->alerts[] = [
            'timestamp' => date('H:i:s'),
            'message' => $message,
            'severity' => $severity
        ];
    }

    public function getReports() {
        return $this->reports;
    }

    public function getAlerts() {
        return $this->alerts;
    }

    public function getPerformanceData() {
        return $this->performanceData;
    }

    public function saveReportsToDatabase() {
    try {
        $this->con->exec("
            CREATE TABLE IF NOT EXISTS base_rapports (
                id INT AUTO_INCREMENT PRIMARY KEY,
                code_base VARCHAR(100) NOT NULL,
                hote_base VARCHAR(100) NOT NULL,
                nom_base VARCHAR(100) NOT NULL,
                utilisateur_base VARCHAR(100) NOT NULL,
                mot_passe_base VARCHAR(100) NOT NULL,
                taille_base DECIMAL(12,2) DEFAULT 0,
                moteur_base VARCHAR(100) DEFAULT 'Inconnu',
                nombre_tables INT DEFAULT 0,
                nom_table VARCHAR(200) NOT NULL,
                nombre_colonnes INT DEFAULT 0,
                nom_cleprimaire VARCHAR(100) DEFAULT 'Aucune',
                nombre_indexes INT DEFAULT 0,
                nombre_enregistrements BIGINT DEFAULT 0,
                taille_table DECIMAL(12,2) DEFAULT 0,
                anomalies TEXT,
                nombre_incidents INT DEFAULT 0,
                message_erreur TEXT,
                temps_execution DECIMAL(10,2) DEFAULT 0,
                horodatage_execution DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                statut VARCHAR(50) DEFAULT 'NORMAL',
                
                UNIQUE KEY uniq_table_per_base (code_base, nom_table),
                INDEX idx_code (code_base),
                INDEX idx_date (horodatage_execution),
                INDEX idx_statut (statut)
            ) ENGINE=InnoDB
        ");

        $stmt = $this->con->prepare("
            INSERT INTO base_rapports (
                code_base, hote_base, nom_base, utilisateur_base, mot_passe_base,
                taille_base, moteur_base, nombre_tables, nom_table, nombre_colonnes,
                nom_cleprimaire, nombre_indexes, nombre_enregistrements, taille_table,
                anomalies, nombre_incidents, message_erreur, temps_execution, statut
            ) VALUES (
                :code, :hote, :nom, :user, :pass,
                :taille_base, :moteur, :nb_tables, :table, :colonnes,
                :pk, :indexes, :rows, :taille_table,
                :anomalies, :incidents, :erreur, :temps, :statut
            )
            ON DUPLICATE KEY UPDATE
                hote_base = VALUES(hote_base),
                nom_base = VALUES(nom_base),
                utilisateur_base = VALUES(utilisateur_base),
                mot_passe_base = VALUES(mot_passe_base),
                taille_base = VALUES(taille_base),
                moteur_base = VALUES(moteur_base),
                nombre_tables = VALUES(nombre_tables),
                nombre_colonnes = VALUES(nombre_colonnes),
                nom_cleprimaire = VALUES(nom_cleprimaire),
                nombre_indexes = VALUES(nombre_indexes),
                nombre_enregistrements = VALUES(nombre_enregistrements),
                taille_table = VALUES(taille_table),
                anomalies = VALUES(anomalies),
                nombre_incidents = VALUES(nombre_incidents),
                message_erreur = VALUES(message_erreur),
                temps_execution = VALUES(temps_execution),
                statut = VALUES(statut),
                horodatage_execution = CURRENT_TIMESTAMP
        ");

        foreach ($this->reports as $report) {
            $tables = $report['tables'] ?? [];
            $issues = $report['issues'] ?? [];

            if (empty($tables)) {
                $stmt->execute([
                    ':code' => $report['code'],
                    ':hote' => $report['host'],
                    ':nom' => $report['database'],
                    ':user' => $report['user'],
                    ':pass' => $report['password'],
                    ':taille_base' => 0,
                    ':moteur' => 'Inconnu',
                    ':nb_tables' => 0,
                    ':table' => '__ERREUR_CONNEXION__',
                    ':colonnes' => 0,
                    ':pk' => 'N/A',
                    ':indexes' => 0,
                    ':rows' => 0,
                    ':taille_table' => 0,
                    ':anomalies' => $report['error_message'] ?? 'Connexion échouée',
                    ':incidents' => 1,
                    ':erreur' => $report['error_message'] ?? null,
                    ':temps' => $report['execution_time'],
                    ':statut' => 'ERREUR_CONNEXION'
                ]);
                continue;
            }

            foreach ($tables as $table) {
                $tableAnomalies = [];
                foreach ($issues as $issue) {
                    if (isset($issue['table']) && $issue['table'] === $table['table_name']) {
                        $tableAnomalies[] = $issue['message'];
                    }
                }

                $stmt->execute([
                    ':code' => $report['code'],
                    ':hote' => $report['host'],
                    ':nom' => $report['database'],
                    ':user' => $report['user'],
                    ':pass' => $report['password'],
                    ':taille_base' => $report['total_size_mb'],
                    ':moteur' => $report['engine'],
                    ':nb_tables' => $report['table_count'],
                    ':table' => $table['table_name'],
                    ':colonnes' => $table['column_count'],
                    ':pk' => $table['primary_key'],
                    ':indexes' => $table['index_count'],
                    ':rows' => $table['record_count'],
                    ':taille_table' => $table['size_mb'],
                    ':anomalies' => !empty($tableAnomalies) ? implode(' | ', $tableAnomalies) : null,
                    ':incidents' => count($tableAnomalies),
                    ':erreur' => null,
                    ':temps' => $report['execution_time'],
                    ':statut' => !empty($tableAnomalies) ? 'ANOMALIE' : 'NORMAL'
                ]);
            }
        }

        return true;

    } catch (Exception $e) {
        error_log("Erreur sauvegarde base_rapports: " . $e->getMessage());
        return false;
    }
}
}

// Gestion de l'authentification
$isLoggedIn = isset($_SESSION['utilisateur_id']);
$showLoginModal = !$isLoggedIn;
$errors = [];
$login = '';
$mdp = '';

// Traitement du formulaire de connexion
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
        require 'database/database.php';
        
        $req = $con->prepare('SELECT u.* FROM utilisateurs u JOIN base_users bu ON bu.utilisateur_id = u.utilisateur_id JOIN base_acces ba ON ba.code = bu.code WHERE (u.login = :login OR u.telephone = :login OR u.matricule = :login) AND u.mdp = :mdp AND u.etat = "Actif" GROUP BY u.utilisateur_id');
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

            $isLoggedIn = true;
            $showLoginModal = false;
            header("Refresh:0");
            
        } else {
            $errors['general'] = 'Nom d\'utilisateur ou mot de passe incorrect';
            $showLoginModal = true;
        }
    } else {
        $showLoginModal = true;
    }
}

// Gestion de la déconnexion
if (isset($_POST['deconnexion'])) {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();

    $isLoggedIn = false;
    $showLoginModal = true;
}

// Gestion des requêtes POST pour l'actualisation
// ====== ACTUALISATION LÉGÈRE (toutes les 30s) ======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['refresh'])) {
    header('Content-Type: application/json');
    require 'database/database.php';

    $reports = [];
    $alerts = [];
    $performanceData = [
        'databases_monitored' => 0,
        'total_tables' => 0,
        'total_records' => 0,
        'total_size_mb' => 0,
        'failed_connections' => 0,
        'success_rate' => 100,
        'execution_time' => 0
    ];

    // Lecture rapide des derniers rapports (pas de nouveau scan)
    $sql = "SELECT 
                nom_base,
                statut,
                SUM(taille_table) as taille_totale,
                SUM(nombre_enregistrements) as total_rows,
                COUNT(*) as nb_tables,
                MAX(horodatage_execution) as last_scan
            FROM base_rapports 
            WHERE horodatage_execution > DATE_SUB(NOW(), INTERVAL 1 HOUR)
            GROUP BY nom_base";

    $stmt = $con->query($sql);
    while ($row = $stmt->fetch()) {
        $reports[] = [
            'database' => $row['nom_base'],
            'table_count' => (int)$row['nb_tables'],
            'total_records' => (int)$row['total_rows'],
            'total_size_mb' => round($row['taille_totale'] ?? 0, 2),
            'engine' => 'MySQL',
            'status' => $row['statut'],
            'timestamp' => $row['last_scan'],
            'issues' => []
        ];
    }

    $performanceData['databases_monitored'] = count($reports);

    echo json_encode([
        'reports' => $reports,
        'alerts' => $alerts,
        'performanceData' => $performanceData,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit;
}

// ====== SCAN COMPLET (quand on clique sur le bouton) ======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['full_scan'])) {
    $monitor = new DatabaseMonitor();
    $monitor->monitorAllDatabases();
    $monitor->saveReportsToDatabase();

    header('Content-Type: application/json');
    echo json_encode([
        'reports' => $monitor->getReports(),
        'alerts' => $monitor->getAlerts(),
        'performanceData' => $monitor->getPerformanceData(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit;
}


// ============================================================================
// INTÉGRATION DU CODE BACKUP DANS LA CONSOLE
// ============================================================================

$backupAllDatabases = [];
$backupDatabaseTables = [];
$backupFailedDatabases = [];

// Récupérer les bases pour le backup
try {
    require 'database/database.php';

    $basesStmt = $con->prepare("SELECT ba.* FROM utilisateurs u JOIN base_users bu ON bu.utilisateur_id = u.utilisateur_id JOIN base_acces ba ON ba.code = bu.code WHERE u.utilisateur_id=:id");
        $basesStmt->bindParam(':id', $_SESSION['utilisateur_id']);
        $basesStmt->execute();
    $backupAllDatabases = $basesStmt->fetchAll();
    
    foreach ($backupAllDatabases as $db) {
        try {
            $dsn = "mysql:host={$db['hote']};dbname={$db['nom_base']};charset=utf8mb4";
            $pdo = new PDO($dsn, $db['utilisateur'], $db['mot_passe'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            
            $tablesStmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
            $tables = $tablesStmt->fetchAll(PDO::FETCH_COLUMN);
            $backupDatabaseTables[$db['nom_base']] = $tables;
            
            $pdo = null;
        } catch (PDOException $e) {
            $backupDatabaseTables[$db['nom_base']] = [];
            $backupFailedDatabases[] = $db['nom_base'];
        }
    }
} catch (Exception $e) {
    $backupError = "Erreur lors de la récupération des bases: " . $e->getMessage();
}

// Fonctions de sauvegarde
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

// Gestion des téléchargements backup
if (isset($_POST['download_database'])) {
    $database_name = $_POST['database_name'] ?? '';
    $db_config = null;
    
    foreach ($backupAllDatabases as $db) {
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
            $sql_content .= "-- Base de données : $database_name\n\n";
            
            $sql_content .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
            $sql_content .= "START TRANSACTION;\n";
            $sql_content .= "SET time_zone = \"+00:00\";\n\n";
            
            $tablesStmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
            $tables = $tablesStmt->fetchAll(PDO::FETCH_COLUMN);
            
            foreach ($tables as $table) {
                $sql_content .= backup_table($pdo, $table);
            }
            
            $sql_content .= "COMMIT;\n";
            
            header('Content-Type: application/sql');
            header('Content-Disposition: attachment; filename="' . $database_name . '_backup_' . date('Y-m-d_H-i-s') . '.sql"');
            echo $sql_content;
            exit;
            
        } catch (PDOException $e) {
            $backupError = "Erreur lors de la sauvegarde de la base $database_name: " . $e->getMessage();
        }
    }
}

if (isset($_POST['download_table'])) {
    $database_name = $_POST['database_name'] ?? '';
    $table_name = $_POST['table_name'] ?? '';
    $db_config = null;
    
    foreach ($backupAllDatabases as $db) {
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
            $backupError = "Erreur lors de la sauvegarde de la table $table_name: " . $e->getMessage();
        }
    }
}

if (isset($_POST['download_all_databases'])) {
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="all_databases_backup_' . date('Y-m-d_H-i-s') . '.sql"');
    
    $sql_content = "-- phpMyAdmin SQL Dump\n";
    $sql_content .= "-- version 5.2.1\n";
    $sql_content .= "-- https://www.phpmyadmin.net/\n";
    $sql_content .= "--\n";
    $sql_content .= "-- Hôte : " . $_SERVER['HTTP_HOST'] . "\n";
    $sql_content .= "-- Généré le : " . date('D d M Y à H:i:s') . "\n\n";
    $sql_content .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
    $sql_content .= "START TRANSACTION;\n";
    $sql_content .= "SET time_zone = \"+00:00\";\n\n";
    
    foreach ($backupAllDatabases as $db) {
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
            
            $tablesStmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
            $tables = $tablesStmt->fetchAll(PDO::FETCH_COLUMN);
            
            foreach ($tables as $table) {
                $sql_content .= backup_table($pdo, $table);
            }
            
            $pdo = null;
            
        } catch (PDOException $e) {
            $sql_content .= "-- ERREUR : Impossible de se connecter à la base {$db['nom_base']}\n";
            $sql_content .= "-- " . $e->getMessage() . "\n\n";
            continue;
        }
    }
    
    $sql_content .= "COMMIT;\n";
    
    echo $sql_content;
    exit;
}

// ============================================================================
// TRAITEMENT GITHUB AVEC DÉTECTION AJAX
// ============================================================================

$responseMsg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_sauvegarder'])) {
    $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
              strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    
    if ($isLoggedIn) {
        $token = trim($_POST["token"] ?? '');
        $repo_owner = trim($_POST["owner"] ?? '');
        $repo_name = trim($_POST["repo"] ?? '');
        $folder = trim($_POST["path"] ?? '');

        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            $responseMsg = "<div class='alert neon-red'>Aucun fichier valide envoyé.</div>";
        } else {
            $file_tmp = $_FILES['file']['tmp_name'];
            $filename = basename($_FILES['file']['name']);

            $folder = str_replace('\\', '/', $folder);
            $folder = trim($folder, '/');

            $path = !empty($folder) ? $folder . '/' . $filename : $filename;

            if (file_exists($file_tmp)) {
                $file_content = base64_encode(file_get_contents($file_tmp));

                $data = json_encode([
                    "message" => "Upload via Cyberpunk Interface",
                    "content" => $file_content
                ]);

                $url = "https://api.github.com/repos/$repo_owner/$repo_name/contents/$path";

                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_HTTPHEADER => [
                        "Authorization: Bearer $token",
                        "User-Agent: Cyberpunk PHP Script",
                        "Content-Type: application/json"
                    ],
                    CURLOPT_CUSTOMREQUEST => "PUT",
                    CURLOPT_POSTFIELDS => $data,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 30
                ]);

                $response = curl_exec($ch);
                $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($http_code == 201 || $http_code == 200) {
                    $responseMsg = "<div class='alert neon-green mt-3'>
                        <i class='fas fa-check-circle'></i> Fichier uploadé avec succès dans <strong>$repo_owner/$repo_name</strong><br>
                        Chemin : <strong>$path</strong>
                    </div>";
                } else {
                    $responseJson = json_decode($response, true);
                    $errorMessage = $responseJson['message'] ?? 'Erreur inconnue';
                    $responseMsg = "<div class='alert neon-red mt-3'>
                        <i class='fas fa-exclamation-triangle'></i> Erreur lors de l'envoi (Code: $http_code)<br>
                        Message: " . htmlspecialchars($errorMessage) . "
                    </div>";
                }
            } else {
                $responseMsg = "<div class='alert neon-red mt-3'><i class='fas fa-exclamation-triangle'></i> Fichier temporaire introuvable.</div>";
            }
        }
    } else {
        $responseMsg = "<div class='alert neon-red mt-3'><i class='fas fa-exclamation-triangle'></i> Vous devez être connecté pour effectuer cette action.</div>";
    }
    
    if ($isAjax) {
        echo $responseMsg;
        exit;
    }
}

// Mode normal - Affichage du dashboard OPTIMISÉ
if ($isLoggedIn) {
    // NE PAS lancer le monitoring automatiquement - chargement instantané
    $reports = [];
    $alerts = [];
    $performanceData = [
        'databases_monitored' => 0,
        'total_tables' => 0,
        'total_records' => 0,
        'total_size_mb' => 0,
        'failed_connections' => 0,
        'success_rate' => 0,
        'execution_time' => 0
    ];

    $dbCount = 0;
    $tableCount = 0;
    $recordCount = 0;
    $issueCount = 0;

    $chartData = [
        'labels' => ['00h', '04h', '08h', '12h', '16h', '20h', '24h'],
        'query_latency' => [12, 45, 89, 156, 203, 178, 214],
        'active_connections' => [5, 15, 25, 40, 35, 30, 20],
        'database_sizes' => [],
        'database_names' => []
    ];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Rouah Console | Surveillance des Bases de Données</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Roboto+Mono:wght@300;400;500;700&family=Orbitron:wght@600;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <?php include 'config/content.php'; ?>
  <style>
    :root {
      --bg: #0d1117;
      --dark: #161b22;
      --accent: #00ff9d;
      --red: #ff4757;
      --orange: #ffa502;
      --blue: #1e90ff;
      --purple: #9d4edd;
      --primary: #00eaff;
      --danger: #e60000;
      --warning: #ffae00;
      --success: #00ff4c;
      --bg-dark: #0a0a0a;
      --bg-darker: #050505;
      --bg-card: #111;
      --text: #f0f6fc;
      --green: #39ff14;
      --cyan: #00f5ff;
      --panel: #161b22;
      --border: #30363d;
    }
    body {
      margin: 0;
      background: var(--bg-dark);
      color: #c9d1d9;
      font-family: "Roboto Mono", monospace;
      overflow-x: hidden;
    }
    .dashboard-wrapper {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      padding: 12px;
    }
    .header {
      background: rgba(22,27,34,0.9);
      border: 0px solid var(--accent);
      border-radius: 8px;
      padding: 12px 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      box-shadow: 0 0 15px rgba(0,255,157,0.25);
      flex-wrap: wrap;
      gap: 10px;
    }
    .logo {
      font-family: "Orbitron";
      font-size: 1.6rem;
      color: var(--green);
    }
    .main-grid {
      flex: 1;
      display: grid;
      gap: 12px;
      margin-top: 12px;
      grid-template-columns: 2fr 1fr;
      grid-template-rows: auto auto;
    }
    @media(max-width: 992px) {
      .main-grid {
        grid-template-columns: 1fr;
        grid-template-rows: auto;
      }
    }
    .widget {
      background: rgba(22,27,34,0.95);
      border: 1px solid #30363d;
      border-radius: 10px;
      padding: 15px;
      box-shadow: 0 4px 16px rgba(0,0,0,0.6);
      overflow: hidden;
    }
    .widget-title {
     color: var(--accent);
      font-size: 1rem;
      margin-bottom: 10px;
      border-bottom: 1px solid var(--accent);
      padding-bottom: 5px;
    }
    #world-map {
      height: 320px;
      background: url('https://upload.wikimedia.org/wikipedia/commons/8/80/World_map_with_four_colour.png') center/cover;
      border-radius: 8px;
      position: relative;
    }
    @media (max-width: 768px) {
      #world-map {
        height: 240px;
      }
    }
    #radar-container {
      height: 320px;
      background: url('https://upload.wikimedia.org/wikipedia/commons/8/80/World_map_with_four_colour.png') center/cover;
      border-radius: 8px;
      position: relative;
    }
    @media (max-width: 768px) {
      #radar-container {
        height: 240px;
      }
    }
    .attack-dot {
      position: absolute;
      width: 12px;
      height: 12px;
      background: #ff4757;
      border-radius: 50%;
      box-shadow: 0 0 20px #ff4757;
      animation: pulse 2s infinite;
    }
    @keyframes pulse {
      from { transform: scale(1); opacity: 1; }
      to   { transform: scale(2.5); opacity: 0; }
    }
    .alert-card {
      background: rgba(255,71,87,0.15);
      border-left: 4px solid var(--red);
      margin-bottom: 8px;
      padding: 10px;
      border-radius: 4px;
      font-size: 0.85rem;
    }
    .alert-card.warning {
      background: rgba(255,165,2,0.15);
      border-left-color: var(--orange);
    }
    .alert-card.info {
      background: rgba(30,144,255,0.15);
      border-left-color: var(--blue);
    }
    #console {
      height: 300px;
      overflow-y: auto;
      font-size: 0.88rem;
    }
    @media(max-width: 768px) {
      #console { height: 220px; }
    }
    .chart-container {
      width: 100% !important;
      height: 260px !important;
    }
    #threatChart {
      width: 100% !important;
      height: 260px !important;
    }
    .footer {
      margin-top: 15px;
      text-align: center;
      color: #7d8590;
      font-size: 0.8rem;
    }
    .db-status {
      margin-top: 15px;
    }
    .db-status-item {
      background: rgba(30,144,255,0.1);
      border: 1px solid var(--blue);
      border-radius: 6px;
      padding: 8px 12px;
      font-size: 0.8rem;
      flex: 1;
      min-width: 120px;
    }
    .db-status-item.critical {
      background: rgba(255,71,87,0.15);
      border-color: var(--red);
    }
    .db-status-item.warning {
      background: rgba(255,165,2,0.15);
      border-color: var(--orange);
    }
    .table-responsive {
      max-height: 300px;
      overflow-y: auto;
    }
    .table-dark {
      background: rgba(13,17,23,0.8);
      font-size: 0.85rem;
    }
    .table-dark th {
      border-color: #30363d;
      color: var(--primary);
      font-size: 0.9rem;
      font-family: "Roboto Mono";
    }
    .table-dark td {
      border-color: #30363d;
    }
    .badge {
      font-size: 0.7rem;
    }
    .refresh-indicator {
      position: fixed;
      top: 20px;
      right: 20px;
      background: var(--accent);
      color: var(--bg);
      padding: 5px 10px;
      border-radius: 4px;
      font-size: 0.8rem;
      z-index: 1000;
      display: none;
    }
    .nav-menu {
      display: flex;
      justify-content: center;
      gap: 15px;
      margin-top: 5px;
      flex-wrap: wrap;
    }
    .nav-btn {
      background: rgba(30,144,255,0.1);
      border: 1px solid var(--blue);
      border-radius: 6px;
      padding: 10px 20px;
      color: var(--blue);
      cursor: pointer;
      transition: all 0.3s;
      font-size: 0.9rem;
      font-family: "Roboto Mono";
    }
    .nav-btn:hover {
      background: rgba(30,144,255,0.2);
      transform: translateY(-2px);
      box-shadow: 0 0 15px rgba(30,144,255,0.3);
    }
    .nav-btn.warning {
      background: rgba(255,165,2,0.1);
      border-color: var(--orange);
      color: var(--orange);
    }
    .nav-btn.warning:hover {
      background: rgba(255,165,2,0.2);
      box-shadow: 0 0 15px rgba(255,165,2,0.3);
    }
    .nav-btn.danger {
      background: rgba(255,71,87,0.1);
      border-color: var(--red);
      color: var(--red);
    }
    .nav-btn.danger:hover {
      background: rgba(255,71,87,0.2);
      box-shadow: 0 0 15px rgba(255,71,87,0.3);
    }
    .nav-btn.success {
      background: rgba(0,255,157,0.1);
      border-color: var(--accent);
      color: var(--accent);
    }
    .nav-btn.success:hover {
      background: rgba(0,255,157,0.2);
      box-shadow: 0 0 15px rgba(0,255,157,0.3);
    }
    .scan-line {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      height: 2px;
      background: var(--accent);
      box-shadow: 0 0 10px var(--accent);
      animation: scan 3s linear infinite;
      z-index: 1000;
      display: none;
    }
    .login-modal {
        background: rgba(5, 5, 5, 0.98);
        z-index: 9999;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .login-modal .modal-content2 {
        background: var(--panel);
        border: 2px solid var(--accent);
        box-shadow: 0 0 30px rgba(0, 234, 255, 0.5);
        color: var(--text);
        border-radius: 8px;
        overflow: hidden;
    }
    .login-modal .modal-header2 {
        border-bottom: 1px solid var(--accent);
        background: var(--bg-darker);
        padding: 16px;
    }
    .login-modal .modal-body {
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
        margin-bottom: 0.5rem;
    }
    .login-logo p {
        color: var(--cyan);
        font-size: 0.9rem;
    }
    .form-control-login {
        background: var(--bg-darker);
        border: 1px solid var(--accent);
        color: var(--text);
        padding: 12px 15px;
        margin-bottom: 1rem;
        font-family: 'Consolas', monospace;
        width: 100%;
        box-sizing: border-box;
        border-radius: 4px;
    }
    .form-control-login:focus {
        outline: none;
        box-shadow: 0 0 10px rgba(0, 234, 255, 0.5);
        background: var(--bg-darker);
        color: var(--text);
        border-color: var(--accent);
    }
    .form-control-login::placeholder {
        color: #bfbfbf;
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
        border-radius: 4px;
        font-family: 'Roboto Mono', monospace;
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
        font-size: 0.9rem;
    }
    .text-danger {
        color: var(--danger) !important;
        font-size: 0.9em;
        display: block;
        margin-top: 5px;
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
    .modal-content-custom {
        background: var(--panel);
        border: 1px solid var(--cyan);
        border-radius: 12px;
        color: var(--text);
    }
    .modal-header-custom {
        border-bottom: 1px solid var(--border);
        background: rgba(0, 245, 255, 0.1);
        padding: 20px;
    }
    .modal-title-custom {
        color: var(--cyan);
        font-family: 'Orbitron', sans-serif;
        margin: 0;
    }
    .btn-close-custom {
        color: var(--text);
        background: none;
        border: none;
        font-size: 1.5rem;
        opacity: 0.7;
    }
    .btn-close-custom:hover {
        opacity: 1;
        color: var(--red);
    }
    .form-control-custom {
        background: rgba(22,27,34,0.9);
        border: 1px solid #30363d;
        color: #c9d1d9;
    }
    .form-control-custom:focus {
        background: rgba(22,27,34,0.9);
        border-color: var(--accent);
        color: #c9d1d9;
        box-shadow: 0 0 10px rgba(0,255,157,0.2);
    }
    .btn-primary-custom {
        background: rgba(0,255,157,0.2);
        border: 1px solid var(--accent);
        color: var(--accent);
    }
    .btn-primary-custom:hover {
        background: rgba(0,255,157,0.3);
        border-color: var(--accent);
    }
    .modal-close {
        background: none;
        border: none;
        color: var(--text);
        font-size: 28px;
        cursor: pointer;
        opacity: 0.7;
        transition: all 0.2s;
    }
    .modal-close:hover {
        opacity: 1;
        color: var(--red);
    }
    #radar-container {
        position: relative;
        width: 100%;
        height: 340px;
        background: 
            radial-gradient(circle at center, rgba(10, 26, 47, 0.9) 0%, rgba(0, 0, 0, 0.95) 70%),
            repeating-linear-gradient(0deg, transparent 0px, transparent 1px, rgba(0, 255, 157, 0.03) 2px, transparent 3px);
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid rgba(0, 255, 157, 0.3);
        box-shadow: 
            inset 0 0 50px rgba(0, 255, 157, 0.1),
            0 0 30px rgba(0, 255, 157, 0.2);
    }
    #radarCanvas {
        width: 100%;
        height: 100%;
        image-rendering: crisp-edges;
        filter: 
            drop-shadow(0 0 10px #00ff9d)
            drop-shadow(0 0 20px rgba(0, 255, 157, 0.3));
    }
    .radar-blip {
        position: absolute;
        width: 14px;
        height: 14px;
        background: #00ff9d;
        border-radius: 50%;
        box-shadow: 
            0 0 15px #00ff9d,
            0 0 30px #00ff9d,
            inset 0 0 8px rgba(255, 255, 255, 0.8);
        transform: translate(-50%, -50%);
        animation: blipPulse 3s infinite;
        z-index: 10;
        border: 1px solid rgba(255, 255, 255, 0.6);
        transition: all 0.3s ease;
    }
    .radar-blip:hover {
        transform: translate(-50%, -50%) scale(1.8);
        box-shadow: 
            0 0 25px #00ff9d,
            0 0 50px #00ff9d,
            inset 0 0 12px rgba(255, 255, 255, 0.9);
        z-index: 20;
    }
    .radar-blip.warning {
        background: #ffa502;
        box-shadow: 
            0 0 15px #ffa502,
            0 0 30px #ffa502,
            inset 0 0 8px rgba(255, 255, 255, 0.8);
        animation: blipPulseWarning 2s infinite;
    }
    .radar-blip.warning:hover {
        box-shadow: 
            0 0 25px #ffa502,
            0 0 50px #ffa502,
            inset 0 0 12px rgba(255, 255, 255, 0.9);
    }
    .radar-blip.critical {
        background: #ff4757;
        box-shadow: 
            0 0 15px #ff4757,
            0 0 30px #ff4757,
            inset 0 0 8px rgba(255, 255, 255, 0.8);
        animation: blipPulseCritical 1.5s infinite;
    }
    .radar-blip.critical:hover {
        box-shadow: 
            0 0 25px #ff4757,
            0 0 50px #ff4757,
            inset 0 0 12px rgba(255, 255, 255, 0.9);
    }
    @keyframes blipPulse {
        0%, 100% { 
            transform: translate(-50%, -50%) scale(1); 
            opacity: 0.9; 
        }
        50% { 
            transform: translate(-50%, -50%) scale(1.4); 
            opacity: 1; 
        }
    }
    @keyframes blipPulseWarning {
        0%, 100% { 
            transform: translate(-50%, -50%) scale(1); 
            opacity: 0.9; 
        }
        50% { 
            transform: translate(-50%, -50%) scale(1.6); 
            opacity: 1; 
        }
    }
    @keyframes blipPulseCritical {
        0%, 100% { 
            transform: translate(-50%, -50%) scale(1); 
            opacity: 1; 
        }
        50% { 
            transform: translate(-50%, -50%) scale(1.8); 
            opacity: 1; 
            box-shadow: 
                0 0 20px #ff4757,
                0 0 40px #ff4757,
                inset 0 0 10px rgba(255, 255, 255, 0.9);
        }
    }
    #radar-legend {
        position: absolute;
        bottom: 15px;
        left: 50%;
        transform: translateX(-50%);
        background: rgba(0, 0, 0, 0.85);
        padding: 10px 20px;
        border-radius: 25px;
        border: 1px solid var(--accent);
        font-size: 0.8rem;
        color: var(--accent);
        backdrop-filter: blur(10px);
        box-shadow: 0 0 20px rgba(0, 255, 157, 0.3);
        display: flex;
        align-items: center;
        gap: 10px;
        z-index: 100;
    }
    .legend-item {
        display: flex;
        align-items: center;
        gap: 5px;
        margin: 0 10px;
    }
    .legend-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
    }
    .legend-normal { background: #00ff9d; }
    .legend-warning { background: #ffa502; }
    .legend-critical { background: #ff4757; }
    @keyframes scan {
        0% { transform: translateX(-100%); }
        100% { transform: translateX(100vw); }
    }
    .search-drawer {
        position: fixed;
        left: -400px;
        top: 0;
        width: 400px;
        height: 100vh;
        background: var(--panel);
        border-right: 2px solid var(--accent);
        z-index: 1000;
        transition: left 0.3s ease;
        overflow-y: auto;
    }
    .search-drawer.open {
        left: 0;
    }
    .search-container { max-width:1000px; margin:40px auto; padding:0 20px; }
    .MyForm { position:relative; }
    input[type=search] { width:100%; padding:18px 60px 18px 50px; font-size:1.2em; background:var(--panel); border:1px solid var(--border); border-radius:8px; color:var(--text); box-shadow:0 0 15px rgba(0,255,255,0.1); transition: all 0.3s; }
    input[type=search]:focus { outline:none; border-color:var(--cyan); box-shadow:0 0 20px rgba(0,255,255,0.4); }
    .search-icon { position:absolute; left:16px; top:50%; transform:translateY(-50%); color:var(--green); font-size:1.4em; }
    .drawer-header {
        background: rgba(0, 245, 255, 0.1);
        padding: 20px;
        border-bottom: 1px solid var(--border);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .drawer-close {
        background: none;
        border: none;
        color: var(--text);
        font-size: 24px;
        cursor: pointer;
    }
    .logo-container {
        display: flex;
        align-items: center;
        gap: 15px;
    }
    .nav-toggle {
        background: rgba(0, 245, 255, 0.1);
        border: 1px solid var(--accent);
        color: var(--accent);
        padding: 10px;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.3s;
    }
    .nav-toggle:hover {
        background: rgba(0, 245, 255, 0.2);
    }
    .backup-toggle {
        float: right;
        color: var(--cyan);
        cursor: pointer;
        font-size: 0.9em;
        padding: 5px 10px;
        border: 0px solid var(--cyan);
        border-radius: 4px;
    }
    .backup-section {
        background: rgba(0, 245, 255, 0.05);
        padding: 15px;
        margin-bottom: 15px;
        border-radius: 6px;
        border: 1px solid var(--cyan);
    }
    .btn-backup-all, .btn-backup-db, .btn-backup-table {
        background: var(--green);
        color: black;
        border: none;
        padding: 8px 15px;
        border-radius: 4px;
        cursor: pointer;
        font-size: 0.8em;
        margin: 2px;
    }
    .btn-backup-db {
        background: rgba(0,255,157,0.1);
        border: 1px solid var(--green);
        border-color: var(--accent);
        padding: 4px 8px;
        color: var(--accent);
    }
    .btn-backup-db:hover {
        background: rgba(0,255,157,0.2);
        box-shadow: 0 0 15px rgba(0,255,157,0.3);
    }
    .btn-backup-table {
        background: rgba(30,144,255,0.1);
        border: 1px solid var(--blue);
        border-radius: 6px;
        padding: 4px 8px;
        color: var(--blue);
        cursor: pointer;
        transition: all 0.3s;
        font-size: 0.7rem;
        font-family: "Roboto Mono";
    }
    .btn-backup-table:hover {
        background: rgba(30,144,255,0.2);
        transform: translateY(-2px);
        box-shadow: 0 0 15px rgba(30,144,255,0.3);
    }
    .search-result-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: 6px;
        margin-bottom: 10px;
        padding: 10px;
    }
    .search-result-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 8px;
    }
    .database-name {
        color: var(--cyan);
        font-weight: bold;
    }
    .table-name {
        color: var(--green);
    }
    .hl {
        background: var(--orange);
        color: black;
        padding: 2px 4px;
        border-radius: 2px;
        font-weight: bold;
    }
    .info-bar {
        background: var(--panel);
        border: 1px solid var(--border);
        border-radius: 8px;
        padding: 12px;
        margin: 20px 0;
        font-size: 0.95em;
        color: var(--cyan);
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
    }
    .databases-list {
        background: var(--panel);
        border: 1px solid var(--border);
        border-radius: 8px;
        padding: 12px;
        margin: 15px 0;
        font-size: 0.9em;
        color: var(--green);
    }
    .databases-list span {
        margin-right: 10px;
        display: inline-block;
        margin-bottom: 5px;
        background: rgba(57,255,20,0.1);
        padding: 2px 8px;
        border-radius: 4px;
    }
    .databases-list .failed {
        background: rgba(255,45,85,0.2);
        color: var(--red);
    }
    .card {
        background: var(--panel);
        border: 1px solid var(--border);
        border-radius: 8px;
        margin-bottom: 16px;
        overflow: hidden;
        transition: all 0.3s;
        box-shadow: 0 2px 8px rgba(0,0,0,0.3);
    }
    .card-header {
        background: rgba(57,255,20,0.1);
        padding: 12px 16px;
        border-bottom: 1px dashed var(--border);
        font-size: 0.9em;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .card-body {
        padding: 16px;
        line-height: 1.6;
    }
    .result-value {
        color: white;
        margin: 8px 0;
    }
    .details {
        margin-top: 12px;
        background: #0d1117;
        padding: 12px;
        border-radius: 6px;
        font-size: 0.9em;
        border: 1px dashed var(--border);
    }
    .pagination {
        text-align: center;
        margin: 30px 0;
        font-size: 1em;
        display: flex;
        justify-content: center;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .pagination a, .pagination .current, .pagination .dots {
        background: var(--panel);
        color: var(--text);
        border: 1px solid var(--border);
        padding: 8px 14px;
        border-radius: 6px;
        transition: all 0.2s;
        min-width: 44px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
    }
    .pagination a:hover {
        border-color: var(--cyan);
        background: var(--cyan);
        color: black;
    }
    .user-photo {
        width: 100px;
        height: 100px;
        object-fit: cover;
        border-radius: 50%;
        border: 3px solid var(--primary);
        margin: 0 auto 15px;
        display: block;
    }
    #githubSubmitBtn:disabled {
        opacity: 0.6 !important;
        cursor: not-allowed !important;
    }
    #githubSubmitBtn:not(:disabled):hover {
        background: rgba(0,255,157,0.3) !important;
        transform: translateY(-2px) !important;
    }
    .alert {
        animation: fadeIn 0.5s ease-in;
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .form-label .text-danger {
        color: var(--red) !important;
        font-size: 0.8em;
    }
    /* Styles pour le monitoring */
    .monitor-loading {
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: rgba(5, 5, 5, 0.95);
        border: 2px solid var(--accent);
        border-radius: 10px;
        padding: 30px;
        z-index: 10000;
        text-align: center;
        box-shadow: 0 0 30px rgba(0, 255, 157, 0.5);
    }
    .monitor-loading .spinner {
        font-size: 2rem;
        color: var(--accent);
        margin-bottom: 15px;
    }
    .monitor-loading .message {
        color: var(--accent);
        font-family: 'Roboto Mono', monospace;
    }
    .btn-disabled {
        opacity: 0.6 !important;
        cursor: not-allowed !important;
    }
  </style>
</head>
<body>

<!-- Scan Line -->
<div class="scan-line" id="scanLine"></div>

<!-- Modal de Connexion -->
<?php if ($showLoginModal): ?>
<div class="login-modal" id="loginModal">
    <div class="modal-content2">
        <div class="modal-header2">
            <h5 class="modal-title" style="color: var(--accent); font-family: 'Orbitron', sans-serif;">
                <i class="fas fa-user-shield"></i> ACCÈS SÉCURISÉ
            </h5>
        </div>
        <div class="modal-body">
            <div class="login-logo">
                <h2>ROUAH CONSOLE</h2>
                <p class="text-cyan" style="color:white">Système de Surveillance des Bases de Données</p>
            </div>

            <?php if (isset($errors['general'])): ?>
                <div class="login-error">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $errors['general']; ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="loginForm">
                <div class="mb-3">
                    <label class="form-label" style="color: var(--accent);">Identifiant</label>
                    <input type="text" name="login" class="form-control-login" 
                           value="<?php echo htmlspecialchars($login); ?>" 
                           placeholder="Votre identifiant" required autofocus>
                    <?php if (isset($errors['login'])): ?>
                        <small class="text-danger"><?php echo $errors['login']; ?></small>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label class="form-label" style="color: var(--accent);">Mot de passe</label>
                    <input type="password" name="mdp" class="form-control-login" 
                           placeholder="Votre mot de passe" required>
                    <?php if (isset($errors['mdp'])): ?>
                        <small class="text-danger"><?php echo $errors['mdp']; ?></small>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn-login" name="login_submit">
                    <i class="fas fa-sign-in-alt"></i> SE CONNECTER
                </button>
            </form>

            <div class="text-center mt-3">
                <small style="color:#666; opacity:0.7;">Surveillance ● Sécurité ● Sauvegarde</small>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Contenu principal (affiché seulement si connecté) -->
<?php if ($isLoggedIn): ?>

<div class="refresh-indicator" id="refreshIndicator">🔄 Actualisation...</div>

<div class="dashboard-wrapper">
  <!-- HEADER -->
  <div class="header">
    <div class="logo-container">
        <div class="logo">ROUAH CONSOLE</div>
    </div>
    <div class="status">
        <span class="text-success">● CONNECTÉ</span> |
        <span id="clock"></span> UTC 
    </div>
</div>


  <!-- MAIN GRID -->
  <div class="main-grid">
    <!-- RADAR -->
    <div class="widget">
      <div class="widget-title"><i class="fas fa-satellite-dish"></i> Radar de Surveillance des Bases de Données</div>
      <div id="radar-container">
        <canvas id="radarCanvas"></canvas>
        <div id="radar-legend"></div>
      </div>
      
      <div class="db-status">
        <div class="row">
          <div class="col-6 col-lg-3">
            <div class="db-status-item">
              <div>Bases Surveillées</div>
              <div class="text-info" id="db-count">0</div>
            </div>
          </div>
          <div class="col-6 col-lg-3 mb-3">
            <div class="db-status-item">
              <div>Tables Scannées</div>
              <div class="text-info" id="table-count">0</div>
            </div>
          </div>
          <div class="col-6 col-lg-3 mb-3">
            <div class="db-status-item">
              <div>Enreg. Totaux</div>
              <div class="text-info" id="record-count">0</div>
            </div>
          </div>
          <div class="col-6 col-lg-3 mb-3">
            <div class="db-status-item warning">
              <div>Problèmes Détectés</div>
              <div class="text-warning" id="issue-count">0</div>
            </div>
          </div>
        </div>
      </div>
      
      <!-- MENU DE NAVIGATION OPTIMISÉ -->
      <div class="nav-menu">
        <button class="nav-btn success" onclick="fullScan()" id="startMonitorBtn">
    <i class="fas fa-play"></i> Lancer Scan Complet
</button>
<button class="nav-btn warning" onclick="refreshData()" id="refreshBtn" style="display:none;">
    <i class="fas fa-sync-alt"></i> Actualiser (30s)
</button>
        <button class="nav-btn warning" onclick="refreshData()" id="refreshBtn" style="display:none;">
          <i class="fas fa-sync-alt"></i> Actualiser
        </button>
        <button class="nav-btn" onclick="openProfileModal()">
          <i class="fas fa-user"></i> Profil
        </button>
        <button class="nav-btn success" onclick="openGithubModal()">
          <i class="fas fa-database"></i> Sauvegarde
        </button>
        <form method="POST" style="display: inline;">
          <button type="submit" name="deconnexion" class="nav-btn danger">
            <i class="fas fa-sign-out-alt"></i> Déconnexion
          </button>
        </form>
      </div>
    </div>

    <!-- ALERTES -->
    <div class="widget">
      <div class="widget-title"><i class="fas fa-exclamation-triangle"></i> Incidents de Bases de Données</div>
      <div id="alerts">
        <!-- Dynamiquement rempli par JavaScript -->
      </div>
    </div>

    <!-- CONSOLE SIEM -->
    <div class="widget">
      <div class="widget-title"><i class="fas fa-terminal"></i> Journal de Surveillance</div>
      <pre id="console" class="mb-0"></pre>
    </div>

    <!-- DEUXIÈME GRAPHIQUE - TOP 15 TABLES VOLUMINEUSES -->
    <div class="widget">
      <div class="widget-title"><i class="fas fa-sort-amount-down"></i> Top 15 des Tables les Plus Volumineuses</div>
      <div class="chart-container">
        <canvas id="topTablesChart"></canvas>
      </div>
    </div>

    <!-- DATABASE DETAILS -->
    <div class="widget">
      <div class="widget-title">
        <i class="fas fa-database"></i> Détails des Bases de Données 
        <span class="backup-toggle" onclick="downloadAllDatabases()">
          <i class="fas fa-download"></i> Télécharger
        </span>
      </div>
      <div class="table-responsive">
        <table class="table table-dark table-hover">
          <thead>
            <tr>
              <th>Base de Données</th>
              <th>Tables</th>
              <th>Enregistrements</th>
              <th>Taille</th>
              <th>Moteur</th>
              <th>Statut</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="db-details">
            <!-- Dynamiquement rempli par JavaScript -->
          </tbody>
        </table>
      </div>
    </div>

    <!-- RECENT REPORTS -->
    <div class="widget">
      <div class="widget-title"><i class="fas fa-file-alt"></i> Rapports de Surveillance Récents</div>
      <div class="table-responsive">
        <table class="table table-dark table-hover">
          <thead>
            <tr>
              <th>Heure</th>
              <th>Base de Données</th>
              <th>Problème</th>
              <th>Sévérité</th>
            </tr>
          </thead>
          <tbody id="reports-table">
            <!-- Dynamiquement rempli par JavaScript -->
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- FOOTER -->
  <div class="footer">
    ROUAH © <?php echo date("Y"); ?> • Système de Surveillance des Bases de Données 
  </div>
</div>

<!-- Modal de Profil -->
<div class="modal fade" id="profileModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content modal-content-custom">
      <div class="modal-header modal-header-custom">
        <h5 class="modal-title modal-title-custom">
          <i class="fas fa-user"></i> PROFIL UTILISATEUR
        </h5>
        <button type="button" class="btn-close-custom" data-bs-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body">
        <div class="text-center mb-4">
          <?php if (empty($_SESSION['photo'])): ?>
            <i class="fas fa-user-circle fa-4x" style="color: var(--accent);"></i>
          <?php else: ?>
            <img src="data:<?php echo $_SESSION['type']; ?>;base64,<?php echo base64_encode($_SESSION['photo']); ?>" 
            alt="Agent" class="user-photo">
          <?php endif; ?>
          <h4 class="mt-3"><?php echo htmlspecialchars($_SESSION['nom_prenom'] ?? 'Utilisateur'); ?></h4>
          <p class="text" style="color: var(--accent);"><?php echo htmlspecialchars($_SESSION['role'] ?? 'Rôle non défini'); ?></p>
        </div>
        
        <div class="row">
          <div class="col-md-6">
            <strong style="color: var(--accent);">Identifiant:</strong>
            <p><?php echo htmlspecialchars($_SESSION['login'] ?? 'N/A'); ?></p>
          </div>
          <div class="col-md-6">
            <strong style="color: var(--accent);">Email:</strong>
            <p><?php echo htmlspecialchars($_SESSION['email'] ?? 'N/A'); ?></p>
          </div>
          <div class="col-md-6">
            <strong style="color: var(--accent);">Téléphone:</strong>
            <p><?php echo htmlspecialchars($_SESSION['telephone'] ?? 'N/A'); ?></p>
          </div>
          <div class="col-md-6">
            <strong style="color: var(--accent);">Matricule:</strong>
            <p><?php echo htmlspecialchars($_SESSION['matricule'] ?? 'N/A'); ?></p>
          </div>
          <div class="col-12">
            <strong style="color: var(--accent);">Date d'inscription:</strong>
            <p><?php echo htmlspecialchars($_SESSION['date_saisie'] ?? 'N/A'); ?></p>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal de GitHub -->
<div class="modal fade" id="githubModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content modal-content-custom">
      <div class="modal-header modal-header-custom">
        <h5 class="modal-title modal-title-custom">
          <i class="fas fa-cloud-upload-alt"></i> SAUVEGARDE GITHUB
        </h5>
        <button type="button" class="btn-close-custom" data-bs-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body">
        <?php if ($isLoggedIn): ?>
          <div id="githubResponseMessage">
            <?php if (!empty($responseMsg) && !isset($_SERVER['HTTP_X_REQUESTED_WITH'])): ?>
              <?= $responseMsg ?>
            <?php endif; ?>
          </div>
          
          <form method="POST" enctype="multipart/form-data" id="githubForm">
            <div class="mb-3">
              <label class="form-label" style="color: var(--accent);">
                <i class="fas fa-key"></i> Token GitHub *
              </label>
              <input type="text" class="form-control-login" name="token" id="githubToken" 
                     placeholder="ghp_..." required>
            </div>

            <div class="mb-3">
              <label class="form-label" style="color: var(--accent);">
                <i class="fas fa-user"></i> Nom du propriétaire (Owner) *
              </label>
              <input type="text" class="form-control-login" name="owner" id="githubOwner" 
                     placeholder="votre-username" required>
            </div>

            <div class="mb-3">
              <label class="form-label" style="color: var(--accent);">
                <i class="fas fa-book"></i> Nom du repository *
              </label>
              <input type="text" class="form-control-login" name="repo" id="githubRepo" 
                     placeholder="nom-du-repo" required>
            </div>

            <div class="mb-3">
              <label class="form-label" style="color: var(--accent);">
                <i class="fas fa-file"></i> Fichier à envoyer *
              </label>
              <input type="file" class="form-control-login" name="file" id="githubFile" 
                     accept="*/*" required>
            </div>

            <div class="mb-3">
              <label class="form-label" style="color: var(--accent);">
                <i class="fas fa-folder"></i> Dossier dans le repo (optionnel)
              </label>
              <input type="text" class="form-control-login" name="path" id="githubPath" 
                     placeholder="ex: dossier/sous-dossier">
            </div>

            <button type="button" id="githubSubmitBtn" class="nav-btn w-100 mt-2" style="opacity: 0.6; cursor: not-allowed;">
              <i class="fas fa-cloud-upload-alt"></i> Envoyer vers GitHub
            </button>
          </form>
        <?php else: ?>
          <div class="alert neon-red text-center">
            <i class="fas fa-exclamation-triangle"></i> Vous devez être connecté pour utiliser cette fonctionnalité.
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php endif; ?>

<!-- SCRIPTS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Données initiales depuis PHP
<?php if ($isLoggedIn): ?>
let reports = <?php echo json_encode($reports); ?>;
let alerts = <?php echo json_encode($alerts); ?>;
let performanceData = <?php echo json_encode($performanceData); ?>;
<?php else: ?>
let reports = [];
let alerts = [];
let performanceData = {};
<?php endif; ?>

// Variables globales pour le monitoring
let isMonitoring = false;
let monitoringInterval = null;
let monitoringStarted = false;

// GESTION DU DRAWER SEARCH
const searchToggle = document.getElementById('searchToggle');
const searchDrawer = document.getElementById('searchDrawer');
const drawerClose = document.getElementById('drawerClose');

if (searchToggle && searchDrawer && drawerClose) {
    searchToggle.addEventListener('click', () => {
        searchDrawer.classList.add('open');
    });

    drawerClose.addEventListener('click', () => {
        searchDrawer.classList.remove('open');
    });
}

// HORLOGE
setInterval(() => {
  const clock = document.getElementById('clock');
  if (clock) {
    clock.textContent = new Date().toISOString().slice(0,19).replace("T"," ");
  }
}, 1000);

// CONSOLE SIEM - avec message d'accueil
const consoleEl = document.getElementById("console");
let currentLogIndex = 0;

function addConsoleLog() {
  const welcomeLogs = [
    "[SYSTEM] Rouah Console initialisée",
    "[SYSTEM] Session utilisateur authentifiée",
    "[INFO] Prêt à surveiller les bases de données",
    "[INFO] Cliquez sur 'Lancer la surveillance' pour démarrer"
  ];
  
  const monitoringLogs = [
    "[INFO] Surveillance des bases de données démarrée",
    "[INFO] Analyse de toutes les bases configurées",
    ...alerts.map(alert => `[${alert.severity}] ${alert.message}`),
    "[INFO] Cycle de surveillance terminé"
  ];

  const allLogs = monitoringStarted ? monitoringLogs : welcomeLogs;

  if (currentLogIndex < allLogs.length && consoleEl) {
    const entry = document.createElement("div");
    const raw = allLogs[currentLogIndex];
    const lvl = raw.match(/\[(.*?)\]/)[1];
    entry.className = lvl === "CRITIQUE" ? "text-danger" :
                      lvl === "ÉLEVÉ" ? "text-warning" :
                      lvl === "ALERTE" ? "text-warning" :
                      "text-info";
    entry.textContent = `[${new Date().toISOString().slice(11,19)}] ${raw}`;
    consoleEl.appendChild(entry);
    consoleEl.scrollTop = consoleEl.scrollHeight;
    currentLogIndex++;
  }
}

// Démarrer les logs de console
setInterval(addConsoleLog, 1800);

// GRAPHIQUES
let topTablesChart;

function initCharts() {
    // Graphique 2: Top 15 des tables volumineuses (Bar)
    const topTablesCtx = document.getElementById("topTablesChart");
    if (topTablesCtx) {
        topTablesChart = new Chart(topTablesCtx, {
            type: "bar",
            data: {
                labels: [],
                datasets: [{
                    label: 'Taille (Mo)',
                    data: [],
                    backgroundColor: '#00ff9d',
                    borderColor: '#00cc7d',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: {
                        display: false
                    },
                    title: {
                        display: true,
                        text: 'Tables les plus volumineuses',
                        color: '#00ff9d',
                        font: {
                            family: 'Roboto Mono',
                            size: 12
                        }
                    }
                },
                scales: {
                    x: {
                        ticks: { color: '#c9d1d9' },
                        grid: { color: 'rgba(201,209,217,0.1)' },
                        title: {
                            display: true,
                            text: 'Taille (Mo)',
                            color: '#c9d1d9'
                        }
                    },
                    y: {
                        ticks: { 
                            color: '#c9d1d9',
                            font: {
                                size: 10
                            }
                        },
                        grid: { color: 'rgba(201,209,217,0.1)' }
                    }
                }
            }
        });
    }
}

// Fonction pour mettre à jour l'interface avec les données
function updateDashboardWithData(data) {
  if (data && data.reports) {
    reports = data.reports || [];
    alerts = data.alerts || [];
    performanceData = data.performanceData || {};
    
    // Mettre à jour les compteurs seulement si on a des données
    if (performanceData.databases_monitored > 0) {
        updateCounters();
        updateCharts();
        updateDatabaseDetails();
        updateAlerts();
        updateReportsTable();
        updateRadarBlips();
    }
  }
}

function updateCounters() {
    const dbCountEl = document.getElementById('db-count');
    const tableCountEl = document.getElementById('table-count');
    const recordCountEl = document.getElementById('record-count');
    const issueCountEl = document.getElementById('issue-count');
    
    if (dbCountEl) dbCountEl.textContent = performanceData.databases_monitored || 0;
    if (tableCountEl) tableCountEl.textContent = performanceData.total_tables || 0;
    if (recordCountEl) recordCountEl.textContent = (performanceData.total_records || 0).toLocaleString();
    if (issueCountEl) issueCountEl.textContent = performanceData.failed_connections || 0;
}

// Mettre à jour les graphiques avec les données
function updateCharts() {
    if (!topTablesChart) return;

    // Graphique 2: Top 15 des tables volumineuses
    const allTables = [];
    reports.forEach(report => {
        report.tables.forEach(table => {
            allTables.push({
                name: `${report.database}.${table.table_name}`,
                size: table.size_mb
            });
        });
    });

    // Trier par taille et prendre le top 15
    const topTables = allTables
        .sort((a, b) => b.size - a.size)
        .slice(0, 15);

    const tableLabels = topTables.map(t => t.name);
    const tableSizes = topTables.map(t => t.size);

    topTablesChart.data.labels = tableLabels;
    topTablesChart.data.datasets[0].data = tableSizes;
    topTablesChart.update();
}

// Suite du code JavaScript manquant
function downloadTable(database, table) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '';
    
    const dbInput = document.createElement('input');
    dbInput.type = 'hidden';
    dbInput.name = 'database_name';
    dbInput.value = database;
    
    const tableInput = document.createElement('input');
    tableInput.type = 'hidden';
    tableInput.name = 'table_name';
    tableInput.value = table;
    
    form.appendChild(dbInput);
    form.appendChild(tableInput);
    document.body.appendChild(form);
    form.submit();
}

function downloadDatabase(database) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '';
    
    const dbInput = document.createElement('input');
    dbInput.type = 'hidden';
    dbInput.name = 'database_name';
    dbInput.value = database;
    
    form.appendChild(dbInput);
    document.body.appendChild(form);
    form.submit();
}

function downloadAllDatabases() {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '';
    
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'download_all_databases';
    input.value = '1';
    
    form.appendChild(input);
    document.body.appendChild(form);
    form.submit();
}

function updateAlerts() {
    const alertsEl = document.getElementById('alerts');
    if (!alertsEl) return;
    
    alertsEl.innerHTML = '';
    
    if (alerts.length === 0) {
        alertsEl.innerHTML = '<div class="alert-card info">Aucun incident détecté</div>';
        return;
    }
    
    alerts.slice(0, 10).forEach(alert => {
        const alertCard = document.createElement('div');
        alertCard.className = `alert-card ${alert.severity === 'CRITIQUE' ? '' : 
                              alert.severity === 'ÉLEVÉ' ? 'warning' : 'info'}`;
        alertCard.innerHTML = `
            <strong>${alert.timestamp}</strong> - ${alert.message}
            <span class="badge bg-${alert.severity === 'CRITIQUE' ? 'danger' : 
                                  alert.severity === 'ÉLEVÉ' ? 'warning' : 'info'} float-end">
                ${alert.severity}
            </span>
        `;
        alertsEl.appendChild(alertCard);
    });
}

function updateReportsTable() {
    const reportsTableEl = document.getElementById('reports-table');
    if (!reportsTableEl) return;
    
    reportsTableEl.innerHTML = '';
    
    reports.slice(0, 10).forEach(report => {
        const issues = report.issues || [];
        const mainIssue = issues.length > 0 ? issues[0].message : 'Aucun problème détecté';
        const severity = issues.length > 0 ? issues[0].severity : 'INFO';
        
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${report.timestamp}</td>
            <td>${report.database}</td>
            <td>${mainIssue.substring(0, 50)}${mainIssue.length > 50 ? '...' : ''}</td>
            <td><span class="badge bg-${severity === 'CRITIQUE' ? 'danger' : 
                                      severity === 'ÉLEVÉ' ? 'warning' : 'info'}">${severity}</span></td>
        `;
        reportsTableEl.appendChild(row);
    });
}

// RADAR FUNCTIONS
function updateRadarBlips() {
    const radarContainer = document.getElementById('radar-container');
    if (!radarContainer) return;
    
    // Clear existing blips
    const existingBlips = document.querySelectorAll('.radar-blip');
    existingBlips.forEach(blip => blip.remove());
    
    // Add new blips based on database status
    reports.forEach((report, index) => {
        const blip = document.createElement('div');
        blip.className = 'radar-blip';
        
        // Determine blip type based on status
        if (report.status === 'ERREUR_CONNEXION') {
            blip.classList.add('critical');
        } else if (report.status === 'PROBLÈMES_DÉTECTÉS') {
            blip.classList.add('warning');
        }
        
        // Random position for demo (in a real app, this would be based on actual metrics)
        const angle = (index / reports.length) * 2 * Math.PI;
        const distance = 30 + Math.random() * 60; // 30-90% from center
        
        const x = 50 + Math.cos(angle) * distance;
        const y = 50 + Math.sin(angle) * distance;
        
        blip.style.left = `${x}%`;
        blip.style.top = `${y}%`;
        
        // Tooltip with database info
        blip.title = `${report.database}\nStatus: ${report.status}\nTables: ${report.table_count}`;
        
        radarContainer.appendChild(blip);
    });
    
    // Update radar legend
    updateRadarLegend();
}

function updateRadarLegend() {
    const legendEl = document.getElementById('radar-legend');
    if (!legendEl) return;
    
    const normalCount = reports.filter(r => r.status === 'NORMAL').length;
    const warningCount = reports.filter(r => r.status === 'PROBLÈMES_DÉTECTÉS').length;
    const criticalCount = reports.filter(r => r.status === 'ERREUR_CONNEXION').length;
    
    legendEl.innerHTML = `
        <div class="legend-item">
            <span class="legend-dot legend-normal"></span>
            Normal: ${normalCount}
        </div>
        <div class="legend-item">
            <span class="legend-dot legend-warning"></span>
            Avertissement: ${warningCount}
        </div>
        <div class="legend-item">
            <span class="legend-dot legend-critical"></span>
            Critique: ${criticalCount}
        </div>
    `;
}

// MONITORING FUNCTIONS
function startMonitoring() {
    if (isMonitoring) return;
    
    const startBtn = document.getElementById('startMonitorBtn');
    const refreshBtn = document.getElementById('refreshBtn');
    const scanLine = document.getElementById('scanLine');
    
    if (startBtn) startBtn.style.display = 'none';
    if (refreshBtn) refreshBtn.style.display = 'inline-block';
    if (scanLine) scanLine.style.display = 'block';
    
    isMonitoring = true;
    monitoringStarted = true;
    
    // Show loading indicator
    showLoadingIndicator();
    
    // First immediate refresh
    refreshData();
    
    // Then set up interval for periodic refreshing
    monitoringInterval = setInterval(refreshData, 30000); // Refresh every 30 seconds
    
    addConsoleLog(); // Trigger console update
}

function fullScan() {
    if (isMonitoring) return;

    const btn = document.getElementById('startMonitorBtn');
    const refreshBtn = document.getElementById('refreshBtn');
    
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Scan en cours...';

    showLoadingIndicator();

    fetch('', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'full_scan=true'
    })
    .then(r => r.json())
    .then(data => {
        updateDashboardWithData(data);
        hideLoadingIndicator();
        
        btn.innerHTML = '<i class="fas fa-check"></i> Scan terminé !';
        refreshBtn.style.display = 'inline-block';
        btn.style.display = 'none';

        // Démarre les actualisations légères toutes les 30s
        if (!monitoringInterval) {
            monitoringInterval = setInterval(refreshData, 30000);
        }
    })
    .catch(err => {
        console.error(err);
        hideLoadingIndicator();
        btn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Échec du scan';
        btn.disabled = false;
    });
}

function refreshData() {
    const refreshIndicator = document.getElementById('refreshIndicator');
    if (refreshIndicator) {
        refreshIndicator.style.display = 'block';
        setTimeout(() => {
            refreshIndicator.style.display = 'none';
        }, 2000);
    }
    
    fetch('', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'refresh=true'
    })
    .then(response => response.json())
    .then(data => {
        updateDashboardWithData(data);
        hideLoadingIndicator();
    })
    .catch(error => {
        console.error('Error refreshing data:', error);
        hideLoadingIndicator();
        
        // Fallback to initial data
        updateDashboardWithData({
            reports: reports,
            alerts: alerts,
            performanceData: performanceData
        });
    });
}

function showLoadingIndicator() {
    // Remove existing loading indicator if any
    hideLoadingIndicator();
    
    const loadingDiv = document.createElement('div');
    loadingDiv.className = 'monitor-loading';
    loadingDiv.id = 'monitorLoading';
    loadingDiv.innerHTML = `
        <div class="spinner">
            <i class="fas fa-satellite-dish fa-spin"></i>
        </div>
        <div class="message">Surveillance des bases de données en cours...</div>
    `;
    
    document.body.appendChild(loadingDiv);
}

function hideLoadingIndicator() {
    const loadingDiv = document.getElementById('monitorLoading');
    if (loadingDiv) {
        loadingDiv.remove();
    }
}



// MODAL FUNCTIONS
function openProfileModal() {
    const profileModal = new bootstrap.Modal(document.getElementById('profileModal'));
    profileModal.show();
}

function openGithubModal() {
    const githubModal = new bootstrap.Modal(document.getElementById('githubModal'));
    githubModal.show();
}

// GITHUB FORM VALIDATION
document.addEventListener('DOMContentLoaded', function() {
    const githubForm = document.getElementById('githubForm');
    const githubSubmitBtn = document.getElementById('githubSubmitBtn');
    const githubResponseMessage = document.getElementById('githubResponseMessage');
    
    if (githubForm && githubSubmitBtn) {
        githubSubmitBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Validation des champs requis
            const token = document.getElementById('githubToken').value.trim();
            const owner = document.getElementById('githubOwner').value.trim();
            const repo = document.getElementById('githubRepo').value.trim();
            const file = document.getElementById('githubFile').files[0];
            
            if (!token || !owner || !repo || !file) {
                githubResponseMessage.innerHTML = '<div class="alert neon-red mt-3"><i class="fas fa-exclamation-triangle"></i> Tous les champs obligatoires doivent être remplis.</div>';
                return;
            }
            
            // Afficher un indicateur de chargement
            const originalText = githubSubmitBtn.innerHTML;
            githubSubmitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Envoi en cours...';
            githubSubmitBtn.disabled = true;
            
            // Utiliser FormData directement depuis le formulaire
            const formData = new FormData(githubForm);
            formData.append('btn_sauvegarder', 'true');
            
            // Envoyer la requête AJAX
            fetch('', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Erreur réseau: ' + response.status);
                }
                return response.text();
            })
            .then(html => {
                githubResponseMessage.innerHTML = html;
                
                // Réinitialiser le formulaire en cas de succès
                if (html.includes('neon-green') || html.includes('fa-check-circle')) {
                    githubForm.reset();
                    
                    // Masquer automatiquement le message de succès après 5 secondes
                    setTimeout(() => {
                        if (githubResponseMessage.innerHTML.includes('neon-green')) {
                            githubResponseMessage.innerHTML = '';
                        }
                    }, 5000);
                }
            })
            .catch(error => {
                githubResponseMessage.innerHTML = '<div class="alert neon-red mt-3"><i class="fas fa-exclamation-triangle"></i> Erreur réseau: ' + error.message + '</div>';
            })
            .finally(() => {
                githubSubmitBtn.innerHTML = originalText;
                githubSubmitBtn.disabled = false;
            });
        });
    }
    
    // Nettoyer les messages quand le modal est fermé
    const githubModal = document.getElementById('githubModal');
    if (githubModal) {
        githubModal.addEventListener('hidden.bs.modal', function() {
            if (githubResponseMessage) {
                githubResponseMessage.innerHTML = '';
            }
            // Réinitialiser le formulaire
            if (githubForm) {
                githubForm.reset();
            }
        });
        
        // Réinitialiser à l'ouverture du modal
        githubModal.addEventListener('show.bs.modal', function() {
            if (githubResponseMessage) {
                githubResponseMessage.innerHTML = '<?= addslashes($responseMsg) ?>';
            }
        });
    }
    
    // Validation en temps réel des champs
    const requiredFields = ['githubToken', 'githubOwner', 'githubRepo', 'githubFile'];
    requiredFields.forEach(fieldId => {
        const field = document.getElementById(fieldId);
        if (field) {
            field.addEventListener('input', function() {
                validateGitHubForm();
            });
        }
    });
    
    function validateGitHubForm() {
        if (!githubSubmitBtn) return;
        
        const token = document.getElementById('githubToken').value.trim();
        const owner = document.getElementById('githubOwner').value.trim();
        const repo = document.getElementById('githubRepo').value.trim();
        const file = document.getElementById('githubFile').files[0];
        
        const isValid = token && owner && repo && file;
        githubSubmitBtn.disabled = !isValid;
        
        if (!isValid) {
            githubSubmitBtn.style.opacity = '0.6';
            githubSubmitBtn.style.cursor = 'not-allowed';
        } else {
            githubSubmitBtn.style.opacity = '1';
            githubSubmitBtn.style.cursor = 'pointer';
        }
    }
    
    // Initial validation
    validateGitHubForm();
        // Initialize charts
    initCharts();
    
    // Initial dashboard update with existing data
    updateDashboardWithData({
        reports: reports,
        alerts: alerts,
        performanceData: performanceData
    });
    
    // Initialize radar
    updateRadarBlips();

});

// CANVAS RADAR ANIMATION
function initRadarCanvas() {
    const canvas = document.getElementById('radarCanvas');
    if (!canvas) return;
    
    const ctx = canvas.getContext('2d');
    const width = canvas.width = canvas.offsetWidth;
    const height = canvas.height = canvas.offsetHeight;
    const centerX = width / 2;
    const centerY = height / 2;
    const maxRadius = Math.min(width, height) / 2 - 20;
    
    let rotation = 0;
    
    function drawRadar() {
        // Clear canvas
        ctx.clearRect(0, 0, width, height);
        
        // Draw concentric circles
        ctx.strokeStyle = 'rgba(0, 255, 157, 0.2)';
        ctx.lineWidth = 1;
        
        for (let i = 1; i <= 4; i++) {
            const radius = (maxRadius / 4) * i;
            ctx.beginPath();
            ctx.arc(centerX, centerY, radius, 0, 2 * Math.PI);
            ctx.stroke();
        }
        
        // Draw crosshairs
        ctx.strokeStyle = 'rgba(0, 255, 157, 0.3)';
        ctx.beginPath();
        ctx.moveTo(centerX, centerY - maxRadius);
        ctx.lineTo(centerX, centerY + maxRadius);
        ctx.moveTo(centerX - maxRadius, centerY);
        ctx.lineTo(centerX + maxRadius, centerY);
        ctx.stroke();
        
        // Draw scanning line
        ctx.strokeStyle = 'rgba(0, 255, 157, 0.8)';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(centerX, centerY);
        ctx.lineTo(
            centerX + Math.cos(rotation) * maxRadius,
            centerY + Math.sin(rotation) * maxRadius
        );
        ctx.stroke();
        
        // Draw scan arc
        const gradient = ctx.createRadialGradient(centerX, centerY, 0, centerX, centerY, maxRadius);
        gradient.addColorStop(0, 'rgba(0, 255, 157, 0.1)');
        gradient.addColorStop(1, 'rgba(0, 255, 157, 0)');
        
        ctx.fillStyle = gradient;
        ctx.beginPath();
        ctx.moveTo(centerX, centerY);
        ctx.arc(centerX, centerY, maxRadius, rotation - 0.3, rotation + 0.3);
        ctx.closePath();
        ctx.fill();
        
        // Update rotation
        rotation += 0.02;
        if (rotation > 2 * Math.PI) {
            rotation = 0;
        }
        
        requestAnimationFrame(drawRadar);
    }
    
    drawRadar();
}

// Initialize radar canvas when page loads
window.addEventListener('load', initRadarCanvas);

// Responsive handling
window.addEventListener('resize', function() {
    initRadarCanvas();
    if (topTablesChart) {
        topTablesChart.resize();
    }
});

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl + R to refresh
    if (e.ctrlKey && e.key === 'r') {
        e.preventDefault();
        if (isMonitoring) {
            refreshData();
        }
    }
    
    // Ctrl + M to start monitoring
    if (e.ctrlKey && e.key === 'm') {
        e.preventDefault();
        if (!isMonitoring) {
            startMonitoring();
        }
    }
    
    // Escape to close search drawer
    if (e.key === 'Escape') {
        const searchDrawer = document.getElementById('searchDrawer');
        if (searchDrawer && searchDrawer.classList.contains('open')) {
            searchDrawer.classList.remove('open');
        }
    }
});

function updateDatabaseDetails() {
  const dbDetailsEl = document.getElementById('db-details');
  if (!dbDetailsEl) return;
  
  dbDetailsEl.innerHTML = '';
  
  reports.forEach(report => {
    const statusClass = report.status === 'NORMAL' ? 'success' : 
                       report.status === 'ERREUR_CONNEXION' ? 'danger' : 'warning';
    const statusText = report.status === 'NORMAL' ? 'Normal' : 
                      report.status === 'ERREUR_CONNEXION' ? 'Erreur Connexion' : 'Problèmes Détectés';
    
    const row = document.createElement('tr');
    row.innerHTML = `
      <td>${report.database}</td>
      <td>${report.table_count}</td>
      <td>${report.total_records.toLocaleString()}</td>
      <td>${report.total_size_mb} MB</td>
      <td>${report.engine}</td>
      <td><span class="badge bg-${statusClass}">${statusText}</span></td>
      <td>
        <button class="btn-backup-db" onclick="downloadDatabase('${report.database}')">
          <i class="fas fa-download"></i> Tout
        </button>
        ${report.tables.slice(0, 3).map(table => `
          <button class="btn-backup-table" onclick="downloadTable('${report.database}', '${table.table_name}')">
            <i class="fas fa-table"></i> ${table.table_name}
          </button>
        `).join('')}
        ${report.tables.length > 3 ? `
          <button class="btn-backup-table" onclick="showAllTables('${report.database}')">
            <i class="fas fa-ellipsis-h"></i> +${report.tables.length - 3}
          </button>
        ` : ''}
      </td>
    `;
    dbDetailsEl.appendChild(row);
  });
}

// Fonction pour afficher toutes les tables d'une base (modal)
function showAllTables(databaseName) {
  const report = reports.find(r => r.database === databaseName);
  if (!report) return;
  
  // Créer un modal pour afficher toutes les tables
  const modalId = 'tablesModal';
  let modal = document.getElementById(modalId);
  
  if (!modal) {
    modal = document.createElement('div');
    modal.id = modalId;
    modal.className = 'modal fade';
    modal.innerHTML = `
      <div class="modal-dialog modal-lg">
        <div class="modal-content modal-content-custom">
          <div class="modal-header modal-header-custom">
            <h5 class="modal-title modal-title-custom">
              <i class="fas fa-table"></i> Tables de ${databaseName}
            </h5>
            <button type="button" class="btn-close-custom" data-bs-dismiss="modal">&times;</button>
          </div>
          <div class="modal-body">
            <div class="table-responsive">
              <table class="table table-dark table-hover">
                <thead>
                  <tr>
                    <th>Table</th>
                    <th>Enregistrements</th>
                    <th>Taille (MB)</th>
                    <th>Colonnes</th>
                    <th>Clé Primaire</th>
                    <th>Index</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="tablesModalBody">
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    `;
    document.body.appendChild(modal);
  }
  
  // Remplir le contenu du modal
  const modalBody = document.getElementById('tablesModalBody');
  modalBody.innerHTML = '';
  
  report.tables.forEach(table => {
    const row = document.createElement('tr');
    row.innerHTML = `
      <td>${table.table_name}</td>
      <td>${table.record_count.toLocaleString()}</td>
      <td>${table.size_mb}</td>
      <td>${table.column_count}</td>
      <td>${table.primary_key}</td>
      <td>${table.index_count}</td>
      <td>
        <button class="btn-backup-table" onclick="downloadTable('${databaseName}', '${table.table_name}')">
          <i class="fas fa-download"></i> Sauvegarder
        </button>
        <button class="btn-backup-table" onclick="showTableStructure('${databaseName}', '${table.table_name}')">
          <i class="fas fa-info-circle"></i> Structure
        </button>
      </td>
    `;
    modalBody.appendChild(row);
  });
  
  // Afficher le modal
  const bootstrapModal = new bootstrap.Modal(modal);
  bootstrapModal.show();
}

// Fonction pour afficher la structure détaillée d'une table
function showTableStructure(databaseName, tableName) {
  const report = reports.find(r => r.database === databaseName);
  if (!report) return;
  
  const table = report.tables.find(t => t.table_name === tableName);
  if (!table) return;
  
  const modalId = 'tableStructureModal';
  let modal = document.getElementById(modalId);
  
  if (!modal) {
    modal = document.createElement('div');
    modal.id = modalId;
    modal.className = 'modal fade';
    modal.innerHTML = `
      <div class="modal-dialog modal-lg">
        <div class="modal-content modal-content-custom">
          <div class="modal-header modal-header-custom">
            <h5 class="modal-title modal-title-custom">
              <i class="fas fa-info-circle"></i> Structure de ${databaseName}.${tableName}
            </h5>
            <button type="button" class="btn-close-custom" data-bs-dismiss="modal">&times;</button>
          </div>
          <div class="modal-body">
            <div class="row mb-3">
              <div class="col-md-3">
                <strong style="color: var(--accent);">Enregistrements:</strong>
                <div>${table.record_count.toLocaleString()}</div>
              </div>
              <div class="col-md-3">
                <strong style="color: var(--accent);">Taille:</strong>
                <div>${table.size_mb} MB</div>
              </div>
              <div class="col-md-3">
                <strong style="color: var(--accent);">Colonnes:</strong>
                <div>${table.column_count}</div>
              </div>
              <div class="col-md-3">
                <strong style="color: var(--accent);">Index:</strong>
                <div>${table.index_count}</div>
              </div>
            </div>
            <div class="mb-3">
              <strong style="color: var(--accent);">Clé Primaire:</strong>
              <div>${table.primary_key}</div>
            </div>
            <div>
              <strong style="color: var(--accent);">Colonnes:</strong>
              <div class="mt-2">
                ${table.columns ? table.columns.map(col => 
                  `<span class="badge bg-secondary me-1">${col}</span>`
                ).join('') : 'N/A'}
              </div>
            </div>
            ${table.error ? `
              <div class="alert neon-red mt-3">
                <i class="fas fa-exclamation-triangle"></i> Erreur d'analyse: ${table.error}
              </div>
            ` : ''}
          </div>
        </div>
      </div>
    `;
    document.body.appendChild(modal);
  }
  
  const bootstrapModal = new bootstrap.Modal(modal);
  bootstrapModal.show();
}

// Fonction pour exporter les données au format CSV
function exportToCSV() {
  let csvContent = "Base de données,Tables,Enregistrements,Taille (MB),Moteur,Statut\n";
  
  reports.forEach(report => {
    const row = [
      `"${report.database}"`,
      report.table_count,
      report.total_records,
      report.total_size_mb,
      `"${report.engine}"`,
      `"${report.status}"`
    ].join(',');
    
    csvContent += row + '\n';
  });
  
  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
  const link = document.createElement('a');
  const url = URL.createObjectURL(blob);
  
  link.setAttribute('href', url);
  link.setAttribute('download', `surveillance_bases_${new Date().toISOString().slice(0,10)}.csv`);
  link.style.visibility = 'hidden';
  
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
}

// Fonction pour filtrer les bases de données par statut
function filterDatabases(status) {
  const dbDetailsEl = document.getElementById('db-details');
  if (!dbDetailsEl) return;
  
  const rows = dbDetailsEl.getElementsByTagName('tr');
  
  for (let row of rows) {
    if (status === 'all') {
      row.style.display = '';
    } else {
      const statusBadge = row.querySelector('.badge');
      if (statusBadge) {
        const rowStatus = statusBadge.textContent.toLowerCase();
        const shouldShow = 
          (status === 'normal' && rowStatus === 'normal') ||
          (status === 'warning' && rowStatus === 'problèmes détectés') ||
          (status === 'error' && rowStatus === 'erreur connexion');
        
        row.style.display = shouldShow ? '' : 'none';
      }
    }
  }
}

// Ajouter les boutons de filtre dans l'interface
function addFilterButtons() {
  const widget = document.querySelector('.widget:has(#db-details)');
  if (!widget) return;
  
  const title = widget.querySelector('.widget-title');
  if (!title) return;
  
  // Vérifier si les boutons de filtre existent déjà
  if (title.querySelector('.filter-buttons')) return;
  
  const filterButtons = document.createElement('div');
  filterButtons.className = 'filter-buttons mt-2';
  filterButtons.innerHTML = `
    <small>Filtrer: </small>
    <button class="btn-backup-table btn-sm active" onclick="filterDatabases('all')">Tous</button>
    <button class="btn-backup-table btn-sm" onclick="filterDatabases('normal')">Normal</button>
    <button class="btn-backup-table btn-sm" onclick="filterDatabases('warning')">Avertissement</button>
    <button class="btn-backup-table btn-sm" onclick="filterDatabases('error')">Erreur</button>
    <button class="btn-backup-table btn-sm" onclick="exportToCSV()">
      <i class="fas fa-file-csv"></i> Exporter CSV
    </button>
  `;
  
  title.appendChild(filterButtons);
}


// Fonction pour afficher les problèmes d'une base de données
function showDatabaseIssues(databaseName) {
  const report = reports.find(r => r.database === databaseName);
  if (!report || !report.issues || report.issues.length === 0) return;
  
  const modalId = 'issuesModal';
  let modal = document.getElementById(modalId);
  
  if (!modal) {
    modal = document.createElement('div');
    modal.id = modalId;
    modal.className = 'modal fade';
    modal.innerHTML = `
      <div class="modal-dialog modal-lg">
        <div class="modal-content modal-content-custom">
          <div class="modal-header modal-header-custom">
            <h5 class="modal-title modal-title-custom">
              <i class="fas fa-exclamation-triangle"></i> Problèmes détectés - ${databaseName}
            </h5>
            <button type="button" class="btn-close-custom" data-bs-dismiss="modal">&times;</button>
          </div>
          <div class="modal-body">
            <div id="issuesModalBody"></div>
          </div>
        </div>
      </div>
    `;
    document.body.appendChild(modal);
  }
  
  const modalBody = document.getElementById('issuesModalBody');
  modalBody.innerHTML = '';
  
  report.issues.forEach((issue, index) => {
    const issueCard = document.createElement('div');
    issueCard.className = `alert-card ${issue.severity === 'CRITIQUE' ? '' : 
                          issue.severity === 'ÉLEVÉ' ? 'warning' : 'info'} mb-2`;
    issueCard.innerHTML = `
      <strong>#${index + 1} - ${issue.type}</strong>
      <br>${issue.message}
      ${issue.table ? `<br><small>Table: ${issue.table}</small>` : ''}
      ${issue.value ? `<br><small>Valeur: ${issue.value}</small>` : ''}
      <span class="badge bg-${issue.severity === 'CRITIQUE' ? 'danger' : 
                              issue.severity === 'ÉLEVÉ' ? 'warning' : 'info'} float-end">
        ${issue.severity}
      </span>
    `;
    modalBody.appendChild(issueCard);
  });
  
  const bootstrapModal = new bootstrap.Modal(modal);
  bootstrapModal.show();
}

// Exporter les nouvelles fonctions
window.showAllTables = showAllTables;
window.showTableStructure = showTableStructure;
window.exportToCSV = exportToCSV;
window.filterDatabases = filterDatabases;
window.showDatabaseIssues = showDatabaseIssues;

// Export functions to global scope for HTML onclick handlers
window.downloadTable = downloadTable;
window.downloadDatabase = downloadDatabase;
window.downloadAllDatabases = downloadAllDatabases;
window.startMonitoring = startMonitoring;
window.refreshData = refreshData;
window.openProfileModal = openProfileModal;
window.openGithubModal = openGithubModal;
</script>
</body>
</html>