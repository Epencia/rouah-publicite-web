<?php
date_default_timezone_set('UTC');
require 'database/database.php';
////session_start();

// Initialize variables
$errors = [];
$nom_prenom = '';
$telephone = '';
$username = '';
$password = '';
$success = false;
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom_prenom = isset($_POST['nom_prenom']) ? trim($_POST['nom_prenom']) : '';
    $telephone = isset($_POST['telephone']) ? trim($_POST['telephone']) : '';
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    // Server-side validation
    if (!$nom_prenom) {
        $errors['nom_prenom'] = 'Le champ Nom et Prénoms est obligatoire';
    }
    if (!$telephone) {
        $errors['telephone'] = 'Le champ Téléphone est obligatoire';
    } elseif (!preg_match('/^\d{10}$/', $telephone)) {
        $errors['telephone'] = 'Le numéro de téléphone doit contenir 10 chiffres';
    }
    if (!$username) {
        $errors['username'] = "Le champ Nom d'utilisateur est obligatoire";
    } elseif (!preg_match('/^[a-zA-Z0-9]{4,}$/', $username)) {
        $errors['username'] = "L'utilisateur doit contenir au moins 4 lettres et/ou chiffres";
    }
    if (!$password) {
        $errors['password'] = 'Le champ Mot de passe est obligatoire';
    } elseif (!preg_match('/^\d{6}$/', $password)) {
        $errors['password'] = 'Le mot de passe doit contenir exactement 6 chiffres';
    }

    // Proceed with registration if no validation errors
    if (empty($errors)) {
        try {
            // Check for existing phone number
            $req = $con->prepare('SELECT * FROM utilisateurs WHERE telephone = :telephone');
            $req->bindValue(':telephone', '225' . $telephone, PDO::PARAM_STR);
            $req->execute();
            $existingUser = $req->fetchAll();
            if (!empty($existingUser)) {
                $errors['telephone'] = 'Vous êtes déjà inscrit avec ce numéro de téléphone. Contactez le superviseur au +225 0709107849 ou par email à info@rouah.net';
            } else {
                // Generate matricule
                $req = $con->prepare('SELECT MAX(id) AS nbre FROM utilisateurs WHERE utilisateur_id REGEXP "^[0-9]+$"');
                $req->execute();
                $nombre = $req->fetch(PDO::FETCH_ASSOC);
                $maxId = isset($nombre['nbre']) && is_numeric($nombre['nbre']) ? (int)$nombre['nbre'] : 0;
                $matricule = ($maxId >= 100000) ? $maxId + 1 : 100000 + $maxId + 1;

                // Prepare user data
                $utilisateur_id = $matricule;
                $telephone = '225' . $telephone;
                $date_saisie = date('Y-m-d');
                $email = '';
                $solde = '0';
                $photo = '';
                $type = '';
                $etat = 'Actif';
                $role = 'Beneficiaire';

                // Insert user
                $req = $con->prepare('
                    INSERT INTO utilisateurs
                    (utilisateur_id, matricule, nom_prenom, login, mdp, telephone, email, solde, role, date_saisie, photo, type, etat)
                    VALUES
                    (:id, :matricule, :nom_prenom, :login, :mdp, :telephone, :email, :solde, :role, :date_saisie, :photo, :type, :etat)
                ');
                $req->bindParam(':id', $utilisateur_id, PDO::PARAM_INT);
                $req->bindParam(':matricule', $matricule, PDO::PARAM_STR);
                $req->bindParam(':nom_prenom', $nom_prenom, PDO::PARAM_STR);
                $req->bindParam(':login', $username, PDO::PARAM_STR);
                $req->bindParam(':mdp', $password, PDO::PARAM_STR);
                $req->bindParam(':telephone', $telephone, PDO::PARAM_STR);
                $req->bindParam(':email', $email, PDO::PARAM_STR);
                $req->bindParam(':solde', $solde, PDO::PARAM_STR);
                $req->bindParam(':role', $role, PDO::PARAM_STR);
                $req->bindParam(':date_saisie', $date_saisie, PDO::PARAM_STR);
                $req->bindParam(':photo', $photo, PDO::PARAM_STR);
                $req->bindParam(':type', $type, PDO::PARAM_STR);
                $req->bindParam(':etat', $etat, PDO::PARAM_STR);

                if ($req->execute()) {
                    // Store matricule in session
                    $_SESSION['matricule'] = $matricule;
                    $success = true;
                    $message = "Félicitations ! Votre compte a été créé avec succès. Votre matricule est : $matricule";
                } else {
                    $errors['general'] = 'Échec de la création de votre compte. Veuillez réessayer ou contacter notre équipe au +225 0709107849 ou info@adores.tech';
                }
            }
        } catch (PDOException $e) {
            $errors['general'] = 'Une erreur technique est survenue : ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | Inscription</title>
    <!-- Bootstrap CSS -->
    <?php include 'config/content.php'; ?>
    <!-- Material Icons (via Google Fonts) -->
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        body {
            background-color: #fff;
            font-family: Arial, sans-serif;
        }
        .container {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 24px;
        }
        .title {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 20px;
            text-align: center;
        }
        .logo {
            width: 150px;
            height: 125px;
            border-radius: 10px;
            border: 1px solid #ccc;
            margin-bottom: 20px;
        }
        .message {
            font-size: 16px;
            color: #403b3b;
            text-align: center;
            font-weight: bold;
            margin-bottom: 20px;
        }
        .input-container {
            width: 100%;
            max-width: 400px;
            margin-bottom: 15px;
            position: relative;
        }
        .label {
            position: absolute;
            left: 12px;
            top: -8px;
            background-color: #fff;
            padding: 0 4px;
            font-size: 12px;
            color: #555;
            z-index: 1;
        }
        .label.error {
            color: red;
        }
        .input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 16px;
            outline: none;
        }
        .input.error {
            border-color: red;
        }
        .error-text {
            color: red;
            font-size: 12px;
            margin-top: 4px;
        }
        .mdp-icon-container {
            position: absolute;
            right: 12px;
            top: 12px;
            cursor: pointer;
        }
        .btn {
            width: 100%;
            max-width: 400px;
            padding: 14px;
            background-color: #fa4447;
            border-radius: 8px;
            color: #fff;
            font-weight: bold;
            text-align: center;
            border: none;
            margin-bottom: 20px;
            cursor: pointer;
        }
        .btn:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }
        .link {
            color: #403b3b;
            font-weight: bold;
            text-align: center;
            margin-bottom: 15px;
            text-decoration: none;
            display: block;
        }
        .loading-container {
            display: flex;
            justify-content: center;
            margin-bottom: 20px;
        }
        .error-general, .success-message {
            font-size: 14px;
            text-align: center;
            margin-bottom: 20px;
        }
        .error-general {
            color: red;
        }
        .success-message {
            color: green;
        }
    </style>
</head>
<body>
    <div class="container">

    

        <h1 class="title">Rouah</h1>
        <img src="../assets/logo.png" class="logo" alt="Logo">
        <div class="message">Espace d'inscription</div>

        <?php if ($success) { ?>
            <div class="success-message"><?php echo htmlspecialchars($message); ?></div>
        <?php } elseif (isset($errors['general'])) { ?>
            <div class="error-general"><?php echo htmlspecialchars($errors['general']); ?></div>
        <?php } ?>

        <form method="POST" action="inscription.php" style="width: 100%; max-width: 400px;">
            <!-- Name Field -->
            <div class="input-container">
                <label class="label <?php echo isset($errors['nom_prenom']) ? 'error' : ''; ?>">Nom & Prénoms</label>
                <input
                    type="text"
                    name="nom_prenom"
                    class="input <?php echo isset($errors['nom_prenom']) ? 'error' : ''; ?>"
                    value="<?php echo htmlspecialchars($nom_prenom); ?>"
                    autocapitalize="words"
                >
                <?php if (isset($errors['nom_prenom'])) { ?>
                    <div class="error-text"><?php echo htmlspecialchars($errors['nom_prenom']); ?></div>
                <?php } ?>
            </div>

            <!-- Phone Field -->
            <div class="input-container">
                <label class="label <?php echo isset($errors['telephone']) ? 'error' : ''; ?>">Téléphone</label>
                <input
                    type="tel"
                    name="telephone"
                    class="input <?php echo isset($errors['telephone']) ? 'error' : ''; ?>"
                    value="<?php echo htmlspecialchars($telephone); ?>"
                    maxlength="10"
                    inputmode="numeric"
                    oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10)"
                >
                <?php if (isset($errors['telephone'])) { ?>
                    <div class="error-text"><?php echo htmlspecialchars($errors['telephone']); ?></div>
                <?php } ?>
            </div>

            <!-- Username Field -->
            <div class="input-container">
                <label class="label <?php echo isset($errors['username']) ? 'error' : ''; ?>">Utilisateur</label>
                <input
                    type="text"
                    name="username"
                    class="input <?php echo isset($errors['username']) ? 'error' : ''; ?>"
                    value="<?php echo htmlspecialchars($username); ?>"
                    autocapitalize="none"
                    oninput="this.value = this.value.replace(/\s/g, '')"
                >
                <?php if (isset($errors['username'])) { ?>
                    <div class="error-text"><?php echo htmlspecialchars($errors['username']); ?></div>
                <?php } ?>
            </div>

            <!-- Password Field -->
            <div class="input-container">
                <label class="label <?php echo isset($errors['password']) ? 'error' : ''; ?>">Mot de passe</label>
                <input
                    type="password"
                    name="password"
                    id="passwordInput"
                    class="input <?php echo isset($errors['password']) ? 'error' : ''; ?>"
                    value="<?php echo htmlspecialchars($password); ?>"
                    maxlength="6"
                    inputmode="numeric"
                    oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6)"
                >
                <span class="mdp-icon-container" onclick="togglePassword()">
                    <span class="material-icons" id="passwordIcon">visibility_off</span>
                </span>
                <?php if (isset($errors['password'])) { ?>
                    <div class="error-text"><?php echo htmlspecialchars($errors['password']); ?></div>
                <?php } ?>
            </div>

            <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors) && !$success) { ?>
                <div class="loading-container">
                    <div class="spinner-border text-danger" role="status">
                        <span class="visually-hidden">Chargement...</span>
                    </div>
                </div>
            <?php } ?>

            <button type="submit" class="btn" <?php echo $_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors) ? 'disabled' : ''; ?>>S'inscrire</button>
        </form>

        <a href="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/app/connexion" class="link">Se connecter ?</a>
        <a href="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/app/bienvenue" class="link">Retour</a>
    </div>

    <!-- Bootstrap JS and Popper.js -->
    
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('passwordInput');
            const passwordIcon = document.getElementById('passwordIcon');
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                passwordIcon.textContent = 'visibility';
            } else {
                passwordInput.type = 'password';
                passwordIcon.textContent = 'visibility_off';
            }
        }
    </script>
</body>
</html>