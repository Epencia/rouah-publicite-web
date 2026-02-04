<?php
// Initialize variables
$user = isset($_SESSION['utilisateur_id']) ? $_SESSION['utilisateur_id'] : null;
$matricule = $user['matricule'] ?? null;
$otp = '';

// Generate OTP from matricule
$otp = str_pad($matricule, 6, '0', STR_PAD_LEFT);
$otp = substr($otp, 0, 6); // Ensure exactly 6 digits
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | Code Marchand</title>
    <!-- Bootstrap CSS -->
    <?php include 'config/content.php'; ?>
    <style>
        body {
            background-color: #f5f5f5;
            font-family: Arial, sans-serif;
        }
        .container {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .title {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 40px;
            color: #333;
            text-align: center;
        }
        .otp-container {
            display: flex;
            justify-content: space-between;
            width: 85%;
            max-width: 360px;
            margin-bottom: 40px;
        }
        .otp-box {
            width: 50px;
            height: 60px;
            border-radius: 10px;
            background-color: #fff;
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
            border: 1px solid #fa4447;
        }
        .otp-box-text {
            font-size: 24px;
            font-weight: bold;
            color: #fa4447;
        }
        .note {
            font-size: 16px;
            color: #666;
            text-align: center;
            max-width: 80%;
            line-height: 24px;
        }
    </style>
</head>
<body>
    <div class="container">

         <h2 class="fw-bold text-dark">
                        <a style="float:right;" class="btn btn-outline-secondary me-2" href="<?php echo rtrim((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER["PHP_SELF"]), '/'); ?>/app/dashboard">
                            <i class="bi bi-arrow-left me-2"></i>Retour
                        </a>
                    </h2><br>

        <div class="title">Votre code marchand</div>
        
        <div class="otp-container">
            <?php
            // Render OTP boxes
            $otpArray = str_split($otp);
            foreach ($otpArray as $digit) {
                echo '<div class="otp-box"><span class="otp-box-text">' . htmlspecialchars($digit) . '</span></div>';
            }
            ?>
        </div>
        
        <div class="note">Veuillez le communiquer pour votre identification</div>
    </div>

    <!-- Bootstrap JS and Popper.js -->
    
</body>
</html>