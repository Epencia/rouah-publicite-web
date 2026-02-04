<?php
//session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add or Update Annonce
        if (isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
            $code = $_POST['code'] ?? uniqid('ANN_');
            $titre = htmlspecialchars($_POST['titre']);
            $description = htmlspecialchars($_POST['description']);
            $date = htmlspecialchars($_POST['date']);
            $heure = htmlspecialchars($_POST['heure']);
            $categorie = htmlspecialchars($_POST['categorie']);
            $prix = htmlspecialchars($_POST['prix'] ?? '0');
            $quantite = htmlspecialchars($_POST['quantite'] ?? '1');
            $montant = htmlspecialchars($_POST['montant'] ?? '0');
            $vues = htmlspecialchars($_POST['vues'] ?? '0');
            $telephone = htmlspecialchars($_POST['telephone']);
            $utilisateur_id = $_SESSION['utilisateur_id'];
            $etat = htmlspecialchars($_POST['etat']);
            $photo = null;
            $type = !empty($_FILES['photo']['name']) ? $_FILES['photo']['type'] : null;

            // Handle photo upload
            if (!empty($_FILES['photo']['name'])) {
                $photo = file_get_contents($_FILES['photo']['tmp_name']);
            }

            // Calculate montant if not provided
            if (empty($montant) && !empty($prix) && !empty($quantite)) {
                $montant = $prix * $quantite;
            }

            // Validate inputs
            if (empty($titre) || empty($date) || empty($categorie) || empty($etat)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }

            if (!empty($prix) && !is_numeric($prix)) {
                throw new Exception('Le prix doit être un nombre.');
            }

            if (!empty($quantite) && !is_numeric($quantite)) {
                throw new Exception('La quantité doit être un nombre.');
            }

            // Check for unique code
            $stmt = $con->prepare('SELECT COUNT(*) FROM annonces WHERE code = ? AND code != ?');
            $stmt->execute([$code, $code]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Code déjà utilisé.');
            }

            if ($_POST['action'] === 'add') {
                // Insert new annonce
                $stmt = $con->prepare('INSERT INTO annonces (code, titre, description, date, heure, categorie, prix, quantite, montant, vues, telephone, utilisateur_id, photo, type, etat) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$code, $titre, $description, $date, $heure, $categorie, $prix, $quantite, $montant, $vues, $telephone, $utilisateur_id, $photo, $type, $etat]);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout annonce', 'Annonces', "Annonce ajoutée: $code", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Annonce ajoutée avec succès.';
            } else {
                // Update existing annonce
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

                // Log audit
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

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression annonce', 'Annonces', "Annonce supprimée: $code", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Annonce supprimée avec succès.';
        }

        // Search Annonce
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

// Fetch annonce data for editing
$edit_annonce = null;
if (isset($_POST['edit_annonce_code'])) {
    $stmt = $con->prepare('SELECT * FROM annonces WHERE code = ?');
    $stmt->execute([$_POST['edit_annonce_code']]);
    $edit_annonce = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Pagination parameters
$search = $_POST['search'] ?? '';
$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$limit = 10; // Number of records per page
$offset = ($page - 1) * $limit;

// Build query for annonces with search and pagination
$where = '';
$params = [];
if (!empty($search)) {
    $where = 'WHERE titre LIKE ? OR description LIKE ? OR code LIKE ? OR categorie LIKE ?';
    $searchTerm = "%$search%";
    $params = array_fill(0, 4, $searchTerm);
}

// Get total count for pagination
$countStmt = $con->prepare("SELECT COUNT(*) FROM annonces $where");
$countStmt->execute($params);
$totalAnnonces = $countStmt->fetchColumn();
$totalPages = ceil($totalAnnonces / $limit);

// Fetch annonces with pagination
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
    <title>Rouah | Liste des annonces</title>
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

        .annonce-image-sm {
            width: 50px;
            height: 50px;
            border-radius: 4px;
            object-fit: cover;
            border: 1px solid var(--light-border);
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

        .views-count {
            color: var(--light-text-secondary);
            font-size: 11px;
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
                <h4 class="mb-0">Liste des annonces</h4>
                <div>
                    <button class="github-btn" data-bs-toggle="modal" data-bs-target="#annonceModal">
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
                            <input type="text" class="form-control" name="search" placeholder="Rechercher par titre, description, code ou catégorie..." value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn github-btn-outline" type="submit" name="search_action">
                                <i class="bi bi-search"></i> Rechercher
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4 text-end">
                        <span class="text-muted"><?php echo $totalAnnonces; ?> annonce(s) trouvée(s)</span>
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
                                <th>Code</th>
                                <th>Titre</th>
                                <th>Description</th>
                                <th>Date/Heure</th>
                                <th>Catégorie</th>
                                <th>Prix</th>
                                <th>Quantité</th>
                                <th>Montant</th>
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
                                    <td colspan="14" class="text-center text-muted py-4">
                                        <i class="bi bi-megaphone display-4 d-block mb-2"></i>
                                        Aucune annonce trouvée
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($annonces as $annonce): ?>
                                    <tr>
                                        <td>
                                            <?php if ($annonce['photo']): ?>
                                                <img src="data:<?php echo htmlspecialchars($annonce['type']); ?>;base64,<?php echo base64_encode($annonce['photo']); ?>" alt="Image annonce" class="annonce-image-sm">
                                            <?php else: ?>
                                                <div class="annonce-image-sm bg-light d-flex align-items-center justify-content-center">
                                                    <i class="bi bi-image text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?php echo htmlspecialchars($annonce['code']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($annonce['titre']); ?></td>
                                        <td>
                                            <?php 
                                            $description = htmlspecialchars($annonce['description']);
                                            echo strlen($description) > 30 ? substr($description, 0, 30) . '...' : $description;
                                            ?>
                                        </td>
                                        <td>
                                            <small>
                                                <?php echo date('d/m/Y', strtotime($annonce['date'])); ?><br>
                                                <?php echo $annonce['heure']; ?>
                                            </small>
                                        </td>
                                        <td>
                                            <span class="badge badge-primary"><?php echo htmlspecialchars($annonce['categorie']); ?></span>
                                        </td>
                                        <td>
                                            <span class="price-tag"><?php echo htmlspecialchars($annonce['prix']); ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars($annonce['quantite']); ?></td>
                                        <td>
                                            <span class="price-tag"><?php echo htmlspecialchars($annonce['montant']); ?></span>
                                        </td>
                                        <td>
                                            <span class="views-count">
                                                <i class="bi bi-eye"></i> <?php echo htmlspecialchars($annonce['vues']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($annonce['telephone']); ?></td>
                                        <td>
                                            <small><?php echo htmlspecialchars($annonce['nom_prenom'] ?? 'N/A'); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $annonce['etat'] === 'Actif' ? 'badge-success' : 'badge-danger'; ?>">
                                                <?php echo htmlspecialchars($annonce['etat']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="edit_annonce_code" value="<?php echo $annonce['code']; ?>">
                                                    <button type="submit" class="btn github-btn-warning">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                </form>
                                                <button type="button" class="btn github-btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" data-annonce-code="<?php echo $annonce['code']; ?>" data-annonce-titre="<?php echo htmlspecialchars($annonce['titre']); ?>">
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
                        (<?php echo $totalAnnonces; ?> annonce(s) au total)
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Add/Edit Annonce Modal -->
    <div class="modal fade" id="annonceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $edit_annonce ? 'Modifier Annonce' : 'Ajouter Annonce'; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?php echo $edit_annonce ? 'edit' : 'add'; ?>">
                        <input type="hidden" name="code" value="<?php echo $edit_annonce['code'] ?? ''; ?>">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="code" class="form-label">Code</label>
                                    <input type="text" class="form-control" id="code" name="code" value="<?php echo $edit_annonce['code'] ?? ''; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="titre" class="form-label">Titre <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="titre" name="titre" value="<?php echo $edit_annonce['titre'] ?? ''; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="date" class="form-label">Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="date" name="date" value="<?php echo $edit_annonce['date'] ?? date('Y-m-d'); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="heure" class="form-label">Heure</label>
                                    <input type="time" class="form-control" id="heure" name="heure" value="<?php echo $edit_annonce['heure'] ?? date('H:i'); ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="categorie" class="form-label">Catégorie <span class="text-danger">*</span></label>
                                    <select class="form-control" id="categorie" name="categorie" required>
                                        <option value="">Sélectionnez une catégorie</option>
                                        <option value="Immobilier" <?php echo ($edit_annonce['categorie'] ?? '') === 'Immobilier' ? 'selected' : ''; ?>>Immobilier</option>
                                        <option value="Véhicules" <?php echo ($edit_annonce['categorie'] ?? '') === 'Véhicules' ? 'selected' : ''; ?>>Véhicules</option>
                                        <option value="Électronique" <?php echo ($edit_annonce['categorie'] ?? '') === 'Électronique' ? 'selected' : ''; ?>>Électronique</option>
                                        <option value="Mode" <?php echo ($edit_annonce['categorie'] ?? '') === 'Mode' ? 'selected' : ''; ?>>Mode</option>
                                        <option value="Services" <?php echo ($edit_annonce['categorie'] ?? '') === 'Services' ? 'selected' : ''; ?>>Services</option>
                                        <option value="Autre" <?php echo ($edit_annonce['categorie'] ?? '') === 'Autre' ? 'selected' : ''; ?>>Autre</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="prix" class="form-label">Prix</label>
                                    <input type="number" class="form-control" id="prix" name="prix" step="0.01" min="0" value="<?php echo $edit_annonce['prix'] ?? '0'; ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="quantite" class="form-label">Quantité</label>
                                    <input type="number" class="form-control" id="quantite" name="quantite" min="1" value="<?php echo $edit_annonce['quantite'] ?? '1'; ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="telephone" class="form-label">Téléphone</label>
                                    <input type="text" class="form-control" id="telephone" name="telephone" value="<?php echo $edit_annonce['telephone'] ?? ''; ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"><?php echo $edit_annonce['description'] ?? ''; ?></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="etat" class="form-label">État <span class="text-danger">*</span></label>
                                    <select class="form-control" id="etat" name="etat" required>
                                        <option value="Actif" <?php echo ($edit_annonce['etat'] ?? '') === 'Actif' ? 'selected' : ''; ?>>Actif</option>
                                        <option value="Inactif" <?php echo ($edit_annonce['etat'] ?? '') === 'Inactif' ? 'selected' : ''; ?>>Inactif</option>
                                        <option value="Archivé" <?php echo ($edit_annonce['etat'] ?? '') === 'Archivé' ? 'selected' : ''; ?>>Archivé</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="photo" class="form-label">Photo</label>
                                    <input type="file" class="form-control" id="photo" name="photo" accept="image/*">
                                    <?php if ($edit_annonce && $edit_annonce['photo']): ?>
                                        <div class="mt-2">
                                            <img src="data:<?php echo htmlspecialchars($edit_annonce['type']); ?>;base64,<?php echo base64_encode($edit_annonce['photo']); ?>" alt="Photo annonce" style="max-width: 100px; border-radius: 4px;">
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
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
                        <input type="hidden" name="code" id="deleteAnnonceCode">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <p>Êtes-vous sûr de vouloir supprimer l'annonce <strong id="deleteAnnonceTitre"></strong> ?</p>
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
        // Auto-open modal if in edit mode
        <?php if (isset($edit_annonce)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                var modal = new bootstrap.Modal(document.getElementById('annonceModal'));
                modal.show();
            });
        <?php endif; ?>

        // Handle delete modal
        var deleteModal = document.getElementById('deleteModal');
        deleteModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var annonceCode = button.getAttribute('data-annonce-code');
            var annonceTitre = button.getAttribute('data-annonce-titre');
            
            document.getElementById('deleteAnnonceCode').value = annonceCode;
            document.getElementById('deleteAnnonceTitre').textContent = annonceTitre;
        });

        // Clear form when closing modal (for new entries)
        var annonceModal = document.getElementById('annonceModal');
        annonceModal.addEventListener('hidden.bs.modal', function () {
            // Reset the form if it was for adding new annonce
            if (!<?php echo isset($edit_annonce) ? 'true' : 'false'; ?>) {
                document.querySelector('#annonceModal form').reset();
            }
        });

        // Calculate montant automatically
        document.getElementById('prix')?.addEventListener('input', calculateMontant);
        document.getElementById('quantite')?.addEventListener('input', calculateMontant);

        function calculateMontant() {
            const prix = parseFloat(document.getElementById('prix').value) || 0;
            const quantite = parseFloat(document.getElementById('quantite').value) || 0;
            const montant = prix * quantite;
            // You can display the calculated amount or set it in a hidden field
            console.log('Montant calculé:', montant);
        }
    </script>
</body>
</html>