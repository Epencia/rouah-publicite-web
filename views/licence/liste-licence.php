<?php
//session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add or Update Licence
        if (isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
            $code_licence = $_POST['code_licence'] ?? uniqid('LIC_');
            $formule = htmlspecialchars($_POST['formule']);
            $prix_licence = htmlspecialchars($_POST['prix_licence'] ?? '0');
            $date_preavis = htmlspecialchars($_POST['date_preavis']);
            $date_debut = htmlspecialchars($_POST['date_debut']);
            $date_fin = htmlspecialchars($_POST['date_fin']);
            $duree = htmlspecialchars($_POST['duree']);
            $utilisateur_id = $_SESSION['utilisateur_id'];
            $etat_licence = htmlspecialchars($_POST['etat_licence']);

            // Calculate duration if not provided
            if (empty($duree) && !empty($date_debut) && !empty($date_fin)) {
                $start = new DateTime($date_debut);
                $end = new DateTime($date_fin);
                $interval = $start->diff($end);
                $duree = $interval->format('%m mois %d jours');
            }

            // Validate inputs
            if (empty($formule) || empty($date_debut) || empty($date_fin) || empty($etat_licence)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }

            if (!empty($prix_licence) && !is_numeric($prix_licence)) {
                throw new Exception('Le prix doit être un nombre.');
            }

            // Check date consistency
            if (!empty($date_debut) && !empty($date_fin) && $date_debut > $date_fin) {
                throw new Exception('La date de début ne peut pas être après la date de fin.');
            }

            // Check for unique code_licence
            $stmt = $con->prepare('SELECT COUNT(*) FROM licences WHERE code_licence = ? AND code_licence != ?');
            $stmt->execute([$code_licence, $code_licence]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Code licence déjà utilisé.');
            }

            if ($_POST['action'] === 'add') {
                // Insert new licence
                $stmt = $con->prepare('INSERT INTO licences (code_licence, formule, prix_licence, date_preavis, date_debut, date_fin, duree, utilisateur_id, etat_licence) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$code_licence, $formule, $prix_licence, $date_preavis, $date_debut, $date_fin, $duree, $utilisateur_id, $etat_licence]);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout licence', 'Licences', "Licence ajoutée: $code_licence", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Licence ajoutée avec succès.';
            } else {
                // Update existing licence
                $stmt = $con->prepare('UPDATE licences SET formule = ?, prix_licence = ?, date_preavis = ?, date_debut = ?, date_fin = ?, duree = ?, utilisateur_id = ?, etat_licence = ? WHERE code_licence = ?');
                $stmt->execute([$formule, $prix_licence, $date_preavis, $date_debut, $date_fin, $duree, $utilisateur_id, $etat_licence, $code_licence]);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Modification licence', 'Licences', "Licence modifiée: $code_licence", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Licence modifiée avec succès.';
            }
        }

        // Delete Licence
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $code_licence = $_POST['code_licence'];
            $stmt = $con->prepare('DELETE FROM licences WHERE code_licence = ?');
            $stmt->execute([$code_licence]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression licence', 'Licences', "Licence supprimée: $code_licence", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Licence supprimée avec succès.';
        }

        // Search Licence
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

// Fetch licence data for editing
$edit_licence = null;
if (isset($_POST['edit_licence_code'])) {
    $stmt = $con->prepare('SELECT * FROM licences WHERE code_licence = ?');
    $stmt->execute([$_POST['edit_licence_code']]);
    $edit_licence = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Pagination parameters
$search = $_POST['search'] ?? '';
$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$limit = 10; // Number of records per page
$offset = ($page - 1) * $limit;

// Build query for licences with search and pagination
$where = '';
$params = [];
if (!empty($search)) {
    $where = 'WHERE l.code_licence LIKE ? OR l.formule LIKE ? OR l.etat_licence LIKE ? OR u.nom_prenom LIKE ?';
    $searchTerm = "%$search%";
    $params = array_fill(0, 4, $searchTerm);
}

// Get total count for pagination
$countStmt = $con->prepare("SELECT COUNT(*) FROM licences l LEFT JOIN utilisateurs u ON l.utilisateur_id = u.utilisateur_id $where");
$countStmt->execute($params);
$totalLicences = $countStmt->fetchColumn();
$totalPages = ceil($totalLicences / $limit);

// Fetch licences with pagination
$query = "SELECT l.*, u.nom_prenom 
          FROM licences l 
          LEFT JOIN utilisateurs u ON l.utilisateur_id = u.utilisateur_id 
          $where 
          ORDER BY l.date_debut DESC, l.date_fin DESC 
          LIMIT $limit OFFSET $offset";
$stmt = $con->prepare($query);
$stmt->execute($params);
$licences = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Liste des licences</title>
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

        .badge-secondary {
            background-color: var(--light-text-secondary);
        }

        .badge-primary {
            background-color: var(--light-blue);
        }

        .badge-warning {
            background-color: #d4a72c;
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

        .price-tag {
            font-weight: bold;
            color: var(--light-green);
        }

        .date-badge {
            font-size: 11px;
            padding: 4px 8px;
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
                <h4 class="mb-0">Liste des licences</h4>
                <div>
                    <button class="github-btn" data-bs-toggle="modal" data-bs-target="#licenceModal">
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

            <!-- Search Section -->
            <div class="github-card mb-4">
                <form method="POST" class="row align-items-center">
                    <div class="col-md-12">
                        <div class="input-group">
                            <input type="text" class="form-control" name="search" placeholder="Rechercher par code, formule, état ou utilisateur..." value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn github-btn-outline" type="submit" name="search_action">
                                <i class="bi bi-search"></i> Rechercher
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4 text-end">
                        <span class="text-muted"><?php echo $totalLicences; ?> licence(s) trouvée(s)</span>
                    </div>
                </form>
            </div>

            <!-- Licences Table -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Code Licence</th>
                                <th>Formule</th>
                                <th>Prix</th>
                                <th>Date Préavis</th>
                                <th>Date Début</th>
                                <th>Date Fin</th>
                                <th>Durée</th>
                                <th>Créé par</th>
                                <th>État</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($licences)): ?>
                                <tr>
                                    <td colspan="10" class="text-center text-muted py-4">
                                        <i class="bi bi-key display-4 d-block mb-2"></i>
                                        Aucune licence trouvée
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($licences as $licence): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($licence['code_licence']); ?></strong></td>
                                        <td>
                                            <span class="badge badge-primary"><?php echo htmlspecialchars($licence['formule']); ?></span>
                                        </td>
                                        <td>
                                            <span class="price-tag"><?php echo htmlspecialchars($licence['prix_licence']); ?></span>
                                        </td>
                                        <td>
                                            <?php if ($licence['date_preavis']): ?>
                                                <span class="badge badge-warning date-badge">
                                                    <?php echo date('d/m/Y', strtotime($licence['date_preavis'])); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-primary date-badge">
                                                <?php echo date('d/m/Y', strtotime($licence['date_debut'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge badge-secondary date-badge">
                                                <?php echo date('d/m/Y', strtotime($licence['date_fin'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small><?php echo htmlspecialchars($licence['duree']); ?></small>
                                        </td>
                                        <td>
                                            <small><?php echo htmlspecialchars($licence['nom_prenom'] ?? 'N/A'); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge <?php 
                                                echo $licence['etat_licence'] === 'Active' ? 'badge-success' : 
                                                    ($licence['etat_licence'] === 'Expirée' ? 'badge-danger' : 'badge-warning'); 
                                            ?>">
                                                <?php echo htmlspecialchars($licence['etat_licence']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="edit_licence_code" value="<?php echo $licence['code_licence']; ?>">
                                                    <button type="submit" class="btn github-btn-warning">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                </form>
                                                <button type="button" class="btn github-btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" data-licence-code="<?php echo $licence['code_licence']; ?>" data-licence-formule="<?php echo htmlspecialchars($licence['formule']); ?>">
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
                        (<?php echo $totalLicences; ?> licence(s) au total)
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Add/Edit Licence Modal -->
    <div class="modal fade" id="licenceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $edit_licence ? 'Modifier Licence' : 'Ajouter Licence'; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?php echo $edit_licence ? 'edit' : 'add'; ?>">
                        <input type="hidden" name="code_licence" value="<?php echo $edit_licence['code_licence'] ?? ''; ?>">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="code_licence" class="form-label">Code Licence</label>
                                    <input type="text" class="form-control" id="code_licence" name="code_licence" value="<?php echo $edit_licence['code_licence'] ?? ''; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="formule" class="form-label">Formule <span class="text-danger">*</span></label>
                                    <select class="form-control" id="formule" name="formule" required>
                                        <option value="">Sélectionnez une formule</option>
                                        <option value="Basique" <?php echo ($edit_licence['formule'] ?? '') === 'Basique' ? 'selected' : ''; ?>>Basique</option>
                                        <option value="Standard" <?php echo ($edit_licence['formule'] ?? '') === 'Standard' ? 'selected' : ''; ?>>Standard</option>
                                        <option value="Premium" <?php echo ($edit_licence['formule'] ?? '') === 'Premium' ? 'selected' : ''; ?>>Premium</option>
                                        <option value="Entreprise" <?php echo ($edit_licence['formule'] ?? '') === 'Entreprise' ? 'selected' : ''; ?>>Entreprise</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="prix_licence" class="form-label">Prix</label>
                                    <input type="number" class="form-control" id="prix_licence" name="prix_licence" step="0.01" min="0" value="<?php echo $edit_licence['prix_licence'] ?? '0'; ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="date_preavis" class="form-label">Date Préavis</label>
                                    <input type="date" class="form-control" id="date_preavis" name="date_preavis" value="<?php echo $edit_licence['date_preavis'] ?? ''; ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="date_debut" class="form-label">Date Début <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="date_debut" name="date_debut" value="<?php echo $edit_licence['date_debut'] ?? date('Y-m-d'); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="date_fin" class="form-label">Date Fin <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="date_fin" name="date_fin" value="<?php echo $edit_licence['date_fin'] ?? ''; ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="duree" class="form-label">Durée</label>
                                    <input type="text" class="form-control" id="duree" name="duree" placeholder="Ex: 6 mois" value="<?php echo $edit_licence['duree'] ?? ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="etat_licence" class="form-label">État <span class="text-danger">*</span></label>
                                    <select class="form-control" id="etat_licence" name="etat_licence" required>
                                        <option value="Actif" <?php echo ($edit_licence['etat_licence'] ?? '') === 'Actif' ? 'selected' : ''; ?>>Actif</option>
                                        <option value="Inactif" <?php echo ($edit_licence['etat_licence'] ?? '') === 'Inactif' ? 'selected' : ''; ?>>Inactif</option>
                                        <option value="Expirée" <?php echo ($edit_licence['etat_licence'] ?? '') === 'Expirée' ? 'selected' : ''; ?>>Expirée</option>
                                        <option value="En attente" <?php echo ($edit_licence['etat_licence'] ?? '') === 'En attente' ? 'selected' : ''; ?>>En attente</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn github-btn-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn"><?php echo $edit_licence ? 'Modifier' : 'Ajouter'; ?></button>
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
                        <input type="hidden" name="code_licence" id="deleteLicenceCode">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <p>Êtes-vous sûr de vouloir supprimer la licence <strong id="deleteLicenceFormule"></strong> ?</p>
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
        <?php if (isset($edit_licence)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                var modal = new bootstrap.Modal(document.getElementById('licenceModal'));
                modal.show();
            });
        <?php endif; ?>

        // Handle delete modal
        var deleteModal = document.getElementById('deleteModal');
        deleteModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var licenceCode = button.getAttribute('data-licence-code');
            var licenceFormule = button.getAttribute('data-licence-formule');
            
            document.getElementById('deleteLicenceCode').value = licenceCode;
            document.getElementById('deleteLicenceFormule').textContent = licenceFormule;
        });

        // Clear form when closing modal (for new entries)
        var licenceModal = document.getElementById('licenceModal');
        licenceModal.addEventListener('hidden.bs.modal', function () {
            // Reset the form if it was for adding new licence
            if (!<?php echo isset($edit_licence) ? 'true' : 'false'; ?>) {
                document.querySelector('#licenceModal form').reset();
            }
        });

        // Calculate duration automatically when dates change
        document.getElementById('date_debut')?.addEventListener('change', calculateDuree);
        document.getElementById('date_fin')?.addEventListener('change', calculateDuree);

        function calculateDuree() {
            const dateDebut = document.getElementById('date_debut').value;
            const dateFin = document.getElementById('date_fin').value;
            
            if (dateDebut && dateFin) {
                const start = new Date(dateDebut);
                const end = new Date(dateFin);
                
                if (start <= end) {
                    const diffTime = Math.abs(end - start);
                    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                    const months = Math.floor(diffDays / 30);
                    const days = diffDays % 30;
                    
                    let duree = '';
                    if (months > 0) {
                        duree += `${months} mois`;
                    }
                    if (days > 0) {
                        duree += ` ${days} jours`;
                    }
                    
                    document.getElementById('duree').value = duree.trim();
                }
            }
        }

        // Validate date consistency
        document.querySelector('#licenceModal form')?.addEventListener('submit', function(e) {
            const dateDebut = document.getElementById('date_debut').value;
            const dateFin = document.getElementById('date_fin').value;
            
            if (dateDebut && dateFin && dateDebut > dateFin) {
                e.preventDefault();
                alert('La date de début ne peut pas être après la date de fin.');
            }
        });
    </script>
</body>
</html>