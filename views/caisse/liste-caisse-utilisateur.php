<?php
require 'database/database.php';


// === GESTION DES ACTIONS ===
$message = $error = '';
$utilisateur_id = $_POST['utilisateur_id'] ?? '';
$date_debut = $_POST['date_debut'] ?? '';
$date_fin = $_POST['date_fin'] ?? '';
$search = $_POST['search'] ?? '';
$page = max(1, intval($_POST['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // === AJOUT / MODIFICATION ===
        if (isset($_POST['action']) && in_array($_POST['action'], ['add', 'edit'])) {
            $numero_caisse = $_POST['numero_caisse'] ?? 'CAI_' . strtoupper(substr(uniqid(), -6));
            $date_caisse = $_POST['date_caisse'] ?? '';
            $heure_caisse = $_POST['heure_caisse'] ?? '';
            $montant_caisse = floatval($_POST['montant_caisse'] ?? 0);
            $frais_caisse = floatval($_POST['frais_caisse'] ?? 0);
            $montant_total = $montant_caisse + $frais_caisse;
            $type_caisse = $_POST['type_caisse'] ?? '';
            $motif_caisse = $_POST['motif_caisse'] ?? '';
            $mode_reglement = $_POST['mode_reglement'] ?? '';
            $numero_reglement = $_POST['numero_reglement'] ?? '';
            $reference_reglement = $_POST['reference_reglement'] ?? '';
            $utilisateur_id_form = $_SESSION['utilisateur_id'];
            $etat_caisse = $_POST['etat_caisse'] ?? '';

            // Validation
            if (empty($date_caisse) || empty($type_caisse) || empty($mode_reglement) || empty($etat_caisse)) {
                throw new Exception('Champs obligatoires manquants.');
            }
            if ($montant_caisse < 0 || $frais_caisse < 0) {
                throw new Exception('Montants invalides.');
            }

            if ($_POST['action'] === 'add') {
                $stmt = $con->prepare('SELECT 1 FROM caisses WHERE numero_caisse = ?');
                $stmt->execute([$numero_caisse]);
                if ($stmt->fetch()) {
                    throw new Exception('Numéro de caisse déjà utilisé.');
                }

                $sql = 'INSERT INTO caisses (numero_caisse, date_caisse, heure_caisse, montant_caisse, frais_caisse, montant_total, type_caisse, motif_caisse, mode_reglement, numero_reglement, reference_reglement, utilisateur_id, etat_caisse)
                        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)';
                $con->prepare($sql)->execute([
                    $numero_caisse, $date_caisse, $heure_caisse, $montant_caisse, $frais_caisse,
                    $montant_total, $type_caisse, $motif_caisse, $mode_reglement,
                    $numero_reglement, $reference_reglement, $utilisateur_id_form, $etat_caisse
                ]);

                $con->prepare('INSERT INTO audits (utilisateur_id,action,module,details,date_action,etat_audit) VALUES (?,?,?,?,?,?)')
                    ->execute([$_SESSION['utilisateur_id'], 'Ajout caisse', 'Caisses', "Caisse $numero_caisse", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Caisse ajoutée.';
            } else {
                $sql = 'UPDATE caisses SET date_caisse=?, heure_caisse=?, montant_caisse=?, frais_caisse=?, montant_total=?, type_caisse=?, motif_caisse=?, mode_reglement=?, numero_reglement=?, reference_reglement=?, utilisateur_id=?, etat_caisse=? WHERE numero_caisse=?';
                $con->prepare($sql)->execute([
                    $date_caisse, $heure_caisse, $montant_caisse, $frais_caisse, $montant_total,
                    $type_caisse, $motif_caisse, $mode_reglement, $numero_reglement, $reference_reglement,
                    $utilisateur_id_form, $etat_caisse, $numero_caisse
                ]);

                $con->prepare('INSERT INTO audits (utilisateur_id,action,module,details,date_action,etat_audit) VALUES (?,?,?,?,?,?)')
                    ->execute([$_SESSION['utilisateur_id'], 'Modification caisse', 'Caisses', "Caisse $numero_caisse", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Caisse modifiée.';
            }
        }

        // === SUPPRESSION ===
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $numero_caisse = $_POST['numero_caisse'];
            $con->prepare('DELETE FROM caisses WHERE numero_caisse = ?')->execute([$numero_caisse]);

            $con->prepare('INSERT INTO audits (utilisateur_id,action,module,details,date_action,etat_audit) VALUES (?,?,?,?,?,?)')
                ->execute([$_SESSION['utilisateur_id'], 'Suppression caisse', 'Caisses', "Caisse $numero_caisse", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Caisse supprimée.';
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// === FILTRES & WHERE ===
$where = '';
$params = [];

if (!empty($utilisateur_id)) {
    $where .= "WHERE c.utilisateur_id = ?";
    $params[] = $utilisateur_id;
}
if (!empty($date_debut)) {
    $where .= $where ? ' AND ' : 'WHERE ';
    $where .= "c.date_caisse >= ?";
    $params[] = $date_debut;
}
if (!empty($date_fin)) {
    $where .= $where ? ' AND ' : 'WHERE ';
    $where .= "c.date_caisse <= ?";
    $params[] = $date_fin . ' 23:59:59';
}
if (!empty($search)) {
    $where .= $where ? ' AND (' : 'WHERE (';
    $where .= "c.numero_caisse LIKE ? OR c.type_caisse LIKE ? OR c.mode_reglement LIKE ? OR c.etat_caisse LIKE ? OR u.nom_prenom LIKE ?)";
    $like = "%$search%";
    $params = array_merge($params, array_fill(0, 5, $like));
}

// === STATISTIQUES UTILISATEUR ===
$stats = null;
if ($utilisateur_id) {
    $statsSql = "SELECT 
        COUNT(*) AS total,
        SUM(montant_total) AS montant_total,
        SUM(CASE WHEN etat_caisse = 'Succes' THEN 1 ELSE 0 END) AS succes,
        SUM(CASE WHEN etat_caisse = 'En attente' THEN 1 ELSE 0 END) AS attente,
        SUM(CASE WHEN etat_caisse = 'Echec' THEN 1 ELSE 0 END) AS echec,
        u.nom_prenom AS utilisateur_nom
        FROM caisses c
        LEFT JOIN utilisateurs u ON c.utilisateur_id = u.utilisateur_id
        $where
        GROUP BY c.utilisateur_id";
    $stmt = $con->prepare($statsSql);
    $stmt->execute($params);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
}

// === TOTAL & PAGINATION ===
$totalStmt = $con->prepare("SELECT COUNT(*) FROM caisses c LEFT JOIN utilisateurs u ON c.utilisateur_id = u.utilisateur_id $where");
$totalStmt->execute($params);
$totalCaisses = $totalStmt->fetchColumn();
$totalPages = ceil($totalCaisses / $limit);

// === LISTE CAISSES ===
$listSql = "SELECT c.*, u.nom_prenom
            FROM caisses c
            LEFT JOIN utilisateurs u ON c.utilisateur_id = u.utilisateur_id
            $where
            ORDER BY c.date_caisse DESC, c.heure_caisse DESC
            LIMIT ? OFFSET ?";
$listStmt = $con->prepare($listSql);
$listStmt->bindValue(1, $limit, PDO::PARAM_INT);
$listStmt->bindValue(2, $offset, PDO::PARAM_INT);
foreach ($params as $i => $p) {
    $listStmt->bindValue($i + 3, $p);
}
$listStmt->execute();
$caisses = $listStmt->fetchAll(PDO::FETCH_ASSOC);

// === LISTE UTILISATEURS ===
$stmt = $con->prepare('SELECT utilisateur_id, nom_prenom FROM utilisateurs ORDER BY nom_prenom');
$stmt->execute();
$utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// === ÉDITION ===
$edit_caisse = null;
if (!empty($_POST['edit_caisse_numero'])) {
    $stmt = $con->prepare('SELECT c.*, u.nom_prenom FROM caisses c LEFT JOIN utilisateurs u ON c.utilisateur_id = u.utilisateur_id WHERE c.numero_caisse = ?');
    $stmt->execute([$_POST['edit_caisse_numero']]);
    $edit_caisse = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rouah | Caisses par Utilisateur</title>
    <?php include 'config/content.php'; ?>
    <style>
        :root {
            --light-bg: #f5f5f5; --light-border: #e0e0e0; --light-blue: #0366d6; --light-green: #28a745;
            --light-red: #dc3545; --light-orange: #fd7e14; --light-purple: #6f42c1; --light-teal: #20c997;
            --light-text: #24292e; --light-hover: #f6f8fa; --light-card-bg: #ffffff;
        }
        .github-main { margin-left: 280px; background: var(--light-bg); min-height: 100vh; }
        .github-content { padding: 24px; margin-top: 70px; overflow-y: auto; height: calc(100vh - 70px); }
        .github-header { padding-bottom: 16px; border-bottom: 1px solid var(--light-border); margin-bottom: 24px; }
        .stats-card { background: linear-gradient(135deg, var(--light-blue), var(--light-purple)); color: #fff; border-radius: 8px; padding: 15px; text-align: center; }
        .stats-number { font-size: 24px; font-weight: bold; }
        .stats-label { font-size: 12px; opacity: 0.9; }
        .table-container { background: white; border: 1px solid var(--light-border); border-radius: 8px; overflow: hidden; }
        .badge-success { background: var(--light-green); }
        .badge-danger { background: var(--light-red); }
        .badge-warning { background: var(--light-orange); }
        .badge-info { background: var(--light-blue); }
        .badge-secondary { background: #6a737d; }
        .amount-positive { color: var(--light-green); font-weight: bold; }
        .fees-amount { color: var(--light-orange); font-size: 11px; }
        .motif-preview { max-width: 140px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .github-btn { background: var(--light-green); color: #fff; border-radius: 6px; padding: 5px 10px; font-size: 12px; }
        .github-btn-danger { background: var(--light-red); }
        .github-btn-warning { background: #d4a72c; color: #fff; }
        .page-item.active .page-link { background: var(--light-green); border-color: var(--light-green); }
        @media (max-width: 991px) { .github-main { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Caisses par Utilisateur</h4>
                <button class="github-btn" data-bs-toggle="modal" data-bs-target="#caisseModal">Ajouter Caisse</button>
            </div>

            <?php if ($message): ?><div class="alert alert-success"><?=htmlspecialchars($message)?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?=htmlspecialchars($error)?></div><?php endif; ?>

            <!-- Stats utilisateur -->
            <?php if ($utilisateur_id && $stats): ?>
            <div class="row mb-4">
                <div class="col-12"><div class="stats-card"><h5 class="mb-0"><?=htmlspecialchars($stats['utilisateur_nom'])?></h5><small>Période</small></div></div>
                <div class="col-md-3"><div class="stats-card"><div class="stats-number"><?=number_format($stats['total'])?></div><div class="stats-label">Caisses</div></div></div>
                <div class="col-md-3"><div class="stats-card" style="background:linear-gradient(135deg,var(--light-green),var(--light-teal));"><div class="stats-number"><?=number_format($stats['montant_total'], 2)?> FCFA</div><div class="stats-label">Montant total</div></div></div>
                <div class="col-md-3"><div class="stats-card" style="background:linear-gradient(135deg,var(--light-green),#2ea043);"><div class="stats-number"><?=$stats['succes']?></div><div class="stats-label">Succès</div></div></div>
                <div class="col-md-3"><div class="stats-card" style="background:linear-gradient(135deg,var(--light-orange),#e0b429);"><div class="stats-number"><?=$stats['attente']?></div><div class="stats-label">En attente</div></div></div>
            </div>
            <?php endif; ?>

            <!-- Filtres -->
            <div class="github-card mb-4 p-3">
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label>Utilisateur</label>
                        <select class="form-control" name="utilisateur_id">
                            <option value="">Tous</option>
                            <?php foreach ($utilisateurs as $u): ?>
                                <option value="<?=$u['utilisateur_id']?>" <?=$utilisateur_id == $u['utilisateur_id'] ? 'selected' : ''?>><?=htmlspecialchars($u['nom_prenom'])?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label>Date début</label>
                        <input type="date" class="form-control" name="date_debut" value="<?=htmlspecialchars($date_debut)?>">
                    </div>
                    <div class="col-md-3">
                        <label>Date fin</label>
                        <input type="date" class="form-control" name="date_fin" value="<?=htmlspecialchars($date_fin)?>">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn github-btn w-100">Filtrer</button>
                    </div>
                    <div class="col-12 text-end text-muted small"><?=$totalCaisses?> caisse(s)</div>
                </form>
            </div>

            <!-- Tableau -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>N°</th><th>Date/Heure</th><th>Montant</th><th>Frais</th><th>Total</th>
                                <th>Type</th><th>Motif</th><th>Mode</th><th>N° Règl.</th><th>Réf.</th><th>État</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($caisses)): ?>
                                <tr><td colspan="12" class="text-center text-muted py-4">Aucune caisse</td></tr>
                            <?php else: foreach ($caisses as $c): ?>
                                <tr>
                                    <td><strong class="text-primary"><?=htmlspecialchars($c['numero_caisse'])?></strong></td>
                                    <td><small><?=date('d/m/Y', strtotime($c['date_caisse']))?><br><?=$c['heure_caisse']?></small></td>
                                    <td class="amount-positive"><?=number_format($c['montant_caisse'], 2)?></td>
                                    <td class="fees-amount"><?=number_format($c['frais_caisse'], 2)?></td>
                                    <td><strong><?=number_format($c['montant_total'], 2)?></strong></td>
                                    <td><span class="badge <?= $c['type_caisse']==='Achat'?'badge-info':'badge-teal' ?>"><?=htmlspecialchars($c['type_caisse'])?></span></td>
                                    <td><div class="motif-preview" title="<?=htmlspecialchars($c['motif_caisse']??'')?>"><?=htmlspecialchars($c['motif_caisse']??'-')?></div></td>
                                    <td><span class="badge badge-secondary"><?=htmlspecialchars($c['mode_reglement'])?></span></td>
                                    <td><small><?=htmlspecialchars($c['numero_reglement']??'-')?></small></td>
                                    <td><small><?=htmlspecialchars($c['reference_reglement']??'-')?></small></td>
                                    <td><span class="badge <?= $c['etat_caisse']==='Succes'?'badge-success':($c['etat_caisse']==='Echec'?'badge-danger':'badge-warning') ?>">
                                        <?=htmlspecialchars($c['etat_caisse'])?></span></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="edit_caisse_numero" value="<?=$c['numero_caisse']?>">
                                                <input type="hidden" name="utilisateur_id" value="<?=htmlspecialchars($utilisateur_id)?>">
                                                <input type="hidden" name="date_debut" value="<?=htmlspecialchars($date_debut)?>">
                                                <input type="hidden" name="date_fin" value="<?=htmlspecialchars($date_fin)?>">
                                                <input type="hidden" name="page" value="<?=$page?>">
                                                <button type="submit" class="btn github-btn-warning">Modifier</button>
                                            </form>
                                            <button type="button" class="btn github-btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal"
                                                data-caisse-numero="<?=$c['numero_caisse']?>" data-caisse-montant="<?=$c['montant_caisse']?>">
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
                <div class="pagination-container p-3">
                    <nav>
                        <ul class="pagination justify-content-center mb-0">
                            <li class="page-item <?=$page<=1?'disabled':''?>">
                                <form method="POST"><input type="hidden" name="page" value="<?=$page-1?>"><input type="hidden" name="utilisateur_id" value="<?=htmlspecialchars($utilisateur_id)?>"><input type="hidden" name="date_debut" value="<?=htmlspecialchars($date_debut)?>"><input type="hidden" name="date_fin" value="<?=htmlspecialchars($date_fin)?>"><button type="submit" class="page-link">Précédent</button></form>
                            </li>
                            <?php for($i=max(1,$page-2); $i<=min($totalPages,$page+2); $i++): ?>
                                <li class="page-item <?=$i==$page?'active':''?>">
                                    <form method="POST"><input type="hidden" name="page" value="<?=$i?>"><input type="hidden" name="utilisateur_id" value="<?=htmlspecialchars($utilisateur_id)?>"><input type="hidden" name="date_debut" value="<?=htmlspecialchars($date_debut)?>"><input type="hidden" name="date_fin" value="<?=htmlspecialchars($date_fin)?>"><button type="submit" class="page-link"><?=$i?></button></form>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?=$page>=$totalPages?'disabled':''?>">
                                <form method="POST"><input type="hidden" name="page" value="<?=$page+1?>"><input type="hidden" name="utilisateur_id" value="<?=htmlspecialchars($utilisateur_id)?>"><input type="hidden" name="date_debut" value="<?=htmlspecialchars($date_debut)?>"><input type="hidden" name="date_fin" value="<?=htmlspecialchars($date_fin)?>"><button type="submit" class="page-link">Suivant</button></form>
                            </li>
                        </ul>
                    </nav>
                    <small class="text-muted d-block text-center">Page <?=$page?> / <?=$totalPages?> (<?=$totalCaisses?> caisse(s))</small>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Modal Ajout/Modification -->
    <div class="modal fade" id="caisseModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?= $edit_caisse ? 'Modifier Caisse' : 'Ajouter Caisse' ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?= $edit_caisse ? 'edit' : 'add' ?>">
                        <input type="hidden" name="numero_caisse" value="<?= $edit_caisse['numero_caisse'] ?? '' ?>">
                        <input type="hidden" name="utilisateur_id" value="<?=htmlspecialchars($utilisateur_id)?>">
                        <input type="hidden" name="date_debut" value="<?=htmlspecialchars($date_debut)?>">
                        <input type="hidden" name="date_fin" value="<?=htmlspecialchars($date_fin)?>">
                        <input type="hidden" name="page" value="<?=$page?>">

                        <div class="row g-3">
                            <div class="col-md-6"><label>Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="date_caisse" value="<?= $edit_caisse['date_caisse'] ?? date('Y-m-d') ?>" required></div>
                            <div class="col-md-6"><label>Heure</label>
                                <input type="time" class="form-control" name="heure_caisse" value="<?= $edit_caisse['heure_caisse'] ?? '' ?>"></div>
                            <div class="col-md-4"><label>Montant <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" class="form-control" name="montant_caisse" value="<?= $edit_caisse['montant_caisse'] ?? '0' ?>" required></div>
                            <div class="col-md-4"><label>Frais</label>
                                <input type="number" step="0.01" class="form-control" name="frais_caisse" value="<?= $edit_caisse['frais_caisse'] ?? '0' ?>"></div>
                            <div class="col-md-4"><label>Total</label>
                                <input type="text" class="form-control" id="montant_total" value="<?= $edit_caisse['montant_total'] ?? '0' ?>" readonly></div>
                            <div class="col-md-4"><label>Type <span class="text-danger">*</span></label>
                                <select name="type_caisse" class="form-control" required>
                                    <option value="Achat" <?= ($edit_caisse['type_caisse']??'')==='Achat'?'selected':'' ?>>Achat</option>
                                    <option value="Vente" <?= ($edit_caisse['type_caisse']??'')==='Vente'?'selected':'' ?>>Vente</option>
                                </select></div>
                            <div class="col-md-4"><label>Mode <span class="text-danger">*</span></label>
                                <select name="mode_reglement" class="form-control" required>
                                    <option value="Espèce" <?= ($edit_caisse['mode_reglement']??'')==='Espèce'?'selected':'' ?>>Espèce</option>
                                    <option value="Virement bancaire" <?= ($edit_caisse['mode_reglement']??'')==='Virement bancaire'?'selected':'' ?>>Virement</option>
                                    <option value="Wave" <?= ($edit_caisse['mode_reglement']??'')==='Wave'?'selected':'' ?>>Wave</option>
                                    <option value="Orange money" <?= ($edit_caisse['mode_reglement']??'')==='Orange money'?'selected':'' ?>>Orange Money</option>
                                </select></div>
                            <div class="col-md-4"><label>État <span class="text-danger">*</span></label>
                                <select name="etat_caisse" class="form-control" required>
                                    <option value="Succes" <?= ($edit_caisse['etat_caisse']??'')==='Succes'?'selected':'' ?>>Succès</option>
                                    <option value="Echec" <?= ($edit_caisse['etat_caisse']??'')==='Echec'?'selected':'' ?>>Échec</option>
                                    <option value="En attente" <?= ($edit_caisse['etat_caisse']??'')==='En attente'?'selected':'' ?>>En attente</option>
                                </select></div>
                            <div class="col-12"><label>Motif</label>
                                <textarea class="form-control" name="motif_caisse" rows="2"><?= $edit_caisse['motif_caisse'] ?? '' ?></textarea></div>
                            <div class="col-md-6"><label>N° Règlement</label>
                                <input type="text" class="form-control" name="numero_reglement" value="<?= $edit_caisse['numero_reglement'] ?? '' ?>"></div>
                            <div class="col-md-6"><label>Référence</label>
                                <input type="text" class="form-control" name="reference_reglement" value="<?= $edit_caisse['reference_reglement'] ?? '' ?>"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn"><?= $edit_caisse ? 'Modifier' : 'Ajouter' ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Suppression -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Confirmer</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="numero_caisse" id="deleteCaisseNumero">
                        <input type="hidden" name="utilisateur_id" value="<?=htmlspecialchars($utilisateur_id)?>">
                        <input type="hidden" name="date_debut" value="<?=htmlspecialchars($date_debut)?>">
                        <input type="hidden" name="date_fin" value="<?=htmlspecialchars($date_fin)?>">
                        <input type="hidden" name="page" value="<?=$page?>">
                        <p>Supprimer <strong id="deleteCaisseInfo"></strong> ?</p>
                        <p class="text-danger"><small>Action irréversible.</small></p>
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
        <?php if ($edit_caisse): ?>
        document.addEventListener('DOMContentLoaded', () => new bootstrap.Modal('#caisseModal').show());
        <?php endif; ?>

        // Calcul total
        document.querySelectorAll('[name="montant_caisse"], [name="frais_caisse"]').forEach(el => {
            el.addEventListener('input', () => {
                const m = parseFloat(document.querySelector('[name="montant_caisse"]').value) || 0;
                const f = parseFloat(document.querySelector('[name="frais_caisse"]').value) || 0;
                document.getElementById('montant_total').value = (m + f).toFixed(2);
            });
        });

        // Modal suppression
        document.getElementById('deleteModal').addEventListener('show.bs.modal', e => {
            const btn = e.relatedTarget;
            const num = btn.dataset.caisseNumero;
            const mont = btn.dataset.caisseMontant;
            document.getElementById('deleteCaisseNumero').value = num;
            document.getElementById('deleteCaisseInfo').textContent = `${num} (${parseFloat(mont).toFixed(2)} FCFA)`;
        });
    </script>
</body>
</html>