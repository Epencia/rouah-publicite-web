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

// === FONCTION DE SAUVEGARDE PAR TABLE (PHP PUR) ===
function backup_table($con, $table) {
    $return = "-- --------------------------------------------------------\n\n";
    $return .= "--\n-- Structure de la table `$table`\n--\n\n";
    $return .= "DROP TABLE IF EXISTS `$table`;\n";

    try {
        $stmt = $con->query("SHOW CREATE TABLE `$table`");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $return .= $row['Create Table'] . ";\n\n";

        $return .= "--\n-- Contenu de la table `$table`\n--\n\n";
        $stmt = $con->query("SELECT * FROM `$table`");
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
                    $values[] = "'" . $con->quote($value) . "'";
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

// === TRAITEMENT DES REQUÊTES POST ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $filename = '';
    $sql_content = '';

    // Configuration des en-têtes
    if ($action === 'backup_all' || $action === 'backup_table') {
        if ($action === 'backup_all') {
            $filename = "rouah_backup_complet_" . date('Y-m-d_H-i-s') . ".sql";
        } else {
            $table = $_POST['table'] ?? '';
            if (!in_array($table, $tables)) {
                $error = "Table invalide sélectionnée.";
            } else {
                $filename = "rouah_{$table}_" . date('Y-m-d_H-i-s') . ".sql";
            }
        }

        if (empty($error)) {
            // En-tête phpMyAdmin
            $sql_content .= "-- phpMyAdmin SQL Dump\n";
            $sql_content .= "-- version 5.2.1\n";
            $sql_content .= "-- https://www.phpmyadmin.net/\n";
            $sql_content .= "--\n";
            $sql_content .= "-- Hôte : " . $_SERVER['HTTP_HOST'] . "\n";
            $sql_content .= "-- Généré le : " . date('D d M Y à H:i') . "\n";
            $sql_content .= "-- Version du serveur : " . $con->query('SELECT VERSION()')->fetchColumn() . "\n";
            $sql_content .= "-- Version de PHP : " . phpversion() . "\n\n";
            $sql_content .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
            $sql_content .= "START TRANSACTION;\n";
            $sql_content .= "SET time_zone = \"+00:00\";\n\n";
            $sql_content .= "--\n-- Base de données : `rouah`\n--\n\n";

            // Génération du contenu
            if ($action === 'backup_all') {
                $sql_content .= "-- === SAUVEGARDE COMPLÈTE ===\n\n";
                foreach ($tables as $table) {
                    $sql_content .= backup_table($con, $table);
                }
                $message = "Sauvegarde complète générée avec succès ! (16 tables)";
            } else {
                $sql_content .= "-- === SAUVEGARDE TABLE : $table ===\n\n";
                $sql_content .= backup_table($con, $table);
                $message = "Sauvegarde de la table '$table' générée avec succès !";
            }

            $sql_content .= "\nCOMMIT;\n";
            $sql_content .= "-- Fin de la sauvegarde\n";

            // === TÉLÉCHARGEMENT AUTOMATIQUE ===
            header('Content-Type: application/sql; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($sql_content));
            header('Cache-Control: no-cache, no-store, must-revalidate');
            header('Pragma: no-cache');
            header('Expires: 0');

            echo $sql_content;
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Sauvegarde Base de Données</title>
    <?php include 'config/content.php'; ?>
    <style>
        :root {
            --light-bg: #f5f5f5;
            --light-border: #e0e0e0;
            --light-blue: #0366d6;
            --light-text: #24292e;
            --light-green: #28a745;
            --light-hover: #f6f8fa;
            --light-text-secondary: #6a737d;
            --light-card-bg: #ffffff;
        }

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
            background-color: var(--light-blue);
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn:hover {
            background-color: red;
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

        @media (max-width: 991.98px) {
            .github-main { margin-left: 0; }
        }
        .table-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
            list-style: none;
            padding: 0;
            margin: 16px 0;
        }
        .table-grid li { margin: 0; }
        .backup-info {
            background: #e7f3ff;
            border: 1px solid #bee5eb;
            border-radius: 6px;
            padding: 12px;
            margin: 16px 0;
        }
        .loading {
            display: none;
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 6px;
            margin: 20px 0;
        }
        .loading.active { display: block; }
        .loading i { 
            font-size: 24px; 
            color: var(--light-blue); 
            animation: spin 1s linear infinite; 
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        @media (max-width: 991px) { 
            .github-main { margin-left: 0; } 
            .table-grid { grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); }
        }
    </style>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <main class="github-main">
        <div class="github-content">
            <!-- Loading Spinner -->
            <div id="loading" class="loading">
                <i class="bi bi-hourglass-split"></i>
                <p class="mt-2 mb-0"><strong>Génération de la sauvegarde en cours...</strong></p>
                <small class="text-muted">Veuillez patienter, cela peut prendre quelques secondes selon la taille des données.</small>
            </div>

            <div class="github-card">
                <h4><i class="bi bi-database-fill me-2"></i>Sauvegarde de la Base de Données</h4>
                <p class="text-muted">Sélectionnez une option pour générer et télécharger automatiquement votre sauvegarde SQL.</p>

                <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i><?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="backup-info">
                    <strong><i class="bi bi-info-circle me-2"></i>Informations importantes :</strong><br>
                    • Format : SQL compatible phpMyAdmin<br>
                    • Tables incluses : <?php echo count($tables); ?> (<?php echo implode(', ', $tables); ?>)<br>
                    • Données binaires : Images et photos incluses<br>
                    • Encodage : UTF-8 avec caractères spéciaux préservés
                </div>

                <hr>

                <h5><i class="bi bi-download me-2"></i>Sauvegarde Complète</h5>
                <p class="mb-3">Téléchargez toutes les tables en un seul fichier SQL.</p>
                <form method="POST" id="form-complete">
                    <input type="hidden" name="action" value="backup_all">
                    <button type="submit" class="github-btn" onclick="showLoading()">
                        <i class="bi bi-database-gear me-2"></i>
                        📦 Télécharger TOUTE la base (<?php echo count($tables); ?> tables)
                    </button>
                </form>

                <hr>

                <h5><i class="bi bi-table me-2"></i>Sauvegarde par Table</h5>
                <p class="mb-3">Sélectionnez une table spécifique pour une sauvegarde ciblée.</p>
                
                <form method="POST" id="form-table">
                    <div class="table-grid">
                        <?php foreach ($tables as $table): ?>
                            <button type="submit" 
                                    name="table" 
                                    value="<?php echo htmlspecialchars($table); ?>" 
                                    class="github-btn github-btn-table" 
                                    onclick="showLoading()">
                                <i class="bi bi-table me-1"></i>
                                <?php echo htmlspecialchars($table); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="action" value="backup_table">
                </form>

                <hr>

                <div class="text-center text-muted small">
                    <i class="bi bi-shield-check me-2"></i>
                    <strong>Sécurité :</strong> Accès réservé aux Administrateurs<br>
                    <i class="bi bi-download me-2"></i>
                    <strong>Téléchargement :</strong> Fichiers générés en temps réel, pas de stockage serveur<br>
                    <i class="bi bi-clock me-2"></i>
                    <strong>Temps :</strong> Variable selon la taille des données (quelques secondes à plusieurs minutes)
                </div>
            </div>
        </div>
    </main>

    <script>
        function showLoading() {
            document.getElementById('loading').classList.add('active');
            // Reset après 5 secondes si quelque chose ne va pas
            setTimeout(() => {
                document.getElementById('loading').classList.remove('active');
            }, 5000);
        }

        // Gérer les messages d'alerte
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.transition = 'opacity 0.5s';
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 500);
                }, 5000);
            });
        });
    </script>
</body>
</html>