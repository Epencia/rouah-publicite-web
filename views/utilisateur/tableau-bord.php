<?php
////session_start();
require 'database/database.php';

// Récupérer les statistiques pour les graphiques
try {
    // Statistiques utilisateurs
    $stmt = $con->prepare('SELECT role, COUNT(*) as count FROM utilisateurs GROUP BY role');
    $stmt->execute();
    $user_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Statistiques des états utilisateurs
    $stmt = $con->prepare('SELECT etat, COUNT(*) as count FROM utilisateurs GROUP BY etat');
    $stmt->execute();
    $user_etats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Statistiques des transactions
    $stmt = $con->prepare('SELECT type_transaction, COUNT(*) as count FROM transactions GROUP BY type_transaction');
    $stmt->execute();
    $transaction_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Statistiques des commandes
    $stmt = $con->prepare('SELECT etat_commande, COUNT(*) as count FROM commandes GROUP BY etat_commande');
    $stmt->execute();
    $commande_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Total utilisateurs
    $stmt = $con->prepare('SELECT COUNT(*) as total FROM utilisateurs');
    $stmt->execute();
    $total_users = $stmt->fetchColumn();
    
    // Total transactions
    $stmt = $con->prepare('SELECT COUNT(*) as total FROM transactions');
    $stmt->execute();
    $total_transactions = $stmt->fetchColumn();
    
    // Total commandes
    $stmt = $con->prepare('SELECT COUNT(*) as total FROM commandes');
    $stmt->execute();
    $total_commandes = $stmt->fetchColumn();
    
    // Total articles
    $stmt = $con->prepare('SELECT COUNT(*) as total FROM articles');
    $stmt->execute();
    $total_articles = $stmt->fetchColumn();
    
    // Total annonces
    $stmt = $con->prepare('SELECT COUNT(*) as total FROM annonces');
    $stmt->execute();
    $total_annonces = $stmt->fetchColumn();
    
    // Total licences
    $stmt = $con->prepare('SELECT COUNT(*) as total FROM licences');
    $stmt->execute();
    $total_licences = $stmt->fetchColumn();
    
    // Total contacts
    $stmt = $con->prepare('SELECT COUNT(*) as total FROM contacts');
    $stmt->execute();
    $total_contacts = $stmt->fetchColumn();
    
    // Évolution des utilisateurs par mois (12 mois de l'année en cours)
    $stmt = $con->prepare('SELECT 
                          DATE_FORMAT(date_saisie, "%Y-%m") as mois,
                          MONTH(date_saisie) as mois_num,
                          COUNT(*) as count 
                          FROM utilisateurs 
                          WHERE YEAR(date_saisie) = YEAR(CURDATE())
                          GROUP BY DATE_FORMAT(date_saisie, "%Y-%m"), MONTH(date_saisie)
                          ORDER BY mois');
    $stmt->execute();
    $user_evolution_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Évolution des transactions par mois (12 mois de l'année en cours)
    $stmt = $con->prepare('SELECT 
                          DATE_FORMAT(date_transaction, "%Y-%m") as mois,
                          MONTH(date_transaction) as mois_num,
                          COUNT(*) as count 
                          FROM transactions 
                          WHERE YEAR(date_transaction) = YEAR(CURDATE())
                          GROUP BY DATE_FORMAT(date_transaction, "%Y-%m"), MONTH(date_transaction)
                          ORDER BY mois');
    $stmt->execute();
    $transaction_evolution_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Créer des données complètes pour 12 mois
    $user_evolution = createCompleteMonthlyData($user_evolution_raw);
    $transaction_evolution = createCompleteMonthlyData($transaction_evolution_raw);
    
    // Statistiques financières
    $stmt = $con->prepare('SELECT 
                          SUM(CAST(montant_transaction as DECIMAL(10,2))) as total_montant,
                          SUM(CAST(frais_transaction as DECIMAL(10,2))) as total_frais,
                          AVG(CAST(montant_transaction as DECIMAL(10,2))) as moyenne_montant
                          FROM transactions 
                          WHERE etat_transaction = "Succes"');
    $stmt->execute();
    $financial_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Top 5 articles les plus chers
    $stmt = $con->prepare('SELECT titre, prix, devise FROM articles ORDER BY CAST(prix as DECIMAL(10,2)) DESC LIMIT 5');
    $stmt->execute();
    $top_articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Dernières transactions
    $stmt = $con->prepare('SELECT numero_transaction, montant_transaction, type_transaction, date_transaction 
                          FROM transactions 
                          ORDER BY date_transaction DESC, heure_transaction DESC 
                          LIMIT 5');
    $stmt->execute();
    $recent_transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Statistiques des modes de règlement
    $stmt = $con->prepare('SELECT mode_reglement, COUNT(*) as count FROM transactions GROUP BY mode_reglement');
    $stmt->execute();
    $payment_methods = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // États des licences
    $stmt = $con->prepare('SELECT etat_licence, COUNT(*) as count FROM licences GROUP BY etat_licence');
    $stmt->execute();
    $licence_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Statistiques des audits
    $stmt = $con->prepare('SELECT module, COUNT(*) as count FROM audits GROUP BY module');
    $stmt->execute();
    $audit_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Connexions des visiteurs (derniers 7 jours)
    $stmt = $con->prepare('SELECT DATE(date_connexion) as date, COUNT(*) as count 
                          FROM visiteurs 
                          WHERE date_connexion >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                          GROUP BY DATE(date_connexion) 
                          ORDER BY date');
    $stmt->execute();
    $visitor_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error = "Erreur lors du chargement des statistiques: " . $e->getMessage();
}

// Fonction pour créer des données mensuelles complètes pour 12 mois
function createCompleteMonthlyData($rawData) {
    $currentYear = date('Y');
    $completeData = [];
    
    // Noms des mois en français
    $monthNames = [
        1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
        5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
        9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
    ];
    
    // Créer un tableau indexé par mois
    $indexedData = [];
    foreach ($rawData as $item) {
        $monthNum = (int)$item['mois_num'];
        $indexedData[$monthNum] = $item;
    }
    
    // Remplir les 12 mois
    for ($month = 1; $month <= 12; $month++) {
        if (isset($indexedData[$month])) {
            $completeData[] = [
                'mois' => $monthNames[$month],
                'mois_num' => $month,
                'count' => $indexedData[$month]['count']
            ];
        } else {
            $completeData[] = [
                'mois' => $monthNames[$month],
                'mois_num' => $month,
                'count' => 0
            ];
        }
    }
    
    return $completeData;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Tableau de Bord</title>
    <?php include 'config/content.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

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
            --light-gold: #ffd700;
            --light-purple: #6f42c1;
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
            padding: 16px;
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
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn:hover {
            background-color: #2ea043;
            border-color: rgba(27, 31, 36, 0.15);
        }

        .github-btn-outline {
            background-color: transparent;
            color: var(--light-text);
            border: 1px solid var(--light-border);
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn-outline:hover {
            background-color: var(--light-hover);
            border-color: var(--light-text);
        }

        .github-btn-danger {
            background-color: #cf222e;
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn-danger:hover {
            background-color: #dc3545;
            border-color: rgba(27, 31, 36, 0.15);
        }

        .github-btn-warning {
            background-color: #d4a72c;
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn-warning:hover {
            background-color: #e0b429;
            border-color: rgba(27, 31, 36, 0.15);
        }

        .github-btn-gold {
            background-color: var(--light-gold);
            color: var(--light-text);
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn-gold:hover {
            background-color: #e6c200;
            border-color: rgba(27, 31, 36, 0.15);
        }

        .github-content::-webkit-scrollbar {
            width: 8px;
        }

        .github-content::-webkit-scrollbar-track {
            background: transparent;
        }

        .github-content::-webkit-scrollbar-thumb {
            background-color: var(--light-border);
            border-radius: 4px;
        }

        .github-content::-webkit-scrollbar-thumb:hover {
            background-color: var(--light-text-secondary);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            border-left: 4px solid var(--light-blue);
            transition: transform 0.2s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card.users { border-left-color: #4e73df; }
        .stat-card.transactions { border-left-color: #1cc88a; }
        .stat-card.commandes { border-left-color: #36b9cc; }
        .stat-card.articles { border-left-color: #f6c23e; }
        .stat-card.annonces { border-left-color: #e74a3b; }
        .stat-card.licences { border-left-color: #6f42c1; }
        .stat-card.contacts { border-left-color: #fd7e14; }
        .stat-card.financial { border-left-color: #20c997; }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--light-text);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.9rem;
            color: var(--light-text-secondary);
            text-transform: uppercase;
            font-weight: 600;
        }

        .stat-icon {
            font-size: 2rem;
            opacity: 0.7;
            margin-bottom: 15px;
        }

        .chart-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .chart-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }

        .chart-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--light-text);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }

        .table-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }

        .table-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--light-text);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .badge-transaction {
            font-size: 0.75rem;
            padding: 4px 8px;
        }

        /* Responsive styles */
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 991.98px) {
            .github-main {
                margin-left: 0;
            }
            
            .chart-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .github-content {
                padding: 16px;
            }
            
            .stat-card {
                padding: 20px;
            }
            
            .chart-card {
                padding: 20px;
            }
        }

        @media (max-width: 576px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .stat-number {
                font-size: 1.75rem;
            }
            
            .chart-container {
                height: 250px;
            }
        }
    </style>

    <main class="github-main" id="mainContent">
        <div class="github-content">
            <div class="github-header">
                <h4 class="mb-2">Tableau de Bord</h4>
                <p class="text-muted mb-0">Vue d'ensemble complète</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Cartes de statistiques principales -->
            <div class="stats-grid">
                <div class="stat-card users">
                    <div class="stat-icon text-primary">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_users ?? 0; ?></div>
                    <div class="stat-label">Utilisateurs Total</div>
                </div>

                <div class="stat-card transactions">
                    <div class="stat-icon text-success">
                        <i class="bi bi-currency-exchange"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_transactions ?? 0; ?></div>
                    <div class="stat-label">Transactions</div>
                </div>

                <div class="stat-card commandes">
                    <div class="stat-icon text-info">
                        <i class="bi bi-cart-check"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_commandes ?? 0; ?></div>
                    <div class="stat-label">Commandes</div>
                </div>

                <div class="stat-card articles">
                    <div class="stat-icon text-warning">
                        <i class="bi bi-box-seam"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_articles ?? 0; ?></div>
                    <div class="stat-label">Articles en Vente</div>
                </div>

                <div class="stat-card annonces">
                    <div class="stat-icon text-danger">
                        <i class="bi bi-megaphone"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_annonces ?? 0; ?></div>
                    <div class="stat-label">Annonces</div>
                </div>

                <div class="stat-card licences">
                    <div class="stat-icon text-purple">
                        <i class="bi bi-id-card"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_licences ?? 0; ?></div>
                    <div class="stat-label">Licences</div>
                </div>

                <div class="stat-card contacts">
                    <div class="stat-icon text-orange">
                        <i class="bi bi-person-lines-fill"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_contacts ?? 0; ?></div>
                    <div class="stat-label">Contacts</div>
                </div>

                <div class="stat-card financial">
                    <div class="stat-icon text-teal">
                        <i class="bi bi-cash-coin"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($financial_stats['total_montant'] ?? 0, 2, ',', ' '); ?> </div>
                    <div class="stat-label">Chiffre d'Affaires</div>
                </div>
            </div>

            <!-- Première ligne de graphiques -->
            <div class="chart-grid">
                <!-- Graphique des rôles utilisateurs -->
                <div class="chart-card">
                    <h5 class="chart-title">
                        <i class="bi bi-pie-chart-fill text-primary"></i>
                        Répartition des Rôles Utilisateurs
                    </h5>
                    <div class="chart-container">
                        <canvas id="userRolesChart"></canvas>
                    </div>
                </div>

                <!-- Graphique des états utilisateurs -->
                <div class="chart-card">
                    <h5 class="chart-title">
                        <i class="bi bi-bar-chart-fill text-success"></i>
                        États des Utilisateurs
                    </h5>
                    <div class="chart-container">
                        <canvas id="userEtatsChart"></canvas>
                    </div>
                </div>

                <!-- Graphique des types de transactions -->
                <div class="chart-card">
                    <h5 class="chart-title">
                        <i class="bi bi-graph-up text-info"></i>
                        Types de Transactions
                    </h5>
                    <div class="chart-container">
                        <canvas id="transactionTypesChart"></canvas>
                    </div>
                </div>

                <!-- Graphique des modes de paiement -->
                <div class="chart-card">
                    <h5 class="chart-title">
                        <i class="bi bi-credit-card text-warning"></i>
                        Modes de Paiement
                    </h5>
                    <div class="chart-container">
                        <canvas id="paymentMethodsChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Deuxième ligne de graphiques -->
            <div class="chart-grid">
                <!-- Graphique des états des commandes -->
                <div class="chart-card">
                    <h5 class="chart-title">
                        <i class="bi bi-clipboard-data text-warning"></i>
                        États des Commandes
                    </h5>
                    <div class="chart-container">
                        <canvas id="commandeEtatsChart"></canvas>
                    </div>
                </div>

                <!-- Graphique des états des licences -->
                <div class="chart-card">
                    <h5 class="chart-title">
                        <i class="bi bi-shield-check text-purple"></i>
                        États des Licences
                    </h5>
                    <div class="chart-container">
                        <canvas id="licenceStatsChart"></canvas>
                    </div>
                </div>

                <!-- Graphique des activités d'audit -->
                <div class="chart-card">
                    <h5 class="chart-title">
                        <i class="bi bi-list-check text-teal"></i>
                        Activités par Module
                    </h5>
                    <div class="chart-container">
                        <canvas id="auditStatsChart"></canvas>
                    </div>
                </div>

                <!-- Graphique des connexions visiteurs -->
                <div class="chart-card">
                    <h5 class="chart-title">
                        <i class="bi bi-graph-up-arrow text-orange"></i>
                        Connexions Visiteurs (7 jours)
                    </h5>
                    <div class="chart-container">
                        <canvas id="visitorStatsChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Graphiques d'évolution -->
            <div class="chart-grid">
                <!-- Graphique d'évolution des utilisateurs -->
                <div class="chart-card">
                    <h5 class="chart-title">
                        <i class="bi bi-calendar-range text-danger"></i>
                        Évolution des Utilisateurs (<?php echo date('Y'); ?>)
                    </h5>
                    <div class="chart-container">
                        <canvas id="userEvolutionChart"></canvas>
                    </div>
                </div>

                <!-- Graphique d'évolution des transactions -->
                <div class="chart-card">
                    <h5 class="chart-title">
                        <i class="bi bi-arrow-up-right text-success"></i>
                        Évolution des Transactions (<?php echo date('Y'); ?>)
                    </h5>
                    <div class="chart-container">
                        <canvas id="transactionEvolutionChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Tableaux de données -->
            <div class="row">
                <!-- Top Articles -->
                <div class="col-md-6">
                    <div class="table-card">
                        <h5 class="table-title">
                            <i class="bi bi-trophy text-warning"></i>
                            Top 5 Articles les Plus Chers
                        </h5>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Article</th>
                                        <th>Prix</th>
                                        <th>Devise</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($top_articles as $article): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($article['titre'] ?? 'N/A'); ?></td>
                                            <td class="fw-bold"><?php echo htmlspecialchars($article['prix'] ?? '0'); ?></td>
                                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($article['devise'] ?? ''); ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($top_articles)): ?>
                                        <tr>
                                            <td colspan="3" class="text-center text-muted">Aucun article trouvé</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Dernières Transactions -->
                <div class="col-md-6">
                    <div class="table-card">
                        <h5 class="table-title">
                            <i class="bi bi-clock-history text-info"></i>
                            Dernières Transactions
                        </h5>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Transaction</th>
                                        <th>Montant</th>
                                        <th>Type</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_transactions as $transaction): ?>
                                        <tr>
                                            <td class="text-truncate" style="max-width: 120px;" title="<?php echo htmlspecialchars($transaction['numero_transaction']); ?>">
                                                <?php echo substr($transaction['numero_transaction'], 0, 15) . '...'; ?>
                                            </td>
                                            <td class="fw-bold"><?php echo htmlspecialchars($transaction['montant_transaction'] ?? '0'); ?> </td>
                                            <td>
                                                <span class="badge 
                                                    <?php echo $transaction['type_transaction'] === 'Rechargement' ? 'bg-success' : 
                                                          ($transaction['type_transaction'] === 'Paiement' ? 'bg-primary' : 
                                                          ($transaction['type_transaction'] === 'Achat' ? 'bg-warning' : 'bg-info')); ?> 
                                                    badge-transaction">
                                                    <?php echo htmlspecialchars($transaction['type_transaction'] ?? 'N/A'); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($transaction['date_transaction'] ?? 'N/A'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($recent_transactions)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">Aucune transaction récente</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Attendre que le DOM soit complètement chargé
        document.addEventListener('DOMContentLoaded', function() {
            // Données PHP vers JavaScript
            const userRolesData = <?php echo json_encode($user_stats ?? []); ?>;
            const userEtatsData = <?php echo json_encode($user_etats ?? []); ?>;
            const transactionTypesData = <?php echo json_encode($transaction_stats ?? []); ?>;
            const commandeEtatsData = <?php echo json_encode($commande_stats ?? []); ?>;
            const userEvolutionData = <?php echo json_encode($user_evolution ?? []); ?>;
            const transactionEvolutionData = <?php echo json_encode($transaction_evolution ?? []); ?>;
            const paymentMethodsData = <?php echo json_encode($payment_methods ?? []); ?>;
            const licenceStatsData = <?php echo json_encode($licence_stats ?? []); ?>;
            const auditStatsData = <?php echo json_encode($audit_stats ?? []); ?>;
            const visitorStatsData = <?php echo json_encode($visitor_stats ?? []); ?>;

            // Configuration des couleurs étendue
            const colors = {
                primary: '#4e73df',
                success: '#1cc88a',
                info: '#36b9cc',
                warning: '#f6c23e',
                danger: '#e74a3b',
                secondary: '#858796',
                purple: '#6f42c1',
                orange: '#fd7e14',
                teal: '#20c997',
                light: '#f8f9fc'
            };

            // Fonction pour initialiser les graphiques
            function initializeCharts() {
                // Graphique des rôles utilisateurs (Doughnut)
                if (document.getElementById('userRolesChart')) {
                    const userRolesCtx = document.getElementById('userRolesChart').getContext('2d');
                    new Chart(userRolesCtx, {
                        type: 'doughnut',
                        data: {
                            labels: userRolesData.map(item => item.role || 'Non défini'),
                            datasets: [{
                                data: userRolesData.map(item => item.count),
                                backgroundColor: [
                                    colors.primary,
                                    colors.success,
                                    colors.info,
                                    colors.warning,
                                    colors.danger,
                                    colors.purple
                                ],
                                borderWidth: 2,
                                borderColor: colors.light
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: {
                                        padding: 20,
                                        usePointStyle: true
                                    }
                                }
                            }
                        }
                    });
                }

                // Graphique des états utilisateurs (Bar)
                if (document.getElementById('userEtatsChart')) {
                    const userEtatsCtx = document.getElementById('userEtatsChart').getContext('2d');
                    new Chart(userEtatsCtx, {
                        type: 'bar',
                        data: {
                            labels: userEtatsData.map(item => item.etat || 'Non défini'),
                            datasets: [{
                                label: 'Nombre d\'utilisateurs',
                                data: userEtatsData.map(item => item.count),
                                backgroundColor: colors.success,
                                borderColor: colors.success,
                                borderWidth: 1
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        stepSize: 1
                                    }
                                }
                            }
                        }
                    });
                }

                // Graphique des types de transactions (Pie)
                if (document.getElementById('transactionTypesChart')) {
                    const transactionTypesCtx = document.getElementById('transactionTypesChart').getContext('2d');
                    new Chart(transactionTypesCtx, {
                        type: 'pie',
                        data: {
                            labels: transactionTypesData.map(item => item.type_transaction || 'Non défini'),
                            datasets: [{
                                data: transactionTypesData.map(item => item.count),
                                backgroundColor: [
                                    colors.primary,
                                    colors.success,
                                    colors.info,
                                    colors.warning
                                ],
                                borderWidth: 2,
                                borderColor: colors.light
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: {
                                        padding: 20,
                                        usePointStyle: true
                                    }
                                }
                            }
                        }
                    });
                }

                // Graphique des modes de paiement
                if (document.getElementById('paymentMethodsChart')) {
                    const paymentMethodsCtx = document.getElementById('paymentMethodsChart').getContext('2d');
                    new Chart(paymentMethodsCtx, {
                        type: 'doughnut',
                        data: {
                            labels: paymentMethodsData.map(item => item.mode_reglement || 'Non défini'),
                            datasets: [{
                                data: paymentMethodsData.map(item => item.count),
                                backgroundColor: [
                                    colors.primary,
                                    colors.success,
                                    colors.info,
                                    colors.warning,
                                    colors.danger,
                                    colors.purple,
                                    colors.orange
                                ],
                                borderWidth: 2,
                                borderColor: colors.light
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: {
                                        padding: 20,
                                        usePointStyle: true
                                    }
                                }
                            }
                        }
                    });
                }

                // Graphique des états des commandes (Doughnut)
                if (document.getElementById('commandeEtatsChart')) {
                    const commandeEtatsCtx = document.getElementById('commandeEtatsChart').getContext('2d');
                    new Chart(commandeEtatsCtx, {
                        type: 'doughnut',
                        data: {
                            labels: commandeEtatsData.map(item => item.etat_commande || 'Non défini'),
                            datasets: [{
                                data: commandeEtatsData.map(item => item.count),
                                backgroundColor: [
                                    colors.primary,
                                    colors.success,
                                    colors.warning,
                                    colors.danger,
                                    colors.info
                                ],
                                borderWidth: 2,
                                borderColor: colors.light
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: {
                                        padding: 20,
                                        usePointStyle: true
                                    }
                                }
                            }
                        }
                    });
                }

                // Graphique des états des licences
                if (document.getElementById('licenceStatsChart')) {
                    const licenceStatsCtx = document.getElementById('licenceStatsChart').getContext('2d');
                    new Chart(licenceStatsCtx, {
                        type: 'pie',
                        data: {
                            labels: licenceStatsData.map(item => item.etat_licence || 'Non défini'),
                            datasets: [{
                                data: licenceStatsData.map(item => item.count),
                                backgroundColor: [
                                    colors.success,
                                    colors.warning,
                                    colors.danger,
                                    colors.info
                                ],
                                borderWidth: 2,
                                borderColor: colors.light
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: {
                                        padding: 20,
                                        usePointStyle: true
                                    }
                                }
                            }
                        }
                    });
                }

                // Graphique des activités d'audit
                if (document.getElementById('auditStatsChart')) {
                    const auditStatsCtx = document.getElementById('auditStatsChart').getContext('2d');
                    new Chart(auditStatsCtx, {
                        type: 'bar',
                        data: {
                            labels: auditStatsData.map(item => item.module || 'Non défini'),
                            datasets: [{
                                label: 'Nombre d\'actions',
                                data: auditStatsData.map(item => item.count),
                                backgroundColor: colors.teal,
                                borderColor: colors.teal,
                                borderWidth: 1
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        stepSize: 1
                                    }
                                }
                            }
                        }
                    });
                }

                // Graphique des connexions visiteurs
                if (document.getElementById('visitorStatsChart')) {
                    const visitorStatsCtx = document.getElementById('visitorStatsChart').getContext('2d');
                    const visitorLabels = visitorStatsData.map(item => {
                        const date = new Date(item.date);
                        return date.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' });
                    });
                    const visitorData = visitorStatsData.map(item => item.count);

                    new Chart(visitorStatsCtx, {
                        type: 'line',
                        data: {
                            labels: visitorLabels,
                            datasets: [{
                                label: 'Connexions',
                                data: visitorData,
                                backgroundColor: 'rgba(253, 126, 20, 0.1)',
                                borderColor: colors.orange,
                                borderWidth: 2,
                                pointBackgroundColor: colors.orange,
                                pointBorderColor: colors.light,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                tension: 0.3,
                                fill: true
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        stepSize: 1
                                    }
                                }
                            }
                        }
                    });
                }

                // Graphique d'évolution des utilisateurs (Line)
                if (document.getElementById('userEvolutionChart')) {
                    const userEvolutionCtx = document.getElementById('userEvolutionChart').getContext('2d');
                    const userEvolutionLabels = userEvolutionData.map(item => item.mois);
                    const userEvolutionCounts = userEvolutionData.map(item => item.count);

                    new Chart(userEvolutionCtx, {
                        type: 'line',
                        data: {
                            labels: userEvolutionLabels,
                            datasets: [{
                                label: 'Nouveaux utilisateurs',
                                data: userEvolutionCounts,
                                backgroundColor: 'rgba(78, 115, 223, 0.1)',
                                borderColor: colors.primary,
                                borderWidth: 2,
                                pointBackgroundColor: colors.primary,
                                pointBorderColor: colors.light,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                tension: 0.3,
                                fill: true
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        stepSize: 1
                                    }
                                }
                            },
                            plugins: {
                                legend: {
                                    display: false
                                }
                            }
                        }
                    });
                }

                // Graphique d'évolution des transactions
                if (document.getElementById('transactionEvolutionChart')) {
                    const transactionEvolutionCtx = document.getElementById('transactionEvolutionChart').getContext('2d');
                    const transactionEvolutionLabels = transactionEvolutionData.map(item => item.mois);
                    const transactionEvolutionCounts = transactionEvolutionData.map(item => item.count);

                    new Chart(transactionEvolutionCtx, {
                        type: 'line',
                        data: {
                            labels: transactionEvolutionLabels,
                            datasets: [{
                                label: 'Transactions',
                                data: transactionEvolutionCounts,
                                backgroundColor: 'rgba(28, 200, 138, 0.1)',
                                borderColor: colors.success,
                                borderWidth: 2,
                                pointBackgroundColor: colors.success,
                                pointBorderColor: colors.light,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                tension: 0.3,
                                fill: true
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        stepSize: 1
                                    }
                                }
                            },
                            plugins: {
                                legend: {
                                    display: false
                                }
                            }
                        }
                    });
                }
            }

            // Initialiser les graphiques
            initializeCharts();
        });
    </script>

    
</body>
</html>