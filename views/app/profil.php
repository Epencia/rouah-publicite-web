<?php
date_default_timezone_set('UTC');
require 'database/database.php';


// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['utilisateur_id'])) {
    die('Utilisateur non connecté');
}

$matricule = $_SESSION['utilisateur_id'];

// Récupérer les informations complètes de l'utilisateur
$stmt = $con->prepare("SELECT * FROM utilisateurs WHERE matricule = :matricule");
$stmt->bindParam(':matricule', $matricule);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("Utilisateur introuvable en base de données");
}

// Initialisation des champs
$errors = [];
$successMessage = '';
$login = $user['login'] ?? '';
$mdp = $user['mdp'] ?? '';
$email = $user['email'] ?? '';
$telephone = $user['telephone'] ?? '';
$matricule = $user['matricule'] ?? null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $mdp = trim($_POST['mdp'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $photo = null;
    $typePhoto = '';

    // Validate inputs
    if (!$login) $errors['login'] = "Le champ Nom d'utilisateur est obligatoire";
    if (!$mdp) $errors['mdp'] = 'Le champ Mot de passe est obligatoire';
    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Adresse email invalide';
    if ($telephone && !preg_match('/^\d{10,}$/', $telephone)) $errors['telephone'] = 'Le numéro de téléphone doit contenir au moins 10 chiffres';

    // Handle image upload
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['photo'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
        if (in_array($file['type'], $allowedTypes)) {
            $photo = base64_encode(file_get_contents($file['tmp_name']));
            $typePhoto = $file['type'];
        } else {
            $errors['photo'] = 'Seuls les formats JPEG, PNG et JPG sont acceptés';
        }
    }

    // Update profile if no errors
    if (empty($errors)) {
        try {
            $req = $con->prepare('
                UPDATE utilisateurs 
                SET login = :login, mdp = :mdp, email = :email, telephone = :telephone, 
                    photo = :photo, type = :type 
                WHERE matricule = :matricule
            ');
            $req->bindParam(':login', $login);
            $req->bindParam(':mdp', $mdp);
            $req->bindParam(':email', $email);
            $req->bindParam(':telephone', $telephone);
            $req->bindParam(':matricule', $matricule);
            $req->bindParam(':photo', $photo);
            $req->bindParam(':type', $typePhoto);
            $req->execute();

            // Update session user data
            $_SESSION['user'] = [
                'matricule' => $matricule,
                'login' => $login,
                'mdp' => $mdp,
                'email' => $email,
                'telephone' => $telephone,
                'nom_prenom' => $user['nom_prenom'],
                'role' => $user['role'],
                'photo' => $photo ?: $user['photo'],
                'type' => $typePhoto ?: $user['type']
            ];

            $successMessage = 'Félicitations ! Votre profil a été mis à jour avec succès';
        } catch (PDOException $e) {
            $errors['general'] = 'Erreur lors de la mise à jour : ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rouah | Profil</title>
<!-- Bootstrap CSS -->
    <?php include 'config/content.php'; ?>
    <!-- Material Icons -->
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://unpkg.com/ionicons@5.5.2/dist/css/ionicons.min.css" rel="stylesheet">
<style>
/* === Ton CSS original === */
body {
    background-color: #fff;
    font-family: Arial, sans-serif;
}
.container { padding: 20px; min-height: 100vh; display: flex; flex-direction: column; align-items: center; }
.container2 {
            padding: 16px; margin-bottom: -40px;
        }
.profile-image-container { position: relative; margin-top: 20px; text-align: center; }
.profile-image-wrapper { width: 200px; height: 200px; border-radius: 100px; overflow: hidden; border: 1px solid #0099cc; margin: 0 auto; }
.profile-image { width: 100%; height: 100%; object-fit: cover; }
.add-photo-button { position: absolute; bottom: 0; right: 30%; background-color: #41444B; width: 50px; height: 50px; border-radius: 25px; display: flex; align-items: center; justify-content: center; cursor: pointer; }
.add-photo-button i { color: #DFD8C8; font-size: 24px; }
.user-info-container { text-align: center; margin-top: 20px; padding: 0 20px; }
.user-name { font-size: 24px; font-weight: 600; color: #000; margin-bottom: 5px; }
.user-role { font-size: 16px; color: #000; }
.form-container { width: 100%; max-width: 400px; padding: 0 20px; margin-top: 30px; }
.input-group { margin-bottom: 20px; }
.input-label { font-size: 15px; color: #222; margin-bottom: 8px; display: block; }
.input { width: 100%; padding: 12px; border: 1px solid #bbb; border-radius: 8px; font-size: 16px; outline: none; }
.input.error { border-color: red; }
.error-text { color: red; font-size: 12px; margin-top: 4px; }
.submit-button { width: 100%; padding: 14px; background-color: #fa4447; border-radius: 8px; color: #fff; font-size: 16px; font-weight: bold; text-align: center; border: none; margin-top: 20px; cursor: pointer; }
.success-message { color: green; font-size: 14px; text-align: center; margin-bottom: 20px; }
.error-general { color: red; font-size: 14px; text-align: center; margin-bottom: 20px; }
</style>
</head>
<body>
<div class="container2">

<h2 class="fw-bold text-dark">Profil
    <a style="float:right;" class="btn btn-outline-secondary me-2" href="<?php echo rtrim((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER["PHP_SELF"]), '/'); ?>/app/menu">
        <i class="bi bi-arrow-left me-2"></i>Retour
    </a>
</h2><br>
</div>

<div class="container">

<?php if ($successMessage) { ?>
    <div class="success-message"><?php echo htmlspecialchars($successMessage); ?></div>
<?php } elseif (isset($errors['general'])) { ?>
    <div class="error-general"><?php echo htmlspecialchars($errors['general']); ?></div>
<?php } ?>

<!-- Profile Image Section -->
<div class="profile-image-container">
    <div class="profile-image-wrapper">
        <?php if (!empty($photo) && isset($_POST['photo']) && empty($errors)) { ?>
            <img src="data:<?php echo htmlspecialchars($typePhoto); ?>;base64,<?php echo htmlspecialchars($photo); ?>" class="profile-image" alt="Profile Image">
        <?php } elseif (!empty($user['photo']) && !empty($user['type'])) { ?>
            <img src="data:<?php echo htmlspecialchars($user['type']); ?>;base64,<?php echo htmlspecialchars($user['photo']); ?>" class="profile-image" alt="Profile Image">
        <?php } else { ?>
            <img src="assets/user.jpg" class="profile-image" alt="Default Profile Image">
        <?php } ?>
    </div>
    <form id="imageForm" enctype="multipart/form-data" style="display: none;">
        <input type="file" id="photoInput" name="photo" accept="image/jpeg,image/png,image/jpg" onchange="previewImage()">
    </form>
    <button class="add-photo-button" onclick="document.getElementById('photoInput').click()">
        <i class="ion-icon" name="add"></i>
    </button>
</div>

<!-- User Info Section -->
<div class="user-info-container">
    <div class="user-name"><?php echo htmlspecialchars($user['nom_prenom'] ?? ''); ?></div>
    <div class="user-role"><?php echo htmlspecialchars($user['role'] ?? ''); ?></div>
</div>

<!-- Form Section -->
<form method="POST" enctype="multipart/form-data" class="form-container">
    <div class="input-group">
        <label class="input-label">Nom d'utilisateur</label>
        <input type="text" name="login" class="input <?php echo isset($errors['login']) ? 'error' : ''; ?>" value="<?php echo htmlspecialchars($login); ?>">
        <?php if (isset($errors['login'])) { ?><div class="error-text"><?php echo htmlspecialchars($errors['login']); ?></div><?php } ?>
    </div>

    <div class="input-group">
        <label class="input-label">Mot de passe</label>
        <input type="password" name="mdp" class="input <?php echo isset($errors['mdp']) ? 'error' : ''; ?>" value="<?php echo htmlspecialchars($mdp); ?>">
        <?php if (isset($errors['mdp'])) { ?><div class="error-text"><?php echo htmlspecialchars($errors['mdp']); ?></div><?php } ?>
    </div>

    <div class="input-group">
        <label class="input-label">Email</label>
        <input type="email" name="email" class="input <?php echo isset($errors['email']) ? 'error' : ''; ?>" value="<?php echo htmlspecialchars($email); ?>">
        <?php if (isset($errors['email'])) { ?><div class="error-text"><?php echo htmlspecialchars($errors['email']); ?></div><?php } ?>
    </div>

    <div class="input-group">
        <label class="input-label">Téléphone</label>
        <input type="tel" name="telephone" class="input <?php echo isset($errors['telephone']) ? 'error' : ''; ?>" value="<?php echo htmlspecialchars($telephone); ?>" inputmode="numeric" oninput="this.value=this.value.replace(/[^0-9]/g,'')">
        <?php if (isset($errors['telephone'])) { ?><div class="error-text"><?php echo htmlspecialchars($errors['telephone']); ?></div><?php } ?>
    </div>

    <button type="submit" class="submit-button">Modifier</button>
</form>

</div>

<script>
function previewImage() {
    const input = document.getElementById('photoInput');
    const image = document.querySelector('.profile-image');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            image.src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
</body>
</html>
