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

// === Construction WHERE (optionnel pour dates) ===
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

$where = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// === Compter toutes les annonces filtrées ===
$countStmt = $con->prepare("SELECT COUNT(*) FROM annonces a 
                           LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id 
                           $where");
$countStmt->execute($params);
$totalAnnonces = $countStmt->fetchColumn();
$totalPages = ceil($totalAnnonces / $limit);

// === Récupérer les annonces triées par vues DESC ===
$query = "SELECT a.*, u.nom_prenom,
                 CASE 
                     WHEN a.etat = 'Actif' THEN 1
                     WHEN a.etat = 'Inactif' THEN 2
                     WHEN a.etat = 'Interdit' THEN 3
                     ELSE 4
                 END as etat_order
          FROM annonces a 
          LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id 
          $where 
          ORDER BY a.vues DESC, etat_order, a.date DESC 
          LIMIT $limit OFFSET $offset";

$stmt = $con->prepare($query);
$stmt->execute($params);
$annonces = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les TOP 3 pour mise en avant
$top3Stmt = $con->prepare("SELECT a.*, u.nom_prenom 
                           FROM annonces a 
                           LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id 
                           $where 
                           ORDER BY a.vues DESC, a.date DESC 
                           LIMIT 3");
$top3Stmt->execute($params);
$top3 = $top3Stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Top Annonces</title>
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
            --gold: #ffc107;
            --silver: #6c757d;
            --bronze: #cd7f32;
        }

        .github-main { margin-left: 280px; padding: 0; background-color: var(--light-bg); flex: 1; display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        .github-content { padding: 24px; overflow-y: auto; margin-top: 70px; height: calc(100vh - 70px); }
        .github-header { padding-bottom: 16px; border-bottom: 1px solid var(--light-border); margin-bottom: 24px; }
        .github-card { background-color: var(--light-card-bg); border: 1px solid var(--light-border); border-radius: 8px; padding: 16px; transition: all 0.2s ease; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .github-card:hover { border-color: var(--light-blue); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }

        .top-podium { display: flex; justify-content: center; gap: 16px; flex-wrap: wrap; margin-bottom: 32px; }
        .podium-item { text-align: center; flex: 1; min-width: 180px; max-width: 220px; }
        .podium-card { background: white; border-radius: 12px; padding: 16px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); position: relative; transition: transform 0.3s ease; }
        .podium-card:hover { transform: translateY(-8px); }
        .podium-rank { position: absolute; top: -12px; left: 50%; transform: translateX(-50%); background: var(--gold); color: white; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 18px; box-shadow: 0 2px 8px rgba(0,0,0,0.2); }
        .podium-rank.silver { background: var(--silver); }
        .podium-rank.bronze { background: var(--bronze); }
        .podium-image { width: 100%; height: 120px; object-fit: cover; border-radius: 8px; margin-bottom: 12px; }
        .podium-title { font-weight: 600; font-size: 14px; margin: 8px 0 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .podium-views { font-size: 13px; color: var(--light-text-secondary); }
        .podium-badge { font-size: 11px; padding: 2px 6px; border-radius: 4px; }

        .table-container { background: white; border-radius: 8px; border: 1px solid var(--light-border); overflow: hidden; }
        .table th { background-color: var(--light-hover); border-bottom: 2px solid var(--light-border); font-weight: 600; font-size: 14px; }
        .table td { font-size: 13px; vertical-align: middle; }
        .rank-badge { width: 32px; height: 32px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: bold; color: white; font-size: 13px; }
        .rank-1 { background: linear-gradient(135deg, #ffb800, var(--gold)); }
        .rank-2 { background: var(--silver); }
        .rank-3 { background: var(--bronze); }
        .rank-other { background: var(--light-text-secondary); }

        .badge-success { background-color: var(--light-green); }
        .badge-warning { background-color: var(--light-orange); }
        .badge-danger { background-color: var(--light-red); }
        .badge-dark { background-color: #343a40; color: white; }

        .pagination-container { background: white; border: 1px solid var(--light-border); border-top: none; border-radius: 0 0 8px 8px; padding: 16px; }
        .page-link { color: var(--light-text); border: 1px solid var(--light-border); }
        .page-link:hover { background-color: var(--light-hover); }
        .page-item.active .page-link { background-color: var(--light-blue); border-color: var(--light-blue); }

        .views-bar { height: 6px; background: #e9ecef; border-radius: 3px; overflow: hidden; margin-top: 4px; }
        .views-fill { height: 100%; background: linear-gradient(90deg, var(--light-green), var(--light-blue)); border-radius: 3px; transition: width 0.4s ease; }

        @media (max-width: 991.98px) { .github-main { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">
                    <i class="bi bi-trophy-fill text-warning"></i> Top Annonces
                </h4>
                <div class="text-muted small">
                    Classement par vues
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
                        <?php echo $totalAnnonces; ?> annonce(s) au total
                    </div>
                </form>
            </div>

            <!-- Podium Top 3 -->
            <?php if (!empty($top3)): ?>
            <div class="top-podium">
                <?php foreach ($top3 as $index => $a): ?>
                <div class="podium-item">
                    <div class="podium-card">
                        <div class="podium-rank <?php echo $index === 0 ? '' : ($index === 1 ? 'silver' : 'bronze'); ?>">
                            <?php echo $index + 1; ?>
                        </div>
                        <?php if ($a['photo']): ?>
                            <img src="data:<?php echo htmlspecialchars($a['type']); ?>;base64,<?php echo base64_encode($a['photo']); ?>" class="podium-image" alt="<?php echo htmlspecialchars($a['titre']); ?>">
                        <?php else: ?>
                            <div class="podium-image bg-light d-flex align-items-center justify-content-center">
                                <i class="bi bi-image text-muted fs-1"></i>
                            </div>
                        <?php endif; ?>
                        <div class="podium-title" title="<?php echo htmlspecialchars($a['titre']); ?>">
                            <?php echo htmlspecialchars(strlen($a['titre']) > 30 ? substr($a['titre'], 0, 27) . '...' : $a['titre']); ?>
                        </div>
                        <div class="podium-views">
                            <i class="bi bi-eye-fill"></i> <?php echo number_format($a['vues']); ?> vues
                        </div>
                        <div class="mt-2">
                            <span class="badge <?php
                                echo $a['etat'] === 'Actif' ? 'badge-success' :
                                    ($a['etat'] === 'Inactif' ? 'badge-warning' :
                                        ($a['etat'] === 'Interdit' ? 'badge-danger' : 'badge-dark'));
                            ?>">
                                <?php echo $a['etat']; ?>
                            </span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Full Ranking Table -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th style="width: 60px;">#</th>
                                <th>Image</th>
                                <th>Titre</th>
                                <th>Catégorie</th>
                                <th>Vues</th>
                                <th>État</th>
                                <th>Créé par</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($annonces)): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        Aucune annonce trouvée
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php 
                                $maxViews = $annonces[0]['vues'] ?? 1;
                                foreach ($annonces as $index => $a): 
                                    $globalRank = $offset + $index + 1;
                                    $viewsPercent = $maxViews > 0 ? ($a['vues'] / $maxViews) * 100 : 0;
                                ?>
                                    <tr>
                                        <td>
                                            <div class="rank-badge
                                                <?php echo $globalRank === 1 ? 'rank-1' : 
                                                    ($globalRank === 2 ? 'rank-2' : 
                                                    ($globalRank === 3 ? 'rank-3' : 'rank-other')); ?>">
                                                <?php echo $globalRank; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($a['photo']): ?>
                                                <img src="data:<?php echo htmlspecialchars($a['type']); ?>;base64,<?php echo base64_encode($a['photo']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 6px; border: 1px solid var(--light-border);">
                                            <?php else: ?>
                                                <div style="width: 50px; height: 50px; background: #f8f9fa; border-radius: 6px; display: flex; align-items: center; justify-content: center; border: 1px solid var(--light-border);">
                                                    <i class="bi bi-image text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($a['titre']); ?></strong>
                                            <div class="views-bar">
                                                <div class="views-fill" style="width: <?php echo $viewsPercent; ?>%;"></div>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($a['categorie'] ?? '-'); ?></td>
                                        <td>
                                            <strong><?php echo number_format($a['vues']); ?></strong>
                                            <small class="text-muted d-block">vues</small>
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
                        Page <?php echo $page; ?> sur <?php echo $totalPages; ?> (<?php echo $totalAnnonces; ?> annonces)
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        // Animation des barres de vues au chargement
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.views-fill').forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0%';
                setTimeout(() => {
                    bar.style.width = width;
                }, 100);
            });
        });
    </script>
</body>
</html>