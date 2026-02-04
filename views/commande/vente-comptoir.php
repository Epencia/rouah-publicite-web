<?php
require 'database/database.php';

$boutique_id = $_SESSION['utilisateur_id'];
$message = $error = '';

// Fonction d'audit
function audit($con, $action, $details = '') {
    $stmt = $con->prepare("INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, 'Vente comptoir', ?, NOW(), 'Succès')");
    $stmt->execute([$_SESSION['utilisateur_id'], $action, $details]);
}

// Chargement des articles
$stmt = $con->prepare("SELECT article_id, titre, prix FROM articles WHERE etat = 'Actif' ORDER BY titre");
$stmt->execute();
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// === TOUTES LES ACTIONS POST ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Vérification matricule + article
    if (isset($_POST['action']) && $_POST['action'] === 'verifier') {
        $matricule = trim($_POST['matricule'] ?? '');
        $article_id = $_POST['article_id'] ?? '';
        $quantite = (int)($_POST['quantite'] ?? 1);
        $prix = (float)($_POST['prix_manuel'] ?? 0);
        $numero_modif = $_POST['numero_modif'] ?? null;

        if (!preg_match('/^\d{6}$/', $matricule)) {
            $error = "Le matricule doit contenir exactement 6 chiffres.";
        } elseif (empty($article_id)) {
            $error = "Veuillez sélectionner une prestation.";
        } else {
            $stmt = $con->prepare("SELECT utilisateur_id, nom_prenom, matricule, telephone, email, photo, type FROM utilisateurs WHERE matricule = ? AND etat = 'Actif'");
            $stmt->execute([$matricule]);
            $client = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$client) {
                $error = "Client non trouvé.";
            } else {
                $stmt = $con->prepare("SELECT titre, prix FROM articles WHERE article_id = ?");
                $stmt->execute([$article_id]);
                $article = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$article) {
                    $error = "Article introuvable.";
                } else {
                    $prix_final = $prix > 0 ? $prix : $article['prix'];
                    $_SESSION['temp_vente'] = [
                        'client' => $client,
                        'article' => $article,
                        'article_id' => $article_id,
                        'quantite' => $quantite,
                        'prix_personnalise' => $prix_final,
                        'numero_commande_modif' => $numero_modif
                    ];
                    audit($con, "Préparation " . ($numero_modif ? "modification" : "vente"), "Matricule: $matricule");
                }
            }
        }
    }

    // Valider la commande
    if (isset($_POST['action']) && $_POST['action'] === 'valider_commande') {
        if (!isset($_SESSION['temp_vente'])) {
            $error = "Session perdue.";
        } else {
            $t = $_SESSION['temp_vente'];
            $prix_unitaire = $t['prix_personnalise'] ?? $t['article']['prix'];
            $total = $prix_unitaire * $t['quantite'];

            if (!empty($t['numero_commande_modif'])) {
                $numero = $t['numero_commande_modif'];
                $sql = "UPDATE commandes SET article_id = ?, utilisateur_id = ?, prix_vente = ?, quantite_commande = ?, montant_commande = ?
                        WHERE numero_commande = ? AND boutique_id = ? AND etat_commande IN ('En attente', 'En cours')";
                $stmt = $con->prepare($sql);
                $stmt->execute([$t['article_id'], $t['client']['utilisateur_id'], $prix_unitaire, $t['quantite'], $total, $numero, $boutique_id]);
                $message = "Commande modifiée avec succès ! N° $numero";
                audit($con, "Commande modifiée", "N° $numero | Total: $total FCFA");
            } else {
                $numero = 'CMD-' . date('YmdHis') . rand(10, 99);
                $sql = "INSERT INTO commandes (numero_commande, article_id, boutique_id, utilisateur_id, prix_vente, quantite_commande, montant_commande, date_commande, heure_commande, delai_validation, etat_commande)
                        VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE(), CURTIME(), DATE_ADD(NOW(), INTERVAL 7 DAY), 'En attente')";
                $stmt = $con->prepare($sql);
                $stmt->execute([$numero, $t['article_id'], $boutique_id, $t['client']['utilisateur_id'], $prix_unitaire, $t['quantite'], $total]);
                $message = "Commande validée ! N° $numero";
                audit($con, "Commande validée", "N° $numero | Total: $total FCFA");
            }
            unset($_SESSION['temp_vente']);
        }
    }

    // Annuler
    if (isset($_POST['annuler'])) {
        audit($con, "Annulation", "Vente/modification annulée");
        unset($_SESSION['temp_vente']);
    }

    // Supprimer commande
    if (isset($_POST['supprimer_commande'])) {
        $num = $_POST['numero_commande'];
        $stmt = $con->prepare("DELETE FROM commandes WHERE numero_commande = ? AND boutique_id = ? AND etat_commande IN ('En attente', 'En cours')");
        if ($stmt->execute([$num, $boutique_id]) && $stmt->rowCount()) {
            $message = "Commande supprimée.";
            audit($con, "Commande supprimée", "N° $num");
        }
    }

    // Charger en modification
    if (isset($_POST['modifier_commande'])) {
        $num = $_POST['numero_commande'];
        $stmt = $con->prepare("SELECT c.*, a.titre, a.prix AS prix_article, u.* FROM commandes c
                               LEFT JOIN articles a ON c.article_id = a.article_id
                               LEFT JOIN utilisateurs u ON c.utilisateur_id = u.utilisateur_id
                               WHERE c.numero_commande = ? AND c.boutique_id = ? AND c.etat_commande IN ('En attente', 'En cours')");
        $stmt->execute([$num, $boutique_id]);
        $cmd = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($cmd) {
            $_SESSION['temp_vente'] = [
                'client' => [
                    'utilisateur_id' => $cmd['utilisateur_id'],
                    'nom_prenom' => $cmd['nom_prenom'],
                    'matricule' => $cmd['matricule'] ?? '',
                    'photo' => $cmd['photo'] ?? null,
                    'type' => $cmd['type'] ?? null
                ],
                'article' => ['titre' => $cmd['titre'], 'prix' => $cmd['prix_article']],
                'article_id' => $cmd['article_id'],
                'quantite' => $cmd['quantite_commande'],
                'prix_personnalise' => $cmd['prix_vente'],
                'numero_commande_modif' => $num
            ];
            audit($con, "Modification ouverte", "Commande N° $num");
        }
    }

    // Pagination
    if (isset($_POST['page'])) {
        $_SESSION['comptoir_page'] = max(1, (int)$_POST['page']);
    }
}

$page = $_SESSION['comptoir_page'] ?? 1;
$page = max(1, (int)$page);
$current_client_id = $_SESSION['temp_vente']['client']['utilisateur_id'] ?? null;

// Pagination des commandes
$limit = 12;
$offset = ($page - 1) * $limit;
$sql_count = "SELECT COUNT(*) FROM commandes WHERE boutique_id = ?";
$sql_list = "SELECT c.*, a.titre, u.nom_prenom FROM commandes c
             LEFT JOIN articles a ON c.article_id = a.article_id
             LEFT JOIN utilisateurs u ON c.utilisateur_id = u.utilisateur_id
             WHERE c.boutique_id = ?";
$params_count = [$boutique_id];
$params_list = [$boutique_id];

if ($current_client_id) {
    $sql_count .= " AND utilisateur_id = ?";
    $sql_list .= " AND c.utilisateur_id = ?";
    $params_count[] = $params_list[] = $current_client_id;
}

$total_stmt = $con->prepare($sql_count);
$total_stmt->execute($params_count);
$total_records = $total_stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

$sql_list .= " ORDER BY c.date_commande DESC, c.heure_commande DESC LIMIT $limit OFFSET $offset";
$stmt = $con->prepare($sql_list);
$stmt->execute($params_list);
$commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Rouah | Vente au comptoir</title>
    <?php include 'config/content.php'; ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
     <style>
    :root { --primary: #28a745; --danger: #dc3545; --warning: #ffc107; }
    body { 
        background: #f5f5f5; 
        font-family: 'Segoe UI', sans-serif; 
        margin: 0; 
        min-height: 100vh;
        overflow-x: hidden; /* important */
    }
    .github-main { 
        margin-left: 280px; 
        padding: 20px; 
        min-height: 100vh;
        overflow-y: auto;         /* LE SCROLL REVIENT ICI */
        padding-bottom: 80px 20px 120px; /* haut, droite/gauche, bas */
    }
    .card { 
        border: none; 
        border-radius: 16px; 
        box-shadow: 0 8px 30px rgba(0,0,0,0.12); 
        margin-bottom: 24px; 
    }
    .form-control, .form-select { 
        border-radius: 12px; 
        height: 55px; 
        font-size: 1.1rem; 
    }
    .matricule-input { 
        font-size: 2.3rem; 
        letter-spacing: 16px; 
        text-align: center; 
        font-weight: bold; 
    }
    .prix-input { 
        background: #e8f5e8; 
        font-weight: bold; 
        color: var(--primary); 
        text-align: center; 
        font-size: 1.4rem; 
    }
    .client-photo { 
        width: 120px; 
        height: 120px; 
        object-fit: cover; 
        border: 6px solid white; 
        box-shadow: 0 10px 25px rgba(0,0,0,0.2); 
        border-radius: 50%; 
    }
    .total-price { 
        font-size: 3rem; 
        font-weight: 800; 
        color: var(--primary); 
    }
    .btn-qr { 
        background: #17a2b8; 
        color: white; 
        border-radius: 12px; 
        width: 55px; 
        height: 55px; 
    }
    .btn-qr:hover { 
        background: #138496; 
    }
    #video { 
        width: 100%; 
        max-width: 500px; 
        border-radius: 16px; 
        background: #000; 
    }
    #canvas { 
        display: none; 
    }
    .scanner-border { 
        border: 4px solid #28a745; 
        border-radius: 16px; 
        box-shadow: 0 0 20px rgba(40,167,69,0.6); 
    }

    /* SOLUTION SCROLL 100% FONCTIONNELLE */
    @media (min-width: 993px) {
        .github-main {
            margin-left: 280px;
        }
    }
    @media (max-width: 992px) {
        .github-main {
            margin-left: 0;
            padding-top: 70px; /* si tu as une navbar en haut sur mobile */
        }
    }

    /* Force le scroll même si le contenu est court */
    html {
        scroll-behavior: smooth;
    }
</style>
</head>
<body>
<?php include 'config/dashboard.php'; ?>
<main class="github-main">
    <div class="container-fluid">
        <h2 class="mb-4 text-dark fw-bold">Vente au comptoir</h2>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show rounded-4 shadow">
                <?= $message ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show rounded-4 shadow">
                <?= $error ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- === FORMULAIRE ACTIF (nouvelle vente ou modification) === -->
        <?php if (isset($_SESSION['temp_vente'])):
            $t = $_SESSION['temp_vente'];
            $total = ($t['prix_personnalise'] ?? $t['article']['prix']) * $t['quantite'];
            $photo = !empty($t['client']['photo']) ? 'data:image/jpeg;base64,' . base64_encode($t['client']['photo']) : 'https://via.placeholder.com/120?text=Photo';
            $is_modif = !empty($t['numero_commande_modif']);
        ?>
            <div class="card border-<?= $is_modif ? 'warning' : 'success' ?> shadow-lg mb-5">
                <div class="card-header text-center bg-<?= $is_modif ? 'warning' : 'success' ?> text-white">
                    <h4 class="mb-0">
                        <?= $is_modif ? "Modification de la commande N° " . $t['numero_commande_modif'] : "Nouvelle vente rapide" ?>
                    </h4>
                </div>
                <div class="card-body p-5">
                    <form method="POST">
                        <input type="hidden" name="action" value="verifier">
                        <?php if ($is_modif): ?>
                            <input type="hidden" name="numero_modif" value="<?= $t['numero_commande_modif'] ?>">
                        <?php endif; ?>

                        <div class="row g-4 align-items-end">
                            <div class="col-lg-3">
                                <label class="form-label fw-bold">Numéro de carte</label>
                                <div class="input-group">
                                    <input type="text" name="matricule" id="matricule_input" class="form-control matricule-input"
                                           value="<?= htmlspecialchars($t['client']['matricule'] ?? '') ?>" maxlength="6" inputmode="numeric" required>
                                    <button type="button" class="btn btn-qr" data-bs-toggle="modal" data-bs-target="#qrModal">
                                        <i class="bi bi-qr-code-scan fs-3"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-lg-4">
                                <label class="form-label fw-bold">Prestations</label>
                                <select name="article_id" id="article_select" class="form-select" required onchange="updatePrix()">
                                    <option value="">-- Choisir une prestation --</option>
                                    <?php foreach ($articles as $art): ?>
                                        <option value="<?= $art['article_id'] ?>" data-prix="<?= $art['prix'] ?>"
                                            <?= ($t['article_id'] ?? '') == $art['article_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($art['titre']) ?> — <?= number_format($art['prix']) ?> FCFA
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-lg-2">
                                <label class="form-label fw-bold">Prix unitaire (FCFA)</label>
                                <input type="number" name="prix_manuel" id="prix_manuel" class="form-control text-center prix-input"
                                       value="<?= $t['prix_personnalise'] ?? $t['article']['prix'] ?>" min="0" step="100">
                            </div>
                            <div class="col-lg-1">
                                <label class="form-label fw-bold">Qté</label>
                                <input type="number" name="quantite" class="form-control text-center" value="<?= $t['quantite'] ?>" min="1" required>
                            </div>
                            <div class="col-lg-2">
                                <button type="submit" class="btn btn-primary btn-lg w-100 shadow">
                                    Mettre à jour
                                </button>
                            </div>
                        </div>
                    </form>

                    <hr class="my-5">

                    <div class="row text-center text-md-start align-items-center">
                        <div class="col-md-3 text-center">
                            <img src="<?= $photo ?>" alt="Client" class="client-photo rounded-circle">
                            <h5 class="mt-3 fw-bold"><?= htmlspecialchars($t['client']['nom_prenom']) ?></h5>
                        </div>
                        <div class="col-md-5">
                            <h3 class="text-primary fw-bold"><?= htmlspecialchars($t['article']['titre']) ?></h3>
                            <h4><?= $t['quantite'] ?> × <span class="text-success fw-bold"><?= number_format($t['prix_personnalise'] ?? $t['article']['prix']) ?> FCFA</span></h4>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <h2 class="total-price"><?= number_format($total) ?> FCFA</h2>
                            <div class="mt-4">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="valider_commande">
                                    <button type="submit" class="btn btn-success btn-lg px-5 shadow">
                                        <?= $is_modif ? 'Enregistrer' : 'Valider' ?>
                                    </button>
                                </form>
                                <form method="POST" class="d-inline ms-3">
                                    <button type="submit" name="annuler" class="btn btn-outline-danger btn-lg shadow">
                                        Annuler
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Formulaire nouvelle vente -->
            <div class="card shadow-lg mb-5">
                <div class="card-header text-center bg-success text-white">
                    <h4 class="mb-0">Nouvelle vente rapide</h4>
                </div>
                <div class="card-body p-5">
                    <form method="POST">
                        <input type="hidden" name="action" value="verifier">
                        <div class="row g-4 align-items-end">
                            <div class="col-lg-3">
                                <label class="form-label fw-bold">Numéro de carte</label>
                                <div class="input-group">
                                    <input type="text" name="matricule" id="matricule_input" class="form-control matricule-input" maxlength="6" inputmode="numeric" required autofocus placeholder="000000">
                                    <button type="button" class="btn btn-qr" data-bs-toggle="modal" data-bs-target="#qrModal">
                                        <i class="bi bi-qr-code-scan fs-3"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-lg-4">
                                <label class="form-label fw-bold">Prestations</label>
                                <select name="article_id" id="article_select" class="form-select" required onchange="updatePrix()">
                                    <option value="">-- Choisir une prestation --</option>
                                    <?php foreach ($articles as $art): ?>
                                        <option value="<?= $art['article_id'] ?>" data-prix="<?= $art['prix'] ?>">
                                            <?= htmlspecialchars($art['titre']) ?> — <?= number_format($art['prix']) ?> FCFA
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-lg-2">
                                <label class="form-label fw-bold">Prix unitaire</label>
                                <input type="text" id="prix_unitaire" class="form-control prix-input" readonly placeholder="0">
                            </div>
                            <div class="col-lg-1">
                                <label class="form-label fw-bold">Qté</label>
                                <input type="number" name="quantite" min="1" value="1" class="form-control text-center" required>
                            </div>
                            <div class="col-lg-2">
                                <button type="submit" class="btn btn-success btn-lg w-100 shadow">
                                    Vérifier
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- Liste des commandes -->
        <div class="card shadow-lg">
            <div class="card-header d-flex justify-content-between align-items-center bg-light">
                <h4 class="mb-0">Commandes <?= $current_client_id ? 'du client actif' : 'en cours' ?></h4>
                <span class="badge bg-primary fs-5"><?= $total_records ?> commande(s)</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-success">
                        <tr>
                            <th>N°</th><th>Client</th><th>Prestations</th><th>Qté</th><th>Montant</th><th>Date</th><th>Statut</th><th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($commandes)): ?>
                            <tr><td colspan="8" class="text-center py-5 text-muted">Aucune commande en cours</td></tr>
                        <?php else: ?>
                            <?php foreach ($commandes as $c): ?>
                                <tr>
                                    <td><strong class="text-primary"><?= $c['numero_commande'] ?></strong></td>
                                    <td><?= htmlspecialchars($c['nom_prenom'] ?? 'Inconnu') ?></td>
                                    <td><?= htmlspecialchars($c['titre'] ?? 'Supprimé') ?></td>
                                    <td class="text-center"><?= $c['quantite_commande'] ?></td>
                                    <td class="text-success fw-bold"><?= number_format($c['montant_commande']) ?> FCFA</td>
                                    <td><?= date('d/m/Y H:i', strtotime($c['date_commande'].' '.$c['heure_commande'])) ?></td>
                                    <td><span class="badge bg-warning text-dark"><?= $c['etat_commande'] ?></span></td>
                                    <td class="text-center">
                                        <?php if (in_array($c['etat_commande'], ['En attente', 'En cours'])): ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="modifier_commande" value="1">
                                                <input type="hidden" name="numero_commande" value="<?= $c['numero_commande'] ?>">
                                                <button type="submit" class="btn btn-warning btn-sm rounded-circle me-2" title="Modifier">
                                                    <i class="bi bi-pencil-fill"></i>
                                                </button>
                                            </form>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Supprimer cette commande ?')">
                                                <input type="hidden" name="supprimer_commande" value="1">
                                                <input type="hidden" name="numero_commande" value="<?= $c['numero_commande'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm rounded-circle" title="Supprimer">
                                                    <i class="bi bi-trash-fill"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_pages > 1): ?>
            <div class="card-footer bg-white">
                <nav>
                    <ul class="pagination justify-content-center mb-0">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <form method="POST" class="d-inline"><input type="hidden" name="page" value="<?= $page-1 ?>"><button type="submit" class="page-link">Précédente</button></form>
                        </li>
                        <?php for ($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
                            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                <form method="POST" class="d-inline"><input type="hidden" name="page" value="<?= $i ?>"><button type="submit" class="page-link"><?= $i ?></button></form>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                            <form method="POST" class="d-inline"><input type="hidden" name="page" value="<?= $page+1 ?>"><button type="submit" class="page-link">Suivante</button></form>
                        </li>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Modal QR Code -->
<div class="modal fade" id="qrModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Scanner le QR Code du client</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-4 bg-black">
                <div class="position-relative d-inline-block scanner-border">
                    <video id="video" playsinline></video>
                </div>
                <canvas id="canvas"></canvas>
                <p class="text-light mt-3">Approchez le QR Code de la caméra</p>
            </div>
        </div>
    </div>
</div>

<script>
// Mise à jour automatique du prix quand on choisit une prestation
function updatePrix() {
    const select = document.getElementById('article_select');
    const prixManuel = document.getElementById('prix_manuel');
    const prixReadonly = document.getElementById('prix_unitaire');

    if (select && select.selectedIndex > 0) {
        const prix = select.options[select.selectedIndex].dataset.prix;

        if (prixManuel) {
            if (!prixManuel.value || prixManuel.value == prixManuel.dataset.default) {
                prixManuel.value = prix;
                prixManuel.dataset.default = prix;
            }
        }
        if (prixReadonly) {
            prixReadonly.value = Number(prix).toLocaleString();
        }
    }
}

// Au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    updatePrix();
    const prixManuel = document.getElementById('prix_manuel');
    if (prixManuel && !prixManuel.dataset.default) {
        prixManuel.dataset.default = prixManuel.value;
    }
});

// Scanner QR Code
let stream = null;
const video = document.getElementById('video');
const canvas = document.getElementById('canvas');
const ctx = canvas.getContext('2d');

document.getElementById('qrModal').addEventListener('shown.bs.modal', () => {
    navigator.mediaDevices.getUserMedia({ video: { facingMode: "environment" } })
        .then(s => {
            stream = s;
            video.srcObject = stream;
            video.play();
            requestAnimationFrame(tick);
        })
        .catch(err => alert("Caméra inaccessible : " + err.message));
});

document.getElementById('qrModal').addEventListener('hidden.bs.modal', () => {
    if (stream) {
        stream.getTracks().forEach(track => track.stop());
        stream = null;
    }
    video.srcObject = null;
});

function tick() {
    if (video.readyState === video.HAVE_ENOUGH_DATA) {
        canvas.height = video.videoHeight;
        canvas.width = video.videoWidth;
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
        const code = jsQR(imageData.data, imageData.width, imageData.height);
        if (code) {
            const matricule = code.data.match(/\d{6}$/);
            if (matricule) {
                document.getElementById('matricule_input').value = matricule[0];
                bootstrap.Modal.getInstance(document.getElementById('qrModal')).hide();
            }
        }
    }
    if (document.getElementById('qrModal').classList.contains('show')) {
        requestAnimationFrame(tick);
    }
}
</script>
<script>
// Force le scroll à fonctionner même si le contenu est court
window.addEventListener('load', function() {
    document.documentElement.style.overflowY = 'auto';
    document.body.style.overflowY = 'auto';
});
</script>
</body>
</html>