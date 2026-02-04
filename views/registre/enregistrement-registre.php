<?php
ob_start();
require 'database/database.php';

$message = $error = '';
$edit_acces = null;

// === GESTION DES ACTIONS ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // === AJOUT OU MODIFICATION ===
        if (isset($_POST['action']) && in_array($_POST['action'], ['add', 'edit'])) {
            $code = trim($_POST['code'] ?? '');
            $hote = trim($_POST['hote'] ?? '');
            $nom_base = trim($_POST['nom_base'] ?? '');
            $utilisateur = trim($_POST['utilisateur'] ?? '');
            $mot_passe = $_POST['mot_passe'] ?? '';

            if (empty($code) || empty($hote) || empty($nom_base) || empty($utilisateur) || empty($mot_passe)) {
                throw new Exception('Tous les champs sont obligatoires.');
            }

            if (!filter_var($hote, FILTER_VALIDATE_DOMAIN) && !filter_var($hote, FILTER_VALIDATE_IP) && $hote !== 'localhost') {
                throw new Exception('Hôte invalide (ex: localhost, 162.241.224.123).');
            }

            $check = $con->prepare("SELECT COUNT(*) FROM base_acces WHERE code = ? AND code != ?");
            $check->execute([$code, $code]);
            if ($check->fetchColumn() > 0) {
                throw new Exception('Ce code est déjà utilisé.');
            }

            if ($_POST['action'] === 'add') {
                $stmt = $con->prepare("INSERT INTO base_acces (code, hote, nom_base, utilisateur, mot_passe) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$code, $hote, $nom_base, $utilisateur, $mot_passe]);
                $action_log = 'Ajout accès base';
                $details = "Ajout: $code ($nom_base@$hote)";
            } else {
                $stmt = $con->prepare("UPDATE base_acces SET hote = ?, nom_base = ?, utilisateur = ?, mot_passe = ? WHERE code = ?");
                $stmt->execute([$hote, $nom_base, $utilisateur, $mot_passe, $code]);
                $action_log = 'Modification accès base';
                $details = "Modifié: $code ($nom_base@$hote)";
            }

            $audit = $con->prepare("INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)");
            $audit->execute([$_SESSION['utilisateur_id'] ?? 0, $action_log, 'Base Accès', $details, date('Y-m-d H:i:s'), 'Succès']);

            $message = $_POST['action'] === 'add' ? 'Accès ajouté avec succès.' : 'Accès modifié avec succès.';
        }

        // === SUPPRESSION ===
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $code = $_POST['code'];
            $stmt = $con->prepare("DELETE FROM base_acces WHERE code = ?");
            $stmt->execute([$code]);

            $audit = $con->prepare("INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)");
            $audit->execute([$_SESSION['utilisateur_id'] ?? 0, 'Suppression accès base', 'Base Accès', "Supprimé: $code", date('Y-m-d H:i:s'), 'Succès']);

            $message = 'Accès supprimé avec succès.';
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// === CHARGEMENT POUR ÉDITION ===
if (isset($_POST['edit_code'])) {
    $stmt = $con->prepare("SELECT * FROM base_acces WHERE code = ?");
    $stmt->execute([$_POST['edit_code']]);
    $edit_acces = $stmt->fetch(PDO::FETCH_ASSOC);
}

// === RECHERCHE + PAGINATION ===
$search = $_POST['search'] ?? '';
$page = max(1, intval($_POST['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$where = '';
$params = [];
if (!empty($search)) {
    $where = "WHERE code LIKE ? OR hote LIKE ? OR nom_base LIKE ? OR utilisateur LIKE ?";
    $like = "%$search%";
    $params = [$like, $like, $like, $like];
}

$countStmt = $con->prepare("SELECT COUNT(*) FROM base_acces $where");
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$totalPages = ceil($total / $limit);

$query = "SELECT * FROM base_acces $where ORDER BY nom_base ASC LIMIT $limit OFFSET $offset";
$stmt = $con->prepare($query);
$stmt->execute($params);
$acces_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Enregistrement des accès</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <?php include 'config/content.php'; ?>
    <style>
        :root {
            --light-bg: #f5f5f5;
            --light-border: #e0e0e0;
            --light-blue: #0366d6;
            --light-green: #28a745;
            --light-hover: #f6f8fa;
            --light-card-bg: #ffffff;
        }
        .github-main { margin-left: 280px; padding: 0; background-color: var(--light-bg); flex: 1; display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        .github-content { padding: 24px; overflow-y: auto; margin-top: 70px; height: calc(100vh - 70px); }
        .github-header { padding-bottom: 16px; border-bottom: 1px solid var(--light-border); margin-bottom: 24px; }
        .github-card { background-color: var(--light-card-bg); border: 1px solid var(--light-border); border-radius: 8px; padding: 16px; transition: all 0.2s ease; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .github-card:hover { border-color: var(--light-blue); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .github-btn { background-color: var(--light-green); color: white; border-radius: 6px; padding: 5px 10px; font-size: 12px; font-weight: 500; }
        .github-btn:hover { background-color: #2ea043; }
        .github-btn-outline { background-color: transparent; color: #24292e; border: 1px solid var(--light-border); border-radius: 6px; padding: 5px 10px; font-size: 12px; }
        .github-btn-outline:hover { background-color: var(--light-hover); }
        .github-btn-danger { background-color: #cf222e; color: white; border-radius: 6px; padding: 5px 10px; font-size: 12px; }
        .github-btn-danger:hover { background-color: #dc3545; }
        .github-btn-warning { background-color: #d4a72c; color: white; border-radius: 6px; padding: 5px 10px; font-size: 12px; }
        .github-btn-warning:hover { background-color: #e0b429; }
        .table-container { background: white; border-radius: 8px; border: 1px solid var(--light-border); overflow: hidden; }
        .table th { background-color: var(--light-hover); font-weight: 600; font-size: 14px; }
        .table td { font-size: 13px; vertical-align: middle; }
        .badge-host { background-color: #0366d6; color: white; font-size: 11px; }
        .password-cell { position: relative; }
        .password-mask { font-family: monospace; letter-spacing: 2px; user-select: none; }
        .password-reveal { 
            position: absolute; right: 8px; top: 50%; transform: translateY(-50%);
            background: none; border: none; color: #666; cursor: pointer; font-size: 1.1rem;
        }
        .password-reveal:hover { color: #000; }
        .page-link { color: #24292e; border: 1px solid var(--light-border); }
        .page-link:hover { background-color: var(--light-hover); }
        .page-item.active .page-link { background-color: var(--light-green); border-color: var(--light-green); }
        @media (max-width: 991.98px) { .github-main { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>
    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Enregistrement des accès</h4>
                <button class="github-btn" data-bs-toggle="modal" data-bs-target="#accesModal">
                    Ajouter Accès
                </button>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- Recherche -->
            <div class="github-card mb-4">
                <form method="POST" class="row g-2 align-items-center">
                    <div class="col-md-8">
                        <div class="input-group">
                            <input type="text" class="form-control" name="search" placeholder="Rechercher par code, hôte, base ou utilisateur..." value="<?= htmlspecialchars($search) ?>">
                            <button class="btn github-btn-outline" type="submit" name="search_action">
                                Rechercher
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4 text-end">
                        <small class="text-muted"><?= $total ?> accès trouvé(s)</small>
                    </div>
                </form>
            </div>

            <!-- Tableau -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Hôte</th>
                                <th>Base</th>
                                <th>Utilisateur</th>
                                <th>Mot de passe</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($acces_list)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        Aucun accès configuré
                                    </td>
                                </tr>
                            <?php else: foreach ($acces_list as $acces): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($acces['code']) ?></strong></td>
                                    <td>
                                        <span class="badge badge-host"><?= htmlspecialchars($acces['hote']) ?></span>
                                    </td>
                                    <td><code><?= htmlspecialchars($acces['nom_base']) ?></code></td>
                                    <td><?= htmlspecialchars($acces['utilisateur']) ?></td>
                                    <td class="password-cell">
                                        <span class="password-mask">••••••••</span>
                                        <span style="color: red;" class="password-text d-none"><?= htmlspecialchars($acces['mot_passe']) ?></span>
                                        <button type="button" class="password-reveal" title="Afficher le mot de passe">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="edit_code" value="<?= $acces['code'] ?>">
                                                <button type="submit" class="btn github-btn-warning">
                                                    Modifier
                                                </button>
                                            </form>
                                            <button type="button" class="btn github-btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal"
                                                    data-code="<?= $acces['code'] ?>" data-base="<?= htmlspecialchars($acces['nom_base']) ?>">
                                                Supprimer
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="p-3 border-top bg-light">
                    <nav>
                        <ul class="pagination justify-content-center mb-0">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="page" value="<?= $page - 1 ?>">
                                    <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                                    <button type="submit" class="page-link">Précédent</button>
                                </form>
                            </li>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="page" value="<?= $i ?>">
                                        <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                                        <button type="submit" class="page-link"><?= $i ?></button>
                                    </form>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="page" value="<?= $page + 1 ?>">
                                    <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                                    <button type="submit" class="page-link">Suivant</button>
                                </form>
                            </li>
                        </ul>
                    </nav>
                    <div class="text-center text-muted small">
                        Page <?= $page ?> sur <?= $totalPages ?> (<?= $total ?> accès)
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Modal Ajout/Édition -->
    <div class="modal fade" id="accesModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?= $edit_acces ? 'Modifier Accès' : 'Nouvel Accès Base' ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?= $edit_acces ? 'edit' : 'add' ?>">
                        <input type="hidden" name="code" value="<?= $edit_acces['code'] ?? '' ?>">
                        <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                        <input type="hidden" name="page" value="<?= $page ?>">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Code <span class="text-danger">*</span></label>
                                <input type="text" name="code" class="form-control" value="<?= $edit_acces['code'] ?? '' ?>" <?= $edit_acces ? 'readonly' : 'required' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Hôte <span class="text-danger">*</span></label>
                                <input type="text" name="hote" class="form-control" value="<?= $edit_acces['hote'] ?? '' ?>" required placeholder="ex: localhost, 162.241.224.123">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nom de la base <span class="text-danger">*</span></label>
                                <input type="text" name="nom_base" class="form-control" value="<?= $edit_acces['nom_base'] ?? '' ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Utilisateur <span class="text-danger">*</span></label>
                                <input type="text" name="utilisateur" class="form-control" value="<?= $edit_acces['utilisateur'] ?? '' ?>" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Mot de passe <span class="text-danger">*</span></label>
                                <input type="password" name="mot_passe" class="form-control" value="<?= $edit_acces['mot_passe'] ?? '' ?>" required>
                                <small class="text-muted">Le mot de passe est stocké en clair. Sécurisez votre serveur.</small>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn github-btn-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn">
                            <?= $edit_acces ? 'Enregistrer' : 'Ajouter' ?>
                        </button>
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
                        <input type="hidden" name="code" id="deleteCode">
                        <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                        <input type="hidden" name="page" value="<?= $page ?>">
                        <p>Supprimer l'accès à la base <strong id="deleteBase"></strong> ?</p>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Afficher/Masquer mot de passe
        document.querySelectorAll('.password-reveal').forEach(btn => {
            btn.addEventListener('click', function() {
                const cell = this.parentElement;
                const mask = cell.querySelector('.password-mask');
                const text = cell.querySelector('.password-text');
                const icon = this.querySelector('i');

                if (mask.classList.contains('d-none')) {
                    mask.classList.remove('d-none');
                    text.classList.add('d-none');
                    icon.classList.replace('bi-eye-slash', 'bi-eye');
                    this.title = 'Afficher le mot de passe';
                } else {
                    mask.classList.add('d-none');
                    text.classList.remove('d-none');
                    icon.classList.replace('bi-eye', 'bi-eye-slash');
                    this.title = 'Masquer le mot de passe';
                }
            });
        });

        // Ouvrir modal édition
        <?php if ($edit_acces): ?>
        document.addEventListener('DOMContentLoaded', () => {
            new bootstrap.Modal('#accesModal').show();
        });
        <?php endif; ?>

        // Modal suppression
        document.getElementById('deleteModal').addEventListener('show.bs.modal', function(e) {
            const btn = e.relatedTarget;
            this.querySelector('#deleteCode').value = btn.dataset.code;
            this.querySelector('#deleteBase').textContent = btn.dataset.base;
        });
    </script>
</body>
</html>
<?php ob_end_flush(); ?>