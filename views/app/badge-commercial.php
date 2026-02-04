<?php
date_default_timezone_set('UTC');
require 'database/database.php';
header('Content-Type: text/html; charset=utf-8');
// Cette section gère la requête POST AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['matricule'])) {
    $matricule = $_POST['matricule'];
    $response = ['success' => false];
    if (empty($matricule)) {
        $response['message'] = "Matricule requis.";
        echo json_encode($response);
        exit;
    }
    try {
        // Récupérer utilisateur
        $stmt = $con->prepare("SELECT * FROM utilisateurs WHERE matricule = ?");
        $stmt->execute([$matricule]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            $response['message'] = "Utilisateur non trouvé.";
            echo json_encode($response);
            exit;
        }
        if ($user['photo']) {
            $user['photo_base64'] = base64_encode($user['photo']);
            $user['photo_type'] = $user['photo_type'] ?? 'jpeg';
        } else {
            $user['photo_base64'] = null;
            $user['photo_type'] = null;
        }
        unset($user['photo'], $user['mdp']);
        $utilisateur_id = $user['utilisateur_id'];
        // Récupérer articles
        $stmt = $con->prepare("
            SELECT article_id, titre, description, prix, quantite, youtube_url, photo, type_photo, etat
            FROM articles 
            WHERE utilisateur_id = ? AND etat = 'Actif'
            ORDER BY article_id DESC
        ");
        $stmt->execute([$utilisateur_id]);
        $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($articles as &$a) {
            $a['photo_base64'] = $a['photo'] ? base64_encode($a['photo']) : null;
            $a['type_photo'] = $a['type_photo'] ?? 'jpeg';
            unset($a['photo']);
            // Récupération des médias depuis albums
            $albumQuery = $con->prepare("SELECT image, type FROM albums WHERE code_annonce = :code AND statut = 'Actif'");
            $albumQuery->bindValue(':code', $a['article_id'], PDO::PARAM_STR);
            $albumQuery->execute();
            $albums = $albumQuery->fetchAll(PDO::FETCH_ASSOC);
            $a['albums'] = array_map(function($m) {
                return [
                    'uri' => 'data:' . $m['type'] . ';base64,' . base64_encode($m['image']),
                    'type' => $m['type']
                ];
            }, $albums);
        }
        $response['success'] = true;
        $response['user'] = $user;
        $response['articles'] = $articles;
    } catch (PDOException $e) {
        $response['message'] = $e->getMessage();
    }
    echo json_encode($response);
    exit;
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Rouah | Badge Commercial</title>
<?php include 'config/content.php'; ?>
<link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.2/css/all.min.css" rel="stylesheet">
<style>
:root{--primary:#fa4447;}
body{background:#f6f7fb;}
.camera-wrap{position:relative;border-radius:12px;overflow:hidden;background:#000;min-height:360px;}
video#preview{width:100%;height:100%;object-fit:cover;transform: scaleX(1);}
.overlay{position:absolute;inset:0;pointer-events:none;display:flex;flex-direction:column;justify-content:center;align-items:center;}
.scan-rect{width:260px;height:260px;border-radius:12px;border:3px solid rgba(255,255,255,0.85);box-shadow:0 8px 20px rgba(0,0,0,0.35);background: rgba(255,255,255,0.02);display:flex;align-items:center;justify-content:center;}
.controls{position:absolute;top:12px;left:12px;right:12px;display:flex;justify-content:space-between;pointer-events:auto;}
.controls .btn{background: rgba(0,0,0,0.45);color:#fff;border:none;backdrop-filter: blur(4px);}
.otp-row{display:flex;gap:8px;margin-top:18px;pointer-events:auto;width:95%;justify-content:center;}
.otp-box{width:48px;height:64px;border-radius:10px;background:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:22px;color:var(--primary);border:1px solid rgba(0,0,0,0.06);box-shadow:0 2px 8px rgba(0,0,0,0.08);}
.manual-input{margin-top:12px;}
.small-note{font-size:13px;color:#666;}
.camera-error{color:#b00020;}
.carousel-media{width:100%;height:160px;object-fit:cover;border-radius:8px;}
.carousel-video{width:100%;height:160px;border-radius:8px;}
.contact-btn{display:flex;gap:8px;align-items:center;justify-content:center;}
.item-title{font-size:1.125rem;font-weight:bold;text-align:center;margin-bottom:10px;}
.item-text{font-size:0.875rem;color:#666;text-align:center;margin-bottom:10px;}
.no-data-text{font-size:1rem;color:#999;text-align:center;}
.carousel-item{padding:10px 15px;background:#f9f9f9;border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,0.1);}
.carousel-control-prev, .carousel-control-next{width:5%;}
.carousel-control-prev-icon, .carousel-control-next-icon{background-color:rgba(0,0,0,0.5);border-radius:50%;}
@media(max-width:576px){
    .scan-rect{width:210px;height:210px;}
    .otp-box{width:40px;height:56px;font-size:20px;}
    .carousel-media, .carousel-video{height:120px;}
}
</style>
</head>
<body>
<div class="container py-4">

     <h2 class="fw-bold text-dark">
                <a style="float:right;" class="btn btn-outline-secondary me-2" href="<?php echo rtrim((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER["PHP_SELF"]), '/'); ?>/app/bienvenue">
                            <i class="bi bi-arrow-left me-2"></i>Retour
                </a>
    </h2><br>

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="m-0">Badge commercial</h4>
    <button id="resetBtn" class="btn btn-outline-secondary btn-sm">Réinitialiser</button>
  </div>
  <div class="camera-wrap mb-3" id="cameraWrap">
    <video id="preview" playsinline muted></video>
    <div class="overlay">
      <div class="scan-rect"><small class="text-white small-note">Placez le QR / code ici</small></div>
      <div class="otp-row mt-3" id="otpRow">
        <div class="otp-box" data-index="0"></div>
        <div class="otp-box" data-index="1"></div>
        <div class="otp-box" data-index="2"></div>
        <div class="otp-box" data-index="3"></div>
        <div class="otp-box" data-index="4"></div>
        <div class="otp-box" data-index="5"></div>
      </div>
      <div class="manual-input mt-3" style="pointer-events:auto;">
        <input id="manualCode" type="text" class="form-control" placeholder="Saisir code (6 chiffres)" maxlength="6">
        <button id="btnManual" class="btn btn-primary mt-2">OK</button>
        <div class="d-flex justify-content-center mt-2"><small class="small-note">Si le scan ne fonctionne pas, saisis le code manuellement.</small></div>
      </div>
    </div>
    <div class="controls">
      <button id="cameraSwitch" class="btn btn-sm">Inverser</button>
      <button id="startStop" class="btn btn-sm btn-success">Démarrer</button>
    </div>
  </div>
  <div id="infoArea" class="mb-4"></div>
  <!-- Modal -->
  <div class="modal fade" id="resultModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Profil commercial</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
        </div>
        <div class="modal-body">
          <div id="profileSection" class="text-center mb-3"></div>
          <div id="contactSection" class="mb-3"></div>
          <hr>
          <div id="articlesSection"><h6>Articles</h6></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
          <button id="newScanBtn" class="btn btn-primary">Nouveau scan</button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
const preview = document.getElementById('preview');
const startStop = document.getElementById('startStop');
const cameraSwitch = document.getElementById('cameraSwitch');
const btnManual = document.getElementById('btnManual');
const manualCode = document.getElementById('manualCode');
const otpBoxes = document.querySelectorAll('.otp-box');
const resetBtn = document.getElementById('resetBtn');
const infoArea = document.getElementById('infoArea');
const resultModal = new bootstrap.Modal(document.getElementById('resultModal'));
const profileSection = document.getElementById('profileSection');
const contactSection = document.getElementById('contactSection');
const articlesSection = document.getElementById('articlesSection');
const newScanBtn = document.getElementById('newScanBtn');
let stream = null;
let currentFacingMode = 'environment';
let scanning = false;
let detector = null;
let scanTimer = null;
function setOtp(code = '') {
    otpBoxes.forEach((b, i) => b.textContent = code[i] || '');
}
async function startCamera() {
    stopCamera();
    try {
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: currentFacingMode }, audio: false });
        preview.srcObject = stream;
        await preview.play();
        scanning = true;
        startStop.textContent = 'Arrêter';
        startScanningLoop();
    } catch (err) {
        console.error(err);
        infoArea.innerHTML = `<div class="alert alert-danger">Impossible d'accéder à la caméra</div>`;
        scanning = false;
    }
}
function stopCamera() {
    if (stream) {
        stream.getTracks().forEach(t => t.stop());
        stream = null;
    }
    preview.pause();
    preview.srcObject = null;
    scanning = false;
    startStop.textContent = 'Démarrer';
    stopScanningLoop();
}
async function initDetector() {
    if ('BarcodeDetector' in window) {
        const supported = await BarcodeDetector.getSupportedFormats();
        detector = new BarcodeDetector({ formats: supported.includes('qr_code') ? ['qr_code'] : supported });
    } else {
        detector = null;
    }
}
function startScanningLoop() {
    stopScanningLoop();
    if (!detector) {
        infoArea.innerHTML = `<div class="alert alert-warning">Détection automatique non disponible. Utilisez le code manuel.</div>`;
        return;
    }
    scanTimer = setInterval(async () => {
        if (!preview.videoWidth || !preview.videoHeight) return;
        try {
            const canvas = document.createElement('canvas');
            canvas.width = preview.videoWidth;
            canvas.height = preview.videoHeight;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(preview, 0, 0);
            const bitmap = await createImageBitmap(canvas);
            const barcodes = await detector.detect(bitmap);
            if (barcodes && barcodes.length) {
                const code = barcodes[0].rawValue?.trim();
                if (code) onDetected(code);
            }
            bitmap.close?.();
        } catch (err) {
            console.error(err);
        }
    }, 800);
}
function stopScanningLoop() {
    if (scanTimer) {
        clearInterval(scanTimer);
        scanTimer = null;
    }
}
function onDetected(code) {
    if (/^\d{6}$/.test(code)) {
        setOtp(code);
        stopCamera();
        fetchDataForCode(code);
    } else {
        setOtp(code.slice(0, 6));
        infoArea.innerHTML = `<div class="alert alert-warning">Code détecté incorrect : ${code}</div>`;
    }
}
async function fetchDataForCode(code) {
    infoArea.innerHTML = `<div class="alert alert-info">Chargement...</div>`;
    try {
        const res = await fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'matricule=' + encodeURIComponent(code)
        });
        const result = await res.json();
        if (result.success) renderResult(result);
        else infoArea.innerHTML = `<div class="alert alert-danger">${result.message}</div>`;
    } catch (err) {
        infoArea.innerHTML = `<div class="alert alert-danger">Erreur : ${err.message}</div>`;
    }
}
function escapeHtml(s) {
    return String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
}
function renderResult(data) {
    infoArea.innerHTML = '';
    profileSection.innerHTML = '';
    contactSection.innerHTML = '';
    articlesSection.innerHTML = '<h6>Articles</h6>';
    const u = data.user;
    const photoHtml = u.photo_base64 ? `<img src="data:image/${u.photo_type};base64,${u.photo_base64}" style="width:150px;height:150px;border-radius:50%;object-fit:cover;margin-bottom:10px;">` : '';
    profileSection.innerHTML = `${photoHtml}<div><h5>${escapeHtml(u.nom_prenom)}</h5></div>`;
    contactSection.innerHTML = `<div class="d-flex gap-2 mb-2 flex-wrap">
        <a class="btn btn-sm btn-success contact-btn" href="tel:${u.telephone}"><i class="fas fa-phone me-2"></i>Appel</a>
        <a class="btn btn-sm btn-info contact-btn text-white" href="sms:${u.telephone}"><i class="fas fa-sms me-2"></i>SMS</a>
        <a class="btn btn-sm contact-btn" style="background:#25D366;" href="https://wa.me/${u.telephone.replace(/\D/g, '')}"><i class="fab fa-whatsapp me-2"></i>WhatsApp</a>
        <a class="btn btn-sm btn-primary contact-btn" href="mailto:${u.email}"><i class="fas fa-envelope me-2"></i>Email</a>
    </div>`;
    if (data.articles && data.articles.length) {
        let articlesHtml = `<div id="articleCarousel" class="carousel slide" data-bs-ride="carousel"><div class="carousel-inner">`;
        data.articles.forEach((a, index) => {
            const media = [];
            if (a.photo_base64) {
                media.push({ uri: `data:image/${a.type_photo};base64,${a.photo_base64}`, type: `image/${a.type_photo}` });
            }
            if (a.albums && Array.isArray(a.albums)) {
                media.push(...a.albums);
            }
            articlesHtml += `<div class="carousel-item ${index === 0 ? 'active' : ''}">
                <div>
                    <h6 class="item-title">${escapeHtml(a.titre)}</h6>
                    <p class="item-text">${escapeHtml(a.description)}</p>
                    <p class="item-text">Prix : ${a.prix ? escapeHtml(a.prix) + ' ' + escapeHtml(a.devise || 'f.cfa') : 'Non spécifié'}</p>
                    ${media.length ? `
                    <div id="mediaCarousel-${index}" class="carousel slide" data-bs-ride="carousel">
                        <div class="carousel-inner">
                            ${media.map((m, mIndex) => `
                                <div class="carousel-item ${mIndex === 0 ? 'active' : ''}">
                                    ${m.type.startsWith('image/') ? 
                                        `<img src="${m.uri}" class="carousel-media" alt="Article media">` :
                                        `<video src="${m.uri}" class="carousel-video" controls></video>`
                                    }
                                </div>
                            `).join('')}
                        </div>
                        ${media.length > 1 ? `
                        <button class="carousel-control-prev" type="button" data-bs-target="#mediaCarousel-${index}" data-bs-slide="prev">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Previous</span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#mediaCarousel-${index}" data-bs-slide="next">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Next</span>
                        </button>
                        ` : ''}
                    </div>
                    ` : `<div class="no-data-text">Aucun média disponible</div>`}
                    <div class="d-flex gap-2 justify-content-center mt-2">
                        ${a.youtube_url ? `<a class="btn btn-sm btn-danger contact-btn" href="${escapeHtml(a.youtube_url)}" target="_blank"><i class="fab fa-youtube me-2"></i>Voir la vidéo</a>` : ''}
                        <a class="btn btn-sm btn-success contact-btn" href="mailto:${u.email}?subject=Commande de ${escapeHtml(a.titre)}"><i class="fas fa-cart-plus me-2"></i>Commander</a>
                    </div>
                </div>
            </div>`;
        });
        articlesHtml += `</div>
            <button class="carousel-control-prev" type="button" data-bs-target="#articleCarousel" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Previous</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#articleCarousel" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Next</span>
            </button>
        </div>`;
        articlesSection.innerHTML += articlesHtml;
    } else {
        articlesSection.innerHTML += `<div class="no-data-text">Aucun article trouvé.</div>`;
    }
    resultModal.show();
}
btnManual.addEventListener('click', () => {
    const code = manualCode.value.trim();
    if (code) onDetected(code);
});
startStop.addEventListener('click', () => {
    scanning ? stopCamera() : startCamera();
});
cameraSwitch.addEventListener('click', () => {
    currentFacingMode = currentFacingMode === 'user' ? 'environment' : 'user';
    if (scanning) startCamera();
});
resetBtn.addEventListener('click', () => {
    stopCamera();
    setOtp('');
    manualCode.value = '';
    infoArea.innerHTML = '';
});
newScanBtn.addEventListener('click', () => {
    resultModal.hide();
    setOtp('');
    manualCode.value = '';
    infoArea.innerHTML = '';
    startCamera();
});
initDetector();
</script>
</body>
</html>