<?php
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add Portfolio
        if (isset($_POST['btn_ajouter'])) {
            $code = uniqid('PORT_');
            $matricule = htmlspecialchars($_POST['sai_matricule']);
            $titre = htmlspecialchars($_POST['sai_titre']);
            $categorie = $_POST['sai_categorie'];
            $niveau = $_POST['sai_niveau'];
            $annee = !empty($_POST['sai_annee']) ? htmlspecialchars($_POST['sai_annee']) : null;
            $observation = !empty($_POST['sai_observation']) ? htmlspecialchars($_POST['sai_observation']) : null;
            $date = !empty($_POST['sai_date']) ? $_POST['sai_date'] : null;
            $societe = !empty($_POST['sai_societe']) ? htmlspecialchars($_POST['sai_societe']) : null;
            $utilisateur_id = htmlspecialchars($_POST['sai_utilisateur_id']);
            $etat = $_POST['sai_etat'] ?? 'Actif';

            // Validate inputs
            if (empty($matricule) || empty($titre) || empty($categorie) || empty($niveau) || empty($utilisateur_id)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }

            // Insert new portfolio
            $stmt = $con->prepare('INSERT INTO portfolio (code, matricule, titre, categorie, niveau, annee, observation, date, societe, utilisateur_id, etat) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$code, $matricule, $titre, $categorie, $niveau, $annee, $observation, $date, $societe, $utilisateur_id, $etat]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout portfolio', 'Portfolio', "Portfolio ajouté: $code", date('Y-m-d H:i:s'), 'Succès']);

            $message = 'Portfolio ajouté avec succès.';
        }

        // Update Portfolio
        if (isset($_POST['btn_modifier'])) {
            $code = $_POST['code_portfolio'];
            $matricule = htmlspecialchars($_POST['sai_matricule']);
            $titre = htmlspecialchars($_POST['sai_titre']);
            $categorie = $_POST['sai_categorie'];
            $niveau = $_POST['sai_niveau'];
            $annee = !empty($_POST['sai_annee']) ? htmlspecialchars($_POST['sai_annee']) : null;
            $observation = !empty($_POST['sai_observation']) ? htmlspecialchars($_POST['sai_observation']) : null;
            $date = !empty($_POST['sai_date']) ? $_POST['sai_date'] : null;
            $societe = !empty($_POST['sai_societe']) ? htmlspecialchars($_POST['sai_societe']) : null;
            $utilisateur_id = htmlspecialchars($_POST['sai_utilisateur_id']);
            $etat = $_POST['sai_etat'];

            // Validate inputs
            if (empty($matricule) || empty($titre) || empty($categorie) || empty($niveau) || empty($utilisateur_id)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }

            // Update portfolio
            $stmt = $con->prepare('UPDATE portfolio SET matricule = ?, titre = ?, categorie = ?, niveau = ?, annee = ?, observation = ?, date = ?, societe = ?, utilisateur_id = ?, etat = ? WHERE code = ?');
            $stmt->execute([$matricule, $titre, $categorie, $niveau, $annee, $observation, $date, $societe, $utilisateur_id, $etat, $code]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Modification portfolio', 'Portfolio', "Portfolio modifié: $code", date('Y-m-d H:i:s'), 'Succès']);

            $message = 'Portfolio modifié avec succès.';
        }

        // Delete Portfolio
        if (isset($_POST['btn_supprimer'])) {
            $code = $_POST['code_portfolio'];
            $stmt = $con->prepare('DELETE FROM portfolio WHERE code = ?');
            $stmt->execute([$code]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression portfolio', 'Portfolio', "Portfolio supprimé: $code", date('Y-m-d H:i:s'), 'Succès']);

            $message = 'Portfolio supprimé avec succès.';
        }

        // Search Portfolio
        if (isset($_POST['btn_rechercher'])) {
            $search_code = $_POST['sai_rechercher'] ?? '';
            if (!empty($search_code)) {
                $stmt = $con->prepare('SELECT * FROM portfolio WHERE code = ?');
                $stmt->execute([$search_code]);
                $edit_portfolio = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$edit_portfolio) {
                    $error = 'Aucun portfolio trouvé avec ce code.';
                }
            } else {
                $error = 'Veuillez sélectionner un code de portfolio pour la recherche.';
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch all portfolios for search dropdown
$stmt = $con->prepare('SELECT code, titre FROM portfolio ORDER BY titre');
$stmt->execute();
$liste_portfolios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all users for utilisateur_id dropdown
$stmt = $con->prepare('SELECT utilisateur_id, nom_prenom FROM utilisateurs ORDER BY nom_prenom');
$stmt->execute();
$liste_utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Initialize form values
$code = $edit_portfolio['code'] ?? '';
$matricule = $edit_portfolio['matricule'] ?? '';
$titre = $edit_portfolio['titre'] ?? '';
$categorie = $edit_portfolio['categorie'] ?? '';
$niveau = $edit_portfolio['niveau'] ?? '';
$annee = $edit_portfolio['annee'] ?? '';
$observation = $edit_portfolio['observation'] ?? '';
$date = $edit_portfolio['date'] ?? '';
$societe = $edit_portfolio['societe'] ?? '';
$utilisateur_id = $edit_portfolio['utilisateur_id'] ?? '';
$etat = $edit_portfolio['etat'] ?? 'Actif';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Enregistrement du Portfolio</title>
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
            .github-main { margin-left: 0; }
            .github-card { width: 100%; max-width: 100%; }
        }
        <?php if (!empty($_SESSION['role']) && $_SESSION['role'] != 'Administrateur' && $_SESSION['role'] != 'Superviseur'): ?>
            #ajouter, #modifier, #supprimer { display: none; }
        <?php endif; ?>
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Enregistrement du Portfolio</h4>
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
                <h5 class="github-card-title mb-4">Recherche de portfolio</h5>
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label for="sai_rechercher" class="form-label">Rechercher par code</label>
                            <select name="sai_rechercher" id="sai_rechercher" class="selectpicker form-control" data-live-search="true" data-width="100%">
                                <option value="">=== Faites votre choix ===</option>
                                <?php foreach ($liste_portfolios as $portfolio): ?>
                                    <option value="<?php echo htmlspecialchars($portfolio['code']); ?>" <?php echo ($code === $portfolio['code']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($portfolio['code'] . ' - ' . $portfolio['titre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" name="btn_rechercher" class="btn github-btn w-100">
                            Rechercher
                        </button>
                    </div>
                </form>
            </div>

            <!-- Portfolio Form -->
            <div class="github-card">
                <div class="d-flex align-items-center mb-4">
                    <div class="bg-light border rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 100px; height: 100px;">
                        <i class="bi bi-briefcase fs-1 text-muted"></i>
                    </div>
                    <h5 class="github-card-title mb-0"><?php echo isset($edit_portfolio) ? 'Modifier Portfolio' : 'Ajouter Portfolio'; ?></h5>
                </div>

                <form method="POST">
                    <?php if (isset($edit_portfolio)): ?>
                        <input type="hidden" name="code_portfolio" value="<?php echo htmlspecialchars($edit_portfolio['code']); ?>">
                    <?php endif; ?>

                    <div class="row g-3">
                        <!-- Colonne 1 -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="sai_matricule" class="form-label">Matricule</label>
                                <input type="text" class="form-control" id="sai_matricule" name="sai_matricule" value="<?php echo htmlspecialchars($matricule); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="sai_titre" class="form-label">Titre</label>
                                <input type="text" class="form-control" id="sai_titre" name="sai_titre" value="<?php echo htmlspecialchars($titre); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="sai_categorie" class="form-label">Catégorie</label>
                                <select name="sai_categorie" id="sai_categorie" class="form-control" required>
                                    <option value="">=== Choisir ===</option>
                                    <option value="Compétences" <?php echo $categorie === 'Compétences' ? 'selected' : ''; ?>>Compétences</option>
                                    <option value="Activités" <?php echo $categorie === 'Activités' ? 'selected' : ''; ?>>Activités</option>
                                    <option value="Projets" <?php echo $categorie === 'Projets' ? 'selected' : ''; ?>>Projets</option>
                                    <option value="Certification" <?php echo $categorie === 'Certification' ? 'selected' : ''; ?>>Certification</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="sai_niveau" class="form-label">Niveau</label>
                                <select name="sai_niveau" id="sai_niveau" class="form-control" required>
                                    <option value="">=== Choisir ===</option>
                                    <option value="Débutant" <?php echo $niveau === 'Débutant' ? 'selected' : ''; ?>>Débutant</option>
                                    <option value="Intermédiaire" <?php echo $niveau === 'Intermédiaire' ? 'selected' : ''; ?>>Intermédiaire</option>
                                    <option value="Expert" <?php echo $niveau === 'Expert' ? 'selected' : ''; ?>>Expert</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="sai_annee" class="form-label">Année</label>
                                <input type="text" class="form-control" id="sai_annee" name="sai_annee" value="<?php echo htmlspecialchars($annee); ?>" placeholder="Ex: 2023">
                            </div>
                        </div>

                        <!-- Colonne 2 -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="sai_observation" class="form-label">Observation</label>
                                <textarea class="form-control" id="sai_observation" name="sai_observation" rows="2"><?php echo htmlspecialchars($observation); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label for="sai_date" class="form-label">Date</label>
                                <input type="date" class="form-control" id="sai_date" name="sai_date" value="<?php echo htmlspecialchars($date); ?>">
                            </div>
                            <div class="form-group">
                                <label for="sai_societe" class="form-label">Société</label>
                                <input type="text" class="form-control" id="sai_societe" name="sai_societe" value="<?php echo htmlspecialchars($societe); ?>">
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
                                <label for="sai_etat" class="form-label">État</label>
                                <select name="sai_etat" id="sai_etat" class="form-control">
                                    <option value="Actif" <?php echo $etat === 'Actif' ? 'selected' : ''; ?>>Actif</option>
                                    <option value="Inactif" <?php echo $etat === 'Inactif' ? 'selected' : ''; ?>>Inactif</option>
                                    <option value="En cours" <?php echo $etat === 'En cours' ? 'selected' : ''; ?>>En cours</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Buttons -->
                    <div class="d-flex justify-content-center gap-2 mt-4">
                        <button id="ajouter" class="btn github-btn" name="btn_ajouter" <?php echo isset($edit_portfolio) ? 'style="display:none;"' : ''; ?>>
                            Ajouter
                        </button>
                        <button id="modifier" class="btn github-btn" name="btn_modifier" <?php echo !isset($edit_portfolio) ? 'style="display:none;"' : ''; ?>>
                            Modifier
                        </button>
                        <button id="supprimer" class="btn github-btn-danger" name="btn_supprimer" <?php echo !isset($edit_portfolio) ? 'style="display:none;"' : ''; ?>>
                            Supprimer
                        </button>
                        <?php if (isset($edit_portfolio)): ?>
                            <a href="" class="btn github-btn-outline">
                                Annuler
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>