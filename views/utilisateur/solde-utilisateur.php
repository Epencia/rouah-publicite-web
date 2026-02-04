<?php
require 'database/database.php';

$message = '';
$error = '';

// === REQUÊTE : Soldes + Transactions ===
$query = "
    SELECT 
        u.utilisateur_id,
        u.matricule,
        u.nom_prenom,
        u.solde AS solde_stored,
        COALESCE(SUM(CASE WHEN t.type_transaction IN ('Rechargement', 'Dépôt') THEN t.montant_total ELSE 0 END), 0) AS total_entrant,
        COALESCE(SUM(CASE WHEN t.type_transaction IN ('Paiement', 'Retrait') THEN t.montant_total ELSE 0 END), 0) AS total_sortant
    FROM utilisateurs u
    LEFT JOIN transactions t ON u.utilisateur_id = t.utilisateur_id
    GROUP BY u.utilisateur_id, u.matricule, u.nom_prenom, u.solde
    ORDER BY u.nom_prenom
";

try {
    $stmt = $con->query($query);
    $utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Erreur de requête : " . $e->getMessage();
    $utilisateurs = [];
}

// === Calcul du solde réel ===
foreach ($utilisateurs as &$user) {
    $solde_stored = floatval(str_replace(' ', '', $user['solde_stored'] ?? '0'));
    $total_entrant = floatval($user['total_entrant'] ?? 0);
    $total_sortant = floatval($user['total_sortant'] ?? 0);

    $solde_calcule = $total_entrant - $total_sortant;
    $ecart = $solde_stored - $solde_calcule;

    $user['solde_stored_num'] = $solde_stored;
    $user['total_entrant_num'] = $total_entrant;
    $user['total_sortant_num'] = $total_sortant;
    $user['solde_calcule'] = $solde_calcule;
    $user['ecart'] = $ecart;
    $user['statut_ecart'] = $ecart == 0 ? 'OK' : ($ecart > 0 ? 'Excédent' : 'Déficit');
}
unset($user);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Soldes des Utilisateurs</title>
    <?php include 'config/content.php'; ?>
    <style>
        :root {
            --light-bg: #f5f5f5;
            --light-border: #e0e0e0;
            --light-blue: #0366d6;
            --light-green: #28a745;
            --light-red: #dc3545;
            --light-orange: #fd7e14;
            --light-card-bg: #ffffff;
            --light-text: #24292e;
            --light-muted: #6a737d;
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

        .github-card {
            background-color: var(--light-card-bg);
            border: 1px solid var(--light-border);
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }

        .github-card h4 {
            color: var(--light-text);
            margin-bottom: 16px;
            border-bottom: 2px solid var(--light-blue);
            padding-bottom: 8px;
            font-weight: 600;
        }

        /* === BARRE DE RECHERCHE & FILTRE === */
        .search-filter {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .search-box {
            flex: 1;
            min-width: 250px;
            position: relative;
        }

        .search-box input {
            width: 100%;
            padding: 10px 36px 10px 12px;
            border: 1px solid var(--light-border);
            border-radius: 6px;
            font-size: 14px;
            transition: all 0.2s;
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--light-blue);
            box-shadow: 0 0 0 3px rgba(3, 102, 214, 0.1);
        }

        .search-box::after {
            content: 'Search';
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--light-muted);
            font-size: 16px;
        }

        .filter-select {
            padding: 10px 12px;
            border: 1px solid var(--light-border);
            border-radius: 6px;
            background: white;
            font-size: 14px;
            min-width: 160px;
        }

        /* === TABLEAU === */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        th {
            background: #f8f9fa;
            text-align: left;
            padding: 12px 10px;
            font-weight: 600;
            color: var(--light-text);
            border-bottom: 2px solid var(--light-border);
        }
        td {
            padding: 10px;
            border-bottom: 1px solid var(--light-border);
            vertical-align: middle;
        }
        tr:hover {
            background: #f8f9fa;
        }

        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-ok { background: #d4edda; color: #155724; }
        .badge-excedent { background: #fff3cd; color: #856404; }
        .badge-deficit { background: #f8d7da; color: #721c24; }

        .amount {
            font-family: 'Courier New', monospace;
            font-weight: 600;
        }
        .entrant { color: var(--light-green); }
        .sortant { color: var(--light-red); }
        .solde { color: var(--light-blue); }

        .summary {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            margin: 20px 0;
        }
        .summary-card {
            flex: 1;
            min-width: 200px;
            background: var(--light-card-bg);
            border: 1px solid var(--light-border);
            border-radius: 8px;
            padding: 16px;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .summary-card h5 {
            margin: 0 0 8px 0;
            font-size: 14px;
            color: var(--light-muted);
        }
        .summary-card .value {
            font-size: 20px;
            font-weight: 700;
            color: var(--light-text);
        }

        .alert-info {
            background: #e7f3ff;
            border: 1px solid #bee5eb;
            color: #0c5460;
            padding: 12px;
            border-radius: 6px;
            margin: 16px 0;
            font-size: 14px;
        }

        .no-results {
            text-align: center;
            padding: 40px;
            color: var(--light-muted);
            font-style: italic;
        }

        @media (max-width: 991px) {
            .github-main { margin-left: 0; }
            .search-filter { flex-direction: column; }
            .search-box { min-width: 100%; }
        }
    </style>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <main class="github-main">
        <div class="github-content">

            <!-- Messages -->
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="github-card">
                <h4>Soldes des Utilisateurs</h4>
                <p class="text-muted">Analyse des soldes réels vs. calculés à partir des transactions.</p>

                <!-- === BARRE DE RECHERCHE & FILTRE === -->
                <div class="search-filter">
                    <div class="search-box">
                        <input type="text" id="searchInput" placeholder="Rechercher par nom, matricule, solde, écart..." autocomplete="off">
                    </div>
                    <select id="statusFilter" class="filter-select">
                        <option value="">Tous les statuts</option>
                        <option value="OK">OK</option>
                        <option value="Excédent">Excédent</option>
                        <option value="Déficit">Déficit</option>
                    </select>
                </div>

                <!-- Résumé Global -->
                <?php
                $total_stored = array_sum(array_column($utilisateurs, 'solde_stored_num'));
                $total_entrant = array_sum(array_column($utilisateurs, 'total_entrant_num'));
                $total_sortant = array_sum(array_column($utilisateurs, 'total_sortant_num'));
                $total_calcule = $total_entrant - $total_sortant;
                $ecart_global = $total_stored - $total_calcule;
                ?>
                <div class="summary">
                    <div class="summary-card">
                        <h5>Total Stocké</h5>
                        <div class="value solde"><?php echo number_format($total_stored, 0, ',', ' '); ?> FCFA</div>
                    </div>
                    <div class="summary-card">
                        <h5>Total Entrant</h5>
                        <div class="value entrant">+<?php echo number_format($total_entrant, 0, ',', ' '); ?> FCFA</div>
                    </div>
                    <div class="summary-card">
                        <h5>Total Sortant</h5>
                        <div class="value sortant">-<?php echo number_format($total_sortant, 0, ',', ' '); ?> FCFA</div>
                    </div>
                    <div class="summary-card">
                        <h5>Solde Calculé</h5>
                        <div class="value solde"><?php echo number_format($total_calcule, 0, ',', ' '); ?> FCFA</div>
                    </div>
                    <div class="summary-card">
                        <h5>Écart Global</h5>
                        <div class="value <?php echo $ecart_global > 0 ? 'entrant' : ($ecart_global < 0 ? 'sortant' : ''); ?>">
                            <?php echo $ecart_global > 0 ? '+' : ''; ?><?php echo number_format($ecart_global, 0, ',', ' '); ?> FCFA
                        </div>
                    </div>
                </div>

                <div class="alert-info">
                    <strong>Types inclus :</strong><br>
                    • <strong>Entrant :</strong> Rechargement, Dépôt<br>
                    • <strong>Sortant :</strong> Paiement, Retrait
                </div>

                <!-- Tableau -->
                <div style="overflow-x: auto;">
                    <table id="soldesTable">
                        <thead>
                            <tr>
                                <th>Matricule</th>
                                <th>Nom</th>
                                <th>Solde Stocké</th>
                                <th>Entrant</th>
                                <th>Sortant</th>
                                <th>Solde Calculé</th>
                                <th>Écart</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            <?php foreach ($utilisateurs as $user): ?>
                                <tr data-status="<?php echo $user['statut_ecart']; ?>">
                                    <td><strong><?php echo htmlspecialchars($user['matricule'] ?? 'N/A'); ?></strong></td>
                                    <td><?php echo htmlspecialchars($user['nom_prenom']); ?></td>
                                    <td class="amount solde"><?php echo number_format($user['solde_stored_num'], 0, ',', ' '); ?></td>
                                    <td class="amount entrant">+<?php echo number_format($user['total_entrant_num'], 0, ',', ' '); ?></td>
                                    <td class="amount sortant">-<?php echo number_format($user['total_sortant_num'], 0, ',', ' '); ?></td>
                                    <td class="amount solde"><?php echo number_format($user['solde_calcule'], 0, ',', ' '); ?></td>
                                    <td class="amount <?php echo $user['ecart'] > 0 ? 'entrant' : ($user['ecart'] < 0 ? 'sortant' : ''); ?>">
                                        <?php echo $user['ecart'] > 0 ? '+' : ''; ?><?php echo number_format($user['ecart'], 0, ',', ' '); ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php 
                                            echo $user['statut_ecart'] === 'OK' ? 'ok' : 
                                                 ($user['statut_ecart'] === 'Excédent' ? 'excedent' : 'deficit');
                                        ?>">
                                            <?php echo $user['statut_ecart']; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div id="noResults" class="no-results" style="display: none;">
                    Aucune correspondance trouvée.
                </div>
            </div>
        </div>
    </main>

    <!-- === JavaScript : Recherche + Filtre === -->
    <script>
        const searchInput = document.getElementById('searchInput');
        const statusFilter = document.getElementById('statusFilter');
        const tableBody = document.getElementById('tableBody');
        const rows = tableBody.querySelectorAll('tr');
        const noResults = document.getElementById('noResults');

        function filterTable() {
            const query = searchInput.value.toLowerCase().trim();
            const status = statusFilter.value;
            let visibleCount = 0;

            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                const text = Array.from(cells).map(td => td.textContent.toLowerCase()).join(' ');
                const rowStatus = row.getAttribute('data-status');

                const matchesSearch = query === '' || text.includes(query);
                const matchesStatus = status === '' || rowStatus === status;

                if (matchesSearch && matchesStatus) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            noResults.style.display = visibleCount === 0 ? 'block' : 'none';
        }

        searchInput.addEventListener('input', filterTable);
        statusFilter.addEventListener('change', filterTable);

        // Lancer au chargement
        filterTable();
    </script>
</body>
</html>