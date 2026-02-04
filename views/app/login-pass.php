<?php
date_default_timezone_set('UTC');
require 'database/database.php';
//session_start();

// Initialize variables
$errors = [];
$pin = ['', '', '', '', '', ''];
$isSubmitting = false;
$success = false;

// Check for matricule in session
$matricule = isset($_SESSION['matricule']) ? $_SESSION['matricule'] : null;
if (!$matricule) {
    header('Location: login-user.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isSubmitting = true;
    $pin = [
        isset($_POST['pin0']) ? trim($_POST['pin0']) : '',
        isset($_POST['pin1']) ? trim($_POST['pin1']) : '',
        isset($_POST['pin2']) ? trim($_POST['pin2']) : '',
        isset($_POST['pin3']) ? trim($_POST['pin3']) : '',
        isset($_POST['pin4']) ? trim($_POST['pin4']) : '',
        isset($_POST['pin5']) ? trim($_POST['pin5']) : ''
    ];

    // Validate PIN
    if (in_array('', $pin)) {
        $errors['pin'] = 'Veuillez entrer un code à 6 chiffres';
    } else {
        try {
            $enteredPin = implode('', $pin);
            $req = $con->prepare('
                SELECT utilisateur_id, email, telephone, nom_prenom, login, mdp, matricule, etat, role, solde, type, date_saisie, TO_BASE64(photo) AS photo64 
                FROM utilisateurs 
                WHERE (login = :login OR telephone = :login OR matricule = :login) AND mdp = :mdp AND etat = "Actif"
            ');
            $req->bindParam(':login', $matricule);
            $req->bindParam(':mdp', $enteredPin);
            $req->execute();
            $user = $req->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                $_SESSION['user'] = $user;
                $_SESSION['matricule'] = $user['matricule'];
                $success = true;
                header('Location: dashboard.php');
                exit;
            } else {
                $errors['pin'] = 'Mot de passe incorrect';
            }
        } catch (PDOException $e) {
            $errors['pin'] = 'Erreur de connexion : ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion par Code PIN</title>
    <!-- Bootstrap CSS -->
    <?php include 'config/content.php'; ?>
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
            padding: 20px;
        }
        .logo {
            width: 160px;
            height: 135px;
            border-radius: 70px;
            margin-bottom: 20px;
        }
        .title {
            font-size: 22px;
            font-weight: 600;
            color: #034455;
            text-align: center;
            margin-bottom: 4px;
        }
        .subtitle {
            font-size: 16px;
            color: #034455;
            text-align: center;
            margin-bottom: 30px;
        }
        .pin-row {
            display: flex;
            justify-content: center;
            margin-bottom: 40px;
        }
        .char-box {
            width: 45px;
            height: 55px;
            border-radius: 10px;
            background-color: #fff;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 5px;
            border: 1px solid #034455;
            text-align: center;
            font-size: 28px;
            font-weight: 600;
            color: #034455;
        }
        .char-box.filled {
            background-color: #E9F2F6;
        }
        .char-box.error {
            border-color: #EF4444;
            background-color: #FEE2E2;
        }
        .char-box.active {
            border-width: 2px;
            border-color: #034455;
        }
        .keyboard {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            padding: 0 5%;
            margin-top: 20px;
        }
        .key {
            width: 65px;
            height: 65px;
            border-radius: 32px;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 8px;
            background-color: #fff;
            border: 1px solid #034455;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            cursor: pointer;
            font-size: 22px;
            font-weight: 600;
            color: #034455;
        }
        .key.delete {
            background-color: #FEE2E2;
            color: #EF4444;
        }
        .key.disabled {
            background-color: #E5E7EB;
            opacity: 0.6;
            cursor: not-allowed;
        }
        .loading-overlay {
            position: absolute;
            top: 40%;
            left: 0;
            right: 0;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            z-index: 10;
        }
        .loading-text {
            margin-top: 10px;
            font-size: 16px;
            font-weight: 500;
            color: #034455;
        }
        .forgot-code {
            font-size: 16px;
            font-weight: 500;
            color: #034455;
            text-align: center;
            text-decoration: none;
            margin-bottom: 30px;
        }
        .error-text {
            color: #EF4444;
            font-size: 14px;
            text-align: center;
            margin-bottom: 20px;
        }
        .shake {
            animation: shake 0.5s;
        }
        @keyframes shake {
            0% { transform: translateX(0); }
            20% { transform: translateX(-10px); }
            40% { transform: translateX(10px); }
            60% { transform: translateX(-10px); }
            80% { transform: translateX(10px); }
            100% { transform: translateX(0); }
        }
        @media (max-width: 375px) {
            .logo { width: 150px; height: 125px; border-radius: 65px; }
            .title { font-size: 20px; }
            .subtitle { font-size: 14px; }
            .char-box { width: 40px; height: 50px; font-size: 24px; }
            .key { width: 55px; height: 55px; border-radius: 27.5px; font-size: 20px; }
            .forgot-code { font-size: 14px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <img src="../assets/logo.png" class="logo" alt="Logo">
        <h1 class="title">Entrez votre mot de passe</h1>
        <div class="subtitle">Saisissez votre code à 6 chiffres</div>

        <?php if (isset($errors['pin'])) { ?>
            <div class="error-text"><?php echo htmlspecialchars($errors['pin']); ?></div>
        <?php } ?>

        <form id="pinForm" method="POST" action="">
            <div class="pin-row" id="pinRow">
                <?php for ($i = 0; $i < 6; $i++) { ?>
                    <input
                        type="text"
                        name="pin<?php echo $i; ?>"
                        class="char-box"
                        maxlength="1"
                        inputmode="numeric"
                        value="<?php echo htmlspecialchars($pin[$i]); ?>"
                        readonly
                    >
                <?php } ?>
            </div>
        </form>

        <?php if ($isSubmitting) { ?>
            <div class="loading-overlay">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Chargement...</span>
                </div>
                <div class="loading-text">Validation en cours...</div>
            </div>
        <?php } ?>

        <div class="keyboard">
            <?php
            $keys = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '?', '0', 'delete'];
            foreach ($keys as $key) {
                $isDelete = $key === 'delete';
                $isDisabled = $key === '?' || $isSubmitting ? 'disabled' : '';
                ?>
                <button
                    type="button"
                    class="key <?php echo $isDelete ? 'delete' : ''; ?> <?php echo $isDisabled; ?>"
                    onclick="handleKeyPress('<?php echo $key; ?>')"
                    <?php echo $isDisabled; ?>
                >
                    <?php echo $isDelete ? '⌫' : htmlspecialchars($key); ?>
                </button>
            <?php } ?>
        </div>

        <a href="bienvenue.php" class="forgot-code">Accueil</a>
    </div>

    <!-- Bootstrap JS and Popper.js -->
    
    <script>
        let pin = ['', '', '', '', '', ''];
        let activeIndex = 0;
        let isSubmitting = false;

        function handleKeyPress(key) {
            if (isSubmitting) return;

            const pinInputs = document.querySelectorAll('.char-box');
            const pinRow = document.getElementById('pinRow');

            if (key === 'delete') {
                if (activeIndex > 0 || pin[0] !== '') {
                    const indexToClear = activeIndex > 0 && pin[activeIndex] === '' ? activeIndex - 1 : activeIndex;
                    pin[indexToClear] = '';
                    pinInputs[indexToClear].value = '';
                    pinInputs[indexToClear].classList.remove('filled', 'error');
                    activeIndex = indexToClear;
                    pinInputs[activeIndex].classList.add('active');
                    if (indexToClear < 5) pinInputs[indexToClear + 1].classList.remove('active');
                    <?php if (isset($errors['pin'])) { ?> pinRow.classList.remove('shake'); <?php } ?>
                }
            } else if (/[0-9]/.test(key) && activeIndex < 6) {
                pin[activeIndex] = key;
                pinInputs[activeIndex].value = key;
                pinInputs[activeIndex].classList.add('filled');
                pinInputs[activeIndex].classList.remove('error');
                if (activeIndex < 5) {
                    pinInputs[activeIndex].classList.remove('active');
                    activeIndex++;
                    pinInputs[activeIndex].classList.add('active');
                }
                <?php if (isset($errors['pin'])) { ?> pinRow.classList.remove('shake'); <?php } ?>

                // Auto-submit when all digits are filled
                if (pin.every(digit => digit !== '')) {
                    isSubmitting = true;
                    document.querySelectorAll('.key').forEach(key => key.classList.add('disabled'));
                    document.getElementById('pinForm').submit();
                }
            }
        }

        // Initialize active input
        document.querySelectorAll('.char-box')[0].classList.add('active');

        // Apply shake animation on error
        <?php if (isset($errors['pin'])) { ?>
            const pinRow = document.getElementById('pinRow');
            pinRow.classList.add('shake');
            document.querySelectorAll('.char-box').forEach(input => {
                if (input.value) input.classList.add('filled', 'error');
            });
        <?php } ?>
    </script>
</body>
</html>