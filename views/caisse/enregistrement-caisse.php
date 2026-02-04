<?php
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add Caisse
        if (isset($_POST['btn_ajouter'])) {
            $numero_caisse = 'CAI_' . strtoupper(substr(uniqid(), -6));
            $date_caisse = htmlspecialchars($_POST['sai_date_caisse']);
            $heure_caisse = htmlspecialchars($_POST['sai_heure_caisse']);
            $montant_caisse = floatval($_POST['sai_montant_caisse'] ?? 0);
            $frais_caisse = floatval($_POST['sai_frais_caisse'] ?? 0);
            $montant_total = $montant_caisse + $frais_caisse;
            $type_caisse = htmlspecialchars($_POST['sai_type_caisse']);
            $motif_caisse = htmlspecialchars($_POST['sai_motif_caisse']);
            $mode_reglement = htmlspecialchars($_POST['sai_mode_reglement']);
            $numero_reglement = htmlspecialchars($_POST['sai_numero_reglement']);
            $reference_reglement = htmlspecialchars($_POST['sai_reference_reglement']);
            $utilisateur_id = htmlspecialchars($_POST['sai_utilisateur_id']);
            $etat_caisse = htmlspecialchars($_POST['sai_etat_caisse']);

            // Validation
            if (empty($utilisateur_id) || empty($type_caisse) || empty($mode_reglement) || empty($etat_caisse)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }
            if ($montant_caisse < 0 || $frais_caisse < 0) {
                throw new Exception('Les montants ne peuvent pas être négatifs.');
            }

            // Vérifier unicité
            $stmt = $con->prepare('SELECT COUNT(*) FROM caisses WHERE numero_caisse = ?');
            $stmt->execute([$numero_caisse]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Numéro de caisse déjà utilisé.');
            }

            // Insertion
            $stmt = $con->prepare('INSERT INTO caisses (numero_caisse, date_caisse, heure_caisse, montant_caisse, frais_caisse, montant_total, type_caisse, motif_caisse, mode_reglement, numero_reglement, reference_reglement, utilisateur_id, etat_caisse) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$numero_caisse, $date_caisse ?: null, $heure_caisse ?: null, $montant_caisse, $frais_caisse, $montant_total, $type_caisse, $motif_caisse, $mode_reglement, $numero_reglement, $reference_reglement, $utilisateur_id, $etat_caisse]);

            // Audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout caisse', 'Caisses', "Caisse ajoutée: $numero_caisse", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Caisse ajoutée avec succès.';
        }

        // Update Caisse
        if (isset($_POST['btn_modifier'])) {
            $numero_caisse = $_POST['numero_caisse'];
            $date_caisse = htmlspecialchars($_POST['sai_date_caisse']);
            $heure_caisse = htmlspecialchars($_POST['sai_heure_caisse']);
            $montant_caisse = floatval($_POST['sai_montant_caisse'] ?? 0);
            $frais_caisse = floatval($_POST['sai_frais_caisse'] ?? 0);
            $montant_total = $montant_caisse + $frais_caisse;
            $type_caisse = htmlspecialchars($_POST['sai_type_caisse']);
            $motif_caisse = htmlspecialchars($_POST['sai_motif_caisse']);
            $mode_reglement = htmlspecialchars($_POST['sai_mode_reglement']);
            $numero_reglement = htmlspecialchars($_POST['sai_numero_reglement']);
            $reference_reglement = htmlspecialchars($_POST['sai_reference_reglement']);
            $utilisateur_id = htmlspecialchars($_POST['sai_utilisateur_id']);
            $etat_caisse = htmlspecialchars($_POST['sai_etat_caisse']);

            // Validation
            if (empty($utilisateur_id) || empty($type_caisse) || empty($mode_reglement) || empty($etat_caisse)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }
            if ($montant_caisse < 0 || $frais_caisse < 0) {
                throw new Exception('Les montants ne peuvent pas être négatifs.');
            }

            // Mise à jour
            $stmt = $con->prepare('UPDATE caisses SET date_caisse = ?, heure_caisse = ?, montant_caisse = ?, frais_caisse = ?, montant_total = ?, type_caisse = ?, motif_caisse = ?, mode_reglement = ?, numero_reglement = ?, reference_reglement = ?, utilisateur_id = ?, etat_caisse = ? WHERE numero_caisse = ?');
            $stmt->execute([$date_caisse ?: null, $heure_caisse ?: null, $montant_caisse, $frais_caisse, $montant_total, $type_caisse, $motif_caisse, $mode_reglement, $numero_reglement, $reference_reglement, $utilisateur_id, $etat_caisse, $numero_caisse]);

            // Audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Modification caisse', 'Caisses', "Caisse modifiée: $numero_caisse", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Caisse modifiée avec succès.';
        }

        // Delete Caisse
        if (isset($_POST['btn_supprimer'])) {
            $numero_caisse = $_POST['numero_caisse'];
            $stmt = $con->prepare('DELETE FROM caisses WHERE numero_caisse = ?');
            $stmt->execute([$numero_caisse]);

            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression caisse', 'Caisses', "Caisse supprimée: $numero_caisse", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Caisse supprimée avec succès.';
        }

        // Search Caisse
        if (isset($_POST['btn_rechercher'])) {
            $search_numero = $_POST['sai_rechercher'] ?? '';
            if (!empty($search_numero)) {
                $stmt = $con->prepare('SELECT * FROM caisses WHERE numero_caisse = ?');
                $stmt->execute([$search_numero]);
                $edit_caisse = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$edit_caisse) {
                    $error = 'Aucune caisse trouvée avec ce numéro.';
                }
            } else {
                $error = 'Veuillez sélectionner un numéro.';
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Liste pour recherche
$stmt = $con->prepare('SELECT numero_caisse FROM caisses ORDER BY numero_caisse DESC');
$stmt->execute();
$liste_caisses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Liste utilisateurs
$stmt = $con->prepare('SELECT utilisateur_id, nom_prenom FROM utilisateurs ORDER BY nom_prenom');
$stmt->execute();
$liste_utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Valeurs du formulaire
$edit_caisse = $edit_caisse ?? [];
$numero_caisse = $edit_caisse['numero_caisse'] ?? '';
$date_caisse = $edit_caisse['date_caisse'] ?? '';
$heure_caisse = $edit_caisse['heure_caisse'] ?? '';
$montant_caisse = $edit_caisse['montant_caisse'] ?? '0';
$frais_caisse = $edit_caisse['frais_caisse'] ?? '0';
$montant_total = $edit_caisse['montant_total'] ?? '0';
$type_caisse = $edit_caisse['type_caisse'] ?? '';
$motif_caisse = $edit_caisse['motif_caisse'] ?? '';
$mode_reglement = $edit_caisse['mode_reglement'] ?? '';
$numero_reglement = $edit_caisse['numero_reglement'] ?? '';
$reference_reglement = $edit_caisse['reference_reglement'] ?? '';
$utilisateur_id = $edit_caisse['utilisateur_id'] ?? '';
$etat_caisse = $edit_caisse['etat_caisse'] ?? '';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Enregistrement des Caisses</title>
    <?php include 'config/content.php'; ?>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <style>
        :root {
            --light-bg: #f6f8fa;
            --light-border: #d0d7de;
            --light-blue: #0969da;
            --light-text: #1f2328;
            --light-green: #2ea043;
            --light-hover: #f3f4f6;
            --light-text-secondary: #656d76;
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
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            transition: all 0.2s ease;
        }

        .github-card:hover {
            border-color: var(--light-blue);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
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
            border: none;
            border-radius: 6px;
            padding: 8px 16px;
            font-weight: 500;
            transition: all 0.2s;
        }

        .github-btn:hover { background-color: #218838; }

        .github-btn-danger {
            background-color: #dc3545;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 8px 16px;
            font-weight: 500;
        }

        .github-btn-danger:hover { background-color: #c82333; }

        .github-btn-outline {
            background: transparent;
            color: var(--light-text);
            border: 1px solid var(--light-border);
            border-radius: 6px;
            padding: 8px 16px;
        }

        .github-btn-outline:hover {
            background-color: var(--light-hover);
        }

        @media (max-width: 991.98px) {
            .github-main { margin-left: 0; }
        }

        /* Masquer boutons selon rôle */
        <?php if ($_SESSION['role'] !== 'Administrateur' && $_SESSION['role'] !== 'Superviseur'): ?>
            #ajouter, #modifier, #supprimer { display: none; }
        <?php endif; ?>
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Enregistrement des Caisses</h4>
            </div>

            <?php if (isset($message)): ?>
                <div class="alert alert-success text-center"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger text-center"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- Recherche -->
            <div class="github-card mb-4">
                <h5 class="github-card-title mb-4">Recherche de caisse</h5>
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <label class="form-label">Numéro de caisse</label>
                        <select name="sai_rechercher" class="form-control" required>
                            <option value="">=== Sélectionner ===</option>
                            <?php foreach ($liste_caisses as $c): ?>
                                <option value="<?= htmlspecialchars($c['numero_caisse']) ?>" <?= $numero_caisse === $c['numero_caisse'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['numero_caisse']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" name="btn_rechercher" class="btn github-btn w-100">
                            Rechercher
                        </button>
                    </div>
                </form>
            </div>

            <!-- Formulaire -->
            <div class="github-card">
                <h5 class="github-card-title mb-4">
                    <?= isset($edit_caisse) ? 'Modifier Caisse' : 'Ajouter Caisse' ?>
                </h5>
                <form method="POST" id="caisseForm">
                    <?php if (isset($edit_caisse)): ?>
                        <input type="hidden" name="numero_caisse" value="<?= htmlspecialchars($numero_caisse) ?>">
                    <?php endif; ?>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Date</label>
                            <input type="date" class="form-control" name="sai_date_caisse" value="<?= htmlspecialchars($date_caisse) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Heure</label>
                            <input type="time" class="form-control" name="sai_heure_caisse" value="<?= htmlspecialchars($heure_caisse) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Utilisateur</label>
                            <select name="sai_utilisateur_id" class="form-control" required>
                                <option value="">=== Choisir ===</option>
                                <?php foreach ($liste_utilisateurs as $u): ?>
                                    <option value="<?= htmlspecialchars($u['utilisateur_id']) ?>" <?= $utilisateur_id === $u['utilisateur_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($u['nom_prenom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Montant</label>
                            <input type="number" step="0.01" class="form-control" name="sai_montant_caisse" value="<?= htmlspecialchars($montant_caisse) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Frais</label>
                            <input type="number" step="0.01" class="form-control" name="sai_frais_caisse" value="<?= htmlspecialchars($frais_caisse) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Total <small class="text-muted">(auto)</small></label>
                            <input type="text" class="form-control" id="montant_total" value="<?= htmlspecialchars($montant_total) ?>" readonly>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Type</label>
                            <select name="sai_type_caisse" class="form-control" required>
                                <option value="">=== Choisir ===</option>
                                <option value="Achat" <?= $type_caisse === 'Achat' ? 'selected' : '' ?>>Achat</option>
                                <option value="Vente" <?= $type_caisse === 'Vente' ? 'selected' : '' ?>>Vente</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Mode Règlement</label>
                            <select name="sai_mode_reglement" class="form-control" required>
                                <option value="">=== Choisir ===</option>
                                <option value="Espèce" <?= $mode_reglement === 'Espèce' ? 'selected' : '' ?>>Espèce</option>
                                <option value="Virement bancaire" <?= $mode_reglement === 'Virement bancaire' ? 'selected' : '' ?>>Virement</option>
                                <option value="Carte bancaire" <?= $mode_reglement === 'Carte bancaire' ? 'selected' : '' ?>>Carte</option>
                                <option value="Wave" <?= $mode_reglement === 'Wave' ? 'selected' : '' ?>>Wave</option>
                                <option value="Orange money" <?= $mode_reglement === 'Orange money' ? 'selected' : '' ?>>Orange Money</option>
                                <option value="MTN money" <?= $mode_reglement === 'MTN money' ? 'selected' : '' ?>>MTN Money</option>
                                <option value="Moov money" <?= $mode_reglement === 'Moov money' ? 'selected' : '' ?>>Moov Money</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">État</label>
                            <select name="sai_etat_caisse" class="form-control" required>
                                <option value="">=== Choisir ===</option>
                                <option value="Succes" <?= $etat_caisse === 'Succes' ? 'selected' : '' ?>>Succès</option>
                                <option value="Echec" <?= $etat_caisse === 'Echec' ? 'selected' : '' ?>>Échec</option>
                                <option value="En attente" <?= $etat_caisse === 'En attente' ? 'selected' : '' ?>>En attente</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Motif</label>
                            <textarea class="form-control" name="sai_motif_caisse" rows="3"><?= htmlspecialchars($motif_caisse) ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">N° Règlement</label>
                            <input type="text" class="form-control" name="sai_numero_reglement" value="<?= htmlspecialchars($numero_reglement) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Référence</label>
                            <input type="text" class="form-control" name="sai_reference_reglement" value="<?= htmlspecialchars($reference_reglement) ?>">
                        </div>
                    </div>

                    <div class="d-flex justify-content-center gap-2 mt-4">
                        <button id="ajouter" class="btn github-btn" name="btn_ajouter" <?= isset($edit_caisse) ? 'style="display:none;"' : '' ?>>
                            Ajouter
                        </button>
                        <button id="modifier" class="btn github-btn" name="btn_modifier" <?= !isset($edit_caisse) ? 'style="display:none;"' : '' ?>>
                            Modifier
                        </button>
                        <button id="supprimer" class="btn github-btn-danger" name="btn_supprimer" <?= !isset($edit_caisse) ? 'style="display:none;"' : '' ?>>
                            Supprimer
                        </button>
                        <?php if (isset($edit_caisse)): ?>
                            <a href="" class="btn github-btn-outline">Annuler</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        // Calcul auto du total
        document.querySelectorAll('#caisseForm input[name="sai_montant_caisse"], #caisseForm input[name="sai_frais_caisse"]').forEach(input => {
            input.addEventListener('input', () => {
                const montant = parseFloat(document.querySelector('[name="sai_montant_caisse"]').value) || 0;
                const frais = parseFloat(document.querySelector('[name="sai_frais_caisse"]').value) || 0;
                document.getElementById('montant_total').value = (montant + frais).toFixed(2);
            });
        });
    </script>
</body>
</html>