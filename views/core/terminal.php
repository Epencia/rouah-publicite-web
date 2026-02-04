<?php
//session_start();
require 'database/database.php';

/*********************************
 * AUTH & DÉCONNEXION
 *********************************/
if (isset($_POST['deconnexion'])) {
    session_destroy();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}
$isLoggedIn = isset($_SESSION['utilisateur_id']);
$errors = [];
$login = '';
$mdp = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_submit'])) {
    $login = trim($_POST['login'] ?? '');
    $mdp = trim($_POST['mdp'] ?? '');
    if (!$login) $errors['login'] = 'Le champ Utilisateur est obligatoire';
    if (!$mdp) $errors['mdp'] = 'Le champ Mot de passe est obligatoire';
    if (empty($errors)) {
        $req = $con->prepare('SELECT u.* FROM utilisateurs u WHERE (u.login = :login OR u.telephone = :login OR u.matricule = :login) AND u.mdp = :mdp AND u.etat = "Actif" AND u.role="Superviseur"');
        $req->bindParam(':login', $login);
        $req->bindParam(':mdp', $mdp);
        $req->execute();
        $user = $req->fetch();
        if ($user) {
            foreach ($user as $k => $v) $_SESSION[$k] = $v;
            $isLoggedIn = true;
        } else {
            $errors['general'] = 'Nom d\'utilisateur ou mot de passe incorrect';
        }
    }
}

/*********************************
 * SCAN QR - RECHERCHE CARTE (AJAX)
 *********************************/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['card_number'])) {
    // Nettoyage du numéro
    $cardNumber = trim($_POST['card_number']);
    $cardNumber = preg_replace('/[^\d]/', '', $cardNumber);

    if (empty($cardNumber)) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Numéro de carte requis ou invalide']);
        exit;
    }

    $response = [
        'cardNumber' => $cardNumber,
        'cardInfo' => null,
        'userInfo' => null,
        'tablesData' => []
    ];

    try {
        // 1. Chercher la carte par son numéro
        $stmt = $con->prepare("SELECT * FROM cartes WHERE numero_carte = ?");
        $stmt->execute([$cardNumber]);
        $cardInfo = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($cardInfo) {
            $response['cardInfo'] = $cardInfo;
            
            // 2. Récupérer l'utilisateur_id depuis la carte
            $userId = $cardInfo['utilisateur_id'];
            
            // 3. Chercher l'utilisateur avec cet utilisateur_id
            $userStmt = $con->prepare("SELECT * FROM utilisateurs WHERE utilisateur_id = ?");
            $userStmt->execute([$userId]);
            $userInfo = $userStmt->fetch(PDO::FETCH_ASSOC);

            if ($userInfo) {
                $response['userInfo'] = $userInfo;
                $matricule = $userInfo['matricule'] ?? null;

                // 4. Rechercher toutes les données liées à cet utilisateur_id
                $tables = ['annonces', 'articles', 'transactions', 'commandes', 'caisses', 'societes', 'licences', 'geolocalisation', 'registres', 'audits', 'visiteurs'];

                foreach ($tables as $table) {
                    try {
                        $checkStmt = $con->query("SHOW TABLES LIKE '$table'");
                        if ($checkStmt->fetch()) {
                            // Obtenir les colonnes de la table
                            $colsStmt = $con->query("SHOW COLUMNS FROM `$table`");
                            $columns = $colsStmt->fetchAll(PDO::FETCH_COLUMN, 0);

                            $whereClauses = [];
                            $params = [];

                            // Recherche par utilisateur_id (prioritaire)
                            if (in_array('utilisateur_id', $columns)) {
                                $whereClauses[] = 'utilisateur_id = ?';
                                $params[] = $userId;
                            }
                            
                            // Recherche aussi par matricule si disponible
                            if ($matricule && in_array('matricule', $columns)) {
                                $whereClauses[] = 'matricule = ?';
                                $params[] = $matricule;
                            }

                            if (!empty($whereClauses)) {
                                $whereSql = implode(' OR ', $whereClauses);
                                $tableStmt = $con->prepare("SELECT * FROM `$table` WHERE $whereSql LIMIT 50");
                                $tableStmt->execute($params);
                                $tableData = $tableStmt->fetchAll(PDO::FETCH_ASSOC);

                                if (!empty($tableData)) {
                                    $response['tablesData'][$table] = $tableData;
                                }
                            }
                        }
                    } catch (Exception $e) {
                        continue;
                    }
                }
                
                // 5. Ajouter aussi la table cartes si elle contient d'autres cartes du même utilisateur
                try {
                    $cartesStmt = $con->prepare("SELECT * FROM cartes WHERE utilisateur_id = ?");
                    $cartesStmt->execute([$userId]);
                    $cartesUser = $cartesStmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (!empty($cartesUser)) {
                        $response['tablesData']['cartes'] = $cartesUser;
                    }
                } catch (Exception $e) {
                    // Ignorer si erreur
                }
                
            } else {
                $response['error'] = 'Utilisateur non trouvé pour cette carte';
            }
        } else {
            $response['error'] = 'Numéro de carte non trouvé';
        }
    } catch (Exception $e) {
        $response['error'] = 'Erreur de base de données: ' . $e->getMessage();
    }

    // Envoi du JSON et arrêt total
    header('Content-Type: application/json');
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/*********************************
 * ENVOI DE NOTIFICATION EXPO
 *********************************/
$notificationStatus = '';
// Récupérer la liste des tokens pour le select
$tokensList = [];
try {
    $tokensQuery = $con->query("
        SELECT ut.push_token, u.utilisateur_id, u.nom_prenom, u.matricule 
        FROM user_tokens ut 
        LEFT JOIN utilisateurs u ON ut.utilisateur_id = u.utilisateur_id 
        WHERE u.etat = 'Actif'
        ORDER BY u.nom_prenom
    ");
    $tokensList = $tokensQuery->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // La table user_tokens n'existe peut-être pas encore
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['envoyez_notification'])) {
    // Fonction pour envoyer une notification push via l'API d'Expo
    function sendPushNotification($expo_push_token, $title, $body, $data = []) {
        $url = 'https://exp.host/--/api/v2/push/send';
        $payload = [
            'to' => $expo_push_token,
            'sound' => 'default',
            'title' => $title,
            'body' => $body,
            'data' => $data,
            'priority' => 'high'
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'Accept-encoding: gzip, deflate',
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http_code !== 200) {
            return ['status' => 'error', 'error' => "Erreur HTTP $http_code: $response"];
        }

        $result = json_decode($response, true);
        if (isset($result['errors'])) {
            return ['status' => 'error', 'errors' => $result['errors']];
        }

        return ['status' => 'ok', 'receiptId' => $result['data']['id'] ?? null];
    }
    
    $expoToken = $_POST['expoToken'] ?? '';
    $notificationTitle = $_POST['notificationTitle'] ?? '';
    $notificationBody = $_POST['notificationBody'] ?? '';
    
    if (!empty($expoToken) && !empty($notificationTitle)) {
        $result = sendPushNotification($expoToken, $notificationTitle, $notificationBody, [
            'source' => 'ROUAH_INTELLIGENCE',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        
        if ($result['status'] === 'ok') {
            $notificationStatus = '<div class="alert alert-success">✅ Notification envoyée avec succès !</div>';
        } else {
            $notificationStatus = '<div class="alert alert-danger">❌ Erreur: ' . ($result['error'] ?? 'Échec de l\'envoi') . '</div>';
        }
    } else {
        $notificationStatus = '<div class="alert alert-warning">⚠️ Veuillez remplir tous les champs</div>';
    }
}

/*********************************
 * RECHERCHE DANS LES BASES
 *********************************/
$searchResults = [];
$searchStats = [];
$keywords = '';
$currentPage = 1;
$resultsPerPage = 5;
$totalPages = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search_submit'])) {
    $keywords = trim($_POST['keywords'] ?? '');
    
    if (!empty($keywords)) {
        // Récupération de toutes les bases de données depuis base_acces
        $basesStmt = $con->query("SELECT * FROM base_acces");
        $allDatabases = $basesStmt->fetchAll();

        if (empty($allDatabases)) {
            $searchError = "Aucune base de données configurée dans la table base_acces";
        } else {
            // Calcul des statistiques pour les graphiques
            $tableStats = [];
            $columnStats = [];
            $dataTypes = [];
            $searchPatterns = [];
            $databaseStats = [];
            $hourlyStats = [];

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
                    continue;
                }
            }
            
            // Pagination
            $totalResults = count($allResults);
            $totalPages = ceil($totalResults / $resultsPerPage);
            $currentPage = isset($_POST['page']) ? max(1, min((int)$_POST['page'], $totalPages)) : 1;
            $offset = ($currentPage - 1) * $resultsPerPage;
            
            $searchResults = array_slice($allResults, $offset, $resultsPerPage);
            
            // Préparer les statistiques pour l'affichage
            $searchStats = [
                'total' => $totalResults,
                'databases' => $databaseStats,
                'tables' => $tableStats,
                'columns' => $columnStats,
                'dataTypes' => $dataTypes,
                'patterns' => $searchPatterns,
                'hourly' => $hourlyStats
            ];
        }
    }
}

/*********************************
 * DONNÉES UTILISATEUR
 *********************************/
$users = $con->query("SELECT utilisateur_id, matricule, nom_prenom FROM utilisateurs ORDER BY nom_prenom")->fetchAll(PDO::FETCH_ASSOC);
$selected_id = $_POST['utilisateur_id'] ?? null;
$currentUser = null;
$stats = [];
$tablesData = [];
$tables = ['annonces','articles','transactions','commandes','cartes','licences','user_tokens','contacts','caisses'];

if ($selected_id) {
    $stmt = $con->prepare("SELECT * FROM utilisateurs WHERE utilisateur_id = ?");
    $stmt->execute([$selected_id]);
    $currentUser = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($currentUser) {
        $matricule = $currentUser['matricule'] ?? null;
        foreach ($tables as $table) {
            try {
                // Vérifier si la table existe
                $checkTable = $con->query("SHOW TABLES LIKE '$table'")->fetch();
                if ($checkTable) {
                    // Obtenir les colonnes de la table
                    $colsStmt = $con->query("SHOW COLUMNS FROM `$table`");
                    $cols = [];
                    while ($col = $colsStmt->fetch(PDO::FETCH_ASSOC)) {
                        $cols[] = $col['Field'];
                    }
                    
                    $where = []; $params = [];
                    if (in_array('utilisateur_id', $cols)) { 
                        $where[] = 'utilisateur_id = ?'; 
                        $params[] = $selected_id; 
                    }
                    if ($matricule && in_array('matricule', $cols)) { 
                        $where[] = 'matricule = ?'; 
                        $params[] = $matricule; 
                    }
                    
                    if ($where) {
                        $sqlWhere = implode(' OR ', $where);
                        $countStmt = $con->prepare("SELECT COUNT(*) FROM `$table` WHERE $sqlWhere");
                        $countStmt->execute($params);
                        $stats[$table] = $countStmt->fetchColumn();

                        $dataStmt = $con->prepare("SELECT * FROM `$table` WHERE $sqlWhere LIMIT 10");
                        $dataStmt->execute($params);
                        $tablesData[$table] = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
                    } else {
                        $stats[$table] = 0;
                    }
                } else {
                    $stats[$table] = 0;
                }
            } catch (Exception $e) {
                $stats[$table] = 0;
            }
        }
    }
}

/*********************************
 * DONNÉES GEOLOCALISATION (Menaces & Positions)
 *********************************/
$menacesData = [];
$positionsData = [];

// Récupérer les menaces (couleur = 'red')
try {
    $menacesQuery = $con->query("
        SELECT g.*, u.nom_prenom, u.matricule 
        FROM geolocalisation g 
        LEFT JOIN utilisateurs u ON g.utilisateur_id = u.utilisateur_id 
        WHERE g.couleur = 'red' AND g.etat_geoip = 'Actif'
        ORDER BY g.date DESC, g.heure DESC
        LIMIT 50
    ");
    $menacesData = $menacesQuery->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // La table geolocalisation n'existe peut-être pas encore
}

// Récupérer les positions récentes groupées par utilisateur
try {
    $positionsQuery = $con->query("
        SELECT g.*, u.nom_prenom, u.matricule 
        FROM geolocalisation g 
        LEFT JOIN utilisateurs u ON g.utilisateur_id = u.utilisateur_id 
        WHERE g.etat_geoip = 'Actif'
        ORDER BY g.date DESC, g.heure DESC
    ");
    $allPositions = $positionsQuery->fetchAll(PDO::FETCH_ASSOC);
    
    // Grouper par utilisateur_id
    $positionsByUser = [];
    foreach ($allPositions as $position) {
        $userId = $position['utilisateur_id'];
        if (!isset($positionsByUser[$userId])) {
            $positionsByUser[$userId] = [
                'user_info' => [
                    'nom_prenom' => $position['nom_prenom'],
                    'matricule' => $position['matricule']
                ],
                'positions' => []
            ];
        }
        $positionsByUser[$userId]['positions'][] = $position;
    }
    $positionsData = $positionsByUser;
} catch (Exception $e) {
    // La table geolocalisation n'existe peut-être pas encore
}

/*********************************
 * SCANNER & ANALYSE DES BASES (pour le radar)
 *********************************/
$scanOutput = '';
$basesAccess = [];
$radarStats = [
    'bases_surveillees' => 0,
    'enregistrements_totaux' => 0,
    'tables_scannees' => 0,
    'menaces_detectees' => 0,
    'bases_details' => []
];

// Fonction de connexion aux bases
function connectToDb($con, $code) {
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

// Fonction pour scanner et analyser les bases (pour le radar)
function scanAndAnalyzeBases($con) {
    global $radarStats;
    
    $basesAccess = $con->query("SELECT code, nom_base FROM base_acces ORDER BY nom_base")->fetchAll(PDO::FETCH_ASSOC);
    $radarStats['bases_surveillees'] = count($basesAccess);
    
    foreach ($basesAccess as $dbInfo) {
        $dbCon = connectToDb($con, $dbInfo['code']);
        $nom = $dbInfo['nom_base'];
        $code = $dbInfo['code'];
        
        $baseDetail = [
            'nom' => $nom,
            'accessible' => false,
            'tables' => 0,
            'enregistrements' => 0,
            'menaces' => 0,
            'anomalies' => []
        ];

        if ($dbCon) {
            try {
                // Récupérer toutes les tables
                $tables = $dbCon->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
                $baseDetail['tables'] = count($tables);
                $baseDetail['accessible'] = true;
                $radarStats['tables_scannees'] += count($tables);
                
                // Analyser chaque table
                foreach ($tables as $table) {
                    try {
                        // Compter les enregistrements
                        $countStmt = $dbCon->query("SELECT COUNT(*) as total FROM `$table`");
                        $countResult = $countStmt->fetch();
                        $recordCount = $countResult['total'] ?? 0;
                        $baseDetail['enregistrements'] += $recordCount;
                        $radarStats['enregistrements_totaux'] += $recordCount;
                        
                        // Détecter des anomalies potentielles (exemple simplifié)
                        $columnsStmt = $dbCon->query("SHOW COLUMNS FROM `$table`");
                        $columns = $columnsStmt->fetchAll();
                        
                        foreach ($columns as $col) {
                            // Détecter des colonnes potentiellement sensibles
                            $colName = strtolower($col['Field']);
                            $sensitiveKeywords = ['mdp', 'password', 'secret', 'token', 'key', 'private', 'credit', 'card'];
                            
                            foreach ($sensitiveKeywords as $keyword) {
                                if (strpos($colName, $keyword) !== false) {
                                    $baseDetail['menaces']++;
                                    $radarStats['menaces_detectees']++;
                                    $baseDetail['anomalies'][] = "Colonne sensible détectée: $table.$col[Field]";
                                    break;
                                }
                            }
                        }
                        
                        // Vérifier les contraintes d'intégrité
                        $indexStmt = $dbCon->query("SHOW INDEX FROM `$table`");
                        $indexes = $indexStmt->fetchAll();
                        $hasPrimary = false;
                        
                        foreach ($indexes as $index) {
                            if ($index['Key_name'] == 'PRIMARY') {
                                $hasPrimary = true;
                                break;
                            }
                        }
                        
                        if (!$hasPrimary && $recordCount > 1000) {
                            $baseDetail['anomalies'][] = "Table $table: Pas de clé primaire avec $recordCount enregistrements";
                        }
                        
                    } catch (Exception $e) {
                        $baseDetail['anomalies'][] = "Erreur analyse table $table: " . $e->getMessage();
                    }
                }
                
            } catch (Exception $e) {
                $baseDetail['accessible'] = false;
                $baseDetail['anomalies'][] = "Erreur accès base: " . $e->getMessage();
            }
        } else {
            $baseDetail['anomalies'][] = "Base inaccessible";
        }
        
        $radarStats['bases_details'][] = $baseDetail;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Récupérer toutes les bases
    $basesAccess = $con->query("SELECT code, nom_base FROM base_acces ORDER BY nom_base")->fetchAll(PDO::FETCH_ASSOC);

    if ($_POST['action'] === 'scan_db') {
        $scanOutput = "Scan des bases accessibles terminé :\n\n";
        foreach ($basesAccess as $dbInfo) {
            $dbCon = connectToDb($con, $dbInfo['code']);
            $nom = $dbInfo['nom_base'];
            $code = $dbInfo['code'];

            if ($dbCon) {
                try {
                    $tables = $dbCon->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
                    $nbTables = count($tables);
                    $scanOutput .= "→ Base accessible : $nom [$nbTables tables]\n";
                } catch (Exception $e) {
                    $scanOutput .= "→ Base accessible : $nom [tables: OK | détails: indisponibles]\n\n";
                }
            } else {
                $scanOutput .= "→ Base INACCESSIBLE : $nom (code: $code)\n\n";
            }
        }
    }
    
    // Scanner pour le radar
    if ($_POST['action'] === 'scan_radar') {
        scanAndAnalyzeBases($con);
    }
}

// Scanner automatiquement pour le radar si connecté
if ($isLoggedIn) {
    scanAndAnalyzeBases($con);
}

// Liste des bases pour la modale
try {
    $basesAccess = $con->query("SELECT code, nom_base FROM base_acces ORDER BY nom_base")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $basesAccess = [];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rouah Cyber-Security | Système de Surveillance</title>
<?php include 'config/content.php'; ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
<link rel="stylesheet" href="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/assets/css/style.css" />
<style>
/* Radar amélioré du script précédent */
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
}
/* Scanner Container */
.scanner-container {
    position: relative;
    width: 100%;
    height: 280px;
    background: #000;
    border-radius: 12px;
    overflow: hidden;
    margin-bottom: 15px;
    border: 2px solid var(--accent);
}
#scannerVideo {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.scanner-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    background: linear-gradient(transparent 40%, rgba(0,255,234,0.1) 100%);
    mix-blend-mode: screen;
}
/* Overlay de scan QR */
.scan-overlay {
    display: none;
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    background: rgba(0, 0, 0, 0.7);
    z-index: 100;
}
@keyframes scan {
    0% { top: 0; }
    100% { top: 100%; }
}
#qrResult {
    color: var(--neon);
    margin-top: 20px;
    font-family: 'Courier New', monospace;
    background: rgba(0,0,0,0.5);
    padding: 10px;
    border-radius: 5px;
}
</style>
</head>
<body>

<?php if (!$isLoggedIn): ?>
<!-- Page de Connexion -->
<div class="login-page">
    <div class="container h-100 d-flex justify-content-center align-items-center">
        <div class="col-md-5">
            <div class="login-box">
                <center>
                    <?php 
                    $base_url = (isset($_SERVER["HTTPS"]) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER["PHP_SELF"]);
                    $base_url = rtrim($base_url, '/') . '/';
                    ?>
                    <img class="text-center mb-3" style="width:100px;height:100px" src="<?= $base_url ?>assets/securite.png">
                </center>

                <h6 class="text-center mb-3">
                    ROUAH CYBER-SECURITY
                </h6>

                <form method="POST">
                    <div class="mb-3">
                        <label class="login-label">UTILISATEUR</label>
                        <input type="text" class="form-control" name="login" value="<?= htmlspecialchars($login) ?>" required>
                        <?php if (isset($errors['login'])): ?>
                            <div class="error-text"><?= $errors['login'] ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="login-label">MOT DE PASSE</label>
                        <input name="mdp" type="password" class="form-control" required>
                        <?php if (isset($errors['mdp'])): ?>
                            <div class="error-text"><?= $errors['mdp'] ?></div>
                        <?php endif; ?>
                    </div>

                    <?php if (isset($errors['general'])): ?>
                        <div class="error-text text-center mb-3"><?= $errors['general'] ?></div>
                    <?php endif; ?>

                    <button name="login_submit" class="btn btn-secure w-100 mt-2">
                        SE CONNECTER
                    </button>
                </form>

                <div class="legal mt-4">
                    AVERTISSEMENT: Ce système est la propriété de MANDIGO.<br>
                    L'accès non autorisé est interdit et passible de poursuites.
                </div>
            </div>
        </div>
    </div>
</div>

<?php else: ?>

<!-- En-tête principal -->
<header class="main-header">
    <div class="logo-container">
        <?php 
        $base_url = (isset($_SERVER["HTTPS"]) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER["PHP_SELF"]);
        $base_url = rtrim($base_url, '/') . '/';
        ?>
        <img style="width:60px;height:60px" src="<?= $base_url ?>assets/securite.png">
        <div>
            <div class="agency-text">ROUAH CYBER-SECURITY</div>
            <div style="font-size:0.9rem;opacity:0.8;">
                <i class="fas fa-shield-alt"></i> SYSTEME DE SURVEILLANCE | 
                <span id="clock">00:00:00 UTC</span>
            </div>
        </div>
    </div>    
    <div class="status-grid">
        <div class="status-item"><div style="font-size:0.8rem;">SATELLITES</div><div class="status-value">24</div></div>
        <div class="status-item"><div style="font-size:0.8rem;">AGENTS</div><div class="status-value">87</div></div>
        <div class="status-item"><div style="font-size:0.8rem;">MENACES</div><div class="status-value" style="color:var(--critical)"><?= count($menacesData) ?></div></div>
        <div class="status-item"><div style="font-size:0.8rem;">SYSTÈME</div><div class="status-value" style="color:var(--success)">100%</div></div>
    </div>
</header>

<!-- Contenu principal -->
<div class="main-content container-fluid">
    <div class="row g-4">
        <!-- Colonne de gauche -->
        <div class="col-lg-4">
            <div class="alert-banner" id="alertBanner"><i class="fas fa-exclamation-triangle"></i> <span id="alertText">STATUT SYSTÈME: NORMAL</span></div>
            <div class="panel">
                <div class="panel-title"><i class="fas fa-satellite-dish"></i> SURVEILLANCE RADAR / SCAN QR</div>

                <!-- Container Radar/Scanner -->
                <div id="radarContainer">
                    <div id="radar-container">
                        <canvas id="radarCanvas"></canvas>
                    </div>
                    
                    <!-- Scanner container (caché par défaut) -->
                    <div class="scanner-container" id="scannerContainer" style="display: none;">
                        <video id="scannerVideo" playsinline></video>
                        <div class="scanner-overlay"></div>
                    </div>
                    
                    <!-- Overlay de scan QR amélioré -->
                    <div class="scan-overlay" id="scanOverlay" style="display: none;">
                        <div class="scan-frame">
                            <div class="scan-line"></div>
                        </div>
                        <div id="qrResult">Approchez un QR code...</div>
                    </div>
                </div>

                <div class="row mt-3 g-2">
                    <div class="col-6">
                        <button class="btn btn-outline-warning w-100" onclick="showRadarResults()">
                            <i class="fas fa-play-circle"></i> RADAR
                        </button>
                    </div>
                    <div class="col-6">
                        <button class="btn btn-outline-info w-100" onclick="startScanner()" id="toggleScannerBtn">
                            <i class="fas fa-qrcode"></i> SCANNER
                        </button>
                        <button class="btn btn-outline-danger w-100" id="stopScannerBtn" style="display:none;">
                            <i class="fas fa-stop"></i> ARRÊTER
                        </button>
                    </div>
                    <div class="col-6">
                        <button type="submit" class="btn btn-outline-success w-100" data-bs-toggle="modal" data-bs-target="#backupModal">
                            <i class="fas fa-database"></i> SAUVEGARDER
                        </button>
                    </div>
                    <div class="col-6">
                        <button class="btn btn-outline-success w-100" data-bs-toggle="modal" data-bs-target="#notificationModal">
                            <i class="fas fa-bell"></i> NOTIFICATION
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- TERMINAL DE RECHERCHE (RÉINTÉGRÉ) -->
            <div class="panel" style="height:32%;">
                <div class="panel-title"><i class="fas fa-search"></i> TERMINAL DE RECHERCHE</div>
                
                <form method="POST" class="search-input-container">
                    <input type="text" class="form-control search-input" name="keywords" 
                           placeholder="Entrez un mot-clé à rechercher..." 
                           value="<?= htmlspecialchars($keywords) ?>" required>
                    <button type="submit" name="search_submit" class="btn btn-outline-info">
                        <i class="fas fa-search"></i> 
                    </button>
                </form>
                
                <div style="margin-top: 15px;overflow-y: auto;">
                    <?php if (!empty($keywords)): ?>
                        <div class="terminal-line intel">
                            > RECHERCHE: "<?= htmlspecialchars($keywords) ?>"<br>
                            <?php if (isset($searchError)): ?>
                                <div class="terminal-line alert"><?= $searchError ?></div>
                            <?php elseif (empty($searchResults)): ?>
                                <div class="terminal-line sys">Aucun résultat trouvé</div>
                            <?php else: ?>
                                <div class="terminal-line cmd">
                                    <?= $searchStats['total'] ?> résultats trouvés<br>
                                    <button class="btn btn-sm btn-outline-success mt-2" data-bs-toggle="modal" data-bs-target="#searchResultsModal">
                                        <i class="fas fa-eye"></i> Voir résultats (page <?= $currentPage ?>/<?= $totalPages ?>)
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="terminal-line intel">
                            > TERMINAL DE RECHERCHE ACTIF<br>
                            <div class="terminal-line sys">Entrez un mot-clé pour rechercher dans toutes les bases</div>
                        </div>
                    <?php endif; ?>
                </div>

                        <form method="POST" class="search-input-container">
                    
                        <input type="text" name="utilisateur_id" class="form-control search-input" placeholder="ID utilisateur" list="userList" required>
                        <datalist id="userList">
                            <?php foreach ($users as $u): ?>
                                <option value="<?= $u['utilisateur_id'] ?>"><?= htmlspecialchars($u['nom_prenom']) ?></option>
                            <?php endforeach; ?>
                        </datalist>
                        <button type="submit" class="btn btn-outline-info"><i class="fas fa-qrcode"></i></button>
                    
                </form>

            </div>
        </div>

        <!-- Colonne centrale - Carte -->
        <div class="col-lg-5">
            <div class="panel" style="height:95%;">
                <div class="panel-title"><i class="fas fa-map-marked-alt"></i> CARTE DE SURVEILLANCE</div>
                <div class="map-container">
                    <div id="map"></div>
                </div>
                <div class="row mt-3 g-2">
                    <div class="col-6">
                        <button class="btn btn-outline-warning w-100" onclick="showMenacesOnMap()">
                            <i class="fas fa-skull-crossbones"></i> MENACES
                        </button>
                    </div>
                    <div class="col-6">
                        <button class="btn btn-outline-info w-100" onclick="showPositionsOnMap()">
                            <i class="fas fa-user-secret"></i> POSITIONS
                        </button>
                    </div>
                </div>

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

        <!-- Colonne de droite -->
        <div class="col-lg-3">
            <div class="panel" style="height:95%;">
                <div class="panel-title"><i class="fas fa-terminal"></i> TERMINAL RENSEIGNEMENT</div>
                <div class="intel-terminal">
                    <div style="background:#8b0000;display:flex;justify-content:space-between;"></div>
                    <div class="terminal-body" id="terminalLog">
                        <div class="terminal-line cmd">$ DÉMARRAGE: ROUAH INTELLIGENCE v2.1</div>
                        <div class="terminal-line intel">> CHIFFREMENT: AES-256 ACTIF</div>
                        <div class="terminal-line sys">> LIAISON SATELLITE: ÉTABLIE</div>
                        <div class="terminal-line cmd">$ EN ATTENTE DE COMMANDES...</div>
                    </div>
                    <input type="text" class="terminal-input" id="commandInput" placeholder="ENTRER COMMANDE..." autocomplete="off">
                </div>

               <!-- Profil Utilisateur -->
               <div class="user-profile">
                <div class="panel-title"><i class="fas fa-terminal"></i> PROFIL</div>

                <div>
                    <?php if (!empty($currentUser['photo'] ?? ($_SESSION['photo'] ?? null))): ?>
                        <img src="data:<?= $currentUser['type'] ?? $_SESSION['type'] ?? 'image/jpeg' ?>;base64,<?= base64_encode($currentUser['photo'] ?? $_SESSION['photo']) ?>"
                        class="profile-avatar" >
                    <?php else: ?>
                        <i class="fas fa-user-shield"></i>
                    <?php endif; ?>
                </div>

                <h5 class="text-center mb-3" style="color:var(--neon);">
                    <?= htmlspecialchars($currentUser['nom_prenom'] ?? $_SESSION['nom_prenom'] ?? 'Agent') ?>
                </h5>

                <div class="row">
                    <div class="col-12 mb-2">
                        <span style="color:var(--muted);">Matricule:</span>
                        <span class="float-end">
                            <?= htmlspecialchars($currentUser['matricule'] ?? $_SESSION['matricule'] ?? 'N/A') ?>
                        </span>
                    </div>
                    <div class="col-12 mb-2">
                        <span style="color:var(--muted);">Rôle:</span>
                        <span class="float-end">
                            <?= htmlspecialchars($currentUser['role'] ?? $_SESSION['role'] ?? 'Opérateur') ?>
                        </span>
                    </div>
                    <div class="col-12 mb-2">
                        <span style="color:var(--muted);">Solde:</span>
                        <span class="float-end" style="color:var(--success);">
                            <?= htmlspecialchars($currentUser['solde'] ?? $_SESSION['solde'] ?? '0') ?>
                        </span>
                    </div>
                    <div class="col-12 mb-2">
                        <span style="color:var(--muted);">Statut:</span>
                        <span class="float-end" style="color:var(--success);">
                            <?= htmlspecialchars($currentUser['etat'] ?? $_SESSION['etat'] ?? 'Actif') ?>
                        </span>
                    </div>

                    <div class="col-12 mt-3">
                        <form method="POST">
                            <button type="submit" name="deconnexion" class="btn btn-outline-danger w-100">
                                <i class="fas fa-sign-out-alt"></i> DÉCONNEXION
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Résultats de Recherche -->
<?php if (!empty($searchResults)): ?>
<div class="modal fade terminal-modal" id="searchResultsModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 style="text-align:center;color:white;font-family:'Segoe UI',sans-serif;" class="modal-title">
                    <i class="fas fa-search"></i> Résultats de recherche: "<?= htmlspecialchars($keywords) ?>"
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Statistiques -->
                <?php if (!empty($searchStats)): ?>
                <div class="stats-grid mb-4">
                    <div class="stat-card">
                        <div class="stat-card-title">TOTAL</div>
                        <div class="stat-card-value"><?= $searchStats['total'] ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-card-title">BASES</div>
                        <div class="stat-card-value"><?= count($searchStats['databases'] ?? []) ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-card-title">TABLES</div>
                        <div class="stat-card-value"><?= count($searchStats['tables'] ?? []) ?></div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Résultats -->
                <h6 style="color: var(--neon); margin-bottom: 15px;">
                    Résultats <?= (($currentPage - 1) * $resultsPerPage) + 1 ?> à <?= min($currentPage * $resultsPerPage, $searchStats['total'] ?? 0) ?> sur <?= $searchStats['total'] ?? 0 ?>
                </h6>
                
                <?php foreach ($searchResults as $result): ?>
                <div class="search-result-item">
                    <div class="d-flex justify-content-between">
                        <div>
                            <span class="result-db"><?= htmlspecialchars($result['database']) ?></span>
                            <span class="result-table">.<?= htmlspecialchars($result['table']) ?></span>
                            <span class="result-column">.<?= htmlspecialchars($result['column']) ?></span>
                        </div>
                        <div style="color: var(--muted); font-size: 0.8rem;">
                            ID: <?= substr($result['row_id'], 0, 8) ?>
                        </div>
                    </div>
                    <div class="result-value">
                        <?= $result['value'] ?>
                    </div>
                    <?php if (!empty($result['full_row'])): ?>
                    <div style="margin-top: 10px; font-size: 0.8rem; color: var(--muted);">
                        <details>
                            <summary style="cursor: pointer; color: var(--cyan);">Afficher toutes les données</summary>
                            <div style="margin-top: 10px; padding: 10px; background: rgba(0,0,0,0.3); border-radius: 5px;">
                                <?php foreach ($result['full_row'] as $key => $value): 
                                    if ($key === '_table_name' || $key === '_database_name') continue;
                                ?>
                                    <div style="margin-bottom: 5px;">
                                        <span style="color: var(--gold);"><?= htmlspecialchars($key) ?>:</span>
                                        <span style="color: #ffffff; margin-left: 10px;">
                                            <?= htmlspecialchars(substr(strval($value), 0, 100)) ?>
                                            <?= strlen(strval($value)) > 100 ? '...' : '' ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </details>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="pagination-container">
                    <nav>
                        <ul class="pagination">
                            <?php if ($currentPage > 1): ?>
                            <li class="page-item">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="keywords" value="<?= htmlspecialchars($keywords) ?>">
                                    <input type="hidden" name="page" value="<?= $currentPage - 1 ?>">
                                    <button type="submit" name="search_submit" class="page-link">
                                        <i class="fas fa-chevron-left"></i>
                                    </button>
                                </form>
                            </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $totalPages; $i++): 
                                if ($i == 1 || $i == $totalPages || ($i >= $currentPage - 2 && $i <= $currentPage + 2)): ?>
                                <li class="page-item <?= $i == $currentPage ? 'active' : '' ?>">
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="keywords" value="<?= htmlspecialchars($keywords) ?>">
                                        <input type="hidden" name="page" value="<?= $i ?>">
                                        <button type="submit" name="search_submit" class="page-link">
                                            <?= $i ?>
                                        </button>
                                    </form>
                                </li>
                                <?php elseif ($i == $currentPage - 3 || $i == $currentPage + 3): ?>
                                <li class="page-item disabled">
                                    <span class="page-link">...</span>
                                </li>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if ($currentPage < $totalPages): ?>
                            <li class="page-item">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="keywords" value="<?= htmlspecialchars($keywords) ?>">
                                    <input type="hidden" name="page" value="<?= $currentPage + 1 ?>">
                                    <button type="submit" name="search_submit" class="page-link">
                                        <i class="fas fa-chevron-right"></i>
                                    </button>
                                </form>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal Résultats Radar -->
<div class="modal fade terminal-modal" id="radarResultsModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 style="text-align:center;color:white;font-family:'Segoe UI',sans-serif;" class="modal-title">
                    <i class="fas fa-radar"></i> RÉSULTATS DU RADAR DE SURVEILLANCE
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Statistiques principales -->
                <div class="row mb-3 g-2">
                    <div class="stat-card col-3">
                        <div class="stat-card-title">BASES SURVEILLÉES</div>
                        <div class="stat-card-value"><?= $radarStats['bases_surveillees'] ?></div>
                    </div>
                    <div class="stat-card col-3">
                        <div class="stat-card-title">ENREGISTREMENTS</div>
                        <div class="stat-card-value"><?= number_format($radarStats['enregistrements_totaux']) ?></div>
                    </div>
                    <div class="stat-card col-3">
                        <div class="stat-card-title">TABLES SCANNÉES</div>
                        <div class="stat-card-value"><?= $radarStats['tables_scannees'] ?></div>
                    </div>
                    <div class="stat-card col-3">
                        <div class="stat-card-title">MENACES DÉTECTÉES</div>
                        <div class="stat-card-value" style="color:<?= $radarStats['menaces_detectees'] > 0 ? 'var(--critical)' : 'var(--success)' ?>">
                            <?= $radarStats['menaces_detectees'] ?>
                        </div>
                    </div>
                </div>
                
                <!-- Détails par base -->
                <h6 style="color: var(--neon); margin-bottom: 15px;">
                    <i class="fas fa-database"></i> DÉTAILS PAR BASE DE DONNÉES
                </h6>
                
                <?php foreach ($radarStats['bases_details'] as $detail): ?>
                <div class="search-result-item mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <span class="result-db"><?= htmlspecialchars($detail['nom']) ?></span>
                            <span class="badge <?= $detail['accessible'] ? 'bg-success' : 'bg-danger' ?> ms-2">
                                <?= $detail['accessible'] ? 'ACCESSIBLE' : 'INACCESSIBLE' ?>
                            </span>
                        </div>
                        <div style="color: var(--muted);">
                            <span class="badge bg-info"><?= $detail['tables'] ?> tables</span>
                            <span class="badge bg-warning ms-1"><?= number_format($detail['enregistrements']) ?> enreg.</span>
                            <?php if ($detail['menaces'] > 0): ?>
                            <span class="badge bg-danger ms-1"><?= $detail['menaces'] ?> menaces</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if (!empty($detail['anomalies'])): ?>
                    <div style="margin-top: 10px; padding: 10px; background: rgba(255, 0, 0, 0.1); border-left: 3px solid var(--critical); border-radius: 3px;">
                        <strong style="color: var(--critical);">ANOMALIES DÉTECTÉES:</strong>
                        <ul style="margin-bottom: 0; padding-left: 20px;">
                            <?php foreach ($detail['anomalies'] as $anomaly): ?>
                            <li style="color: #ff9999; font-size: 0.9rem;"><?= htmlspecialchars($anomaly) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                
                <!-- Recommandations -->
                <?php if ($radarStats['menaces_detectees'] > 0): ?>
                <div style="margin-top: 20px; padding: 15px; background: rgba(255, 0, 0, 0.1); border-radius: 5px; border: 1px solid var(--critical);">
                    <h6 style="color: var(--critical);">
                        <i class="fas fa-exclamation-triangle"></i> RECOMMANDATIONS DE SÉCURITÉ
                    </h6>
                    <ul style="color: #ff9999; margin-bottom: 0;">
                        <li>Vérifier les colonnes contenant des données sensibles (mdp, password, token, etc.)</li>
                        <li>Implémenter le chiffrement des données sensibles</li>
                        <li>Mettre à jour les clés primaires manquantes sur les tables volumineuses</li>
                        <li>Auditer régulièrement les accès aux bases de données</li>
                        <li>Activer les logs de surveillance d'accès</li>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <form method="POST" class="me-auto">
                    <input type="hidden" name="action" value="scan_radar">
                    <button type="submit" class="btn btn-outline-warning">
                        <i class="fas fa-sync"></i> SCANNER À NOUVEAU
                    </button>
                </form>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Notification -->
<div class="modal fade terminal-modal" id="notificationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 style="text-align:center;color:white;font-family:'Segoe UI',sans-serif;" class="modal-title">
                    <i class="fas fa-bell"></i> ENVOYER UNE NOTIFICATION
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?= $notificationStatus ?>
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label"><i class="fas fa-key"></i> Sélectionner un Token Expo</label>
                            <select class="form-control" name="expoToken" required>
                                <option value="">-- Sélectionner un utilisateur --</option>
                                <?php foreach ($tokensList as $token): ?>
                                <option value="<?= htmlspecialchars($token['push_token']) ?>">
                                    <?= htmlspecialchars($token['nom_prenom'] ?? 'Utilisateur Inconnu') ?> 
                                    (<?= htmlspecialchars($token['matricule'] ?? 'N/A') ?>) - 
                                    <?= htmlspecialchars(substr($token['push_token'], 0, 30)) ?>...
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Sélectionnez un utilisateur pour envoyer la notification</small>
                        </div>
                        
                        <div class="col-md-12">
                            <label class="form-label"><i class="fas fa-heading"></i> Titre de la Notification</label>
                            <input type="text" class="form-control" name="notificationTitle" 
                                   placeholder="Titre du message" required>
                        </div>
                        
                        <div class="col-md-12">
                            <label class="form-label"><i class="fas fa-align-left"></i> Corps du Message</label>
                            <textarea class="form-control" name="notificationBody" rows="3" 
                                      placeholder="Contenu du message" required></textarea>
                        </div>
                        
                        <div class="col-md-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="urgentNotification" name="urgent" value="1">
                                <label class="form-check-label" for="urgentNotification" style="color: var(--warning);">
                                    <i class="fas fa-exclamation-circle"></i> Notification urgente (priorité haute)
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mt-3">
                        <div class="col-md-12 text-center">
                            <button type="submit" name="envoyez_notification" class="btn btn-outline-info w-100">
                                <i class="fas fa-paper-plane"></i> ENVOYER LA NOTIFICATION
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Résultats Scan QR -->
<div class="modal fade terminal-modal" id="qrScanResultsModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 style="text-align:center;color:white;font-family:'Segoe UI',sans-serif;" class="modal-title">
                    <i class="fas fa-qrcode"></i> RÉSULTATS DU SCAN QR
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="qrScanResultsBody">
                <!-- Les résultats seront injectés ici par JavaScript -->
                <div class="text-center">
                    <i class="fas fa-spinner fa-spin fa-2x" style="color: var(--neon);"></i>
                    <p>Chargement des données...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Sauvegarde DB -->
<?php if (!empty($basesAccess)): ?>
<div class="modal fade terminal-modal" id="backupModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 style="text-align:center;color:white;font-family:'Segoe UI',sans-serif;" class="modal-title"><i class="fas fa-download"></i> Sauvegarde des Bases</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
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
                                        $dbCon = connectToDb($con, $db['code']);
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
                                                    <i class="fas fa-download"></i> Télécharger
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
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Pied de page -->
<footer class="footer">
    © ROUAH CYBER-SECURITY | SYSTEME DE SURVEILLANCE | 
    <span id="dataStreamInfo">ENCRYPTED DATA STREAM ACTIVE</span>
</footer>

<?php endif; ?>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

<script>
// === VARIABLES GLOBALES ===
let scannerActive = false;
let videoStream = null;
let animationFrameId = null;
const videoElement = document.getElementById('scannerVideo');
const radarContainer = document.getElementById('radarContainer');
const scannerContainer = document.getElementById('scannerContainer');
const scanOverlay = document.getElementById('scanOverlay');
const toggleScannerBtn = document.getElementById('toggleScannerBtn');
const stopScannerBtn = document.getElementById('stopScannerBtn');
const radarCanvas = document.getElementById('radarCanvas');
let radarCtx = null;
let radarAngle = 0;
let lastScannedCardNumber = null;
let scanCooldown = false;
let map = null;
let markersLayer = L.layerGroup();

// === SCANNER QR (AMÉLIORÉ) ===
async function startScanner() {
    try {
        // Basculer vers le scanner
        document.getElementById('radar-container').style.display = 'none';
        scannerContainer.style.display = 'block';
        scanOverlay.style.display = 'flex';
        
        // Demander l'accès à la caméra
        videoStream = await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: 'environment',
                width: { ideal: 1280 },
                height: { ideal: 720 }
            }
        });
        
        // Afficher le flux vidéo
        videoElement.srcObject = videoStream;
        await videoElement.play();
        
        // Mettre à jour l'interface
        scannerActive = true;
        toggleScannerBtn.style.display = 'none';
        stopScannerBtn.style.display = 'block';
        
        // Mettre à jour le statut
        document.getElementById('alertText').innerHTML = '<i class="fas fa-qrcode"></i> SCAN QR ACTIVÉ';
        document.getElementById('alertBanner').style.background = 'linear-gradient(90deg, #0066cc, #0099ff, #0066cc)';
        addTerminalLog('sys', 'SCAN QR ACTIVÉ');
        
        // Démarrer la détection QR
        startQRDetection();
        
    } catch (error) {
        console.error('Erreur caméra:', error);
        addTerminalLog('alert', 'ERREUR CAMÉRA: ' + error.message);
        document.getElementById('qrResult').textContent = 'Erreur: Accès caméra refusé';
        
        // Afficher un message d'erreur dans le modal
        const modalBody = document.getElementById('qrScanResultsBody');
        modalBody.innerHTML = `
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> Erreur d'accès à la caméra: ${error.message}
            </div>
            <p>Veuillez autoriser l'accès à la caméra pour utiliser le scanner QR.</p>
        `;
        
        const modal = new bootstrap.Modal(document.getElementById('qrScanResultsModal'));
        modal.show();
    }
}

function stopScanner() {
    // Arrêter la détection QR
    if (animationFrameId) {
        cancelAnimationFrame(animationFrameId);
        animationFrameId = null;
    }
    
    // Arrêter le flux vidéo
    if (videoStream) {
        videoStream.getTracks().forEach(track => track.stop());
        videoStream = null;
    }
    
    // Réinitialiser la vidéo
    videoElement.srcObject = null;
    
    // Revenir au radar
    document.getElementById('radar-container').style.display = 'block';
    scannerContainer.style.display = 'none';
    scanOverlay.style.display = 'none';
    
    // Mettre à jour l'interface
    scannerActive = false;
    toggleScannerBtn.style.display = 'block';
    stopScannerBtn.style.display = 'none';
    
    // Réinitialiser le cooldown
    scanCooldown = false;
    lastScannedCardNumber = null;
    
    // Redémarrer l'animation du radar
    initRadarCanvas();
    
    addTerminalLog('sys', 'Scanner désactivé');
}

function startQRDetection() {
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    
    function scanFrame() {
        if (!scannerActive || scanCooldown) {
            if (scannerActive) {
                animationFrameId = requestAnimationFrame(scanFrame);
            }
            return;
        }
        
        if (videoElement.readyState === videoElement.HAVE_ENOUGH_DATA) {
            // Ajuster la taille du canvas
            canvas.width = videoElement.videoWidth;
            canvas.height = videoElement.videoHeight;
            
            // Dessiner l'image de la vidéo
            ctx.drawImage(videoElement, 0, 0, canvas.width, canvas.height);
            
            // Extraire les données d'image
            const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
            
            // Détecter le QR code avec jsQR
            const code = jsQR(imageData.data, canvas.width, canvas.height, {
                inversionAttempts: "dontInvert",
            });
            
            // Si un QR code est détecté
            if (code) {
                const cardNumber = code.data.trim();
                document.getElementById('qrResult').textContent = `QR détecté: ${cardNumber}`;
                
                // Nettoyer le numéro de carte (garder uniquement les chiffres)
                const cleanNumber = cardNumber.replace(/[^\d]/g, '');
                
                if (cleanNumber.length > 0) {
                    handleQRDetected(cleanNumber);
                } else {
                    addTerminalLog('warning', `QR code détecté mais format invalide: "${cardNumber}"`);
                }
            }
        }
        
        // Continuer le scan
        if (scannerActive) {
            animationFrameId = requestAnimationFrame(scanFrame);
        }
    }
    
    // Démarrer la boucle de scan
    animationFrameId = requestAnimationFrame(scanFrame);
}

function handleQRDetected(cardNumber) {
    if (!scannerActive || scanCooldown) return;
    
    // Vérifier si c'est le même numéro que le précédent
    if (lastScannedCardNumber === cardNumber) {
        return;
    }
    
    lastScannedCardNumber = cardNumber;
    scanCooldown = true;
    
    addTerminalLog('intel', `QR SCANNÉ: ${cardNumber.substring(0, 50)}...`);
    
    // Arrêter le scanner après détection
    setTimeout(() => {
        stopScanner();
        // Rechercher les données liées au numéro de carte
        searchUserDataByCardNumber(cardNumber);
    }, 1000);
}

// Fonction AJAX pour rechercher les données utilisateur par numéro de carte
async function searchUserDataByCardNumber(cardNumber) {
    // Nettoyer le contenu du QR code : extraire uniquement les chiffres
    let cleanNumber = cardNumber.trim().replace(/[^\d]/g, '');
    
    // Si après nettoyage c'est vide, on alerte
    if (cleanNumber.length === 0) {
        const modalBody = document.getElementById('qrScanResultsBody');
        modalBody.innerHTML = `
            <div class="alert alert-warning text-center">
                <i class="fas fa-exclamation-triangle fa-2x"></i><br><br>
                <strong>Aucun numéro détecté dans le QR code</strong><br>
                Contenu scanné : <code>${cardNumber.substring(0, 50)}</code>
            </div>
        `;
        const modal = new bootstrap.Modal(document.getElementById('qrScanResultsModal'));
        modal.show();
        return;
    }

    try {
        const modalBody = document.getElementById('qrScanResultsBody');
        modalBody.innerHTML = `
            <div class="text-center">
                <i class="fas fa-spinner fa-spin fa-2x" style="color: var(--neon);"></i>
                <p>Recherche en cours pour le numéro : <strong>${cleanNumber}</strong></p>
            </div>
        `;

        const modal = new bootstrap.Modal(document.getElementById('qrScanResultsModal'));
        modal.show();

        // Envoi propre du numéro nettoyé
        const response = await fetch('', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `card_number=${encodeURIComponent(cleanNumber)}`
        });

        const responseText = await response.text();
        
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (e) {
            console.error('JSON invalide:', responseText);
            throw new Error('Réponse du serveur invalide ou vide');
        }

        displayUserData(data);

    } catch (error) {
        console.error('Erreur recherche:', error);
        addTerminalLog('alert', 'ERREUR RECHERCHE: ' + error.message);

        const modalBody = document.getElementById('qrScanResultsBody');
        modalBody.innerHTML = `
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> 
                Erreur lors de la recherche : ${error.message}
            </div>
        `;
    }
}

// Fonction pour afficher les données utilisateur
function displayUserData(data) {
    const modalBody = document.getElementById('qrScanResultsBody');
    
    if (data.error) {
        modalBody.innerHTML = `
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> ${data.error}
            </div>
        `;
    } else {
        let html = `
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Données trouvées pour le numéro de carte: ${data.cardNumber}
            </div>
            
            <div class="row">
        `;
        
        if (data.cardInfo) {
            html += `
                <div class="col-md-6">
                    <div class="card bg-dark mb-3">
                        <div class="card-header" style="background: var(--dark-bg);">
                            <i class="fas fa-id-card"></i> INFORMATIONS CARTE
                        </div>
                        <div class="card-body">
            `;
            
            for (const [key, value] of Object.entries(data.cardInfo)) {
                html += `
                    <div class="row mb-2">
                        <div class="col-6" style="color: var(--muted);">${key}:</div>
                        <div class="col-6" style="color: white;">${value || 'N/A'}</div>
                    </div>
                `;
            }
            
            html += `
                        </div>
                    </div>
                </div>
            `;
        }
        
        if (data.userInfo) {
            html += `
                <div class="col-md-6">
                    <div class="card bg-dark mb-3">
                        <div class="card-header" style="background: var(--dark-bg);">
                            <i class="fas fa-user"></i> INFORMATIONS UTILISATEUR
                        </div>
                        <div class="card-body">
            `;
            
            for (const [key, value] of Object.entries(data.userInfo)) {
                html += `
                    <div class="row mb-2">
                        <div class="col-6" style="color: var(--muted);">${key}:</div>
                        <div class="col-6" style="color: white;">${value || 'N/A'}</div>
                    </div>
                `;
            }
            
            html += `
                        </div>
                    </div>
                </div>
            `;
        }
        
        html += `
            </div>
            
            <div class="mt-4">
                <h6 style="color: var(--neon);">
                    <i class="fas fa-table"></i> DONNÉES LIÉES PAR TABLE
                </h6>
        `;
        
        if (data.tablesData && Object.keys(data.tablesData).length > 0) {
            for (const [tableName, tableData] of Object.entries(data.tablesData)) {
                html += `
                    <div class="card bg-dark mb-3">
                        <div class="card-header" style="background: var(--dark-bg);">
                            <i class="fas fa-database"></i> Table: ${tableName}
                            <span class="badge bg-info float-end">${tableData.length} enregistrement(s)</span>
                        </div>
                        <div class="card-body">
                `;
                
                if (tableData.length > 0) {
                    html += '<div class="table-responsive">';
                    html += '<table class="table table-dark table-sm">';
                    
                    // En-têtes
                    if (tableData[0]) {
                        html += '<thead><tr>';
                        for (const key in tableData[0]) {
                            html += `<th>${key}</th>`;
                        }
                        html += '</tr></thead>';
                        
                        // Données
                        html += '<tbody>';
                        tableData.forEach(row => {
                            html += '<tr>';
                            for (const key in row) {
                                const cellValue = row[key];
                                html += `<td>${cellValue !== null && cellValue !== undefined ? cellValue : 'N/A'}</td>`;
                            }
                            html += '</tr>';
                        });
                        html += '</tbody>';
                    }
                    
                    html += '</table></div>';
                }
                
                html += `
                        </div>
                    </div>
                `;
            }
        } else {
            html += `
                <div class="alert alert-warning">
                    <i class="fas fa-info-circle"></i> Aucune donnée trouvée dans les autres tables.
                </div>
            `;
        }
        
        html += '</div>';
        
        modalBody.innerHTML = html;
    }
}

// === RADAR AMÉLIORÉ ===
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

// === FONCTIONS DU TERMINAL ===
function addTerminalLog(type, message) {
    const terminal = document.getElementById('terminalLog');
    const line = document.createElement('div');
    line.className = `terminal-line ${type}`;
    line.innerHTML = `${type === 'cmd' ? '$' : '>'} ${message}`;
    terminal.appendChild(line);
    terminal.scrollTop = terminal.scrollHeight;
}

function executeCommand(cmd) {
    const input = document.getElementById('commandInput');
    if (cmd === 'current') cmd = input.value.trim();
    
    if (!cmd) return;
    
    addTerminalLog('cmd', cmd.toUpperCase());
    input.value = '';
    
    // Convertir en minuscules pour la comparaison
    const cmdLower = cmd.toLowerCase();
    
    if (cmdLower === 'clear') {
        document.getElementById('terminalLog').innerHTML = '';
        addTerminalLog('cmd', 'SYSTÈME EFFACÉ');
    }
    else if (cmdLower === 'help') {
        addTerminalLog('sys', 'COMMANDES DISPONIBLES:<br>- clear: Effacer le terminal<br>- scanner: Activer le scanner QR<br>- radar: Afficher les résultats du radar');
    }
    else if (cmdLower === 'scanner') {
        startScanner();
        addTerminalLog('sys', 'Scanner QR activé');
    }
    else if (cmdLower === 'radar') {
        showRadarResults();
        addTerminalLog('sys', 'Résultats radar affichés');
    }
    else {
        addTerminalLog('alert', `COMMANDE NON RECONNUE: ${cmd}`);
        addTerminalLog('sys', 'Tapez "help" pour les commandes disponibles');
    }
}

// === FONCTIONS POUR LES MENACES ET POSITIONS ===
function showMenacesOnMap() {
    markersLayer.clearLayers();
    <?php if (!empty($menacesData)): ?>
    addTerminalLog('intel', `Affichage de ${<?= count($menacesData) ?>} menace(s) sur la carte`);
    
    const firstThreat = <?= json_encode($menacesData[0] ?? null) ?>;
    if (firstThreat && firstThreat.latitude && firstThreat.longitude) {
        map.setView([parseFloat(firstThreat.latitude), parseFloat(firstThreat.longitude)], 10);
    }
    
    <?php foreach ($menacesData as $menace): ?>
    (function() {
        const menace = <?= json_encode($menace) ?>;
        if (menace.latitude && menace.longitude) {
            const threatIcon = L.divIcon({
                html: '<i class="fas fa-skull-crossbones" style="color:#ff0040;font-size:24px"></i>',
                iconSize: [30, 30]
            });
            
            const marker = L.marker([parseFloat(menace.latitude), parseFloat(menace.longitude)], {icon: threatIcon})
                .addTo(markersLayer)
                .bindPopup(`
                    <div style="color:#ff0040">
                        <i class="fas fa-exclamation-triangle"></i><br>
                        <strong>MENACE DÉTECTÉE</strong><br>
                        Agent: ${menace.nom_prenom || 'Inconnu'}<br>
                        Matricule: ${menace.matricule || 'N/A'}<br>
                        Ville: ${menace.ville || 'Inconnue'}<br>
                        Date: ${menace.date || 'N/A'} ${menace.heure || ''}<br>
                        IP: <code>${menace.ip || 'N/A'}</code><br>
                        Observation: ${menace.observation ? menace.observation.substring(0, 100) + (menace.observation.length > 100 ? '...' : '') : 'Aucune'}
                    </div>
                `);
        }
    })();
    <?php endforeach; ?>
    
    markersLayer.addTo(map);
    <?php else: ?>
    addTerminalLog('sys', 'Aucune menace à afficher sur la carte');
    <?php endif; ?>
}

function showPositionsOnMap() {
    markersLayer.clearLayers();
    <?php if (!empty($positionsData)): ?>
    addTerminalLog('intel', `Affichage des positions de ${<?= count($positionsData) ?>} agent(s) sur la carte`);
    
    let positionCount = 0;
    
    <?php foreach ($positionsData as $userId => $userData): 
        $lastPosition = $userData['positions'][0] ?? [];
        if (!empty($lastPosition) && isset($lastPosition['latitude']) && isset($lastPosition['longitude'])): ?>
    (function() {
        const position = <?= json_encode($lastPosition) ?>;
        const userInfo = <?= json_encode($userData['user_info']) ?>;
        
        if (position.latitude && position.longitude) {
            positionCount++;
            
            let iconColor = '#00ff9d';
            if (position.couleur === 'red') iconColor = '#ff0040';
            else if (position.couleur === 'orange') iconColor = '#ff9900';
            else if (position.couleur === 'yellow') iconColor = '#ffff00';
            
            const positionIcon = L.divIcon({
                html: `<i class="fas fa-user-secret" style="color:${iconColor};font-size:20px"></i>`,
                iconSize: [30, 30]
            });
            
            const marker = L.marker([parseFloat(position.latitude), parseFloat(position.longitude)], {icon: positionIcon})
                .addTo(markersLayer)
                .bindPopup(`
                    <div style="color:${iconColor}">
                        <i class="fas fa-user-secret"></i><br>
                        <strong>AGENT SURVEILLÉ</strong><br>
                        Agent: ${userInfo.nom_prenom || 'Inconnu'}<br>
                        Matricule: ${userInfo.matricule || 'N/A'}<br>
                        Ville: ${position.ville || 'Inconnue'}, ${position.pays || 'Inconnu'}<br>
                        Date: ${position.date || 'N/A'} ${position.heure || ''}<br>
                        IP: <code>${position.ip || 'N/A'}</code><br>
                        Statut: ${position.couleur || 'Normal'}
                    </div>
                `);
            
            if (positionCount === 1) {
                map.setView([parseFloat(position.latitude), parseFloat(position.longitude)], 10);
            }
        }
    })();
    <?php endif; endforeach; ?>
    
    markersLayer.addTo(map);
    <?php else: ?>
    addTerminalLog('sys', 'Aucune position récente à afficher sur la carte');
    <?php endif; ?>
}

// === INITIALISATION ===
document.addEventListener('DOMContentLoaded', function() {
    // Initialiser le radar amélioré
    initRadarCanvas();
    
    // Initialiser la carte
    map = L.map('map').setView([5.345, -4.024], 6);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '© OpenStreetMap'
    }).addTo(map);
    
    markersLayer = L.layerGroup().addTo(map);
    
    // Initialiser l'horloge
    function updateClock() {
        const now = new Date();
        const utc = now.toUTCString().split(' ')[4];
        document.getElementById('clock').textContent = `${utc} UTC`;
        
        const info = document.getElementById('dataStreamInfo');
        const phrases = [
            'FLUX CHIFFRÉ ACTIF',
            'SATELLITES ACTIFS',
            'SURVEILLANCE EN COURS',
            'MENACES DÉTECTÉES'
        ];
        info.textContent = phrases[Math.floor(now.getSeconds() / 15)];
    }
    setInterval(updateClock, 1000);
    updateClock();
    
    // Événements
    if (toggleScannerBtn) {
        toggleScannerBtn.addEventListener('click', startScanner);
    }
    if (stopScannerBtn) {
        stopScannerBtn.addEventListener('click', stopScanner);
    }
    
    // Gestionnaire d'entrée terminal
    document.getElementById('commandInput').addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            executeCommand('current');
        }
    });
    
    // Message de bienvenue
    addTerminalLog('sys', 'SYSTÈME DE SURVEILLANCE ROUAH INTELLIGENCE ACTIF');
    addTerminalLog('intel', 'Radar de surveillance activé par défaut');
    addTerminalLog('cmd', 'Tapez "help" pour les commandes disponibles');
    
    // Redimensionner le radar
    window.addEventListener('resize', function() {
        if (!scannerActive) {
            initRadarCanvas();
        }
    });
    
    // Ouvrir automatiquement le modal de résultats si on a fait une recherche
    <?php if (!empty($searchResults)): ?>
    setTimeout(function() {
        var searchModal = new bootstrap.Modal(document.getElementById('searchResultsModal'));
        searchModal.show();
    }, 500);
    <?php endif; ?>
});

// Fonction pour afficher les résultats du radar
function showRadarResults() {
    const modal = new bootstrap.Modal(document.getElementById('radarResultsModal'));
    modal.show();
}
</script>
</body>
</html>