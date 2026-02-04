<?php
require 'database/database.php';

// === Paramètres de pagination ===
$limit = 10;
$page = max(1, (int)($_POST['page'] ?? 1));
$offset = ($page - 1) * $limit;

// === Filtre utilisateur ===
$utilisateur_id_filter = $_POST['utilisateur_id'] ?? '';

// === Liste des utilisateurs pour le filtre ===
$stmt = $con->prepare('SELECT utilisateur_id, nom_prenom FROM utilisateurs ORDER BY nom_prenom');
$stmt->execute();
$liste_utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// === Gestion des actions (Ajout, Modif, Suppr) ===
$message = $error = '';
$edit_licence = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // === Ajout ou Modification ===
        if (isset($_POST['action']) && in_array($_POST['action'], ['add', 'edit'])) {
            $code_licence = $_POST['code_licence'] ?? uniqid('LIC_');
            $formule = htmlspecialchars($_POST['formule']);
            $prix_licence = (float)str_replace([' ', ','], ['', '.'], $_POST['prix_licence']);
            $date_debut = $_POST['date_debut'] ?? null;
            $date_fin = $_POST['date_fin'] ?? null;
            $duree = htmlspecialchars($_POST['duree'] ?? '');
            $etat_licence = $_POST['etat_licence'] ?? 'Active';
            $utilisateur_id = $_POST['utilisateur_id'] ?? $_SESSION['utilisateur_id'];

            if (empty($formule) || $prix_licence <= 0 || empty($utilisateur_id)) {
                throw new Exception('Champs obligatoires manquants.');
            }

            if ($_POST['action'] === 'add') {
                $stmt = $con->prepare('INSERT INTO licences (code_licence, formule, prix_licence, date_debut, date_fin, duree, etat_licence, utilisateur_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$code_licence, $formule, $prix_licence, $date_debut, $date_fin, $duree, $etat_licence, $utilisateur_id]);
                $message = 'Licence ajoutée avec succès.';
            } else {
                $stmt = $con->prepare('UPDATE licences SET formule=?, prix_licence=?, date_debut=?, date_fin=?, duree=?, etat_licence=?, utilisateur_id=? WHERE code_licence=?');
                $stmt->execute([$formule, $prix_licence, $date_debut, $date_fin, $duree, $etat_licence, $utilisateur_id, $code_licence]);
                $message = 'Licence modifiée avec succès.';
            }

            // Audit
            $action = $_POST['action'] === 'add' ? 'Ajout' : 'Modification';
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], "$action licence", 'Licences', "$action: $code_licence", date('Y-m-d H:i:s'), 'Succès']);
        }

        // === Suppression ===
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $code_licence = $_POST['code_licence'];
            $stmt = $con->prepare('DELETE FROM licences WHERE code_licence = ?');
            $stmt->execute([$code_licence]);
            $message = 'Licence supprimée avec succès.';
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression licence', 'Licences', "Supprimé: $code_licence", date('Y-m-d H:i:s'), 'Succès']);
        }

        // === Pré-remplir le modal d'édition ===
        if (isset($_POST['edit_code'])) {
            $stmt = $con->prepare('SELECT * FROM licences WHERE code_licence = ?');
            $stmt->execute([$_POST['edit_code']]);
            $edit_licence = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// === Réinitialiser le filtre ===
if (isset($_POST['reset_filter'])) {
    $utilisateur_id_filter = '';
}

// === Compter le total ===
$count_sql = 'SELECT COUNT(*) FROM licences l';
$count_params = [];
if (!empty($utilisateur_id_filter)) {
    $count_sql .= ' WHERE l.utilisateur_id = ?';
    $count_params[] = $utilisateur_id_filter;
}
$stmt = $con->prepare($count_sql);
$stmt->execute($count_params);
$total_licences = $stmt->fetchColumn();
$total_pages = max(1, ceil($total_licences / $limit));

// === Récupérer les licences avec filtre et pagination ===
$sql = 'SELECT l.*, u.nom_prenom FROM licences l LEFT JOIN utilisateurs u ON l.utilisateur_id = u.utilisateur_id';
$params = [];
if (!empty($utilisateur_id_filter)) {
    $sql .= ' WHERE l.utilisateur_id = ?';
    $params[] = $utilisateur_id_filter;
}
$sql .= ' ORDER BY l.date_debut DESC LIMIT ? OFFSET ?';
$stmt = $con->prepare($sql);
$paramIndex = 1;
if (!empty($utilisateur_id_filter)) $stmt->bindValue($paramIndex++, $utilisateur_id_filter, PDO::PARAM_STR);
$stmt->bindValue($paramIndex++, $limit, PDO::PARAM_INT);
$stmt->bindValue($paramIndex++, $offset, PDO::PARAM_INT);
$stmt->execute();
$licences = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Licences des Utilisateurs</title>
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
        .github-main { margin-left: 280px; padding: 0; background-color: var(--light-bg); flex: 1; display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        .github-content { padding: 24px; overflow-y: auto; margin-top: 70px; height: calc(100vh - 70px); }
        .github-header { padding-bottom: 16px; border-bottom: 1px solid var(--light-border); margin-bottom: 24px; }
        .github-card { background-color: var(--light-card-bg); border: 1px solid var(--light-border); border-radius: 8px; padding: 20px; transition: all 0.2s ease; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .github-card:hover { border-color: var(--light-blue); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .github-btn { background-color: var(--light-green); color: white; border: 1px solid rgba(27,31,36,0.15); border-radius: 6px; padding: 6px 12px; font-size: 13px; font-weight: 500; }
        .github-btn:hover { background-color: #2ea043; }
        .github-btn-danger { background-color: #cf222e; color: white; border-radius: 6px; padding: 6px 12px; font-size: 13px; }
        .github-btn-danger:hover { background-color: #dc3545; }
        .badge-active { background-color: #28a745; color: white; }
        .badge-expired { background-color: #dc3545; color: white; }
        .badge-suspended { background-color: #fd7e14; color: white; }
        .table th { font-weight: 600; font-size: 14px; color: var(--light-text-secondary); }
        .table td { font-size: 14px; vertical-align: middle; }
        .pagination .page-link { color: var(--light-text); border-color: var(--light-border); }
        .pagination .page-item.active .page-link { background-color: var(--light-blue); border-color: var(--light-blue); color: white; }
        @media (max-width: 991.98px) { .github-main { margin-left: 0; } }
        <?php if (!in_array($_SESSION['role'] ?? '', ['Administrateur', 'Superviseur'])): ?>
            .btn-modifier, .btn-supprimer { display: none; }
        <?php endif; ?>
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Licences des Utilisateurs</h4>
                <button class="btn github-btn" data-bs-toggle="modal" data-bs-target="#licenceModal" onclick="resetLicenceForm()">
                    Nouvelle licence
                </button>
            </div>

            <!-- Messages -->
            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show"><?php echo htmlspecialchars($message); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show"><?php echo htmlspecialchars($error); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>

            <!-- Filtre -->
            <form method="POST" id="filterForm">
                <input type="hidden" name="page" value="<?php echo $page; ?>">
                <div class="github-card mb-4">
                    <h5 class="mb-3">Filtrer par utilisateur</h5>
                    <div class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <select name="utilisateur_id" class="form-control" onchange="this.form.submit()">
                                <option value="">Tous (<?php echo $total_licences; ?>)</option>
                                <?php foreach ($liste_utilisateurs as $user): ?>
                                    <option value="<?php echo $user['utilisateur_id']; ?>" <?php echo $utilisateur_id_filter === $user['utilisateur_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($user['nom_prenom']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn github-btn w-100">Filtrer</button>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" name="reset_filter" class="btn btn-outline-secondary w-100">Réinitialiser</button>
                        </div>
                    </div>
                </div>
            </form>

            <!-- Résumé -->
            <p class="text-muted mb-3">
                Affichage de <strong><?php echo count($licences); ?></strong> sur <strong><?php echo $total_licences; ?></strong> licence(s)
                <?php if ($utilisateur_id_filter):
                    $user_name = $liste_utilisateurs[array_search($utilisateur_id_filter, array_column($liste_utilisateurs, 'utilisateur_id'))]['nom_prenom'] ?? '';
                ?>
                    pour <strong><?php echo htmlspecialchars($user_name); ?></strong>
                <?php endif; ?>
            </p>

            <!-- Tableau -->
            <div class="github-card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Formule</th>
                                <th>Utilisateur</th>
                                <th>Prix</th>
                                <th>Début</th>
                                <th>Fin</th>
                                <th>Durée</th>
                                <th>État</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($licences)): ?>
                                <tr><td colspan="9" class="text-center text-muted py-4">Aucune licence trouvée.</td></tr>
                            <?php else: foreach ($licences as $l): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($l['code_licence']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($l['formule']); ?></td>
                                    <td><?php echo htmlspecialchars($l['nom_prenom'] ?? 'Inconnu'); ?></td>
                                    <td><?php echo number_format((float)$l['prix_licence'], 0, ',', ' '); ?> FCFA</td>
                                    <td><?php echo $l['date_debut'] ? date('d/m/Y', strtotime($l['date_debut'])) : '-'; ?></td>
                                    <td><?php echo $l['date_fin'] ? date('d/m/Y', strtotime($l['date_fin'])) : '-'; ?></td>
                                    <td><?php echo htmlspecialchars($l['duree'] ?? '-'); ?></td>
                                    <td>
                                        <span class="badge <?php
                                            echo match($l['etat_licence'] ?? '') {
                                                'Active' => 'badge-active',
                                                'Expirée' => 'badge-expired',
                                                'Suspendue' => 'badge-suspended',
                                                default => 'bg-secondary'
                                            };
                                        ?>">
                                            <?php echo htmlspecialchars($l['etat_licence'] ?? 'Inconnu'); ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-outline-primary btn-modifier" onclick="openEditLicence(<?php echo htmlspecialchars(json_encode($l)); ?>)">
                                            Modifier
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger btn-supprimer" onclick="openDeleteLicence('<?php echo $l['code_licence']; ?>', '<?php echo htmlspecialchars($l['formule']); ?>')">
                                            Supprimer
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                            <button form="filterForm" name="page" value="<?php echo $page - 1; ?>" class="page-link">Précédent</button>
                        </li>
                        <?php
                        $start = max(1, $page - 2);
                        $end = min($total_pages, $page + 2);
                        if ($start > 1): ?>
                            <li class="page-item"><button form="filterForm" name="page" value="1" class="page-link">1</button></li>
                            <?php if ($start > 2): ?><li class="page-item disabled"><span class="page-link">...</span></li><?php endif; ?>
                        <?php endif; ?>
                        <?php for ($i = $start; $i <= $end; $i++): ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <button form="filterForm" name="page" value="<?php echo $i; ?>" class="page-link"><?php echo $i; ?></button>
                            </li>
                        <?php endfor; ?>
                        <?php if ($end < $total_pages): ?>
                            <?php if ($end < $total_pages - 1): ?><li class="page-item disabled"><span class="page-link">...</span></li><?php endif; ?>
                            <li class="page-item"><button form="filterForm" name="page" value="<?php echo $total_pages; ?>" class="page-link"><?php echo $total_pages; ?></button></li>
                        <?php endif; ?>
                        <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                            <button form="filterForm" name="page" value="<?php echo $page + 1; ?>" class="page-link">Suivant</button>
                        </li>
                    </ul>
                </nav>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Modal Ajout/Modification -->
    <div class="modal fade" id="licenceModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <form method="POST">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="licenceModalTitle">Ajouter une licence</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" id="licenceAction" value="add">
                        <input type="hidden" name="code_licence" id="licenceCode">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <input type="hidden" name="utilisateur_id" value="<?php echo htmlspecialchars($utilisateur_id_filter); ?>">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Formule <span class="text-danger">*</span></label>
                                <input type="text" name="formule" id="licenceFormule" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Utilisateur <span class="text-danger">*</span></label>
                                <select name="utilisateur_id" id="licenceUtilisateur" class="form-control" required>
                                    <option value="">Choisir...</option>
                                    <?php foreach ($liste_utilisateurs as $user): ?>
                                        <option value="<?php echo $user['utilisateur_id']; ?>">
                                            <?php echo htmlspecialchars($user['nom_prenom']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Prix (FCFA) <span class="text-danger">*</span></label>
                                <input type="text" name="prix_licence" id="licencePrix" class="form-control" placeholder="50 000" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Date début</label>
                                <input type="date" name="date_debut" id="licenceDebut" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Date fin</label>
                                <input type="date" name="date_fin" id="licenceFin" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Durée</label>
                                <input type="text" name="duree" id="licenceDuree" class="form-control" placeholder="12 mois">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">État</label>
                                <select name="etat_licence" id="licenceEtat" class="form-control">
                                    <option value="Active">Active</option>
                                    <option value="Expirée">Expirée</option>
                                    <option value="Suspendue">Suspendue</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn">Enregistrer</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Suppression -->
    <div class="modal fade" id="deleteLicenceModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Confirmer la suppression</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="code_licence" id="deleteLicenceCode">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <input type="hidden" name="utilisateur_id" value="<?php echo htmlspecialchars($utilisateur_id_filter); ?>">
                        <p>Supprimer la licence <strong id="deleteLicenceFormule"></strong> ?</p>
                        <p class="text-danger"><small>Cette action est irréversible.</small></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn-danger">Supprimer</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        const licenceModal = new bootstrap.Modal('#licenceModal');
        const deleteModal = new bootstrap.Modal('#deleteLicenceModal');

        function resetLicenceForm() {
            document.getElementById('licenceModalTitle').textContent = 'Ajouter une licence';
            document.getElementById('licenceAction').value = 'add';
            document.querySelector('#licenceModal form').reset();
            document.getElementById('licenceCode').value = '';
        }

        function openEditLicence(data) {
            document.getElementById('licenceModalTitle').textContent = 'Modifier la licence';
            document.getElementById('licenceAction').value = 'edit';
            document.getElementById('licenceCode').value = data.code_licence;
            document.getElementById('licenceFormule').value = data.formule;
            document.getElementById('licenceUtilisateur').value = data.utilisateur_id;
            document.getElementById('licencePrix').value = parseFloat(data.prix_licence).toLocaleString('fr-FR');
            document.getElementById('licenceDebut').value = data.date_debut || '';
            document.getElementById('licenceFin').value = data.date_fin || '';
            document.getElementById('licenceDuree').value = data.duree || '';
            document.getElementById('licenceEtat').value = data.etat_licence;
            licenceModal.show();
        }

        function openDeleteLicence(code, formule) {
            document.getElementById('deleteLicenceCode').value = code;
            document.getElementById('deleteLicenceFormule').textContent = formule;
            deleteModal.show();
        }
    </script>
</body>
</html>