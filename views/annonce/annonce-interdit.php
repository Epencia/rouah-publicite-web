<?php
// session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add or Update Annonce (forcer état = Interdit)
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
            $utilisateur_id = $_SESSION['utilisateur_id'];
            $etat = 'Interdit'; // Forcé à Interdit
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
            if (empty($titre) || empty($categorie)) {
                throw new Exception('Les champs obligatoires doivent être remplis.');
            }

            if ($_POST['action'] === 'add') {
                $stmt = $con->prepare('INSERT INTO annonces (code, titre, description, date, heure, categorie, prix, quantite, montant, vues, telephone, utilisateur_id, photo, type, etat) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$code, $titre, $description, $date, $heure, $categorie, $prix, $quantite, $montant, $vues, $telephone, $utilisateur_id, $photo, $type, $etat]);

                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout annonce', 'Annonces', "Annonce interdite ajoutée: $code", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Annonce interdite ajoutée avec succès.';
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
                $stmt->execute([$_SESSION['utilisateur_id'], 'Modification annonce', 'Annonces', "Annonce interdite modifiée: $code", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Annonce interdite modifiée avec succès.';
            }
        }

        // Delete Annonce
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $code = $_POST['code'];
            $stmt = $con->prepare('DELETE FROM annonces WHERE code = ?');
            $stmt->execute([$code]);

            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression annonce', 'Annonces', "Annonce interdite supprimée: $code", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Annonce interdite supprimée avec succès.';
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch annonce for editing (seulement si Interdit)
$edit_annonce = null;
if (isset($_POST['edit_code'])) {
    $stmt = $con->prepare('SELECT a.*, u.nom_prenom 
                           FROM annonces a 
                           LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id 
                           WHERE a.code = ? AND a.etat = "Interdit"');
    $stmt->execute([$_POST['edit_code']]);
    $edit_annonce = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Fetch utilisateurs
$stmt = $con->prepare('SELECT utilisateur_id, nom_prenom FROM utilisateurs WHERE etat = "Actif" ORDER BY nom_prenom');
$stmt->execute();
$utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// === FILTRES ===
$etat_filter = "Interdit"; // Fixe

// Filtre de dates
$date_debut = $_POST['date_debut'] ?? '';
$date_fin = $_POST['date_fin'] ?? '';

// Pagination
$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// === Construction WHERE ===
$where_conditions = ["a.etat = ?"];
$params = [$etat_filter];

if (!empty($date_debut) && !empty($date_fin)) {
    $where_conditions[] = "a.date BETWEEN ? AND ?";
    $params[] = $date_debut;
    $params[] = $date_fin;
} elseif (!empty($date_debut)) {
    $where_conditions[] = "a.date >= ?";
    $params[] = $date_debut;
} elseif (!empty($date_fin)) {
    $where_conditions[] = "a.date <= ?";
    $params[] = $date_fin;
}

$where = 'WHERE ' . implode(' AND ', $where_conditions);

// === Compter les annonces interdites filtrées ===
$countStmt = $con->prepare("SELECT COUNT(*) FROM annonces a 
                           LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id 
                           $where");
$countStmt->execute($params);
$totalAnnonces = $countStmt->fetchColumn();
$totalPages = ceil($totalAnnonces / $limit);

// === Récupérer les annonces interdites ===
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
    <title>Rouah | Annonces Interdites</title>
    <?php include 'config/content.php'; ?>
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
            --light-orange: #fd7e14;
            --light-purple: #6f42c1;
            --light-red: #cf222e;
            --light-black: #1a1a1a;
        }

        .github-main { margin-left: 280px; padding: 0; background-color: var(--light-bg); flex: 1; display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        .github-content { padding: 24px; overflow-y: auto; margin-top: 70px; height: calc(100vh - 70px); }
        .github-header { padding-bottom: 16px; border-bottom: 1px solid var(--light-border); margin-bottom: 24px; }
        .github-card { background-color: var(--light-card-bg); border: 1px solid var(--light-border); border-radius: 8px; padding: 16px; transition: all 0.2s ease; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .github-card:hover { border-color: var(--light-red); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .github-btn { background-color: var(--light-green); color: white; border: 1px solid rgba(27,31,36,0.15); border-radius: 6px; padding: 5px 10px; font-size: 12px; font-weight: 500; transition: all 0.2s ease; }
        .github-btn:hover { background-color: #2ea043; }
        .github-btn-outline { background-color: transparent; color: var(--light-text); border: 1px solid var(--light-border); border-radius: 6px; padding: 5px 10px; font-size: 12px; font-weight: 500; }
        .github-btn-outline:hover { background-color: var(--light-hover); }
        .github-btn-danger { background-color: var(--light-red); color: white; border-radius: 6px; padding: 5px 10px; font-size: 12px; font-weight: 500; }
        .github-btn-danger:hover { background-color: #dc3545; }
        .github-btn-warning { background-color: #d4a72c; color: white; border-radius: 6px; padding: 5px 10px; font-size: 12px; font-weight: 500; }
        .github-btn-warning:hover { background-color: #e0b429; }

        .table-container { background: #fff8f8; border-radius: 8px; border: 1px solid #f5c6cb; overflow: hidden; }
        .table th { background-color: #f8d7da; border-bottom: 2px solid #f5c6cb; font-weight: 600; font-size: 14px; color: var(--light-red); }
        .table td { font-size: 13px; vertical-align: middle; }
        .article-image-sm { width: 50px; height: 50px; border-radius: 4px; object-fit: cover; border: 1px solid #f5c6cb; filter: grayscale(100%) opacity(0.5); }
        .badge-danger { background-color: var(--light-red); font-weight: 600; }
        .badge-blocked { background-color: var(--light-black); color: white; font-weight: 600; }
        .pagination-container { background: #fff8f8; border: 1px solid #f5c6cb; border-top: none; border-radius: 0 0 8px 8px; padding: 16px; }
        .page-link { color: var(--light-red); border: 1px solid #f5c6cb; }
        .page-link:hover { background-color: #f8d7da; }
        .page-item.active .page-link { background-color: var(--light-red); border-color: var(--light-red); }
        .price-tag { font-weight: bold; color: var(--light-text-secondary); text-decoration: line-through; }
        .annonce-code { font-weight: bold; color: var(--light-red); text-shadow: 0 0 1px rgba(207,34,46,0.3); }

        .blocked-overlay {
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(207,34,46,0.9);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
            pointer-events: none;
            z-index: 10;
        }

        @media (max-width: 991.98px) { .github-main { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0 text-danger">
                    <i class="bi bi-shield-fill-exclamation"></i> Annonces Interdites
                </h4>
                <button class="github-btn" data-bs-toggle="modal" data-bs-target="#annonceModal">
                    Ajouter
                </button>
            </div>

            <?php if (isset($message)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Date Filter -->
            <div class="github-card mb-4" style="border-color: #f5c6cb;">
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label">Date début</label>
                        <input type="date" class="form-control" name="date_debut" value="<?php echo htmlspecialchars($date_debut); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Date fin</label>
                        <input type="date" class="form-control" name="date_fin" value="<?php echo htmlspecialchars($date_fin); ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn github-btn w-100">Filtrer</button>
                    </div>
                    <div class="col-md-2 text-end">
                        <a href="?" class="btn github-btn-outline w-100">Réinitialiser</a>
                    </div>
                    <div class="col-12 text-end text-danger small">
                        <?php echo $totalAnnonces; ?> annonce(s) interdite(s)
                    </div>
                </form>
            </div>

            <!-- Table -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Image</th>
                                <th>Titre</th>
                                <th>Catégorie</th>
                                <th>Prix</th>
                                <th>Quantité</th>
                                <th>Date/Heure</th>
                                <th>Vues</th>
                                <th>Téléphone</th>
                                <th>Créé par</th>
                                <th>État</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($annonces)): ?>
                                <tr>
                                    <td colspan="12" class="text-center text-muted py-4">
                                        Aucune annonce interdite trouvée
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($annonces as $a): ?>
                                    <tr style="background-color: #fff5f5; opacity: 0.8;">
                                        <td><span class="annonce-code"><?php echo htmlspecialchars($a['code']); ?></span></td>
                                        <td style="position: relative;">
                                            <?php if ($a['photo']): ?>
                                                <img src="data:<?php echo htmlspecialchars($a['type']); ?>;base64,<?php echo base64_encode($a['photo']); ?>" class="article-image-sm">
                                                <div class="blocked-overlay">BLOQUÉ</div>
                                            <?php else: ?>
                                                <div class="article-image-sm bg-light d-flex align-items-center justify-content-center">
                                                    <i class="bi bi-image text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?php echo htmlspecialchars($a['titre']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($a['categorie']); ?></td>
                                        <td><span class="price-tag"><?php echo htmlspecialchars($a['prix']); ?></span></td>
                                        <td><span class="badge badge-danger">0</span></td>
                                        <td><small><?php echo $a['date'] ? date('d/m/Y', strtotime($a['date'])) : '-'; ?><br><?php echo $a['heure'] ?? '-'; ?></small></td>
                                        <td><span class="text-muted"><?php echo htmlspecialchars($a['vues'] ?? '0'); ?></span></td>
                                        <td><span class="text-muted"><?php echo htmlspecialchars($a['telephone'] ?? '-'); ?></span></td>
                                        <td><small class="text-danger"><?php echo htmlspecialchars($a['nom_prenom'] ?? 'N/A'); ?></small></td>
                                        <td>
                                            <span class="badge badge-blocked">
                                                <i class="bi bi-slash-circle"></i> INTERDIT
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="edit_code" value="<?php echo $a['code']; ?>">
                                                    <input type="hidden" name="date_debut" value="<?php echo htmlspecialchars($date_debut); ?>">
                                                    <input type="hidden" name="date_fin" value="<?php echo htmlspecialchars($date_fin); ?>">
                                                    <button type="submit" class="btn github-btn-warning">Modifier</button>
                                                </form>
                                                <button type="button" class="btn github-btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal"
                                                        data-code="<?php echo $a['code']; ?>" data-titre="<?php echo htmlspecialchars($a['titre']); ?>">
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
                    <nav>
                        <ul class="pagination justify-content-center mb-0">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="page" value="<?php echo $page - 1; ?>">
                                    <input type="hidden" name="date_debut" value="<?php echo htmlspecialchars($date_debut); ?>">
                                    <input type="hidden" name="date_fin" value="<?php echo htmlspecialchars($date_fin); ?>">
                                    <button type="submit" class="page-link">Précédent</button>
                                </form>
                            </li>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="page" value="<?php echo $i; ?>">
                                        <input type="hidden" name="date_debut" value="<?php echo htmlspecialchars($date_debut); ?>">
                                        <input type="hidden" name="date_fin" value="<?php echo htmlspecialchars($date_fin); ?>">
                                        <button type="submit" class="page-link"><?php echo $i; ?></button>
                                    </form>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="page" value="<?php echo $page + 1; ?>">
                                    <input type="hidden" name="date_debut" value="<?php echo htmlspecialchars($date_debut); ?>">
                                    <input type="hidden" name="date_fin" value="<?php echo htmlspecialchars($date_fin); ?>">
                                    <button type="submit" class="page-link">Suivant</button>
                                </form>
                            </li>
                        </ul>
                    </nav>
                    <div class="text-center text-danger mt-2">
                        Page <?php echo $page; ?> sur <?php echo $totalPages; ?> (<?php echo $totalAnnonces; ?> interdite(s))
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Add/Edit Modal -->
    <div class="modal fade" id="annonceModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content border-danger">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-shield-fill-exclamation"></i>
                        <?php echo $edit_annonce ? 'Modifier Annonce Interdite' : 'Ajouter Annonce Interdite'; ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?php echo $edit_annonce ? 'edit' : 'add'; ?>">
                        <input type="hidden" name="code" value="<?php echo $edit_annonce['code'] ?? ''; ?>">
                        <input type="hidden" name="date_debut" value="<?php echo htmlspecialchars($date_debut); ?>">
                        <input type="hidden" name="date_fin" value="<?php echo htmlspecialchars($date_fin); ?>">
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
                                    <label class="form-label">Date</label>
                                    <input type="date" class="form-control" name="date" value="<?php echo $edit_annonce['date'] ?? ''; ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Heure</label>
                                    <input type="time" class="form-control" name="heure" value="<?php echo $edit_annonce['heure'] ?? ''; ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Téléphone</label>
                                    <input type="text" class="form-control" name="telephone" value="<?php echo $edit_annonce['telephone'] ?? ''; ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Vues</label>
                                    <input type="number" class="form-control" name="vues" min="0" value="<?php echo $edit_annonce['vues'] ?? '0'; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3"><?php echo $edit_annonce['description'] ?? ''; ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Image</label>
                            <input type="file" class="form-control" name="photo" accept="image/*">
                            <div class="form-text">JPEG, PNG, GIF, WebP (max 5MB)</div>
                            <?php if ($edit_annonce && $edit_annonce['photo']): ?>
                                <div class="mt-2 position-relative">
                                    <img src="data:<?php echo htmlspecialchars($edit_annonce['type']); ?>;base64,<?php echo base64_encode($edit_annonce['photo']); ?>" style="max-width: 200px; border-radius: 4px; filter: grayscale(100%) opacity(0.5);">
                                    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: rgba(207,34,46,0.9); color: white; padding: 6px 12px; border-radius: 4px; font-weight: bold;">BLOQUÉ</div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="alert alert-danger mt-3">
                            <strong>Attention :</strong> Cette annonce est <strong>INTERDITE</strong> et ne sera visible par personne.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn github-btn-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn-danger">
                            <?php echo $edit_annonce ? 'Modifier' : 'Ajouter'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content border-danger">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Confirmer la suppression</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="code" id="deleteCode">
                        <input type="hidden" name="date_debut" value="<?php echo htmlspecialchars($date_debut); ?>">
                        <input type="hidden" name="date_fin" value="<?php echo htmlspecialchars($date_fin); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <p>Supprimer définitivement l'annonce interdite <strong id="deleteTitre"></strong> ?</p>
                        <p class="text-danger"><small>Action irréversible. L'annonce sera effacée à jamais.</small></p>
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