<?php
require 'database/database.php';


$utilisateur_id = $_SESSION['utilisateur_id'];

// Récupérer les données de l'utilisateur connecté
$stmt = $con->prepare("SELECT * FROM utilisateurs WHERE utilisateur_id = ?");
$stmt->execute([$utilisateur_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);


// Pré-remplir les variables pour le formulaire
$matricule = $user['matricule'] ?? '';
$nom_prenom = $user['nom_prenom'] ?? '';
$login = $user['login'] ?? '';
$telephone = $user['telephone'] ?? '';
$email = $user['email'] ?? '';
$solde = $user['solde'] ?? '0';
$role = $user['role'] ?? '';
$etat = $user['etat'] ?? '';
$photo = $user['photo'] ?? '';
$type = $user['type'] ?? '';
$date_saisie = $user['date_saisie'] ?? '';

// Traitement du formulaire de modification (identique à enregistrement)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_modifier_profil'])) {
    try {
        $nouveau_nom = htmlspecialchars($_POST['sai_nom_prenom']);
        $nouveau_login = htmlspecialchars($_POST['sai_login']);
        $nouveau_mdp = !empty($_POST['sai_mdp']) ? password_hash($_POST['sai_mdp'], PASSWORD_BCRYPT) : null;
        $nouveau_telephone = htmlspecialchars($_POST['sai_telephone']);
        $nouveau_email = htmlspecialchars($_POST['sai_email']);
        $photo_data = null;
        $photo_type = !empty($_FILES['sai_photo']['name']) ? $_FILES['sai_photo']['type'] : null;

        if (!empty($_FILES['sai_photo']['name'])) {
            $photo_data = file_get_contents($_FILES['sai_photo']['tmp_name']);
        }

        // Validation
        if (empty($nouveau_nom) || empty($nouveau_login)) {
            throw new Exception('Nom et login obligatoires.');
        }
        if (!empty($nouveau_email) && !filter_var($nouveau_email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Email invalide.');
        }

        // Vérifier unicité login
        $stmt = $con->prepare('SELECT COUNT(*) FROM utilisateurs WHERE login = ? AND utilisateur_id != ?');
        $stmt->execute([$nouveau_login, $utilisateur_id]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception('Ce login est déjà utilisé.');
        }

        // Mise à jour
        $sql = "UPDATE utilisateurs SET nom_prenom = ?, login = ?, telephone = ?, email = ?";
        $params = [$nouveau_nom, $nouveau_login, $nouveau_telephone, $nouveau_email];

        if ($nouveau_mdp) {
            $sql .= ", mdp = ?";
            $params[] = $nouveau_mdp;
        }
        if ($photo_data) {
            $sql .= ", photo = ?, type = ?";
            $params[] = $photo_data;
            $params[] = $photo_type;
        }

        $sql .= " WHERE utilisateur_id = ?";
        $params[] = $utilisateur_id;

        $stmt = $con->prepare($sql);
        $stmt->execute($params);

        // Mise à jour session
        $_SESSION['nom_prenom'] = $nouveau_nom;
        $_SESSION['photo'] = $photo_data ?? $_SESSION['photo'];
        $_SESSION['type'] = $photo_type ?? $_SESSION['type'];

        $message = "Profil mis à jour avec succès.";
        
        // Rafraîchir les données
        $stmt = $con->prepare("SELECT * FROM utilisateurs WHERE utilisateur_id = ?");
        $stmt->execute([$utilisateur_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Mon Profil</title>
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
            padding: 24px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            transition: all 0.2s ease;
        }

        .github-card:hover {
            border-color: var(--light-blue);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .profile-photo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--light-border);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .profile-name {
            font-size: 1.75rem;
            font-weight: 600;
            margin: 16px 0 4px;
        }

        .profile-role {
            font-size: 1rem;
            color: var(--light-text-secondary);
            font-weight: 500;
        }

        .info-label {
            font-weight: 500;
            color: var(--light-text-secondary);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-value {
            font-size: 1rem;
            color: var(--light-text);
            margin-bottom: 12px;
        }

        .github-btn {
            background-color: var(--light-green);
            color: white;
            border: none;
            border-radius: 6px;
            padding: 10px 20px;
            font-weight: 500;
        }

        .github-btn:hover {
            background-color: #2ea043;
        }

        @media (max-width: 991.98px) {
            .github-main { margin-left: 0; }
        }
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Mon Profil</h4>
            </div>

            <?php if (isset($message)): ?>
                <div class="alert alert-success text-center"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger text-center"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- Profil Card -->
            <div class="github-card mb-4">
                <div class="text-center mb-4">
                    <img src="<?= $photo ? 'data:' . htmlspecialchars($type) . ';base64,' . base64_encode($photo) : '/assets/logo.png' ?>" 
                         alt="Photo de profil" class="profile-photo">
                    <div class="profile-name"><?= htmlspecialchars($nom_prenom) ?></div>
                    <div class="profile-role">
                        <i class="bi bi-person-badge"></i> <?= htmlspecialchars($role) ?>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="info-label">Matricule</div>
                        <div class="info-value"><?= htmlspecialchars($matricule) ?></div>

                        <div class="info-label">Login</div>
                        <div class="info-value"><?= htmlspecialchars($login) ?></div>

                        <div class="info-label">Téléphone</div>
                        <div class="info-value"><?= htmlspecialchars($telephone) ?: '<em class="text-muted">Non renseigné</em>' ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-label">Email</div>
                        <div class="info-value"><?= htmlspecialchars($email) ?: '<em class="text-muted">Non renseigné</em>' ?></div>

                        <div class="info-label">Solde</div>
                        <div class="info-value">
                            <strong><?= number_format((float)$solde, 2) ?> FCFA</strong>
                        </div>

                        <div class="info-label">État</div>
                        <div class="info-value">
                            <span class="badge <?= $etat === 'Actif' ? 'bg-success' : 'bg-secondary' ?>">
                                <?= htmlspecialchars($etat) ?>
                            </span>
                        </div>

                        <div class="info-label">Inscrit le</div>
                        <div class="info-value"><?= date('d/m/Y', strtotime($date_saisie)) ?></div>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <button class="btn github-btn" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                        <i class="bi bi-pencil me-2"></i>Modifier mon profil
                    </button>
                </div>
            </div>
        </div>
    </main>

    <!-- Modal de modification -->
    <div class="modal fade" id="editProfileModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Modifier mon profil</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="text-center mb-4">
                            <img src="<?= $photo ? 'data:' . htmlspecialchars($type) . ';base64,' . base64_encode($photo) : '/assets/logo.png' ?>" 
                                 alt="Photo" class="user-photo" id="previewPhoto">
                            <div class="mt-3">
                                <input type="file" class="form-control" name="sai_photo" accept="image/*"
                                       onchange="previewImage(this, 'previewPhoto')">
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nom et Prénom</label>
                                <input type="text" class="form-control" name="sai_nom_prenom" value="<?= htmlspecialchars($nom_prenom) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Login</label>
                                <input type="text" class="form-control" name="sai_login" value="<?= htmlspecialchars($login) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nouveau mot de passe <small>(laisser vide pour garder l'ancien)</small></label>
                                <input type="password" class="form-control" name="sai_mdp">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Téléphone</label>
                                <input type="text" class="form-control" name="sai_telephone" value="<?= htmlspecialchars($telephone) ?>">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="sai_email" value="<?= htmlspecialchars($email) ?>">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="btn_modifier_profil" class="btn github-btn">
                            <i class="bi bi-check-circle me-2"></i>Sauvegarder
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function previewImage(input, imgId) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = e => document.getElementById(imgId).src = e.target.result;
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>