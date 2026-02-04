<?php
session_start();
require 'database/database.php';
/*********************************
 * GESTION DES REQUÊTES AJAX ET CRUD
 *********************************/
// Fonction pour obtenir la connexion courante
function getCurrentCon($localCon) {
    if (isset($_POST['base_code'])) {
        $stmt = $localCon->prepare("SELECT * FROM base_acces WHERE code = ?");
        $stmt->execute([$_POST['base_code']]);
        $creds = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($creds) {
            return new PDO("mysql:host={$creds['hote']};dbname={$creds['nom_base']};charset=utf8", $creds['utilisateur'], $creds['mot_passe'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        }
    }
    return $localCon;
}
// Gestion AJAX pour charger une base distante
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_load_remote'])) {
    header('Content-Type: application/json');
    $baseCode = $_POST['base_code'] ?? '';
    $output = ['success' => false, 'error' => ''];
    if ($baseCode) {
        try {
            $stmt = $con->prepare("SELECT * FROM base_acces WHERE code = ?");
            $stmt->execute([$baseCode]);
            $creds = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($creds) {
                $remoteCon = new PDO("mysql:host={$creds['hote']};dbname={$creds['nom_base']};charset=utf8", $creds['utilisateur'], $creds['mot_passe'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                // Calculer stats
                $tablesStmt = $remoteCon->query("SHOW TABLES");
                $nbTables = $tablesStmt->rowCount();
                $allTables = $tablesStmt->fetchAll(PDO::FETCH_COLUMN);
                $totalEnregistrements = 0;
                foreach ($allTables as $table) {
                    $countStmt = $remoteCon->query("SELECT COUNT(*) FROM `$table`");
                    $totalEnregistrements += $countStmt->fetchColumn();
                }
                $sizeStmt = $remoteCon->query("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb FROM information_schema.tables WHERE table_schema = '{$creds['nom_base']}'");
                $tailleBaseMo = $sizeStmt->fetchColumn() ?: 0;
                $stats = [];
                foreach ($allTables as $table) {
                    $stmt = $remoteCon->query("SELECT COUNT(*) FROM `$table`");
                    $stats[$table] = $stmt->fetchColumn();
                }
                $tableSizes = [];
                $sizeQuery = $remoteCon->query("SELECT table_name AS table_name, ROUND((data_length + index_length) / 1024 / 1024, 2) AS size_mb FROM information_schema.tables WHERE table_schema = '{$creds['nom_base']}'");
                while ($row = $sizeQuery->fetch(PDO::FETCH_ASSOC)) {
                    $tableSizes[$row['table_name']] = (float)$row['size_mb'];
                }
                $output['success'] = true;
                $output['nbTables'] = $nbTables;
                $output['totalEnregistrements'] = $totalEnregistrements;
                $output['tailleBaseMo'] = $tailleBaseMo;
                $output['allTables'] = $allTables;
                $output['stats'] = $stats;
                $output['tableSizes'] = $tableSizes;
                $output['tableSizeValues'] = array_values($tableSizes);
            } else {
                $output['error'] = 'Accès non trouvé';
            }
        } catch (Exception $e) {
            $output['error'] = 'Erreur de connexion: ' . $e->getMessage();
        }
    } else {
        $output['error'] = 'Code de base manquant';
    }
    echo json_encode($output);
    exit;
}
// Gestion AJAX pour exécuter SQL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_sql'])) {
    header('Content-Type: application/json');

    $query = trim($_POST['sql_query'] ?? '');
    $output = ['success' => false, 'output' => '', 'error' => ''];

    // Autoriser uniquement SELECT / SHOW / DESC
    if (preg_match('/^\s*(select|show|desc)/i', $query)) {
        try {
            $currentCon = getCurrentCon($con);
            $stmt = $currentCon->query($query);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            ob_start();

            if (!empty($rows)) {
                echo "
                <div class='table-responsive'>
                <table class='table table-dark table-bordered table-hover table-sm'>
                    <thead class='table-secondary'>
                        <tr>";

                // En-têtes
                foreach (array_keys($rows[0]) as $header) {
                    echo "<th>" . htmlspecialchars($header) . "</th>";
                }

                echo "</tr>
                    </thead>
                    <tbody>";

                // Données
                foreach ($rows as $row) {
                    echo "<tr>";
                    foreach ($row as $value) {
                        $value = $value === null ? 'NULL' : substr((string)$value, 0, 100);
                        echo "<td>" . htmlspecialchars($value) . "</td>";
                    }
                    echo "</tr>";
                }

                echo "
                    </tbody>
                </table>
                </div>";
            } else {
                echo "<div class='alert alert-info'>Requête exécutée (0 ligne).</div>";
            }

            $output['output'] = ob_get_clean();
            $output['success'] = true;

        } catch (Exception $e) {
            $output['error'] = "Erreur : " . htmlspecialchars($e->getMessage());
        }
    } else {
        $output['error'] = "Seules les requêtes SELECT, SHOW et DESC sont autorisées.";
    }

    echo json_encode($output);
    exit;
}

// Gestion AJAX pour le CRUD - LOAD TABLE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_request'])) {
    header('Content-Type: application/json');
    $currentCon = getCurrentCon($con);
    $tableName = $_POST['crud_table'] ?? '';
    $output = ['success' => false, 'html' => '', 'error' => ''];
    $allTables = $currentCon->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    if ($tableName && in_array($tableName, $allTables)) {
        $descStmt = $currentCon->query("DESCRIBE `$tableName`");
        $crudColumns = $descStmt->fetchAll(PDO::FETCH_ASSOC);
        $crudPrimary = 'id';
        foreach ($crudColumns as $col) {
            if ($col['Key'] === 'PRI') {
                $crudPrimary = $col['Field'];
                break;
            }
        }
        $dataStmt = $currentCon->query("SELECT * FROM `$tableName` LIMIT 100");
        $crudRows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
        ob_start();
?>
        <div id="crudMessage"></div>
        <form method="POST" class="mb-3" onsubmit="return searchInTable(this)">
            <input type="hidden" name="crud_table" value="<?= $tableName ?>">
            <div class="input-group">
                <input type="text" name="crud_search" class="form-control" placeholder="Rechercher dans <?= $tableName ?>..." value="">
                <button type="submit" class="btn btn-outline-info"><i class="fas fa-search"></i></button>
            </div>
        </form>
        <div class="table-responsive">
            <table class='table table-dark table-bordered table-hover table-sm'>
                    <thead class='table-secondary'>
                    <tr>
                        <?php foreach ($crudColumns as $col): ?>
                            <th><?= htmlspecialchars($col['Field']) ?></th>
                        <?php endforeach; ?>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($crudRows as $row): ?>
                    <tr>
                        <?php foreach ($crudColumns as $col): ?>
                            <td>
                                <?php
                                $value = $row[$col['Field']] ?? '';
                                if (strlen($value) > 50) {
                                    echo htmlspecialchars(substr($value, 0, 50)) . '...';
                                } else {
                                    echo htmlspecialchars($value);
                                }
                                ?>
                            </td>
                        <?php endforeach; ?>
                        <td>
                            <button class="btn btn-sm btn-info" onclick="editCrudRow('<?= $tableName ?>', <?= htmlspecialchars(json_encode($row)) ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="deleteCrudRecord('<?= $tableName ?>', '<?= htmlspecialchars($row[$crudPrimary] ?? '') ?>', '<?= $crudPrimary ?>')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <button class="btn btn-success mt-3" onclick="addCrudRow('<?= $tableName ?>')">
            <i class="fas fa-plus"></i> Ajouter un enregistrement
        </button>
<?php
        $html = ob_get_clean();
        $output['success'] = true;
        $output['html'] = $html;
    } else {
        $output['error'] = 'Table non valide';
    }
    echo json_encode($output);
    exit;
}
// Gestion AJAX pour la recherche dans une table
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_search'])) {
    header('Content-Type: application/json');
    $currentCon = getCurrentCon($con);
    $tableName = $_POST['crud_table'] ?? '';
    $searchTerm = $_POST['crud_search'] ?? '';
    $output = ['success' => false, 'html' => '', 'error' => ''];
    $allTables = $currentCon->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    if ($tableName && in_array($tableName, $allTables)) {
        $descStmt = $currentCon->query("DESCRIBE `$tableName`");
        $crudColumns = $descStmt->fetchAll(PDO::FETCH_ASSOC);
        $crudPrimary = 'id';
        foreach ($crudColumns as $col) {
            if ($col['Key'] === 'PRI') {
                $crudPrimary = $col['Field'];
                break;
            }
        }
        $sql = "SELECT * FROM `$tableName`";
        $params = [];
        if ($searchTerm) {
            $like = "%$searchTerm%";
            $where = [];
            foreach ($crudColumns as $col) {
                $where[] = "`{$col['Field']}` LIKE ?";
                $params[] = $like;
            }
            $sql .= " WHERE " . implode(' OR ', $where);
        }
        $sql .= " LIMIT 100";
        $dataStmt = $currentCon->prepare($sql);
        $dataStmt->execute($params);
        $crudRows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
        ob_start();
?>
        <div id="crudMessage"></div>
        <form method="POST" class="mb-3" onsubmit="return searchInTable(this)">
            <input type="hidden" name="crud_table" value="<?= $tableName ?>">
            <div class="input-group">
                <input type="text" name="crud_search" class="form-control" placeholder="Rechercher dans <?= $tableName ?>..." value="<?= htmlspecialchars($searchTerm) ?>">
                <button type="submit" class="btn btn-outline-info"><i class="fas fa-search"></i></button>
            </div>
        </form>
        <div class="table-responsive">
            <table class='table table-dark table-bordered table-hover table-sm'>
                    <thead class='table-secondary'>
                    <tr>
                        <?php foreach ($crudColumns as $col): ?>
                            <th><?= htmlspecialchars($col['Field']) ?></th>
                        <?php endforeach; ?>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($crudRows)): ?>
                        <tr>
                            <td colspan="<?= count($crudColumns) + 1 ?>" class="text-center">
                                Aucun résultat trouvé
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($crudRows as $row): ?>
                        <tr>
                            <?php foreach ($crudColumns as $col): ?>
                                <td>
                                    <?php
                                    $value = $row[$col['Field']] ?? '';
                                    $displayValue = htmlspecialchars($value);
                                    if ($searchTerm && stripos($value, $searchTerm) !== false) {
                                        $displayValue = preg_replace(
                                            '/(' . preg_quote($searchTerm, '/') . ')/i',
                                            '<span class="hl">$1</span>',
                                            $displayValue
                                        );
                                    }
                                    echo strlen($value) > 50 ? substr($displayValue, 0, 50) . '...' : $displayValue;
                                    ?>
                                </td>
                            <?php endforeach; ?>
                            <td>
                                <button class="btn btn-sm btn-info" onclick="editCrudRow('<?= $tableName ?>', <?= htmlspecialchars(json_encode($row)) ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-danger" onclick="deleteCrudRecord('<?= $tableName ?>', '<?= htmlspecialchars($row[$crudPrimary] ?? '') ?>', '<?= $crudPrimary ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <button class="btn btn-success mt-3" onclick="addCrudRow('<?= $tableName ?>')">
            <i class="fas fa-plus"></i> Ajouter un enregistrement
        </button>
<?php
        $html = ob_get_clean();
        $output['success'] = true;
        $output['html'] = $html;
    } else {
        $output['error'] = 'Table non valide';
    }
    echo json_encode($output);
    exit;
}
// Gestion AJAX pour DELETE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_delete'])) {
    header('Content-Type: application/json');
    $currentCon = getCurrentCon($con);
    $tableName = $_POST['crud_table'] ?? '';
    $recordId = $_POST['crud_id'] ?? '';
    $primaryKey = $_POST['primary_key'] ?? 'id';
    $output = ['success' => false, 'message' => '', 'error' => ''];
    try {
        $allTables = $currentCon->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        if ($tableName && in_array($tableName, $allTables) && $recordId) {
            $stmt = $currentCon->prepare("DELETE FROM `$tableName` WHERE `$primaryKey` = ?");
            $stmt->execute([$recordId]);
            $output['success'] = true;
            $output['message'] = 'Enregistrement supprimé avec succès';
        } else {
            $output['error'] = 'Paramètres invalides';
        }
    } catch (Exception $e) {
        $output['error'] = 'Erreur: ' . htmlspecialchars($e->getMessage());
    }
    echo json_encode($output);
    exit;
}
// Gestion AJAX pour SAVE (add/edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_save'])) {
    header('Content-Type: application/json');
    $currentCon = getCurrentCon($con);
    $tableName = $_POST['crud_table'] ?? '';
    $action = $_POST['crud_action'] ?? 'add';
    $recordId = $_POST['crud_id'] ?? '';
    $output = ['success' => false, 'message' => '', 'error' => ''];
    try {
        $allTables = $currentCon->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        if ($tableName && in_array($tableName, $allTables)) {
            $descStmt = $currentCon->query("DESCRIBE `$tableName`");
            $columns = $descStmt->fetchAll(PDO::FETCH_ASSOC);
            $primaryKey = 'id';
            foreach ($columns as $col) {
                if ($col['Key'] === 'PRI') {
                    $primaryKey = $col['Field'];
                    break;
                }
            }
            if ($action === 'add') {
                $fields = [];
                $placeholders = [];
                $values = [];
                foreach ($columns as $col) {
                    $fieldName = $col['Field'];
                    if ($fieldName === $primaryKey && $col['Extra'] === 'auto_increment') continue;
                    if (isset($_POST[$fieldName])) {
                        $fields[] = "`$fieldName`";
                        $placeholders[] = "?";
                        $values[] = $_POST[$fieldName];
                    } elseif ($col['Null'] === 'NO' && $col['Default'] === null) {
                        $output['error'] = "Le champ '$fieldName' est obligatoire";
                        echo json_encode($output);
                        exit;
                    }
                }
                if (!empty($fields)) {
                    $sql = "INSERT INTO `$tableName` (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
                    $stmt = $currentCon->prepare($sql);
                    $stmt->execute($values);
                    $output['success'] = true;
                    $output['message'] = 'Enregistrement ajouté avec succès';
                }
            } elseif ($action === 'edit' && $recordId) {
                $updates = [];
                $values = [];
                foreach ($columns as $col) {
                    $fieldName = $col['Field'];
                    if ($fieldName === $primaryKey) continue;
                    if (isset($_POST[$fieldName])) {
                        $updates[] = "`$fieldName` = ?";
                        $values[] = $_POST[$fieldName];
                    }
                }
                if (!empty($updates)) {
                    $values[] = $recordId;
                    $sql = "UPDATE `$tableName` SET " . implode(', ', $updates) . " WHERE `$primaryKey` = ?";
                    $stmt = $currentCon->prepare($sql);
                    $stmt->execute($values);
                    $output['success'] = true;
                    $output['message'] = 'Enregistrement modifié avec succès';
                }
            } else {
                $output['error'] = 'Action ou ID invalide';
            }
        } else {
            $output['error'] = 'Table non valide';
        }
    } catch (Exception $e) {
        $output['error'] = 'Erreur: ' . htmlspecialchars($e->getMessage());
    }
    echo json_encode($output);
    exit;
}
// Gestion AJAX pour GET TABLE STRUCTURE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_get_structure'])) {
    header('Content-Type: application/json');
    $currentCon = getCurrentCon($con);
    $tableName = $_POST['crud_table'] ?? '';
    $output = ['success' => false, 'columns' => [], 'primaryKey' => '', 'error' => ''];
    try {
        $allTables = $currentCon->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        if ($tableName && in_array($tableName, $allTables)) {
            $descStmt = $currentCon->query("DESCRIBE `$tableName`");
            $columns = $descStmt->fetchAll(PDO::FETCH_ASSOC);
            $primaryKey = 'id';
            foreach ($columns as $col) {
                if ($col['Key'] === 'PRI') {
                    $primaryKey = $col['Field'];
                    break;
                }
            }
            $output['success'] = true;
            $output['columns'] = $columns;
            $output['primaryKey'] = $primaryKey;
        } else {
            $output['error'] = 'Table non valide';
        }
    } catch (Exception $e) {
        $output['error'] = 'Erreur: ' . htmlspecialchars($e->getMessage());
    }
    echo json_encode($output);
    exit;
}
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
 * STATISTIQUES HEADER + TAILLES RÉELLES PAR TABLE
 *********************************/
$nbTables = 0;
$totalEnregistrements = 0;
$tailleBaseMo = 0;
$connectes = 0;
$tableSizes = []; // tableau [table_name => size_in_mb]
try {
    $tablesStmt = $con->query("SHOW TABLES");
    $nbTables = $tablesStmt->rowCount();
    $allTables = $tablesStmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($allTables as $table) {
        $countStmt = $con->query("SELECT COUNT(*) FROM `$table`");
        $totalEnregistrements += $countStmt->fetchColumn();
    }

    $sizeStmt = $con->query("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb FROM information_schema.tables WHERE table_schema = DATABASE()");
    $tailleBaseMo = $sizeStmt->fetchColumn() ?: 0;

    $connectesStmt = $con->query("SELECT COUNT(*) FROM visiteurs WHERE etat_connexion = 'En ligne'");
    $connectes = $connectesStmt->fetchColumn();

    // Récupération des tailles réelles par table (avec alias stable)
    $sizeQuery = $con->query("SELECT table_name AS table_name, ROUND((data_length + index_length) / 1024 / 1024, 2) AS size_mb FROM information_schema.tables WHERE table_schema = DATABASE()");
    while ($row = $sizeQuery->fetch(PDO::FETCH_ASSOC)) {
        $tableSizes[$row['table_name']] = (float)$row['size_mb'];
    }
} catch (Exception $e) {}

// Si une base distante est chargée via AJAX, on la garde en session pour affichage
if (isset($_SESSION['remote_db_data'])) {
    $remote = $_SESSION['remote_db_data'];
    $nbTables = $remote['nbTables'];
    $totalEnregistrements = $remote['totalEnregistrements'];
    $tailleBaseMo = $remote['tailleBaseMo'];
    $allTables = $remote['allTables'];
    $tableSizes = $remote['tableSizes']; // tailles réelles
    $stats = $remote['stats'];
} else {
    // Stats locales
    $stats = [];
    foreach ($allTables as $table) {
        try {
            $stmt = $con->query("SELECT COUNT(*) FROM `$table`");
            $stats[$table] = $stmt->fetchColumn();
        } catch (Exception $e) {
            $stats[$table] = 0;
        }
    }
}
/*********************************
 * RECHERCHE GLOBALE (UNIQUEMENT DANS LA BASE PRINCIPALE)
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
        $allResults = [];
        $tablesList = $con->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tablesList as $table) {
            $textColumns = $con->query("SHOW COLUMNS FROM `$table` WHERE Type LIKE '%char%' OR Type LIKE '%text%' OR Type IN ('tinytext','mediumtext','longtext')")->fetchAll(PDO::FETCH_COLUMN);
            if (empty($textColumns)) continue;
            $whereConditions = [];
            $params = [];
            foreach ($textColumns as $col) {
                $whereConditions[] = "`$col` LIKE ?";
                $params[] = "%$keywords%";
            }
            $sql = "SELECT *, '$table' AS _table_name FROM `$table` WHERE " . implode(' OR ', $whereConditions) . " LIMIT 1000";
            $stmt = $con->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();
            foreach ($rows as $row) {
                foreach ($textColumns as $col) {
                    if (stripos($row[$col] ?? '', $keywords) !== false) {
                        $highlighted = preg_replace('/(' . preg_quote($keywords, '/') . ')/i', '<span class="hl">$1</span>', htmlspecialchars($row[$col]));
                        $allResults[] = [
                            'database' => 'BASE_PRINCIPALE',
                            'table' => $table,
                            'column' => $col,
                            'value' => $highlighted,
                            'full_row' => $row,
                            'row_id' => md5(serialize($row) . $table)
                        ];
                        break;
                    }
                }
            }
        }
        $totalResults = count($allResults);
        $totalPages = ceil($totalResults / $resultsPerPage);
        $currentPage = isset($_POST['page']) ? max(1, min((int)$_POST['page'], $totalPages)) : 1;
        $offset = ($currentPage - 1) * $resultsPerPage;
        $searchResults = array_slice($allResults, $offset, $resultsPerPage);
        $searchStats['total'] = $totalResults;
    }
}
/*********************************
 * STATISTIQUES PAR TABLE
 *********************************/
$stats = [];
foreach ($allTables as $table) {
    try {
        $stmt = $con->query("SELECT COUNT(*) FROM `$table`");
        $stats[$table] = $stmt->fetchColumn();
    } catch (Exception $e) {
        $stats[$table] = 0;
    }
}
/*********************************
 * NOTIFICATION
 *********************************/
$notificationStatus = '';
$tokensList = [];
try {
    $tokensQuery = $con->query("SELECT ut.push_token, u.utilisateur_id, u.nom_prenom, u.matricule FROM user_tokens ut LEFT JOIN utilisateurs u ON ut.utilisateur_id = u.utilisateur_id WHERE u.etat = 'Actif' ORDER BY u.nom_prenom");
    $tokensList = $tokensQuery->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['envoyez_notification'])) {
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
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json', 'Accept-encoding: gzip, deflate', 'Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($http_code !== 200) return ['status' => 'error', 'error' => "Erreur HTTP $http_code"];
        $result = json_decode($response, true);
        if (isset($result['errors'])) return ['status' => 'error', 'errors' => $result['errors']];
        return ['status' => 'ok'];
    }
    $expoToken = $_POST['expoToken'] ?? '';
    $notificationTitle = $_POST['notificationTitle'] ?? '';
    $notificationBody = $_POST['notificationBody'] ?? '';
    if (!empty($expoToken) && !empty($notificationTitle)) {
        $result = sendPushNotification($expoToken, $notificationTitle, $notificationBody, ['source' => 'Rouah_INTELLIGENCE']);
        $notificationStatus = $result['status'] === 'ok' ? '<div class="alert alert-success">Notification envoyée !</div>' : '<div class="alert alert-danger">Erreur d\'envoi</div>';
    } else {
        $notificationStatus = '<div class="alert alert-warning">Champs requis</div>';
    }
}
/*********************************
 * SCAN RADAR
 *********************************/
$radarStats = ['bases_surveillees' => 0, 'enregistrements_totaux' => 0, 'tables_scannees' => 0, 'menaces_detectees' => 0, 'bases_details' => []];
if ($isLoggedIn) {
    try {
        $detail = [
            'nom' => 'BASE_PRINCIPALE',
            'accessible' => true,
            'tables' => count($allTables),
            'enregistrements' => $totalEnregistrements,
            'menaces' => 0,
            'anomalies' => []
        ];
        foreach ($allTables as $table) {
            $cols = $con->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($cols as $col) {
                $colName = strtolower($col['Field']);
                if (preg_match('/(mdp|password|token|key|secret)/i', $colName)) {
                    $detail['menaces']++;
                }
            }
        }
        $radarStats['bases_surveillees'] = 1;
        $radarStats['enregistrements_totaux'] = $totalEnregistrements;
        $radarStats['tables_scannees'] = count($allTables);
        $radarStats['menaces_detectees'] = $detail['menaces'];
        $radarStats['bases_details'][] = $detail;
    } catch (Exception $e) {}
}

/*********************************
 * PRÉPARATION DES DONNÉES POUR LE DONUT
 *********************************/
$donutSeries = [];
$donutLabels = [];

if (!empty($tableSizes)) {
    $totalSize = array_sum($tableSizes);
    if ($totalSize > 0) {
        foreach ($tableSizes as $table => $size) {
            $percentage = round(($size / $totalSize) * 100, 1);
            if ($percentage > 0) {
                $donutSeries[] = $percentage;
                $donutLabels[] = $table . " ($percentage%)";
            }
        }
    }
}

// Si aucune donnée précise, fallback simple (répartition égale)
if (empty($donutSeries) && !empty($allTables)) {
    $count = count($allTables);
    $percentage = round(100 / $count, 1);
    foreach ($allTables as $table) {
        $donutSeries[] = $percentage;
        $donutLabels[] = $table . " (~$percentage%)";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rouah Intelligence | Système de Surveillance</title>
<?php include 'config/content.php'; ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
<link rel="stylesheet" href="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/assets/css/style.css" />
<link href="https://cdn.jsdelivr.net/npm/apexcharts@3.45.1/dist/apexcharts.css" rel="stylesheet">
<style>
.hl {
    background-color: yellow;
    color: black;
    font-weight: bold;
    padding: 2px 0;
}
/* STYLE ORIGINAL COMPLET CONSERVÉ */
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
                    <img class="text-center mb-3" style="width:100px;height:100px" src="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/assets/securite.png">
                </center>
                <h6 class="text-center mb-3">Rouah Intelligence</h6>
                <form method="POST">
                    <div class="mb-3">
                        <label class="login-label">UTILISATEUR</label>
                        <input type="text" class="form-control" name="login" value="<?= htmlspecialchars($login) ?>" required>
                        <?php if (isset($errors['login'])): ?><div class="error-text"><?= $errors['login'] ?></div><?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="login-label">MOT DE PASSE</label>
                        <input name="mdp" type="password" class="form-control" required>
                        <?php if (isset($errors['mdp'])): ?><div class="error-text"><?= $errors['mdp'] ?></div><?php endif; ?>
                    </div>
                    <?php if (isset($errors['general'])): ?><div class="error-text text-center mb-3"><?= $errors['general'] ?></div><?php endif; ?>
                    <button name="login_submit" class="btn btn-secure w-100 mt-2">SE CONNECTER</button>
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
<header class="main-header">
    <div class="logo-container">
        <img style="width:60px;height:60px" src="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/assets/securite.png">
        <div>
            <div class="agency-text">Rouah Intelligence</div>
            <div style="font-size:0.9rem;opacity:0.8;">
                <i class="fas fa-shield-alt"></i> SYSTEME DE SURVEILLANCE |
                <span id="clock">00:00:00 UTC</span>
            </div>
        </div>
    </div>
    <div class="status-grid">
        <div class="status-item"><div style="font-size:0.8rem;">TABLES</div><div class="status-value" id="statNbTables"><?= $nbTables ?></div></div>
        <div class="status-item"><div style="font-size:0.8rem;">TOTAL</div><div class="status-value" id="statTotalEnreg"><?= number_format($totalEnregistrements) ?></div></div>
        <div class="status-item"><div style="font-size:0.8rem;">TAILLE</div><div class="status-value" id="statTailleMo"><?= $tailleBaseMo ?> Mo</div></div>
        <div class="status-item"><div style="font-size:0.8rem;">CONNECTÉS</div><div class="status-value" style="color:var(--success)"><?= $connectes ?></div></div>
    </div>
</header>
<div class="main-content container-fluid">
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="panel">
                <div class="panel-title"><i class="fas fa-satellite-dish"></i> SURVEILLANCE RADAR</div>
                <div id="radarContainer">
                    <div id="radar-container">
                        <canvas id="radarCanvas"></canvas>
                    </div>
                </div>
                <div class="row mt-3 g-2">
                    <div class="col-6">
                        <button class="btn btn-outline-warning w-100" onclick="showRadarResults()">
                            <i class="fas fa-play-circle"></i> RADAR
                        </button>
                    </div>
                    <div class="col-6">
                        <button class="btn btn-outline-success w-100" data-bs-toggle="modal" data-bs-target="#notificationModal">
                            <i class="fas fa-bell"></i> NOTIFICATION
                        </button>
                    </div>
                </div>
            </div>
            <div class="panel" style="height: auto;">
                <div class="panel-title"><i class="fas fa-database"></i> BASES ACCÈS</div>
                <select id="baseAccessSelect" class="form-control mb-2">
                    <option value="">Sélectionner une base</option>
                    <?php
                    try {
                        $basesStmt = $con->query("SELECT code, nom_base FROM base_acces");
                        $bases = $basesStmt->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($bases as $b) {
                            echo '<option value="' . htmlspecialchars($b['code']) . '">' . htmlspecialchars($b['code'] . ' - ' . $b['nom_base']) . '</option>';
                        }
                    } catch (Exception $e) {}
                    ?>
                </select>
                <button class="btn btn-outline-success w-100" onclick="loadRemoteDb(document.getElementById('baseAccessSelect').value)">Afficher</button>
            </div>
            <div class="panel" style="height:20%;">
                <div class="panel-title"><i class="fas fa-search"></i> TERMINAL DE RECHERCHE</div>
                <form method="POST" class="search-input-container">
                    <input type="text" class="form-control search-input" name="keywords" placeholder="Rechercher dans la base principale..." value="<?= htmlspecialchars($keywords) ?>">
                    <button type="submit" name="search_submit" class="btn btn-outline-info"><i class="fas fa-search"></i></button>
                </form>
                <div style="margin-top: 15px;overflow-y: auto;height:200px;">
                    <?php if (!empty($keywords)): ?>
                        <div class="terminal-line intel">
                            > RECHERCHE: "<?= htmlspecialchars($keywords) ?>"<br>
                            <?php if (empty($searchResults)): ?>
                                <div class="terminal-line sys">Aucun résultat trouvé</div>
                            <?php else: ?>
                                <div class="terminal-line cmd">
                                    <?= $searchStats['total'] ?> résultats trouvés<br>
                                    <button class="btn btn-sm btn-outline-success mt-2" data-bs-toggle="modal" data-bs-target="#searchResultsModal">
                                        <i class="fas fa-eye"></i> Voir résultats
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="terminal-line intel">
                            > TERMINAL DE RECHERCHE ACTIF<br>
                            <div class="terminal-line sys">Recherche uniquement dans la base principale</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="panel" style="height:84%;">
                <div class="panel-title"><i class="fas fa-chart-bar"></i> GRAPHIQUE DE SURVEILLANCE</div>
                <div class="d-flex justify-content-center mb-3">
                    <button class="btn btn-outline-info me-2" onclick="showBar()">BarChart (Taille)</button>
                    <button class="btn btn-outline-warning" onclick="showDonut()">Donut (Taille par table)</button>
                </div>
                <div id="chart"></div>
                <div id="statsCarousel" class="carousel slide mt-4">
                    <div class="carousel-indicators" id="carouselIndicators">
                        <?php $pages = ceil(count($allTables)/9); for($i=0;$i<$pages;$i++): ?>
                        <button type="button" data-bs-target="#statsCarousel" data-bs-slide-to="<?= $i ?>" <?= $i===0?'class="active"':'' ?>></button>
                        <?php endfor; ?>
                    </div>
                    <div class="carousel-inner" id="carouselInner">
                        <?php $chunks = array_chunk($allTables, 9); $active = 'active'; ?>
                        <?php foreach ($chunks as $chunk): ?>
                        <div class="carousel-item <?= $active; $active=''; ?>">
                            <div class="row g-2">
                                <?php foreach ($chunk as $t): ?>
                                <div class="col-4">
                                    <div class="stat-item" style="cursor: pointer;" onclick="loadCrudTable('<?= $t ?>')">
                                        <div class="stat-value"><?= $stats[$t] ?? 0 ?></div>
                                        <div class="stat-label"><?= strtoupper($t) ?></div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($pages > 1): ?>
                    <button class="carousel-control-prev" type="button" data-bs-target="#statsCarousel" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span></button>
                    <button class="carousel-control-next" type="button" data-bs-target="#statsCarousel" data-bs-slide="next"><span class="carousel-control-next-icon"></span></button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-3">
            <div class="panel" style="height:84%;">
                <div class="panel-title"><i class="fas fa-terminal"></i> TERMINAL RENSEIGNEMENT</div>
                <div class="intel-terminal">
                    <div class="terminal-body" id="terminalLog">
                        <div class="terminal-line cmd">$ Démarrage: Rouah Intelligence</div>
                        <div class="terminal-line intel">> Chiffrement: AES-256 ACTIF</div>
                        <div class="terminal-line sys">> Base: Principale</div>
                        <div class="terminal-line cmd">$ En attente des commandes...</div>
                    </div>
                    <form onsubmit="executeSql(this); return false;">
                        <input type="text" name="sql_query" class="terminal-input" placeholder="ENTRER REQUÊTE SQL (SELECT/SHOW/DESC)..." autocomplete="off">
                    </form>
                </div>
                <div class="user-profile">
                    <div class="panel-title"><i class="fas fa-user-shield"></i> PROFIL</div>
                    <div class="text-center">
                        <?php if (!empty($_SESSION['photo'] ?? null)): ?>
                            <img src="data:<?= $_SESSION['type'] ?? 'image/jpeg' ?>;base64,<?= base64_encode($_SESSION['photo']) ?>" class="profile-avatar">
                        <?php else: ?>
                            <i class="fas fa-user-shield fa-5x text-info mb-3"></i>
                        <?php endif; ?>
                        <h5 style="color:var(--neon);"><?= htmlspecialchars($_SESSION['nom_prenom'] ?? 'Agent') ?></h5>
                        <div class="row text-start mt-3">
                            <div class="col-6 text-muted"><span style="color:var(--muted);">Matricule:</span></div><div class="col-6"><?= htmlspecialchars($_SESSION['matricule'] ?? 'N/A') ?></div>
                            <div class="col-6 text-muted"><span style="color:var(--muted);">Rôle:</span></div><div class="col-6"><?= htmlspecialchars($_SESSION['role'] ?? 'Opérateur') ?></div>
                            <div class="col-6 text-muted"><span style="color:var(--muted);">Solde:</span></div><div class="col-6 text-success"><?= htmlspecialchars($_SESSION['solde'] ?? '0') ?></div>
                            <div class="col-6 text-muted"><span style="color:var(--muted);">Statut:</span></div><div class="col-6 text-success"><?= htmlspecialchars($_SESSION['etat'] ?? 'Actif') ?></div>
                        </div>
                        <form method="POST" class="mt-4">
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
<!-- MODAL RECHERCHE COMPLET -->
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
                <div class="stats-grid mb-4">
                    <div class="stat-card">
                        <div class="stat-card-title">TOTAL</div>
                        <div class="stat-card-value"><?= $searchStats['total'] ?></div>
                    </div>
                </div>
                <h6 style="color: var(--neon); margin-bottom: 15px;">
                    Résultats <?= (($currentPage - 1) * $resultsPerPage) + 1 ?> à <?= min($currentPage * $resultsPerPage, $searchStats['total']) ?> sur <?= $searchStats['total'] ?>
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
                    <div style="margin-top: 10px; font-size: 0.8rem; color: var(--muted);">
                        <details>
                            <summary style="cursor: pointer; color: var(--cyan);">Afficher toutes les données</summary>
                            <div style="margin-top: 10px; padding: 10px; background: rgba(0,0,0,0.3); border-radius: 5px;">
                                <?php foreach ($result['full_row'] as $key => $value):
                                    if (in_array($key, ['_table_name', '_database_name'])) continue;
                                ?>
                                    <div style="margin-bottom: 5px;">
                                        <span style="color: var(--gold);"><?= htmlspecialchars($key) ?>:</span>
                                        <span style="color: #ffffff; margin-left: 10px;">
                                            <?= htmlspecialchars(substr(strval($value), 0, 100)) ?><?= strlen(strval($value)) > 100 ? '...' : '' ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </details>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<!-- MODAL RADAR COMPLET -->
<div class="modal fade terminal-modal" id="radarResultsModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 style="text-align:center;color:white;" class="modal-title">
                    <i class="fas fa-radar"></i> RÉSULTATS DU RADAR DE SURVEILLANCE
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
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
                <h6 style="color: var(--neon);">DÉTAILS DE LA BASE DE DONNÉES</h6>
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
                </div>
                <?php endforeach; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>
<!-- MODAL NOTIFICATION COMPLET -->
<div class="modal fade terminal-modal" id="notificationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 style="text-align:center;color:white;" class="modal-title">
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
                                    <?= htmlspecialchars($token['nom_prenom'] ?? 'Inconnu') ?> (<?= htmlspecialchars($token['matricule'] ?? 'N/A') ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label"><i class="fas fa-heading"></i> Titre</label>
                            <input type="text" class="form-control" name="notificationTitle" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label"><i class="fas fa-align-left"></i> Message</label>
                            <textarea class="form-control" name="notificationBody" rows="3" required></textarea>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-12 text-center">
                            <button type="submit" name="envoyez_notification" class="btn btn-outline-info w-100">
                                <i class="fas fa-paper-plane"></i> ENVOYER
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!-- MODAL CRUD COMPLET -->
<div class="modal fade terminal-modal" id="crudModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-table"></i> Gestion : <span id="crudTableTitle">TABLE</span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Le contenu sera chargé dynamiquement via AJAX -->
                <div class="text-center py-5">
                    <div class="spinner-border text-info" role="status">
                        <span class="visually-hidden">Chargement...</span>
                    </div>
                    <p class="mt-3">Chargement des données...</p>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- MODAL AJOUT/EDITION CRUD -->
<div class="modal fade terminal-modal" id="crudEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="crudEditModalTitle"><i class="fas fa-edit"></i> Édition</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="crudEditForm" onsubmit="return saveCrudRecord(event)">
                    <input type="hidden" name="crud_table" id="editTableName">
                    <input type="hidden" name="crud_action" id="editAction" value="add">
                    <input type="hidden" name="crud_id" id="editId">
                    <div id="crudEditFields">
                        <!-- Les champs seront générés dynamiquement ici -->
                    </div>
                    <div class="text-center mt-3">
                        <button type="submit" class="btn btn-outline-success">
                            <i class="fas fa-save"></i> Enregistrer
                        </button>
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times"></i> Annuler
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!-- MODAL SQL RESULTS -->
<div class="modal fade terminal-modal" id="sqlResultsModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-database"></i> Résultats de la Requête SQL</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="sqlResultsBody">
                <!-- Contenu chargé dynamiquement -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>
<footer class="footer">
    © Rouah Intelligence | SYSTEME DE SURVEILLANCE |
    <span id="dataStreamInfo">BASE PRINCIPALE | ENCRYPTED DATA STREAM ACTIVE</span>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.45.1/dist/apexcharts.min.js"></script>
<script>
// Variables globales
let chart;
let currentTable = '';
let currentBase = 'local';
let tableNames = <?= json_encode($allTables) ?>;
let tableCounts = <?= json_encode(array_values($stats)) ?>;
let tableSizes = <?= json_encode($tableSizes) ?>; // tailles réelles par table en Mo
let tableSizeValues = <?= json_encode(array_values($tableSizes)) ?>;

// Variables pour le Donut (calculées au chargement et mises à jour dynamiquement)
let donutSeries = [];
let donutLabels = [];

// Fonction pour recalculer les données du Donut
function updateDonutData() {
    donutSeries = [];
    donutLabels = [];

    const totalSize = tableSizeValues.reduce((a, b) => a + b, 0);

    if (totalSize > 0) {
        tableNames.forEach((table, index) => {
            const size = tableSizes[table] || 0;
            const percentage = round((size / totalSize) * 100, 1);
            if (percentage > 0) {
                donutSeries.push(percentage);
                donutLabels.push(table.toUpperCase() + ' (' + percentage + '%)');
            }
        });
    } else if (tableNames.length > 0) {
        // Fallback : répartition égale si pas de taille précise
        const perc = round(100 / tableNames.length, 1);
        tableNames.forEach(table => {
            donutSeries.push(perc);
            donutLabels.push(table.toUpperCase() + ' (~' + perc + '%)');
        });
    }
}

// Fonction utilitaire pour arrondir
function round(value, decimals) {
    return Number(Math.round(value + 'e' + decimals) + 'e-' + decimals);
}

// Initialisation du graphique (Bar par défaut)
document.addEventListener('DOMContentLoaded', function() {
    updateDonutData(); // Calcul initial du donut

    const options = {
        series: [{ name: 'Enregistrements', data: tableCounts }],
        chart: {
            type: 'bar',
            height: 380,
            background: 'transparent',
            toolbar: { show: false }
        },
        plotOptions: { bar: { horizontal: true } },
        dataLabels: { enabled: false },
        xaxis: {
            categories: tableNames,
            labels: { style: { colors: '#7fd3ff' }, rotate: -45 }
        },
        yaxis: { labels: { style: { colors: '#7fd3ff' } } },
        colors: ['#00ff9d'],
        theme: { mode: 'dark' },
        grid: { borderColor: 'rgba(127, 211, 255, 0.1)' }
    };

    chart = new ApexCharts(document.getElementById("chart"), options);
    chart.render();

    updateClock();
    setInterval(updateClock, 1000);
    initRadar();
    updateAlert();
    setInterval(updateAlert, 10000);
});

// Chargement d'une base distante
async function loadRemoteDb(baseCode) {
    if (!baseCode) {
        alert('Sélectionnez une base');
        return;
    }
    try {
        const formData = new FormData();
        formData.append('base_code', baseCode);
        formData.append('ajax_load_remote', '1');
        const response = await fetch('', { method: 'POST', body: formData });
        const data = await response.json();

        if (data.success) {
            currentBase = baseCode;

            // Mise à jour stats header
            document.getElementById('statNbTables').textContent = data.nbTables;
            document.getElementById('statTotalEnreg').textContent = data.totalEnregistrements.toLocaleString();
            document.getElementById('statTailleMo').textContent = data.tailleBaseMo + ' Mo';

            // Mise à jour données globales
            tableNames = data.allTables;
            tableCounts = Object.values(data.stats);
            tableSizes = data.tableSizes;
            tableSizeValues = data.tableSizeValues;

            // Recalcul du donut
            updateDonutData();

            // Mise à jour BarChart
            chart.updateOptions({ xaxis: { categories: tableNames } });
            chart.updateSeries([{ data: tableCounts }]);

            // Mise à jour carousel
            const carouselInner = document.getElementById('carouselInner');
            const carouselIndicators = document.getElementById('carouselIndicators');
            carouselInner.innerHTML = '';
            carouselIndicators.innerHTML = '';

            const chunks = [];
            for (let i = 0; i < tableNames.length; i += 9) {
                chunks.push(tableNames.slice(i, i + 9));
            }

            chunks.forEach((chunk, index) => {
                carouselIndicators.innerHTML += `<button type="button" data-bs-target="#statsCarousel" data-bs-slide-to="${index}" ${index === 0 ? 'class="active"' : ''}></button>`;

                let activeClass = index === 0 ? 'active' : '';
                let html = `<div class="carousel-item ${activeClass}"><div class="row g-2">`;
                chunk.forEach(t => {
                    html += `
                        <div class="col-4">
                            <div class="stat-item" style="cursor: pointer;" onclick="loadCrudTable('${t}')">
                                <div class="stat-value">${data.stats[t] ?? 0}</div>
                                <div class="stat-label">${t.toUpperCase()}</div>
                            </div>
                        </div>`;
                });
                html += `</div></div>`;
                carouselInner.innerHTML += html;
            });

            document.getElementById('dataStreamInfo').textContent = `BASE ${baseCode} | ENCRYPTED DATA STREAM ACTIVE`;
        } else {
            alert('Erreur: ' + data.error);
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur de connexion');
    }
}

// Exécution SQL en modal
async function executeSql(form) {
    const formData = new FormData(form);
    formData.append('ajax_sql', '1');
    if (currentBase !== 'local') formData.append('base_code', currentBase);
    try {
        const response = await fetch('', { method: 'POST', body: formData });
        const data = await response.json();
        if (data.success) {
            document.getElementById('sqlResultsBody').innerHTML = data.output;
            const modal = new bootstrap.Modal(document.getElementById('sqlResultsModal'));
            modal.show();
        } else {
            alert(data.error);
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur lors de l\'exécution de la requête');
    }
}

// Affichage BarChart
function showBar() {
    chart.updateOptions({
        chart: { type: 'bar' },
        xaxis: { categories: tableNames }
    });
    chart.updateSeries([{ data: tableCounts }]);
}

// Affichage Pie (simple, sans donut)
function showPie() {
    chart.updateOptions({ chart: { type: 'pie' } });
    chart.updateSeries(tableSizeValues);
}

// Affichage Donut (Taille par table en %)
function showDonut() {
    chart.updateOptions({
        chart: { type: 'donut' },
        series: donutSeries,
        labels: donutLabels,
        plotOptions: {
            pie: {
                donut: {
                    size: '65%',
                    labels: {
                        show: true,
                        name: { show: true },
                        value: { show: true },
                        total: {
                            show: true,
                            showAlways: true,
                            label: 'Total',
                            fontSize: '18px',
                            color: '#7fd3ff',
                            formatter: () => '100%'
                        }
                    }
                }
            }
        },
        dataLabels: {
            enabled: true,
            formatter: val => val.toFixed(1) + '%'
        },
        tooltip: {
            y: { formatter: val => val.toFixed(1) + '% de la taille totale de la base' }
        },
        legend: {
            position: 'bottom',
            labels: { colors: '#7fd3ff' }
        },
        colors: ['#00ff9d', '#7fd3ff', '#ff6b6b', '#ffd93d', '#6bcf7f', '#9d65ff', '#ff8d6b', '#3dd1ff', '#ff9d6b', '#4ecdc4', '#ffa07a', '#98fb98']
    });
}

// === TOUTES LES FONCTIONS CRUD RESTENT IDENTIQUES ===
async function loadCrudTable(tableName) {
    currentTable = tableName;
    try {
        const modalBody = document.querySelector('#crudModal .modal-body');
        modalBody.innerHTML = `
            <div class="text-center py-5">
                <div class="spinner-border text-info" role="status">
                    <span class="visually-hidden">Chargement...</span>
                </div>
                <p class="mt-3">Chargement des données...</p>
            </div>
        `;
        const modal = new bootstrap.Modal(document.getElementById('crudModal'));
        modal.show();
        document.getElementById('crudTableTitle').textContent = tableName.toUpperCase();
        const formData = new FormData();
        formData.append('crud_table', tableName);
        formData.append('ajax_request', '1');
        if (currentBase !== 'local') formData.append('base_code', currentBase);
        const response = await fetch('', { method: 'POST', body: formData });
        const data = await response.json();
        if (data.success) {
            modalBody.innerHTML = data.html;
        } else {
            modalBody.innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i> Erreur: ${data.error || 'Erreur inconnue'}
                </div>
            `;
        }
    } catch (error) {
        console.error('Erreur:', error);
        const modalBody = document.querySelector('#crudModal .modal-body');
        modalBody.innerHTML = `
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> Erreur de connexion: ${error.message}
            </div>
        `;
    }
}

async function searchInTable(form) {
    event.preventDefault();
    const formData = new FormData(form);
    formData.append('ajax_search', '1');
    if (currentBase !== 'local') formData.append('base_code', currentBase);
    try {
        const response = await fetch('', { method: 'POST', body: formData });
        const data = await response.json();
        if (data.success) {
            const modalBody = document.querySelector('#crudModal .modal-body');
            if (modalBody) modalBody.innerHTML = data.html;
        } else {
            const modalBody = document.querySelector('#crudModal .modal-body');
            modalBody.innerHTML = `<div class="alert alert-danger">Erreur: ${data.error}</div>`;
        }
    } catch (error) {
        alert('Erreur lors de la recherche');
    }
    return false;
}

async function deleteCrudRecord(tableName, recordId, primaryKey) {
    if (!confirm('Supprimer cet enregistrement ?')) return false;
    const formData = new FormData();
    formData.append('crud_table', tableName);
    formData.append('crud_id', recordId);
    formData.append('primary_key', primaryKey);
    formData.append('ajax_delete', '1');
    if (currentBase !== 'local') formData.append('base_code', currentBase);
    try {
        const response = await fetch('', { method: 'POST', body: formData });
        const data = await response.json();
        if (data.success) {
            showCrudMessage('success', data.message);
            setTimeout(() => loadCrudTable(currentTable), 1000);
        } else {
            showCrudMessage('danger', data.error || 'Erreur suppression');
        }
    } catch (error) {
        showCrudMessage('danger', 'Erreur de connexion');
    }
}

function showCrudMessage(type, message) {
    const div = document.getElementById('crudMessage');
    if (div) {
        div.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
        setTimeout(() => div.innerHTML = '', 3000);
    }
}

async function addCrudRow(tableName) {
    try {
        const formData = new FormData();
        formData.append('crud_table', tableName);
        formData.append('ajax_get_structure', '1');
        if (currentBase !== 'local') formData.append('base_code', currentBase);
        const response = await fetch('', { method: 'POST', body: formData });
        const data = await response.json();
        if (data.success) {
            document.getElementById('editTableName').value = tableName;
            document.getElementById('editAction').value = 'add';
            document.getElementById('editId').value = '';
            document.getElementById('crudEditModalTitle').innerHTML = `<i class="fas fa-plus"></i> Ajouter à ${tableName}`;
            let html = '';
            data.columns.forEach(col => {
                if (col.Key !== 'PRI' || col.Extra !== 'auto_increment') {
                    html += generateFieldHTML(col, '');
                }
            });
            document.getElementById('crudEditFields').innerHTML = html;
            const modal = new bootstrap.Modal(document.getElementById('crudEditModal'));
            modal.show();
        } else {
            alert('Erreur: ' + data.error);
        }
    } catch (error) {
        alert('Erreur chargement structure');
    }
}

async function editCrudRow(tableName, rowData) {
    try {
        const formData = new FormData();
        formData.append('crud_table', tableName);
        formData.append('ajax_get_structure', '1');
        if (currentBase !== 'local') formData.append('base_code', currentBase);
        const response = await fetch('', { method: 'POST', body: formData });
        const data = await response.json();
        if (data.success) {
            document.getElementById('editTableName').value = tableName;
            document.getElementById('editAction').value = 'edit';
            document.getElementById('editId').value = rowData[data.primaryKey];
            document.getElementById('crudEditModalTitle').innerHTML = `<i class="fas fa-edit"></i> Modifier ${tableName}`;
            let html = '';
            data.columns.forEach(col => {
                if (col.Key !== 'PRI' || col.Extra !== 'auto_increment') {
                    html += generateFieldHTML(col, rowData[col.Field] || '');
                }
            });
            document.getElementById('crudEditFields').innerHTML = html;
            const modal = new bootstrap.Modal(document.getElementById('crudEditModal'));
            modal.show();
        } else {
            alert('Erreur: ' + data.error);
        }
    } catch (error) {
        alert('Erreur chargement données');
    }
}

function generateFieldHTML(col, value) {
    const fieldName = col.Field;
    const isRequired = col.Null === 'NO' && col.Default === null;
    let html = `<div class="mb-3"><label class="form-label">${fieldName} ${isRequired ? '<span class="text-danger">*</span>' : ''}</label>`;

    if (fieldName.toLowerCase().includes('utilisateur_id') || fieldName.toLowerCase().includes('_id')) {
        html += `<input type="text" class="form-control" name="${fieldName}" value="${value}" ${isRequired ? 'required' : ''}>`;
    } else if (col.Type.includes('enum')) {
        const enumValues = col.Type.match(/enum\((.*)\)/)[1].replace(/'/g, '').split(',');
        html += `<select class="form-control" name="${fieldName}" ${isRequired ? 'required' : ''}><option value="">-- Sélectionner --</option>`;
        enumValues.forEach(val => html += `<option value="${val}" ${value === val ? 'selected' : ''}>${val}</option>`);
        html += `</select>`;
    } else if (col.Type.includes('text') || (col.Type.includes('varchar') && parseInt(col.Type.match(/varchar\((\d+)\)/)?.[1]) > 255)) {
        html += `<textarea class="form-control" name="${fieldName}" rows="3" ${isRequired ? 'required' : ''}>${value}</textarea>`;
    } else if (col.Type.includes('date')) {
        html += `<input type="date" class="form-control" name="${fieldName}" value="${value}" ${isRequired ? 'required' : ''}>`;
    } else if (col.Type.includes('time')) {
        html += `<input type="time" class="form-control" name="${fieldName}" value="${value}" ${isRequired ? 'required' : ''}>`;
    } else if (col.Type.match(/int|decimal|float|double/i)) {
        html += `<input type="number" class="form-control" name="${fieldName}" value="${value}" ${isRequired ? 'required' : ''}>`;
    } else {
        html += `<input type="text" class="form-control" name="${fieldName}" value="${value}" ${isRequired ? 'required' : ''}>`;
    }
    html += `</div>`;
    return html;
}

async function saveCrudRecord(event) {
    event.preventDefault();
    const form = document.getElementById('crudEditForm');
    const formData = new FormData(form);
    formData.append('ajax_save', '1');
    if (currentBase !== 'local') formData.append('base_code', currentBase);
    try {
        const response = await fetch('', { method: 'POST', body: formData });
        const data = await response.json();
        if (data.success) {
            alert(data.message);
            bootstrap.Modal.getInstance(document.getElementById('crudEditModal')).hide();
            await loadCrudTable(currentTable);
        } else {
            alert('Erreur: ' + data.error);
        }
    } catch (error) {
        alert('Erreur enregistrement');
    }
    return false;
}

function showRadarResults() {
    new bootstrap.Modal(document.getElementById('radarResultsModal')).show();
}

function initRadar() {
    const canvas = document.getElementById('radarCanvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    let angle = 0;
    function draw() {
        const w = canvas.width = canvas.offsetWidth;
        const h = canvas.height = canvas.offsetHeight;
        const cx = w/2, cy = h/2, r = Math.min(w,h)/2 - 20;
        ctx.clearRect(0,0,w,h);
        ctx.strokeStyle = 'rgba(0,255,157,0.3)';
        ctx.lineWidth = 1;
        for(let i=1;i<=4;i++){
            ctx.beginPath();
            ctx.arc(cx,cy,r*i/4,0,Math.PI*2);
            ctx.stroke();
        }
        ctx.strokeStyle = 'rgba(0,255,157,0.2)';
        for(let i=0;i<8;i++){
            const a = (i*Math.PI)/4;
            ctx.beginPath();
            ctx.moveTo(cx,cy);
            ctx.lineTo(cx+Math.cos(a)*r,cy+Math.sin(a)*r);
            ctx.stroke();
        }
        ctx.strokeStyle = 'rgba(0,255,157,0.8)';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(cx,cy);
        ctx.lineTo(cx+Math.cos(angle)*r,cy+Math.sin(angle)*r);
        ctx.stroke();
        const grad = ctx.createRadialGradient(cx,cy,0,cx,cy,r);
        grad.addColorStop(0,'rgba(0,255,157,0.1)');
        grad.addColorStop(1,'transparent');
        ctx.fillStyle = grad;
        ctx.beginPath();
        ctx.moveTo(cx,cy);
        ctx.arc(cx,cy,r,angle-0.3,angle+0.3);
        ctx.closePath();
        ctx.fill();
        angle += 0.02;
        requestAnimationFrame(draw);
    }
    draw();
}

function updateClock() {
    const d = new Date();
    const timeStr = d.toUTCString().split(' ')[4];
    const clockElement = document.getElementById('clock');
    if (clockElement) clockElement.textContent = timeStr + ' UTC';
}

const alertMessages = [
    'STATUT SYSTÈME: NORMAL',
    'SURVEILLANCE: ACTIVE',
    'CHIFFREMENT: AES-256',
    'BASE DE DONNÉES: STABLE',
    'CONNEXIONS: SÉCURISÉES'
];

function updateAlert() {
    const alertText = document.getElementById('alertText');
    if (alertText) alertText.textContent = alertMessages[Math.floor(Math.random() * alertMessages.length)];
}

setInterval(updateAlert, 10000);
updateAlert();
</script>
</body>
</html>
<?php endif; ?>