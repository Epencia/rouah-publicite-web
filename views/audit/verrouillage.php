<?php
require 'database/database.php';



$message = '';
$error = '';

// === LISTE DES TABLES ===
$tables = [
    'albums', 'annonces', 'articles', 'audits', 'caisses', 'commandes',
    'contacts', 'ecritures_comptables', 'informations', 'licences',
    'plan_comptable', 'transactions', 'user_tokens', 'utilisateurs',
    'versets', 'visiteurs'
];

// === FONCTION : Vérifier si une table est verrouillée (dans cette session) ===
function is_table_locked($con, $table) {
    try {
        $con->query("INSERT INTO `$table` (utilisateur_id) VALUES ('test_lock')");
        return false;
    } catch (Exception $e) {
        return (strpos($e->getMessage(), 'write lock') !== false || 
                strpos($e->getMessage(), 'read-only') !== false);
    }
}

// === ÉTAT GLOBAL ===
$all_locked = true;
$locked_tables = [];
foreach ($tables as $table) {
    if (is_table_locked($con, $table)) {
        $locked_tables[] = $table;
    } else {
        $all_locked = false;
    }
}

// === VERROUILLER TOUTES LES TABLES ===
if (isset($_POST['lock_all'])) {
    try {
        $con->beginTransaction();
        foreach ($tables as $table) {
            $con->exec("LOCK TABLES `$table` READ");
        }
        $con->commit();

        $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$_SESSION['utilisateur_id'], 'Verrouillage global', 'Maintenance', 'Toutes les tables verrouillées en lecture seule', date('Y-m-d H:i:s'), 'Succès']);

        $message = "Toutes les tables sont maintenant en <strong>lecture seule</strong>.";
    } catch (Exception $e) {
        $con->rollBack();
        $error = "Échec du verrouillage global : " . $e->getMessage();
    }
}

// === VERROUILLER UNE SEULE TABLE ===
if (isset($_POST['lock_table'])) {
    $table = $_POST['table'] ?? '';
    if (in_array($table, $tables)) {
        try {
            $con->exec("LOCK TABLES `$table` READ");
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Verrouillage table', 'Maintenance', "Table $table verrouillée", date('Y-m-d H:i:s'), 'Succès']);
            $message = "Table <strong>$table</strong> verrouillée en lecture seule.";
        } catch (Exception $e) {
            $error = "Échec : " . $e->getMessage();
        }
    } else {
        $error = "Table invalide.";
    }
}

// === DÉVERROUILLER TOUT ===
if (isset($_POST['unlock_all'])) {
    try {
        $con->exec("UNLOCK TABLES");
        $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$_SESSION['utilisateur_id'], 'Déverrouillage global', 'Maintenance', 'Toutes les tables déverrouillées', date('Y-m-d H:i:s'), 'Succès']);
        $message = "Toutes les tables sont <strong>déverrouillées</strong>.";
    } catch (Exception $e) {
        $error = "Échec du déverrouillage : " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Verrouillage des Tables</title>
    <?php include 'config/content.php'; ?>
    <style>
       :root {
            --light-bg: #f5f5f5;
            --light-red: #dc3545;
            --light-green: #28a745;
            --light-blue: #0366d6;
            --light-orange: #fd7e14;
            --light-card-bg: #ffffff;
            --light-border: #e0e0e0;
            --light-text: #24292e;
            --light-muted: #6a737d;        }

        .github-main {
            margin-left: 280px;
            padding: 0;
            background-color: var(--light-bg);
            flex: 1;
            display: flex;
            flex-direction: column;
            height: 100vh;
            overflow: hidden;
        }

        .github-content {
            padding: 24px;
            overflow-y: auto;
            margin-top: 70px;
            height: calc(100vh - 70px);
        }

        .github-header {
            padding-bottom: 16px;
            border-bottom: 1px solid var(--light-border);
            margin-bottom: 24px;
        }

        .github-card {
            background-color: var(--light-card-bg);
            border: 1px solid var(--light-border);
            border-radius: 8px;
            padding: 20px;
            transition: all 0.2s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .github-card:hover {
            border-color: var(--light-blue);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .github-card-title {
            font-size: 16px;
            font-weight: 500;
            margin-bottom: 8px;
            color: var(--light-text);
        }

        .github-btn {
            background-color: var(--light-green);
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn:hover {
            background-color: #2ea043;
        }

        .github-btn-danger {
            background-color: #cf222e;
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
        }

        .github-btn-danger:hover {
            background-color: #dc3545;
        }

        .github-btn-outline {
            background-color: transparent;
            color: var(--light-text);
            border: 1px solid var(--light-border);
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
        }

        .github-btn-outline:hover {
            background-color: var(--light-hover);
            border-color: var(--light-text);
        }

        .github-content::-webkit-scrollbar {
            width: 8px;
        }

        .github-content::-webkit-scrollbar-thumb {
            background-color: var(--light-border);
            border-radius: 4px;
        }

        .lock-btn {
            padding: 12px 20px;
            font-size: 15px;
            font-weight: 600;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            margin: 8px 0;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .lock-btn.lock { background: var(--light-red); color: white; }
        .lock-btn.lock:hover { background: #c82333; transform: translateY(-2px); }
        .lock-btn.unlock { background: var(--light-green); color: white; }
        .lock-btn.unlock:hover { background: #218838; transform: translateY(-2px); }

        .table-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 12px;
            margin: 16px 0;
        }
        .table-item {
            background: #f8f9fa;
            border: 1px solid var(--light-border);
            border-radius: 8px;
            padding: 12px;
            text-align: center;
            font-size: 14px;
            position: relative;
        }
        .table-item.locked {
            background: #f8d7da;
            border-color: #f5c6cb;
            color: #721c24;
        }
        .table-item .badge {
            position: absolute;
            top: -8px;
            right: -8px;
            font-size: 11px;
            padding: 4px 8px;
            border-radius: 12px;
        }
        .table-item.locked .badge { background: var(--light-red); color: white; }
        .table-item.unlocked .badge { background: var(--light-green); color: white; }

        .status-global {
            padding: 16px;
            border-radius: 8px;
            font-weight: bold;
            text-align: center;
            margin: 20px 0;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .status-global.locked { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .status-global.unlocked { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }

        .info-box {
            background: #e7f3ff;
            border: 1px solid #bee5eb;
            border-radius: 8px;
            padding: 16px;
            margin: 16px 0;
            font-size: 14px;
        }

        @media (max-width: 991px) {
            .github-main { margin-left: 0; }
            .table-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <main class="github-main">
        <div class="github-content">

            <!-- Messages -->
            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- État Global -->
            <div class="github-card">
                <h4>État du Verrouillage</h4>
                <div class="status-global <?php echo $all_locked ? 'locked' : 'unlocked'; ?>">
                    <?php if ($all_locked): ?>
                        TOUTES LES TABLES SONT VERROUILLÉES
                    <?php else: ?>
                        CERTAINES TABLES SONT DÉVERROUILLÉES
                    <?php endif; ?>
                </div>

                <div class="info-box">
                    <strong>Tables verrouillées :</strong> <?php echo count($locked_tables); ?> / <?php echo count($tables); ?><br>
                    <?php if (!empty($locked_tables)): ?>
                        <small><strong>Verrouillées :</strong> <?php echo implode(', ', $locked_tables); ?></small>
                    <?php endif; ?>
                </div>

                <div class="d-flex gap-2">
                    <?php if (!$all_locked): ?>
                        <form method="POST" class="flex-fill">
                            <button type="submit" name="lock_all" class="lock-btn lock">
                                Verrouiller TOUTES les tables
                            </button>
                        </form>
                    <?php endif; ?>
                    <form method="POST" class="flex-fill">
                        <button type="submit" name="unlock_all" class="lock-btn unlock">
                            Déverrouiller TOUT
                        </button>
                    </form>
                </div>
            </div>

            <!-- Verrouillage par Table -->
            <div class="github-card">
                <h4>Verrouillage par Table</h4>
                <p class="text-muted mb-3">Cliquez sur une table pour la verrouiller/déverrouiller individuellement.</p>

                <div class="table-grid">
                    <?php foreach ($tables as $table): 
                        $is_locked = in_array($table, $locked_tables);
                    ?>
                        <div class="table-item <?php echo $is_locked ? 'locked' : 'unlocked'; ?>">
                            <div class="badge"><?php echo $is_locked ? 'Verrouillé' : 'Déverrouillé'; ?></div>
                            <strong><?php echo htmlspecialchars($table); ?></strong>
                            <form method="POST" class="mt-2">
                                <input type="hidden" name="table" value="<?php echo htmlspecialchars($table); ?>">
                                <button type="submit" name="lock_table" class="btn btn-sm <?php echo $is_locked ? 'btn-outline-danger' : 'btn-outline-success'; ?>">
                                    <?php echo $is_locked ? 'Déverrouiller' : 'Verrouiller'; ?>
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>

                <hr>

                <div class="alert alert-info">
                    <strong>Note :</strong><br>
                    • Le verrouillage est <strong>par session</strong> (expire à la déconnexion).<br>
                    • Idéal pour <strong>sauvegarde, audit, maintenance</strong>.<br>
                    • Aucune donnée ne peut être ajoutée/modifiée/supprimée sur les tables verrouillées.
                </div>
            </div>
        </div>
    </main>

    <script>
        // Auto-dismiss alerts
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>