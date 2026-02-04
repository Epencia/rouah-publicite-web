<?php
//session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add or Update Transaction
        if (isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
            $numero_transaction = $_POST['numero_transaction'] ?? uniqid('TRX_');
            $date_transaction = htmlspecialchars($_POST['date_transaction']);
            $heure_transaction = htmlspecialchars($_POST['heure_transaction']);
            $montant_transaction = htmlspecialchars($_POST['montant_transaction'] ?? '0');
            $frais_transaction = htmlspecialchars($_POST['frais_transaction'] ?? '0');
            $montant_total = htmlspecialchars($_POST['montant_total'] ?? '0');
            $type_transaction = htmlspecialchars($_POST['type_transaction']);
            $motif_transaction = htmlspecialchars($_POST['motif_transaction']);
            $mode_reglement = htmlspecialchars($_POST['mode_reglement']);
            $numero_reglement = htmlspecialchars($_POST['numero_reglement']);
            $reference_reglement = htmlspecialchars($_POST['reference_reglement']);
            $utilisateur_id = $_SESSION['utilisateur_id'];
            $commande_id = htmlspecialchars($_POST['commande_id']);
            $etat_transaction = htmlspecialchars($_POST['etat_transaction']);

            // Calculate montant_total if not provided
            if (empty($montant_total) && !empty($montant_transaction) && !empty($frais_transaction)) {
                $montant_total = floatval($montant_transaction) + floatval($frais_transaction);
            }

            // Validate inputs
            if (empty($numero_transaction) || empty($date_transaction) || empty($type_transaction) || empty($mode_reglement) || empty($etat_transaction)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }

            if (!is_numeric($montant_transaction) || $montant_transaction < 0) {
                throw new Exception('Le montant de la transaction doit être un nombre positif.');
            }

            if (!is_numeric($frais_transaction) || $frais_transaction < 0) {
                throw new Exception('Les frais de transaction doivent être un nombre positif.');
            }

            // Check for unique numero_transaction
            $stmt = $con->prepare('SELECT COUNT(*) FROM transactions WHERE numero_transaction = ? AND numero_transaction != ?');
            $stmt->execute([$numero_transaction, $numero_transaction]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Numéro de transaction déjà utilisé.');
            }

            if ($_POST['action'] === 'add') {
                // Insert new transaction
                $stmt = $con->prepare('INSERT INTO transactions (numero_transaction, date_transaction, heure_transaction, montant_transaction, frais_transaction, montant_total, type_transaction, motif_transaction, mode_reglement, numero_reglement, reference_reglement, utilisateur_id, commande_id, etat_transaction) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$numero_transaction, $date_transaction, $heure_transaction, $montant_transaction, $frais_transaction, $montant_total, $type_transaction, $motif_transaction, $mode_reglement, $numero_reglement, $reference_reglement, $utilisateur_id, $commande_id, $etat_transaction]);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout transaction', 'Transactions', "Transaction ajoutée: $numero_transaction", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Transaction ajoutée avec succès.';
            } else {
                // Update existing transaction
                $sql = 'UPDATE transactions SET date_transaction = ?, heure_transaction = ?, montant_transaction = ?, frais_transaction = ?, montant_total = ?, type_transaction = ?, motif_transaction = ?, mode_reglement = ?, numero_reglement = ?, reference_reglement = ?, utilisateur_id = ?, commande_id = ?, etat_transaction = ? WHERE numero_transaction = ?';
                $params = [$date_transaction, $heure_transaction, $montant_transaction, $frais_transaction, $montant_total, $type_transaction, $motif_transaction, $mode_reglement, $numero_reglement, $reference_reglement, $utilisateur_id, $commande_id, $etat_transaction, $numero_transaction];

                $stmt = $con->prepare($sql);
                $stmt->execute($params);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Modification transaction', 'Transactions', "Transaction modifiée: $numero_transaction", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Transaction modifiée avec succès.';
            }
        }

        // Delete Transaction
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $numero_transaction = $_POST['numero_transaction'];
            $stmt = $con->prepare('DELETE FROM transactions WHERE numero_transaction = ?');
            $stmt->execute([$numero_transaction]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression transaction', 'Transactions', "Transaction supprimée: $numero_transaction", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Transaction supprimée avec succès.';
        }

        // Search Transaction
        if (isset($_POST['search_action'])) {
            $search = $_POST['search'] ?? '';
            $page = $_POST['page'] ?? 1;
        }

        // Pagination
        if (isset($_POST['page_action'])) {
            $page = $_POST['page'] ?? 1;
            $search = $_POST['search'] ?? '';
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch transaction data for editing
$edit_transaction = null;
if (isset($_POST['edit_transaction_numero'])) {
    $stmt = $con->prepare('SELECT t.*, u.nom_prenom, c.numero_commande 
                          FROM transactions t 
                          LEFT JOIN utilisateurs u ON t.utilisateur_id = u.utilisateur_id 
                          LEFT JOIN commandes c ON t.commande_id = c.numero_commande 
                          WHERE t.numero_transaction = ?');
    $stmt->execute([$_POST['edit_transaction_numero']]);
    $edit_transaction = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Fetch commandes for dropdown
$stmt = $con->prepare('SELECT numero_commande FROM commandes ORDER BY numero_commande');
$stmt->execute();
$commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pagination parameters
$search = $_POST['search'] ?? '';
$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$limit = 10; // Number of records per page
$offset = ($page - 1) * $limit;

// Build query for transactions with search and pagination
$where = '';
$params = [];
if (!empty($search)) {
    $where = 'WHERE t.numero_transaction LIKE ? OR t.type_transaction LIKE ? OR t.mode_reglement LIKE ? OR t.etat_transaction LIKE ? OR u.nom_prenom LIKE ? OR c.numero_commande LIKE ?';
    $searchTerm = "%$search%";
    $params = array_fill(0, 6, $searchTerm);
}

// Get total count for pagination
$countStmt = $con->prepare("SELECT COUNT(*) FROM transactions t 
                           LEFT JOIN utilisateurs u ON t.utilisateur_id = u.utilisateur_id 
                           LEFT JOIN commandes c ON t.commande_id = c.numero_commande 
                           $where");
$countStmt->execute($params);
$totalTransactions = $countStmt->fetchColumn();
$totalPages = ceil($totalTransactions / $limit);

// Fetch transactions with pagination
$query = "SELECT t.*, u.nom_prenom, c.numero_commande 
          FROM transactions t 
          LEFT JOIN utilisateurs u ON t.utilisateur_id = u.utilisateur_id 
          LEFT JOIN commandes c ON t.commande_id = c.numero_commande 
          $where 
          ORDER BY t.date_transaction DESC, t.heure_transaction DESC 
          LIMIT $limit OFFSET $offset";
$stmt = $con->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Liste des transactions</title>
    <!-- Bootstrap 5 CSS -->
    <?php include 'config/content.php'; ?>
    <!-- Bootstrap Icons -->
    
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
            --light-orange: #fd7e14;
            --light-purple: #6f42c1;
            --light-red: #dc3545;
            --light-teal: #20c997;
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

        .table-container {
            background: white;
            border-radius: 8px;
            border: 1px solid var(--light-border);
            overflow: hidden;
        }

        .table th {
            background-color: var(--light-hover);
            border-bottom: 2px solid var(--light-border);
            font-weight: 600;
            font-size: 14px;
        }

        .table td {
            font-size: 13px;
            vertical-align: middle;
        }

        .badge-success {
            background-color: var(--light-green);
        }

        .badge-danger {
            background-color: #cf222e;
        }

        .badge-warning {
            background-color: var(--light-orange);
        }

        .badge-info {
            background-color: var(--light-blue);
        }

        .badge-secondary {
            background-color: var(--light-text-secondary);
        }

        .badge-primary {
            background-color: var(--light-purple);
        }

        .badge-teal {
            background-color: var(--light-teal);
        }

        .pagination-container {
            background: white;
            border: 1px solid var(--light-border);
            border-top: none;
            border-radius: 0 0 8px 8px;
            padding: 16px;
        }

        .page-link {
            color: var(--light-text);
            border: 1px solid var(--light-border);
        }

        .page-link:hover {
            background-color: var(--light-hover);
            border-color: var(--light-border);
        }

        .page-item.active .page-link {
            background-color: var(--light-green);
            border-color: var(--light-green);
        }

        .transaction-number {
            font-weight: bold;
            color: var(--light-purple);
        }

        .amount-positive {
            color: var(--light-green);
            font-weight: bold;
        }

        .amount-negative {
            color: var(--light-red);
            font-weight: bold;
        }

        .amount-neutral {
            color: var(--light-text);
            font-weight: bold;
        }

        .fees-amount {
            color: var(--light-orange);
            font-size: 11px;
        }

        .motif-preview {
            max-width: 150px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .stats-card {
            background: linear-gradient(135deg, var(--light-blue), var(--light-purple));
            color: white;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 16px;
        }

        .stats-number {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .stats-label {
            font-size: 12px;
            opacity: 0.9;
        }

        @media (max-width: 991.98px) {
            .github-main {
                margin-left: 0;
            }
            .github-card {
                width: 100%;
                max-width: 100%;
            }
        }
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Liste des transactions</h4>
                <div>
                    <button class="github-btn" data-bs-toggle="modal" data-bs-target="#transactionModal">
                        <i class="bi bi-plus-circle me-1"></i> Ajouter
                    </button>
                </div>
            </div>

            <?php if (isset($message)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stats-number"><?php echo $totalTransactions; ?></div>
                        <div class="stats-label">Total Transactions</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card" style="background: linear-gradient(135deg, var(--light-green), var(--light-teal));">
                        <div class="stats-number">
                            <?php
                            $stmt = $con->prepare("SELECT COUNT(*) FROM transactions WHERE etat_transaction = 'Succes'");
                            $stmt->execute();
                            echo $stmt->fetchColumn();
                            ?>
                        </div>
                        <div class="stats-label">Transactions Réussies</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card" style="background: linear-gradient(135deg, var(--light-orange), #e0b429);">
                        <div class="stats-number">
                            <?php
                            $stmt = $con->prepare("SELECT COUNT(*) FROM transactions WHERE etat_transaction = 'En attente'");
                            $stmt->execute();
                            echo $stmt->fetchColumn();
                            ?>
                        </div>
                        <div class="stats-label">En Attente</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card" style="background: linear-gradient(135deg, var(--light-red), #cf222e);">
                        <div class="stats-number">
                            <?php
                            $stmt = $con->prepare("SELECT COUNT(*) FROM transactions WHERE etat_transaction = 'Echec'");
                            $stmt->execute();
                            echo $stmt->fetchColumn();
                            ?>
                        </div>
                        <div class="stats-label">Échecs</div>
                    </div>
                </div>
            </div>

            <!-- Search Section -->
            <div class="github-card mb-4">
                <form method="POST" class="row align-items-center">
                    <div class="col-md-12">
                        <div class="input-group">
                            <input type="text" class="form-control" name="search" placeholder="Rechercher par numéro, type, mode de règlement, état, utilisateur ou commande..." value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn github-btn-outline" type="submit" name="search_action">
                                <i class="bi bi-search"></i> Rechercher
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4 text-end">
                        <span class="text-muted"><?php echo $totalTransactions; ?> transaction(s) trouvée(s)</span>
                    </div>
                </form>
            </div>

            <!-- Transactions Table -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>N° Transaction</th>
                                <th>Date/Heure</th>
                                <th>Montant</th>
                                <th>Frais</th>
                                <th>Total</th>
                                <th>Type</th>
                                <th>Motif</th>
                                <th>Mode Règlement</th>
                                <th>N° Règlement</th>
                                <th>Référence</th>
                                <th>Utilisateur</th>
                                <th>Commande</th>
                                <th>État</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($transactions)): ?>
                                <tr>
                                    <td colspan="14" class="text-center text-muted py-4">
                                        <i class="bi bi-credit-card display-4 d-block mb-2"></i>
                                        Aucune transaction trouvée
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($transactions as $transaction): ?>
                                    <tr>
                                        <td>
                                            <span class="transaction-number"><?php echo htmlspecialchars($transaction['numero_transaction']); ?></span>
                                        </td>
                                        <td>
                                            <small>
                                                <?php echo date('d/m/Y', strtotime($transaction['date_transaction'])); ?><br>
                                                <?php echo $transaction['heure_transaction']; ?>
                                            </small>
                                        </td>
                                        <td>
                                            <span class="amount-positive">
                                                <?php echo number_format($transaction['montant_transaction'], 2, ',', ' '); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="fees-amount">
                                                <?php echo number_format($transaction['frais_transaction'], 2, ',', ' '); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="amount-neutral">
                                                <?php echo number_format($transaction['montant_total'], 2, ',', ' '); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php
                                            $type_class = 'badge-secondary';
                                            $type = $transaction['type_transaction'];
                                            if ($type === 'Rechargement') $type_class = 'badge-success';
                                            elseif ($type === 'Paiement') $type_class = 'badge-primary';
                                            elseif ($type === 'Achat') $type_class = 'badge-info';
                                            elseif ($type === 'Vente') $type_class = 'badge-teal';
                                            ?>
                                            <span class="badge <?php echo $type_class; ?>">
                                                <?php echo htmlspecialchars($type); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="motif-preview" title="<?php echo htmlspecialchars($transaction['motif_transaction'] ?? ''); ?>">
                                                <?php echo htmlspecialchars($transaction['motif_transaction'] ?? '-'); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge badge-secondary">
                                                <?php echo htmlspecialchars($transaction['mode_reglement']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small><?php echo htmlspecialchars($transaction['numero_reglement'] ?? '-'); ?></small>
                                        </td>
                                        <td>
                                            <small><?php echo htmlspecialchars($transaction['reference_reglement'] ?? '-'); ?></small>
                                        </td>
                                        <td>
                                            <small><?php echo htmlspecialchars($transaction['nom_prenom'] ?? 'N/A'); ?></small>
                                        </td>
                                        <td>
                                            <small><?php echo htmlspecialchars($transaction['numero_commande'] ?? '-'); ?></small>
                                        </td>
                                        <td>
                                            <?php
                                            $etat_class = 'badge-secondary';
                                            $etat = $transaction['etat_transaction'];
                                            if ($etat === 'Succes') $etat_class = 'badge-success';
                                            elseif ($etat === 'Echec') $etat_class = 'badge-danger';
                                            elseif ($etat === 'En attente') $etat_class = 'badge-warning';
                                            ?>
                                            <span class="badge <?php echo $etat_class; ?>">
                                                <?php echo htmlspecialchars($etat); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="edit_transaction_numero" value="<?php echo $transaction['numero_transaction']; ?>">
                                                    <button type="submit" class="btn github-btn-warning">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                </form>
                                                <button type="button" class="btn github-btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" data-transaction-numero="<?php echo $transaction['numero_transaction']; ?>" data-transaction-montant="<?php echo htmlspecialchars($transaction['montant_transaction']); ?>">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="pagination-container">
                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center mb-0">
                            <!-- Previous Page -->
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="page" value="<?php echo $page - 1; ?>">
                                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                    <input type="hidden" name="page_action" value="1">
                                    <button type="submit" class="page-link" <?php echo $page <= 1 ? 'disabled' : ''; ?>>
                                        <i class="bi bi-chevron-left"></i>
                                    </button>
                                </form>
                            </li>

                            <!-- Page Numbers -->
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="page" value="<?php echo $i; ?>">
                                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                        <input type="hidden" name="page_action" value="1">
                                        <button type="submit" class="page-link"><?php echo $i; ?></button>
                                    </form>
                                </li>
                            <?php endfor; ?>

                            <!-- Next Page -->
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="page" value="<?php echo $page + 1; ?>">
                                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                    <input type="hidden" name="page_action" value="1">
                                    <button type="submit" class="page-link" <?php echo $page >= $totalPages ? 'disabled' : ''; ?>>
                                        <i class="bi bi-chevron-right"></i>
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </nav>
                    <div class="text-center text-muted mt-2">
                        Page <?php echo $page; ?> sur <?php echo $totalPages; ?>
                        (<?php echo $totalTransactions; ?> transaction(s) au total)
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Add/Edit Transaction Modal -->
    <div class="modal fade" id="transactionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $edit_transaction ? 'Modifier Transaction' : 'Ajouter Transaction'; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?php echo $edit_transaction ? 'edit' : 'add'; ?>">
                        <input type="hidden" name="numero_transaction" value="<?php echo $edit_transaction['numero_transaction'] ?? ''; ?>">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="numero_transaction" class="form-label">Numéro Transaction <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="numero_transaction" name="numero_transaction" value="<?php echo $edit_transaction['numero_transaction'] ?? ''; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="date_transaction" class="form-label">Date Transaction <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="date_transaction" name="date_transaction" value="<?php echo $edit_transaction['date_transaction'] ?? date('Y-m-d'); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="heure_transaction" class="form-label">Heure Transaction</label>
                                    <input type="time" class="form-control" id="heure_transaction" name="heure_transaction" value="<?php echo $edit_transaction['heure_transaction'] ?? date('H:i'); ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="montant_transaction" class="form-label">Montant Transaction <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="montant_transaction" name="montant_transaction" step="0.01" min="0" value="<?php echo $edit_transaction['montant_transaction'] ?? '0'; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="frais_transaction" class="form-label">Frais Transaction</label>
                                    <input type="number" class="form-control" id="frais_transaction" name="frais_transaction" step="0.01" min="0" value="<?php echo $edit_transaction['frais_transaction'] ?? '0'; ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="montant_total" class="form-label">Montant Total</label>
                                    <input type="number" class="form-control" id="montant_total" name="montant_total" step="0.01" min="0" value="<?php echo $edit_transaction['montant_total'] ?? '0'; ?>" readonly>
                                </div>
                                <div class="mb-3">
                                    <label for="type_transaction" class="form-label">Type Transaction <span class="text-danger">*</span></label>
                                    <select class="form-control" id="type_transaction" name="type_transaction" required>
                                        <option value="Rechargement" <?php echo ($edit_transaction['type_transaction'] ?? '') === 'Rechargement' ? 'selected' : ''; ?>>Rechargement</option>
                                        <option value="Paiement" <?php echo ($edit_transaction['type_transaction'] ?? '') === 'Paiement' ? 'selected' : ''; ?>>Paiement</option>
                                        <option value="Achat" <?php echo ($edit_transaction['type_transaction'] ?? '') === 'Achat' ? 'selected' : ''; ?>>Achat</option>
                                        <option value="Vente" <?php echo ($edit_transaction['type_transaction'] ?? '') === 'Vente' ? 'selected' : ''; ?>>Vente</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="mode_reglement" class="form-label">Mode Règlement <span class="text-danger">*</span></label>
                                    <select class="form-control" id="mode_reglement" name="mode_reglement" required>
                                        <option value="Espèce" <?php echo ($edit_transaction['mode_reglement'] ?? '') === 'Espèce' ? 'selected' : ''; ?>>Espèce</option>
                                        <option value="Virement bancaire" <?php echo ($edit_transaction['mode_reglement'] ?? '') === 'Virement bancaire' ? 'selected' : ''; ?>>Virement bancaire</option>
                                        <option value="Carte bancaire" <?php echo ($edit_transaction['mode_reglement'] ?? '') === 'Carte bancaire' ? 'selected' : ''; ?>>Carte bancaire</option>
                                        <option value="Wave" <?php echo ($edit_transaction['mode_reglement'] ?? '') === 'Wave' ? 'selected' : ''; ?>>Wave</option>
                                        <option value="Orange money" <?php echo ($edit_transaction['mode_reglement'] ?? '') === 'Orange money' ? 'selected' : ''; ?>>Orange money</option>
                                        <option value="MTN money" <?php echo ($edit_transaction['mode_reglement'] ?? '') === 'MTN money' ? 'selected' : ''; ?>>MTN money</option>
                                        <option value="Moov money" <?php echo ($edit_transaction['mode_reglement'] ?? '') === 'Moov money' ? 'selected' : ''; ?>>Moov money</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="etat_transaction" class="form-label">État Transaction <span class="text-danger">*</span></label>
                                    <select class="form-control" id="etat_transaction" name="etat_transaction" required>
                                        <option value="Succes" <?php echo ($edit_transaction['etat_transaction'] ?? '') === 'Succes' ? 'selected' : ''; ?>>Succès</option>
                                        <option value="Echec" <?php echo ($edit_transaction['etat_transaction'] ?? '') === 'Echec' ? 'selected' : ''; ?>>Échec</option>
                                        <option value="En attente" <?php echo ($edit_transaction['etat_transaction'] ?? '') === 'En attente' ? 'selected' : ''; ?>>En attente</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="commande_id" class="form-label">Commande Associée</label>
                                    <select class="form-control" id="commande_id" name="commande_id">
                                        <option value="">Aucune commande</option>
                                        <?php foreach ($commandes as $commande): ?>
                                            <option value="<?php echo $commande['numero_commande']; ?>" <?php echo ($edit_transaction['commande_id'] ?? '') === $commande['numero_commande'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($commande['numero_commande']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="numero_reglement" class="form-label">Numéro Règlement</label>
                                    <input type="text" class="form-control" id="numero_reglement" name="numero_reglement" value="<?php echo $edit_transaction['numero_reglement'] ?? ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="reference_reglement" class="form-label">Référence Règlement</label>
                                    <input type="text" class="form-control" id="reference_reglement" name="reference_reglement" value="<?php echo $edit_transaction['reference_reglement'] ?? ''; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="motif_transaction" class="form-label">Motif Transaction</label>
                                    <textarea class="form-control" id="motif_transaction" name="motif_transaction" rows="2" placeholder="Description du motif de la transaction..."><?php echo $edit_transaction['motif_transaction'] ?? ''; ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn github-btn-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn"><?php echo $edit_transaction ? 'Modifier' : 'Ajouter'; ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmer la suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="numero_transaction" id="deleteTransactionNumero">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <p>Êtes-vous sûr de vouloir supprimer la transaction <strong id="deleteTransactionMontant"></strong> ?</p>
                        <p class="text-danger"><small>Cette action est irréversible.</small></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn github-btn-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn-danger">Supprimer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    
    
    <script>
        // Auto-open modal if in edit mode
        <?php if (isset($edit_transaction)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                var modal = new bootstrap.Modal(document.getElementById('transactionModal'));
                modal.show();
            });
        <?php endif; ?>

        // Handle delete modal
        var deleteModal = document.getElementById('deleteModal');
        deleteModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var transactionNumero = button.getAttribute('data-transaction-numero');
            var transactionMontant = button.getAttribute('data-transaction-montant');
            
            document.getElementById('deleteTransactionNumero').value = transactionNumero;
            document.getElementById('deleteTransactionMontant').textContent = transactionNumero + ' (' + parseFloat(transactionMontant).toFixed(2) + ')';
        });

        // Clear form when closing modal (for new entries)
        var transactionModal = document.getElementById('transactionModal');
        transactionModal.addEventListener('hidden.bs.modal', function () {
            // Reset the form if it was for adding new transaction
            if (!<?php echo isset($edit_transaction) ? 'true' : 'false'; ?>) {
                document.querySelector('#transactionModal form').reset();
            }
        });

        // Calculate montant_total automatically
        document.getElementById('montant_transaction')?.addEventListener('input', calculateTotal);
        document.getElementById('frais_transaction')?.addEventListener('input', calculateTotal);

        function calculateTotal() {
            const montant = parseFloat(document.getElementById('montant_transaction').value) || 0;
            const frais = parseFloat(document.getElementById('frais_transaction').value) || 0;
            const total = montant + frais;
            document.getElementById('montant_total').value = total.toFixed(2);
        }

        // Initialize total calculation on page load
        document.addEventListener('DOMContentLoaded', function() {
            calculateTotal();
        });
    </script>
</body>
</html>