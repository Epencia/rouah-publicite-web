<?php
//session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add or Update Annonce
        if (isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
            $code = $_POST['code'] ?? uniqid('ANN_');
            $titre = htmlspecialchars($_POST['titre'] ?? '');
            $description = htmlspecialchars($_POST['description'] ?? '');
            $date = $_POST['date'] ?? null;
            $heure = $_POST['heure'] ?? null;
            $categorie = htmlspecialchars($_POST['categorie'] ?? '');
            $prix = htmlspecialchars($_POST['prix'] ?? '0');
            $quantite = htmlspecialchars($_POST['quantite'] ?? '0');
            $montant = htmlspecialchars($_POST['montant'] ?? '0');
            $vues = htmlspecialchars($_POST['vues'] ?? '0');
            $telephone = htmlspecialchars($_POST['telephone'] ?? '');
            $utilisateur_id = $_POST['utilisateur_id'];
            $etat = htmlspecialchars($_POST['etat'] ?? 'Actif');
            $photo = null;
            $type = !empty($_FILES['photo']['name']) ? $_FILES['photo']['type'] : null;

            // Handle photo upload
            if (!empty($_FILES['photo']['name'])) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                if (!in_array($_FILES['photo']['type'], $allowed_types)) {
                    throw new Exception('Type de fichier non autorisé. Seuls JPEG, PNG, GIF et WebP sont acceptés.');
                }
                if ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
                    throw new Exception('La taille de l\'image ne doit pas dépasser 5MB.');
                }
                $photo = file_get_contents($_FILES['photo']['tmp_name']);
            }

            // Validation
            if (empty($titre) || empty($categorie) || empty($utilisateur_id)) {
                throw new Exception('Les champs obligatoires doivent être remplis.');
            }

            if ($_POST['action'] === 'add') {
                $stmt = $con->prepare('INSERT INTO annonces (code, titre, description, date, heure, categorie, prix, quantite, montant, vues, telephone, utilisateur_id, photo, type, etat) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$code, $titre, $description, $date, $heure, $categorie, $prix, $quantite, $montant, $vues, $telephone, $utilisateur_id, $photo, $type, $etat]);

                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout annonce', 'Annonces', "Annonce ajoutée: $code", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Annonce ajoutée avec succès.';
            } else {
                $sql = 'UPDATE annonces SET titre = ?, description = ?, date = ?, heure = ?, categorie = ?, prix = ?, quantite = ?, montant = ?, vues = ?, telephone = ?, utilisateur_id = ?, etat = ?';
                $params = [$titre, $description, $date, $heure, $categorie, $prix, $quantite, $montant, $vues, $telephone, $utilisateur_id, $etat];

                if ($photo) {
                    $sql .= ', photo = ?, type = ?';
                    $params[] = $photo;
                    $params[] = $type;
                }
                $sql .= ' WHERE code = ?';
                $params[] = $code;

                $stmt = $con->prepare($sql);
                $stmt->execute($params);

                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Modification annonce', 'Annonces', "Annonce modifiée: $code", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Annonce modifiée avec succès.';
            }
        }

        // Delete Annonce
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $code = $_POST['code'];
            $stmt = $con->prepare('DELETE FROM annonces WHERE code = ?');
            $stmt->execute([$code]);

            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression annonce', 'Annonces', "Annonce supprimée: $code", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Annonce supprimée avec succès.';
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch annonce for editing
$edit_annonce = null;
if (isset($_POST['edit_code'])) {
    $stmt = $con->prepare('SELECT * FROM annonces WHERE code = ?');
    $stmt->execute([$_POST['edit_code']]);
    $edit_annonce = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Récupérer utilisateurs
$stmt = $con->prepare('SELECT utilisateur_id, nom_prenom FROM utilisateurs ORDER BY nom_prenom');
$stmt->execute();
$utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pagination & Search
$search = $_POST['search'] ?? '';
$selected_user = $_POST['selected_user'] ?? '';
$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$where = 'WHERE 1=1';
$params = [];
if (!empty($search)) {
    $where .= ' AND (a.titre LIKE ? OR a.description LIKE ? OR a.categorie LIKE ?)';
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}
if (!empty($selected_user)) {
    $where .= ' AND a.utilisateur_id = ?';
    $params[] = $selected_user;
}

$countStmt = $con->prepare("SELECT COUNT(*) FROM annonces a $where");
$countStmt->execute($params);
$totalAnnonces = $countStmt->fetchColumn();
$totalPages = ceil($totalAnnonces / $limit);

$query = "SELECT a.*, u.nom_prenom 
          FROM annonces a 
          LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id 
          $where 
          ORDER BY a.date DESC, a.heure DESC 
          LIMIT $limit OFFSET $offset";
$stmt = $con->prepare($query);
$stmt->execute($params);
$annonces = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Catalogue des annonces</title>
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

        .github-main { margin-left: 280px; padding: 0; background-color: var(--light-bg); flex: 1; display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        .github-content { padding: 24px; overflow-y: auto; margin-top: 70px; height: calc(100vh - 70px); }
        .github-header { padding-bottom: 16px; border-bottom: 1px solid var(--light-border); margin-bottom: 24px; }
        .github-card { background-color: var(--light-card-bg); border: 1px solid var(--light-border); border-radius: 8px; padding: 16px; transition: all 0.2s ease; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .github-card:hover { border-color: var(--light-blue); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .github-btn { background-color: var(--light-green); color: white; border: 1px solid rgba(27,31,36,0.15); border-radius: 6px; padding: 6px 12px; font-size: 13px; font-weight: 500; transition: all 0.2s ease; }
        .github-btn:hover { background-color: #2ea043; }
        .github-btn-outline { background-color: transparent; color: var(--light-text); border: 1px solid var(--light-border); border-radius: 6px; padding: 6px 12px; font-size: 13px; font-weight: 500; }
        .github-btn-outline:hover { background-color: var(--light-hover); }
        .github-btn-danger { background-color: #cf222e; color: white; border-radius: 6px; padding: 6px 12px; font-size: 13px; font-weight: 500; }
        .github-btn-danger:hover { background-color: #dc3545; }
        .github-btn-warning { background-color: #d4a72c; color: white; border-radius: 6px; padding: 6px 12px; font-size: 13px; font-weight: 500; }
        .github-btn-warning:hover { background-color: #e0b429; }

        .table-container { background: white; border-radius: 8px; border: 1px solid var(--light-border); overflow: hidden; }
        .table th { background-color: var(--light-hover); border-bottom: 2px solid var(--light-border); font-weight: 600; font-size: 14px; }
        .table td { font-size: 13px; vertical-align: middle; }
        .article-image-sm { width: 50px; height: 50px; border-radius: 4px; object-fit: cover; border: 1px solid var(--light-border); }
        .badge-success { background-color: var(--light-green); }
        .badge-danger { background-color: #cf222e; }
        .pagination-container { background: white; border: 1px solid var(--light-border); border-top: none; border-radius: 0 0 8px 8px; padding: 16px; }
        .page-link { color: var(--light-text); border: 1px solid var(--light-border); }
        .page-link:hover { background-color: var(--light-hover); }
        .page-item.active .page-link { background-color: var(--light-green); border-color: var(--light-green); }
        .price-tag { font-weight: bold; color: var(--light-green); }

        @media (max-width: 991.98px) { .github-main { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Catalogue des annonces</h4>
                <button class="github-btn" data-bs-toggle="modal" data-bs-target="#annonceModal">
                    <i class="bi bi-plus-circle me-1"></i> Ajouter une annonce
                </button>
            </div>

            <?php if (isset($message)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Search & Filter -->
            <div class="github-card mb-4">
                <form method="POST" class="row align-items-center">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="selected_user" class="form-label">Filtrer par utilisateur</label>
                            <select class="form-control" id="selected_user" name="selected_user">
                                <option value="">Tous les utilisateurs</option>
                                <?php foreach ($utilisateurs as $u): ?>
                                    <option value="<?php echo htmlspecialchars($u['utilisateur_id']); ?>" <?php echo $selected_user === $u['utilisateur_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($u['nom_prenom']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="search" class="form-label">Recherche</label>
                            <div class="input-group">
                                <input type="text" class="form-control" name="search" placeholder="Titre, description, catégorie..." value="<?php echo htmlspecialchars($search); ?>">
                                <button class="btn github-btn-outline" type="submit" name="search_action">
                                    <i class="bi bi-search"></i> Rechercher
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 text-end">
                        <div class="mb-3">
                            <label class="form-label">&nbsp;</label>
                            <div><span class="text-muted"><?php echo $totalAnnonces; ?> annonce(s)</span></div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Annonces Table -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Titre</th>
                                <th>Catégorie</th>
                                <th>Prix</th>
                                <th>Quantité</th>
                                <th>Date</th>
                                <th>Heure</th>
                                <th>Vues</th>
                                <th>Créé par</th>
                                <th>État</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($annonces)): ?>
                                <tr><td colspan="11" class="text-center text-muted py-4">Aucune annonce trouvée</td></tr>
                            <?php else: ?>
                                <?php foreach ($annonces as $a): ?>
                                    <tr>
                                        <td>
                                            <?php if ($a['photo']): ?>
                                                <img src="data:<?php echo htmlspecialchars($a['type']); ?>;base64,<?php echo base64_encode($a['photo']); ?>" class="article-image-sm">
                                            <?php else: ?>
                                                <div class="article-image-sm bg-light d-flex align-items-center justify-content-center">
                                                    <i class="bi bi-image text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?php echo htmlspecialchars($a['titre']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($a['categorie']); ?></td>
                                        <td><span class="price-tag"><?php echo htmlspecialchars($a['prix']); ?></span></td>
                                        <td><span class="badge <?php echo $a['quantite'] > 0 ? 'badge-success' : 'badge-danger'; ?>"><?php echo htmlspecialchars($a['quantite']); ?></span></td>
                                        <td><?php echo $a['date'] ? date('d/m/Y', strtotime($a['date'])) : '-'; ?></td>
                                        <td><?php echo $a['heure'] ?? '-'; ?></td>
                                        <td><?php echo htmlspecialchars($a['vues'] ?? '0'); ?></td>
                                        <td><small><?php echo htmlspecialchars($a['nom_prenom'] ?? 'N/A'); ?></small></td>
                                        <td>
                                            <span class="badge <?php echo $a['etat'] === 'Actif' ? 'badge-success' : 'badge-danger'; ?>">
                                                <?php echo htmlspecialchars($a['etat']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="edit_code" value="<?php echo $a['code']; ?>">
                                                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                                    <input type="hidden" name="selected_user" value="<?php echo htmlspecialchars($selected_user); ?>">
                                                    <input type="hidden" name="page" value="<?php echo $page; ?>">
                                                    <button type="submit" class="btn github-btn-warning"><i class="bi bi-pencil"></i></button>
                                                </form>
                                                <button type="button" class="btn github-btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal"
                                                        data-code="<?php echo $a['code']; ?>" data-titre="<?php echo htmlspecialchars($a['titre']); ?>">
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
                    <nav>
                        <ul class="pagination justify-content-center mb-0">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="page" value="<?php echo $page - 1; ?>">
                                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                    <input type="hidden" name="selected_user" value="<?php echo htmlspecialchars($selected_user); ?>">
                                    <button type="submit" class="page-link"><i class="bi bi-chevron-left"></i></button>
                                </form>
                            </li>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="page" value="<?php echo $i; ?>">
                                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                        <input type="hidden" name="selected_user" value="<?php echo htmlspecialchars($selected_user); ?>">
                                        <button type="submit" class="page-link"><?php echo $i; ?></button>
                                    </form>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="page" value="<?php echo $page + 1; ?>">
                                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                    <input type="hidden" name="selected_user" value="<?php echo htmlspecialchars($selected_user); ?>">
                                    <button type="submit" class="page-link"><i class="bi bi-chevron-right"></i></button>
                                </form>
                            </li>
                        </ul>
                    </nav>
                    <div class="text-center text-muted mt-2">
                        Page <?php echo $page; ?> sur <?php echo $totalPages; ?> (<?php echo $totalAnnonces; ?> annonce(s))
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Add/Edit Modal -->
    <div class="modal fade" id="annonceModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $edit_annonce ? 'Modifier Annonce' : 'Ajouter Annonce'; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?php echo $edit_annonce ? 'edit' : 'add'; ?>">
                        <input type="hidden" name="code" value="<?php echo $edit_annonce['code'] ?? ''; ?>">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="selected_user" value="<?php echo htmlspecialchars($selected_user); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Titre <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="titre" value="<?php echo $edit_annonce['titre'] ?? ''; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Catégorie <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="categorie" value="<?php echo $edit_annonce['categorie'] ?? ''; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Prix</label>
                                    <input type="text" class="form-control" name="prix" value="<?php echo $edit_annonce['prix'] ?? '0'; ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Quantité</label>
                                    <input type="number" class="form-control" name="quantite" min="0" value="<?php echo $edit_annonce['quantite'] ?? '0'; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Utilisateur <span class="text-danger">*</span></label>
                                    <select class="form-control" name="utilisateur_id" required>
                                        <option value="">Sélectionner</option>
                                        <?php foreach ($utilisateurs as $u): ?>
                                            <option value="<?php echo $u['utilisateur_id']; ?>" <?php echo ($edit_annonce['utilisateur_id'] ?? '') === $u['utilisateur_id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($u['nom_prenom']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Date</label>
                                    <input type="date" class="form-control" name="date" value="<?php echo $edit_annonce['date'] ?? ''; ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Heure</label>
                                    <input type="time" class="form-control" name="heure" value="<?php echo $edit_annonce['heure'] ?? ''; ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">État</label>
                                    <select class="form-control" name="etat">
                                        <option value="Actif" <?php echo ($edit_annonce['etat'] ?? 'Actif') === 'Actif' ? 'selected' : ''; ?>>Actif</option>
                                        <option value="Inactif" <?php echo ($edit_annonce['etat'] ?? '') === 'Inactif' ? 'selected' : ''; ?>>Inactif</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3"><?php echo $edit_annonce['description'] ?? ''; ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Téléphone</label>
                            <input type="text" class="form-control" name="telephone" value="<?php echo $edit_annonce['telephone'] ?? ''; ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Image</label>
                            <input type="file" class="form-control" name="photo" accept="image/*">
                            <div class="form-text">JPEG, PNG, GIF, WebP (max 5MB)</div>
                            <?php if ($edit_annonce && $edit_annonce['photo']): ?>
                                <div class="mt-2">
                                    <img src="data:<?php echo htmlspecialchars($edit_annonce['type']); ?>;base64,<?php echo base64_encode($edit_annonce['photo']); ?>" style="max-width: 200px; border-radius: 4px;">
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn github-btn-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn"><?php echo $edit_annonce ? 'Modifier' : 'Ajouter'; ?></button>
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
                        <input type="hidden" name="selected_user" value="<?php echo htmlspecialchars($selected_user); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <p>Supprimer l'annonce <strong id="deleteTitre"></strong> ?</p>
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
        <?php if ($edit_annonce): ?>
        document.addEventListener('DOMContentLoaded', () => new bootstrap.Modal('#annonceModal').show());
        <?php endif; ?>

        document.getElementById('deleteModal').addEventListener('show.bs.modal', function (e) {
            const btn = e.relatedTarget;
            this.querySelector('#deleteCode').value = btn.dataset.code;
            this.querySelector('#deleteTitre').textContent = btn.dataset.titre;
        });
    </script>
</body>
</html>