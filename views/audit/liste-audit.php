<?php
//session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Search Audit
        if (isset($_POST['search_action'])) {
            $search = $_POST['search'] ?? '';
            $date_debut = $_POST['date_debut'] ?? '';
            $date_fin = $_POST['date_fin'] ?? '';
            $module = $_POST['module'] ?? '';
            $etat_audit = $_POST['etat_audit'] ?? '';
            $page = $_POST['page'] ?? 1;
        }

        // Pagination
        if (isset($_POST['page_action'])) {
            $page = $_POST['page'] ?? 1;
            $search = $_POST['search'] ?? '';
            $date_debut = $_POST['date_debut'] ?? '';
            $date_fin = $_POST['date_fin'] ?? '';
            $module = $_POST['module'] ?? '';
            $etat_audit = $_POST['etat_audit'] ?? '';
        }

        // Export to CSV
        if (isset($_POST['export_action'])) {
            exportAuditsToCSV($con);
            exit;
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Function to export audits to CSV
function exportAuditsToCSV($con) {
    // Get search parameters
    $search = $_POST['search'] ?? '';
    $date_debut = $_POST['date_debut'] ?? '';
    $date_fin = $_POST['date_fin'] ?? '';
    $module = $_POST['module'] ?? '';
    $etat_audit = $_POST['etat_audit'] ?? '';
    
    // Build query
    list($where, $params) = buildAuditQuery($search, $date_debut, $date_fin, $module, $etat_audit);
    
    // Fetch all audits for export
    $query = "SELECT a.*, u.nom_prenom 
              FROM audits a 
              LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id 
              $where 
              ORDER BY a.date_action DESC";
    $stmt = $con->prepare($query);
    $stmt->execute($params);
    $audits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=audits_' . date('Y-m-d_H-i-s') . '.csv');
    
    // Create output stream
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8
    fputs($output, $bom = (chr(0xEF) . chr(0xBB) . chr(0xBF)));
    
    // CSV header
    fputcsv($output, [
        'ID Audit',
        'Utilisateur',
        'Action',
        'Module',
        'Détails',
        'Date Action',
        'État Audit'
    ], ';');
    
    // CSV data
    foreach ($audits as $audit) {
        fputcsv($output, [
            $audit['id_audit'],
            $audit['nom_prenom'] ?? $audit['utilisateur_id'],
            $audit['action'],
            $audit['module'],
            $audit['details'],
            $audit['date_action'],
            $audit['etat_audit']
        ], ';');
    }
    
    fclose($output);
    exit;
}

// Function to build audit query
function buildAuditQuery($search, $date_debut, $date_fin, $module, $etat_audit) {
    $where = 'WHERE 1=1';
    $params = [];
    
    if (!empty($search)) {
        $where .= ' AND (a.action LIKE ? OR a.module LIKE ? OR a.details LIKE ? OR u.nom_prenom LIKE ?)';
        $searchTerm = "%$search%";
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    }
    
    if (!empty($date_debut)) {
        $where .= ' AND DATE(a.date_action) >= ?';
        $params[] = $date_debut;
    }
    
    if (!empty($date_fin)) {
        $where .= ' AND DATE(a.date_action) <= ?';
        $params[] = $date_fin;
    }
    
    if (!empty($module) && $module !== 'all') {
        $where .= ' AND a.module = ?';
        $params[] = $module;
    }
    
    if (!empty($etat_audit) && $etat_audit !== 'all') {
        $where .= ' AND a.etat_audit = ?';
        $params[] = $etat_audit;
    }
    
    return [$where, $params];
}

// Get unique modules for filter
$stmt = $con->prepare('SELECT DISTINCT module FROM audits WHERE module IS NOT NULL ORDER BY module');
$stmt->execute();
$modules = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Get unique states for filter
$stmt = $con->prepare('SELECT DISTINCT etat_audit FROM audits WHERE etat_audit IS NOT NULL ORDER BY etat_audit');
$stmt->execute();
$etats_audit = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Search parameters
$search = $_POST['search'] ?? '';
$date_debut = $_POST['date_debut'] ?? '';
$date_fin = $_POST['date_fin'] ?? '';
$module = $_POST['module'] ?? '';
$etat_audit = $_POST['etat_audit'] ?? '';

// Pagination parameters
$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$limit = 15; // Number of records per page
$offset = ($page - 1) * $limit;

// Build query for audits with search and pagination
list($where, $params) = buildAuditQuery($search, $date_debut, $date_fin, $module, $etat_audit);

// Get total count for pagination
$countStmt = $con->prepare("SELECT COUNT(*) FROM audits a LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id $where");
$countStmt->execute($params);
$totalAudits = $countStmt->fetchColumn();
$totalPages = ceil($totalAudits / $limit);

// Fetch audits with pagination
$query = "SELECT a.*, u.nom_prenom 
          FROM audits a 
          LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id 
          $where 
          ORDER BY a.date_action DESC 
          LIMIT $limit OFFSET $offset";
$stmt = $con->prepare($query);
$stmt->execute($params);
$audits = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Journal des audits</title>
    <!-- Bootstrap 5 CSS -->
    <?php include 'config/content.php'; ?>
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

        .github-btn-info {
            background-color: #0366d6;
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn-info:hover {
            background-color: #0256b9;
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

        .badge-secondary {
            background-color: var(--light-text-secondary);
        }

        .badge-primary {
            background-color: var(--light-blue);
        }

        .badge-warning {
            background-color: #d4a72c;
        }

        .badge-info {
            background-color: #0366d6;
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

        .audit-details {
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .audit-details:hover {
            white-space: normal;
            overflow: visible;
            background: var(--light-hover);
            padding: 4px;
            border-radius: 4px;
            position: relative;
            z-index: 10;
        }

        .datetime-cell {
            min-width: 140px;
        }

        .action-cell {
            min-width: 120px;
        }

        .module-cell {
            min-width: 100px;
        }

        .stats-card {
            text-align: center;
            padding: 15px;
        }

        .stats-number {
            font-size: 24px;
            font-weight: bold;
            color: var(--light-blue);
        }

        .stats-label {
            font-size: 12px;
            color: var(--light-text-secondary);
            text-transform: uppercase;
        }

        @media (max-width: 991.98px) {
            .github-main {
                margin-left: 0;
            }
            .github-card {
                width: 100%;
                max-width: 100%;
            }
            .audit-details:hover {
                position: static;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
        }
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Journal des audits</h4>
                <div>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="date_debut" value="<?php echo htmlspecialchars($date_debut); ?>">
                        <input type="hidden" name="date_fin" value="<?php echo htmlspecialchars($date_fin); ?>">
                        <input type="hidden" name="module" value="<?php echo htmlspecialchars($module); ?>">
                        <input type="hidden" name="etat_audit" value="<?php echo htmlspecialchars($etat_audit); ?>">
                        <button type="submit" name="export_action" class="btn github-btn-info">
                            <i class="bi bi-download me-1"></i> Exporter CSV
                        </button>
                    </form>
                </div>
            </div>

            <?php if (isset($message)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Stats Section -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="github-card stats-card">
                        <div class="stats-number"><?php echo $totalAudits; ?></div>
                        <div class="stats-label">Total audits</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="github-card stats-card">
                        <div class="stats-number">
                            <?php 
                            $stmt = $con->prepare("SELECT COUNT(*) FROM audits WHERE etat_audit = 'Succès'");
                            $stmt->execute();
                            echo $stmt->fetchColumn();
                            ?>
                        </div>
                        <div class="stats-label">Succès</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="github-card stats-card">
                        <div class="stats-number">
                            <?php 
                            $stmt = $con->prepare("SELECT COUNT(*) FROM audits WHERE etat_audit = 'Erreur'");
                            $stmt->execute();
                            echo $stmt->fetchColumn();
                            ?>
                        </div>
                        <div class="stats-label">Erreurs</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="github-card stats-card">
                        <div class="stats-number">
                            <?php 
                            $stmt = $con->prepare("SELECT COUNT(DISTINCT module) FROM audits WHERE module IS NOT NULL");
                            $stmt->execute();
                            echo $stmt->fetchColumn();
                            ?>
                        </div>
                        <div class="stats-label">Modules</div>
                    </div>
                </div>
            </div>

            <!-- Search Section -->
            <div class="github-card mb-4">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <div class="input-group">
                                <input type="text" class="form-control" name="search" placeholder="Rechercher par action, module, détails ou utilisateur..." value="<?php echo htmlspecialchars($search); ?>">
                                <button class="btn github-btn-outline" type="submit" name="search_action">
                                    <i class="bi bi-search"></i> Rechercher
                                </button>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <label class="form-label">Date début</label>
                            <input type="date" class="form-control" name="date_debut" value="<?php echo htmlspecialchars($date_debut); ?>">
                        </div>
                        
                        <div class="col-md-3">
                            <label class="form-label">Date fin</label>
                            <input type="date" class="form-control" name="date_fin" value="<?php echo htmlspecialchars($date_fin); ?>">
                        </div>
                        
                        <div class="col-md-3">
                            <label class="form-label">Module</label>
                            <select class="form-control" name="module">
                                <option value="all">Tous les modules</option>
                                <?php foreach ($modules as $mod): ?>
                                    <option value="<?php echo htmlspecialchars($mod); ?>" <?php echo $module === $mod ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($mod); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label class="form-label">État</label>
                            <select class="form-control" name="etat_audit">
                                <option value="all">Tous les états</option>
                                <?php foreach ($etats_audit as $etat): ?>
                                    <option value="<?php echo htmlspecialchars($etat); ?>" <?php echo $etat_audit === $etat ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($etat); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-12 text-end">
                            <span class="text-muted"><?php echo $totalAudits; ?> audit(s) trouvé(s)</span>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Audits Table -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Utilisateur</th>
                                <th class="action-cell">Action</th>
                                <th class="module-cell">Module</th>
                                <th>Détails</th>
                                <th class="datetime-cell">Date/Heure</th>
                                <th>État</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($audits)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        <i class="bi bi-clipboard-check display-4 d-block mb-2"></i>
                                        Aucun audit trouvé
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($audits as $audit): ?>
                                    <tr>
                                        <td>
                                            <small class="text-muted">#<?php echo $audit['id_audit']; ?></small>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($audit['nom_prenom'] ?? $audit['utilisateur_id']); ?></strong>
                                        </td>
                                        <td class="action-cell">
                                            <span class="badge badge-info"><?php echo htmlspecialchars($audit['action']); ?></span>
                                        </td>
                                        <td class="module-cell">
                                            <span class="badge badge-primary"><?php echo htmlspecialchars($audit['module']); ?></span>
                                        </td>
                                        <td>
                                            <div class="audit-details" title="<?php echo htmlspecialchars($audit['details']); ?>">
                                                <?php echo htmlspecialchars($audit['details']); ?>
                                            </div>
                                        </td>
                                        <td class="datetime-cell">
                                            <small>
                                                <?php echo date('d/m/Y', strtotime($audit['date_action'])); ?><br>
                                                <?php echo date('H:i:s', strtotime($audit['date_action'])); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <span class="badge <?php 
                                                echo $audit['etat_audit'] === 'Succès' ? 'badge-success' : 
                                                    ($audit['etat_audit'] === 'Erreur' ? 'badge-danger' : 'badge-warning'); 
                                            ?>">
                                                <?php echo htmlspecialchars($audit['etat_audit']); ?>
                                            </span>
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

            <!-- Précédent -->
            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                <form method="POST" class="d-inline">
                    <input type="hidden" name="page" value="<?php echo $page - 1; ?>">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                    <input type="hidden" name="date_debut" value="<?php echo htmlspecialchars($date_debut); ?>">
                    <input type="hidden" name="date_fin" value="<?php echo htmlspecialchars($date_fin); ?>">
                    <input type="hidden" name="module" value="<?php echo htmlspecialchars($module); ?>">
                    <input type="hidden" name="etat_audit" value="<?php echo htmlspecialchars($etat_audit); ?>">
                    <input type="hidden" name="page_action" value="1">
                    <button type="submit" class="page-link" <?php echo $page <= 1 ? 'disabled' : ''; ?>>
                        Précédente
                    </button>
                </form>
            </li>

            <?php
            // Affichage intelligent des numéros de page
            $start = max(1, $page - 2);
            $end   = min($totalPages, $page + 2);

            // Toujours afficher la première page
            if ($start > 1) {
                echo '<li class="page-item"><form method="POST" class="d-inline">';
                echo '<input type="hidden" name="page" value="1">';
                echo '<input type="hidden" name="search" value="'.htmlspecialchars($search).'">';
                echo '<input type="hidden" name="date_debut" value="'.htmlspecialchars($date_debut).'">';
                echo '<input type="hidden" name="date_fin" value="'.htmlspecialchars($date_fin).'">';
                echo '<input type="hidden" name="module" value="'.htmlspecialchars($module).'">';
                echo '<input type="hidden" name="etat_audit" value="'.htmlspecialchars($etat_audit).'">';
                echo '<input type="hidden" name="page_action" value="1">';
                echo '<button type="submit" class="page-link">1</button></form></li>';

                if ($start > 2) {
                    echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                }
            }

            // Pages centrales
            for ($i = $start; $i <= $end; $i++) {
                $active = ($i == $page) ? 'active' : '';
                echo '<li class="page-item '.$active.'"><form method="POST" class="d-inline">';
                echo '<input type="hidden" name="page" value="'.$i.'">';
                echo '<input type="hidden" name="search" value="'.htmlspecialchars($search).'">';
                echo '<input type="hidden" name="date_debut" value="'.htmlspecialchars($date_debut).'">';
                echo '<input type="hidden" name="date_fin" value="'.htmlspecialchars($date_fin).'">';
                echo '<input type="hidden" name="module" value="'.htmlspecialchars($module).'">';
                echo '<input type="hidden" name="etat_audit" value="'.htmlspecialchars($etat_audit).'">';
                echo '<input type="hidden" name="page_action" value="1">';
                echo '<button type="submit" class="page-link">'.$i.'</button></form></li>';
            }

            // Afficher la dernière page si nécessaire
            if ($end < $totalPages) {
                if ($end < $totalPages - 1) {
                    echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                }

                echo '<li class="page-item"><form method="POST" class="d-inline">';
                echo '<input type="hidden" name="page" value="'.$totalPages.'">';
                echo '<input type="hidden" name="search" value="'.htmlspecialchars($search).'">';
                echo '<input type="hidden" name="date_debut" value="'.htmlspecialchars($date_debut).'">';
                echo '<input type="hidden" name="date_fin" value="'.htmlspecialchars($date_fin).'">';
                echo '<input type="hidden" name="module" value="'.htmlspecialchars($module).'">';
                echo '<input type="hidden" name="etat_audit" value="'.htmlspecialchars($etat_audit).'">';
                echo '<input type="hidden" name="page_action" value="1">';
                echo '<button type="submit" class="page-link">'.$totalPages.'</button></form></li>';
            }
            ?>

            <!-- Suivant -->
            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                <form method="POST" class="d-inline">
                    <input type="hidden" name="page" value="<?php echo $page + 1; ?>">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                    <input type="hidden" name="date_debut" value="<?php echo htmlspecialchars($date_debut); ?>">
                    <input type="hidden" name="date_fin" value="<?php echo htmlspecialchars($date_fin); ?>">
                    <input type="hidden" name="module" value="<?php echo htmlspecialchars($module); ?>">
                    <input type="hidden" name="etat_audit" value="<?php echo htmlspecialchars($etat_audit); ?>">
                    <input type="hidden" name="page_action" value="1">
                    <button type="submit" class="page-link" <?php echo $page >= $totalPages ? 'disabled' : ''; ?>>
                        Suivante
                    </button>
                </form>
            </li>

        </ul>
    </nav>

    <div class="text-center text-muted mt-3">
        Page <strong><?php echo $page; ?></strong> sur <strong><?php echo $totalPages; ?></strong>
        — <?php echo number_format($totalAudits); ?> audit(s) au total
    </div>
</div>
<?php endif; ?>
            </div>
        </div>
    </main>
    
    <script>
        // Auto-set date range to last 30 days if no dates selected
        document.addEventListener('DOMContentLoaded', function() {
            const dateDebut = document.querySelector('input[name="date_debut"]');
            const dateFin = document.querySelector('input[name="date_fin"]');
            
            if (!dateDebut.value && !dateFin.value) {
                const today = new Date();
                const lastMonth = new Date();
                lastMonth.setDate(today.getDate() - 30);
                
                dateFin.value = today.toISOString().split('T')[0];
                dateDebut.value = lastMonth.toISOString().split('T')[0];
            }
        });

        // Validate date range
        document.querySelector('form')?.addEventListener('submit', function(e) {
            const dateDebut = document.querySelector('input[name="date_debut"]').value;
            const dateFin = document.querySelector('input[name="date_fin"]').value;
            
            if (dateDebut && dateFin && dateDebut > dateFin) {
                e.preventDefault();
                alert('La date de début ne peut pas être après la date de fin.');
            }
        });

        // Auto-submit form when filter changes
        document.querySelectorAll('select[name="module"], select[name="etat_audit"]').forEach(select => {
            select.addEventListener('change', function() {
                this.form.submit();
            });
        });
    </script>
</body>
</html>