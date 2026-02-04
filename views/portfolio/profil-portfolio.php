<?php
// session_start(); // géré ailleurs
require 'database/database.php';

// === Récupération de l'utilisateur ===
$user_id = $_GET['id'] ?? null;

// === Infos utilisateur ===
$stmt = $con->prepare('
    SELECT utilisateur_id, nom_prenom, email, matricule, photo, role 
    FROM utilisateurs 
    WHERE utilisateur_id = ? OR matricule = ? 
    LIMIT 1
');
$stmt->execute([$user_id, $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);


// === Photo & initiales ===
$photo = !empty($user['photo']) ? 'data:image/png;base64,' . base64_encode($user['photo']) : null;
$initiales = '';
if (!empty($user['nom_prenom'])) {
    $parts = explode(' ', trim($user['nom_prenom']));
    $initiales = mb_substr($parts[0], 0, 1);
    if (count($parts) > 1) $initiales .= mb_substr(end($parts), 0, 1);
    $initiales = strtoupper($initiales);
}

// === Pagination ===
$limit = 6;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

// === Total éléments (uniquement Actif) ===
$stmt = $con->prepare('SELECT COUNT(*) FROM portfolio WHERE utilisateur_id = ? AND etat = "Actif"');
$stmt->execute([$user_id]);
$total_items = $stmt->fetchColumn();
$total_pages = max(1, ceil($total_items / $limit));

// === Portfolio paginé, toutes catégories, tri par date/annee ===
$stmt = $con->prepare('
    SELECT * FROM portfolio
    WHERE utilisateur_id = ? AND etat = "Actif"
    ORDER BY date DESC, annee DESC
    LIMIT ? OFFSET ?
');
$stmt->bindValue(1, $user_id, PDO::PARAM_STR);
$stmt->bindValue(2, $limit, PDO::PARAM_INT);
$stmt->bindValue(3, $offset, PDO::PARAM_INT);
$stmt->execute();
$portfolios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// === Regrouper par catégorie ===
$grouped = [];
foreach ($portfolios as $item) {
    $grouped[$item['categorie']][] = $item;
}

$categorie_labels = [
    'Compétences' => ['label' => 'Compétences', 'icon' => 'bi-stars'],
    'Activités' => ['label' => 'Activités', 'icon' => 'bi-activity'],
    'Projets' => ['label' => 'Projets', 'icon' => 'bi-diagram-3'],
    'Certification' => ['label' => 'Certifications', 'icon' => 'bi-patch-check']
];

$niveau_colors = [
    'Expert' => 'success',
    'Intermédiaire' => 'warning',
    'Débutant' => 'secondary'
];
$etat_colors = [
    'Actif' => 'success',
    'En cours' => 'warning',
    'Inactif' => 'secondary'
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | <?php echo htmlspecialchars($user['nom_prenom']); ?></title>
    <?php include 'config/content.php'; ?>
    

    <!-- === DESIGN IDENTIQUE À "utilisateurs connectés" === -->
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
            padding: 20px;
            width: 100%;
            max-width: 100%;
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
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        .github-btn:hover {
            background-color: #2ea043;
        }
        .github-btn-danger {
            background-color: #cf222e;
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
        }
        .github-btn-danger:hover {
            background-color: #dc3545;
        }
        .github-btn-outline {
            background-color: transparent;
            color: var(--light-text);
            border: 1px solid var(--light-border);
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
        }
        .github-btn-outline:hover {
            background-color: var(--light-hover);
            border-color: var(--light-text);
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
        .portfolio-item {
            background: white;
            border: 1px solid var(--light-border);
            border-radius: 12px;
            padding: 14px;
            margin-bottom: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            transition: all 0.2s ease;
        }
        .portfolio-item:hover {
            border-color: var(--light-blue);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        .portfolio-title {
            font-weight: 600;
            color: var(--light-text);
            margin: 0 0 6px;
            font-size: 1rem;
        }
        .portfolio-meta {
            font-size: 0.85rem;
            color: #586069;
            margin: 3px 0;
        }
        .badge-niveau {
            display: inline-block;
            font-size: 0.7rem;
            padding: 2px 8px;
            border-radius: 12px;
            font-weight: 500;
            color: white;
        }
        .badge-success { background-color: #28a745; }
        .badge-warning { background-color: #ffc107; color: #212529; }
        .badge-secondary { background-color: #6c757d; }
        .pagination .page-link { color: var(--light-text); border-color: var(--light-border); }
        .pagination .page-item.active .page-link { background-color: #28a745; border-color: #28a745; color: white; }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--light-border);
            margin-bottom: 24px;
        }
        .page-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--light-text);
        }
        .badge-online {
            background-color: #28a745;
            color: white;
            font-size: 0.75rem;
            padding: 4px 8px;
            border-radius: 12px;
        }
        .user-card {
            background: white;
            border: 1px solid var(--light-border);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .user-card:hover {
            border-color: var(--light-blue);
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(0,0,0,0.1);
        }
        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #e1e4e8;
        }
        .user-avatar-placeholder {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
        }
        .user-info h6 {
            margin: 0;
            font-weight: 600;
            color: var(--light-text);
        }
        .user-meta {
            font-size: 0.875rem;
            color: #586069;
            margin: 4px 0 0;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #586069;
        }
        .empty-state i {
            font-size: 3rem;
            color: #d1d5da;
            margin-bottom: 16px;
        }
        .refresh-btn {
            background: none;
            border: 1px solid var(--light-border);
            border-radius: 6px;
            padding: 6px 10px;
            color: var(--light-text);
            font-size: 0.9rem;
        }
        .refresh-btn:hover {
            background-color: var(--light-hover);
            border-color: var(--light-blue);
        }
        .section-title2 {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--light-text);
            margin: 24px 0 12px;
            padding-bottom: 8px;
            border-bottom: 1px solid var(--light-border);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        @media (max-width: 991.98px) {
            .github-main { margin-left: 0; }
            .github-card { width: 100%; max-width: 100%; }
        }
    </style>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>
    <main class="github-main">
        <div class="github-content">

            <!-- === En-tête === -->
          <?php if (!empty($user)): ?>            
             <div class="page-header">
                <div>
                    <h4 class="page-title mb-1">
                    <?php if ($photo): ?>
                        <img src="<?php echo $photo; ?>" alt="Avatar" class="user-avatar">
                    <?php else: ?>
                        <div class="user-avatar-placeholder"><?php echo htmlspecialchars($initiales); ?></div>
                    <?php endif; ?>                        
                    <?php echo htmlspecialchars($user['nom_prenom']); ?>
                    </h4>
                    <p class="text-muted mb-0">
                        <span><i class="bi bi-person-badge"></i> <?php echo htmlspecialchars($user['matricule'] ?? $user_id); ?></span>
                        <span class="mx-2">•</span>
                        <span><i class="bi bi-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></span>
                        <span>• <?php echo $total_items; ?> élément<?php echo $total_items > 1 ? 's' : ''; ?></span>
                    </p>
                </div>
                <button class="refresh-btn" onclick="location.reload()">
                    <i class="bi bi-arrow-clockwise"></i> Actualiser
                </button>
            </div>
            <?php else: ?>
          <div class="alert alert-danger">Informations non trouvées.</div>

            <?php endif; ?>



            <!-- === Portfolio par catégorie === -->
            <?php if (empty($portfolios)): ?>
                <div class="empty-state">
                    <i class="bi bi-briefcase"></i>
                    <h5>Portfolio vide</h5>
                    <p>Aucun élément actif dans le portfolio.</p>
                </div>
            <?php else: ?>
                <?php foreach ($categorie_labels as $cat => $info): ?>
                    <?php if (!empty($grouped[$cat])): ?>
                        <h5 class="section-title2">
                            <i class="bi <?php echo $info['icon']; ?>"></i>
                            <?php echo $info['label']; ?>
                            <span class="badge-online ms-2"><?php echo count($grouped[$cat]); ?></span>
                        </h5>
                        <?php foreach ($grouped[$cat] as $item): ?>
                            <div class="portfolio-item">
                                <h6 class="portfolio-title"><?php echo htmlspecialchars($item['titre']); ?></h6>
                                <div class="portfolio-meta">
                                    <?php if (!empty($item['annee'])): ?>
                                        <span><i class="bi bi-calendar3"></i> <?php echo htmlspecialchars($item['annee']); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($item['societe'])): ?>
                                        <span class="mx-2">•</span>
                                        <span><i class="bi bi-building"></i> <?php echo htmlspecialchars($item['societe']); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($item['date'])): ?>
                                        <span class="mx-2">•</span>
                                        <span><i class="bi bi-clock"></i> <?php echo date('d/m/Y', strtotime($item['date'])); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="portfolio-meta">
                                    <span class="badge-niveau badge-<?php echo $niveau_colors[$item['niveau']]; ?>">
                                        <?php echo $item['niveau']; ?>
                                    </span>
                                    <span class="badge badge-<?php echo $etat_colors[$item['etat']]; ?> ms-2">
                                        <?php echo $item['etat']; ?>
                                    </span>
                                    <?php if (!empty($item['observation'])): ?>
                                        <span class="ms-2 text-muted">— <?php echo htmlspecialchars($item['observation']); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endforeach; ?>

                <!-- === Pagination === -->
                <?php if ($total_pages > 1): ?>
                    <nav class="mt-4">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?user_id=<?php echo urlencode($user_id); ?>&page=<?php echo $page - 1; ?>">Précédent</a>
                            </li>
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?user_id=<?php echo urlencode($user_id); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?user_id=<?php echo urlencode($user_id); ?>&page=<?php echo $page + 1; ?>">Suivant</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>

        </div>
    </main>

    <!-- Auto-refresh 30s -->
    <script>
        setTimeout(() => location.reload(), 30000);
    </script>
</body>
</html>