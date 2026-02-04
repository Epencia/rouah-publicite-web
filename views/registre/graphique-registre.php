<?php
ob_start();
require 'database/database.php';

$total_lignes = $total_tables = 0;
$per_base = $per_table = $dates_stats = $field_stats = $size_stats = [];

try {
    $stmt = $con->query("SELECT code, nom_table, nom_base, donnee_json FROM base_donnees ORDER BY nom_base, nom_table");
    $tables = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($tables as $t) {
        $json = $t['donnee_json'];
        $data = json_decode($json, true);
        if (json_last_error() !== JSON_ERROR_NONE || !isset($data['contenu'])) continue;

        $lignes = count($data['contenu']);
        $nom_table = $t['nom_table'];
        $nom_base = $t['nom_base'];

        $total_tables++;
        $total_lignes += $lignes;

        $per_base[$nom_base] = ($per_base[$nom_base] ?? 0) + $lignes;

        $per_table[] = [
            'table' => $nom_table,
            'base' => $nom_base,
            'lignes' => $lignes,
            'taille_kb' => round(strlen($json) / 1024, 2)
        ];

        // Évolution temporelle
        foreach ($data['contenu'] as $row) {
            foreach ($row as $key => $val) {
                if (preg_match('/^(date|created|updated|date_.+|timestamp)/i', $key) && is_string($val) && strlen($val) >= 7) {
                    $mois = date('Y-m', strtotime($val));
                    if ($mois && $mois !== '1970-01') {
                        $dates_stats[$mois] = ($dates_stats[$mois] ?? 0) + 1;
                        break 2;
                    }
                }
            }
        }

        if (!empty($data['contenu'][0])) {
            foreach (array_keys($data['contenu'][0]) as $field) {
                $field_stats[$field] = ($field_stats[$field] ?? 0) + 1;
            }
        }

        $size_stats[$nom_base] = ($size_stats[$nom_base] ?? 0) + (strlen($json) / 1024);
    }

    usort($per_table, fn($a,$b) => $b['lignes'] <=> $a['lignes']);
    $top15 = array_slice($per_table, 0, 15);
    arsort($per_base);
    ksort($dates_stats);
    arsort($field_stats);
    $top_fields = array_slice($field_stats, 0, 10, true);
    arsort($size_stats);

} catch (Exception $e) {
    die("Erreur : " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rouah | Analyses Graphiques </title>
    <?php include 'config/content.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        html, body {
            height: auto !important;
            min-height: 100vh;
            overflow-x: hidden;
            margin: 0;
            padding: 0;
            background: #f5f7fa;
            font-family: 'Google Sans', Arial, sans-serif;
        }
        .progress-bar {
            position: fixed;
            top: 0; left: 0; right: 0;
            height: 4px;
            background: linear-gradient(90deg, #1a73e8, #34a853, #f9ab00, #ea4335);
            transform: scaleX(0);
            transform-origin: left;
            z-index: 9999;
            transition: transform 0.3s ease;
        }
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

        .github-main {
            margin-left: 280px;
            padding: 25px;
            min-height: 100vh;
        }
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: transform .2s;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-number { font-size: 2.5rem; font-weight: 600; }
        
        /* CORRECTION CLÉ : Chart.js responsive + scroll fluide */
        .chart-container {
            position: relative;
            background: white;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            height: 420px;           /* hauteur fixe */
            width: 100%;
            overflow: hidden;        /* on garde ici pour le canvas */
        }
        .chart-container canvas {
            max-height: 100% !important;
            width: 100% !important;
        }
        h5 { color: #1a73e8; font-weight: 500; }
        .badge-lg { font-size: 1rem; padding: .6em 1.2em; }
        .progress { height: 8px; background: #e9ecef; }
        .progress-bar { background: #34a853; }

        @media (max-width: 991px) {
            .github-main { margin-left: 0; padding: 15px; }
        }
    </style>
</head>
<body>

<div class="progress-bar" id="progressBar"></div>

<?php include 'config/dashboard.php'; ?>

<main class="github-main">
    <div class="container-fluid">

        <div style="margin-top: 80px;" class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-database-gear text-primary"></i> Analyses graphiques</h2>
            <small class="text-muted">Mis à jour le <?= date('d/m/Y à H:i') ?></small>
        </div>

        <!-- KPIs -->
        <div class="row g-4 mb-5">
            <div class="col-md-3"><div class="stat-card text-center">
                <i class="bi bi-table text-primary" style="font-size:2.5rem;"></i>
                <div class="stat-number text-primary"><?= number_format($total_tables) ?></div>
                <div class="text-muted">Tables importées</div>
            </div></div>
            <div class="col-md-3"><div class="stat-card text-center">
                <i class="bi bi-database-fill text-success" style="font-size:2.5rem;"></i>
                <div class="stat-number text-success"><?= number_format($total_lignes) ?></div>
                <div class="text-muted">Lignes totales</div>
            </div></div>
            <div class="col-md-3"><div class="stat-card text-center">
                <i class="bi bi-hdd-stack text-info" style="font-size:2.5rem;"></i>
                <div class="stat-number text-info"><?= count($per_base) ?></div>
                <div class="text-muted">Bases différentes</div>
            </div></div>
            <div class="col-md-3"><div class="stat-card text-center">
                <i class="bi bi-speedometer2 text-warning" style="font-size:2.5rem;"></i>
                <div class="stat-number text-warning"><?= number_format($total_lignes / max($total_tables,1), 0) ?></div>
                <div class="text-muted">Lignes/table moyenne</div>
            </div></div>
        </div>

        <div class="row g-4">

            <div class="col-lg-7"><div class="chart-container"><h5>Top 15 tables les plus volumineuses</h5><canvas id="topTables"></canvas></div></div>
            <div class="col-lg-5"><div class="chart-container"><h5>Répartition par base</h5><canvas id="perBase"></canvas></div></div>

            <?php if (!empty($dates_stats)): ?>
            <div class="col-lg-8"><div class="chart-container"><h5>Évolution du volume de données</h5><canvas id="evolution"></canvas></div></div>
            <?php endif; ?>

            <div class="col-lg-4"><div class="chart-container"><h5>Champs les plus fréquents</h5><canvas id="radar"></canvas></div></div>
            <div class="col-lg-6"><div class="chart-container"><h5>Poids des bases (Ko)</h5><canvas id="polar"></canvas></div></div>
            <div class="col-lg-6"><div class="chart-container"><h5>Densité : Lignes vs Taille</h5><canvas id="bubble"></canvas></div></div>

        </div>

        <!-- Tableau détaillé -->
        <div class="mt-5 card border-0 shadow">
            <div class="card-body">
                <h5>Détail des 15 plus grosses tables</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Rang</th>
                                <th>Table</th>
                                <th>Base</th>
                                <th>Lignes</th>
                                <th>Taille (Ko)</th>
                                <th>% total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top15 as $i => $t): ?>
                            <tr>
                                <td><span class="badge bg-primary badge-lg">#<?= $i+1 ?></span></td>
                                <td><code><?= htmlspecialchars($t['table']) ?></code></td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($t['base']) ?></span></td>
                                <td><strong><?= number_format($t['lignes']) ?></strong></td>
                                <td><?= number_format($t['taille_kb'], 1) ?></td>
                                <td>
                                    <div class="progress"><div class="progress-bar" style="width:<?= round($t['lignes']/$total_lignes*100,1) ?>%"></div></div>
                                    <small><?= round($t['lignes']/$total_lignes*100,1) ?>%</small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</main>

<script>
// Scroll progress bar
window.addEventListener('scroll', () => {
    const winScroll = document.documentElement.scrollTop;
    const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
    const scrolled = (winScroll / height) || 0;
    document.getElementById('progressBar').style.transform = `scaleX(${scrolled})`;
});

// Tous les graphiques (inchangés, mais avec responsive: true + maintainAspectRatio: false)
const commonOptions = { responsive: true, maintainAspectRatio: false };

// Top 15
new Chart(document.getElementById('topTables'), {type:'bar',data:{labels:<?= json_encode(array_column($top15,'table')) ?>,datasets:[{label:'Lignes',data:<?= json_encode(array_column($top15,'lignes')) ?>,backgroundColor:'rgba(26,115,232,0.8)'}]},options:{...commonOptions, indexAxis:'y', plugins: {legend:{display:false}}}});

// Répartition
new Chart(document.getElementById('perBase'), {type:'doughnut',data:{labels:<?= json_encode(array_keys($per_base)) ?>,datasets:[{data:<?= json_encode(array_values($per_base)) ?>,backgroundColor:['#1a73e8','#34a853','#f9ab00','#ea4335','#9c27b0','#00acc1']}]},options:commonOptions});

<?php if (!empty($dates_stats)): ?>
new Chart(document.getElementById('evolution'), {type:'line',data:{labels:<?= json_encode(array_keys($dates_stats)) ?>,datasets:[{label:'Lignes',data:<?= json_encode(array_values($dates_stats)) ?>,fill:true,backgroundColor:'rgba(52,168,83,0.1)',borderColor:'#34a853',tension:0.4}]},options:commonOptions});
<?php endif; ?>

new Chart(document.getElementById('radar'), {type:'radar',data:{labels:<?= json_encode(array_keys($top_fields)) ?>,datasets:[{data:<?= json_encode(array_values($top_fields)) ?>,backgroundColor:'rgba(26,115,232,0.2)',borderColor:'#1a73e8'}]},options:commonOptions});

new Chart(document.getElementById('polar'), {type:'polarArea',data:{labels:<?= json_encode(array_keys($size_stats)) ?>,datasets:[{data:<?= json_encode(array_values($size_stats)) ?>,backgroundColor:['#1a73e8','#34a853','#f9ab00','#ea4335','#9c27b0']}]},options:commonOptions});

new Chart(document.getElementById('bubble'), {type:'bubble',data:{datasets:[{label:'Tables',data:<?= json_encode(array_map(fn($t)=>['x'=>$t['lignes'],'y'=>$t['taille_kb'],'r'=>min(35,$t['lignes']/5000+8)],$top15)) ?>,backgroundColor:'rgba(255,99,132,0.6)'}]},options:{...commonOptions, scales:{x:{title:{display:true,text:'Lignes'}},y:{title:{display:true,text:'Taille (Ko)'}}}}});
</script>

</body>
</html>
<?php ob_end_flush(); ?>