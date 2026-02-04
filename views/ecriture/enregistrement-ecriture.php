<?php
//session_start();
require 'database/database.php';


// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add Écriture
        if (isset($_POST['btn_ajouter'])) {
            $numero_ecriture = trim(htmlspecialchars($_POST['sai_numero_ecriture']));
            $numero_facture = trim(htmlspecialchars($_POST['sai_numero_facture'] ?? ''));
            $date_ecriture = $_POST['sai_date_ecriture'];
            $libelle_ecriture = htmlspecialchars($_POST['sai_libelle_ecriture']);
            $debit = floatval($_POST['sai_debit'] ?? 0);
            $credit = floatval($_POST['sai_credit'] ?? 0);
            $compte_general = strtoupper(trim(htmlspecialchars($_POST['sai_compte_general'])));
            $compte_tiers = strtoupper(trim(htmlspecialchars($_POST['sai_compte_tiers'] ?? '')));
            $commentaires = htmlspecialchars($_POST['sai_commentaires'] ?? '');
            $statut_ecriture = htmlspecialchars($_POST['sai_statut_ecriture']);

            // Validation
            if (empty($numero_ecriture) || empty($date_ecriture) || empty($libelle_ecriture) || empty($compte_general) || empty($statut_ecriture)) {
                throw new Exception('Numéro, Date, Libellé, Compte général et Statut sont obligatoires.');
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
                throw new Exception('Compte général invalide (max 10 caractères alphanumériques).');
            }
            if (!empty($compte_tiers) && !preg_match('/^[0-9A-Z]{1,10}$/', $compte_tiers)) {
                throw new Exception('Compte tiers invalide.');
            }

            // Vérifier unicité du numéro d'écriture
            $stmt = $con->prepare('SELECT COUNT(*) FROM ecritures_comptables WHERE numero_ecriture = ?');
            $stmt->execute([$numero_ecriture]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Ce numéro d\'écriture existe déjà.');
            }

            // Vérifier que le compte général existe dans plan_comptable
            $stmt = $con->prepare('SELECT COUNT(*) FROM plan_comptable WHERE code = ?');
            $stmt->execute([$compte_general]);
            if ($stmt->fetchColumn() == 0) {
                throw new Exception('Compte général inconnu dans le plan comptable.');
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
            $stmt = $con->prepare('
                INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) 
                VALUES (?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $_SESSION['utilisateur_id'],
                'Ajout écriture',
                'Écritures Comptables',
                "Écriture ajoutée: $numero_ecriture | $compte_general | " . ($debit > 0 ? "D:$debit" : "C:$credit"),
                date('Y-m-d H:i:s'),
                'Succès'
            ]);

            $message = 'Écriture ajoutée avec succès.';

        }

        // Update Écriture
        if (isset($_POST['btn_modifier'])) {
            $id_ecriture = $_POST['ecriture_id'];
            $numero_ecriture = trim(htmlspecialchars($_POST['sai_numero_ecriture']));
            $numero_facture = trim(htmlspecialchars($_POST['sai_numero_facture'] ?? ''));
            $date_ecriture = $_POST['sai_date_ecriture'];
            $libelle_ecriture = htmlspecialchars($_POST['sai_libelle_ecriture']);
            $debit = floatval($_POST['sai_debit'] ?? 0);
            $credit = floatval($_POST['sai_credit'] ?? 0);
            $compte_general = strtoupper(trim(htmlspecialchars($_POST['sai_compte_general'])));
            $compte_tiers = strtoupper(trim(htmlspecialchars($_POST['sai_compte_tiers'] ?? '')));
            $commentaires = htmlspecialchars($_POST['sai_commentaires'] ?? '');
            $statut_ecriture = htmlspecialchars($_POST['sai_statut_ecriture']);

            // Validation
            if (empty($numero_ecriture) || empty($date_ecriture) || empty($libelle_ecriture) || empty($compte_general) || empty($statut_ecriture)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }
            if ($debit > 0 && $credit > 0) {
                throw new Exception('Une écriture ne peut avoir à la fois un débit et un crédit.');
            }
            if ($debit == 0 && $credit == 0) {
                throw new Exception('L\'écriture doit avoir un débit ou un crédit.');
            }

            // Vérifier unicité du numéro (sauf lui-même)
            $stmt = $con->prepare('SELECT COUNT(*) FROM ecritures_comptables WHERE numero_ecriture = ? AND id_ecriture != ?');
            $stmt->execute([$numero_ecriture, $id_ecriture]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Ce numéro d\'écriture est déjà utilisé.');
            }

            // Vérifier compte général
            $stmt = $con->prepare('SELECT COUNT(*) FROM plan_comptable WHERE code = ?');
            $stmt->execute([$compte_general]);
            if ($stmt->fetchColumn() == 0) {
                throw new Exception('Compte général inconnu.');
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
            $stmt = $con->prepare('
                INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) 
                VALUES (?, ?, ?, ?, ?, ?)
            ');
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

        // Delete Écriture
        if (isset($_POST['btn_supprimer'])) {
            $id_ecriture = $_POST['ecriture_id'];

            // Récupérer pour audit
            $stmt = $con->prepare('SELECT numero_ecriture, compte_general FROM ecritures_comptables WHERE id_ecriture = ?');
            $stmt->execute([$id_ecriture]);
            $ecriture = $stmt->fetch(PDO::FETCH_ASSOC);

            $stmt = $con->prepare('DELETE FROM ecritures_comptables WHERE id_ecriture = ?');
            $stmt->execute([$id_ecriture]);

            // Audit
            $stmt = $con->prepare('
                INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) 
                VALUES (?, ?, ?, ?, ?, ?)
            ');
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

        // Search Écriture
        if (isset($_POST['btn_rechercher'])) {
            $search_numero = trim($_POST['sai_rechercher'] ?? '');
            if (!empty($search_numero)) {
                $stmt = $con->prepare('SELECT * FROM ecritures_comptables WHERE numero_ecriture = ?');
                $stmt->execute([$search_numero]);
                $edit_ecriture = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$edit_ecriture) {
                    $error = 'Aucune écriture trouvée avec ce numéro.';
                }
            } else {
                $error = 'Veuillez entrer un numéro d\'écriture.';
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Liste des écritures pour recherche
$stmt = $con->prepare('
    SELECT e.id_ecriture, e.numero_ecriture, e.libelle_ecriture, e.compte_general, p.libelle as compte_libelle 
    FROM ecritures_comptables e 
    LEFT JOIN plan_comptable p ON e.compte_general = p.code 
    ORDER BY e.numero_ecriture DESC
');
$stmt->execute();
$liste_ecritures = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Initialiser les valeurs
$numero_ecriture = $edit_ecriture['numero_ecriture'] ?? '';
$numero_facture = $edit_ecriture['numero_facture'] ?? '';
$date_ecriture = $edit_ecriture['date_ecriture'] ?? date('Y-m-d');
$libelle_ecriture = $edit_ecriture['libelle_ecriture'] ?? '';
$debit = $edit_ecriture['debit'] ?? '0.00';
$credit = $edit_ecriture['credit'] ?? '0.00';
$compte_general = $edit_ecriture['compte_general'] ?? '';
$compte_tiers = $edit_ecriture['compte_tiers'] ?? '';
$commentaires = $edit_ecriture['commentaires'] ?? '';
$statut_ecriture = $edit_ecriture['statut_ecriture'] ?? 'Validée';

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
            padding: 20px;
            width: 100%;
            max-width: 100%;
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
            padding: 8px 16px;
            font-size: 14px;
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
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
        }

        .github-btn-danger:hover {
            background-color: #dc3545;
        }

        .github-btn-outline {
            background-color: transparent;
            color: var(--light-text);
            border: 1px solid var(--light-border);
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
        }

        .github-btn-outline:hover {
            background-color: var(--light-hover);
            border-color: var(--light-text);
        }

        .debit { color: #dc3545; }
        .credit { color: #28a745; }

        @media (max-width: 991.98px) {
            .github-main { margin-left: 0; }
            .github-card { width: 100%; max-width: 100%; }
        }

        <?php if ($_SESSION['role'] !== 'Administrateur' && $_SESSION['role'] !== 'Superviseur'): ?>
            #ajouter, #modifier, #supprimer { display: none; }
        <?php endif; ?>
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Écritures Comptables</h4>
            </div>

            <?php if (isset($message)): ?>
                <div class="alert alert-success text-center"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger text-center"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Recherche -->
            <div class="github-card mb-4">
                <h5 class="github-card-title mb-4">Recherche d'écriture</h5>
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <label for="sai_rechercher" class="form-label">Numéro d'écriture</label>
                        <select name="sai_rechercher" id="sai_rechercher" class="selectpicker form-control" data-live-search="true" data-width="100%">
                            <option value="">=== Choisir ===</option>
                            <?php foreach ($liste_ecritures as $e): ?>
                                <option value="<?php echo htmlspecialchars($e['numero_ecriture']); ?>" 
                                    <?php echo ($numero_ecriture === $e['numero_ecriture']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($e['numero_ecriture'] . ' - ' . $e['compte_libelle']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" name="btn_rechercher" class="btn github-btn w-100">
                            <i class="bi bi-search me-2"></i>Rechercher
                        </button>
                    </div>
                </form>
            </div>

            <!-- Formulaire -->
            <div class="github-card">
                <h5 class="github-card-title mb-4">
                    <?php echo isset($edit_ecriture) ? 'Modifier Écriture' : 'Nouvelle Écriture'; ?>
                </h5>
                <form method="POST">
                    <?php if (isset($edit_ecriture)): ?>
                        <input type="hidden" name="ecriture_id" value="<?php echo $edit_ecriture['id_ecriture']; ?>">
                    <?php endif; ?>

                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="sai_numero_ecriture" class="form-label">N° Écriture</label>
                            <input type="text" class="form-control" id="sai_numero_ecriture" name="sai_numero_ecriture" 
                                   placeholder="2025-001" value="<?php echo htmlspecialchars($numero_ecriture); ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label for="sai_numero_facture" class="form-label">N° Facture</label>
                            <input type="text" class="form-control" id="sai_numero_facture" name="sai_numero_facture" 
                                   value="<?php echo htmlspecialchars($numero_facture); ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="sai_date_ecriture" class="form-label">Date</label>
                            <input type="date" class="form-control" id="sai_date_ecriture" name="sai_date_ecriture" 
                                   value="<?php echo $date_ecriture; ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label for="sai_statut_ecriture" class="form-label">Statut</label>
                            <select name="sai_statut_ecriture" id="sai_statut_ecriture" class="form-control" required>
                                <option value="Validée" <?php echo $statut_ecriture === 'Validée' ? 'selected' : ''; ?>>Validée</option>
                                <option value="Brouillon" <?php echo $statut_ecriture === 'Brouillon' ? 'selected' : ''; ?>>Brouillon</option>
                                <option value="Annulée" <?php echo $statut_ecriture === 'Annulée' ? 'selected' : ''; ?>>Annulée</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mt-2">
                        <div class="col-md-6">
                            <label for="sai_libelle_ecriture" class="form-label">Libellé</label>
                            <input type="text" class="form-control" id="sai_libelle_ecriture" name="sai_libelle_ecriture" 
                                   value="<?php echo htmlspecialchars($libelle_ecriture); ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label for="sai_debit" class="form-label">Débit</label>
                            <input type="number" step="0.01" class="form-control debit" id="sai_debit" name="sai_debit" 
                                   value="<?php echo $debit; ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="sai_credit" class="form-label">Crédit</label>
                            <input type="number" step="0.01" class="form-control credit" id="sai_credit" name="sai_credit" 
                                   value="<?php echo $credit; ?>">
                        </div>
                    </div>

                    <div class="row g-3 mt-2">
                        <div class="col-md-4">
                            <label for="sai_compte_general" class="form-label">Compte Général</label>
                            <select name="sai_compte_general" id="sai_compte_general" class="selectpicker form-control" data-live-search="true" data-width="100%" required>
                                <option value="">=== Choisir ===</option>
                                <?php foreach ($comptes_generaux as $c): ?>
                                    <option value="<?php echo $c['code']; ?>" 
                                        <?php echo $compte_general === $c['code'] ? 'selected' : ''; ?>>
                                        <?php echo $c['code'] . ' - ' . $c['libelle']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="sai_compte_tiers" class="form-label">Compte Tiers</label>
                            <input type="text" class="form-control" id="sai_compte_tiers" name="sai_compte_tiers" 
                                   value="<?php echo htmlspecialchars($compte_tiers); ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="sai_commentaires" class="form-label">Commentaires</label>
                            <textarea class="form-control" id="sai_commentaires" name="sai_commentaires" rows="1"><?php echo htmlspecialchars($commentaires); ?></textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-center gap-2 mt-4">
                        <button id="ajouter" class="btn github-btn" name="btn_ajouter" 
                                <?php echo isset($edit_ecriture) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-check-circle me-1"></i>Ajouter
                        </button>
                        <button id="modifier" class="btn github-btn" name="btn_modifier" 
                                <?php echo !isset($edit_ecriture) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-pencil me-1"></i>Modifier
                        </button>
                        <button id="supprimer" class="btn github-btn-danger" name="btn_supprimer" 
                                <?php echo !isset($edit_ecriture) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-trash me-1"></i>Supprimer
                        </button>
                        <?php if (isset($edit_ecriture)): ?>
                            <a href="" class="btn github-btn-outline">
                                <i class="bi bi-x-circle me-1"></i>Annuler
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </main>

    
</body>
</html>