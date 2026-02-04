<?php
// session_start();
require 'database/database.php';

// === Liste des actions ===
$message = $error = '';
$edit_visiteur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // === Ajouter Visiteur ===
        if (isset($_POST['action']) && $_POST['action'] === 'add') {
            $reference = trim($_POST['reference']);
            $etat_connexion = $_POST['etat_connexion'];
            $date_connexion = $_POST['date_connexion'] ?? null;
            $heure_connexion = $_POST['heure_connexion'] ?? null;
            $date_deconnexion = $_POST['date_deconnexion'] ?? null;
            $heure_deconnexion = $_POST['heure_deconnexion'] ?? null;
            $duree_date = $_POST['duree_date'] ?? null;
            $duree_heure = $_POST['duree_heure'] ?? null;

            if (empty($reference) || empty($etat_connexion)) {
                throw new Exception('Utilisateur et état sont obligatoires.');
            }

            // Vérifier utilisateur
            $stmt = $con->prepare('SELECT COUNT(*) FROM utilisateurs WHERE utilisateur_id = ?');
            $stmt->execute([$reference]);
            if ($stmt->fetchColumn() == 0) {
                throw new Exception('Cet utilisateur n\'existe pas.');
            }

            $stmt = $con->prepare('INSERT INTO visiteurs (
                reference, etat_connexion, date_connexion, heure_connexion,
                date_deconnexion, heure_deconnexion, duree_date, duree_heure
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $reference, $etat_connexion, $date_connexion, $heure_connexion,
                $date_deconnexion, $heure_deconnexion, $duree_date, $duree_heure
            ]);

            $id = $con->lastInsertId();

            $stmt = $con->prepare('SELECT nom_prenom FROM utilisateurs WHERE utilisateur_id = ?');
            $stmt->execute([$reference]);
            $nom = $stmt->fetchColumn() ?: 'Inconnu';

            $details = "Ajout ID $id | $nom | État: $etat_connexion";
            if ($date_connexion) $details .= " | Conn: $date_connexion $heure_connexion";

            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout visiteur', 'Visiteurs', $details, date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Visiteur ajouté avec succès.';
        }

        // === Modifier Visiteur ===
        if (isset($_POST['action']) && $_POST['action'] === 'edit') {
            $id = $_POST['id'];
            $reference = trim($_POST['reference']);
            $etat_connexion = $_POST['etat_connexion'];
            $date_connexion = $_POST['date_connexion'] ?? null;
            $heure_connexion = $_POST['heure_connexion'] ?? null;
            $date_deconnexion = $_POST['date_deconnexion'] ?? null;
            $heure_deconnexion = $_POST['heure_deconnexion'] ?? null;
            $duree_date = $_POST['duree_date'] ?? null;
            $duree_heure = $_POST['duree_heure'] ?? null;

            if (empty($reference) || empty($etat_connexion)) {
                throw new Exception('Utilisateur et état sont obligatoires.');
            }

            $stmt = $con->prepare('SELECT COUNT(*) FROM utilisateurs WHERE utilisateur_id = ?');
            $stmt->execute([$reference]);
            if ($stmt->fetchColumn() == 0) {
                throw new Exception('Cet utilisateur n\'existe pas.');
            }

            $stmt = $con->prepare('UPDATE visiteurs SET
                reference = ?, etat_connexion = ?, date_connexion = ?, heure_connexion = ?,
                date_deconnexion = ?, heure_deconnexion = ?, duree_date = ?, duree_heure = ?
                WHERE id = ?');
            $stmt->execute([
                $reference, $etat_connexion, $date_connexion, $heure_connexion,
                $date_deconnexion, $heure_deconnexion, $duree_date, $duree_heure, $id
            ]);

            $stmt = $con->prepare('SELECT nom_prenom FROM utilisateurs WHERE utilisateur_id = ?');
            $stmt->execute([$reference]);
            $nom = $stmt->fetchColumn() ?: 'Inconnu';

            $details = "Modif ID $id | $nom | État: $etat_connexion";
            if ($date_connexion) $details .= " | Conn: $date_connexion $heure_connexion";

            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Modification visiteur', 'Visiteurs', $details, date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Visiteur modifié avec succès.';
        }

        // === Supprimer Visiteur ===
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $id = $_POST['id'];
            $stmt = $con->prepare('DELETE FROM visiteurs WHERE id = ?');
            $stmt->execute([$id]);

            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression visiteur', 'Visiteurs', "Suppr: ID $id", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Visiteur supprimé avec succès.';
        }

        // === Charger pour modification ===
        if (isset($_POST['edit_visiteur_id'])) {
            $stmt = $con->prepare('SELECT v.*, u.nom_prenom FROM visiteurs v LEFT JOIN utilisateurs u ON v.reference = u.utilisateur_id WHERE v.id = ?');
            $stmt->execute([$_POST['edit_visiteur_id']]);
            $edit_visiteur = $stmt->fetch(PDO::FETCH_ASSOC);
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// === Pagination & Filtre ===
$limit = 10;
$page = max(1, (int)($_POST['page'] ?? 1));
$offset = ($page - 1) * $limit;
$etat_filter = $_POST['etat_filter'] ?? '';

// === Liste utilisateurs ===
$stmt = $con->prepare('SELECT utilisateur_id, nom_prenom FROM utilisateurs ORDER BY nom_prenom');
$stmt->execute();
$liste_utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// === Compter total ===
$count_sql = 'SELECT COUNT(*) FROM visiteurs v';
$count_params = [];
if (!empty($etat_filter)) {
    $count_sql .= ' WHERE v.etat_connexion = ?';
    $count_params[] = $etat_filter;
}
$stmt = $con->prepare($count_sql);
$stmt->execute($count_params);
$total_visiteurs = $stmt->fetchColumn();
$total_pages = max(1, ceil($total_visiteurs / $limit));

// === Récupérer données avec jointure ===
$sql = 'SELECT v.*, u.nom_prenom FROM visiteurs v LEFT JOIN utilisateurs u ON v.reference = u.utilisateur_id';
$params = [];
if (!empty($etat_filter)) {
    $sql .= ' WHERE v.etat_connexion = ?';
    $params[] = $etat_filter;
}
$sql .= ' ORDER BY v.id DESC LIMIT ? OFFSET ?';

$stmt = $con->prepare($sql);
$paramIndex = 1;
if (!empty($etat_filter)) $stmt->bindValue($paramIndex++, $etat_filter, PDO::PARAM_STR);
$stmt->bindValue($paramIndex++, $limit, PDO::PARAM_INT);
$stmt->bindValue($paramIndex++, $offset, PDO::PARAM_INT);
$stmt->execute();
$visiteurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Liste des Visiteurs</title>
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
            --light-gold: #ffd700;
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

        .github-btn-gold {
            background-color: var(--light-gold);
            color: var(--light-text);
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn-gold:hover {
            background-color: #e6c200;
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
        .badge-success { background-color: #28a745; color: white; }
        .badge-danger { background-color: #dc3545; color: white; }
        .badge-warning { background-color: #fd7e14; color: white; }
        .badge-secondary { background-color: #6c757d; color: white; }
        .table th { font-weight: 600; font-size: 13px; color: var(--light-text-secondary); }
        .table td { font-size: 13px; vertical-align: middle; }
        .pagination .page-link { color: var(--light-text); border-color: var(--light-border); }
        .pagination .page-item.active .page-link { background-color: var(--light-blue); border-color: var(--light-blue); color: white; }
        .text-sm { font-size: 0.875rem; }

        @media (max-width: 991.98px) { .github-main { margin-left: 0; } }

        <?php if (!in_array($_SESSION['role'] ?? '', ['Administrateur', 'Superviseur'])): ?>
            .btn-modifier, .btn-supprimer, .btn-ajouter { display: none; }
        <?php endif; ?>
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Liste des Visiteurs</h4>
                <button class="btn github-btn btn-ajouter" data-bs-toggle="modal" data-bs-target="#visiteurModal">
                    Ajouter
                </button>
            </div>

            <!-- Messages -->
            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Filtre -->
            <form method="POST" id="filterForm">
                <input type="hidden" name="page" value="<?php echo $page; ?>">
                <div class="github-card mb-4">
                    <h5 class="mb-3">Filtrer par état</h5>
                    <div class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <select name="etat_filter" class="selectpicker form-control" data-live-search="true" data-width="100%" onchange="this.form.submit();">
                                <option value="">Tous les états (<?php echo $total_visiteurs; ?>)</option>
                                <option value="En ligne" <?php echo $etat_filter === 'En ligne' ? 'selected' : ''; ?>>En ligne</option>
                                <option value="Hors ligne" <?php echo $etat_filter === 'Hors ligne' ? 'selected' : ''; ?>>Hors ligne</option>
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

            <!-- Tableau -->
            <div class="github-card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Utilisateur</th>
                                <th>Date Conn.</th>
                                <th>Heure Conn.</th>
                                <th>Date Déc.</th>
                                <th>Heure Déc.</th>
                                <th>Durée (Date)</th>
                                <th>Durée (Heure)</th>
                                <th>État</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($visiteurs)): ?>
                                <tr><td colspan="10" class="text-center text-muted py-4">Aucun visiteur trouvé.</td></tr>
                            <?php else: foreach ($visiteurs as $v): ?>
                                <tr>
                                    <td><strong><?php echo $v['id']; ?></strong></td>
                                    <td><div class="text-truncate" style="max-width: 140px;" title="<?php echo htmlspecialchars($v['nom_prenom'] ?? ''); ?>">
                                        <?php echo htmlspecialchars($v['nom_prenom'] ?? '<em>Inconnu</em>'); ?>
                                    </div></td>
                                    <td><?php echo $v['date_connexion'] ? date('d/m/Y', strtotime($v['date_connexion'])) : '-'; ?></td>
                                    <td><?php echo $v['heure_connexion'] ?: '-'; ?></td>
                                    <td><?php echo $v['date_deconnexion'] ? date('d/m/Y', strtotime($v['date_deconnexion'])) : '-'; ?></td>
                                    <td><?php echo $v['heure_deconnexion'] ?: '-'; ?></td>
                                    <td class="text-sm"><?php echo htmlspecialchars($v['duree_date'] ?: '-'); ?></td>
                                    <td class="text-sm"><?php echo htmlspecialchars($v['duree_heure'] ?: '-'); ?></td>
                                    <td>
                                        <span class="badge <?php
                                            echo match($v['etat_connexion'] ?? '') {
                                                'En ligne' => 'badge-success',
                                                'Hors ligne' => 'badge-danger',
                                                default => 'badge-secondary'
                                            };
                                        ?>">
                                            <?php echo htmlspecialchars($v['etat_connexion'] ?? 'Inconnu'); ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group" role="group">
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="edit_visiteur_id" value="<?php echo $v['id']; ?>">
                                                <input type="hidden" name="page" value="<?php echo $page; ?>">
                                                <input type="hidden" name="etat_filter" value="<?php echo htmlspecialchars($etat_filter); ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-primary btn-modifier" title="Modifier">
                                                    Modifier
                                                </button>
                                            </form>
                                            <button type="button" class="btn btn-sm btn-outline-danger btn-supprimer"
                                                    data-bs-toggle="modal" data-bs-target="#deleteModal"
                                                    data-visiteur-id="<?php echo $v['id']; ?>"
                                                    data-visiteur-nom="<?php echo htmlspecialchars($v['nom_prenom'] ?? 'ID ' . $v['id']); ?>"
                                                    title="Supprimer">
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
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Pagination" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <button type="submit" form="filterForm" name="page" value="<?php echo $page - 1; ?>" class="page-link">Précédent</button>
                            </li>
                            <?php
                            $start = max(1, $page - 2);
                            $end = min($total_pages, $page + 2);
                            if ($start > 1): ?>
                                <li class="page-item"><button type="submit" form="filterForm" name="page" value="1" class="page-link">1</button></li>
                                <?php if ($start > 2): ?><li class="page-item disabled"><span class="page-link">...</span></li><?php endif; ?>
                            <?php endif; ?>
                            <?php for ($i = $start; $i <= $end; $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <button type="submit" form="filterForm" name="page" value="<?php echo $i; ?>" class="page-link"><?php echo $i; ?></button>
                                </li>
                            <?php endfor; ?>
                            <?php if ($end < $total_pages): ?>
                                <?php if ($end < $total_pages - 1): ?><li class="page-item disabled"><span class="page-link">...</span></li><?php endif; ?>
                                <li class="page-item"><button type="submit" form="filterForm" name="page" value="<?php echo $total_pages; ?>" class="page-link"><?php echo $total_pages; ?></button></li>
                            <?php endif; ?>
                            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                <button type="submit" form="filterForm" name="page" value="<?php echo $page + 1; ?>" class="page-link">Suivant</button>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Modal Complet -->
    <div class="modal fade" id="visiteurModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $edit_visiteur ? 'Modifier Visiteur' : 'Ajouter Visiteur'; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="visiteurForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?php echo $edit_visiteur ? 'edit' : 'add'; ?>">
                        <?php if ($edit_visiteur): ?>
                            <input type="hidden" name="id" value="<?php echo $edit_visiteur['id']; ?>">
                        <?php endif; ?>
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <input type="hidden" name="etat_filter" value="<?php echo htmlspecialchars($etat_filter); ?>">

                        <div class="row g-3">
                            <!-- Utilisateur -->
                            <div class="col-md-6">
                                <label class="form-label">Utilisateur <span class="text-danger">*</span></label>
                                <select name="reference" class="selectpicker form-control" data-live-search="true" data-width="100%" required>
                                    <option value="">Choisir...</option>
                                    <?php foreach ($liste_utilisateurs as $user): ?>
                                        <option value="<?php echo $user['utilisateur_id']; ?>" 
                                            <?php echo ($edit_visiteur['reference'] ?? '') == $user['utilisateur_id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($user['nom_prenom']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- État -->
                            <div class="col-md-6">
                                <label class="form-label">État <span class="text-danger">*</span></label>
                                <select name="etat_connexion" class="selectpicker form-control" data-live-search="true" data-width="100%" required>
                                    <option value="En ligne" <?php echo ($edit_visiteur['etat_connexion'] ?? '') === 'En ligne' ? 'selected' : ''; ?>>En ligne</option>
                                    <option value="Hors ligne" <?php echo ($edit_visiteur['etat_connexion'] ?? '') === 'Hors ligne' ? 'selected' : ''; ?>>Hors ligne</option>
                                </select>
                            </div>

                            <!-- Connexion -->
                            <div class="col-md-3">
                                <label class="form-label">Date Connexion</label>
                                <input type="date" name="date_connexion" class="form-control" value="<?php echo $edit_visiteur['date_connexion'] ?? ''; ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Heure Connexion</label>
                                <input type="time" name="heure_connexion" class="form-control" value="<?php echo $edit_visiteur['heure_connexion'] ?? ''; ?>">
                            </div>

                            <!-- Déconnexion -->
                            <div class="col-md-3">
                                <label class="form-label">Date Déconnexion</label>
                                <input type="date" name="date_deconnexion" class="form-control" value="<?php echo $edit_visiteur['date_deconnexion'] ?? ''; ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Heure Déconnexion</label>
                                <input type="time" name="heure_deconnexion" class="form-control" value="<?php echo $edit_visiteur['heure_deconnexion'] ?? ''; ?>">
                            </div>

                            <!-- Durée -->
                            <div class="col-md-6">
                                <label class="form-label">Durée (Date)</label>
                                <input type="text" name="duree_date" class="form-control" placeholder="ex: 2 jours" value="<?php echo htmlspecialchars($edit_visiteur['duree_date'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Durée (Heure)</label>
                                <input type="text" name="duree_heure" class="form-control" placeholder="ex: 03:45:12" value="<?php echo htmlspecialchars($edit_visiteur['duree_heure'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn"><?php echo $edit_visiteur ? 'Modifier' : 'Ajouter'; ?></button>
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
                    <h5 class="modal-title text-danger">Confirmer la suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" id="delete_id">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <input type="hidden" name="etat_filter" value="<?php echo htmlspecialchars($etat_filter); ?>">
                        <p>Supprimer le visiteur <strong id="delete_nom"></strong> ?</p>
                        <p class="text-danger"><small>Cette action est irréversible.</small></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn-danger">Supprimer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    
    <script>
        // Réinitialiser filtre
        <?php if (isset($_POST['reset_filter'])): ?>
            document.querySelector('select[name="etat_filter"]').value = '';
            document.getElementById('filterForm').submit();
        <?php endif; ?>

        // Ouvrir modal en édition
        <?php if ($edit_visiteur): ?>
            document.addEventListener('DOMContentLoaded', () => {
                new bootstrap.Modal(document.getElementById('visiteurModal')).show();
            });
        <?php endif; ?>

        // Modal suppression
        document.getElementById('deleteModal').addEventListener('show.bs.modal', function (e) {
            const button = e.relatedTarget;
            const id = button.getAttribute('data-visiteur-id');
            const nom = button.getAttribute('data-visiteur-nom');
            document.getElementById('delete_id').value = id;
            document.getElementById('delete_nom').textContent = nom;
        });
    </script>
</body>
</html>