<?php
require 'database/database.php';


// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add or Update Compte
        if (isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
            $id = $_POST['compte_id'] ?? null;
            $classe = htmlspecialchars($_POST['classe']);
            $code = strtoupper(trim(htmlspecialchars($_POST['code'])));
            $libelle = htmlspecialchars($_POST['libelle']);
            $statut = htmlspecialchars($_POST['statut']);

            // Validation
            if (empty($classe) || empty($code) || empty($libelle)) {
                throw new Exception('Classe, Code et Libellé sont obligatoires.');
            }
            if (!preg_match('/^[1-9]$/', $classe)) {
                throw new Exception('La classe doit être un chiffre de 1 à 9.');
            }
            if (!preg_match('/^[0-9A-Z]{1,10}$/', $code)) {
                throw new Exception('Le code doit être alphanumérique (max 10 caractères).');
            }

            if ($_POST['action'] === 'add') {
                // Vérifier unicité du code
                $stmt = $con->prepare('SELECT COUNT(*) FROM plan_comptable WHERE code = ?');
                $stmt->execute([$code]);
                if ($stmt->fetchColumn() > 0) {
                    throw new Exception('Ce code existe déjà.');
                }

                // Insertion
                $stmt = $con->prepare('INSERT INTO plan_comptable (classe, code, libelle, statut) VALUES (?, ?, ?, ?)');
                $stmt->execute([$classe, $code, $libelle, $statut]);

                // Audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout compte', 'Plan Comptable', "Compte ajouté: $code", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Compte ajouté avec succès.';
            } else {
                // Vérifier unicité du code (sauf lui-même)
                $stmt = $con->prepare('SELECT COUNT(*) FROM plan_comptable WHERE code = ? AND id != ?');
                $stmt->execute([$code, $id]);
                if ($stmt->fetchColumn() > 0) {
                    throw new Exception('Ce code est déjà utilisé par un autre compte.');
                }

                // Mise à jour
                $stmt = $con->prepare('UPDATE plan_comptable SET classe = ?, code = ?, libelle = ?, statut = ? WHERE id = ?');
                $stmt->execute([$classe, $code, $libelle, $statut, $id]);

                // Audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Modification compte', 'Plan Comptable', "Compte modifié: $code", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Compte modifié avec succès.';
            }
        }

        // Delete Compte
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $id = $_POST['compte_id'];

            // Récupérer pour audit
            $stmt = $con->prepare('SELECT code, libelle FROM plan_comptable WHERE id = ?');
            $stmt->execute([$id]);
            $compte = $stmt->fetch(PDO::FETCH_ASSOC);

            $stmt = $con->prepare('DELETE FROM plan_comptable WHERE id = ?');
            $stmt->execute([$id]);

            // Audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression compte', 'Plan Comptable', "Compte supprimé: {$compte['code']}", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Compte supprimé avec succès.';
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

// Récupérer le compte à modifier
$edit_compte = null;
if (isset($_POST['edit_compte_id'])) {
    $stmt = $con->prepare('SELECT * FROM plan_comptable WHERE id = ?');
    $stmt->execute([$_POST['edit_compte_id']]);
    $edit_compte = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Paramètres de pagination
$search = $_POST['search'] ?? '';
$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Construction de la requête
$where = '';
$params = [];
if (!empty($search)) {
    $where = 'WHERE code LIKE ? OR libelle LIKE ?';
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm];
}

// Total des comptes
$countStmt = $con->prepare("SELECT COUNT(*) FROM plan_comptable $where");
$countStmt->execute($params);
$totalComptes = $countStmt->fetchColumn();
$totalPages = ceil($totalComptes / $limit);

// Liste des comptes
$query = "SELECT * FROM plan_comptable $where ORDER BY code ASC LIMIT $limit OFFSET $offset";
$stmt = $con->prepare($query);
$stmt->execute($params);
$comptes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Plan Comptable</title>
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
            transform: translateY(-2px);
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
            border-color: var(--light-text);
        }

        .github-btn-danger {
            background-color: #cf222e;
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 6px 12px;
            font-size: 13px;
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
            padding: 6px 12px;
            font-size: 13px;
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

        .badge-success {
            background-color: var(--light-green);
        }

        .badge-danger {
            background-color: #cf222e;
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
                <h4 class="mb-0">Plan Comptable</h4>
                <button class="github-btn" data-bs-toggle="modal" data-bs-target="#compteModal">
                    Ajouter un compte
                </button>
            </div>

            <?php if (isset($message)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Recherche -->
            <div class="github-card mb-4">
                <form method="POST" class="row align-items-center">
                    <div class="col-md-8">
                        <div class="input-group">
                            <input type="text" class="form-control" name="search" placeholder="Rechercher par code ou libellé..." value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn github-btn-outline" type="submit" name="search_action">
                                Rechercher
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4 text-end">
                        <span class="text-muted"><?php echo $totalComptes; ?> compte(s)</span>
                    </div>
                </form>
            </div>

            <!-- Tableau des comptes -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Classe</th>
                                <th>Code</th>
                                <th>Libellé</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($comptes)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        Aucun compte trouvé
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($comptes as $c): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-primary"><?php echo htmlspecialchars($c['classe']); ?></span>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($c['code']); ?></strong>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($c['libelle']); ?>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $c['statut'] === 'Actif' ? 'badge-success' : 'badge-danger'; ?>">
                                                <?php echo htmlspecialchars($c['statut']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="edit_compte_id" value="<?php echo $c['id']; ?>">
                                                    <button type="submit" class="btn github-btn-warning">
                                                        Modifier
                                                    </button>
                                                </form>
                                                <button type="button" class="btn github-btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal"
                                                        data-compte-id="<?php echo $c['id']; ?>" data-compte-name="<?php echo htmlspecialchars($c['code']); ?>">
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
                        (<?php echo $totalComptes; ?> compte(s))
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Modal Ajout/Modification -->
    <div class="modal fade" id="compteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $edit_compte ? 'Modifier Compte' : 'Ajouter Compte'; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?php echo $edit_compte ? 'edit' : 'add'; ?>">
                        <input type="hidden" name="compte_id" value="<?php echo $edit_compte['id'] ?? ''; ?>">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">

                        <div class="mb-3">
                            <label class="form-label">Classe (1-9) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="classe" min="1" max="9" 
                                   value="<?php echo $edit_compte['classe'] ?? ''; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Code <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="code" maxlength="10" 
                                   value="<?php echo $edit_compte['code'] ?? ''; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Libellé <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="libelle" maxlength="255" 
                                   value="<?php echo $edit_compte['libelle'] ?? ''; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Statut</label>
                            <select class="form-control" name="statut">
                                <option value="Actif" <?php echo ($edit_compte['statut'] ?? 'Actif') === 'Actif' ? 'selected' : ''; ?>>Actif</option>
                                <option value="Inactif" <?php echo ($edit_compte['statut'] ?? '') === 'Inactif' ? 'selected' : ''; ?>>Inactif</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn github-btn-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn"><?php echo $edit_compte ? 'Modifier' : 'Ajouter'; ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Suppression -->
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
                        <input type="hidden" name="compte_id" id="deleteCompteId">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <p>Supprimer le compte <strong id="deleteCompteName"></strong> ?</p>
                        <p class="text-danger"><small>Attention : peut impacter les écritures.</small></p>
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
        // Ouvrir le modal en mode édition
        <?php if (isset($edit_compte)): ?>
            document.addEventListener('DOMContentLoaded', () => {
                new bootstrap.Modal(document.getElementById('compteModal')).show();
            });
        <?php endif; ?>

        // Modal suppression
        const deleteModal = document.getElementById('deleteModal');
        deleteModal.addEventListener('show.bs.modal', event => {
            const button = event.relatedTarget;
            const id = button.getAttribute('data-compte-id');
            const name = button.getAttribute('data-compte-name');
            document.getElementById('deleteCompteId').value = id;
            document.getElementById('deleteCompteName').textContent = name;
        });
    </script>
</body>
</html>