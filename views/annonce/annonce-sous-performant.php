<?php
// session_start();
require 'database/database.php';

// === FILTRES ===
$date_debut = $_POST['date_debut'] ?? '';
$date_fin = $_POST['date_fin'] ?? '';

// Pagination
$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// === Construction WHERE (vues < quantite + filtres dates) ===
$where_conditions = ["a.vues < a.quantite"];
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

$where = 'WHERE ' . implode(' AND ', $where_conditions);

// === Compter les annonces sous-performantes filtrées ===
$countStmt = $con->prepare("SELECT COUNT(*) FROM annonces a 
                           LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id 
                           $where");
$countStmt->execute($params);
$totalAnnonces = $countStmt->fetchColumn();
$totalPages = ceil($totalAnnonces / $limit);

// === Récupérer les annonces (vues < quantite) triées par ratio vues/quantite ASC ===
$query = "SELECT a.*, u.nom_prenom,
                 (a.vues * 1.0 / NULLIF(a.quantite, 0)) AS ratio_vues_quantite
          FROM annonces a 
          LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id 
          $where 
          ORDER BY ratio_vues_quantite ASC, a.vues ASC, a.date DESC 
          LIMIT $limit OFFSET $offset";

$stmt = $con->prepare($query);
$stmt->execute($params);
$annonces = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Annonces Sous-Performantes</title>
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
            --light-yellow: #fff3cd;
            --light-yellow-border: #ffeaa7;
        }

        .github-main { margin-left: 280px; padding: 0; background-color: var(--light-bg); flex: 1; display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        .github-content { padding: 24px; overflow-y: auto; margin-top: 70px; height: calc(100vh - 70px); }
        .github-header { padding-bottom: 16px; border-bottom: 1px solid var(--light-border); margin-bottom: 24px; }
        .github-card { background-color: var(--light-card-bg); border: 1px solid var(--light-border); border-radius: 8px; padding: 16px; transition: all 0.2s ease; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .github-card:hover { border-color: var(--light-orange); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }

        .alert-underperform {
            background-color: var(--light-yellow);
            border-left: 4px solid var(--light-orange);
            color: #856404;
            padding: 12px 16px;
            border-radius: 6px;
            font-size: 14px;
        }

        .table-container { background: white; border-radius: 8px; border: 1px solid var(--light-border); overflow: hidden; }
        .table th { background-color: #fff8e1; border-bottom: 2px solid var(--light-yellow-border); font-weight: 600; font-size: 14px; color: #d97706; }
        .table td { font-size: 13px; vertical-align: middle; }
        .ratio-badge { font-size: 11px; padding: 2px 6px; border-radius: 4px; font-weight: bold; }
        .ratio-low { background-color: #ffeaa7; color: #b36b00; }
        .ratio-critical { background-color: #fed7aa; color: #9c4221; }

        .progress-sm { height: 6px; background: #f8f9fa; border-radius: 3px; }
        .progress-fill { height: 100%; background: linear-gradient(90deg, #ff9800, #f57c00); border-radius: 3px; }

        .badge-success { background-color: var(--light-green); }
        .badge-warning { background-color: var(--light-orange); }
        .badge-danger { background-color: var(--light-red); }
        .badge-dark { background-color: #343a40; color: white; }

        .pagination-container { background: white; border: 1px solid var(--light-border); border-top: none; border-radius: 0 0 8px 8px; padding: 16px; }
        .page-link { color: var(--light-text); border: 1px solid var(--light-border); }
        .page-link:hover { background-color: var(--light-hover); }
        .page-item.active .page-link { background-color: var(--light-orange); border-color: var(--light-orange); }

        @media (max-width: 991.98px) { .github-main { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0 text-warning">
                    <i class="bi bi-graph-down-arrow"></i> Annonces Sous-Performantes
                </h4>
                <div class="text-muted small">
                    Vues < Quantité en stock
                </div>
            </div>

            <!-- Alerte explicative -->
            <div class="alert-underperform mb-4">
                <strong>Attention :</strong> Ces annonces ont <strong>moins de vues que d'unités en stock</strong>.<br>
                Elles sont <strong>sous-exposées</strong> — envisagez de les <strong>promouvoir</strong> ou de <strong>réduire le stock</strong>.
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
                        <button type="submit" class="btn btn-warning w-100">
                            <i class="bi bi-funnel"></i> Filtrer
                        </button>
                    </div>
                    <div class="col-md-2 text-end">
                        <a href="?" class="btn btn-outline-secondary w-100">Réinitialiser</a>
                    </div>
                    <div class="col-12 text-end text-warning small">
                        <?php echo $totalAnnonces; ?> annonce(s) sous-performante(s)
                    </div>
                </form>
            </div>

            <!-- Table -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Titre</th>
                                <th>Catégorie</th>
                                <th>Vues</th>
                                <th>Stock</th>
                                <th>Ratio</th>
                                <th>État</th>
                                <th>Créé par</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($annonces)): ?>
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">
                                        Aucune annonce sous-performante trouvée
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php 
                                $maxRatio = 1.0;
                                foreach ($annonces as $a): 
                                    $vues = (int)$a['vues'];
                                    $quantite = (int)$a['quantite'];
                                    $ratio = $quantite > 0 ? $vues / $quantite : 0;
                                    $percent = $ratio * 100;
                                ?>
                                    <tr style="background-color: <?php echo $ratio < 0.3 ? '#fff5e6' : '#fffbea'; ?>;">
                                        <td>
                                            <?php if ($a['photo']): ?>
                                                <img src="data:<?php echo htmlspecialchars($a['type']); ?>;base64,<?php echo base64_encode($a['photo']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 6px; border: 1px solid var(--light-border); opacity: 0.8;">
                                            <?php else: ?>
                                                <div style="width: 50px; height: 50px; background: #f8f9fa; border-radius: 6px; display: flex; align-items: center; justify-content: center; border: 1px solid var(--light-border);">
                                                    <i class="bi bi-image text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($a['titre']); ?></strong>
                                        </td>
                                        <td><?php echo htmlspecialchars($a['categorie'] ?? '-'); ?></td>
                                        <td>
                                            <strong class="text-danger"><?php echo number_format($vues); ?></strong>
                                        </td>
                                        <td>
                                            <strong class="text-primary"><?php echo number_format($quantite); ?></strong>
                                        </td>
                                        <td>
                                            <span class="ratio-badge <?php echo $ratio < 0.3 ? 'ratio-critical' : 'ratio-low'; ?>">
                                                <?php echo round($ratio, 2); ?>x
                                            </span>
                                            <div class="progress-sm mt-1">
                                                <div class="progress-fill" style="width: <?php echo min(100, $percent); ?>%;"></div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge <?php
                                                echo $a['etat'] === 'Actif' ? 'badge-success' :
                                                    ($a['etat'] === 'Inactif' ? 'badge-warning' :
                                                        ($a['etat'] === 'Interdit' ? 'badge-danger' : 'badge-dark'));
                                            ?>">
                                                <?php echo $a['etat']; ?>
                                            </span>
                                        </td>
                                        <td><small><?php echo htmlspecialchars($a['nom_prenom'] ?? 'Inconnu'); ?></small></td>
                                        <td><small><?php echo $a['date'] ? date('d/m/Y', strtotime($a['date'])) : '-'; ?></small></td>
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
                                    <input type="hidden" name="date_debut" value="<?php echo htmlspecialchars($date_debut); ?>">
                                    <input type="hidden" name="date_fin" value="<?php echo htmlspecialchars($date_fin); ?>">
                                    <button type="submit" class="page-link">Précédent</button>
                                </form>
                            </li>
                            <?php 
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $page + 2);
                            for ($i = $startPage; $i <= $endPage; $i++): 
                            ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="page" value="<?php echo $i; ?>">
                                        <input type="hidden" name="date_debut" value="<?php echo htmlspecialchars($date_debut); ?>">
                                        <input type="hidden" name="date_fin" value="<?php echo htmlspecialchars($date_fin); ?>">
                                        <button type="submit" class="page-link"><?php echo $i; ?></button>
                                    </form>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="page" value="<?php echo $page + 1; ?>">
                                    <input type="hidden" name="date_debut" value="<?php echo htmlspecialchars($date_debut); ?>">
                                    <input type="hidden" name="date_fin" value="<?php echo htmlspecialchars($date_fin); ?>">
                                    <button type="submit" class="page-link">Suivant</button>
                                </form>
                            </li>
                        </ul>
                    </nav>
                    <div class="text-center text-muted mt-2">
                        Page <?php echo $page; ?> sur <?php echo $totalPages; ?> (<?php echo $totalAnnonces; ?> sous-performante(s))
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    
</body>
</html>