<?php
date_default_timezone_set('UTC');
require 'database/database.php';
//session_start();

// Initialize variables
$errors = [];
$login = '';
$mdp = '';
$isSubmitting = false;
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = isset($_POST['login']) ? trim($_POST['login']) : '';
    $mdp = isset($_POST['mdp']) ? trim($_POST['mdp']) : '';
    $isSubmitting = true;

    // Client-side validation
    if (!$login) {
        $errors['login'] = 'Le champ Utilisateur est obligatoire';
    }
    if (!$mdp) {
        $errors['mdp'] = 'Le champ Mot de passe est obligatoire';
    }

    // Server-side authentication if no validation errors
    if (empty($errors)) {
        try {
            $req = $con->prepare('SELECT * FROM utilisateurs 
                WHERE (login = :login OR telephone = :login OR matricule = :login) AND mdp = :mdp AND etat = "Actif" AND role!="Beneficiaire"');
            $req->bindParam(':login', $login);
            $req->bindParam(':mdp', $mdp);
            $req->execute();
            $user = $req->fetchAll();

            if (!empty($user)) {
                // Store user data in session
            $_SESSION['utilisateur_id'] = $user[0]['utilisateur_id'];
            $_SESSION['login'] = $user[0]['login'];
            $_SESSION['nom_prenom'] = $user[0]['nom_prenom'];
            $_SESSION['email'] = $user[0]['email'];
            $_SESSION['mdp'] = $user[0]['mdp'];
            $_SESSION['telephone'] = $user[0]['telephone'];
            $_SESSION['matricule'] = $user[0]['matricule'];
            $_SESSION['role'] = $user[0]['role'];
            $_SESSION['date_saisie'] = $user[0]['date_saisie'];
            $_SESSION['photo'] = $user[0]['photo'];
            $_SESSION['type'] = $user[0]['type'];
            $_SESSION['etat'] = $user[0]['etat'];
            $_SESSION['solde'] = $user[0]['solde'];

            // --- Enregistrement dans la table `visiteurs` ---
                $reference = $user[0]['utilisateur_id']; // Priorité à utilisateur_id
                if (!empty($user[0]['matricule'])) {
                    $reference = $user[0]['matricule']; // Sinon, matricule
                }

                $stmt = $con->prepare('
                    INSERT INTO visiteurs 
                    (date_connexion, heure_connexion, reference, etat_connexion) 
                    VALUES (CURDATE(), CURTIME(), ?, "En ligne")
                ');
                $stmt->execute([$reference]);

                $success = true;
                // Redirect to dashboard (replace with actual dashboard page)
                if($user[0]['role']=='Partenaire')
                {
                  ?>
                <script type='text/javascript'>document.location.replace('<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/registre/console');</script> 
                <?php 
                }else{
                   ?>
                <script type='text/javascript'>document.location.replace('<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/utilisateur/dashboard');</script> 
                <?php  
                }
                     

            } else {
                $errors['general'] = 'Nom d\'utilisateur ou mot de passe incorrect';
            }
        } catch (PDOException $e) {
            $errors['general'] = 'Erreur de connexion : ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | Connexion</title>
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
        .error-general {
            color: red;
            font-size: 14px;
            text-align: center;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="title">Rouah</h1>
        <img src="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/assets/logo.png" class="logo" alt="Logo">
        <div class="message">Espace de connexion</div>

        <?php if (isset($errors['general'])) { ?>
            <div class="error-general"><?php echo htmlspecialchars($errors['general']); ?></div>
        <?php } ?>

        <form method="POST" action="" style="width: 100%; max-width: 400px;">
            <!-- Username Field -->
            <div class="input-container">
                <label class="label <?php echo isset($errors['login']) ? 'error' : ''; ?>">Utilisateur</label>
                <input
                    type="text"
                    name="login"
                    class="input <?php echo isset($errors['login']) ? 'error' : ''; ?>"
                    value="<?php echo htmlspecialchars($login); ?>"
                    autocomplete="username"
                >
                <?php if (isset($errors['login'])) { ?>
                    <div class="error-text"><?php echo htmlspecialchars($errors['login']); ?></div>
                <?php } ?>
            </div>

            <!-- Password Field -->
            <div class="input-container">
                <label class="label <?php echo isset($errors['mdp']) ? 'error' : ''; ?>">Mot de passe</label>
                <input
                    type="password"
                    name="mdp"
                    id="mdpInput"
                    class="input <?php echo isset($errors['mdp']) ? 'error' : ''; ?>"
                    autocomplete="current-password"
                >
                <span class="mdp-icon-container" onclick="togglePassword()">
                    <span class="material-icons" id="mdpIcon">visibility_off</span>
                </span>
                <?php if (isset($errors['mdp'])) { ?>
                    <div class="error-text"><?php echo htmlspecialchars($errors['mdp']); ?></div>
                <?php } ?>
            </div>

            <?php if ($isSubmitting) { ?>
                <div class="loading-container">
                    <div class="spinner-border text-danger" role="status">
                        <span class="visually-hidden">Chargement...</span>
                    </div>
                </div>
            <?php } ?>

            <button type="submit" class="btn" <?php echo $isSubmitting ? 'disabled' : ''; ?>>Se connecter</button>
        </form>

        <a href="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/app/MotPasseOublie" class="link">Mot de passe oublié ?</a>
        <a href="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/app/bienvenue" class="link">Retour</a>
    </div>

    <!-- Bootstrap JS and Popper.js -->
    
    <script>
        function togglePassword() {
            const mdpInput = document.getElementById('mdpInput');
            const mdpIcon = document.getElementById('mdpIcon');
            if (mdpInput.type === 'password') {
                mdpInput.type = 'text';
                mdpIcon.textContent = 'visibility';
            } else {
                mdpInput.type = 'password';
                mdpIcon.textContent = 'visibility_off';
            }
        }
    </script>
</body>
</html>