<?php
//session_start();
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add User Token
        if (isset($_POST['btn_ajouter'])) {
            $utilisateur_id = htmlspecialchars($_POST['sai_utilisateur_id']);
            $push_token = htmlspecialchars($_POST['sai_push_token']);

            // Validate inputs
            if (empty($utilisateur_id) || empty($push_token)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }

            // Check for unique push_token
            $stmt = $con->prepare('SELECT COUNT(*) FROM user_tokens WHERE push_token = ?');
            $stmt->execute([$push_token]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Ce push token est déjà utilisé.');
            }

            // Insert new user token
            $stmt = $con->prepare('INSERT INTO user_tokens (utilisateur_id, push_token) VALUES (?, ?)');
            $stmt->execute([$utilisateur_id, $push_token]);

            // Get the inserted ID
            $id = $con->lastInsertId();

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout user token', 'User Tokens', "User token ajouté: ID $id, Token $push_token", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'User token ajouté avec succès.';

        }

        // Update User Token
        if (isset($_POST['btn_modifier'])) {
            $id = $_POST['id'];
            $utilisateur_id = htmlspecialchars($_POST['sai_utilisateur_id']);
            $push_token = htmlspecialchars($_POST['sai_push_token']);

            // Validate inputs
            if (empty($utilisateur_id) || empty($push_token)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }

            // Check for unique push_token
            $stmt = $con->prepare('SELECT COUNT(*) FROM user_tokens WHERE push_token = ? AND id != ?');
            $stmt->execute([$push_token, $id]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Ce push token est déjà utilisé.');
            }

            // Update existing user token
            $stmt = $con->prepare('UPDATE user_tokens SET utilisateur_id = ?, push_token = ? WHERE id = ?');
            $stmt->execute([$utilisateur_id, $push_token, $id]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Modification user token', 'User Tokens', "User token modifié: ID $id, Token $push_token", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'User token modifié avec succès.';

        }

        // Delete User Token
        if (isset($_POST['btn_supprimer'])) {
            $id = $_POST['id'];
            $stmt = $con->prepare('DELETE FROM user_tokens WHERE id = ?');
            $stmt->execute([$id]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression user token', 'User Tokens', "User token supprimé: ID $id", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'User token supprimé avec succès.';

        }

        // Search User Token
        if (isset($_POST['btn_rechercher'])) {
            $search_push_token = $_POST['sai_rechercher'] ?? '';
            if (!empty($search_push_token)) {
                $stmt = $con->prepare('SELECT * FROM user_tokens WHERE push_token = ?');
                $stmt->execute([$search_push_token]);
                $edit_user_token = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$edit_user_token) {
                    $error = 'Aucun user token trouvé avec ce push token.';
                }
            } else {
                $error = 'Veuillez sélectionner un push token pour la recherche.';
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch all user tokens for search dropdown
$stmt = $con->prepare('SELECT id, push_token FROM user_tokens ORDER BY push_token');
$stmt->execute();
$liste_user_tokens = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all users for utilisateur_id dropdown
$stmt = $con->prepare('SELECT utilisateur_id, nom_prenom FROM utilisateurs ORDER BY nom_prenom');
$stmt->execute();
$liste_utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Initialize form values
$id = $edit_user_token['id'] ?? '';
$utilisateur_id = $edit_user_token['utilisateur_id'] ?? '';
$push_token = $edit_user_token['push_token'] ?? '';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Enregistrement des tokens</title>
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
                <h4 class="mb-0">Enregistrement des tokens</h4>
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
                <h5 class="github-card-title mb-4">Recherche de user token</h5>
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label for="sai_rechercher" class="form-label">Rechercher par push token</label>
                            <select name="sai_rechercher" id="sai_rechercher" class="selectpicker form-control" data-live-search="true" data-width="100%">
                                <option value="">=== Faites votre choix ===</option>
                                <?php foreach ($liste_user_tokens as $user_token): ?>
                                    <option value="<?php echo htmlspecialchars($user_token['push_token']); ?>" <?php echo ($push_token === $user_token['push_token']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($user_token['push_token']); ?>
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

            <!-- User Token Form -->
            <div class="github-card">
                <h5 class="github-card-title mb-4"><?php echo isset($edit_user_token) ? 'Modifier User Token' : 'Ajouter User Token'; ?></h5>
                <form method="POST">
                    <?php if (isset($edit_user_token)): ?>
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($edit_user_token['id']); ?>">
                    <?php endif; ?>
                    
                    <div class="row g-3">
                        <div class="col-md-12">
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
                                <label for="sai_push_token" class="form-label">Push Token</label>
                                <input type="text" class="form-control" id="sai_push_token" name="sai_push_token" value="<?php echo htmlspecialchars($push_token); ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Buttons -->
                    <div class="d-flex justify-content-center gap-2 mt-4">
                        <button id="ajouter" class="btn github-btn" name="btn_ajouter" <?php echo isset($edit_user_token) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-check-circle me-1"></i>Ajouter
                        </button>
                        <button id="modifier" class="btn github-btn" name="btn_modifier" <?php echo !isset($edit_user_token) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-pencil me-1"></i>Modifier
                        </button>
                        <button id="supprimer" class="btn github-btn-danger" name="btn_supprimer" <?php echo !isset($edit_user_token) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-trash me-1"></i>Supprimer
                        </button>
                        <?php if (isset($edit_user_token)): ?>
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