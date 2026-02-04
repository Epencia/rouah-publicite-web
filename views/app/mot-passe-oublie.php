<?php
header('Content-Type: text/html; charset=utf-8');
date_default_timezone_set('UTC');
require 'database/database.php';

// Fonction pour envoyer une notification push
function sendPushNotification($expo_push_token, $title, $body, $data = []) {
    $url = 'https://exp.host/--/api/v2/push/send';
    $payload = [
        'to' => $expo_push_token,
        'sound' => 'default',
        'title' => $title,
        'body' => $body,
        'data' => (object)$data,
        'priority' => 'high'
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: application/json',
        'Accept-encoding: gzip, deflate',
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200) {
        error_log("Erreur notification push: HTTP $http_code - $response");
        return ['status' => 'error', 'error' => "Erreur HTTP $http_code"];
    }

    $result = json_decode($response, true);
    if (isset($result['errors'])) {
        error_log("Erreur API Expo: " . json_encode($result['errors']));
        return ['status' => 'error', 'errors' => $result['errors']];
    }

    return [
        'status' => 'ok',
        'receiptId' => $result['data']['id'] ?? null
    ];
}

// Initialisation des variables
$telephone = '';
$error_message = '';
$success_message = '';
$is_loading = false;

// Gestion de la soumission du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_loading = true;
    $telephone = isset($_POST['telephone']) ? trim($_POST['telephone']) : '';
    $callingCode = isset($_POST['callingCode']) ? trim($_POST['callingCode']) : '';

    try {
        if (empty($telephone)) {
            $error_message = 'Le numéro de téléphone est obligatoire';
        } elseif (!preg_match('/^\+\d{8,15}$/', $telephone)) {
            $error_message = 'Format du numéro de téléphone invalide';
        } else {
            // Recherche de l'utilisateur par téléphone
            $req = $con->prepare("
                SELECT u.utilisateur_id, u.matricule, u.login, u.mdp 
                FROM utilisateurs u 
                WHERE u.telephone = :telephone AND u.etat = 'Actif'
            ");
            $req->bindParam(':telephone', $telephone);
            $req->execute();
            $user = $req->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                $error_message = 'Aucun compte trouvé avec ce numéro de téléphone';
            } else {
                // Récupération du token push
                $tokenReq = $con->prepare("
                    SELECT push_token 
                    FROM user_tokens 
                    WHERE utilisateur_id = :utilisateur_id
                ");
                $tokenReq->bindParam(':utilisateur_id', $user['utilisateur_id']);
                $tokenReq->execute();
                $tokenData = $tokenReq->fetch(PDO::FETCH_ASSOC);

                if (!$tokenData || empty($tokenData['push_token'])) {
                    $error_message = 'Aucun appareil enregistré pour la réception de notifications';
                } else {
                    // Préparation du message de notification
                    $title = "Récupération de mot de passe";
                    $message = "Votre identifiant: {$user['login']}\nVotre mot de passe: {$user['mdp']}";

                    // Envoi de la notification
                    $notificationResult = sendPushNotification(
                        $tokenData['push_token'],
                        $title,
                        $message,
                        [
                            'type' => 'password_recovery',
                            'utilisateur_id' => $user['utilisateur_id']
                        ]
                    );

                    if ($notificationResult['status'] === 'ok') {
                        $success_message = 'Vos identifiants ont été envoyés par notification push';
                        $telephone = ''; // Réinitialiser le numéro
                    } else {
                        $error_message = 'Erreur lors de l\'envoi de la notification';
                    }
                }
            }
        }
    } catch (PDOException $e) {
        error_log("Erreur DB: " . $e->getMessage());
        $error_message = 'Erreur de base de données';
    } catch (Exception $e) {
        error_log("Erreur: " . $e->getMessage());
        $error_message = $e->getMessage();
    } finally {
        $is_loading = false;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mot de passe oublié</title>
<?php include 'config/content.php'; ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
/* --- Ton style existant --- */
body { background-color: #FFFFFF; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif; }
.container { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
.form-container { width: 100%; max-width: 500px; padding: 40px 20px; }
.header { text-align: center; margin-bottom: 40px; }
.title { font-size: 28px; font-weight: bold; margin-bottom: 12px; color: #1a1a1a; }
.subtitle { font-size: 16px; color: #666; line-height: 22px; padding: 0 10px; }
.phone-container { display: flex; align-items: center; border: 1px solid #e1e1e1; border-radius: 12px; margin-bottom: 16px; background-color: #f8f9fa; overflow: hidden; }
.country-picker { display: flex; align-items: center; padding: 0 16px; border-right: 1px solid #e1e1e1; height: 56px; background-color: #ffffff; cursor: pointer; }
.phone-input { flex: 1; height: 56px; padding: 0 16px; font-size: 16px; color: #1a1a1a; background-color: #f8f9fa; border: none; outline: none; }
.preview-container { background-color: #f8f9fa; padding: 12px; border-radius: 8px; margin-bottom: 16px; border-left: 3px solid #007AFF; }
.preview-label { font-size: 12px; color: #666; margin-bottom: 4px; }
.preview-number { font-size: 14px; font-weight: 600; color: #1a1a1a; }
.submit-button { background-color: #fa4447; height: 50px; border-radius: 12px; display: flex; justify-content: center; align-items: center; margin-bottom: 24px; box-shadow: 0 4px 8px rgba(0, 122, 255, 0.3); border: none; width: 100%; color: white; font-size: 18px; font-weight: 600; transition: all 0.3s; }
.submit-button:hover { background-color: #e03c3f; transform: translateY(-2px); }
.submit-button:disabled { background-color: #cccccc; box-shadow: none; transform: none; }
.loading-container { display: flex; align-items: center; gap: 8px; }
.info-container { background-color: #f0f8ff; padding: 16px; border-radius: 12px; border-left: 4px solid #007AFF; }
.info-text { font-size: 14px; color: #666; line-height: 20px; margin-bottom: 8px; }
.country-modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5); z-index: 1000; justify-content: center; align-items: center; }
.country-modal-content { background-color: white; border-radius: 12px; width: 90%; max-width: 400px; max-height: 80vh; overflow-y: auto; padding: 20px; }
.country-option { padding: 12px; border-bottom: 1px solid #e1e1e1; cursor: pointer; display: flex; align-items: center; gap: 10px; }
.country-option:hover { background-color: #f8f9fa; }
.country-flag { font-size: 24px; }
.country-search { width: 100%; padding: 12px; margin-bottom: 16px; border: 1px solid #e1e1e1; border-radius: 8px; font-size: 16px; }
</style>
</head>
<body>
     <!-- En-tête -->
        <div style="padding: 16px;" class="d-flex align-items-center justify-content-between mb-3">
            
            <a style="float:right;" class="btn btn-outline-secondary me-2 d-flex align-items-center gap-2" 
               href="<?php echo rtrim((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER["PHP_SELF"]), '/'); ?>/app/connexion">
                <i class="fas fa-arrow-left me-2"></i>Retour
            </a>
        </div>
<div class="container">
    <div class="form-container">
        <div class="header">
            <h1 class="title">Mot de passe oublié</h1>
            <p class="subtitle">Saisissez votre numéro de téléphone pour recevoir vos identifiants par notification push</p>
        </div>

        <?php if ($error_message): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        <?php if ($success_message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>

        <form method="POST" id="forgotPasswordForm">
            <div class="phone-container">
                <div class="country-picker" id="countryPicker">
                    <span id="selectedCountryFlag">🇨🇮</span>
                    <span id="selectedCountryCode">+225</span>
                    <i class="fas fa-chevron-down ms-2"></i>
                </div>
                <input type="tel" class="phone-input" id="phoneInput" name="phoneNumber" placeholder="Saisissez votre numéro (sans indicatif)" autocomplete="tel" required>
                <input type="hidden" name="callingCode" id="callingCode" value="225">
            </div>

            <div class="preview-container" id="previewContainer" style="display: none;">
                <div class="preview-label">Numéro complet:</div>
                <div class="preview-number" id="previewNumber"></div>
            </div>

            <button type="submit" class="submit-button" id="submitButton">Envoyer les identifiants</button>
        </form>

        <div class="info-container">
            <p class="info-text"><i class="fas fa-check text-success me-2"></i>Sélectionnez votre pays pour définir l'indicatif</p>
            <p class="info-text"><i class="fas fa-check text-success me-2"></i>Saisissez votre numéro sans l'indicatif du pays</p>
            <p class="info-text"><i class="fas fa-check text-success me-2"></i>Assurez-vous que votre application est autorisée à recevoir des notifications</p>
        </div>
    </div>
</div>

<!-- Modal pour sélectionner le pays -->
<div class="country-modal" id="countryModal">
    <div class="country-modal-content">
        <h5 class="mb-3">Sélectionnez un pays</h5>
        <input type="text" class="country-search" id="countrySearch" placeholder="Rechercher un pays...">
        <div id="countryList"></div>
    </div>
</div>

<script>
// Données des pays
const countries = [
    { code: 'CI', name: 'Côte d\'Ivoire', callingCode: '225', flag: '🇨🇮' },
    { code: 'FR', name: 'France', callingCode: '33', flag: '🇫🇷' },
    { code: 'US', name: 'États-Unis', callingCode: '1', flag: '🇺🇸' },
    { code: 'GB', name: 'Royaume-Uni', callingCode: '44', flag: '🇬🇧' },
    { code: 'DE', name: 'Allemagne', callingCode: '49', flag: '🇩🇪' },
    { code: 'SN', name: 'Sénégal', callingCode: '221', flag: '🇸🇳' },
    { code: 'ML', name: 'Mali', callingCode: '223', flag: '🇲🇱' },
    { code: 'BF', name: 'Burkina Faso', callingCode: '226', flag: '🇧🇫' },
    { code: 'BJ', name: 'Bénin', callingCode: '229', flag: '🇧🇯' },
    { code: 'TG', name: 'Togo', callingCode: '228', flag: '🇹🇬' },
    { code: 'GN', name: 'Guinée', callingCode: '224', flag: '🇬🇳' },
    { code: 'CM', name: 'Cameroun', callingCode: '237', flag: '🇨🇲' },
    { code: 'CD', name: 'République Démocratique du Congo', callingCode: '243', flag: '🇨🇩' },
    { code: 'CG', name: 'République du Congo', callingCode: '242', flag: '🇨🇬' },
    { code: 'GA', name: 'Gabon', callingCode: '241', flag: '🇬🇦' },
    { code: 'NE', name: 'Niger', callingCode: '227', flag: '🇳🇪' },
    { code: 'TD', name: 'Tchad', callingCode: '235', flag: '🇹🇩' },
    { code: 'CF', name: 'République Centrafricaine', callingCode: '236', flag: '🇨🇫' },
    { code: 'RW', name: 'Rwanda', callingCode: '250', flag: '🇷🇼' },
    { code: 'BI', name: 'Burundi', callingCode: '257', flag: '🇧🇮' }
];

let state = { phoneNumber: '', countryCode: 'CI', callingCode: '225', countryFlag: '🇨🇮' };

const countryPicker = document.getElementById('countryPicker');
const countryModal = document.getElementById('countryModal');
const countryList = document.getElementById('countryList');
const countrySearch = document.getElementById('countrySearch');
const phoneInput = document.getElementById('phoneInput');
const previewContainer = document.getElementById('previewContainer');
const previewNumber = document.getElementById('previewNumber');
const selectedCountryFlag = document.getElementById('selectedCountryFlag');
const selectedCountryCode = document.getElementById('selectedCountryCode');
const callingCodeInput = document.getElementById('callingCode');

// Afficher modal
countryPicker.addEventListener('click', () => countryModal.style.display = 'flex');
countryModal.addEventListener('click', e => { if(e.target===countryModal) countryModal.style.display='none'; });

// Filtrer et rendre la liste
function renderCountryList(searchTerm='') {
    const filtered = countries.filter(c=>c.name.toLowerCase().includes(searchTerm.toLowerCase())||c.callingCode.includes(searchTerm));
    countryList.innerHTML = filtered.map(c=>`<div class="country-option" data-code="${c.code}" data-calling-code="${c.callingCode}" data-flag="${c.flag}"><span class="country-flag">${c.flag}</span><span>${c.name}</span><span class="ms-auto">+${c.callingCode}</span></div>`).join('');
    document.querySelectorAll('.country-option').forEach(opt=>{
        opt.addEventListener('click', ()=>{
            state.countryCode = opt.dataset.code;
            state.callingCode = opt.dataset.callingCode;
            state.countryFlag = opt.dataset.flag;
            state.phoneNumber = '';
            selectedCountryFlag.textContent = state.countryFlag;
            selectedCountryCode.textContent = `+${state.callingCode}`;
            phoneInput.value = '';
            callingCodeInput.value = state.callingCode;
            countryModal.style.display = 'none';
            updatePreview();
        });
    });
}
countrySearch.addEventListener('input', e=>renderCountryList(e.target.value));
renderCountryList();

// Entrée téléphone
phoneInput.addEventListener('input', e=>{
    state.phoneNumber = e.target.value.replace(/\D/g,'');
    updatePreview();
});

// Aperçu numéro complet
function updatePreview() {
    if(state.phoneNumber.length>0){
        previewContainer.style.display='block';
        previewNumber.textContent = `+${state.callingCode}${state.phoneNumber}`;
    }else{
        previewContainer.style.display='none';
    }
}

// Soumission
document.getElementById('forgotPasswordForm').addEventListener('submit', e=>{
    if(!state.phoneNumber.trim()){ e.preventDefault(); alert('Veuillez saisir votre numéro'); return; }
    const fullNumber = `+${state.callingCode}${state.phoneNumber}`;
    const hidden = document.createElement('input');
    hidden.type='hidden'; hidden.name='telephone'; hidden.value=fullNumber;
    callingCodeInput.value=state.callingCode;
    e.target.appendChild(hidden);
});
</script>
</body>
</html>
