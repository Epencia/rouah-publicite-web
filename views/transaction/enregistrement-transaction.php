<?php
//session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add Transaction
        if (isset($_POST['btn_ajouter'])) {
            $numero_transaction = uniqid('TRX_');
            $date_transaction = htmlspecialchars($_POST['sai_date_transaction']);
            $heure_transaction = htmlspecialchars($_POST['sai_heure_transaction']);
            $montant_transaction = htmlspecialchars($_POST['sai_montant_transaction'] ?? '0');
            $frais_transaction = htmlspecialchars($_POST['sai_frais_transaction'] ?? '0');
            $montant_total = htmlspecialchars($_POST['sai_montant_total'] ?? '0');
            $type_transaction = htmlspecialchars($_POST['sai_type_transaction']);
            $motif_transaction = htmlspecialchars($_POST['sai_motif_transaction']);
            $mode_reglement = htmlspecialchars($_POST['sai_mode_reglement']);
            $numero_reglement = htmlspecialchars($_POST['sai_numero_reglement']);
            $reference_reglement = htmlspecialchars($_POST['sai_reference_reglement']);
            $utilisateur_id = htmlspecialchars($_POST['sai_utilisateur_id']);
            $commande_id = htmlspecialchars($_POST['sai_commande_id']);
            $etat_transaction = htmlspecialchars($_POST['sai_etat_transaction']);

            // Validate inputs
            if (empty($utilisateur_id) || empty($type_transaction) || empty($mode_reglement) || empty($etat_transaction)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }
            if (!is_numeric($montant_transaction) || $montant_transaction < 0) {
                throw new Exception('Le montant de la transaction doit être un nombre positif.');
            }
            if (!is_numeric($frais_transaction) || $frais_transaction < 0) {
                throw new Exception('Les frais de transaction doivent être un nombre positif.');
            }
            if (!is_numeric($montant_total) || $montant_total < 0) {
                throw new Exception('Le montant total doit être un nombre positif.');
            }
            if (!empty($date_transaction) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_transaction)) {
                throw new Exception('La date de transaction est invalide.');
            }

            // Check for unique numero_transaction
            $stmt = $con->prepare('SELECT COUNT(*) FROM transactions WHERE numero_transaction = ?');
            $stmt->execute([$numero_transaction]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Numéro de transaction déjà utilisé.');
            }

            // Insert new transaction
            $stmt = $con->prepare('INSERT INTO transactions (numero_transaction, date_transaction, heure_transaction, montant_transaction, frais_transaction, montant_total, type_transaction, motif_transaction, mode_reglement, numero_reglement, reference_reglement, utilisateur_id, commande_id, etat_transaction) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$numero_transaction, $date_transaction ?: null, $heure_transaction ?: null, $montant_transaction, $frais_transaction, $montant_total, $type_transaction, $motif_transaction, $mode_reglement, $numero_reglement, $reference_reglement, $utilisateur_id, $commande_id, $etat_transaction]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout transaction', 'Transactions', "Transaction ajoutée: $numero_transaction", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Transaction ajoutée avec succès.';

        }

        // Update Transaction
        if (isset($_POST['btn_modifier'])) {
            $numero_transaction = $_POST['numero_transaction'];
            $date_transaction = htmlspecialchars($_POST['sai_date_transaction']);
            $heure_transaction = htmlspecialchars($_POST['sai_heure_transaction']);
            $montant_transaction = htmlspecialchars($_POST['sai_montant_transaction'] ?? '0');
            $frais_transaction = htmlspecialchars($_POST['sai_frais_transaction'] ?? '0');
            $montant_total = htmlspecialchars($_POST['sai_montant_total'] ?? '0');
            $type_transaction = htmlspecialchars($_POST['sai_type_transaction']);
            $motif_transaction = htmlspecialchars($_POST['sai_motif_transaction']);
            $mode_reglement = htmlspecialchars($_POST['sai_mode_reglement']);
            $numero_reglement = htmlspecialchars($_POST['sai_numero_reglement']);
            $reference_reglement = htmlspecialchars($_POST['sai_reference_reglement']);
            $utilisateur_id = htmlspecialchars($_POST['sai_utilisateur_id']);
            $commande_id = htmlspecialchars($_POST['sai_commande_id']);
            $etat_transaction = htmlspecialchars($_POST['sai_etat_transaction']);

            // Validate inputs
            if (empty($utilisateur_id) || empty($type_transaction) || empty($mode_reglement) || empty($etat_transaction)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }
            if (!is_numeric($montant_transaction) || $montant_transaction < 0) {
                throw new Exception('Le montant de la transaction doit être un nombre positif.');
            }
            if (!is_numeric($frais_transaction) || $frais_transaction < 0) {
                throw new Exception('Les frais de transaction doivent être un nombre positif.');
            }
            if (!is_numeric($montant_total) || $montant_total < 0) {
                throw new Exception('Le montant total doit être un nombre positif.');
            }
            if (!empty($date_transaction) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_transaction)) {
                throw new Exception('La date de transaction est invalide.');
            }

            // Update existing transaction
            $stmt = $con->prepare('UPDATE transactions SET date_transaction = ?, heure_transaction = ?, montant_transaction = ?, frais_transaction = ?, montant_total = ?, type_transaction = ?, motif_transaction = ?, mode_reglement = ?, numero_reglement = ?, reference_reglement = ?, utilisateur_id = ?, commande_id = ?, etat_transaction = ? WHERE numero_transaction = ?');
            $stmt->execute([$date_transaction ?: null, $heure_transaction ?: null, $montant_transaction, $frais_transaction, $montant_total, $type_transaction, $motif_transaction, $mode_reglement, $numero_reglement, $reference_reglement, $utilisateur_id, $commande_id, $etat_transaction, $numero_transaction]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Modification transaction', 'Transactions', "Transaction modifiée: $numero_transaction", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Transaction modifiée avec succès.';

        }

        // Delete Transaction
        if (isset($_POST['btn_supprimer'])) {
            $numero_transaction = $_POST['numero_transaction'];
            $stmt = $con->prepare('DELETE FROM transactions WHERE numero_transaction = ?');
            $stmt->execute([$numero_transaction]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression transaction', 'Transactions', "Transaction supprimée: $numero_transaction", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Transaction supprimée avec succès.';

        }

        // Search Transaction
        if (isset($_POST['btn_rechercher'])) {
            $search_numero_transaction = $_POST['sai_rechercher'] ?? '';
            if (!empty($search_numero_transaction)) {
                $stmt = $con->prepare('SELECT * FROM transactions WHERE numero_transaction = ?');
                $stmt->execute([$search_numero_transaction]);
                $edit_transaction = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$edit_transaction) {
                    $error = 'Aucune transaction trouvée avec ce numéro.';
                }
            } else {
                $error = 'Veuillez sélectionner un numéro de transaction pour la recherche.';
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch all transactions for search dropdown
$stmt = $con->prepare('SELECT numero_transaction FROM transactions ORDER BY numero_transaction');
$stmt->execute();
$liste_transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all users for utilisateur_id dropdown
$stmt = $con->prepare('SELECT utilisateur_id, nom_prenom FROM utilisateurs ORDER BY nom_prenom');
$stmt->execute();
$liste_utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all commandes for commande_id dropdown
$stmt = $con->prepare('SELECT numero_commande FROM commandes ORDER BY numero_commande');
$stmt->execute();
$liste_commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Initialize form values
$numero_transaction = $edit_transaction['numero_transaction'] ?? '';
$date_transaction = $edit_transaction['date_transaction'] ?? '';
$heure_transaction = $edit_transaction['heure_transaction'] ?? '';
$montant_transaction = $edit_transaction['montant_transaction'] ?? '0';
$frais_transaction = $edit_transaction['frais_transaction'] ?? '0';
$montant_total = $edit_transaction['montant_total'] ?? '0';
$type_transaction = $edit_transaction['type_transaction'] ?? '';
$motif_transaction = $edit_transaction['motif_transaction'] ?? '';
$mode_reglement = $edit_transaction['mode_reglement'] ?? '';
$numero_reglement = $edit_transaction['numero_reglement'] ?? '';
$reference_reglement = $edit_transaction['reference_reglement'] ?? '';
$utilisateur_id = $edit_transaction['utilisateur_id'] ?? '';
$commande_id = $edit_transaction['commande_id'] ?? '';
$etat_transaction = $edit_transaction['etat_transaction'] ?? '';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Enregistrement des transactions</title>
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
            transition: all 0.2s ease;
        }

        .github-btn:hover {
            background-color: #2ea043;
            border-color: rgba(27, 31, 36, 0.15);
        }

        .github-btn-danger {
            background-color: #cf222e;
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn-danger:hover {
            background-color: #dc3545;
            border-color: rgba(27, 31, 36, 0.15);
        }

        .github-btn-outline {
            background-color: transparent;
            color: var(--light-text);
            border: 1px solid var(--light-border);
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn-outline:hover {
            background-color: var(--light-hover);
            border-color: var(--light-text);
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

        @media (max-width: 991.98px) {
            .github-main {
                margin-left: 0;
            }
            .github-card {
                width: 100%;
                max-width: 100%;
            }
        }

        /* Hide buttons based on role */
        <?php if (!empty($_SESSION['role']) && $_SESSION['role'] != 'Administrateur' && $_SESSION['role'] != 'Superviseur'): ?>
            #ajouter, #modifier, #supprimer { display: none; }
        <?php endif; ?>
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Enregistrement des transactions</h4>
                <div></div>
            </div>

            <?php if (isset($message)): ?>
                <div class="alert alert-success text-center"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger text-center"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Search Section -->
            <div class="github-card mb-4">
                <h5 class="github-card-title mb-4">Recherche de transaction</h5>
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label for="sai_rechercher" class="form-label">Rechercher par numéro de transaction</label>
                            <select name="sai_rechercher" id="sai_rechercher" class="selectpicker form-control" data-live-search="true" data-width="100%">
                                <option value="">=== Faites votre choix ===</option>
                                <?php foreach ($liste_transactions as $transaction): ?>
                                    <option value="<?php echo htmlspecialchars($transaction['numero_transaction']); ?>" <?php echo ($numero_transaction === $transaction['numero_transaction']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($transaction['numero_transaction']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" name="btn_rechercher" class="btn github-btn w-100">
                            <i class="bi bi-search me-2"></i>Rechercher
                        </button>
                    </div>
                </form>
            </div>

            <!-- Transaction Form -->
            <div class="github-card">
                <h5 class="github-card-title mb-4"><?php echo isset($edit_transaction) ? 'Modifier Transaction' : 'Ajouter Transaction'; ?></h5>
                <form method="POST">
                    <?php if (isset($edit_transaction)): ?>
                        <input type="hidden" name="numero_transaction" value="<?php echo htmlspecialchars($edit_transaction['numero_transaction']); ?>">
                    <?php endif; ?>
                    
                    <div class="row g-3">
                        <!-- Colonne 1 -->
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="sai_date_transaction" class="form-label">Date Transaction</label>
                                <input type="date" class="form-control" id="sai_date_transaction" name="sai_date_transaction" value="<?php echo htmlspecialchars($date_transaction); ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_heure_transaction" class="form-label">Heure Transaction</label>
                                <input type="time" class="form-control" id="sai_heure_transaction" name="sai_heure_transaction" value="<?php echo htmlspecialchars($heure_transaction); ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_montant_transaction" class="form-label">Montant Transaction</label>
                                <input type="number" class="form-control" id="sai_montant_transaction" name="sai_montant_transaction" value="<?php echo htmlspecialchars($montant_transaction); ?>" step="0.01" required>
                            </div>
                            <div class="form-group">
                                <label for="sai_frais_transaction" class="form-label">Frais Transaction</label>
                                <input type="number" class="form-control" id="sai_frais_transaction" name="sai_frais_transaction" value="<?php echo htmlspecialchars($frais_transaction); ?>" step="0.01">
                            </div>
                        </div>
                        
                        <!-- Colonne 2 -->
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="sai_montant_total" class="form-label">Montant Total</label>
                                <input type="number" class="form-control" id="sai_montant_total" name="sai_montant_total" value="<?php echo htmlspecialchars($montant_total); ?>" step="0.01">
                            </div>
                            <div class="form-group">
                                <label for="sai_type_transaction" class="form-label">Type Transaction</label>
                                <select name="sai_type_transaction" id="sai_type_transaction" class="form-control" required>
                                    <option value="">=== Faites votre choix ===</option>
                                    <option value="Rechargement" <?php echo $type_transaction === 'Rechargement' ? 'selected' : ''; ?>>Rechargement</option>
                                    <option value="Paiement" <?php echo $type_transaction === 'Paiement' ? 'selected' : ''; ?>>Paiement</option>
                                    <option value="Achat" <?php echo $type_transaction === 'Achat' ? 'selected' : ''; ?>>Achat</option>
                                    <option value="Vente" <?php echo $type_transaction === 'Vente' ? 'selected' : ''; ?>>Vente</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="sai_motif_transaction" class="form-label">Motif Transaction</label>
                                <textarea class="form-control" id="sai_motif_transaction" name="sai_motif_transaction" rows="4"><?php echo htmlspecialchars($motif_transaction); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label for="sai_mode_reglement" class="form-label">Mode Règlement</label>
                                <select name="sai_mode_reglement" id="sai_mode_reglement" class="form-control" required>
                                    <option value="">=== Faites votre choix ===</option>
                                    <option value="Espèce" <?php echo $mode_reglement === 'Espèce' ? 'selected' : ''; ?>>Espèce</option>
                                    <option value="Virement bancaire" <?php echo $mode_reglement === 'Virement bancaire' ? 'selected' : ''; ?>>Virement bancaire</option>
                                    <option value="Carte bancaire" <?php echo $mode_reglement === 'Carte bancaire' ? 'selected' : ''; ?>>Carte bancaire</option>
                                    <option value="Wave" <?php echo $mode_reglement === 'Wave' ? 'selected' : ''; ?>>Wave</option>
                                    <option value="Orange money" <?php echo $mode_reglement === 'Orange money' ? 'selected' : ''; ?>>Orange money</option>
                                    <option value="MTN money" <?php echo $mode_reglement === 'MTN money' ? 'selected' : ''; ?>>MTN money</option>
                                    <option value="Moov money" <?php echo $mode_reglement === 'Moov money' ? 'selected' : ''; ?>>Moov money</option>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Colonne 3 -->
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="sai_numero_reglement" class="form-label">Numéro Règlement</label>
                                <input type="text" class="form-control" id="sai_numero_reglement" name="sai_numero_reglement" value="<?php echo htmlspecialchars($numero_reglement); ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_reference_reglement" class="form-label">Référence Règlement</label>
                                <input type="text" class="form-control" id="sai_reference_reglement" name="sai_reference_reglement" value="<?php echo htmlspecialchars($reference_reglement); ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_utilisateur_id" class="form-label">Utilisateur</label>
                                <select name="sai_utilisateur_id" id="sai_utilisateur_id" class="form-control" required>
                                    <option value="">=== Faites votre choix ===</option>
                                    <?php foreach ($liste_utilisateurs as $user): ?>
                                        <option value="<?php echo htmlspecialchars($user['utilisateur_id']); ?>" <?php echo ($utilisateur_id === $user['utilisateur_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($user['nom_prenom']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="sai_commande_id" class="form-label">Commande</label>
                                <select name="sai_commande_id" id="sai_commande_id" class="form-control">
                                    <option value="">=== Faites votre choix ===</option>
                                    <?php foreach ($liste_commandes as $commande): ?>
                                        <option value="<?php echo htmlspecialchars($commande['numero_commande']); ?>" <?php echo ($commande_id === $commande['numero_commande']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($commande['numero_commande']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="sai_etat_transaction" class="form-label">État Transaction</label>
                                <select name="sai_etat_transaction" id="sai_etat_transaction" class="form-control" required>
                                    <option value="">=== Faites votre choix ===</option>
                                    <option value="Succes" <?php echo $etat_transaction === 'Succes' ? 'selected' : ''; ?>>Succès</option>
                                    <option value="Echec" <?php echo $etat_transaction === 'Echec' ? 'selected' : ''; ?>>Échec</option>
                                    <option value="En attente" <?php echo $etat_transaction === 'En attente' ? 'selected' : ''; ?>>En attente</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Buttons -->
                    <div class="d-flex justify-content-center gap-2 mt-4">
                        <button id="ajouter" class="btn github-btn" name="btn_ajouter" <?php echo isset($edit_transaction) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-check-circle me-1"></i>Ajouter
                        </button>
                        <button id="modifier" class="btn github-btn" name="btn_modifier" <?php echo !isset($edit_transaction) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-pencil me-1"></i>Modifier
                        </button>
                        <button id="supprimer" class="btn github-btn-danger" name="btn_supprimer" <?php echo !isset($edit_transaction) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-trash me-1"></i>Supprimer
                        </button>
                        <?php if (isset($edit_transaction)): ?>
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