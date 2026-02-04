<?php
require 'database/database.php'; // Assure-toi que $con est une instance PDO

require "libraries/PHPMailer-master/src/PHPMailer.php";
require "libraries/PHPMailer-master/src/Exception.php";
require "libraries/PHPMailer-master/src/SMTP.php";
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$success = $error = '';
$clients = [];

// Configuration SMTP
$mailConfig = [
    'host' => 'smtp.gmail.com',
    'username' => 'habibtoure2022@gmail.com',
    'password' => 'hnkh nxed gvkj occn',
    'port' => 587,
    'from_email' => 'habibtoure2022@gmail.com',
    'from_name' => 'Rouah'
];

// Récupérer les clients avec email
try {
    $stmt = $con->query("SELECT * FROM utilisateurs WHERE email IS NOT NULL AND email != '' ORDER BY nom_prenom");
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Erreur DB : " . $e->getMessage();
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    $selected_clients = $_POST['clients'] ?? [];
    $manual_emails = trim($_POST['manual_emails'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($selected_clients) && empty($manual_emails)) {
        $error = "Veuillez sélectionner au moins un utilisateur ou saisir un email.";
    } elseif (empty($subject) || empty($message)) {
        $error = "Sujet et message sont obligatoires.";
    } else {
        // Récupérer les emails des clients sélectionnés
        $emails = [];
        if (!empty($selected_clients)) {
            $placeholders = str_repeat('?,', count($selected_clients) - 1) . '?';
            $stmt = $con->prepare("SELECT * FROM utilisateurs WHERE utilisateur_id IN ($placeholders)");
            $stmt->execute($selected_clients);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $c) {
                if (filter_var($c['email'], FILTER_VALIDATE_EMAIL)) {
                    $emails[$c['email']] = $c['nom_prenom'];
                }
            }
        }

        // Ajouter les emails manuels
        if (!empty($manual_emails)) {
            $manual_list = preg_split('/[;,]/', $manual_emails);
            foreach ($manual_list as $email) {
                $email = trim($email);
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $emails[$email] = explode('@', $email)[0]; // nom par défaut
                }
            }
        }

        if (empty($emails)) {
            $error = "Aucun email valide trouvé.";
        } else {
            // Envoi groupé
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = $mailConfig['host'];
                $mail->SMTPAuth = true;
                $mail->Username = $mailConfig['username'];
                $mail->Password = $mailConfig['password'];
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = $mailConfig['port'];

                $mail->setFrom($mailConfig['from_email'], $mailConfig['from_name']);
                $mail->isHTML(true);
                $mail->Subject = $subject;
                $mail->Body = nl2br(htmlspecialchars($message));
                $mail->AltBody = $message;

                foreach ($emails as $email => $name) {
                    $mail->addAddress($email, $name);
                }

                $mail->send();

                // Audit
                $details = "Envoi à " . count($emails) . " destinataire(s): " . implode(', ', array_keys($emails));
                $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?,?,?,?,?,?)')
                    ->execute([$_SESSION['utilisateur_id'], 'Envoi email', 'Email', $details, date('Y-m-d H:i:s'), 'Succès']);

                $success = "Email envoyé à " . count($emails) . " destinataire(s) !";
            } catch (Exception $e) {
                $error = "Erreur envoi : " . $mail->ErrorInfo;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rouah | Envoyer un Email</title>
    <?php include 'config/content.php'; ?>
    <style>
        :root {
            --light-bg: #f5f5f5; --light-border: #e0e0e0; --light-blue: #0366d6; --light-green: #28a745;
            --light-red: #dc3545; --light-orange: #fd7e14; --light-purple: #6f42c1; --light-teal: #20c997;
            --light-text: #24292e; --light-hover: #f6f8fa; --light-card-bg: #ffffff;
        }
        .github-main { margin-left: 280px; background: var(--light-bg); min-height: 100vh; }
        .github-content { padding: 24px; margin-top: 70px; overflow-y: auto; height: calc(100vh - 70px); }
        .github-header { padding-bottom: 16px; border-bottom: 1px solid var(--light-border); margin-bottom: 24px; }
        .github-card { background: var(--light-card-bg); border: 1px solid var(--light-border); border-radius: 8px; padding: 20px; }
        .github-btn { background: var(--light-green); color: #fff; border-radius: 6px; padding: 8px 16px; font-weight: 500; }
        .github-btn:hover { background: #2ea043; }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 11px; }
        .badge-success { background: var(--light-green); color: #fff; }
        .badge-danger { background: var(--light-red); color: #fff; }
        .form-control, .form-select { border-radius: 6px; }
        .select2-container--default .select2-selection--multiple { border: 1px solid var(--light-border); border-radius: 6px; }
        @media (max-width: 991px) { .github-main { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Envoyer un Email</h4>

            </div>

            <?php if ($success): ?>
                <div class="alert alert-success d-flex align-items-center">
                    <i class="bi bi-check-circle-fill me-2"></i> <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <div class="github-card">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Clients (sélection multiple)</label>
                            <select class="form-select select2" name="clients[]" multiple id="clients">
                                <?php foreach ($clients as $c): ?>
                                    <option value="<?= $c['utilisateur_id'] ?>">
                                        <?= htmlspecialchars($c['nom_prenom'] . ' - ' . $c['email']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Ctrl + Clic pour sélectionner plusieurs</div>
                        </div>

                        <div class="col-12">
                            <label class="form-label">OU saisissez des emails (séparés par , ou ;)</label>
                            <input type="text" class="form-control" name="manual_emails" placeholder="ex: client@exemple.com, autre@domaine.fr" value="<?= htmlspecialchars($_POST['manual_emails'] ?? '') ?>">
                            <div class="form-text">Laissez vide si vous utilisez la liste ci-dessus</div>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Sujet</label>
                            <input type="text" class="form-control" name="subject" placeholder="Sujet de l'email" value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Message</label>
                            <textarea class="form-control" name="message" rows="6" placeholder="Votre message..." required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                        </div>

                        <div class="col-12 text-center">
                            <button type="submit" class="btn github-btn">
                                Envoyer l'Email
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function() {
            $('.select2').select2({
                placeholder: "Rechercher un utilisateur...",
                allowClear: true
            });
        });
    </script>
</body>
</html>