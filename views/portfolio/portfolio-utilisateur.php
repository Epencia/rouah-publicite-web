<?php
require 'database/database.php';

// === Paramètres de pagination ===
$limit = 10;
$page = max(1, (int)($_POST['page'] ?? 1));
$offset = ($page - 1) * $limit;

// === Récupérer le filtre utilisateur ===
$utilisateur_id_filter = $_POST['utilisateur_id'] ?? '';

// === Récupérer tous les utilisateurs pour le filtre ===
$stmt = $con->prepare('SELECT utilisateur_id, nom_prenom FROM utilisateurs ORDER BY nom_prenom');
$stmt->execute();
$liste_utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// === Gestion des actions (Ajout, Modification, Suppression) ===
$edit_portfolio = null;
$message = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // === Ajout ou Modification ===
        if (isset($_POST['action']) && in_array($_POST['action'], ['add', 'edit'])) {
            $code = $_POST['code'] ?? uniqid('PORT_');
            $matricule = htmlspecialchars($_POST['matricule']);
            $titre = htmlspecialchars($_POST['titre']);
            $categorie = $_POST['categorie'];
            $niveau = $_POST['niveau'];
            $annee = !empty($_POST['annee']) ? htmlspecialchars($_POST['annee']) : null;
            $date = !empty($_POST['date']) ? $_POST['date'] : null;
            $societe = !empty($_POST['societe']) ? htmlspecialchars($_POST['societe']) : null;
            $observation = !empty($_POST['observation']) ? htmlspecialchars($_POST['observation']) : null;
            $etat = $_POST['etat'] ?? 'Actif';
            $utilisateur_id = $_SESSION['utilisateur_id'];

            if (empty($matricule) || empty($titre) || empty($categorie) || empty($niveau)) {
                throw new Exception('Champs obligatoires manquants.');
            }

            if ($_POST['action'] === 'add') {
                $stmt = $con->prepare('INSERT INTO portfolio (code, matricule, titre, categorie, niveau, annee, date, societe, observation, etat, utilisateur_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$code, $matricule, $titre, $categorie, $niveau, $annee, $date, $societe, $observation, $etat, $utilisateur_id]);
                $message = 'Portfolio ajouté avec succès.';
            } else {
                $stmt = $con->prepare('UPDATE portfolio SET matricule=?, titre=?, categorie=?, niveau=?, annee=?, date=?, societe=?, observation=?, etat=?, utilisateur_id=? WHERE code=?');
                $stmt->execute([$matricule, $titre, $categorie, $niveau, $annee, $date, $societe, $observation, $etat, $utilisateur_id, $code]);
                $message = 'Portfolio modifié avec succès.';
            }

            // Audit
            $action = $_POST['action'] === 'add' ? 'Ajout' : 'Modification';
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], "$action portfolio", 'Portfolio', "$action: $code", date('Y-m-d H:i:s'), 'Succès']);
        }

        // === Suppression ===
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $code = $_POST['code'];
            $stmt = $con->prepare('DELETE FROM portfolio WHERE code = ?');
            $stmt->execute([$code]);
            $message = 'Portfolio supprimé avec succès.';
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression portfolio', 'Portfolio', "Supprimé: $code", date('Y-m-d H:i:s'), 'Succès']);
        }

        // === Édition (pré-remplissage modal) ===
        if (isset($_POST['edit_code'])) {
            $stmt = $con->prepare('SELECT * FROM portfolio WHERE code = ?');
            $stmt->execute([$_POST['edit_code']]);
            $edit_portfolio = $stmt->fetch(PDO::FETCH_ASSOC);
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
$count_sql = 'SELECT COUNT(*) FROM portfolio p';
$count_params = [];
if (!empty($utilisateur_id_filter)) {
    $count_sql .= ' WHERE p.utilisateur_id = ?';
    $count_params[] = $utilisateur_id_filter;
}
$stmt = $con->prepare($count_sql);
$stmt->execute($count_params);
$total_portfolios = $stmt->fetchColumn();
$total_pages = max(1, ceil($total_portfolios / $limit));

// === Récupérer les données avec filtre et pagination ===
$sql = 'SELECT p.*, u.nom_prenom FROM portfolio p LEFT JOIN utilisateurs u ON p.utilisateur_id = u.utilisateur_id';
$params = [];
if (!empty($utilisateur_id_filter)) {
    $sql .= ' WHERE p.utilisateur_id = ?';
    $params[] = $utilisateur_id_filter;
}
$sql .= ' ORDER BY p.date DESC, p.annee DESC LIMIT ? OFFSET ?';
$stmt = $con->prepare($sql);
$paramIndex = 1;
if (!empty($utilisateur_id_filter)) $stmt->bindValue($paramIndex++, $utilisateur_id_filter, PDO::PARAM_STR);
$stmt->bindValue($paramIndex++, $limit, PDO::PARAM_INT);
$stmt->bindValue($paramIndex++, $offset, PDO::PARAM_INT);
$stmt->execute();
$portfolios = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Portfolios des Utilisateurs</title>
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
        .badge-competences { background-color: #0366d6; }
        .badge-activites { background-color: #28a745; }
        .badge-projets { background-color: #fd7e14; }
        .badge-certification { background-color: #6f42c1; }
        .badge-debutant { background-color: #6a737d; }
        .badge-intermediaire { background-color: #fd7e14; }
        .badge-expert { background-color: #28a745; }
        .badge-actif { background-color: #28a745; }
        .badge-inactif { background-color: #dc3545; }
        .badge-en-cours { background-color: #fd7e14; }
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
                <h4 class="mb-0">Portfolios des Utilisateurs</h4>
                <button class="btn github-btn" data-bs-toggle="modal" data-bs-target="#portfolioModal" onclick="resetForm()">
                    Nouvelle entrée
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
                                <option value="">Tous (<?php echo $total_portfolios; ?>)</option>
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
                Affichage de <strong><?php echo count($portfolios); ?></strong> sur <strong><?php echo $total_portfolios; ?></strong> portfolio(s)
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
                                <th>Matricule</th>
                                <th>Titre</th>
                                <th>Catégorie</th>
                                <th>Niveau</th>
                                <th>Année</th>
                                <th>Date</th>
                                <th>Société</th>
                                <th>État</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($portfolios)): ?>
                                <tr><td colspan="10" class="text-center text-muted py-4">Aucune entrée trouvée.</td></tr>
                            <?php else: foreach ($portfolios as $p): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($p['code']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($p['matricule']); ?></td>
                                    <td><?php echo htmlspecialchars($p['titre']); ?></td>
                                    <td><span class="badge <?php echo match($p['categorie']) {
                                        'Compétences' => 'badge-competences',
                                        'Activités' => 'badge-activites',
                                        'Projets' => 'badge-projets',
                                        'Certification' => 'badge-certification',
                                        default => 'bg-secondary'
                                    }; ?>"><?php echo htmlspecialchars($p['categorie']); ?></span></td>
                                    <td><span class="badge <?php echo match($p['niveau']) {
                                        'Débutant' => 'badge-debutant',
                                        'Intermédiaire' => 'badge-intermediaire',
                                        'Expert' => 'badge-expert',
                                        default => 'bg-secondary'
                                    }; ?>"><?php echo htmlspecialchars($p['niveau']); ?></span></td>
                                    <td><?php echo htmlspecialchars($p['annee'] ?? '-'); ?></td>
                                    <td><?php echo $p['date'] ? date('d/m/Y', strtotime($p['date'])) : '-'; ?></td>
                                    <td><?php echo htmlspecialchars($p['societe'] ?? '-'); ?></td>
                                    <td><span class="badge <?php echo match($p['etat']) {
                                        'Actif' => 'badge-actif',
                                        'Inactif' => 'badge-inactif',
                                        'En cours' => 'badge-en-cours',
                                        default => 'bg-secondary'
                                    }; ?>"><?php echo htmlspecialchars($p['etat']); ?></span></td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-outline-primary btn-modifier" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($p)); ?>)">Modifier</button>
                                        <button type="button" class="btn btn-sm btn-outline-danger btn-supprimer" onclick="openDeleteModal('<?php echo $p['code']; ?>', '<?php echo htmlspecialchars($p['titre']); ?>')">Supprimer</button>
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
    <div class="modal fade" id="portfolioModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <form method="POST">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Ajouter Portfolio</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" id="formAction" value="add">
                        <input type="hidden" name="code" id="formCode">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <input type="hidden" name="utilisateur_id" value="<?php echo htmlspecialchars($utilisateur_id_filter); ?>">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Matricule <span class="text-danger">*</span></label>
                                <input type="text" name="matricule" id="formMatricule" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Titre <span class="text-danger">*</span></label>
                                <input type="text" name="titre" id="formTitre" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Catégorie <span class="text-danger">*</span></label>
                                <select name="categorie" id="formCategorie" class="form-control" required>
                                    <option value="">Choisir</option>
                                    <option value="Compétences">Compétences</option>
                                    <option value="Activités">Activités</option>
                                    <option value="Projets">Projets</option>
                                    <option value="Certification">Certification</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Niveau <span class="text-danger">*</span></label>
                                <select name="niveau" id="formNiveau" class="form-control" required>
                                    <option value="">Choisir</option>
                                    <option value="Débutant">Débutant</option>
                                    <option value="Intermédiaire">Intermédiaire</option>
                                    <option value="Expert">Expert</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Année</label>
                                <input type="text" name="annee" id="formAnnee" class="form-control" placeholder="2025">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Date</label>
                                <input type="date" name="date" id="formDate" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Société</label>
                                <input type="text" name="societe" id="formSociete" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">État</label>
                                <select name="etat" id="formEtat" class="form-control">
                                    <option value="Actif">Actif</option>
                                    <option value="Inactif">Inactif</option>
                                    <option value="En cours">En cours</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Observation</label>
                                <textarea name="observation" id="formObservation" class="form-control" rows="2"></textarea>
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
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Confirmer la suppression</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="code" id="deleteCode">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <input type="hidden" name="utilisateur_id" value="<?php echo htmlspecialchars($utilisateur_id_filter); ?>">
                        <p>Supprimer le portfolio <strong id="deleteTitre"></strong> ?</p>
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
        const modal = new bootstrap.Modal('#portfolioModal');
        const deleteModal = new bootstrap.Modal('#deleteModal');

        function resetForm() {
            document.getElementById('modalTitle').textContent = 'Ajouter Portfolio';
            document.getElementById('formAction').value = 'add';
            document.querySelector('#portfolioModal form').reset();
            document.getElementById('formCode').value = '';
        }

        function openEditModal(data) {
            document.getElementById('modalTitle').textContent = 'Modifier Portfolio';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('formCode').value = data.code;
            document.getElementById('formMatricule').value = data.matricule;
            document.getElementById('formTitre').value = data.titre;
            document.getElementById('formCategorie').value = data.categorie;
            document.getElementById('formNiveau').value = data.niveau;
            document.getElementById('formAnnee').value = data.annee || '';
            document.getElementById('formDate').value = data.date || '';
            document.getElementById('formSociete').value = data.societe || '';
            document.getElementById('formEtat').value = data.etat;
            document.getElementById('formObservation').value = data.observation || '';
            modal.show();
        }

        function openDeleteModal(code, titre) {
            document.getElementById('deleteCode').value = code;
            document.getElementById('deleteTitre').textContent = titre;
            deleteModal.show();
        }
    </script>
</body>
</html>