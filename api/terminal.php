<?php
// terminal.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require '../database/database.php'; // $con = PDO connexion à la base principale

function connectToDb($code, $con) {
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

$input = json_decode(file_get_contents('php://input'), true);
$response = ['success' => false, 'message' => 'Action inconnue'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $input['action'] ?? '';

    if ($action === 'login') {
        $login = trim($input['login'] ?? '');
        $mdp = trim($input['mdp'] ?? '');

        $req = $con->prepare('SELECT * FROM utilisateurs WHERE (login = :login OR telephone = :login OR matricule = :login) AND mdp = :mdp AND etat = "Actif"');
        $req->execute([':login' => $login, ':mdp' => $mdp]);
        $user = $req->fetch();

        if ($user) {
            $response = [
                'success' => true,
                'user' => [
                    'nom_prenom' => $user['nom_prenom'],
                    'role' => $user['role'],
                    'matricule' => $user['matricule'],
                    'telephone' => $user['telephone'],
                    'photo' => $user['photo'] ? base64_encode($user['photo']) : null,
                    'type' => $user['type'] ?? 'image/jpeg'
                ]
            ];
        } else {
            $response['message'] = 'Identifiants incorrects';
        }
    }

    elseif ($action === 'scan_db') {
        $bases = $con->query("SELECT code, nom_base FROM base_acces ORDER BY nom_base")->fetchAll(PDO::FETCH_ASSOC);
        $results = [];

        foreach ($bases as $dbInfo) {
            $dbCon = connectToDb($dbInfo['code'], $con);
            $entry = [
                'nom_base' => $dbInfo['nom_base'],
                'code' => $dbInfo['code'],
                'accessible' => $dbCon !== null,
                'tables' => []
            ];

            if ($dbCon) {
                try {
                    $tables = $dbCon->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
                    $entry['nb_tables'] = count($tables);

                    // Taille totale
                    $sizeStmt = $dbCon->query("SELECT ROUND(SUM(data_length + index_length)/1024/1024, 2) FROM information_schema.TABLES WHERE table_schema = DATABASE()");
                    $entry['size_mb'] = $sizeStmt->fetchColumn() ?: 0;

                    foreach ($tables as $table) {
                        $count = $dbCon->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
                        $sizeStmt = $dbCon->query("SELECT ROUND((data_length + index_length)/1024, 2) FROM information_schema.TABLES WHERE table_schema = DATABASE() AND table_name = '$table'");
                        $size_kb = $sizeStmt->fetchColumn() ?: 0;
                        $entry['tables'][] = [
                            'name' => $table,
                            'records' => (int)$count,
                            'size_kb' => (float)$size_kb
                        ];
                    }
                } catch (Exception $e) {
                    $entry['error'] = 'Détails indisponibles';
                }
            }
            $results[] = $entry;
        }
        $response = ['success' => true, 'data' => $results];
    }

    elseif ($action === 'dump_db' && isset($input['code'])) {
        $code = $input['code'];
        $dbCon = connectToDb($code, $con);
        if (!$dbCon) {
            $response['message'] = 'Base inaccessible';
        } else {
            $stmt = $con->prepare("SELECT nom_base FROM base_acces WHERE code = ?");
            $stmt->execute([$code]);
            $dbName = $stmt->fetchColumn() ?: 'unknown';

            $tables = $dbCon->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            $dump = "-- Dump $dbName - " . date('Y-m-d H:i:s') . "\n\n";

            foreach ($tables as $table) {
                $create = $dbCon->query("SHOW CREATE TABLE `$table`")->fetchColumn(1);
                $dump .= "DROP TABLE IF EXISTS `$table`;\n$create;\n\n";

                $rows = $dbCon->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
                if ($rows) {
                    $dump .= "INSERT INTO `$table` VALUES\n";
                    $values = [];
                    foreach ($rows as $row) {
                        $escaped = array_map(fn($v) => $v === null ? 'NULL' : $dbCon->quote($v), $row);
                        $values[] = '(' . implode(',', $escaped) . ')';
                    }
                    $dump .= implode(",\n", $values) . ";\n\n";
                }
            }
            $response = ['success' => true, 'dump' => $dump, 'filename' => "$dbName-dump-" . date('Y-m-d') . ".sql"];
        }
    }
}

echo json_encode($response);
?>