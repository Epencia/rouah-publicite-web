<?php
require 'database/database.php';


// Paramètres par défaut
$default_date_debut = date('Y-01-01');
$default_date_fin = date('Y-m-d');

// Récupération via POST
$date_debut = $_POST['date_debut'] ?? $default_date_debut;
$date_fin = $_POST['date_fin'] ?? $default_date_fin;

// Validation des dates
if (!strtotime($date_debut) || !strtotime($date_fin) || $date_debut > $date_fin) {
    $date_debut = $default_date_debut;
    $date_fin = $default_date_fin;
}

// === CLASSES COMPTABLES ===
// Classe 6 : Charges
// Classe 7 : Produits
$classes_charges = [6];
$classes_produits = [7];

// Requête : Total Débit/Crédit par classe
function getTotalByClasse($con, $classes, $date_debut, $date_fin, $type = 'debit') {
    $in = str_repeat('?,', count($classes) - 1) . '?';
    $sql = "
        SELECT COALESCE(SUM(CASE WHEN e.$type > 0 THEN e.$type ELSE 0 END), 0) AS total
        FROM ecritures_comptables e
        JOIN plan_comptable p ON e.compte_general = p.code
        WHERE p.classe IN ($in)
          AND e.date_ecriture BETWEEN ? AND ?
          AND p.statut = 'Actif'
    ";
    $params = array_merge($classes, [$date_debut, $date_fin]);
    $stmt = $con->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

// Calculs
$total_charges = getTotalByClasse($con, $classes_charges, $date_debut, $date_fin, 'debit');
$total_produits = getTotalByClasse($con, $classes_produits, $date_debut, $date_fin, 'credit');

$marge_brute = $total_produits - $total_charges;
$resultat_avant_impot = $marge_brute;
$resultat_net = $resultat_avant_impot; // À enrichir avec impôts si besoin

// Détail par compte (Charges & Produits)
function getDetailsByClasse($con, $classes, $date_debut, $date_fin, $type = 'debit') {
    $in = str_repeat('?,', count($classes) - 1) . '?';
    $sql = "
        SELECT p.code, p.libelle,
               COALESCE(SUM(CASE WHEN e.$type > 0 THEN e.$type ELSE 0 END), 0) AS total
        FROM plan_comptable p
        LEFT JOIN ecritures_comptables e ON p.code = e.compte_general
          AND e.date_ecriture BETWEEN ? AND ?
        WHERE p.classe IN ($in) AND p.statut = 'Actif'
        GROUP BY p.id, p.code, p.libelle
        HAVING total > 0
        ORDER BY p.code
    ";
    $params = array_merge([$date_debut, $date_fin], $classes);
    $stmt = $con->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$details_charges = getDetailsByClasse($con, $classes_charges, $date_debut, $date_fin, 'debit');
$details_produits = getDetailsByClasse($con, $classes_produits, $date_debut, $date_fin, 'credit');

// Audit
$details_audit = "Compte de résultat: $date_debut → $date_fin | Produits: " . number_format($total_produits, 2) . " | Charges: " . number_format($total_charges, 2);
$stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
$stmt->execute([$_SESSION['utilisateur_id'], 'Consultation compte résultat', 'Compte de Résultat', $details_audit, date('Y-m-d H:i:s'), 'Succès']);

// Export CSV
if (isset($_POST['export']) && $_POST['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="compte_resultat_' . date('Ymd') . '.csv"');
    $output = fopen('php://output', 'w');
    fputs($output, "\xEF\xBB\xBF"); // BOM UTF-8
    fputcsv($output, ['Compte de Résultat', 'Du ' . date('d/m/Y', strtotime($date_debut)) . ' au ' . date('d/m/Y', strtotime($date_fin))], ';');
    fputcsv($output, [], ';');
    fputcsv($output, ['PRODUITS D\'EXPLOITATION'], ';');
    foreach ($details_produits as $p) {
        fputcsv($output, [$p['code'] . ' - ' . $p['libelle'], number_format($p['total'], 2)], ';');
    }
    fputcsv($output, ['TOTAL PRODUITS', number_format($total_produits, 2)], ';');
    fputcsv($output, [], ';');
    fputcsv($output, ['CHARGES D\'EXPLOITATION'], ';');
    foreach ($details_charges as $c) {
        fputcsv($output, [$c['code'] . ' - ' . $c['libelle'], number_format($c['total'], 2)], ';');
    }
    fputcsv($output, ['TOTAL CHARGES', number_format($total_charges, 2)], ';');
    fputcsv($output, [], ';');
    fputcsv($output, ['RÉSULTAT NET', number_format($resultat_net, 2)], ';');
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Compte de Résultat</title>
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
            --danger: #dc3545;
            --success: #28a745;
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
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .github-btn {
            background-color: var(--light-green);
            color: white;
            border-radius: 6px;
            padding: 6px 12px;
            font-size: 13px;
            font-weight: 500;
        }

        .github-btn-outline {
            background-color: transparent;
            color: var(--light-text);
            border: 1px solid var(--light-border);
            border-radius: 6px;
            padding: 6px 12px;
            font-size: 13px;
        }

        .github-btn-outline:hover {
            background-color: var(--light-hover);
        }

        .pl-section {
            background: white;
            border: 1px solid var(--light-border);
            border-radius: 8px;
            margin-bottom: 24px;
            overflow: hidden;
        }

        .pl-header {
            background-color: #f8f9fa;
            padding: 12px 16px;
            font-weight: 600;
            font-size: 14px;
            border-bottom: 1px solid var(--light-border);
        }

        .pl-body {
            padding: 16px;
        }

        .pl-line {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            font-size: 13px;
        }

        .pl-line.total {
            font-weight: bold;
            border-top: 1px solid var(--light-border);
            padding-top: 12px;
            margin-top: 8px;
            font-size: 14px;
        }

        .pl-line.result {
            background-color: #f8f9fa;
            font-weight: bold;
            padding: 12px 0;
            font-size: 15px;
            border-top: 2px solid var(--light-border);
        }

        .amount-positive { color: var(--success); }
        .amount-negative { color: var(--danger); }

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
                <h4 class="mb-0">Compte de Résultat</h4>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="date_debut" value="<?php echo $date_debut; ?>">
                    <input type="hidden" name="date_fin" value="<?php echo $date_fin; ?>">
                    <input type="hidden" name="export" value="csv">
                    <button type="submit" class="btn github-btn-outline btn-sm">
                        Exporter CSV
                    </button>
                </form>
            </div>

            <!-- Filtres -->
            <div class="github-card mb-4">
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label">Période du</label>
                        <input type="date" class="form-control" name="date_debut" value="<?php echo $date_debut; ?>" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">au</label>
                        <input type="date" class="form-control" name="date_fin" value="<?php echo $date_fin; ?>" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn github-btn w-100">Actualiser</button>
                    </div>
                </form>
            </div>

            <!-- Compte de Résultat -->
            <div class="pl-section">
                <div class="pl-header">
                    PRODUITS D'EXPLOITATION
                </div>
                <div class="pl-body">
                    <?php foreach ($details_produits as $p): ?>
                    <div class="pl-line">
                        <span><?php echo htmlspecialchars($p['code'] . ' - ' . $p['libelle']); ?></span>
                        <span class="amount-positive"><?php echo number_format($p['total'], 2); ?></span>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($details_produits)): ?>
                    <div class="pl-line text-muted">
                        <span>Aucun produit</span>
                        <span>0,00</span>
                    </div>
                    <?php endif; ?>
                    <div class="pl-line total">
                        <span>TOTAL PRODUITS</span>
                        <span class="amount-positive"><?php echo number_format($total_produits, 2); ?></span>
                    </div>
                </div>
            </div>

            <div class="pl-section">
                <div class="pl-header">
                    CHARGES D'EXPLOITATION
                </div>
                <div class="pl-body">
                    <?php foreach ($details_charges as $c): ?>
                    <div class="pl-line">
                        <span><?php echo htmlspecialchars($c['code'] . ' - ' . $c['libelle']); ?></span>
                        <span class="amount-negative"><?php echo number_format($c['total'], 2); ?></span>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($details_charges)): ?>
                    <div class="pl-line text-muted">
                        <span>Aucune charge</span>
                        <span>0,00</span>
                    </div>
                    <?php endif; ?>
                    <div class="pl-line total">
                        <span>TOTAL CHARGES</span>
                        <span class="amount-negative"><?php echo number_format($total_charges, 2); ?></span>
                    </div>
                </div>
            </div>

            <!-- Résultat -->
            <div class="pl-section">
                <div class="pl-body">
                    <div class="pl-line result">
                        <span><strong>RÉSULTAT NET DE L'EXERCICE</strong></span>
                        <span class="<?php echo $resultat_net >= 0 ? 'amount-positive' : 'amount-negative'; ?>">
                            <strong><?php echo number_format($resultat_net, 2); ?></strong>
                            <?php if ($resultat_net >= 0): ?>
                                <small class="text-success">(Bénéfice)</small>
                            <?php else: ?>
                                <small class="text-danger">(Perte)</small>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="text-center text-muted small mt-4">
                Période du <strong><?php echo date('d/m/Y', strtotime($date_debut)); ?></strong> 
                au <strong><?php echo date('d/m/Y', strtotime($date_fin)); ?></strong>
            </div>
        </div>
    </main>

    
</body>
</html>