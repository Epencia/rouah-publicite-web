<?php
//session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add or Update Commande
        if (isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
            $numero_commande = $_POST['numero_commande'] ?? uniqid('CMD_');
            $article_id = htmlspecialchars($_POST['article_id']);
            $date_commande = htmlspecialchars($_POST['date_commande']);
            $heure_commande = htmlspecialchars($_POST['heure_commande']);
            $prix_vente = htmlspecialchars($_POST['prix_vente'] ?? '0');
            $prix_commande = htmlspecialchars($_POST['prix_commande'] ?? '0');
            $quantite_commande = htmlspecialchars($_POST['quantite_commande'] ?? '1');
            $montant_commande = htmlspecialchars($_POST['montant_commande'] ?? '0');
            $note_commande = htmlspecialchars($_POST['note_commande']);
            $adresse_livraison = htmlspecialchars($_POST['adresse_livraison']);
            $date_livraison = htmlspecialchars($_POST['date_livraison']);
            $delai_validation = htmlspecialchars($_POST['delai_validation']);
            $boutique_id = htmlspecialchars($_POST['boutique_id']);
            $utilisateur_id = $_SESSION['utilisateur_id'];
            $commentaires_client = htmlspecialchars($_POST['commentaires_client']);
            $commentaires_vendeur = htmlspecialchars($_POST['commentaires_vendeur']);
            $commentaires_entreprise = htmlspecialchars($_POST['commentaires_entreprise']);
            $etat_commande = htmlspecialchars($_POST['etat_commande']);

            // Calculate montant_commande if not provided
            if (empty($montant_commande) && !empty($prix_commande) && !empty($quantite_commande)) {
                $montant_commande = $prix_commande * $quantite_commande;
            }

            // Validate inputs
            if (empty($numero_commande) || empty($article_id) || empty($date_commande) || empty($etat_commande)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }

            if (!empty($prix_vente) && !is_numeric($prix_vente)) {
                throw new Exception('Le prix de vente doit être un nombre.');
            }

            if (!empty($prix_commande) && !is_numeric($prix_commande)) {
                throw new Exception('Le prix de commande doit être un nombre.');
            }

            if (!empty($quantite_commande) && !is_numeric($quantite_commande)) {
                throw new Exception('La quantité doit être un nombre.');
            }

            // Check for unique numero_commande
            $stmt = $con->prepare('SELECT COUNT(*) FROM commandes WHERE numero_commande = ? AND numero_commande != ?');
            $stmt->execute([$numero_commande, $numero_commande]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Numéro de commande déjà utilisé.');
            }

            if ($_POST['action'] === 'add') {
                // Insert new commande
                $stmt = $con->prepare('INSERT INTO commandes (numero_commande, article_id, date_commande, heure_commande, prix_vente, prix_commande, quantite_commande, montant_commande, note_commande, adresse_livraison, date_livraison, delai_validation, boutique_id, utilisateur_id, commentaires_client, commentaires_vendeur, commentaires_entreprise, etat_commande) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$numero_commande, $article_id, $date_commande, $heure_commande, $prix_vente, $prix_commande, $quantite_commande, $montant_commande, $note_commande, $adresse_livraison, $date_livraison, $delai_validation, $boutique_id, $utilisateur_id, $commentaires_client, $commentaires_vendeur, $commentaires_entreprise, $etat_commande]);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout commande', 'Commandes', "Commande ajoutée: $numero_commande", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Commande ajoutée avec succès.';
            } else {
                // Update existing commande
                $sql = 'UPDATE commandes SET article_id = ?, date_commande = ?, heure_commande = ?, prix_vente = ?, prix_commande = ?, quantite_commande = ?, montant_commande = ?, note_commande = ?, adresse_livraison = ?, date_livraison = ?, delai_validation = ?, boutique_id = ?, utilisateur_id = ?, commentaires_client = ?, commentaires_vendeur = ?, commentaires_entreprise = ?, etat_commande = ? WHERE numero_commande = ?';
                $params = [$article_id, $date_commande, $heure_commande, $prix_vente, $prix_commande, $quantite_commande, $montant_commande, $note_commande, $adresse_livraison, $date_livraison, $delai_validation, $boutique_id, $utilisateur_id, $commentaires_client, $commentaires_vendeur, $commentaires_entreprise, $etat_commande, $numero_commande];

                $stmt = $con->prepare($sql);
                $stmt->execute($params);

                // Log audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Modification commande', 'Commandes', "Commande modifiée: $numero_commande", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Commande modifiée avec succès.';
            }
        }

        // Delete Commande
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $numero_commande = $_POST['numero_commande'];
            $stmt = $con->prepare('DELETE FROM commandes WHERE numero_commande = ?');
            $stmt->execute([$numero_commande]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression commande', 'Commandes', "Commande supprimée: $numero_commande", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Commande supprimée avec succès.';
        }

        // Search Commande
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

// Fetch commande data for editing
$edit_commande = null;
if (isset($_POST['edit_commande_numero'])) {
    $stmt = $con->prepare('SELECT c.*, a.titre as article_titre, u.nom_prenom 
                          FROM commandes c 
                          LEFT JOIN articles a ON c.article_id = a.article_id 
                          LEFT JOIN utilisateurs u ON c.utilisateur_id = u.utilisateur_id 
                          WHERE c.numero_commande = ?');
    $stmt->execute([$_POST['edit_commande_numero']]);
    $edit_commande = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Fetch articles for dropdown
$stmt = $con->prepare('SELECT article_id, titre FROM articles WHERE etat = "Actif" ORDER BY titre');
$stmt->execute();
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch boutiques for dropdown
$stmt = $con->prepare('SELECT utilisateur_id, nom_prenom FROM utilisateurs WHERE etat = "Actif" ORDER BY matricule');
$stmt->execute();
$boutiques = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pagination parameters
$search = $_POST['search'] ?? '';
$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$limit = 10; // Number of records per page
$offset = ($page - 1) * $limit;

// Build query for commandes with search and pagination
$where = '';
$params = [];
if (!empty($search)) {
    $where = 'WHERE c.numero_commande LIKE ? OR a.titre LIKE ? OR u.nom_prenom LIKE ? OR c.etat_commande LIKE ?';
    $searchTerm = "%$search%";
    $params = array_fill(0, 4, $searchTerm);
}

// Get total count for pagination
$countStmt = $con->prepare("SELECT COUNT(*) FROM commandes c 
                           LEFT JOIN articles a ON c.article_id = a.article_id 
                           LEFT JOIN utilisateurs u ON c.utilisateur_id = u.utilisateur_id 
                           $where");
$countStmt->execute($params);
$totalCommandes = $countStmt->fetchColumn();
$totalPages = ceil($totalCommandes / $limit);

// Fetch commandes with pagination
$query = "SELECT c.*, a.titre as article_titre, u.nom_prenom, b.nom_prenom as boutique_nom 
          FROM commandes c 
          LEFT JOIN articles a ON c.article_id = a.article_id 
          LEFT JOIN utilisateurs u ON c.utilisateur_id = u.utilisateur_id 
          LEFT JOIN utilisateurs b ON c.boutique_id = b.utilisateur_id 
          $where 
          ORDER BY c.date_commande DESC, c.heure_commande DESC 
          LIMIT $limit OFFSET $offset";
$stmt = $con->prepare($query);
$stmt->execute($params);
$commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Liste des commandes</title>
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
            --light-orange: #fd7e14;
            --light-purple: #6f42c1;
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

        .badge-warning {
            background-color: var(--light-orange);
        }

        .badge-info {
            background-color: var(--light-blue);
        }

        .badge-secondary {
            background-color: var(--light-text-secondary);
        }

        .badge-primary {
            background-color: var(--light-purple);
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

        .order-number {
            font-weight: bold;
            color: var(--light-purple);
        }

        .comment-preview {
            max-width: 150px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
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
                <h4 class="mb-0">Liste des commandes</h4>
                <div>
                    <button class="github-btn" data-bs-toggle="modal" data-bs-target="#commandeModal">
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
                            <input type="text" class="form-control" name="search" placeholder="Rechercher par numéro de commande, article, client ou état..." value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn github-btn-outline" type="submit" name="search_action">
                                <i class="bi bi-search"></i> Rechercher
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4 text-end">
                        <span class="text-muted"><?php echo $totalCommandes; ?> commande(s) trouvée(s)</span>
                    </div>
                </form>
            </div>

            <!-- Commandes Table -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>N° Commande</th>
                                <th>Article</th>
                                <th>Date/Heure</th>
                                <th>Prix Vente</th>
                                <th>Prix Commande</th>
                                <th>Quantité</th>
                                <th>Montant</th>
                                <th>Adresse Livraison</th>
                                <th>Date Livraison</th>
                                <th>Délai Validation</th>
                                <th>Boutique</th>
                                <th>Client</th>
                                <th>Commentaires</th>
                                <th>État</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($commandes)): ?>
                                <tr>
                                    <td colspan="15" class="text-center text-muted py-4">
                                        <i class="bi bi-cart display-4 d-block mb-2"></i>
                                        Aucune commande trouvée
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($commandes as $commande): ?>
                                    <tr>
                                        <td>
                                            <span class="order-number"><?php echo htmlspecialchars($commande['numero_commande']); ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars($commande['article_titre'] ?? 'N/A'); ?></td>
                                        <td>
                                            <small>
                                                <?php echo date('d/m/Y', strtotime($commande['date_commande'])); ?><br>
                                                <?php echo $commande['heure_commande']; ?>
                                            </small>
                                        </td>
                                        <td>
                                            <span class="price-tag"><?php echo htmlspecialchars($commande['prix_vente']); ?></span>
                                        </td>
                                        <td>
                                            <span class="price-tag"><?php echo htmlspecialchars($commande['prix_commande']); ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars($commande['quantite_commande']); ?></td>
                                        <td>
                                            <span class="price-tag"><?php echo htmlspecialchars($commande['montant_commande']); ?></span>
                                        </td>
                                        <td>
                                            <?php 
                                            $adresse = htmlspecialchars($commande['adresse_livraison']);
                                            echo strlen($adresse) > 20 ? substr($adresse, 0, 20) . '...' : $adresse;
                                            ?>
                                        </td>
                                        <td>
                                            <?php echo $commande['date_livraison'] ? date('d/m/Y', strtotime($commande['date_livraison'])) : '-'; ?>
                                        </td>
                                        <td>
                                            <?php echo $commande['delai_validation'] ? date('d/m/Y', strtotime($commande['delai_validation'])) : '-'; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($commande['boutique_nom'] ?? 'N/A'); ?></td>
                                        <td>
                                            <small><?php echo htmlspecialchars($commande['nom_prenom'] ?? 'N/A'); ?></small>
                                        </td>
                                        <td>
                                            <div class="comment-preview" title="<?php echo htmlspecialchars($commande['commentaires_client'] ?? ''); ?>">
                                                <?php echo htmlspecialchars($commande['commentaires_client'] ?? '-'); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php
                                            $etat_class = 'badge-secondary';
                                            $etat = $commande['etat_commande'];
                                            if ($etat === 'Validée') $etat_class = 'badge-success';
                                            elseif ($etat === 'En attente') $etat_class = 'badge-warning';
                                            elseif ($etat === 'Annulée') $etat_class = 'badge-danger';
                                            elseif ($etat === 'Livrée') $etat_class = 'badge-info';
                                            elseif ($etat === 'En cours') $etat_class = 'badge-primary';
                                            ?>
                                            <span class="badge <?php echo $etat_class; ?>">
                                                <?php echo htmlspecialchars($etat); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="edit_commande_numero" value="<?php echo $commande['numero_commande']; ?>">
                                                    <button type="submit" class="btn github-btn-warning">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                </form>
                                                <button type="button" class="btn github-btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" data-commande-numero="<?php echo $commande['numero_commande']; ?>" data-commande-article="<?php echo htmlspecialchars($commande['article_titre'] ?? 'N/A'); ?>">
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
                        (<?php echo $totalCommandes; ?> commande(s) au total)
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Add/Edit Commande Modal -->
    <div class="modal fade" id="commandeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $edit_commande ? 'Modifier Commande' : 'Ajouter Commande'; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?php echo $edit_commande ? 'edit' : 'add'; ?>">
                        <input type="hidden" name="numero_commande" value="<?php echo $edit_commande['numero_commande'] ?? ''; ?>">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="numero_commande" class="form-label">Numéro Commande <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="numero_commande" name="numero_commande" value="<?php echo $edit_commande['numero_commande'] ?? ''; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="article_id" class="form-label">Article <span class="text-danger">*</span></label>
                                    <select class="form-control" id="article_id" name="article_id" required>
                                        <option value="">Sélectionnez un article</option>
                                        <?php foreach ($articles as $article): ?>
                                            <option value="<?php echo $article['article_id']; ?>" <?php echo ($edit_commande['article_id'] ?? '') === $article['article_id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($article['titre']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="date_commande" class="form-label">Date Commande <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="date_commande" name="date_commande" value="<?php echo $edit_commande['date_commande'] ?? date('Y-m-d'); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="heure_commande" class="form-label">Heure Commande</label>
                                    <input type="time" class="form-control" id="heure_commande" name="heure_commande" value="<?php echo $edit_commande['heure_commande'] ?? date('H:i'); ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="prix_vente" class="form-label">Prix de Vente</label>
                                    <input type="number" class="form-control" id="prix_vente" name="prix_vente" step="0.01" min="0" value="<?php echo $edit_commande['prix_vente'] ?? '0'; ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="prix_commande" class="form-label">Prix de Commande</label>
                                    <input type="number" class="form-control" id="prix_commande" name="prix_commande" step="0.01" min="0" value="<?php echo $edit_commande['prix_commande'] ?? '0'; ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="quantite_commande" class="form-label">Quantité</label>
                                    <input type="number" class="form-control" id="quantite_commande" name="quantite_commande" min="1" value="<?php echo $edit_commande['quantite_commande'] ?? '1'; ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="montant_commande" class="form-label">Montant</label>
                                    <input type="number" class="form-control" id="montant_commande" name="montant_commande" step="0.01" min="0" value="<?php echo $edit_commande['montant_commande'] ?? '0'; ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="boutique_id" class="form-label">Boutique</label>
                                    <select class="form-control" id="boutique_id" name="boutique_id">
                                        <option value="">Sélectionnez une boutique</option>
                                        <?php foreach ($boutiques as $boutique): ?>
                                            <option value="<?php echo $boutique['utilisateur_id']; ?>" <?php echo ($edit_commande['utilisateur_id'] ?? '') === $boutique['utilisateur_id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($boutique['nom_prenom']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="adresse_livraison" class="form-label">Adresse Livraison</label>
                                    <input type="text" class="form-control" id="adresse_livraison" name="adresse_livraison" value="<?php echo $edit_commande['adresse_livraison'] ?? ''; ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="date_livraison" class="form-label">Date Livraison</label>
                                    <input type="date" class="form-control" id="date_livraison" name="date_livraison" value="<?php echo $edit_commande['date_livraison'] ?? ''; ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="delai_validation" class="form-label">Délai Validation</label>
                                    <input type="date" class="form-control" id="delai_validation" name="delai_validation" value="<?php echo $edit_commande['delai_validation'] ?? ''; ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="etat_commande" class="form-label">État Commande <span class="text-danger">*</span></label>
                                    <select class="form-control" id="etat_commande" name="etat_commande" required>
                                        <option value="En attente" <?php echo ($edit_commande['etat_commande'] ?? '') === 'En attente' ? 'selected' : ''; ?>>En attente</option>
                                        <option value="Validée" <?php echo ($edit_commande['etat_commande'] ?? '') === 'Validée' ? 'selected' : ''; ?>>Validée</option>
                                        <option value="En cours" <?php echo ($edit_commande['etat_commande'] ?? '') === 'En cours' ? 'selected' : ''; ?>>En cours</option>
                                        <option value="Livrée" <?php echo ($edit_commande['etat_commande'] ?? '') === 'Livrée' ? 'selected' : ''; ?>>Livrée</option>
                                        <option value="Annulée" <?php echo ($edit_commande['etat_commande'] ?? '') === 'Annulée' ? 'selected' : ''; ?>>Annulée</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="note_commande" class="form-label">Note Commande</label>
                                    <input type="text" class="form-control" id="note_commande" name="note_commande" value="<?php echo $edit_commande['note_commande'] ?? ''; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="commentaires_client" class="form-label">Commentaires Client</label>
                                    <textarea class="form-control" id="commentaires_client" name="commentaires_client" rows="2"><?php echo $edit_commande['commentaires_client'] ?? ''; ?></textarea>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="commentaires_vendeur" class="form-label">Commentaires Vendeur</label>
                                    <textarea class="form-control" id="commentaires_vendeur" name="commentaires_vendeur" rows="2"><?php echo $edit_commande['commentaires_vendeur'] ?? ''; ?></textarea>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="commentaires_entreprise" class="form-label">Commentaires Entreprise</label>
                                    <textarea class="form-control" id="commentaires_entreprise" name="commentaires_entreprise" rows="2"><?php echo $edit_commande['commentaires_entreprise'] ?? ''; ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn github-btn-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn"><?php echo $edit_commande ? 'Modifier' : 'Ajouter'; ?></button>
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
                        <input type="hidden" name="numero_commande" id="deleteCommandeNumero">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <p>Êtes-vous sûr de vouloir supprimer la commande <strong id="deleteCommandeArticle"></strong> ?</p>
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
        <?php if (isset($edit_commande)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                var modal = new bootstrap.Modal(document.getElementById('commandeModal'));
                modal.show();
            });
        <?php endif; ?>

        // Handle delete modal
        var deleteModal = document.getElementById('deleteModal');
        deleteModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var commandeNumero = button.getAttribute('data-commande-numero');
            var commandeArticle = button.getAttribute('data-commande-article');
            
            document.getElementById('deleteCommandeNumero').value = commandeNumero;
            document.getElementById('deleteCommandeArticle').textContent = commandeArticle;
        });

        // Clear form when closing modal (for new entries)
        var commandeModal = document.getElementById('commandeModal');
        commandeModal.addEventListener('hidden.bs.modal', function () {
            // Reset the form if it was for adding new commande
            if (!<?php echo isset($edit_commande) ? 'true' : 'false'; ?>) {
                document.querySelector('#commandeModal form').reset();
            }
        });

        // Calculate montant_commande automatically
        document.getElementById('prix_commande')?.addEventListener('input', calculateMontant);
        document.getElementById('quantite_commande')?.addEventListener('input', calculateMontant);

        function calculateMontant() {
            const prix_commande = parseFloat(document.getElementById('prix_commande').value) || 0;
            const quantite_commande = parseFloat(document.getElementById('quantite_commande').value) || 0;
            const montant_commande = prix_commande * quantite_commande;
            document.getElementById('montant_commande').value = montant_commande.toFixed(2);
        }
    </script>
</body>
</html>