<?php
//session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add Annonce
        if (isset($_POST['btn_ajouter'])) {
            $code = uniqid('ANN_');
            $titre = htmlspecialchars($_POST['sai_titre']);
            $description = htmlspecialchars($_POST['sai_description']);
            $date = htmlspecialchars($_POST['sai_date']);
            $heure = htmlspecialchars($_POST['sai_heure']);
            $categorie = htmlspecialchars($_POST['sai_categorie']);
            $prix = htmlspecialchars($_POST['sai_prix'] ?? '0');
            $quantite = htmlspecialchars($_POST['sai_quantite'] ?? '0');
            $montant = htmlspecialchars($_POST['sai_montant'] ?? '0');
            $vues = htmlspecialchars($_POST['sai_vues'] ?? '0');
            $telephone = htmlspecialchars($_POST['sai_telephone']);
            $utilisateur_id = htmlspecialchars($_POST['sai_utilisateur_id']);
            $envoi_json = htmlspecialchars($_POST['sai_envoi_json']);
            $reception_json = htmlspecialchars($_POST['sai_reception_json']);
            $signal_json = htmlspecialchars($_POST['sai_signal_json']);
            $etat = htmlspecialchars($_POST['sai_etat']);
            $photo = null;
            $type = !empty($_FILES['sai_photo']['name']) ? $_FILES['sai_photo']['type'] : null;

            // Handle photo upload
            if (!empty($_FILES['sai_photo']['name'])) {
                $photo = file_get_contents($_FILES['sai_photo']['tmp_name']);
            }

            // Validate inputs
            if (empty($titre) || empty($utilisateur_id) || empty($etat)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }
            if (!is_numeric($prix) || $prix < 0) {
                throw new Exception('Le prix doit être un nombre positif.');
            }
            if (!is_numeric($quantite) || $quantite < 0) {
                throw new Exception('La quantité doit être un nombre positif.');
            }
            if (!is_numeric($montant) || $montant < 0) {
                throw new Exception('Le montant doit être un nombre positif.');
            }
            if (!is_numeric($vues) || $vues < 0) {
                throw new Exception('Le nombre de vues doit être un nombre positif.');
            }
            
            if (!empty($date) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                throw new Exception('La date est invalide.');
            }

            // Check for unique code and titre
            $stmt = $con->prepare('SELECT COUNT(*) FROM annonces WHERE code = ?');
            $stmt->execute([$code]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Code d’annonce déjà utilisé.');
            }
            $stmt = $con->prepare('SELECT COUNT(*) FROM annonces WHERE titre = ?');
            $stmt->execute([$titre]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Titre d’annonce déjà utilisé.');
            }

            // Insert new annonce
            $stmt = $con->prepare('INSERT INTO annonces (code, titre, description, date, heure, categorie, prix, quantite, montant, vues, telephone, utilisateur_id, envoi_json, reception_json, signal_json, photo, type, etat) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$code, $titre, $description, $date ?: null, $heure ?: null, $categorie, $prix, $quantite, $montant, $vues, $telephone, $utilisateur_id, $envoi_json, $reception_json, $signal_json, $photo, $type, $etat]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout annonce', 'Annonces', "Annonce ajoutée: $code", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Annonce ajoutée avec succès.';
            

        }

        // Update Annonce
        if (isset($_POST['btn_modifier'])) {
            $code = $_POST['code'];
            $titre = htmlspecialchars($_POST['sai_titre']);
            $description = htmlspecialchars($_POST['sai_description']);
            $date = htmlspecialchars($_POST['sai_date']);
            $heure = htmlspecialchars($_POST['sai_heure']);
            $categorie = htmlspecialchars($_POST['sai_categorie']);
            $prix = htmlspecialchars($_POST['sai_prix'] ?? '0');
            $quantite = htmlspecialchars($_POST['sai_quantite'] ?? '0');
            $montant = htmlspecialchars($_POST['sai_montant'] ?? '0');
            $vues = htmlspecialchars($_POST['sai_vues'] ?? '0');
            $telephone = htmlspecialchars($_POST['sai_telephone']);
            $utilisateur_id = htmlspecialchars($_POST['sai_utilisateur_id']);
            $envoi_json = htmlspecialchars($_POST['sai_envoi_json']);
            $reception_json = htmlspecialchars($_POST['sai_reception_json']);
            $signal_json = htmlspecialchars($_POST['sai_signal_json']);
            $etat = htmlspecialchars($_POST['sai_etat']);
            $photo = null;
            $type = !empty($_FILES['sai_photo']['name']) ? $_FILES['sai_photo']['type'] : null;

            // Handle photo upload
            if (!empty($_FILES['sai_photo']['name'])) {
                $photo = file_get_contents($_FILES['sai_photo']['tmp_name']);
            }

            // Validate inputs
            if (empty($titre) || empty($utilisateur_id) || empty($etat)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }
            if (!is_numeric($prix) || $prix < 0) {
                throw new Exception('Le prix doit être un nombre positif.');
            }
            if (!is_numeric($quantite) || $quantite < 0) {
                throw new Exception('La quantité doit être un nombre positif.');
            }
            if (!is_numeric($montant) || $montant < 0) {
                throw new Exception('Le montant doit être un nombre positif.');
            }
            if (!is_numeric($vues) || $vues < 0) {
                throw new Exception('Le nombre de vues doit être un nombre positif.');
            }
            
            if (!empty($date) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                throw new Exception('La date est invalide.');
            }

            // Check for unique titre
            $stmt = $con->prepare('SELECT COUNT(*) FROM annonces WHERE titre = ? AND code != ?');
            $stmt->execute([$titre, $code]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Titre d’annonce déjà utilisé.');
            }

            // Update existing annonce
            $sql = 'UPDATE annonces SET titre = ?, description = ?, date = ?, heure = ?, categorie = ?, prix = ?, quantite = ?, montant = ?, vues = ?, telephone = ?, utilisateur_id = ?, envoi_json = ?, reception_json = ?, signal_json = ?, etat = ?';
            $params = [$titre, $description, $date ?: null, $heure ?: null, $categorie, $prix, $quantite, $montant, $vues, $telephone, $utilisateur_id, $envoi_json, $reception_json, $signal_json, $etat];
            if ($photo) {
                $sql .= ', photo = ?, type = ?';
                $params[] = $photo;
                $params[] = $type;
            }
            $sql .= ' WHERE code = ?';
            $params[] = $code;

            $stmt = $con->prepare($sql);
            $stmt->execute($params);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Modification annonce', 'Annonces', "Annonce modifiée: $code", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Annonce modifiée avec succès.';
            
        }

        // Delete Annonce
        if (isset($_POST['btn_supprimer'])) {
            $code = $_POST['code'];
            $stmt = $con->prepare('DELETE FROM annonces WHERE code = ?');
            $stmt->execute([$code]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression annonce', 'Annonces', "Annonce supprimée: $code", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Annonce supprimée avec succès.';
            
        }

        // Search Annonce
        if (isset($_POST['btn_rechercher'])) {
            $search_titre = $_POST['sai_rechercher'] ?? '';
            if (!empty($search_titre)) {
                $stmt = $con->prepare('SELECT * FROM annonces WHERE titre = ?');
                $stmt->execute([$search_titre]);
                $edit_annonce = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$edit_annonce) {
                    $error = 'Aucune annonce trouvée avec ce titre.';
                }
            } else {
                $error = 'Veuillez sélectionner un titre pour la recherche.';
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch all annonces for search dropdown
$stmt = $con->prepare('SELECT code, titre FROM annonces ORDER BY titre');
$stmt->execute();
$liste_annonces = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all users for utilisateur_id dropdown
$stmt = $con->prepare('SELECT utilisateur_id, nom_prenom FROM utilisateurs ORDER BY nom_prenom');
$stmt->execute();
$liste_utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Initialize form values
$code = $edit_annonce['code'] ?? '';
$titre = $edit_annonce['titre'] ?? '';
$description = $edit_annonce['description'] ?? '';
$date = $edit_annonce['date'] ?? '';
$heure = $edit_annonce['heure'] ?? '';
$categorie = $edit_annonce['categorie'] ?? '';
$prix = $edit_annonce['prix'] ?? '0';
$quantite = $edit_annonce['quantite'] ?? '0';
$montant = $edit_annonce['montant'] ?? '0';
$vues = $edit_annonce['vues'] ?? '0';
$telephone = $edit_annonce['telephone'] ?? '';
$utilisateur_id = $edit_annonce['utilisateur_id'] ?? '';
$envoi_json = $edit_annonce['envoi_json'] ?? '';
$reception_json = $edit_annonce['reception_json'] ?? '';
$signal_json = $edit_annonce['signal_json'] ?? '';
$etat = $edit_annonce['etat'] ?? '';
$photo = $edit_annonce['photo'] ?? '';
$type = $edit_annonce['type'] ?? '';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Publier une annonce</title>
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

        .user-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--light-border);
            margin-bottom: 16px;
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
                <h4 class="mb-0">Publier une annonce</h4>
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
                <h5 class="github-card-title mb-4">Recherche d'annonce</h5>
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label for="sai_rechercher" class="form-label">Rechercher par titre</label>
                            <select name="sai_rechercher" id="sai_rechercher" class="selectpicker form-control" data-live-search="true" data-width="100%">
                                <option value="">=== Faites votre choix ===</option>
                                <?php foreach ($liste_annonces as $annonce): ?>
                                    <option value="<?php echo htmlspecialchars($annonce['titre']); ?>" <?php echo ($titre === $annonce['titre']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($annonce['titre']); ?>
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

            <!-- Annonce Form -->
            <div class="github-card">
                <div class="d-flex align-items-center mb-4">
                    <img src="<?php echo isset($edit_annonce) && $edit_annonce['photo'] ? 'data:' . htmlspecialchars($edit_annonce['type']) . ';base64,' . base64_encode($edit_annonce['photo']) : 'https://via.placeholder.com/100'; ?>" alt="Photo de l'annonce" class="user-photo me-3">
                    <h5 class="github-card-title mb-0"><?php echo isset($edit_annonce) ? 'Modifier Annonce' : 'Ajouter Annonce'; ?></h5>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <?php if (isset($edit_annonce)): ?>
                        <input type="hidden" name="code" value="<?php echo htmlspecialchars($edit_annonce['code']); ?>">
                    <?php endif; ?>
                    
                    <div class="row g-3">
                        <!-- Colonne 1 -->
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="sai_titre" class="form-label">Titre</label>
                                <input type="text" class="form-control" id="sai_titre" name="sai_titre" value="<?php echo htmlspecialchars($titre); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="sai_description" class="form-label">Description</label>
                                <textarea class="form-control" id="sai_description" name="sai_description" rows="4"><?php echo htmlspecialchars($description); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label for="sai_date" class="form-label">Date</label>
                                <input type="date" class="form-control" id="sai_date" name="sai_date" value="<?php echo htmlspecialchars($date); ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_heure" class="form-label">Heure</label>
                                <input type="time" class="form-control" id="sai_heure" name="sai_heure" value="<?php echo htmlspecialchars($heure); ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_categorie" class="form-label">Catégorie</label>
                                <input type="text" class="form-control" id="sai_categorie" name="sai_categorie" value="<?php echo htmlspecialchars($categorie); ?>">
                            </div>
                        </div>
                        
                        <!-- Colonne 2 -->
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="sai_prix" class="form-label">Prix</label>
                                <input type="number" class="form-control" id="sai_prix" name="sai_prix" value="<?php echo htmlspecialchars($prix); ?>" step="0.01">
                            </div>
                            <div class="form-group">
                                <label for="sai_quantite" class="form-label">Quantité</label>
                                <input type="number" class="form-control" id="sai_quantite" name="sai_quantite" value="<?php echo htmlspecialchars($quantite); ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_montant" class="form-label">Montant</label>
                                <input type="number" class="form-control" id="sai_montant" name="sai_montant" value="<?php echo htmlspecialchars($montant); ?>" step="0.01">
                            </div>
                            <div class="form-group">
                                <label for="sai_vues" class="form-label">Vues</label>
                                <input type="number" class="form-control" id="sai_vues" name="sai_vues" value="<?php echo htmlspecialchars($vues); ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_telephone" class="form-label">Téléphone</label>
                                <input type="text" class="form-control" id="sai_telephone" name="sai_telephone" value="<?php echo htmlspecialchars($telephone); ?>">
                            </div>
                        </div>
                        
                        <!-- Colonne 3 -->
                        <div class="col-md-4">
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
                                <label for="sai_envoi_json" class="form-label">Envoi JSON</label>
                                <textarea class="form-control" id="sai_envoi_json" name="sai_envoi_json" rows="4"><?php echo htmlspecialchars($envoi_json); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label for="sai_reception_json" class="form-label">Réception JSON</label>
                                <textarea class="form-control" id="sai_reception_json" name="sai_reception_json" rows="4"><?php echo htmlspecialchars($reception_json); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label for="sai_signal_json" class="form-label">Signal JSON</label>
                                <textarea class="form-control" id="sai_signal_json" name="sai_signal_json" rows="4"><?php echo htmlspecialchars($signal_json); ?></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Ligne pleine largeur -->
                    <div class="row g-3 mt-3">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="sai_etat" class="form-label">État</label>
                                <select name="sai_etat" id="sai_etat" class="form-control" required>
                                    <option value="">=== Faites votre choix ===</option>
                                    <option value="Actif" <?php echo $etat === 'Actif' ? 'selected' : ''; ?>>Actif</option>
                                    <option value="Inactif" <?php echo $etat === 'Inactif' ? 'selected' : ''; ?>>Inactif</option>
                                    <option value="Interdit" <?php echo $etat === 'Interdit' ? 'selected' : ''; ?>>Interdit</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="sai_photo" class="form-label">Photo</label>
                                <input type="file" class="form-control" id="sai_photo" name="sai_photo" accept="image/*">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Buttons -->
                    <div class="d-flex justify-content-center gap-2 mt-4">
                        <button id="ajouter" class="btn github-btn" name="btn_ajouter" <?php echo isset($edit_annonce) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-check-circle me-1"></i>Ajouter
                        </button>
                        <button id="modifier" class="btn github-btn" name="btn_modifier" <?php echo !isset($edit_annonce) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-pencil me-1"></i>Modifier
                        </button>
                        <button id="supprimer" class="btn github-btn-danger" name="btn_supprimer" <?php echo !isset($edit_annonce) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-trash me-1"></i>Supprimer
                        </button>
                        <?php if (isset($edit_annonce)): ?>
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