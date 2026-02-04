<?php
// session_start();
require 'database/database.php';

// === Gestion des actions (Ajouter, Modifier, Supprimer) ===
$message = $error = '';
$edit_contact = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // === Ajouter ou Modifier ===
        if (isset($_POST['action']) && in_array($_POST['action'], ['add', 'edit'])) {
            $code_contact = $_POST['code_contact'] ?? ($_POST['action'] === 'add' ? 'CONT_' . uniqid() : '');
            $nom_prenom_contact = trim($_POST['nom_prenom_contact']);
            $telephone_contact = trim($_POST['telephone_contact']);
            $proprietaire = trim($_POST['proprietaire']);
            $etat_contact = $_POST['etat_contact'];

            // Validation
            if (empty($nom_prenom_contact) || empty($telephone_contact) || empty($etat_contact)) {
                throw new Exception('Les champs obligatoires sont requis.');
            }

            if (!preg_match('/^\+?[0-9]{8,15}$/', $telephone_contact)) {
                throw new Exception('Numéro de téléphone invalide (ex: +22501234567).');
            }

            // Vérifier unicité du code_contact
            $stmt = $con->prepare('SELECT COUNT(*) FROM contacts WHERE code_contact = ? AND code_contact != ?');
            $stmt->execute([$code_contact, $code_contact]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Ce code contact existe déjà.');
            }

            // Vérifier unicité du téléphone
            $stmt = $con->prepare('SELECT COUNT(*) FROM contacts WHERE telephone_contact = ? AND code_contact != ?');
            $stmt->execute([$telephone_contact, $code_contact]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Ce numéro de téléphone est déjà utilisé.');
            }

            if ($_POST['action'] === 'add') {
                $stmt = $con->prepare('INSERT INTO contacts (code_contact, nom_prenom_contact, telephone_contact, proprietaire, etat_contact) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$code_contact, $nom_prenom_contact, $telephone_contact, $proprietaire, $etat_contact]);

                // Audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout contact', 'Contacts', "Ajout: $code_contact", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Contact ajouté avec succès.';
            } else {
                $stmt = $con->prepare('UPDATE contacts SET nom_prenom_contact = ?, telephone_contact = ?, proprietaire = ?, etat_contact = ? WHERE code_contact = ?');
                $stmt->execute([$nom_prenom_contact, $telephone_contact, $proprietaire, $etat_contact, $code_contact]);

                // Audit
                $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['utilisateur_id'], 'Modification contact', 'Contacts', "Modif: $code_contact", date('Y-m-d H:i:s'), 'Succès']);
                $message = 'Contact modifié avec succès.';
            }
        }

        // === Supprimer ===
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $code_contact = $_POST['code_contact'];
            $stmt = $con->prepare('DELETE FROM contacts WHERE code_contact = ?');
            $stmt->execute([$code_contact]);

            // Audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression contact', 'Contacts', "Suppr: $code_contact", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Contact supprimé avec succès.';
        }

        // === Charger contact pour modification ===
        if (isset($_POST['edit_contact_code'])) {
            $stmt = $con->prepare('SELECT * FROM contacts WHERE code_contact = ?');
            $stmt->execute([$_POST['edit_contact_code']]);
            $edit_contact = $stmt->fetch(PDO::FETCH_ASSOC);
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// === Paramètres de pagination et filtre ===
$limit = 10;
$page = max(1, (int)($_POST['page'] ?? 1));
$offset = ($page - 1) * $limit;
$proprietaire_filter = $_POST['proprietaire_filter'] ?? '';

// === Liste des utilisateurs pour filtre ===
$stmt = $con->prepare('SELECT utilisateur_id, nom_prenom FROM utilisateurs ORDER BY nom_prenom');
$stmt->execute();
$liste_utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// === Compter total pour pagination ===
$count_sql = 'SELECT COUNT(*) FROM contacts c';
$count_params = [];
if (!empty($proprietaire_filter)) {
    $count_sql .= ' WHERE c.proprietaire LIKE ?';
    $count_params[] = "%$proprietaire_filter%";
}
$stmt = $con->prepare($count_sql);
$stmt->execute($count_params);
$total_contacts = $stmt->fetchColumn();
$total_pages = max(1, ceil($total_contacts / $limit));

// === Récupérer les contacts avec filtre et pagination ===
$sql = 'SELECT c.*, u.nom_prenom as nom_utilisateur 
        FROM contacts c 
        LEFT JOIN utilisateurs u ON c.proprietaire LIKE CONCAT("%", u.nom_prenom, "%")';
$params = [];

if (!empty($proprietaire_filter)) {
    $sql .= ' WHERE c.proprietaire LIKE ?';
    $params[] = "%$proprietaire_filter%";
}
$sql .= ' ORDER BY c.nom_prenom_contact ASC LIMIT ? OFFSET ?';

$stmt = $con->prepare($sql);
$paramIndex = 1;
if (!empty($proprietaire_filter)) {
    $stmt->bindValue($paramIndex++, "%$proprietaire_filter%", PDO::PARAM_STR);
}
$stmt->bindValue($paramIndex++, $limit, PDO::PARAM_INT);
$stmt->bindValue($paramIndex++, $offset, PDO::PARAM_INT);
$stmt->execute();
$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Contacts par Propriétaire</title>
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
            --light-teal: #20c997;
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
            padding: 20px;
            transition: all 0.2s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .github-card:hover {
            border-color: var(--light-blue);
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

        .badge-success { background-color: #28a745; color: white; }
        .badge-danger { background-color: #dc3545; color: white; }
        .badge-warning { background-color: #fd7e14; color: white; }
        .badge-secondary { background-color: #6c757d; color: white; }

        .table th {
            font-weight: 600;
            font-size: 14px;
            color: var(--light-text-secondary);
        }

        .table td {
            font-size: 14px;
            vertical-align: middle;
        }

        .pagination .page-link {
            color: var(--light-text);
            border-color: var(--light-border);
        }

        .pagination .page-item.active .page-link {
            background-color: var(--light-blue);
            border-color: var(--light-blue);
            color: white;
        }

        @media (max-width: 991.98px) {
            .github-main { margin-left: 0; }
        }

        <?php if (!in_array($_SESSION['role'] ?? '', ['Administrateur', 'Superviseur'])): ?>
            .btn-modifier, .btn-supprimer { display: none; }
        <?php endif; ?>
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Contacts par Propriétaire</h4>
                <button class="btn github-btn btn-modifier" data-bs-toggle="modal" data-bs-target="#contactModal">
                    <i class="bi bi-person-plus me-1"></i>Nouveau contact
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

            <!-- Formulaire principal -->
            <form method="POST" id="mainForm">
                <input type="hidden" name="page" value="<?php echo $page; ?>">
                <input type="hidden" name="proprietaire_filter" value="<?php echo htmlspecialchars($proprietaire_filter); ?>">

                <!-- Filtre par propriétaire -->
                <div class="github-card mb-4">
                    <h5 class="mb-3">Filtrer par propriétaire</h5>
                    <div class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <select name="proprietaire_filter" class="selectpicker form-control" data-live-search="true" data-width="100%" onchange="this.form.submit();">
                                <option value="">Tous les propriétaires (<?php echo $total_contacts; ?>)</option>
                                <?php foreach ($liste_utilisateurs as $user): ?>
                                    <option value="<?php echo htmlspecialchars($user['nom_prenom']); ?>" 
                                        <?php echo $proprietaire_filter === $user['nom_prenom'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($user['nom_prenom']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn github-btn w-100">
                                <i class="bi bi-funnel me-1"></i>Filtrer
                            </button>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" name="reset_filter" class="btn btn-outline-secondary w-100">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>Réinitialiser
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Résumé -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <p class="text-muted mb-0">
                        Affichage de <strong><?php echo count($contacts); ?></strong> sur <strong><?php echo $total_contacts; ?></strong> contact(s)
                        <?php if ($proprietaire_filter): ?> pour <strong><?php echo htmlspecialchars($proprietaire_filter); ?></strong><?php endif; ?>
                    </p>
                </div>

                <!-- Tableau -->
                <div class="github-card">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Nom & Prénom</th>
                                    <th>Téléphone</th>
                                    <th>Propriétaire</th>
                                    <th>État</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($contacts)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">
                                            Aucun contact trouvé.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($contacts as $contact): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($contact['code_contact']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($contact['nom_prenom_contact']); ?></td>
                                            <td>
                                                <i class="bi bi-telephone text-success me-1"></i>
                                                <?php echo htmlspecialchars($contact['telephone_contact']); ?>
                                            </td>
                                            <td>
                                                <div class="text-truncate" style="max-width: 180px;" title="<?php echo htmlspecialchars($contact['proprietaire']); ?>">
                                                    <?php echo htmlspecialchars($contact['proprietaire'] ?: '-'); ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?php
                                                $etat = $contact['etat_contact'] ?? 'Inconnu';
                                                $badge = match($etat) {
                                                    'Actif' => 'badge-success',
                                                    'Inactif', 'Bloqué' => 'badge-danger',
                                                    'En attente' => 'badge-warning',
                                                    default => 'badge-secondary'
                                                };
                                                ?>
                                                <span class="badge <?php echo $badge; ?>">
                                                    <?php echo htmlspecialchars($etat); ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <div class="btn-group" role="group">
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="edit_contact_code" value="<?php echo $contact['code_contact']; ?>">
                                                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                                                        <input type="hidden" name="proprietaire_filter" value="<?php echo htmlspecialchars($proprietaire_filter); ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-primary btn-modifier" title="Modifier">
                                                            <i class="bi bi-pencil"></i>
                                                        </button>
                                                    </form>
                                                    <button type="button" class="btn btn-sm btn-outline-danger btn-supprimer"
                                                            data-bs-toggle="modal" data-bs-target="#deleteModal"
                                                            data-contact-code="<?php echo $contact['code_contact']; ?>"
                                                            data-contact-name="<?php echo htmlspecialchars($contact['nom_prenom_contact']); ?>"
                                                            title="Supprimer">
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
                    <?php if ($total_pages > 1): ?>
                        <nav aria-label="Pagination" class="mt-4">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                    <button type="submit" name="page" value="<?php echo $page - 1; ?>" class="page-link" <?php echo $page <= 1 ? 'disabled' : ''; ?>>
                                        Précédent
                                    </button>
                                </li>

                                <?php
                                $start = max(1, $page - 2);
                                $end = min($total_pages, $page + 2);
                                if ($start > 1): ?>
                                    <li class="page-item">
                                        <button type="submit" name="page" value="1" class="page-link">1</button>
                                    </li>
                                    <?php if ($start > 2): ?>
                                        <li class="page-item disabled"><span class="page-link">...</span></li>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <?php for ($i = $start; $i <= $end; $i++): ?>
                                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                        <button type="submit" name="page" value="<?php echo $i; ?>" class="page-link">
                                            <?php echo $i; ?>
                                        </button>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($end < $total_pages): ?>
                                    <?php if ($end < $total_pages - 1): ?>
                                        <li class="page-item disabled"><span class="page-link">...</span></li>
                                    <?php endif; ?>
                                    <li class="page-item">
                                        <button type="submit" name="page" value="<?php echo $total_pages; ?>" class="page-link">
                                            <?php echo $total_pages; ?>
                                        </button>
                                    </li>
                                <?php endif; ?>

                                <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                    <button type="submit" name="page" value="<?php echo $page + 1; ?>" class="page-link" <?php echo $page >= $total_pages ? 'disabled' : ''; ?>>
                                        Suivant
                                    </button>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </main>

    <!-- Modal Ajouter / Modifier -->
    <div class="modal fade" id="contactModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $edit_contact ? 'Modifier Contact' : 'Ajouter Contact'; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?php echo $edit_contact ? 'edit' : 'add'; ?>">
                        <input type="hidden" name="code_contact" value="<?php echo $edit_contact['code_contact'] ?? ''; ?>">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <input type="hidden" name="proprietaire_filter" value="<?php echo htmlspecialchars($proprietaire_filter); ?>">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Code Contact <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="code_contact" value="<?php echo $edit_contact['code_contact'] ?? ''; ?>" <?php echo $edit_contact ? 'readonly' : 'required'; ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nom & Prénom <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nom_prenom_contact" value="<?php echo $edit_contact['nom_prenom_contact'] ?? ''; ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Téléphone <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="telephone_contact" value="<?php echo $edit_contact['telephone_contact'] ?? ''; ?>" required placeholder="+225...">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">État <span class="text-danger">*</span></label>
                                <select class="selectpicker form-control" data-live-search="true" data-width="100%" name="etat_contact" required>
                                    <option value="Actif" <?php echo ($edit_contact['etat_contact'] ?? '') === 'Actif' ? 'selected' : ''; ?>>Actif</option>
                                    <option value="Inactif" <?php echo ($edit_contact['etat_contact'] ?? '') === 'Inactif' ? 'selected' : ''; ?>>Inactif</option>
                                    <option value="En attente" <?php echo ($edit_contact['etat_contact'] ?? '') === 'En attente' ? 'selected' : ''; ?>>En attente</option>
                                    <option value="Bloqué" <?php echo ($edit_contact['etat_contact'] ?? '') === 'Bloqué' ? 'selected' : ''; ?>>Bloqué</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Propriétaire</label>
                                <textarea class="form-control" name="proprietaire" rows="2"><?php echo $edit_contact['proprietaire'] ?? ''; ?></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn github-btn"><?php echo $edit_contact ? 'Modifier' : 'Ajouter'; ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Supprimer -->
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
                        <input type="hidden" name="code_contact" id="delete_code_contact">
                        <input type="hidden" name="page" value="<?php echo $page; ?>">
                        <input type="hidden" name="proprietaire_filter" value="<?php echo htmlspecialchars($proprietaire_filter); ?>">
                        <p>Supprimer le contact <strong id="delete_contact_name"></strong> ?</p>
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
        // Réinitialiser le filtre
        <?php if (isset($_POST['reset_filter'])): ?>
            document.querySelector('select[name="proprietaire_filter"]').value = '';
            document.getElementById('mainForm').submit();
        <?php endif; ?>

        // Ouvrir modal modification automatiquement
        <?php if ($edit_contact): ?>
            document.addEventListener('DOMContentLoaded', () => {
                new bootstrap.Modal(document.getElementById('contactModal')).show();
            });
        <?php endif; ?>

        // Modal suppression
        document.getElementById('deleteModal').addEventListener('show.bs.modal', function (e) {
            const button = e.relatedTarget;
            const code = button.getAttribute('data-contact-code');
            const name = button.getAttribute('data-contact-name');
            document.getElementById('delete_code_contact').value = code;
            document.getElementById('delete_contact_name').textContent = name;
        });

        // Format téléphone
        document.querySelectorAll('input[name="telephone_contact"]').forEach(input => {
            input.addEventListener('input', function(e) {
                let v = e.target.value.replace(/\D/g, '');
                if (v && !v.startsWith('225')) v = '225' + v;
                if (v) e.target.value = '+' + v;
            });
        });
    </script>
</body>
</html>