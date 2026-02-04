<?php
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add or Update Portfolio
        if (isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
            $code = $_POST['code'] ?? uniqid('PORT_');
            $matricule = htmlspecialchars($_POST['matricule']);
            $titre = htmlspecialchars($_POST['titre']);
            $categorie = $_POST['categorie'];
            $niveau = $_POST['niveau'];
            $annee = !empty($_POST['annee']) ? htmlspecialchars($_POST['annee']) : null;
            $observation = !empty($_POST['observation']) ? htmlspecialchars($_POST['observation']) : null;
            $date = !empty($_POST['date']) ? $_POST['date'] : null;
            $societe = !empty($_POST['societe']) ? htmlspecialchars($_POST['societe']) : null;
            $utilisateur_id = $_SESSION['utilisateur_id'];
            $etat = $_POST['etat'] ?? 'Actif';

            // Validate inputs
            if (empty($matricule) || empty($titre) || empty($categorie) || empty($niveau)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }

            // Check for unique code
            $stmt = $con->prepare('SELECT COUNT(*) FROM portfolio WHERE code = ? AND code != ?');
            $stmt->execute([$code, $code]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Code portfolio déjà utilisé.');
            }

            if ($_POST['action'] === 'add') {
                // Insert new portfolio
                $stmt = $con->prepare('INSERT INTO portfolio (code, matricule, titre, categorie, niveau, annee, observation, date, societe, utilisateur_id, etat) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$code, $matricule, $titre, $categorie, $niveau, $annee, $observation, $date, $societe, $utilisateur_id, $etat]);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout portfolio', 'Portfolio', "Portfolio ajouté: $code", date('Y-m-d H:i:s'), 'Succès']);

                $message = 'Portfolio ajouté avec succès.';
            } else {
                // Update existing portfolio
                $stmt = $con->prepare('UPDATE portfolio SET matricule = ?, titre = ?, categorie = ?, niveau = ?, annee = ?, observation = ?, date = ?, societe = ?, utilisateur_id = ?, etat = ? WHERE code = ?');
                $stmt->execute([$matricule, $titre, $categorie, $niveau, $annee, $observation, $date, $societe, $utilisateur_id, $etat, $code]);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Modification portfolio', 'Portfolio', "Portfolio modifié: $code", date('Y-m-d H:i:s'), 'Succès']);

                $message = 'Portfolio modifié avec succès.';
            }
        }

        // Delete Portfolio
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $code = $_POST['code'];
            $stmt = $con->prepare('DELETE FROM portfolio WHERE code = ?');
            $stmt->execute([$code]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression portfolio', 'Portfolio', "Portfolio supprimé: $code", date('Y-m-d H:i:s'), 'Succès']);

            $message = 'Portfolio supprimé avec succès.';
        }

        // Search & Pagination
        if (isset($_POST['search_action']) || isset($_POST['page_action'])) {
            $search = $_POST['search'] ?? '';
            $page = $_POST['page'] ?? 1;
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch portfolio for editing
$edit_portfolio = null;
if (isset($_POST['edit_portfolio_code'])) {
    $stmt = $con->prepare('SELECT * FROM portfolio WHERE code = ?');
    $stmt->execute([$_POST['edit_portfolio_code']]);
    $edit_portfolio = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Pagination parameters
$search = $_POST['search'] ?? '';
$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build query with search
$where = '';
$params = [];
if (!empty($search)) {
    $where = 'WHERE p.code LIKE ? OR p.matricule LIKE ? OR p.titre LIKE ? OR p.categorie LIKE ? OR p.niveau LIKE ? OR p.etat LIKE ? OR u.nom_prenom LIKE ?';
    $searchTerm = "%$search%";
    $params = array_fill(0, 7, $searchTerm);
}

// Get total count
$countStmt = $con->prepare("SELECT COUNT(*) FROM portfolio p LEFT JOIN utilisateurs u ON p.utilisateur_id = u.utilisateur_id $where");
$countStmt->execute($params);
$totalPortfolios = $countStmt->fetchColumn();
$totalPages = ceil($totalPortfolios / $limit);

// Fetch portfolios
$query = "SELECT p.*, u.nom_prenom
          FROM portfolio p
          LEFT JOIN utilisateurs u ON p.utilisateur_id = u.utilisateur_id
          $where
          ORDER BY p.date DESC, p.annee DESC
          LIMIT $limit OFFSET $offset";
$stmt = $con->prepare($query);
$stmt->execute($params);
$portfolios = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Liste des Portfolios</title>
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
        .github-btn {
            background-color: var(--light-green);
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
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
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 500;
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
        }
        .github-btn-danger:hover {
            background-color: #dc3545;
        }
        .github-btn-warning {
            background-color: #d4a72c;
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 500;
        }
        .github-btn-warning:hover {
            background-color: #e0b429;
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
        .badge-success { background-color: var(--light-green); }
        .badge-danger { background-color: #cf222e; }
        .badge-warning { background-color: #d4a72c; }
        .badge-info { background-color: #0366d6; }
        .badge-secondary { background-color: var(--light-text-secondary); }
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
        }
        .page-item.active .page-link {
            background-color: var(--light-green);
            border-color: var(--light-green);
        }
        .date-badge {
            font-size: 11px;
            padding: 4px 8px;
        }
        @media (max-width: 991.98px) {
            .github-main { margin-left: 0; }
        }
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Liste des Portfolios</h4>
                <div>
                    <button class="github-btn" data-bs-toggle="modal" data-bs-target="#portfolioModal">
                        Ajouter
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
                            <input type="text" class="form-control" name="search" placeholder="Rechercher par code, matricule, titre, catégorie, niveau, état ou utilisateur..." value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn github-btn-outline" type="submit" name="search_action">
                                Rechercher
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4 text-end mt-2">
                        <span class="text-muted"><?php echo $totalPortfolios; ?> portfolio(s) trouvé(s)</span>
                    </div>
                </form>
            </div>

            <!-- Portfolio Table -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Matricule</th>
                                <th>Titre</th>
                                <th>Catégorie</th>
                                <th>Niveau</th>
                                <th>Année</th>
                                <th>Date</th>
                                <th>Société</th>
                                <th>État</th>
                                <th>Créé par</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($portfolios)): ?>
                                <tr>
                                    <td colspan="11" class="text-center text-muted py-4">
                                        Aucune entrée trouvée
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($portfolios as $p): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($p['code']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($p['matricule']); ?></td>
                                        <td><?php echo htmlspecialchars($p['titre']); ?></td>
                                        <td>
                                            <span class="badge badge-info"><?php echo htmlspecialchars($p['categorie']); ?></span>
                                        </td>
                                        <td>
                                            <span class="badge <?php
                                                echo $p['niveau'] === 'Expert' ? 'badge-success' :
                                                    ($p['niveau'] === 'Intermédiaire' ? 'badge-warning' : 'badge-secondary');
                                            ?>">
                                                <?php echo htmlspecialchars($p['niveau']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($p['annee'] ?? '-'); ?></td>
                                        <td>
                                            <?php if ($p['date']): ?>
                                                <span class="badge badge-primary date-badge">
                                                    <?php echo date('d/m/Y', strtotime($p['date'])); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($p['societe'] ?? '-'); ?></td>
                                        <td>
                                            <span class="badge <?php
                                                echo $p['etat'] === 'Actif' ? 'badge-success' :
                                                    ($p['etat'] === 'Inactif' ? 'badge-danger' : 'badge-warning');
                                            ?>">
                                                <?php echo htmlspecialchars($p['etat']); ?>
                                            </span>
                                        </td>
                                        <td><small><?php echo htmlspecialchars($p['nom_prenom'] ?? 'N/A'); ?></small></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="edit_portfolio_code" value="<?php echo $p['code']; ?>">
                                                    <button type="submit" class="btn github-btn-warning">
                                                        Modifier
                                                    </button>
                                                </form>
                                                <button type="button" class="btn github-btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal"
                                                        data-code="<?php echo $p['code']; ?>" data-titre="<?php echo htmlspecialchars($p['titre']); ?>">
                                                    Supprimer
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
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="page" value="<?php echo $page - 1; ?>">
                                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                    <input type="hidden" name="page_action" value="1">
                                    <button type="submit" class="page-link" <?php echo $page <= 1 ? 'disabled' : ''; ?>>
                                        Précédent
                                    </button>
                                </form>
                            </li>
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
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="page" value="<?php echo $page + 1; ?>">
                                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                    <input type="hidden" name="page_action" value="1">
                                    <button type="submit" class="page-link" <?php echo $page >= $totalPages ? 'disabled' : ''; ?>>
                                        Suivant
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </nav>
                    <div class="text-center text-muted mt-2">
                        Page <?php echo $page; ?> sur <?php echo $totalPages; ?>
                        (<?php echo $totalPortfolios; ?> au total)
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Add/Edit Modal -->
    <div class="modal fade" id="portfolioModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $edit_portfolio ? 'Modifier Portfolio' : 'Ajouter Portfolio'; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?php echo $edit_portfolio ? 'edit' : 'add'; ?>">
                        <input type="hidden" name="code" value="<?php echo $edit_portfolio['code'] ?? ''; ?>">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Matricule <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="matricule" value="<?php echo $edit_portfolio['matricule'] ?? ''; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Titre <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="titre" value="<?php echo $edit_portfolio['titre'] ?? ''; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Catégorie <span class="text-danger">*</span></label>
                                    <select class="form-control" name="categorie" required>
                                        <option value="">Choisir</option>
                                        <option value="Compétences" <?php echo ($edit_portfolio['categorie'] ?? '') === 'Compétences' ? 'selected' : ''; ?>>Compétences</option>
                                        <option value="Activités" <?php echo ($edit_portfolio['categorie'] ?? '') === 'Activités' ? 'selected' : ''; ?>>Activités</option>
                                        <option value="Projets" <?php echo ($edit_portfolio['categorie'] ?? '') === 'Projets' ? 'selected' : ''; ?>>Projets</option>
                                        <option value="Certification" <?php echo ($edit_portfolio['categorie'] ?? '') === 'Certification' ? 'selected' : ''; ?>>Certification</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Niveau <span class="text-danger">*</span></label>
                                    <select class="form-control" name="niveau" required>
                                        <option value="">Choisir</option>
                                        <option value="Débutant" <?php echo ($edit_portfolio['niveau'] ?? '') === 'Débutant' ? 'selected' : ''; ?>>Débutant</option>
                                        <option value="Intermédiaire" <?php echo ($edit_portfolio['niveau'] ?? '') === 'Intermédiaire' ? 'selected' : ''; ?>>Intermédiaire</option>
                                        <option value="Expert" <?php echo ($edit_portfolio['niveau'] ?? '') === 'Expert' ? 'selected' : ''; ?>>Expert</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Année</label>
                                    <input type="text" class="form-control" name="annee" placeholder="2025" value="<?php echo $edit_portfolio['annee'] ?? ''; ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Date</label>
                                    <input type="date" class="form-control" name="date" value="<?php echo $edit_portfolio['date'] ?? ''; ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Société</label>
                                    <input type="text" class="form-control" name="societe" value="<?php echo $edit_portfolio['societe'] ?? ''; ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">État</label>
                                    <select class="form-control" name="etat">
                                        <option value="Actif" <?php echo ($edit_portfolio['etat'] ?? 'Actif') === 'Actif' ? 'selected' : ''; ?>>Actif</option>
                                        <option value="Inactif" <?php echo ($edit_portfolio['etat'] ?? '') === 'Inactif' ? 'selected' : ''; ?>>Inactif</option>
                                        <option value="En cours" <?php echo ($edit_portfolio['etat'] ?? '') === 'En cours' ? 'selected' : ''; ?>>En cours</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Observation</label>
                            <textarea class="form-control" name="observation" rows="2"><?php echo $edit_portfolio['observation'] ?? ''; ?></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn github-btn-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn"><?php echo $edit_portfolio ? 'Modifier' : 'Ajouter'; ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmer la suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="code" id="deleteCode">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <p>Supprimer le portfolio <strong id="deleteTitre"></strong> ?</p>
                        <p class="text-danger"><small>Action irréversible.</small></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn github-btn-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn-danger">Supprimer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Auto-open modal on edit
        <?php if ($edit_portfolio): ?>
            document.addEventListener('DOMContentLoaded', () => new bootstrap.Modal('#portfolioModal').show());
        <?php endif; ?>

        // Delete modal
        document.getElementById('deleteModal').addEventListener('show.bs.modal', function (e) {
            const btn = e.relatedTarget;
            this.querySelector('#deleteCode').value = btn.dataset.code;
            this.querySelector('#deleteTitre').textContent = btn.dataset.titre;
        });
    </script>
</body>
</html>