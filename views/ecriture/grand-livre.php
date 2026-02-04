<?php
require 'database/database.php';


// Paramètres par défaut
$default_date_debut = date('Y-01-01');
$default_date_fin = date('Y-m-d');

// Récupération des filtres via POST
$compte_code = strtoupper(trim($_POST['compte_code'] ?? ''));
$date_debut = $_POST['date_debut'] ?? $default_date_debut;
$date_fin = $_POST['date_fin'] ?? $default_date_fin;
$search = $_POST['search'] ?? '';
$page = max(1, intval($_POST['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Validation des dates
if (!strtotime($date_debut) || !strtotime($date_fin) || $date_debut > $date_fin) {
    $date_debut = $default_date_debut;
    $date_fin = $default_date_fin;
}

// Récupérer les infos du compte
$compte_info = null;
if (!empty($compte_code)) {
    $stmt = $con->prepare('SELECT * FROM plan_comptable WHERE code = ? AND statut = "Actif"');
    $stmt->execute([$compte_code]);
    $compte_info = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Construire les conditions
$where = ['e.date_ecriture BETWEEN ? AND ?'];
$params = [$date_debut, $date_fin];

if (!empty($compte_code)) {
    $where[] = 'e.compte_general = ?';
    $params[] = $compte_code;
}
if (!empty($search)) {
    $where[] = '(e.libelle_ecriture LIKE ? OR e.numero_ecriture LIKE ? OR e.numero_facture LIKE ?)';
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Total des écritures
$countStmt = $con->prepare("SELECT COUNT(*) FROM ecritures_comptables e $whereClause");
$countStmt->execute($params);
$totalEcritures = $countStmt->fetchColumn();
$totalPages = ceil($totalEcritures / $limit);

// Récupérer les écritures avec solde progressif
$query = "
    SELECT 
        e.id_ecriture,
        e.date_ecriture,
        e.numero_ecriture,
        e.numero_facture,
        e.libelle_ecriture,
        e.debit,
        e.credit,
        e.compte_tiers,
        e.commentaires,
        @solde := @solde + (e.debit - e.credit) AS solde_progressif
    FROM ecritures_comptables e
    CROSS JOIN (SELECT @solde := 0) vars
    $whereClause
    ORDER BY e.date_ecriture ASC, e.id_ecriture ASC
    LIMIT $limit OFFSET $offset
";
$stmt = $con->prepare($query);
$stmt->execute($params);
$ecritures = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Solde final
$solde_final = end($ecritures)['solde_progressif'] ?? 0;

// Audit
$details = "Grand livre consulté: " . ($compte_info ? $compte_info['code'] . ' - ' . $compte_info['libelle'] : 'Tous') .
           " | $date_debut → $date_fin" . (!empty($search) ? " | Recherche: $search" : "");
$stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
$stmt->execute([$_SESSION['utilisateur_id'], 'Consultation grand livre', 'Grand Livre', $details, date('Y-m-d H:i:s'), 'Succès']);

// Export CSV
if (isset($_POST['export']) && $_POST['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="grand_livre_' . date('Ymd_His') . '.csv"');
    $output = fopen('php://output', 'w');
    fputs($output, "\xEF\xBB\xBF"); // BOM UTF-8
    fputcsv($output, ['Date', 'N° Écriture', 'Libellé', 'Facture', 'Débit', 'Crédit', 'Solde'], ';');

    $solde = 0;
    foreach ($ecritures as $e) {
        $solde += ($e['debit'] - $e['credit']);
        fputcsv($output, [
            date('d/m/Y', strtotime($e['date_ecriture'])),
            $e['numero_ecriture'],
            $e['libelle_ecriture'],
            $e['numero_facture'] ?? '',
            $e['debit'] > 0 ? number_format($e['debit'], 2) : '',
            $e['credit'] > 0 ? number_format($e['credit'], 2) : '',
            number_format($solde, 2)
        ], ';');
    }
    exit;
}

// Liste des comptes pour le sélecteur
$stmt = $con->prepare('SELECT code, libelle FROM plan_comptable WHERE statut = "Actif" ORDER BY code');
$stmt->execute();
$comptes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Grand Livre Comptable</title>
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

        .compte-header {
            background-color: #f8f9fa;
            border: 1px solid var(--light-border);
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 16px;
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
                <h4 class="mb-0">Grand Livre Comptable</h4>
                <?php if (!empty($compte_info)): ?>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="compte_code" value="<?php echo $compte_code; ?>">
                    <input type="hidden" name="date_debut" value="<?php echo $date_debut; ?>">
                    <input type="hidden" name="date_fin" value="<?php echo $date_fin; ?>">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                    <input type="hidden" name="export" value="csv">
                    <button type="submit" class="btn github-btn-outline btn-sm">
                        Exporter CSV
                    </button>
                </form>
                <?php endif; ?>
            </div>

            <!-- Filtres -->
            <div class="github-card mb-4">
                <form method="POST" class="row g-3 align-items-end">
                    <input type="hidden" name="page" value="1">
                    <div class="col-md-3">
                        <label class="form-label">Compte</label>
                        <select name="compte_code" class="selectpicker form-control" data-live-search="true" data-width="100%">
                            <option value="">Tous les comptes</option>
                            <?php foreach ($comptes as $c): ?>
                                <option value="<?php echo $c['code']; ?>" <?php echo $compte_code === $c['code'] ? 'selected' : ''; ?>>
                                    <?php echo $c['code'] . ' - ' . $c['libelle']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Du</label>
                        <input type="date" class="form-control" name="date_debut" value="<?php echo $date_debut; ?>" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Au</label>
                        <input type="date" class="form-control" name="date_fin" value="<?php echo $date_fin; ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Recherche</label>
                        <input type="text" class="form-control" name="search" placeholder="Libellé, N° écriture..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn github-btn w-100">Filtrer</button>
                    </div>
                </form>
            </div>

            <!-- En-tête du compte -->
            <?php if ($compte_info): ?>
            <div class="compte-header">
                <div class="row">
                    <div class="col-md-8">
                        <h5 class="mb-1"><strong><?php echo htmlspecialchars($compte_info['code']); ?></strong> - <?php echo htmlspecialchars($compte_info['libelle']); ?></h5>
                        <small class="text-muted">Classe <?php echo $compte_info['classe']; ?> • Solde au <?php echo date('d/m/Y', strtotime($date_fin)); ?> : 
                            <strong class="<?php echo $solde_final >= 0 ? 'solde-debiteur' : 'solde-crediteur'; ?>">
                                <?php echo number_format(abs($solde_final), 2); ?> <?php echo $solde_final >= 0 ? 'D' : 'C'; ?>
                            </strong>
                        </small>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Tableau des mouvements -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>N° Écriture</th>
                                <th>Libellé</th>
                                <th>Facture</th>
                                <th class="text-end">Débit</th>
                                <th class="text-end">Crédit</th>
                                <th class="text-end">Solde</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ecritures)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        Aucune écriture trouvée
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php 
                                $solde_courant = 0;
                                foreach ($ecritures as $e): 
                                    $solde_courant += ($e['debit'] - $e['credit']);
                                ?>
                                    <tr>
                                        <td><small><?php echo date('d/m/Y', strtotime($e['date_ecriture'])); ?></small></td>
                                        <td><strong><?php echo htmlspecialchars($e['numero_ecriture']); ?></strong></td>
                                        <td>
                                            <?php 
                                            $lib = htmlspecialchars($e['libelle_ecriture']);
                                            echo strlen($lib) > 40 ? substr($lib, 0, 40) . '...' : $lib;
                                            ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($e['numero_facture'] ?? '-'); ?></td>
                                        <td class="debit text-end"><?php echo $e['debit'] > 0 ? number_format($e['debit'], 2) : '-'; ?></td>
                                        <td class="credit text-end"><?php echo $e['credit'] > 0 ? number_format($e['credit'], 2) : '-'; ?></td>
                                        <td class="text-end <?php echo $solde_courant >= 0 ? 'solde-debiteur' : 'solde-crediteur'; ?>">
                                            <strong><?php echo number_format(abs($solde_courant), 2); ?> <?php echo $solde_courant >= 0 ? 'D' : 'C'; ?></strong>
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
                    <nav>
                        <ul class="pagination justify-content-center mb-0">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="page" value="<?php echo $page - 1; ?>">
                                    <input type="hidden" name="compte_code" value="<?php echo $compte_code; ?>">
                                    <input type="hidden" name="date_debut" value="<?php echo $date_debut; ?>">
                                    <input type="hidden" name="date_fin" value="<?php echo $date_fin; ?>">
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
                                        <input type="hidden" name="compte_code" value="<?php echo $compte_code; ?>">
                                        <input type="hidden" name="date_debut" value="<?php echo $date_debut; ?>">
                                        <input type="hidden" name="date_fin" value="<?php echo $date_fin; ?>">
                                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                        <button type="submit" class="page-link"><?php echo $i; ?></button>
                                    </form>
                                </li>
                            <?php endfor; ?>

                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="page" value="<?php echo $page + 1; ?>">
                                    <input type="hidden" name="compte_code" value="<?php echo $compte_code; ?>">
                                    <input type="hidden" name="date_debut" value="<?php echo $date_debut; ?>">
                                    <input type="hidden" name="date_fin" value="<?php echo $date_fin; ?>">
                                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                    <button type="submit" class="page-link">Suivant</button>
                                </form>
                            </li>
                        </ul>
                    </nav>
                    <div class="text-center text-muted mt-2">
                        Page <?php echo $page; ?> sur <?php echo $totalPages; ?> 
                        (<?php echo $totalEcritures; ?> écriture(s))
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    
</body>
</html>