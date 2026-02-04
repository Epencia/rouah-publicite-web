<?php
// session_start();
require 'database/database.php';

// === FILTRES ===
$date_debut = $_POST['date_debut'] ?? '';
$date_fin = $_POST['date_fin'] ?? '';

// === Construction WHERE pour filtres dates ===
$where_conditions = [];
$params = [];

if (!empty($date_debut) && !empty($date_fin)) {
    $where_conditions[] = "a.date BETWEEN ? AND ?";
    $params[] = $date_debut;
    $params[] = $date_fin;
} elseif (!empty($date_debut)) {
    $where_conditions[] = "a.date >= ?";
    $params[] = $date_debut;
} elseif (!empty($date_fin)) {
    $where_conditions[] = "a.date <= ?";
    $params[] = $date_fin;
}

$date_filter = !empty($where_conditions) ? ' AND ' . implode(' AND ', $where_conditions) : '';

// === Récupérer les statistiques par catégorie ===
$query = "
    SELECT 
        a.categorie,
        COUNT(*) AS total_annonces,
        SUM(a.vues) AS total_vues,
        SUM(a.quantite) AS total_stock,
        AVG(a.vues * 1.0 / NULLIF(a.quantite, 0)) AS avg_ratio_vues_stock,
        SUM(CASE WHEN a.etat = 'Actif' THEN 1 ELSE 0 END) AS actives,
        SUM(CASE WHEN a.etat = 'Inactif' THEN 1 ELSE 0 END) AS inactives,
        SUM(CASE WHEN a.etat = 'Interdit' THEN 1 ELSE 0 END) AS interdites
    FROM annonces a
    WHERE a.categorie IS NOT NULL AND a.categorie != ''
    $date_filter
    GROUP BY a.categorie
    ORDER BY total_vues DESC, total_annonces DESC
";

$stmt = $con->prepare($query);
$stmt->execute($params);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculer le max pour les barres
$maxVues = 0;
$maxAnnonces = 0;
foreach ($categories as $cat) {
    $maxVues = max($maxVues, $cat['total_vues']);
    $maxAnnonces = max($maxAnnonces, $cat['total_annonces']);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    < мета name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Annonces par Catégorie</title>
    <?php include 'config/content.php'; ?>
    <style>
        :root {
            --light-bg: #f5f5f5;
            --light-border: #e0e0e0;
            --light-blue: #0366d6;
            --light-text: #24292e;
            --light-green: #28a745;
            --light-hover: #f6f8fa;
            --light-card-bg: #ffffff;
            --light-orange: #fd7e14;
            --light-purple: #6f42c1;
            --light-red: #cf222e;
            --light-teal: #20c997;
        }

        .github-main { margin-left: 280px; padding: 0; background-color: var(--light-bg); flex: 1; display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        .github-content { padding: 24px; overflow-y: auto; margin-top: 70px; height: calc(100vh - 70px); }
        .github-header { padding-bottom: 16px; border-bottom: 1px solid var(--light-border); margin-bottom: 24px; }
        .github-card { background-color: var(--light-card-bg); border: 1px solid var(--light-border); border-radius: 8px; padding: 16px; transition: all 0.2s ease; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .github-card:hover { border-color: var(--light-blue); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }

        .category-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; margin-bottom: 32px; }
        .category-card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); transition: all 0.3s ease; position: relative; overflow: hidden; }
        .category-card:hover { transform: translateY(-6px); box-shadow: 0 8px 20px rgba(0,0,0,0.15); }
        .category-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
        .category-name { font-weight: 600; font-size: 16px; color: var(--light-text); }
        .category-icon { width: 40px; height: 40px; background: var(--light-blue); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; }

        .stat-row { display: flex; justify-content: space-between; font-size: 13px; margin: 6px 0; }
        .stat-label { color: var(--light-text-secondary); }
        .stat-value { font-weight: 600; }

        .progress-container { height: 8px; background: #e9ecef; border-radius: 4px; overflow: hidden; margin-top: 8px; }
        .progress-bar-vues { height: 100%; background: linear-gradient(90deg, var(--light-blue), var(--light-teal)); border-radius: 4px; transition: width 0.5s ease; }
        .progress-bar-count { height: 100%; background: linear-gradient(90deg, var(--light-green), var(--light-blue)); border-radius: 4px; }

        .badge-sm { font-size: 10px; padding: 2px 6px; border-radius: 4px; }
        .badge-success { background-color: var(--light-green); }
        .badge-warning { background-color: var(--light-orange); }
        .badge-danger { background-color: var(--light-red); }

        .table-container { background: white; border-radius: 8px; border: 1px solid var(--light-border); overflow: hidden; }
        .table th { background-color: var(--light-hover); border-bottom: 2px solid var(--light-border); font-weight: 600; font-size: 14px; }
        .table td { font-size: 13px; vertical-align: middle; }

        .pagination-container { background: white; border: 1px solid var(--light-border); border-top: none; border-radius: 0 0 8px 8px; padding: 16px; }
        .page-link { color: var(--light-text); border: 1px solid var(--light-border); }
        .page-link:hover { background-color: var(--light-hover); }
        .page-item.active .page-link { background-color: var(--light-blue); border-color: var(--light-blue); }

        @media (max-width: 991.98px) { .github-main { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">
                    <i class="bi bi-grid-3x3-gap-fill text-primary"></i> Annonces par Catégorie
                </h4>
                <div class="text-muted small">
                    Analyse complète par catégorie
                </div>
            </div>

            <!-- Date Filter -->
            <div class="github-card mb-4">
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label">Date début</label>
                        <input type="date" class="form-control" name="date_debut" value="<?php echo htmlspecialchars($date_debut); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Date fin</label>
                        <input type="date" class="form-control" name="date_fin" value="<?php echo htmlspecialchars($date_fin); ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-funnel"></i> Filtrer
                        </button>
                    </div>
                    <div class="col-md-2 text-end">
                        <a href="?" class="btn btn-outline-secondary w-100">Réinitialiser</a>
                    </div>
                    <div class="col-12 text-end text-muted small">
                        <?php echo count($categories); ?> catégorie(s) active(s)
                    </div>
                </form>
            </div>

            <!-- Cartes par catégorie -->
            <?php if (empty($categories)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-inbox display-1"></i>
                    <p class="mt-3">Aucune catégorie trouvée</p>
                </div>
            <?php else: ?>
                <div class="category-grid">
                    <?php foreach ($categories as $cat): 
                        $vuesPercent = $maxVues > 0 ? ($cat['total_vues'] / $maxVues) * 100 : 0;
                        $countPercent = $maxAnnonces > 0 ? ($cat['total_annonces'] / $maxAnnonces) * 100 : 0;
                        $ratio = $cat['avg_ratio_vues_stock'] ?? 0;
                    ?>
                        <div class="category-card">
                            <div class="category-header">
                                <div class="category-name">
                                    <?php echo htmlspecialchars($cat['categorie']); ?>
                                </div>
                                <div class="category-icon">
                                    <i class="bi bi-tag-fill"></i>
                                </div>
                            </div>

                            <div class="stat-row">
                                <span class="stat-label">Annonces</span>
                                <span class="stat-value"><?php echo number_format($cat['total_annonces']); ?></span>
                            </div>
                            <div class="progress-container mb-2">
                                <div class="progress-bar-count" style="width: <?php echo $countPercent; ?>%;"></div>
                            </div>

                            <div class="stat-row">
                                <span class="stat-label">Vues totales</span>
                                <span class="stat-value"><?php echo number_format($cat['total_vues']); ?></span>
                            </div>
                            <div class="progress-container mb-2">
                                <div class="progress-bar-vues" style="width: <?php echo $vuesPercent; ?>%;"></div>
                            </div>

                            <div class="stat-row">
                                <span class="stat-label">Stock total</span>
                                <span class="stat-value"><?php echo number_format($cat['total_stock']); ?></span>
                            </div>

                            <div class="stat-row">
                                <span class="stat-label">Ratio vues/stock</span>
                                <span class="stat-value <?php echo $ratio < 1 ? 'text-danger' : 'text-success'; ?>">
                                    <?php echo $ratio > 0 ? round($ratio, 2) . 'x' : 'N/A'; ?>
                                </span>
                            </div>

                            <hr class="my-2">

                            <div class="d-flex justify-content-between gap-1">
                                <span class="badge-sm badge-success"><?php echo $cat['actives']; ?> Actif</span>
                                <span class="badge-sm badge-warning"><?php echo $cat['inactives']; ?> Inactif</span>
                                <span class="badge-sm badge-danger"><?php echo $cat['interdites']; ?> Interdit</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Tableau récapitulatif -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Catégorie</th>
                                <th>Annonces</th>
                                <th>Vues</th>
                                <th>Stock</th>
                                <th>Ratio</th>
                                <th>Actif</th>
                                <th>Inactif</th>
                                <th>Interdit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $cat): 
                                $ratio = $cat['avg_ratio_vues_stock'] ?? 0;
                            ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($cat['categorie']); ?></strong></td>
                                    <td><?php echo number_format($cat['total_annonces']); ?></td>
                                    <td><?php echo number_format($cat['total_vues']); ?></td>
                                    <td><?php echo number_format($cat['total_stock']); ?></td>
                                    <td>
                                        <span class="<?php echo $ratio < 1 ? 'text-danger' : 'text-success'; ?>">
                                            <?php echo $ratio > 0 ? round($ratio, 2) . 'x' : '—'; ?>
                                        </span>
                                    </td>
                                    <td><span class="badge badge-success"><?php echo $cat['actives']; ?></span></td>
                                    <td><span class="badge badge-warning"><?php echo $cat['inactives']; ?></span></td>
                                    <td><span class="badge badge-danger"><?php echo $cat['interdites']; ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    
    <script>
        // Animation progressive des barres
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.progress-bar-vues, .progress-bar-count').forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0%';
                setTimeout(() => bar.style.width = width, 100);
            });
        });
    </script>
</body>
</html>