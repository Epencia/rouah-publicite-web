<?php
require 'database/database.php';


// Paramètres par défaut
$default_date_debut = date('Y-01-01');
$default_date_fin = date('Y-m-d');

// Récupération des filtres via POST
$date_debut = $_POST['date_debut'] ?? $default_date_debut;
$date_fin = $_POST['date_fin'] ?? $default_date_fin;
$classe = $_POST['classe'] ?? '';
$search = $_POST['search'] ?? '';
$page = max(1, intval($_POST['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

// Validation des dates
if (!strtotime($date_debut) || !strtotime($date_fin) || $date_debut > $date_fin) {
    $date_debut = $default_date_debut;
    $date_fin = $default_date_fin;
}

// Construire les conditions
$where = ['e.date_ecriture BETWEEN ? AND ?'];
$params = [$date_debut, $date_fin];

if (!empty($classe) && in_array($classe, range(1, 9))) {
    $where[] = 'p.classe = ?';
    $params[] = $classe;
}

if (!empty($search)) {
    $where[] = '(p.code LIKE ? OR p.libelle LIKE ?)';
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

// Toujours filtrer sur les comptes actifs
$where[] = 'p.statut = "Actif"';

$whereClause = 'WHERE ' . implode(' AND ', $where);

// Total des comptes avec mouvement
$countStmt = $con->prepare("
    SELECT COUNT(DISTINCT p.id) 
    FROM plan_comptable p 
    LEFT JOIN ecritures_comptables e ON p.code = e.compte_general 
    $whereClause
");
$countStmt->execute($params);
$totalComptes = $countStmt->fetchColumn();
$totalPages = ceil($totalComptes / $limit);

// Requête principale : solde par compte
$query = "
    SELECT 
        p.id, p.classe, p.code, p.libelle,
        COALESCE(SUM(CASE WHEN e.debit > 0 THEN e.debit ELSE 0 END), 0) AS total_debit,
        COALESCE(SUM(CASE WHEN e.credit > 0 THEN e.credit ELSE 0 END), 0) AS total_credit,
        (COALESCE(SUM(CASE WHEN e.debit > 0 THEN e.debit ELSE 0 END), 0) - 
         COALESCE(SUM(CASE WHEN e.credit > 0 THEN e.credit ELSE 0 END), 0)) AS solde
    FROM plan_comptable p 
    LEFT JOIN ecritures_comptables e ON p.code = e.compte_general 
    $whereClause
    GROUP BY p.id, p.classe, p.code, p.libelle
    HAVING total_debit > 0 OR total_credit > 0
    ORDER BY p.code ASC
    LIMIT $limit OFFSET $offset
";
$stmt = $con->prepare($query);
$stmt->execute($params);
$balance = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Totaux généraux
$total_debit = array_sum(array_column($balance, 'total_debit'));
$total_credit = array_sum(array_column($balance, 'total_credit'));
$total_solde = $total_debit - $total_credit;

// Audit
$details = "Balance consultée: $date_debut → $date_fin" . 
           (!empty($classe) ? " | Classe $classe" : "") . 
           (!empty($search) ? " | Recherche: $search" : "");
$stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
$stmt->execute([$_SESSION['utilisateur_id'], 'Consultation balance', 'Balance Comptable', $details, date('Y-m-d H:i:s'), 'Succès']);

// Export CSV
if (isset($_POST['export']) && $_POST['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="balance_' . date('Ymd_His') . '.csv"');
    $output = fopen('php://output', 'w');
    fputs($output, "\xEF\xBB\xBF"); // BOM pour UTF-8
    fputcsv($output, ['Classe', 'Compte', 'Libellé', 'Débit', 'Crédit', 'Solde'], ';');

    foreach ($balance as $b) {
        $solde = $b['solde'] >= 0 ? number_format($b['solde'], 2) . ' D' : number_format(abs($b['solde']), 2) . ' C';
        fputcsv($output, [
            $b['classe'],
            $b['code'],
            $b['libelle'],
            number_format($b['total_debit'], 2),
            number_format($b['total_credit'], 2),
            $solde
        ], ';');
    }
    fputcsv($output, ['', '', 'TOTAUX', number_format($total_debit, 2), number_format($total_credit, 2), 
        $total_solde >= 0 ? number_format($total_solde, 2) . ' D' : number_format(abs($total_solde), 2) . ' C'
    ], ';');
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Balance Comptable</title>
    <?php include 'config/content.php'; ?>
    
    <style>
        :root {
            --light-bg: #f6f8fa;
            --light-card-bg: #ffffff;
            --light-border: #d0d7de;
            --light-text: #1f2328;
            --light-hover: #f3f4f6;
            --light-blue: #0969da;
            --light-green: #1a7f37;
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
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .github-btn {
            background-color: var(--light-green);
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 6px 12px;
            font-size: 13px;
            font-weight: 500;
        }

        .github-btn:hover {
            background-color: #2ea043;
        }

        .github-btn-outline {
            background-color: transparent;
            color: var(--light-text);
            border: 1px solid var(--light-border);
            border-radius: 6px;
            padding: 6px 12px;
            font-size: 13px;
            font-weight: 500;
        }

        .github-btn-outline:hover {
            background-color: var(--light-hover);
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

        .debit { color: #dc3545; font-weight: bold; }
        .credit { color: #28a745; font-weight: bold; }
        .solde-debiteur { color: #dc3545; }
        .solde-crediteur { color: #28a745; }

        .badge-classe {
            background-color: #6f42c1;
            color: white;
            font-size: 0.75rem;
        }

        .total-row {
            background-color: #f8f9fa;
            font-weight: bold;
            border-top: 2px solid var(--light-border);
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
            padding: 6px 12px;
            font-size: 13px;
        }

        .page-link:hover {
            background-color: var(--light-hover);
        }

        .page-item.active .page-link {
            background-color: var(--light-green);
            border-color: var(--light-green);
        }

        @media (max-width: 991.98px) {
            .github-main { margin-left: 0; }
        }
    </style>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Balance Comptable</h4>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="date_debut" value="<?php echo $date_debut; ?>">
                    <input type="hidden" name="date_fin" value="<?php echo $date_fin; ?>">
                    <input type="hidden" name="classe" value="<?php echo $classe; ?>">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                    <input type="hidden" name="export" value="csv">
                    <button type="submit" class="btn github-btn-outline btn-sm">
                        Exporter CSV
                    </button>
                </form>
            </div>

            <!-- Filtres -->
            <div class="github-card mb-4">
                <form method="POST" class="row g-3 align-items-end">
                    <input type="hidden" name="page" value="1">
                    <div class="col-md-3">
                        <label class="form-label">Du</label>
                        <input type="date" class="form-control" name="date_debut" value="<?php echo $date_debut; ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Au</label>
                        <input type="date" class="form-control" name="date_fin" value="<?php echo $date_fin; ?>" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Classe</label>
                        <select class="selectpicker form-control" data-live-search="true" data-width="100%" name="classe">
                            <option value="">Toutes</option>
                            <?php for ($i = 1; $i <= 9; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo $classe == $i ? 'selected' : ''; ?>>Classe <?php echo $i; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Recherche</label>
                        <input type="text" class="form-control" name="search" placeholder="Code ou libellé" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn github-btn w-100">Filtrer</button>
                    </div>
                </form>
            </div>

            <!-- Tableau Balance -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Classe</th>
                                <th>Compte</th>
                                <th>Libellé</th>
                                <th class="text-end">Débit</th>
                                <th class="text-end">Crédit</th>
                                <th class="text-end">Solde</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($balance)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        Aucune écriture sur la période
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($balance as $b): ?>
                                    <tr>
                                        <td>
                                            <span class="badge badge-classe">Classe <?php echo $b['classe']; ?></span>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($b['code']); ?></strong>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($b['libelle']); ?>
                                        </td>
                                        <td class="debit text-end">
                                            <?php echo number_format($b['total_debit'], 2); ?>
                                        </td>
                                        <td class="credit text-end">
                                            <?php echo number_format($b['total_credit'], 2); ?>
                                        </td>
                                        <td class="text-end <?php echo $b['solde'] >= 0 ? 'solde-debiteur' : 'solde-crediteur'; ?>">
                                            <strong><?php echo number_format(abs($b['solde']), 2); ?> <?php echo $b['solde'] >= 0 ? 'D' : 'C'; ?></strong>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr class="total-row">
                                    <td colspan="3" class="text-end"><strong>Totaux</strong></td>
                                    <td class="debit text-end"><strong><?php echo number_format($total_debit, 2); ?></strong></td>
                                    <td class="credit text-end"><strong><?php echo number_format($total_credit, 2); ?></strong></td>
                                    <td class="text-end">
                                        <strong class="<?php echo $total_solde >= 0 ? 'solde-debiteur' : 'solde-crediteur'; ?>">
                                            <?php echo number_format(abs($total_solde), 2); ?> <?php echo $total_solde >= 0 ? 'D' : 'C'; ?>
                                        </strong>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="pagination-container">
                    <nav>
                        <ul class="pagination justify-content-center mb-0">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="page" value="<?php echo $page - 1; ?>">
                                    <input type="hidden" name="date_debut" value="<?php echo $date_debut; ?>">
                                    <input type="hidden" name="date_fin" value="<?php echo $date_fin; ?>">
                                    <input type="hidden" name="classe" value="<?php echo $classe; ?>">
                                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                    <button type="submit" class="page-link">Précédent</button>
                                </form>
                            </li>

                            <?php 
                            $start = max(1, $page - 2);
                            $end = min($totalPages, $page + 2);
                            for ($i = $start; $i <= $end; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="page" value="<?php echo $i; ?>">
                                        <input type="hidden" name="date_debut" value="<?php echo $date_debut; ?>">
                                        <input type="hidden" name="date_fin" value="<?php echo $date_fin; ?>">
                                        <input type="hidden" name="classe" value="<?php echo $classe; ?>">
                                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                        <button type="submit" class="page-link"><?php echo $i; ?></button>
                                    </form>
                                </li>
                            <?php endfor; ?>

                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="page" value="<?php echo $page + 1; ?>">
                                    <input type="hidden" name="date_debut" value="<?php echo $date_debut; ?>">
                                    <input type="hidden" name="date_fin" value="<?php echo $date_fin; ?>">
                                    <input type="hidden" name="classe" value="<?php echo $classe; ?>">
                                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                    <button type="submit" class="page-link">Suivant</button>
                                </form>
                            </li>
                        </ul>
                    </nav>
                    <div class="text-center text-muted mt-2">
                        Page <?php echo $page; ?> sur <?php echo $totalPages; ?> 
                        (<?php echo $totalComptes; ?> compte(s) avec mouvement)
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    
</body>
</html>