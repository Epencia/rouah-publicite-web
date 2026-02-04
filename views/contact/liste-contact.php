<?php
require 'database/database.php';

// === TRAITEMENT POST ===
$action = $_POST['action'] ?? '';

if ($action === 'create') {
    $nom = trim($_POST['nom_prenom_contact']);
    $tel = trim($_POST['telephone_contact']);
    $proprietaire = $_POST['proprietaire'];

    if ($nom && $tel && $proprietaire) {
        $code = 'CON' . date('YmdHis') . rand(100, 999);
        $stmt = $con->prepare("INSERT INTO contacts (code_contact, nom_prenom_contact, telephone_contact, proprietaire, etat_contact) VALUES (?, ?, ?, ?, 'Actif')");
        $stmt->execute([$code, $nom, $tel, $proprietaire]);
        $success = "Contact ajouté avec succès.";
    } else {
        $error = "Tous les champs sont requis.";
    }
}

if ($action === 'update') {
    $code = $_POST['code_contact'];
    $nom = trim($_POST['nom_prenom_contact']);
    $tel = trim($_POST['telephone_contact']);
    $proprietaire = $_POST['proprietaire'];

    if ($nom && $tel && $proprietaire) {
        $stmt = $con->prepare("UPDATE contacts SET nom_prenom_contact = ?, telephone_contact = ?, proprietaire = ? WHERE code_contact = ?");
        $stmt->execute([$nom, $tel, $proprietaire, $code]);
        $success = "Contact modifié avec succès.";
    } else {
        $error = "Tous les champs sont requis.";
    }
}

if ($action === 'delete') {
    $code = $_POST['code_contact'];
    $stmt = $con->prepare("DELETE FROM contacts WHERE code_contact = ?");
    $stmt->execute([$code]);
    $success = "Contact supprimé avec succès.";
}

// === RECHERCHE & PAGINATION (POST) ===
$search = $_POST['search'] ?? '';
$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$where = '';
$params = [];
if (!empty($search)) {
    $where = "WHERE c.nom_prenom_contact LIKE ? OR c.telephone_contact LIKE ? OR u.nom_prenom LIKE ?";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm, $searchTerm];
}

// Compter le total
$countStmt = $con->prepare("SELECT COUNT(*) FROM contacts c LEFT JOIN utilisateurs u ON c.proprietaire = u.utilisateur_id $where");
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$totalPages = ceil($total / $limit);

// Récupérer les contacts
$query = "
    SELECT 
        c.code_contact,
        c.nom_prenom_contact,
        c.telephone_contact,
        c.proprietaire,
        c.etat_contact,
        u.nom_prenom AS proprio_nom,
        u.matricule AS proprio_matricule
    FROM contacts c
    LEFT JOIN utilisateurs u ON c.proprietaire = u.utilisateur_id
    $where
    ORDER BY c.nom_prenom_contact
    LIMIT $limit OFFSET $offset
";

$stmt = $con->prepare($query);
$stmt->execute($params);
$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Liste des propriétaires
$usersStmt = $con->query("SELECT utilisateur_id, nom_prenom, matricule FROM utilisateurs ORDER BY nom_prenom");
$utilisateurs = $usersStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Gestion des Contacts</title>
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
            --light-red: #cf222e;
            --light-orange: #d4a72c;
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

        .github-card {
            background-color: var(--light-card-bg);
            border: 1px solid var(--light-border);
            border-radius: 8px;
            padding: 16px;
            transition: all 0.2s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }

        .github-card:hover {
            border-color: var(--light-blue);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .github-card h4 {
            font-size: 16px;
            font-weight: 500;
            margin-bottom: 8px;
            color: var(--light-text);
            border-bottom: 1px solid var(--light-border);
            padding-bottom: 8px;
        }

        .form-control {
            padding: 8px 12px;
            border: 1px solid var(--light-border);
            border-radius: 6px;
            font-size: 14px;
        }

        .btn {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.2s;
        }

        .btn-success {
            background: var(--light-green);
            color: white;
            border: 1px solid rgba(27,31,36,0.15);
        }
        .btn-success:hover { background: #2ea043; }

        .btn-warning { background: var(--light-orange); color: white; }
        .btn-warning:hover { background: #e0b429; }

        .btn-danger { background: var(--light-red); color: white; }
        .btn-danger:hover { background: #dc3545; }

        .btn-outline {
            background: transparent;
            color: var(--light-text);
            border: 1px solid var(--light-border);
        }
        .btn-outline:hover { background: var(--light-hover); }

        .table-container {
            background: white;
            border: 1px solid var(--light-border);
            border-radius: 8px;
            overflow: hidden;
        }

        .table th {
            background: var(--light-hover);
            font-weight: 600;
            font-size: 14px;
            border-bottom: 2px solid var(--light-border);
        }

        .table td {
            font-size: 13px;
            vertical-align: middle;
        }

        .badge-success { 
            background: var(--light-green); 
            color: white; 
            padding: 4px 8px; 
            border-radius: 12px; 
            font-size: 11px; 
        }
        .badge-secondary { 
            background: #6e7781; 
            color: white; 
            padding: 4px 8px; 
            border-radius: 12px; 
            font-size: 11px; 
        }

        /* PAGINATION CHIC */
        .pagination-container {
            background: white;
            border: 1px solid var(--light-border);
            border-top: none;
            border-radius: 0 0 8px 8px;
            padding: 16px;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 6px;
            margin: 0;
        }

        .page-item .page-link {
            min-width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--light-text);
            background: white;
            border: 1px solid var(--light-border);
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.2s;
        }

        .page-item .page-link:hover {
            background: var(--light-hover);
            border-color: var(--light-blue);
            color: var(--light-blue);
        }

        .page-item.active .page-link {
            background: var(--light-green);
            border-color: var(--light-green);
            color: white;
        }

        .page-item.disabled .page-link {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .pagination-info {
            text-align: center;
            color: var(--light-text);
            font-size: 13px;
            margin-top: 8px;
        }

        .input-group .form-control {
            border-right: none;
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }

        .input-group .btn {
            border-left: none;
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }

        @media (max-width: 991px) {
            .github-main { margin-left: 0; }
        }
    </style>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <main class="github-main">
        <div class="github-content">

            <!-- ALERTES -->
            <?php if (isset($success)): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- FORMULAIRE AJOUT -->
            <div class="github-card">
                <h4>Ajouter un Contact</h4>
                <form method="POST" class="row g-2">
                    <input type="hidden" name="action" value="create">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                    <input type="hidden" name="page" value="<?php echo $page; ?>">
                    <div class="col-md-4">
                        <input type="text" name="nom_prenom_contact" class="form-control" placeholder="Nom complet" required>
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="telephone_contact" class="form-control" placeholder="Téléphone" required>
                    </div>
                    <div class="col-md-3">
                        <select name="proprietaire" class="form-control" required>
                            <option value="">-- Propriétaire --</option>
                            <?php foreach ($utilisateurs as $u): ?>
                                <option value="<?php echo $u['utilisateur_id']; ?>">
                                    <?php echo htmlspecialchars($u['nom_prenom']); ?> (<?php echo $u['matricule']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-success w-100">Ajouter</button>
                    </div>
                </form>
            </div>

            <!-- RECHERCHE -->
            <div class="github-card mb-4">
                <form method="POST" class="row align-items-center">
                    <div class="col-md-8">
                        <div class="input-group">
                            <input type="text" class="form-control" name="search" placeholder="Rechercher par nom, tel, propriétaire..." value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn btn-outline" type="submit" name="search_action">
                                Rechercher
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4 text-end">
                        <span class="text-muted"><?php echo $total; ?> contact(s)</span>
                    </div>
                </form>
            </div>

            <!-- TABLEAU -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Nom</th>
                                <th>Téléphone</th>
                                <th>Propriétaire</th>
                                <th>État</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($contacts)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5">
                                        <div class="py-3">
                                            <i class="bi bi-person-x display-4 d-block mb-2 text-muted"></i>
                                            Aucun contact trouvé
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($contacts as $c): ?>
                                    <tr>
                                        <td><small class="text-muted"><?php echo $c['code_contact']; ?></small></td>
                                        <td><strong><?php echo htmlspecialchars($c['nom_prenom_contact']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($c['telephone_contact']); ?></td>
                                        <td>
                                            <?php if ($c['proprio_nom']): ?>
                                                <?php echo htmlspecialchars($c['proprio_nom']); ?><br>
                                                <small class="text-muted">(<?php echo $c['proprio_matricule']; ?>)</small>
                                            <?php else: ?>
                                                <em class="text-muted">Aucun</em>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $c['etat_contact'] === 'Actif' ? 'badge-success' : 'badge-secondary'; ?>">
                                                <?php echo $c['etat_contact']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-warning" onclick="editContact(<?php
                                                    echo json_encode([
                                                        $c['code_contact'],
                                                        $c['nom_prenom_contact'],
                                                        $c['telephone_contact'],
                                                        $c['proprietaire']
                                                    ]);
                                                ?>)">
                                                    Modifier
                                                </button>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Supprimer ce contact ?');">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="code_contact" value="<?php echo $c['code_contact']; ?>">
                                                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                                    <input type="hidden" name="page" value="<?php echo $page; ?>">
                                                    <button type="submit" class="btn btn-danger">Supprimer</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION CHIC -->
                <?php if ($totalPages > 1): ?>
                <div class="pagination-container">
                    <nav>
                        <ul class="pagination">
                            <!-- Précédent -->
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="page" value="<?php echo $page - 1; ?>">
                                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                    <button type="submit" class="page-link" <?php echo $page <= 1 ? 'disabled' : ''; ?>>
                                        Précédent
                                    </button>
                                </form>
                            </li>

                            <!-- Pages -->
                            <?php 
                            $start = max(1, $page - 2);
                            $end = min($totalPages, $page + 2);
                            if ($start > 1): ?>
                                <li class="page-item">
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="page" value="1">
                                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                        <button type="submit" class="page-link">1</button>
                                    </form>
                                </li>
                                <?php if ($start > 2): ?>
                                    <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php for ($i = $start; $i <= $end; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="page" value="<?php echo $i; ?>">
                                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                        <button type="submit" class="page-link"><?php echo $i; ?></button>
                                    </form>
                                </li>
                            <?php endfor; ?>

                            <?php if ($end < $totalPages): ?>
                                <?php if ($end < $totalPages - 1): ?>
                                    <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>
                                <li class="page-item">
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="page" value="<?php echo $totalPages; ?>">
                                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                        <button type="submit" class="page-link"><?php echo $totalPages; ?></button>
                                    </form>
                                </li>
                            <?php endif; ?>

                            <!-- Suivant -->
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="page" value="<?php echo $page + 1; ?>">
                                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                                    <button type="submit" class="page-link" <?php echo $page >= $totalPages ? 'disabled' : ''; ?>>
                                        Suivant
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </nav>
                    <div class="pagination-info">
                        Page <strong><?php echo $page; ?></strong> sur <strong><?php echo $totalPages; ?></strong> 
                        — <?php echo $total; ?> contact(s) au total
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- MODAL MODIFICATION -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Modifier le Contact</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="code_contact" id="edit_code">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">

                        <div class="mb-3">
                            <label class="form-label">Nom complet</label>
                            <input type="text" name="nom_prenom_contact" id="edit_nom" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Téléphone</label>
                            <input type="text" name="telephone_contact" id="edit_tel" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Propriétaire</label>
                            <select name="proprietaire" id="edit_proprio" class="form-control" required>
                                <option value="">-- Choisir --</option>
                                <?php foreach ($utilisateurs as $u): ?>
                                    <option value="<?php echo $u['utilisateur_id']; ?>">
                                        <?php echo htmlspecialchars($u['nom_prenom']); ?> (<?php echo $u['matricule']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-success">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Modal Bootstrap
        const editModal = new bootstrap.Modal(document.getElementById('editModal'));

        function editContact([code, nom, tel, proprio]) {
            document.getElementById('edit_code').value = code;
            document.getElementById('edit_nom').value = nom;
            document.getElementById('edit_tel').value = tel;
            document.getElementById('edit_proprio').value = proprio;
            editModal.show();
        }

        // Recherche live
        const searchInput = document.querySelector('input[name="search"]');
        let searchTimeout;
        searchInput?.addEventListener('input', () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                searchInput.closest('form').submit();
            }, 600);
        });

        // Auto-dismiss alerts
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                bootstrap.Alert.getOrCreateInstance(alert).close();
            });
        }, 5000);
    </script>
</body>
</html>