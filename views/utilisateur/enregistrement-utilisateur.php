<?php
////session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add User
        if (isset($_POST['btn_ajouter'])) {
            $utilisateur_id = uniqid('USR_');
            $matricule = htmlspecialchars($_POST['sai_matricule']);
            $nom_prenom = htmlspecialchars($_POST['sai_nom_prenom']);
            $login = htmlspecialchars($_POST['sai_login']);
            $mdp = !empty($_POST['sai_mdp']) ? password_hash($_POST['sai_mdp'], PASSWORD_BCRYPT) : null;
            $telephone = htmlspecialchars($_POST['sai_telephone']);
            $email = htmlspecialchars($_POST['sai_email']);
            $solde = htmlspecialchars($_POST['sai_solde'] ?? '0');
            $role = htmlspecialchars($_POST['sai_role']);
            $date_saisie = date('Y-m-d');
            $etat = htmlspecialchars($_POST['sai_etat']);
            $photo = null;
            $type = !empty($_FILES['sai_photo']['name']) ? $_FILES['sai_photo']['type'] : null;

            // Handle photo upload
            if (!empty($_FILES['sai_photo']['name'])) {
                $photo = file_get_contents($_FILES['sai_photo']['tmp_name']);
            }

            // Validate inputs
            if (empty($matricule) || empty($nom_prenom) || empty($login) || empty($role) || empty($etat)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) && !empty($email)) {
                throw new Exception('Adresse email invalide.');
            }
            if (!preg_match('/^\+?[1-9]\d{1,14}$/', $telephone) && !empty($telephone)) {
                throw new Exception('Numéro de téléphone invalide.');
            }

            // Check for unique matricule and login
            $stmt = $con->prepare('SELECT COUNT(*) FROM utilisateurs WHERE matricule = ?');
            $stmt->execute([$matricule]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Matricule déjà utilisé.');
            }
            $stmt = $con->prepare('SELECT COUNT(*) FROM utilisateurs WHERE login = ?');
            $stmt->execute([$login]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Login déjà utilisé.');
            }

            // Insert new user
            $stmt = $con->prepare('INSERT INTO utilisateurs (utilisateur_id, matricule, nom_prenom, login, mdp, telephone, email, solde, role, date_saisie, photo, type, etat) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$utilisateur_id, $matricule, $nom_prenom, $login, $mdp, $telephone, $email, $solde, $role, $date_saisie, $photo, $type, $etat]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout utilisateur', 'Utilisateurs', "Utilisateur ajouté: $utilisateur_id", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Utilisateur ajouté avec succès.';
        }

        // Update User
        if (isset($_POST['btn_modifier'])) {
            $utilisateur_id = $_POST['utilisateur_id'];
            $matricule = htmlspecialchars($_POST['sai_matricule']);
            $nom_prenom = htmlspecialchars($_POST['sai_nom_prenom']);
            $login = htmlspecialchars($_POST['sai_login']);
            $mdp = !empty($_POST['sai_mdp']) ? password_hash($_POST['sai_mdp'], PASSWORD_BCRYPT) : null;
            $telephone = htmlspecialchars($_POST['sai_telephone']);
            $email = htmlspecialchars($_POST['sai_email']);
            $solde = htmlspecialchars($_POST['sai_solde'] ?? '0');
            $role = htmlspecialchars($_POST['sai_role']);
            $etat = htmlspecialchars($_POST['sai_etat']);
            $photo = null;
            $type = !empty($_FILES['sai_photo']['name']) ? $_FILES['sai_photo']['type'] : null;

            // Handle photo upload
            if (!empty($_FILES['sai_photo']['name'])) {
                $photo = file_get_contents($_FILES['sai_photo']['tmp_name']);
            }

            // Validate inputs
            if (empty($matricule) || empty($nom_prenom) || empty($login) || empty($role) || empty($etat)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) && !empty($email)) {
                throw new Exception('Adresse email invalide.');
            }
            if (!preg_match('/^\+?[1-9]\d{1,14}$/', $telephone) && !empty($telephone)) {
                throw new Exception('Numéro de téléphone invalide.');
            }

            // Check for unique matricule and login
            $stmt = $con->prepare('SELECT COUNT(*) FROM utilisateurs WHERE matricule = ? AND utilisateur_id != ?');
            $stmt->execute([$matricule, $utilisateur_id]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Matricule déjà utilisé.');
            }
            $stmt = $con->prepare('SELECT COUNT(*) FROM utilisateurs WHERE login = ? AND utilisateur_id != ?');
            $stmt->execute([$login, $utilisateur_id]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Login déjà utilisé.');
            }

            // Update existing user
            $sql = 'UPDATE utilisateurs SET matricule = ?, nom_prenom = ?, login = ?, telephone = ?, email = ?, solde = ?, role = ?, etat = ?';
            $params = [$matricule, $nom_prenom, $login, $telephone, $email, $solde, $role, $etat];
            if ($mdp) {
                $sql .= ', mdp = ?';
                $params[] = $mdp;
            }
            if ($photo) {
                $sql .= ', photo = ?, type = ?';
                $params[] = $photo;
                $params[] = $type;
            }
            $sql .= ' WHERE utilisateur_id = ?';
            $params[] = $utilisateur_id;

            $stmt = $con->prepare($sql);
            $stmt->execute($params);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Modification utilisateur', 'Utilisateurs', "Utilisateur modifié: $utilisateur_id", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Utilisateur modifié avec succès.';

        }

        // Delete User
        if (isset($_POST['btn_supprimer'])) {
            $utilisateur_id = $_POST['utilisateur_id'];
            $stmt = $con->prepare('DELETE FROM utilisateurs WHERE utilisateur_id = ?');
            $stmt->execute([$utilisateur_id]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression utilisateur', 'Utilisateurs', "Utilisateur supprimé: $utilisateur_id", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Utilisateur supprimé avec succès.';

        }

        // Search User
        if (isset($_POST['btn_rechercher'])) {
            $search_matricule = $_POST['sai_rechercher'] ?? '';
            if (!empty($search_matricule)) {
                $stmt = $con->prepare('SELECT * FROM utilisateurs WHERE matricule = ?');
                $stmt->execute([$search_matricule]);
                $edit_user = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$edit_user) {
                    $error = 'Aucun utilisateur trouvé avec ce matricule.';
                }
            } else {
                $error = 'Veuillez sélectionner un matricule pour la recherche.';
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch all users for search dropdown
$stmt = $con->prepare('SELECT matricule, nom_prenom FROM utilisateurs ORDER BY nom_prenom');
$stmt->execute();
$liste_utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Initialize form values
$matricule = $edit_user['matricule'] ?? '';
$nom_prenom = $edit_user['nom_prenom'] ?? '';
$login = $edit_user['login'] ?? '';
$telephone = $edit_user['telephone'] ?? '';
$email = $edit_user['email'] ?? '';
$solde = $edit_user['solde'] ?? '0';
$role = $edit_user['role'] ?? '';
$etat = $edit_user['etat'] ?? '';
$photo = $edit_user['photo'] ?? '';
$type = $edit_user['type'] ?? '';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Enregistrement des utilisateurs</title>
    <?php include 'config/content.php'; ?>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <style>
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
                <h4 class="mb-0">Enregistrement des utilisateurs</h4>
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
                <h5 class="github-card-title mb-4">Recherche d'utilisateur</h5>
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label for="sai_rechercher" class="form-label">Rechercher par matricule</label>
                            <select name="sai_rechercher" id="sai_rechercher" class="selectpicker form-control" data-live-search="true" data-width="100%">
                                <option value="">=== Faites votre choix ===</option>
                                <?php foreach ($liste_utilisateurs as $user): ?>
                                    <option value="<?php echo htmlspecialchars($user['matricule']); ?>" <?php echo ($matricule === $user['matricule']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($user['matricule'] . ' - ' . $user['nom_prenom']); ?>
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

            <!-- User Form -->
            <div class="github-card">
                <div class="d-flex align-items-center mb-4">
                    <img src="<?php echo isset($edit_user) && $edit_user['photo'] ? 'data:' . htmlspecialchars($edit_user['type']) . ';base64,' . base64_encode($edit_user['photo']) : 'https://via.placeholder.com/100'; ?>" alt="Photo de l'utilisateur" class="user-photo me-3">
                    <h5 class="github-card-title mb-0"><?php echo isset($edit_user) ? 'Modifier Utilisateur' : 'Ajouter Utilisateur'; ?></h5>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <?php if (isset($edit_user)): ?>
                        <input type="hidden" name="utilisateur_id" value="<?php echo htmlspecialchars($edit_user['utilisateur_id']); ?>">
                    <?php endif; ?>
                    
                    <div class="row g-3">
                        <!-- Colonne 1 -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="sai_matricule" class="form-label">Matricule</label>
                                <input type="text" class="form-control" id="sai_matricule" name="sai_matricule" value="<?php echo htmlspecialchars($matricule); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="sai_nom_prenom" class="form-label">Nom et Prénom</label>
                                <input type="text" class="form-control" id="sai_nom_prenom" name="sai_nom_prenom" value="<?php echo htmlspecialchars($nom_prenom); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="sai_login" class="form-label">Login</label>
                                <input type="text" class="form-control" id="sai_login" name="sai_login" value="<?php echo htmlspecialchars($login); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="sai_mdp" class="form-label">Mot de passe <?php echo isset($edit_user) ? '(laisser vide pour ne pas modifier)' : ''; ?></label>
                                <input type="password" class="form-control" id="sai_mdp" name="sai_mdp" <?php echo !isset($edit_user) ? 'required' : ''; ?>>
                            </div>
                        </div>
                        
                        <!-- Colonne 2 -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="sai_telephone" class="form-label">Téléphone</label>
                                <input type="text" class="form-control" id="sai_telephone" name="sai_telephone" value="<?php echo htmlspecialchars($telephone); ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="sai_email" name="sai_email" value="<?php echo htmlspecialchars($email); ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_solde" class="form-label">Solde</label>
                                <input readonly type="text" class="form-control" id="sai_solde" name="sai_solde" value="<?php echo htmlspecialchars($solde); ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_role" class="form-label">Rôle</label>
                                <select name="sai_role" id="sai_role" class="form-control" required>
                                    <option value="">=== Faites votre choix ===</option>
                                    <option value="Administrateur" <?php echo $role === 'Administrateur' ? 'selected' : ''; ?>>Administrateur</option>
                                    <option value="Superviseur" <?php echo $role === 'Superviseur' ? 'selected' : ''; ?>>Superviseur</option>
                                    <option value="Beneficiaire" <?php echo $role === 'Beneficiaire' ? 'selected' : ''; ?>>Beneficiaire</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Ligne pleine largeur -->
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="sai_etat" class="form-label">État</label>
                                <select name="sai_etat" id="sai_etat" class="form-control" required>
                                    <option value="">=== Faites votre choix ===</option>
                                    <option value="Actif" <?php echo $etat === 'Actif' ? 'selected' : ''; ?>>Actif</option>
                                    <option value="Inactif" <?php echo $etat === 'Inactif' ? 'selected' : ''; ?>>Inactif</option>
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
                        <button id="ajouter" class="btn github-btn" name="btn_ajouter" <?php echo isset($edit_user) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-check-circle me-1"></i>Ajouter
                        </button>
                        <button id="modifier" class="btn github-btn" name="btn_modifier" <?php echo !isset($edit_user) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-pencil me-1"></i>Modifier
                        </button>
                        <button id="supprimer" class="btn github-btn-danger" name="btn_supprimer" <?php echo !isset($edit_user) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-trash me-1"></i>Supprimer
                        </button>
                        <?php if (isset($edit_user)): ?>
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