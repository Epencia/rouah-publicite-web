<?php
//session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add or Update Société
        if (isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
            $code_societe = $_POST['code_societe'] ?? 'SOC_' . strtoupper(substr(uniqid(), -8));
            $nom_societe = htmlspecialchars($_POST['nom_societe']);
            $sigle_societe = htmlspecialchars($_POST['sigle_societe']);
            $type_societe = htmlspecialchars($_POST['type_societe']);
            $etat_societe = htmlspecialchars($_POST['etat_societe']);
            $logo = null;
            $type_logo = !empty($_FILES['logo']['name']) ? $_FILES['logo']['type'] : null;

            // Handle logo upload
            if (!empty($_FILES['logo']['name'])) {
                $logo = file_get_contents($_FILES['logo']['tmp_name']);
            }

            // Validate inputs
            if (empty($nom_societe) || empty($type_societe) || empty($etat_societe)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }

            // Check for unique code
            $stmt = $con->prepare('SELECT COUNT(*) FROM societes WHERE code_societe = ? AND code_societe != ?');
            $stmt->execute([$code_societe, $code_societe]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Code déjà utilisé.');
            }

            if ($_POST['action'] === 'add') {
                // Insert new société
                $stmt = $con->prepare('INSERT INTO societes (code_societe, nom_societe, sigle_societe, type_societe, logo_societe, type_logo, etat_societe) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$code_societe, $nom_societe, $sigle_societe, $type_societe, $logo, $type_logo, $etat_societe]);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout société', 'Sociétés', "Société ajoutée: $code_societe", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Société ajoutée avec succès.';
            } else {
                // Update existing société
                $sql = 'UPDATE societes SET nom_societe = ?, sigle_societe = ?, type_societe = ?, etat_societe = ?';
                $params = [$nom_societe, $sigle_societe, $type_societe, $etat_societe];

                if ($logo) {
                    $sql .= ', logo_societe = ?, type_logo = ?';
                    $params[] = $logo;
                    $params[] = $type_logo;
                }

                $sql .= ' WHERE code_societe = ?';
                $params[] = $code_societe;
                $stmt = $con->prepare($sql);
                $stmt->execute($params);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Modification société', 'Sociétés', "Société modifiée: $code_societe", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Société modifiée avec succès.';
            }
        }

        // Delete Société
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $code_societe = $_POST['code_societe'];
            $stmt = $con->prepare('DELETE FROM societes WHERE code_societe = ?');
            $stmt->execute([$code_societe]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression société', 'Sociétés', "Société supprimée: $code_societe", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Société supprimée avec succès.';
        }

        // Search Société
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

// Fetch société data for editing
$edit_societe = null;
if (isset($_POST['edit_societe_code'])) {
    $stmt = $con->prepare('SELECT * FROM societes WHERE code_societe = ?');
    $stmt->execute([$_POST['edit_societe_code']]);
    $edit_societe = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Pagination parameters
$search = $_POST['search'] ?? '';
$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build query for societes with search and pagination
$where = '';
$params = [];
if (!empty($search)) {
    $where = 'WHERE nom_societe LIKE ? OR sigle_societe LIKE ? OR code_societe LIKE ? OR type_societe LIKE ?';
    $searchTerm = "%$search%";
    $params = array_fill(0, 4, $searchTerm);
}

// Get total count for pagination
$countStmt = $con->prepare("SELECT COUNT(*) FROM societes $where");
$countStmt->execute($params);
$totalSocietes = $countStmt->fetchColumn();
$totalPages = ceil($totalSocietes / $limit);

// Fetch societes with pagination
$query = "SELECT * FROM societes $where ORDER BY nom_societe ASC LIMIT $limit OFFSET $offset";
$stmt = $con->prepare($query);
$stmt->execute($params);
$societes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Liste des sociétés</title>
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
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .github-card:hover {
            border-color: var(--light-blue);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .github-btn {
            background-color: var(--light-green);
            color: white;
            border: 1px solid rgba(27,31,36,0.15);
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 500;
        }
        .github-btn:hover { background-color: #2ea043; }
        .github-btn-outline {
            background-color: transparent;
            color: var(--light-text);
            border: 1px solid var(--light-border);
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
        }
        .github-btn-outline:hover { background-color: var(--light-hover); }
        .github-btn-danger {
            background-color: #cf222e;
            color: white;
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
        }
        .github-btn-danger:hover { background-color: #dc3545; }
        .github-btn-warning {
            background-color: #d4a72c;
            color: white;
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
        }
        .github-btn-warning:hover { background-color: #e0b429; }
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
        .table td { font-size: 13px; vertical-align: middle; }
        .logo-image-sm {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: contain;
            background: #f6f8fa;
            padding: 4px;
            border: 1px solid var(--light-border);
        }
        .badge-success { background-color: var(--light-green); }
        .badge-danger { background-color: #cf222e; }
        .pagination-container {
            background: white;
            border: 1px solid var(--light-border);
            border-top: none;
            border-radius: 0 0 8px 8px;
            padding: 16px;
        }
        @media (max-width: 991.98px) { .github-main { margin-left: 0; } }
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Liste des sociétés</h4>
                <div>
                    <button class="github-btn" data-bs-toggle="modal" data-bs-target="#societeModal">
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
                            <input type="text" class="form-control" name="search" placeholder="Rechercher par nom, sigle, code ou type..." value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn github-btn-outline" type="submit" name="search_action">
                                Rechercher
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4 text-end mt-2">
                        <span class="text-muted"><?php echo $totalSocietes; ?> société(s) trouvée(s)</span>
                    </div>
                </form>
            </div>

            <!-- Sociétés Table -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Logo</th>
                                <th>Code</th>
                                <th>Nom complet</th>
                                <th>Sigle</th>
                                <th>Type</th>
                                <th>État</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($societes)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        Aucune société trouvée
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($societes as $societe): ?>
                                    <tr>
                                        <td>
                                            <?php if ($societe['logo_societe']): ?>
                                                <img src="data:<?php echo htmlspecialchars($societe['type_logo']); ?>;base64,<?php echo base64_encode($societe['logo_societe']); ?>" alt="Logo" class="logo-image-sm">
                                            <?php else: ?>
                                                <div class="logo-image-sm d-flex align-items-center justify-content-center bg-light">
                                                    <i class="bi bi-building text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?php echo htmlspecialchars($societe['code_societe']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($societe['nom_societe']); ?></td>
                                        <td><?php echo htmlspecialchars($societe['sigle_societe'] ?? '-'); ?></td>
                                        <td><span class="badge badge-success"><?php echo htmlspecialchars($societe['type_societe']); ?></span></td>
                                        <td>
                                            <span class="badge <?php echo $societe['etat_societe'] === 'Actif' ? 'badge-success' : 'badge-danger'; ?>">
                                                <?php echo htmlspecialchars($societe['etat_societe']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="edit_societe_code" value="<?php echo $societe['code_societe']; ?>">
                                                    <button type="submit" class="btn github-btn-warning">
                                                        Modifier
                                                    </button>
                                                </form>
                                                <button type="button" class="btn github-btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal"
                                                        data-societe-code="<?php echo $societe['code_societe']; ?>" data-societe-nom="<?php echo htmlspecialchars($societe['nom_societe']); ?>">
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
                                    <button type="submit" class="page-link" <?php echo $page <= 1 ? 'disabled' : ''; ?>>Précédent</button>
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
                                    <button type="submit" class="page-link" <?php echo $page >= $totalPages ? 'disabled' : ''; ?>>Suivant</button>
                                </form>
                            </li>
                        </ul>
                    </nav>
                    <div class="text-center text-muted mt-2">
                        Page <?php echo $page; ?> sur <?php echo $totalPages; ?> (<?php echo $totalSocietes; ?> société(s))
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Add/Edit Société Modal -->
    <div class="modal fade" id="societeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $edit_societe ? 'Modifier Société' : 'Ajouter Société'; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?php echo $edit_societe ? 'edit' : 'add'; ?>">
                        <input type="hidden" name="code_societe" value="<?php echo $edit_societe['code_societe'] ?? ''; ?>">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nom complet <span class="text-danger">*</span></label>
                                <input type="text" name="nom_societe" class="form-control" value="<?php echo $edit_societe['nom_societe'] ?? ''; ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Sigle / Abréviation</label>
                                <input type="text" name="sigle_societe" class="form-control" value="<?php echo $edit_societe['sigle_societe'] ?? ''; ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Type de structure <span class="text-danger">*</span></label>
                                <select name="type_societe" class="form-control" required>
                                    <option value="">Choisir</option>
                                    <option value="Ecole"       <?php echo ($edit_societe['type_societe'] ?? '') == 'Ecole' ? 'selected' : ''; ?>>École</option>
                                    <option value="Entreprise"  <?php echo ($edit_societe['type_societe'] ?? '') == 'Entreprise' ? 'selected' : ''; ?>>Entreprise</option>
                                    <option value="Association" <?php echo ($edit_societe['type_societe'] ?? '') == 'Association' ? 'selected' : ''; ?>>Association</option>
                                    <option value="ONG"         <?php echo ($edit_societe['type_societe'] ?? '') == 'ONG' ? 'selected' : ''; ?>>ONG</option>
                                    <option value="Autres"      <?php echo ($edit_societe['type_societe'] ?? '') == 'Autres' ? 'selected' : ''; ?>>Autres</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">État <span class="text-danger">*</span></label>
                                <select name="etat_societe" class="form-control" required>
                                    <option value="Actif"   <?php echo ($edit_societe['etat_societe'] ?? '') == 'Actif' ? 'selected' : ''; ?>>Actif</option>
                                    <option value="Inactif" <?php echo ($edit_societe['etat_societe'] ?? '') == 'Inactif' ? 'selected' : ''; ?>>Inactif</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Logo</label>
                                <input type="file" name="logo" class="form-control" accept="image/*">
                                <?php if ($edit_societe && $edit_societe['logo_societe']): ?>
                                    <div class="mt-2">
                                        <img src="data:<?php echo htmlspecialchars($edit_societe['type_logo']); ?>;base64,<?php echo base64_encode($edit_societe['logo_societe']); ?>" alt="Logo actuel" style="max-height: 80px; border-radius: 8px;">
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn github-btn-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn"><?php echo $edit_societe ? 'Modifier' : 'Ajouter'; ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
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
                        <input type="hidden" name="code_societe" id="deleteSocieteCode">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <p>Supprimer définitivement la société <strong id="deleteSocieteNom"></strong> ?</p>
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

    <script>
        <?php if (isset($edit_societe)): ?>
        document.addEventListener('DOMContentLoaded', () => new bootstrap.Modal('#societeModal').show());
        <?php endif; ?>

        document.getElementById('deleteModal')?.addEventListener('show.bs.modal', function (e) {
            const btn = e.relatedTarget;
            document.getElementById('deleteSocieteCode').value = btn.getAttribute('data-societe-code');
            document.getElementById('deleteSocieteNom').textContent = btn.getAttribute('data-societe-nom');
        });
    </script>
</body>
</html>