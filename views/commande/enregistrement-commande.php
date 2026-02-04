<?php
//session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add Commande
        if (isset($_POST['btn_ajouter'])) {
            $numero_commande = uniqid('CMD_');
            $article_id = htmlspecialchars($_POST['sai_article_id']);
            $date_commande = htmlspecialchars($_POST['sai_date_commande']);
            $heure_commande = htmlspecialchars($_POST['sai_heure_commande']);
            $prix_vente = htmlspecialchars($_POST['sai_prix_vente'] ?? '0');
            $prix_commande = htmlspecialchars($_POST['sai_prix_commande'] ?? '0');
            $quantite_commande = htmlspecialchars($_POST['sai_quantite_commande'] ?? '0');
            $montant_commande = htmlspecialchars($_POST['sai_montant_commande'] ?? '0');
            $note_commande = htmlspecialchars($_POST['sai_note_commande']);
            $adresse_livraison = htmlspecialchars($_POST['sai_adresse_livraison']);
            $date_livraison = htmlspecialchars($_POST['sai_date_livraison']);
            $delai_validation = htmlspecialchars($_POST['sai_delai_validation']);
            $boutique_id = htmlspecialchars($_POST['sai_boutique_id']);
            $utilisateur_id = htmlspecialchars($_POST['sai_utilisateur_id']);
            $commentaires_client = htmlspecialchars($_POST['sai_commentaires_client']);
            $commentaires_vendeur = htmlspecialchars($_POST['sai_commentaires_vendeur']);
            $commentaires_entreprise = htmlspecialchars($_POST['sai_commentaires_entreprise']);
            $etat_commande = htmlspecialchars($_POST['sai_etat_commande']);

            // Validate inputs
            if (empty($article_id) || empty($delai_validation) || empty($utilisateur_id) || empty($etat_commande)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }
            if (!is_numeric($prix_vente) || $prix_vente < 0) {
                throw new Exception('Le prix de vente doit être un nombre positif.');
            }
            if (!is_numeric($prix_commande) || $prix_commande < 0) {
                throw new Exception('Le prix de commande doit être un nombre positif.');
            }
            if (!is_numeric($quantite_commande) || $quantite_commande < 0) {
                throw new Exception('La quantité commandée doit être un nombre positif.');
            }
            if (!is_numeric($montant_commande) || $montant_commande < 0) {
                throw new Exception('Le montant de commande doit être un nombre positif.');
            }
            if (!empty($date_commande) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_commande)) {
                throw new Exception('La date de commande est invalide.');
            }
            if (!empty($date_livraison) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_livraison)) {
                throw new Exception('La date de livraison est invalide.');
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $delai_validation)) {
                throw new Exception('Le délai de validation est invalide.');
            }

            // Check for unique numero_commande
            $stmt = $con->prepare('SELECT COUNT(*) FROM commandes WHERE numero_commande = ?');
            $stmt->execute([$numero_commande]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Numéro de commande déjà utilisé.');
            }

            // Insert new commande
            $stmt = $con->prepare('INSERT INTO commandes (numero_commande, article_id, date_commande, heure_commande, prix_vente, prix_commande, quantite_commande, montant_commande, note_commande, adresse_livraison, date_livraison, delai_validation, boutique_id, utilisateur_id, commentaires_client, commentaires_vendeur, commentaires_entreprise, etat_commande) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$numero_commande, $article_id, $date_commande ?: null, $heure_commande ?: null, $prix_vente, $prix_commande, $quantite_commande, $montant_commande, $note_commande, $adresse_livraison, $date_livraison ?: null, $delai_validation, $boutique_id, $utilisateur_id, $commentaires_client, $commentaires_vendeur, $commentaires_entreprise, $etat_commande]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout commande', 'Commandes', "Commande ajoutée: $numero_commande", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Commande ajoutée avec succès.';

        }

        // Update Commande
        if (isset($_POST['btn_modifier'])) {
            $numero_commande = $_POST['numero_commande'];
            $article_id = htmlspecialchars($_POST['sai_article_id']);
            $date_commande = htmlspecialchars($_POST['sai_date_commande']);
            $heure_commande = htmlspecialchars($_POST['sai_heure_commande']);
            $prix_vente = htmlspecialchars($_POST['sai_prix_vente'] ?? '0');
            $prix_commande = htmlspecialchars($_POST['sai_prix_commande'] ?? '0');
            $quantite_commande = htmlspecialchars($_POST['sai_quantite_commande'] ?? '0');
            $montant_commande = htmlspecialchars($_POST['sai_montant_commande'] ?? '0');
            $note_commande = htmlspecialchars($_POST['sai_note_commande']);
            $adresse_livraison = htmlspecialchars($_POST['sai_adresse_livraison']);
            $date_livraison = htmlspecialchars($_POST['sai_date_livraison']);
            $delai_validation = htmlspecialchars($_POST['sai_delai_validation']);
            $boutique_id = htmlspecialchars($_POST['sai_boutique_id']);
            $utilisateur_id = htmlspecialchars($_POST['sai_utilisateur_id']);
            $commentaires_client = htmlspecialchars($_POST['sai_commentaires_client']);
            $commentaires_vendeur = htmlspecialchars($_POST['sai_commentaires_vendeur']);
            $commentaires_entreprise = htmlspecialchars($_POST['sai_commentaires_entreprise']);
            $etat_commande = htmlspecialchars($_POST['sai_etat_commande']);

            // Validate inputs
            if (empty($article_id) || empty($delai_validation) || empty($utilisateur_id) || empty($etat_commande)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }
            if (!is_numeric($prix_vente) || $prix_vente < 0) {
                throw new Exception('Le prix de vente doit être un nombre positif.');
            }
            if (!is_numeric($prix_commande) || $prix_commande < 0) {
                throw new Exception('Le prix de commande doit être un nombre positif.');
            }
            if (!is_numeric($quantite_commande) || $quantite_commande < 0) {
                throw new Exception('La quantité commandée doit être un nombre positif.');
            }
            if (!is_numeric($montant_commande) || $montant_commande < 0) {
                throw new Exception('Le montant de commande doit être un nombre positif.');
            }
            if (!empty($date_commande) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_commande)) {
                throw new Exception('La date de commande est invalide.');
            }
            if (!empty($date_livraison) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_livraison)) {
                throw new Exception('La date de livraison est invalide.');
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $delai_validation)) {
                throw new Exception('Le délai de validation est invalide.');
            }

            // Update existing commande
            $sql = 'UPDATE commandes SET article_id = ?, date_commande = ?, heure_commande = ?, prix_vente = ?, prix_commande = ?, quantite_commande = ?, montant_commande = ?, note_commande = ?, adresse_livraison = ?, date_livraison = ?, delai_validation = ?, boutique_id = ?, utilisateur_id = ?, commentaires_client = ?, commentaires_vendeur = ?, commentaires_entreprise = ?, etat_commande = ? WHERE numero_commande = ?';
            $stmt = $con->prepare($sql);
            $stmt->execute([$article_id, $date_commande ?: null, $heure_commande ?: null, $prix_vente, $prix_commande, $quantite_commande, $montant_commande, $note_commande, $adresse_livraison, $date_livraison ?: null, $delai_validation, $boutique_id, $utilisateur_id, $commentaires_client, $commentaires_vendeur, $commentaires_entreprise, $etat_commande, $numero_commande]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Modification commande', 'Commandes', "Commande modifiée: $numero_commande", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Commande modifiée avec succès.';

        }

        // Delete Commande
        if (isset($_POST['btn_supprimer'])) {
            $numero_commande = $_POST['numero_commande'];
            $stmt = $con->prepare('DELETE FROM commandes WHERE numero_commande = ?');
            $stmt->execute([$numero_commande]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression commande', 'Commandes', "Commande supprimée: $numero_commande", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Commande supprimée avec succès.';

        }

        // Search Commande
        if (isset($_POST['btn_rechercher'])) {
            $search_numero_commande = $_POST['sai_rechercher'] ?? '';
            if (!empty($search_numero_commande)) {
                $stmt = $con->prepare('SELECT * FROM commandes WHERE numero_commande = ?');
                $stmt->execute([$search_numero_commande]);
                $edit_commande = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$edit_commande) {
                    $error = 'Aucune commande trouvée avec ce numéro.';
                }
            } else {
                $error = 'Veuillez sélectionner un numéro de commande pour la recherche.';
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch all commandes for search dropdown
$stmt = $con->prepare('SELECT numero_commande FROM commandes ORDER BY numero_commande');
$stmt->execute();
$liste_commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all articles for article_id dropdown
$stmt = $con->prepare('SELECT article_id, titre FROM articles ORDER BY titre');
$stmt->execute();
$liste_articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all users for utilisateur_id dropdown
$stmt = $con->prepare('SELECT utilisateur_id, nom_prenom FROM utilisateurs ORDER BY nom_prenom');
$stmt->execute();
$liste_utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Initialize form values
$article_id = $edit_commande['article_id'] ?? '';
$date_commande = $edit_commande['date_commande'] ?? '';
$heure_commande = $edit_commande['heure_commande'] ?? '';
$prix_vente = $edit_commande['prix_vente'] ?? '0';
$prix_commande = $edit_commande['prix_commande'] ?? '0';
$quantite_commande = $edit_commande['quantite_commande'] ?? '0';
$montant_commande = $edit_commande['montant_commande'] ?? '0';
$note_commande = $edit_commande['note_commande'] ?? '';
$adresse_livraison = $edit_commande['adresse_livraison'] ?? '';
$date_livraison = $edit_commande['date_livraison'] ?? '';
$delai_validation = $edit_commande['delai_validation'] ?? '';
$boutique_id = $edit_commande['boutique_id'] ?? '';
$utilisateur_id = $edit_commande['utilisateur_id'] ?? '';
$commentaires_client = $edit_commande['commentaires_client'] ?? '';
$commentaires_vendeur = $edit_commande['commentaires_vendeur'] ?? '';
$commentaires_entreprise = $edit_commande['commentaires_entreprise'] ?? '';
$etat_commande = $edit_commande['etat_commande'] ?? '';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Enregistrement des commandes</title>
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
                <h4 class="mb-0">Enregistrement des commandes</h4>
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
                <h5 class="github-card-title mb-4">Recherche de commande</h5>
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label for="sai_rechercher" class="form-label">Rechercher par numéro de commande</label>
                            <select name="sai_rechercher" id="sai_rechercher" class="selectpicker form-control" data-live-search="true" data-width="100%">
                                <option value="">=== Faites votre choix ===</option>
                                <?php foreach ($liste_commandes as $commande): ?>
                                    <option value="<?php echo htmlspecialchars($commande['numero_commande']); ?>" <?php echo ($edit_commande && $edit_commande['numero_commande'] === $commande['numero_commande']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($commande['numero_commande']); ?>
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

            <!-- Commande Form -->
            <div class="github-card">
                <h5 class="github-card-title mb-4"><?php echo isset($edit_commande) ? 'Modifier Commande' : 'Ajouter Commande'; ?></h5>
                <form method="POST">
                    <?php if (isset($edit_commande)): ?>
                        <input type="hidden" name="numero_commande" value="<?php echo htmlspecialchars($edit_commande['numero_commande']); ?>">
                    <?php endif; ?>
                    
                    <div class="row g-3">
                        <!-- Colonne 1 -->
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="sai_article_id" class="form-label">Article</label>
                                <select name="sai_article_id" id="sai_article_id" class="form-control" required>
                                    <option value="">=== Faites votre choix ===</option>
                                    <?php foreach ($liste_articles as $article): ?>
                                        <option value="<?php echo htmlspecialchars($article['article_id']); ?>" <?php echo ($article_id === $article['article_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($article['titre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="sai_date_commande" class="form-label">Date Commande</label>
                                <input type="date" class="form-control" id="sai_date_commande" name="sai_date_commande" value="<?php echo htmlspecialchars($date_commande); ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_heure_commande" class="form-label">Heure Commande</label>
                                <input type="time" class="form-control" id="sai_heure_commande" name="sai_heure_commande" value="<?php echo htmlspecialchars($heure_commande); ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_prix_vente" class="form-label">Prix Vente</label>
                                <input type="number" class="form-control" id="sai_prix_vente" name="sai_prix_vente" value="<?php echo htmlspecialchars($prix_vente); ?>" step="0.01">
                            </div>
                            <div class="form-group">
                                <label for="sai_prix_commande" class="form-label">Prix Commande</label>
                                <input type="number" class="form-control" id="sai_prix_commande" name="sai_prix_commande" value="<?php echo htmlspecialchars($prix_commande); ?>" step="0.01">
                            </div>
                        </div>
                        
                        <!-- Colonne 2 -->
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="sai_quantite_commande" class="form-label">Quantité Commandée</label>
                                <input type="number" class="form-control" id="sai_quantite_commande" name="sai_quantite_commande" value="<?php echo htmlspecialchars($quantite_commande); ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_montant_commande" class="form-label">Montant Commande</label>
                                <input type="number" class="form-control" id="sai_montant_commande" name="sai_montant_commande" value="<?php echo htmlspecialchars($montant_commande); ?>" step="0.01">
                            </div>
                            <div class="form-group">
                                <label for="sai_note_commande" class="form-label">Note Commande</label>
                                <input type="text" class="form-control" id="sai_note_commande" name="sai_note_commande" value="<?php echo htmlspecialchars($note_commande); ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_adresse_livraison" class="form-label">Adresse Livraison</label>
                                <input type="text" class="form-control" id="sai_adresse_livraison" name="sai_adresse_livraison" value="<?php echo htmlspecialchars($adresse_livraison); ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_date_livraison" class="form-label">Date Livraison</label>
                                <input type="date" class="form-control" id="sai_date_livraison" name="sai_date_livraison" value="<?php echo htmlspecialchars($date_livraison); ?>">
                            </div>
                        </div>
                        
                        <!-- Colonne 3 -->
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="sai_delai_validation" class="form-label">Délai Validation</label>
                                <input type="date" class="form-control" id="sai_delai_validation" name="sai_delai_validation" value="<?php echo htmlspecialchars($delai_validation); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="sai_boutique_id" class="form-label">Boutique ID</label>
                                <input type="text" class="form-control" id="sai_boutique_id" name="sai_boutique_id" value="<?php echo htmlspecialchars($boutique_id); ?>">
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
                                <label for="sai_etat_commande" class="form-label">État Commande</label>
                                <select name="sai_etat_commande" id="sai_etat_commande" class="form-control" required>
                                    <option value="">=== Faites votre choix ===</option>
                                    <option value="En attente" <?php echo $etat_commande === 'En attente' ? 'selected' : ''; ?>>En attente</option>
                                    <option value="Validée" <?php echo $etat_commande === 'Validée' ? 'selected' : ''; ?>>Validée</option>
                                    <option value="Annulée" <?php echo $etat_commande === 'Annulée' ? 'selected' : ''; ?>>Annulée</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Ligne pleine largeur pour commentaires -->
                    <div class="row g-3 mt-3">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="sai_commentaires_client" class="form-label">Commentaires Client</label>
                                <textarea class="form-control" id="sai_commentaires_client" name="sai_commentaires_client" rows="4"><?php echo htmlspecialchars($commentaires_client); ?></textarea>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="sai_commentaires_vendeur" class="form-label">Commentaires Vendeur</label>
                                <textarea class="form-control" id="sai_commentaires_vendeur" name="sai_commentaires_vendeur" rows="4"><?php echo htmlspecialchars($commentaires_vendeur); ?></textarea>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="sai_commentaires_entreprise" class="form-label">Commentaires Entreprise</label>
                                <textarea class="form-control" id="sai_commentaires_entreprise" name="sai_commentaires_entreprise" rows="4"><?php echo htmlspecialchars($commentaires_entreprise); ?></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Buttons -->
                    <div class="d-flex justify-content-center gap-2 mt-4">
                        <button id="ajouter" class="btn github-btn" name="btn_ajouter" <?php echo isset($edit_commande) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-check-circle me-1"></i>Ajouter
                        </button>
                        <button id="modifier" class="btn github-btn" name="btn_modifier" <?php echo !isset($edit_commande) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-pencil me-1"></i>Modifier
                        </button>
                        <button id="supprimer" class="btn github-btn-danger" name="btn_supprimer" <?php echo !isset($edit_commande) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-trash me-1"></i>Supprimer
                        </button>
                        <?php if (isset($edit_commande)): ?>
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