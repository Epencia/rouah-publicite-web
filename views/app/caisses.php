<?php
////session_start(); // Start the session
header("Content-Type: text/html; charset=utf-8");
date_default_timezone_set('UTC');

// Check if user is authenticated
if (!isset($_SESSION['utilisateur_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Utilisateur non authentifié']);
    exit;
}

try {
    require 'database/database.php';
    if (!isset($con) || !$con) {
        throw new Exception('Connexion à la base de données introuvable');
    }
} catch (Exception $e) {
    error_log("Erreur de connexion à la base: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur de connexion à la base de données']);
    exit;
}

// Handle CORS preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header("Content-Type: application/json; charset=UTF-8");
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: POST, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Accept");
    echo json_encode(['success' => true, 'message' => 'OK']);
    exit;
}

// Fetch caisses for the current user
$utilisateur_id = $_SESSION['utilisateur_id'];
$caisses = [];
$totalAchat = 0;
$totalVente = 0;

try {
    // Fetch caisses
    $sql = "SELECT numero_caisse, date_caisse, heure_caisse, 
                   montant_total, type_caisse, motif_caisse, mode_reglement 
            FROM caisses 
            WHERE utilisateur_id = :utilisateur_id 
              AND type_caisse IN ('Achat', 'Vente')
            ORDER BY date_caisse DESC, heure_caisse DESC";
    $stmt = $con->prepare($sql);
    $stmt->execute(['utilisateur_id' => $utilisateur_id]);
    $caisses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate totals
    $sqlTotal = "SELECT type_caisse, SUM(montant_total) as total 
                 FROM caisses 
                 WHERE utilisateur_id = :utilisateur_id 
                   AND type_caisse IN ('Achat','Vente') 
                 GROUP BY type_caisse";
    $stmtTotal = $con->prepare($sqlTotal);
    $stmtTotal->execute(['utilisateur_id' => $utilisateur_id]);
    $totaux = $stmtTotal->fetchAll(PDO::FETCH_ASSOC);

    foreach ($totaux as $t) {
        if ($t['type_caisse'] === 'Achat') {
            $totalAchat = (float)$t['total'];
        } elseif ($t['type_caisse'] === 'Vente') {
            $totalVente = (float)$t['total'];
        }
    }
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des caisses: " . $e->getMessage());
    $caisses = [];
    $totalAchat = 0;
    $totalVente = 0;
}

// Handle POST: Add caisse
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'add') {
    header("Content-Type: application/json; charset=UTF-8");
    $data = json_decode(file_get_contents("php://input"), true);
    if (
        !isset($data['utilisateur_id']) ||
        !isset($data['motif_caisse']) ||
        !isset($data['montant_caisse']) ||
        !isset($data['type_caisse']) ||
        !isset($data['date_caisse']) ||
        !isset($data['heure_caisse'])
    ) {
        echo json_encode(["success" => false, "message" => "Champs manquants"]);
        exit;
    }

    $numero_caisse = uniqid("TRX");
    $montant = $data['montant_caisse'];
    $frais = 0;
    $total = $montant + $frais;

    $stmt = $con->prepare("INSERT INTO caisses 
        (numero_caisse, date_caisse, heure_caisse, montant_caisse, frais_caisse, montant_total, type_caisse, motif_caisse, mode_reglement, utilisateur_id, etat_caisse) 
        VALUES (?,?,?,?,?,?,?,?,?,?,?)");

    $success = $stmt->execute([
        $numero_caisse,
        $data['date_caisse'],
        $data['heure_caisse'],
        $montant,
        $frais,
        $total,
        $data['type_caisse'],
        $data['motif_caisse'],
        "Espèce",
        $data['utilisateur_id'],
        "Succes"
    ]);

    echo json_encode($success
        ? ["success" => true, "message" => "caisse ajoutée"]
        : ["success" => false, "message" => "Erreur lors de l'ajout"]);
    exit;
}

// Handle POST: Update caisse
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'update') {
    header("Content-Type: application/json; charset=UTF-8");
    $data = json_decode(file_get_contents("php://input"), true);
    $required = ['numero_caisse', 'motif_caisse', 'montant_total', 'type_caisse', 'date_caisse', 'heure_caisse'];
    $missing = [];
    foreach ($required as $f) {
        if (!isset($data[$f]) || $data[$f] === null || $data[$f] === '') $missing[] = $f;
    }
    if (!empty($missing)) {
        echo json_encode(['success' => false, 'message' => 'Champs manquants: ' . implode(', ', $missing)]);
        exit;
    }

    $numero = trim($data['numero_caisse']);
    $motif = trim($data['motif_caisse']);
    $montant = $data['montant_total'];
    $type = trim($data['type_caisse']);
    $date = trim($data['date_caisse']);
    $heure = trim($data['heure_caisse']);
    $mode_reglement = isset($data['mode_reglement']) ? $data['mode_reglement'] : null;

    if (!is_numeric($montant) || $montant <= 0) {
        echo json_encode(['success' => false, 'message' => 'Montant invalide (doit être un nombre > 0)']);
        exit;
    }
    if (!is_string($numero) || $numero === '') {
        echo json_encode(['success' => false, 'message' => 'Numero de caisse invalide']);
        exit;
    }
    if (!in_array($type, ['Vente', 'Achat'])) {
        echo json_encode(['success' => false, 'message' => 'Type invalide (Vente ou Achat attendu)']);
        exit;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        echo json_encode(['success' => false, 'message' => 'Format de date invalide (AAAA-MM-JJ requis)']);
        exit;
    }
    if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $heure)) {
        echo json_encode(['success' => false, 'message' => 'Format d\'heure invalide (HH:MM ou HH:MM:SS requis)']);
        exit;
    }
    if ($mode_reglement !== null && !in_array($mode_reglement, ['Espèce', 'Chèque', 'Virement', 'Mobile'])) {
        echo json_encode(['success' => false, 'message' => 'Mode de règlement invalide']);
        exit;
    }

    $sql = "UPDATE caisses SET 
                motif_caisse = :motif, 
                montant_total = :montant, 
                type_caisse = :type, 
                date_caisse = :date, 
                heure_caisse = :heure, 
                mode_reglement = :mode
            WHERE numero_caisse = :numero";

    $stmt = $con->prepare($sql);
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Erreur de préparation SQL']);
        exit;
    }

    $params = [
        ':motif'  => $motif,
        ':montant'=> $montant,
        ':type'   => $type,
        ':date'   => $date,
        ':heure'  => $heure,
        ':mode'   => $mode_reglement,
        ':numero' => $numero,
    ];

    $stmt->execute($params);
    $affected = $stmt->rowCount();

    if ($affected > 0) {
        echo json_encode(['success' => true, 'message' => 'caisse mise à jour avec succès', 'affected_rows' => $affected]);
    } else {
        $check = $con->prepare("SELECT 1 FROM caisses WHERE numero_caisse = :numero LIMIT 1");
        $check->execute([':numero' => $numero]);
        if ($check->fetch()) {
            echo json_encode(['success' => true, 'message' => 'Aucune modification (les données étaient identiques)', 'affected_rows' => 0]);
        } else {
            echo json_encode(['success' => false, 'message' => "Aucune caisse trouvée avec le numéro '$numero'"]);
        }
    }
    exit;
}

// Handle POST: Delete caisse
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'delete') {
    header("Content-Type: application/json; charset=UTF-8");
    $data = json_decode(file_get_contents("php://input"), true);
    $numero = $data['numero_caisse'] ?? null;
    if (!$numero) {
        echo json_encode(['success' => false, 'message' => 'caisse non spécifiée']);
        exit;
    }

    $stmt = $con->prepare("DELETE FROM caisses WHERE numero_caisse = :numero");
    $stmt->bindValue(':numero', $numero, PDO::PARAM_STR);

    if ($stmt->execute()) {
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'caisse supprimée']);
        } else {
            echo json_encode(['success' => false, 'message' => "Aucune caisse trouvée avec ce numéro"]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Erreur lors de l’exécution']);
    }
    exit;
}

// Function to format amount
function formatAmount($value) {
    if (!$value) return '0';
    return number_format((float)$value, 0, ',', ' ');
}

// Function to format date
function formatDate($date) {
    $d = new DateTime($date);
    return $d->format('d-m-Y');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | Argent</title>
    <!-- Bootstrap 5 CSS via CDN -->
    <?php include 'config/content.php'; ?>
        <!-- Bootstrap Icons via CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <style>
        body { background-color: #fff; }
        .container { padding: 10px; max-width: 1200px; margin: auto; }
        .tabs { display: flex; justify-content: space-around; margin-bottom: 10px; flex-wrap: wrap; }
        .tab-button { padding: 6px 12px; border-radius: 20px; background-color: #eee; cursor: pointer; margin: 5px; }
        .tab-button-active { background-color: #007bff; color: #fff; font-weight: bold; }
        .action-buttons { display: flex; justify-content: space-between; margin-bottom: 10px; }
        .action-button { flex: 1; padding: 12px; border-radius: 8px; text-align: center; color: #fff; font-weight: bold; font-size: 16px; margin: 0 5px; cursor: pointer; }
        .vente-btn { background-color: green; }
        .achat-btn { background-color: red; }
        .all-btn { background-color: #555; }
        .action-button.active { opacity: 0.7; }
        .summary { background-color: #f1f1f1; padding: 10px; margin-bottom: 10px; border-radius: 8px; text-align: center; }
        .summary-text { font-size: 14px; margin-bottom: 3px; }
        .caisse-list { display: flex; flex-wrap: wrap; gap: 15px; }
        .caisse-item { flex: 1 1 calc(50% - 15px); border-bottom: 1px solid #eee; padding: 10px; background-color: #fff; border-radius: 6px; cursor: pointer; }
        .caisse-date { font-size: 12px; color: #555; }
        .caisse-motif { font-size: 14px; color: #333; margin-top: 5px; }
        .caisse-vente { color: green; font-weight: bold; font-size: 16px; }
        .caisse-achat { color: red; font-weight: bold; font-size: 16px; }
        .footer { display: flex; justify-content: space-around; margin-top: 15px; padding: 10px; border-top: 1px solid #ccc; background-color: #f9f9f9; }
        .footer-col { text-align: center; }
        .footer-solde { font-weight: bold; font-size: 16px; color: #000; }
        .fab { position: fixed; bottom: 80px; right: 20px; background-color: #fa4447; width: 50px; height: 50px; border-radius: 25px; display: flex; justify-content: center; align-items: center; box-shadow: 0 2px 5px rgba(0,0,0,0.2); cursor: pointer; }
        .fab-search { position: fixed; bottom: 150px; right: 20px; background-color: #fa4447; width: 50px; height: 50px; border-radius: 25px; display: flex; justify-content: center; align-items: center; box-shadow: 0 2px 5px rgba(0,0,0,0.2); cursor: pointer; }
        .modal-content { border-radius: 10px; padding: 20px; max-height: 80vh; overflow-y: auto; }
        .modal-title { font-size: 18px; font-weight: bold; margin-bottom: 10px; }
        .input { border: 1px solid #ccc; padding: 10px; border-radius: 6px; margin-bottom: 10px; width: 100%; }
        .type-buttons { display: flex; justify-content: space-around; margin-bottom: 15px; }
        .type-button { flex: 1; padding: 10px; border-radius: 6px; text-align: center; background-color: #555; color: #fff; font-weight: bold; margin: 0 5px; cursor: pointer; }
        .type-button.active { background-color: #007bff; }
        .modal-actions { display: flex; justify-content: space-around; margin-top: 15px; }
        .save-btn { background-color: green; padding: 10px; border-radius: 6px; flex: 1; margin: 0 5px; text-align: center; color: #fff; font-weight: bold; }
        .cancel-btn { background-color: red; padding: 10px; border-radius: 6px; flex: 1; margin: 0 5px; text-align: center; color: #fff; font-weight: bold; }
        .delete-btn { background-color: darkred; padding: 10px; border-radius: 6px; flex: 1; margin: 0 5px; text-align: center; color: #fff; font-weight: bold; }
        .loading-container { display: flex; flex-wrap: wrap; gap: 15px; padding: 15px; }
        .skeleton-row { flex: 1 1 calc(50% - 15px); border-bottom: 1px solid #eee; padding: 12px 10px; background-color: #fff; border-radius: 6px; margin-bottom: 5px; display: flex; justify-content: space-between; align-items: center; }
        .skeleton-date { width: 80px; height: 12px; background-color: #e0e0e0; border-radius: 4px; animation: pulse 1.5s infinite; }
        .skeleton-montant { width: 60px; height: 16px; background-color: #e0e0e0; border-radius: 4px; animation: pulse 1.5s infinite; }
        .skeleton-motif { flex: 1; height: 14px; background-color: #e0e0e0; border-radius: 4px; margin-left: 10px; animation: pulse 1.5s infinite; }
        @keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.5; } 100% { opacity: 1; } }
        .alert-modal { position: fixed; top: 20px; left: 50%; transform: translateX(-50%); max-width: 90%; z-index: 1050; }
        .alert-icon { font-size: 24px; margin-right: 10px; }
        .alert-success { background-color: #d4edda; color: #155724; }
        .alert-danger { background-color: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="container">
        <h2 class="fw-bold text-dark">
            <a style="float:right;" class="btn btn-outline-secondary me-2" href="<?php echo rtrim((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER["PHP_SELF"]), '/'); ?>/app/dashboard">
                <i class="bi bi-arrow-left me-2"></i>Retour
            </a>
        </h2><br>

        <!-- Tabs -->
        <div class="tabs">
            <div class="tab-button" data-filter="Quotidien">Quotidien</div>
            <div class="tab-button" data-filter="Hebdomadaire">Hebdomadaire</div>
            <div class="tab-button" data-filter="Mensuel">Mensuel</div>
            <div class="tab-button tab-button-active" data-filter="Tous">Tous</div>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <div class="action-button vente-btn" data-type="Vente">Vente</div>
            <div class="action-button achat-btn" data-type="Achat">Achat</div>
            <div class="action-button all-btn active" data-type="Tous">Tous</div>
        </div>

        <!-- Summary -->
        <div class="summary">
            <p class="summary-text" id="caisseCount"><?php echo count($caisses); ?> caisses affichées</p>
            <p class="summary-text d-none" id="periodText"></p>
        </div>

        <!-- caisse List -->
        <div id="caisseList" class="caisse-list">
            <?php if (count($caisses) > 0): ?>
                <?php foreach ($caisses as $item): ?>
                    <div class="caisse-item" data-caisse='<?php echo json_encode($item, JSON_HEX_APOS | JSON_HEX_QUOT); ?>'>
                        <div class="caisse-date"><?php echo formatDate($item['date_caisse']); ?> <?php echo htmlspecialchars($item['heure_caisse']); ?></div>
                        <div class="<?php echo $item['type_caisse'] === 'Vente' ? 'caisse-vente' : 'caisse-achat'; ?>">
                            <?php echo formatAmount($item['montant_total']); ?>
                        </div>
                        <div class="caisse-motif"><?php echo htmlspecialchars($item['motif_caisse']); ?></div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-center">Aucune caisse trouvée</p>
            <?php endif; ?>
        </div>

        <!-- Footer -->
        <div class="footer">
            <div class="footer-col">
                <div>Total Vente</div>
                <div id="totalVente" class="caisse-vente"><?php echo formatAmount($totalVente); ?></div>
            </div>
            <div class="footer-col">
                <div>Total Achat</div>
                <div id="totalAchat" class="caisse-achat"><?php echo formatAmount($totalAchat); ?></div>
            </div>
            <div class="footer-col">
                <div>Solde</div>
                <div id="solde" class="footer-solde"><?php echo formatAmount($totalVente - $totalAchat); ?></div>
            </div>
        </div>

        <!-- FABs -->
        <div class="fab" data-bs-toggle="modal" data-bs-target="#addEditModal">
            <i class="bi bi-plus" style="font-size: 28px; color: #fff;"></i>
        </div>
        <div class="fab-search" data-bs-toggle="modal" data-bs-target="#searchModal">
            <i class="bi bi-search" style="font-size: 28px; color: #fff;"></i>
        </div>

        <!-- Add/Edit Modal -->
        <div class="modal fade" id="addEditModal" tabindex="-1" aria-labelledby="addEditModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Nouvelle caisse</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="text" id="motif" class="input" placeholder="Motif">
                        <input type="number" id="montant" class="input" placeholder="Montant">
                        <input type="date" id="date" class="input">
                        <input type="time" id="heure" class="input">
                        <div class="type-buttons">
                            <div class="type-button active" data-type="Vente">Vente</div>
                            <div class="type-button" data-type="Achat">Achat</div>
                        </div>
                    </div>
                    <div class="modal-footer modal-actions">
                        <button type="button" id="saveBtn" class="save-btn">Enregistrer</button>
                        <button type="button" id="deleteBtn" class="delete-btn d-none">Supprimer</button>
                        <button type="button" class="cancel-btn" data-bs-dismiss="modal">Annuler</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search Modal -->
        <div class="modal fade" id="searchModal" tabindex="-1" aria-labelledby="searchModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Filtrer par période</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="input" onclick="document.getElementById('startDate').focus();">
                            <span>Du :</span>
                            <input type="date" id="startDate" class="input">
                        </div>
                        <div class="input" onclick="document.getElementById('endDate').focus();">
                            <span>Au :</span>
                            <input type="date" id="endDate" class="input">
                        </div>
                    </div>
                    <div class="modal-footer modal-actions">
                        <button type="button" id="applyPeriodBtn" class="save-btn">Appliquer</button>
                        <button type="button" id="resetPeriodBtn" class="cancel-btn">Réinitialiser</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Alert Modal -->
        <div class="modal fade alert-modal" id="alertModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content alert-success" id="alertContent">
                    <div class="modal-body d-flex align-items-center">
                        <i class="bi bi-check-circle alert-icon"></i>
                        <span id="alertMessage"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS via CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz" crossorigin="anonymous"></script>
    <!-- Custom JS -->
    <script>
        // Global State
        let caisses = <?php echo json_encode($caisses, JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        let filter = 'Tous';
        let typeFilter = 'Tous';
        let isPeriodFilterActive = false;
        let startDate = new Date();
        let endDate = new Date();
        let editingcaisse = null;
        const API_URL = '<?php echo htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8'); ?>';
        const utilisateur_id = '<?php echo htmlspecialchars($_SESSION['utilisateur_id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>';

        // Format Amount
        function formatAmount(value) {
            if (!value) return '0';
            return parseFloat(value).toLocaleString('fr-FR', { minimumFractionDigits: 0 });
        }

        // Format Date
        function formatDate(date) {
            const d = new Date(date);
            const day = d.getDate().toString().padStart(2, '0');
            const month = (d.getMonth() + 1).toString().padStart(2, '0');
            const year = d.getFullYear();
            return `${day}-${month}-${year}`;
        }

        // Filter by Date
        function filterByDate(itemDate) {
            const today = new Date();
            const d = new Date(itemDate);

            if (filter === 'Quotidien') {
                return d.getDate() === today.getDate() &&
                       d.getMonth() === today.getMonth() &&
                       d.getFullYear() === today.getFullYear();
            }
            if (filter === 'Hebdomadaire') {
                const startOfWeek = new Date(today);
                startOfWeek.setDate(today.getDate() - today.getDay());
                const endOfWeek = new Date(startOfWeek);
                endOfWeek.setDate(startOfWeek.getDate() + 6);
                return d >= startOfWeek && d <= endOfWeek;
            }
            if (filter === 'Mensuel') {
                return d.getMonth() === today.getMonth() && d.getFullYear() === today.getFullYear();
            }
            return true;
        }

        // Filter by Period
        function filterByPeriod(itemDate) {
            const d = new Date(itemDate);
            const adjustedEndDate = new Date(endDate);
            adjustedEndDate.setHours(23, 59, 59, 999);
            return d >= startDate && d <= adjustedEndDate;
        }

        // Filter caisses
        function getFilteredcaisses() {
            return caisses.filter(item => {
                const isInDate = isPeriodFilterActive ? filterByPeriod(item.date_caisse) : filterByDate(item.date_caisse);
                if (typeFilter === 'Vente') return isInDate && item.type_caisse === 'Vente';
                if (typeFilter === 'Achat') return isInDate && item.type_caisse === 'Achat';
                return isInDate;
            });
        }

        // Calculate Totals
        function calculateTotals(filteredcaisses) {
            const totalVente = filteredcaisses
                .filter(t => t.type_caisse === 'Vente')
                .reduce((sum, t) => sum + parseFloat(t.montant_total), 0);
            const totalAchat = filteredcaisses
                .filter(t => t.type_caisse === 'Achat')
                .reduce((sum, t) => sum + parseFloat(t.montant_total), 0);
            const solde = totalVente - totalAchat;
            return { totalVente, totalAchat, solde };
        }

        // Render caisses
        function rendercaisses() {
            const caisseList = document.getElementById('caisseList');
            const filteredcaisses = getFilteredcaisses();
            const { totalVente, totalAchat, solde } = calculateTotals(filteredcaisses);

            caisseList.innerHTML = filteredcaisses.length > 0
                ? filteredcaisses.map(item => `
                    <div class="caisse-item" data-caisse='${JSON.stringify(item)}'>
                        <div class="caisse-date">${formatDate(item.date_caisse)} ${item.heure_caisse}</div>
                        <div class="${item.type_caisse === 'Vente' ? 'caisse-vente' : 'caisse-achat'}">${formatAmount(item.montant_total)}</div>
                        <div class="caisse-motif">${item.motif_caisse}</div>
                    </div>
                `).join('')
                : '<p class="text-center">Aucune caisse trouvée</p>';

            document.getElementById('caisseCount').textContent = `${filteredcaisses.length} caisses affichées`;
            document.getElementById('periodText').textContent = isPeriodFilterActive
                ? `Période : ${formatDate(startDate)} au ${formatDate(endDate)}`
                : '';
            document.getElementById('periodText').classList.toggle('d-none', !isPeriodFilterActive);
            document.getElementById('totalVente').textContent = formatAmount(totalVente);
            document.getElementById('totalAchat').textContent = formatAmount(totalAchat);
            document.getElementById('solde').textContent = formatAmount(solde);
        }

        // Handle Add/Update caisse
        async function handleAddcaisse() {
            const motif = document.getElementById('motif').value;
            const montant = document.getElementById('montant').value;
            const date = document.getElementById('date').value;
            const heure = document.getElementById('heure').value;
            const type = document.querySelector('.type-button.active')?.dataset.type;

            if (!motif || !montant || !date || !heure || !type) {
                showAlert('Erreur', 'Veuillez remplir tous les champs', false);
                return;
            }
            const parsedMontant = parseFloat(montant);
            if (isNaN(parsedMontant) || parsedMontant <= 0) {
                showAlert('Erreur', 'Le montant doit être un nombre valide supérieur à 0', false);
                return;
            }

            const requestData = {
                numero_caisse: editingcaisse ? editingcaisse.numero_caisse : null,
                utilisateur_id: utilisateur_id,
                motif_caisse: motif,
                montant_caisse: parsedMontant,
                montant_total: parsedMontant,
                type_caisse: type,
                date_caisse: date,
                heure_caisse: heure
            };

            const url = editingcaisse ? `${API_URL}?action=update` : `${API_URL}?action=add`;
            try {
                const response = await Promise.race([
                    fetch(url, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(requestData)
                    }),
                    new Promise((_, reject) => setTimeout(() => reject(new Error('Délai d\'attente dépassé')), 30000))
                ]);
                if (!response.ok) {
                    const errorText = await response.text();
                    throw new Error(`Erreur HTTP ${response.status}: ${errorText || 'Erreur inconnue'}`);
                }
                const json = await response.json();
                if (json.success) {
                    // Reload the page to refresh the caisse list
                    window.location.reload();
                } else {
                    showAlert('Erreur', json.message || 'Erreur inconnue', false);
                }
            } catch (error) {
                showAlert('Erreur', `Impossible de traiter la caisse : ${error.message}`, false);
            }
        }

        // Handle Delete caisse
        async function handleDeletecaisse() {
            if (!editingcaisse) return;
            try {
                const response = await fetch(`${API_URL}?action=delete`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ numero_caisse: editingcaisse.numero_caisse })
                });
                const json = await response.json();
                if (json.success) {
                    // Reload the page to refresh the caisse list
                    window.location.reload();
                } else {
                    showAlert('Erreur', json.message || 'Erreur inconnue', false);
                }
            } catch (error) {
                showAlert('Erreur', 'Impossible de supprimer la caisse', false);
            }
        }

        // Reset Modal
        function resetModal() {
            editingcaisse = null;
            document.getElementById('motif').value = '';
            document.getElementById('montant').value = '';
            document.getElementById('date').value = new Date().toISOString().split('T')[0];
            document.getElementById('heure').value = new Date().toTimeString().slice(0, 5);
            document.querySelectorAll('.type-button').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.type === 'Vente');
            });
            document.getElementById('modalTitle').textContent = 'Nouvelle caisse';
            document.getElementById('deleteBtn').classList.add('d-none');
            bootstrap.Modal.getInstance(document.getElementById('addEditModal')).hide();
        }

        // Reset Period Filter
        function resetPeriodFilter() {
            isPeriodFilterActive = false;
            startDate = new Date();
            endDate = new Date();
            document.getElementById('startDate').value = startDate.toISOString().split('T')[0];
            document.getElementById('endDate').value = endDate.toISOString().split('T')[0];
            document.querySelectorAll('.tab-button').forEach(btn => {
                btn.classList.toggle('tab-button-active', btn.dataset.filter === 'Tous');
            });
            filter = 'Tous';
            rendercaisses();
            bootstrap.Modal.getInstance(document.getElementById('searchModal')).hide();
        }

        // Show Alert
        function showAlert(title, message, isSuccess) {
            const alertContent = document.getElementById('alertContent');
            const alertMessage = document.getElementById('alertMessage');
            alertContent.classList.toggle('alert-success', isSuccess);
            alertContent.classList.toggle('alert-danger', !isSuccess);
            alertMessage.innerHTML = `<strong>${title}:</strong> ${message}`;
            const alertModal = new bootstrap.Modal(document.getElementById('alertModal'), { backdrop: false });
            alertModal.show();
            setTimeout(() => alertModal.hide(), 3000);
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', () => {
            // Initialize date inputs
            document.getElementById('date').value = new Date().toISOString().split('T')[0];
            document.getElementById('heure').value = new Date().toTimeString().slice(0, 5);
            document.getElementById('startDate').value = startDate.toISOString().split('T')[0];
            document.getElementById('endDate').value = endDate.toISOString().split('T')[0];

            // Tab buttons
            document.querySelectorAll('.tab-button').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('.tab-button').forEach(b => b.classList.remove('tab-button-active'));
                    btn.classList.add('tab-button-active');
                    filter = btn.dataset.filter;
                    isPeriodFilterActive = false;
                    rendercaisses();
                });
            });

            // Action buttons
            document.querySelectorAll('.action-button').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('.action-button').forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    typeFilter = btn.dataset.type;
                    rendercaisses();
                });
            });

            // caisse items
            document.getElementById('caisseList').addEventListener('click', (e) => {
                const item = e.target.closest('.caisse-item');
                if (item) {
                    editingcaisse = JSON.parse(item.dataset.caisse);
                    document.getElementById('motif').value = editingcaisse.motif_caisse;
                    document.getElementById('montant').value = editingcaisse.montant_total;
                    document.getElementById('date').value = editingcaisse.date_caisse;
                    document.getElementById('heure').value = editingcaisse.heure_caisse;
                    document.querySelectorAll('.type-button').forEach(btn => {
                        btn.classList.toggle('active', btn.dataset.type === editingcaisse.type_caisse);
                    });
                    document.getElementById('modalTitle').textContent = 'Modifier caisse';
                    document.getElementById('deleteBtn').classList.remove('d-none');
                    new bootstrap.Modal(document.getElementById('addEditModal')).show();
                }
            });

            // Type buttons
            document.querySelectorAll('.type-button').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('.type-button').forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                });
            });

            // Save button
            document.getElementById('saveBtn').addEventListener('click', handleAddcaisse);

            // Delete button
            document.getElementById('deleteBtn').addEventListener('click', handleDeletecaisse);

            // Apply period button
            document.getElementById('applyPeriodBtn').addEventListener('click', () => {
                startDate = new Date(document.getElementById('startDate').value);
                endDate = new Date(document.getElementById('endDate').value);
                if (startDate && endDate && startDate <= endDate) {
                    isPeriodFilterActive = true;
                    document.querySelectorAll('.tab-button').forEach(btn => btn.classList.remove('tab-button-active'));
                    rendercaisses();
                    bootstrap.Modal.getInstance(document.getElementById('searchModal')).hide();
                } else {
                    showAlert('Erreur', 'Veuillez sélectionner une période valide', false);
                }
            });

            // Reset period button
            document.getElementById('resetPeriodBtn').addEventListener('click', resetPeriodFilter);

            // Initial render
            rendercaisses();
        });
    </script>
</body>
</html>