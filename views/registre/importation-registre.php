<?php
ob_start();
require 'database/database.php';

$message = $error = '';
$source_host = $source_db = $source_user = $source_pass = '';
$source_connected = false;
$source_pdo = null;
$tables_list = [];

// Récupérer toutes les bases depuis base_acces
$base_acces_list = [];
try {
    $stmt = $con->query("SELECT code, hote, nom_base, utilisateur, mot_passe FROM base_acces ORDER BY nom_base");
    $base_acces_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Erreur lecture base_acces : " . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // === REMPLIR LES CHAMPS DEPUIS base_acces ===
        if (isset($_POST['btn_load_access'])) {
            $code = $_POST['base_acces_code'] ?? '';
            if (empty($code)) {
                throw new Exception("Veuillez sélectionner une base.");
            }
            $stmt = $con->prepare("SELECT hote, nom_base, utilisateur, mot_passe FROM base_acces WHERE code = ?");
            $stmt->execute([$code]);
            $access = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$access) {
                throw new Exception("Accès non trouvé.");
            }
            $source_host = $access['hote'];
            $source_db = $access['nom_base'];
            $source_user = $access['utilisateur'];
            $source_pass = $access['mot_passe']; // En clair (attention sécurité)
            $message = "Accès <strong>{$source_db}</strong> chargé depuis base_acces.";
        }

        // === CONNEXION À LA BASE SOURCE ===
        if (isset($_POST['btn_connect']) || isset($_POST['btn_import_table'])) {
            $source_host = trim($_POST['source_host'] ?? '');
            $source_db = trim($_POST['source_db'] ?? '');
            $source_user = trim($_POST['source_user'] ?? '');
            $source_pass = $_POST['source_pass'] ?? '';

            if (empty($source_host) || empty($source_db) || empty($source_user)) {
                throw new Exception('Hôte, base et utilisateur requis.');
            }

            $source_pdo = new PDO(
                "mysql:host=$source_host;port=3306;dbname=$source_db;charset=utf8mb4",
                $source_user,
                $source_pass,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            $source_pdo->query("SELECT 1");
            $source_connected = true;

            // Récupérer les tables
            $stmt = $source_pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE' AND Tables_in_$source_db NOT IN ('base_acces', 'base_donnees')");
            $tables_list = [];
            while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
                $table_name = $row[0];
                $check = $con->prepare("SELECT COUNT(*) FROM base_donnees WHERE nom_base = ? AND nom_table = ?");
                $check->execute([$source_db, $table_name]);
                $tables_list[] = [
                    'nom' => $table_name,
                    'deja_importee' => $check->fetchColumn() > 0
                ];
            }

            if (!isset($_POST['btn_import_table'])) {
                $message = "Connexion à <strong>$source_db</strong>@$source_host réussie ! (" . count($tables_list) . " tables)";
            }
        }

        // === IMPORT D'UNE TABLE (AJAX) ===
        if (isset($_POST['btn_import_table'])) {
            ob_clean();
            $response = ['success' => false, 'message' => ''];

            try {
                $table_name = $_POST['table_name'] ?? '';
                $source_host = $_POST['source_host'] ?? '';
                $source_db = $_POST['source_db'] ?? '';
                $source_user = $_POST['source_user'] ?? '';
                $source_pass = $_POST['source_pass'] ?? '';

                if (empty($table_name) || empty($source_host) || empty($source_db)) {
                    throw new Exception("Paramètres manquants.");
                }

                $source_pdo = new PDO(
                    "mysql:host=$source_host;port=3306;dbname=$source_db;charset=utf8mb4",
                    $source_user,
                    $source_pass,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );

                $check = $con->prepare("SELECT COUNT(*) FROM base_donnees WHERE nom_base = ? AND nom_table = ?");
                $check->execute([$source_db, $table_name]);
                if ($check->fetchColumn() > 0) {
                    throw new Exception("Table `$table_name` déjà importée.");
                }

                $stmt = $source_pdo->prepare("SELECT * FROM `$table_name`");
                $stmt->execute();
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Nettoyage BLOB + UTF-8
                foreach ($rows as &$row) {
                    foreach ($row as $key => &$value) {
                        if (is_resource($value)) {
                            $value = null;
                            continue;
                        }
                        if (is_string($value) && strlen($value) > 50000) {
                            $value = null;
                            continue;
                        }
                        if (is_string($value) && !mb_check_encoding($value, 'UTF-8')) {
                            $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
                            $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x80-\x9F]/u', '', $value);
                        }
                    }
                }
                unset($row, $value);

                $max_rows = 100000;
                if (count($rows) > $max_rows) {
                    $rows = array_slice($rows, 0, $max_rows);
                }

                $donnee_json = json_encode(['contenu' => $rows], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($donnee_json === false) {
                    throw new Exception("Erreur JSON : " . json_last_error_msg());
                }

                $code = uniqid('TBL_');
                $stmt = $con->prepare("
                    INSERT INTO base_donnees (code, nom_table, donnee_json, nom_base)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$code, $table_name, $donnee_json, $source_db]);

                $audit = $con->prepare("
                    INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $audit->execute([
                    $_SESSION['utilisateur_id'] ?? 0,
                    'Import table',
                    'Base Données',
                    "Table: $table_name → Base: $source_db@$source_host (" . count($rows) . " lignes)",
                    date('Y-m-d H:i:s'),
                    'Succès'
                ]);

                $response = [
                    'success' => true,
                    'message' => "Table `$table_name` importée (" . count($rows) . " lignes)."
                ];

            } catch (Exception $e) {
                $response['message'] = $e->getMessage();
            }

            header('Content-Type: application/json');
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
            exit;
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Importation de base de données</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <?php include 'config/content.php'; ?>
    <style>
        :root {
            --light-bg: #f5f5f5;
            --light-border: #e0e0e0;
            --light-blue: #0366d6;
            --light-green: #28a745;
            --light-card-bg: #ffffff;
        }
        .github-main { margin-left: 280px; padding: 0; background-color: var(--light-bg); flex: 1; display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        .github-content { padding: 24px; overflow-y: auto; margin-top: 70px; height: calc(100vh - 70px); }
        .github-card { background-color: var(--light-card-bg); border: 1px solid var(--light-border); border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); transition: all 0.2s ease; }
        .github-card:hover { border-color: var(--light-blue); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .github-btn { background-color: var(--light-green); color: white; border-radius: 6px; padding: 8px 16px; font-size: 14px; font-weight: 500; }
        .github-btn:hover { background-color: #2ea043; }
        .table-import.imported { opacity: 0.6; pointer-events: none; }
        .progress { height: 8px; }
        #import-log { max-height: 300px; overflow-y: auto; border: 1px solid #ddd; padding: 8px; border-radius: 4px; background: #f8f9fa; font-size: 0.9em; }
        .form-control[readonly] { background-color: #e9ecef; }
        @media (max-width: 991.98px) { .github-main { margin-left: 0; } }
        <?php if ($_SESSION['role'] !== 'Administrateur' && $_SESSION['role'] !== 'Superviseur'): ?>
            #import-all-tables { display: none; }
        <?php endif; ?>
    </style>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>
    <main class="github-main">
        <div class="github-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4>Importation de base de données</h4>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?= $message ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- ÉTAPE 1 : CHARGER UN ACCÈS DEPUIS base_acces -->
            <div class="github-card mb-4">
                <h5 class="mb-3">1. Charger un accès</h5>
                <form method="POST" class="row g-3 align-items-center">
                    <div class="col-md-8">
                        <select name="base_acces_code" class="form-select" required>
                            <option value="">-- Sélectionner une base --</option>
                            <?php foreach ($base_acces_list as $ba): ?>
                                <option value="<?= htmlspecialchars($ba['code']) ?>">
                                    <?= htmlspecialchars($ba['nom_base']) ?> @ <?= htmlspecialchars($ba['hote']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" name="btn_load_access" class="btn github-btn w-100">
                            Afficher les accès
                        </button>
                    </div>
                </form>
            </div>

            <!-- ÉTAPE 2 : CONNEXION MANUELLE OU AUTOMATIQUE -->
            <div class="github-card mb-4">
                <h5 class="mb-3">2. Connexion à la base source</h5>
                <form method="POST" class="row g-3">
                    <div class="col-md-2">
                        <input type="text" name="source_host" class="form-control" placeholder="Hôte" 
                               value="<?= htmlspecialchars($source_host) ?>" readonly required>
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="source_db" class="form-control" placeholder="Nom de la base" 
                               value="<?= htmlspecialchars($source_db) ?>" readonly required>
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="source_user" class="form-control" placeholder="Utilisateur" 
                               value="<?= htmlspecialchars($source_user) ?>" readonly required>
                    </div>
                    <div class="col-md-2">
                        <input type="password" name="source_pass" class="form-control" placeholder="Mot de passe" 
                               value="<?= htmlspecialchars($source_pass) ?>" readonly>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" name="btn_connect" class="btn github-btn w-100">Connexion</button>
                    </div>
                </form>
            </div>

            <!-- ÉTAPE 3 : LISTE DES TABLES -->
            <?php if ($source_connected && !empty($tables_list)): ?>
            <div class="github-card mb-4">
                <h5 class="mb-3">3. Tables détectées (<?= count($tables_list) ?>)</h5>
                <div class="mb-3">
                    <button id="import-all-tables" class="btn btn-success">
                        Importer toutes les tables non importées
                    </button>
                    <div class="progress mt-2" style="display:none;">
                        <div class="progress-bar" role="progressbar" style="width: 0%;">0%</div>
                    </div>
                    <div id="import-log" class="mt-2 small text-muted"></div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Table</th>
                                <th>Statut</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tables_list as $table): ?>
                            <tr class="table-import <?= $table['deja_importee'] ? 'imported' : '' ?>">
                                <td><code><?= htmlspecialchars($table['nom']) ?></code></td>
                                <td>
                                    <?php if ($table['deja_importee']): ?>
                                        <span class="badge bg-success">Importée</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">En attente</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!$table['deja_importee']): ?>
                                        <button class="btn btn-sm btn-outline-primary import-single"
                                                data-table="<?= htmlspecialchars($table['nom']) ?>">
                                            Importer
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
        $(document).ready(function() {
            const sourceData = {
                source_host: <?= json_encode($source_host) ?>,
                source_db: <?= json_encode($source_db) ?>,
                source_user: <?= json_encode($source_user) ?>,
                source_pass: <?= json_encode($source_pass) ?>
            };

            $('.import-single').on('click', function() {
                const btn = $(this);
                const table = btn.data('table');
                btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

                $.post('', {
                    ...sourceData,
                    btn_import_table: true,
                    table_name: table
                })
                .done(function(res) {
                    let data;
                    try { data = typeof res === 'string' ? JSON.parse(res) : res; }
                    catch (e) {
                        $('#import-log').prepend(`<div class="text-danger">${table}: JSON invalide</div>`);
                        return;
                    }
                    $('#import-log').prepend(`<div class="${data.success ? 'text-success' : 'text-danger'}">${table}: ${data.message}</div>`);
                    if (data.success) {
                        btn.closest('tr').addClass('imported')
                            .find('td:eq(1)').html('<span class="badge bg-success">Importée</span>');
                        btn.remove();
                    }
                })
                .fail(() => $('#import-log').prepend(`<div class="text-danger">${table}: Échec réseau</div>`))
                .always(() => btn.prop('disabled', false).html('Importer'));
            });

            $('#import-all-tables').on('click', function() {
                const btn = $(this);
                const progress = btn.next('.progress');
                const bar = progress.find('.progress-bar');
                const log = $('#import-log');
                const tables = $('.table-import:not(.imported) .import-single').map((i, el) => $(el).data('table')).get();

                if (!tables.length) return alert('Aucune table à importer.');

                btn.prop('disabled', true);
                progress.show();
                log.html('');
                let i = 0, total = tables.length;

                function importNext() {
                    if (i >= total) {
                        log.prepend('<div class="text-success fw-bold">Import global terminé !</div>');
                        btn.prop('disabled', false);
                        return;
                    }
                    const table = tables[i];
                    $.post('', { ...sourceData, btn_import_table: true, table_name: table })
                    .done(function(res) {
                        let data;
                        try { data = typeof res === 'string' ? JSON.parse(res) : res; }
                        catch (e) { log.prepend(`<div class="text-danger">${table}: Erreur parsing JSON</div>`); return; }
                        log.prepend(`<div class="${data.success ? 'text-success' : 'text-danger'}">${table}: ${data.message}</div>`);
                        if (data.success) {
                            $(`.table-import td code:contains('${table}')`).closest('tr')
                                .addClass('imported')
                                .find('td:eq(1)').html('<span class="badge bg-success">Importée</span>')
                                .find('.import-single').remove();
                        }
                    })
                    .always(() => {
                        i++;
                        const percent = Math.round(i / total * 100);
                        bar.css('width', percent + '%').text(percent + '%');
                        importNext();
                    });
                }
                importNext();
            });
        });
    </script>
</body>
</html>
<?php ob_end_flush(); ?>