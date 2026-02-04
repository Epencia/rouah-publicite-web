<?php
require 'database/database.php'; // $con = PDO

ob_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

$success = $error = '';
$clients = [];

// Récupérer les clients avec téléphone
try {
    $stmt = $con->query("SELECT * FROM utilisateurs WHERE telephone IS NOT NULL AND telephone != '' ORDER BY nom_prenom");
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Erreur DB : " . $e->getMessage();
}

// Configuration LeTexto
$letexto_token = '4d0b531c78f47cb14d63975e7c9af75b';
$prodUrl = 'https://apis.letexto.com/v1/campaigns/sms';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    $selected_clients = $_POST['clients'] ?? [];
    $manual_numbers = trim($_POST['manual_numbers'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($selected_clients) && empty($manual_numbers)) {
        $error = "Veuillez sélectionner au moins un utilisateur ou saisir un numéro.";
    } elseif (empty($message)) {
        $error = "Le message est obligatoire.";
    } elseif (strlen($message) > 160) {
        $error = "Le message ne doit pas dépasser 160 caractères.";
    } else {
        $contacts = [];

        // --- 1. Clients sélectionnés ---
        if (!empty($selected_clients)) {
            $placeholders = str_repeat('?,', count($selected_clients) - 1) . '?';
            $stmt = $con->prepare("SELECT * FROM utilisateurs WHERE utilisateur_id IN ($placeholders)");
            $stmt->execute($selected_clients);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $c) {
                $tel = normalizePhone($c['telephone']);
                if ($tel) {
                    $nom = trim($c['nom_prenom']);
                    $contacts[] = ['numero' => $tel, 'nom' => substr($nom, 0, 50)];
                }
            }
        }

        // --- 2. Numéros manuels ---
        if (!empty($manual_numbers)) {
            $numbers = preg_split('/[,\s;]+/', $manual_numbers);
            foreach ($numbers as $num) {
                $num = trim($num);
                if ($num === '') continue;
                $tel = normalizePhone($num);
                if ($tel) {
                    $contacts[] = ['numero' => $tel, 'nom' => 'Client manuel'];
                } else {
                    $error = "Numéro invalide ignoré : $num";
                }
            }
        }

        if (empty($contacts)) {
            $error = "Aucun numéro valide trouvé.";
        } else {
            // --- Envoi via LeTexto ---
            $body = json_encode([
                "label" => "SMS ROUAH",
                "sender" => "Rouah",
                "contacts" => $contacts,
                "content" => substr($message, 0, 160)
            ], JSON_UNESCAPED_UNICODE);

            $headers = [
                'Authorization: Bearer ' . $letexto_token,
                'Content-Type: application/json',
                'Accept: application/json',
                'User-Agent: Rouah-SMS-Client/1.0'
            ];

            $ch = curl_init($prodUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_TIMEOUT => 45,
                CURLOPT_VERBOSE => true,
                CURLOPT_STDERR => fopen('php://temp', 'w+')
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($curlError) {
                $error = "Erreur cURL : $curlError";
            } else {
                $data = json_decode($response, true);
                if ($httpCode >= 200 && $httpCode < 300) {
                    $sent = count($contacts);
                    $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?,?,?,?,?,?)')
                        ->execute([$_SESSION['utilisateur_id'], 'Envoi SMS', 'SMS', "SMS à $sent contact(s)", date('Y-m-d H:i:s'), 'Succès']);
                    $success = "SMS envoyé à $sent destinataire(s) !";
                } else {
                    $msg = $data['message'] ?? $response;
                    $error = "Erreur API ($httpCode) : $msg";
                }
            }
        }
    }
}

// Fonction de normalisation du numéro
function normalizePhone($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    $len = strlen($phone);

    if ($len == 10 && $phone[0] === '0') {
        return '225' . substr($phone, 1);
    } elseif ($len == 8) {
        return '225' . str_pad($phone, 10, '0', STR_PAD_LEFT);
    } elseif ($len == 11 && substr($phone, 0, 3) === '225') {
        return '225' . str_pad(substr($phone, 3), 10, '0', STR_PAD_LEFT);
    } elseif ($len == 13 && substr($phone, 0, 3) === '225') {
        return $phone;
    }
    return false;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rouah | Envoyer un SMS</title>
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
        .form-control, .form-select { border-radius: 6px; }
        .select2-container--default .select2-selection--multiple { border: 1px solid var(--light-border); border-radius: 6px; }
        .char-count { font-size: 12px; color: #6a737d; text-align: right; }
        @media (max-width: 991px) { .github-main { margin-left: 0; } }
    </style>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Envoyer un SMS</h4>
                <a href="<?= dirname($_SERVER['PHP_SELF']) ?>/menu/api" class="btn btn-outline-secondary">
                    Retour
                </a>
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
                                        <?= htmlspecialchars(trim($c['nom_prenom'] . ' ' . ($c['telephone'] ?? ''))) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Ctrl + Clic pour sélectionner plusieurs</div>
                        </div>

                        <div class="col-12">
                            <label class="form-label">OU saisissez des numéros (séparés par , ; ou nouvelle ligne)</label>
                            <textarea class="form-control" name="manual_numbers" rows="3" placeholder="ex: 0709107849\n225751234567, 0145678901"><?= htmlspecialchars($_POST['manual_numbers'] ?? '') ?></textarea>
                            <div class="form-text">Format : 07..., 01..., 225...</div>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Message <span id="charCount">0</span>/160</label>
                            <textarea class="form-control" name="message" rows="4" placeholder="Votre message..." maxlength="160" required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                            <div class="char-count">Maximum 160 caractères</div>
                        </div>

                        <div class="col-12 text-center">
                            <button type="submit" class="btn github-btn">
                                Envoyer le SMS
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

            const textarea = document.querySelector('[name="message"]');
            const counter = document.getElementById('charCount');
            const updateCount = () => counter.textContent = textarea.value.length;
            textarea.addEventListener('input', updateCount);
            updateCount();
        });
    </script>
</body>
</html>