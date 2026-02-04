<?php
require 'database/database.php';


// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add or Update Écriture
        if (isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
            $id_ecriture = $_POST['ecriture_id'] ?? null;
            $numero_ecriture = trim(htmlspecialchars($_POST['numero_ecriture']));
            $numero_facture = trim(htmlspecialchars($_POST['numero_facture'] ?? ''));
            $date_ecriture = $_POST['date_ecriture'];
            $libelle_ecriture = htmlspecialchars($_POST['libelle_ecriture']);
            $debit = floatval($_POST['debit'] ?? 0);
            $credit = floatval($_POST['credit'] ?? 0);
            $compte_general = strtoupper(trim(htmlspecialchars($_POST['compte_general'])));
            $compte_tiers = strtoupper(trim(htmlspecialchars($_POST['compte_tiers'] ?? '')));
            $commentaires = htmlspecialchars($_POST['commentaires'] ?? '');
            $statut_ecriture = htmlspecialchars($_POST['statut_ecriture']);

            // Validation
            if (empty($numero_ecriture) || empty($date_ecriture) || empty($libelle_ecriture) || empty($compte_general) || empty($statut_ecriture)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }
            if (!preg_match('/^\d{4}-\d{3}$/', $numero_ecriture)) {
                throw new Exception('Numéro d\'écriture invalide (ex: 2025-001).');
            }
            if ($debit < 0 || $credit < 0) {
                throw new Exception('Débit et Crédit doivent être positifs.');
            }
            if ($debit > 0 && $credit > 0) {
                throw new Exception('Une écriture ne peut avoir à la fois un débit et un crédit.');
            }
            if ($debit == 0 && $credit == 0) {
                throw new Exception('L\'écriture doit avoir un débit ou un crédit.');
            }
            if (!preg_match('/^[0-9A-Z]{1,10}$/', $compte_general)) {
                throw new Exception('Compte général invalide.');
            }

            // Vérifier que le compte général existe
            $stmt = $con->prepare('SELECT COUNT(*) FROM plan_comptable WHERE code = ? AND statut = "Actif"');
            $stmt->execute([$compte_general]);
            if ($stmt->fetchColumn() == 0) {
                throw new Exception('Compte général inconnu ou inactif.');
            }

            if ($_POST['action'] === 'add') {
                // Vérifier unicité du numéro
                $stmt = $con->prepare('SELECT COUNT(*) FROM ecritures_comptables WHERE numero_ecriture = ?');
                $stmt->execute([$numero_ecriture]);
                if ($stmt->fetchColumn() > 0) {
                    throw new Exception('Ce numéro d\'écriture existe déjà.');
                }

                // Insertion
                $stmt = $con->prepare('
                    INSERT INTO ecritures_comptables 
                    (numero_ecriture, numero_facture, date_ecriture, libelle_ecriture, debit, credit, compte_general, compte_tiers, commentaires, statut_ecriture)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $stmt->execute([
                    $numero_ecriture, $numero_facture, $date_ecriture, $libelle_ecriture,
                    $debit, $credit, $compte_general, $compte_tiers, $commentaires, $statut_ecriture
                ]);

                // Audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([
                    $_SESSION['utilisateur_id'],
                    'Ajout écriture',
                    'Écritures Comptables',
                    "Écriture: $numero_ecriture | $compte_general | " . ($debit > 0 ? "D:$debit" : "C:$credit"),
                    date('Y-m-d H:i:s'),
                    'Succès'
                ]);
                $message = 'Écriture ajoutée avec succès.';
            } else {
                // Vérifier unicité du numéro (sauf lui-même)
                $stmt = $con->prepare('SELECT COUNT(*) FROM ecritures_comptables WHERE numero_ecriture = ? AND id_ecriture != ?');
                $stmt->execute([$numero_ecriture, $id_ecriture]);
                if ($stmt->fetchColumn() > 0) {
                    throw new Exception('Ce numéro d\'écriture est déjà utilisé.');
                }

                // Mise à jour
                $stmt = $con->prepare('
                    UPDATE ecritures_comptables 
                    SET numero_ecriture = ?, numero_facture = ?, date_ecriture = ?, libelle_ecriture = ?, 
                        debit = ?, credit = ?, compte_general = ?, compte_tiers = ?, commentaires = ?, statut_ecriture = ?
                    WHERE id_ecriture = ?
                ');
                $stmt->execute([
                    $numero_ecriture, $numero_facture, $date_ecriture, $libelle_ecriture,
                    $debit, $credit, $compte_general, $compte_tiers, $commentaires, $statut_ecriture, $id_ecriture
                ]);

                // Audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([
                    $_SESSION['utilisateur_id'],
                    'Modification écriture',
                    'Écritures Comptables',
                    "Écriture modifiée: $numero_ecriture | $compte_general",
                    date('Y-m-d H:i:s'),
                    'Succès'
                ]);
                $message = 'Écriture modifiée avec succès.';
            }
        }

        // Delete Écriture
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $id_ecriture = $_POST['ecriture_id'];

            // Récupérer pour audit
            $stmt = $con->prepare('SELECT numero_ecriture, compte_general FROM ecritures_comptables WHERE id_ecriture = ?');
            $stmt->execute([$id_ecriture]);
            $ecriture = $stmt->fetch(PDO::FETCH_ASSOC);

            $stmt = $con->prepare('DELETE FROM ecritures_comptables WHERE id_ecriture = ?');
            $stmt->execute([$id_ecriture]);

            // Audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $_SESSION['utilisateur_id'],
                'Suppression écriture',
                'Écritures Comptables',
                "Écriture supprimée: {$ecriture['numero_ecriture']} | {$ecriture['compte_general']}",
                date('Y-m-d H:i:s'),
                'Succès'
            ]);
            $message = 'Écriture supprimée avec succès.';
        }

        // Search & Pagination
        if (isset($_POST['search_action']) || isset($_POST['page_action'])) {
            $search = $_POST['search'] ?? '';
            $page = $_POST['page'] ?? 1;
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Récupérer l'écriture à modifier
$edit_ecriture = null;
if (isset($_POST['edit_ecriture_id'])) {
    $stmt = $con->prepare('SELECT * FROM ecritures_comptables WHERE id_ecriture = ?');
    $stmt->execute([$_POST['edit_ecriture_id']]);
    $edit_ecriture = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Paramètres de pagination
$search = $_POST['search'] ?? '';
$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Construction de la requête
$where = '';
$params = [];
if (!empty($search)) {
    $where = 'WHERE e.numero_ecriture LIKE ? OR e.libelle_ecriture LIKE ? OR p.libelle LIKE ?';
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm, $searchTerm];
}

// Total des écritures
$countStmt = $con->prepare("
    SELECT COUNT(*) 
    FROM ecritures_comptables e 
    LEFT JOIN plan_comptable p ON e.compte_general = p.code 
    $where
");
$countStmt->execute($params);
$totalEcritures = $countStmt->fetchColumn();
$totalPages = ceil($totalEcritures / $limit);

// Liste des écritures
$query = "
    SELECT e.*, p.libelle as compte_libelle 
    FROM ecritures_comptables e 
    LEFT JOIN plan_comptable p ON e.compte_general = p.code 
    $where 
    ORDER BY e.date_ecriture DESC, e.numero_ecriture DESC 
    LIMIT $limit OFFSET $offset
";
$stmt = $con->prepare($query);
$stmt->execute($params);
$ecritures = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Liste des comptes généraux
$stmt = $con->prepare('SELECT code, libelle FROM plan_comptable WHERE statut = "Actif" ORDER BY code');
$stmt->execute();
$comptes_generaux = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Écritures Comptables</title>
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

        .github-btn {
            background-color: var(--light-green);
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 6px 12px;
            font-size: 13px;
            font-weight: 500;
        }

        .github-btn:hover {
            background-color: #2ea043;
        }

        .github-btn-outline {
            background-color: transparent;
            color: var(--light-text);
            border: 1px solid var(--light-border);
            border-radius: 6px;
            padding: 6px 12px;
            font-size: 13px;
            font-weight: 500;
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
            padding: 6px 12px;
            font-size: 13px;
            font-weight: 500;
        }

        .github-btn-danger:hover {
            background-color: #dc3545;
        }

        .github-btn-warning {
            background-color: #d4a72c;
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 6px 12px;
            font-size: 13px;
            font-weight: 500;
        }

        .github-btn-warning:hover {
            background-color: #e0b429;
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

        .badge-success { background-color: var(--light-green); }
        .badge-danger { background-color: #cf222e; }
        .badge-warning { background-color: #d4a72c; color: white; }

        .debit { color: #dc3545; font-weight: bold; }
        .credit { color: #28a745; font-weight: bold; }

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
        }

        .page-item.active .page-link {
            background-color: var(--light-green);
            border-color: var(--light-green);
        }

        @media (max-width: 991.98px) {
            .github-main { margin-left: 0; }
        }
    </style>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Écritures Comptables</h4>
                <button class="github-btn" data-bs-toggle="modal" data-bs-target="#ecritureModal">
                    Ajouter une écriture
                </button>
            </div>

            <?php if (isset($message)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Recherche -->
            <div class="github-card mb-4">
                <form method="POST" class="row align-items-center">
                    <div class="col-md-8">
                        <div class="input-group">
                            <input type="text" class="form-control" name="search" placeholder="Rechercher par numéro, libellé ou compte..." value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn github-btn-outline" type="submit" name="search_action">
                                Rechercher
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4 text-end">
                        <span class="text-muted"><?php echo $totalEcritures; ?> écriture(s)</span>
                    </div>
                </form>
            </div>

            <!-- Tableau des écritures -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>N° Écriture</th>
                                <th>Libellé</th>
                                <th>Compte</th>
                                <th>Débit</th>
                                <th>Crédit</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ecritures)): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        Aucune écriture trouvée
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($ecritures as $e): ?>
                                    <tr>
                                        <td>
                                            <small><?php echo date('d/m/Y', strtotime($e['date_ecriture'])); ?></small>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($e['numero_ecriture']); ?></strong>
                                        </td>
                                        <td>
                                            <?php 
                                            $lib = htmlspecialchars($e['libelle_ecriture']);
                                            echo strlen($lib) > 40 ? substr($lib, 0, 40) . '...' : $lib;
                                            ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                <?php echo htmlspecialchars($e['compte_general']); ?>
                                            </span>
                                            <small class="d-block text-muted">
                                                <?php echo htmlspecialchars($e['compte_libelle'] ?? 'Inconnu'); ?>
                                            </small>
                                        </td>
                                        <td class="debit text-end">
                                            <?php echo $e['debit'] > 0 ? number_format($e['debit'], 2) : '-'; ?>
                                        </td>
                                        <td class="credit text-end">
                                            <?php echo $e['credit'] > 0 ? number_format($e['credit'], 2) : '-'; ?>
                                        </td>
                                        <td>
                                            <span class="badge 
                                                <?php 
                                                echo $e['statut_ecriture'] === 'Validée' ? 'badge-success' : 
                                                     ($e['statut_ecriture'] === 'Brouillon' ? 'badge-warning' : 'badge-danger');
                                                ?>">
                                                <?php echo htmlspecialchars($e['statut_ecriture']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="edit_ecriture_id" value="<?php echo $e['id_ecriture']; ?>">
                                                    <button type="submit" class="btn github-btn-warning">
                                                        Modifier
                                                    </button>
                                                </form>
                                                <button type="button" class="btn github-btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal"
                                                        data-ecriture-id="<?php echo $e['id_ecriture']; ?>" data-ecriture-name="<?php echo htmlspecialchars($e['numero_ecriture']); ?>">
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
                                    <button type="submit" class="page-link" <?php echo $page <= 1 ? 'disabled' : ''; ?>>
                                        Précédent
                                    </button>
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
                                    <button type="submit" class="page-link" <?php echo $page >= $totalPages ? 'disabled' : ''; ?>>
                                        Suivant
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </nav>
                    <div class="text-center text-muted mt-2">
                        Page <?php echo $page; ?> sur <?php echo $totalPages; ?> 
                        (<?php echo $totalEcritures; ?> écriture(s))
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Modal Ajout/Modification -->
    <div class="modal fade" id="ecritureModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $edit_ecriture ? 'Modifier Écriture' : 'Nouvelle Écriture'; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?php echo $edit_ecriture ? 'edit' : 'add'; ?>">
                        <input type="hidden" name="ecriture_id" value="<?php echo $edit_ecriture['id_ecriture'] ?? ''; ?>">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">N° Écriture <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="numero_ecriture" placeholder="2025-001" 
                                       value="<?php echo $edit_ecriture['numero_ecriture'] ?? ''; ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">N° Facture</label>
                                <input type="text" class="form-control" name="numero_facture" 
                                       value="<?php echo $edit_ecriture['numero_facture'] ?? ''; ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="date_ecriture" 
                                       value="<?php echo $edit_ecriture['date_ecriture'] ?? date('Y-m-d'); ?>" required>
                            </div>
                        </div>

                        <div class="row g-3 mt-2">
                            <div class="col-md-6">
                                <label class="form-label">Libellé <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="libelle_ecriture" 
                                       value="<?php echo $edit_ecriture['libelle_ecriture'] ?? ''; ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Débit</label>
                                <input type="number" step="0.01" class="form-control debit" name="debit" 
                                       value="<?php echo $edit_ecriture['debit'] ?? '0.00'; ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Crédit</label>
                                <input type="number" step="0.01" class="form-control credit" name="credit" 
                                       value="<?php echo $edit_ecriture['credit'] ?? '0.00'; ?>">
                            </div>
                        </div>

                        <div class="row g-3 mt-2">
                            <div class="col-md-4">
                                <label class="form-label">Compte Général <span class="text-danger">*</span></label>
                                <select name="compte_general" class="form-control" required>
                                    <option value="">=== Choisir ===</option>
                                    <?php foreach ($comptes_generaux as $c): ?>
                                        <option value="<?php echo $c['code']; ?>" 
                                            <?php echo ($edit_ecriture['compte_general'] ?? '') === $c['code'] ? 'selected' : ''; ?>>
                                            <?php echo $c['code'] . ' - ' . $c['libelle']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Compte Tiers</label>
                                <input type="text" class="form-control" name="compte_tiers" 
                                       value="<?php echo $edit_ecriture['compte_tiers'] ?? ''; ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Statut <span class="text-danger">*</span></label>
                                <select name="statut_ecriture" class="form-control" required>
                                    <option value="Validée" <?php echo ($edit_ecriture['statut_ecriture'] ?? '') === 'Validée' ? 'selected' : ''; ?>>Validée</option>
                                    <option value="Brouillon" <?php echo ($edit_ecriture['statut_ecriture'] ?? '') === 'Brouillon' ? 'selected' : ''; ?>>Brouillon</option>
                                    <option value="Annulée" <?php echo ($edit_ecriture['statut_ecriture'] ?? '') === 'Annulée' ? 'selected' : ''; ?>>Annulée</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-3">
                            <label class="form-label">Commentaires</label>
                            <textarea class="form-control" name="commentaires" rows="2"><?php echo $edit_ecriture['commentaires'] ?? ''; ?></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn github-btn-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn"><?php echo $edit_ecriture ? 'Modifier' : 'Ajouter'; ?></button>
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
                        <input type="hidden" name="ecriture_id" id="deleteEcritureId">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <p>Supprimer l'écriture <strong id="deleteEcritureName"></strong> ?</p>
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
        // Ouvrir le modal en mode édition
        <?php if (isset($edit_ecriture)): ?>
            document.addEventListener('DOMContentLoaded', () => {
                new bootstrap.Modal(document.getElementById('ecritureModal')).show();
            });
        <?php endif; ?>

        // Modal suppression
        const deleteModal = document.getElementById('deleteModal');
        deleteModal.addEventListener('show.bs.modal', event => {
            const button = event.relatedTarget;
            const id = button.getAttribute('data-ecriture-id');
            const name = button.getAttribute('data-ecriture-name');
            document.getElementById('deleteEcritureId').value = id;
            document.getElementById('deleteEcritureName').textContent = name;
        });
    </script>
</body>
</html>