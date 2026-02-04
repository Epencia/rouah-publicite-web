<?php
// commandes-clients.php
require 'database/database.php';

// Récupération des filtres envoyés en POST
$etat = isset($_POST['etat']) ? trim($_POST['etat']) : '';
$searchText = isset($_POST['searchText']) ? trim($_POST['searchText']) : '';
$boutique = isset($_SESSION['utilisateur_id']) ? trim($_SESSION['utilisateur_id']) : null;

// Traitement des actions
$action = isset($_POST['action']) ? $_POST['action'] : '';

// Action de mise à jour d'une commande
if ($action === 'update_commande') {
    header('Content-Type: application/json');
    
    try {
        $numero_commande = $_POST['numero_commande'] ?? '';
        $newEtat = $_POST['etat'] ?? '';
        $date_livraison = $_POST['date_livraison'] ?? null;
        $delai_validation = $_POST['delai_validation'] ?? null;

        if (!$numero_commande || !$newEtat) {
            throw new Exception('Paramètres manquants');
        }

        $sql = "UPDATE commandes SET etat_commande = :etat";
        $params = [
            ':etat' => $newEtat,
            ':numero_commande' => $numero_commande
        ];

        if ($date_livraison) {
            $sql .= ", date_livraison = :date_livraison";
            $params[':date_livraison'] = $date_livraison;
        }

        if ($delai_validation) {
            $sql .= ", delai_validation = :delai_validation";
            $params[':delai_validation'] = $delai_validation;
        }

        $sql .= " WHERE numero_commande = :numero_commande";

        $stmt = $con->prepare($sql);
        $stmt->execute($params);

        if ($stmt->rowCount() > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Commande mise à jour avec succès'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Aucune commande trouvée'
            ]);
        }

    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

// Variables d'affichage
$rows = [];
$error = null;

// Vérification de l'authentification
if (!isset($_SESSION['utilisateur_id'])) {
    $error = 'Utilisateur non authentifié';
} else {
    try {
        // Requête SQL de base
        $sql = "SELECT c.*, a.titre, a.prix AS prix_vente, a.devise, a.photo, a.type_photo, u.nom_prenom
                FROM commandes c
                LEFT JOIN articles a ON a.article_id = c.article_id
                LEFT JOIN utilisateurs u ON u.utilisateur_id = c.utilisateur_id";

        $params = [];
        $conditions = [];

        if (!empty($boutique)) {
            $conditions[] = "c.boutique_id = :boutique";
            $params[':boutique'] = $boutique;
        }

        if (!empty($etat) && $etat !== 'all') {
            $mapEtat = [
                'enattente' => 'En attente',
                'validees' => 'Validée',
                'rejetees' => 'Rejetée',
                'litiges' => 'Litige'
            ];
            $etatValue = $mapEtat[$etat] ?? $etat;
            $conditions[] = "c.etat_commande = :etat";
            $params[':etat'] = $etatValue;
        }

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY c.date_commande DESC, c.heure_commande DESC LIMIT 200';

        $stmt = $con->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Filtrage par recherche texte
        if (!empty($searchText)) {
            $searchLower = strtolower($searchText);
            $rows = array_filter($rows, function($r) use ($searchLower) {
                return (isset($r['titre']) && strpos(strtolower($r['titre']), $searchLower) !== false) ||
                       (isset($r['nom_prenom']) && strpos(strtolower($r['nom_prenom']), $searchLower) !== false) ||
                       (isset($r['numero_commande']) && strpos(strtolower($r['numero_commande']), $searchLower) !== false) ||
                       (isset($r['etat_commande']) && strpos(strtolower($r['etat_commande']), $searchLower) !== false) ||
                       (isset($r['adresse_livraison']) && strpos(strtolower($r['adresse_livraison']), $searchLower) !== false);
            });
        }

        foreach ($rows as &$r) {
            if (!empty($r['photo'])) {
                $r['photo_base64'] = 'data:' . (!empty($r['type_photo']) ? $r['type_photo'] : 'image/jpeg') . ';base64,' . base64_encode($r['photo']);
            } else {
                $r['photo_base64'] = null;
            }
        }
        unset($r);
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | Commandes Clients</title>
    <!-- Bootstrap CSS -->
    <?php include 'config/content.php'; ?>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #fa4447;
            --success-color: #28a745;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
        }

        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .search-bar {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .tab-container {
            background: white;
            border-bottom: 1px solid #dee2e6;
        }

        .tab-button {
            padding: 8px 16px;
            border-radius: 8px;
            border: none;
            background: transparent;
            color: #374151;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .tab-button.active {
            background: var(--primary-color);
            color: white;
        }

        .card-commande {
            background: white;
            border-radius: 14px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border: none;
            margin-bottom: 16px;
            transition: transform 0.2s ease;
        }

        .card-commande:hover {
            transform: translateY(-2px);
        }

        .commande-image {
            width: 110px;
            height: 110px;
            border-right: 1px solid #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 10px;
        }

        .commande-image img {
            max-width: 90%;
            max-height: 90%;
            border-radius: 8px;
            object-fit: contain;
        }

        .image-placeholder {
            width: 100%;
            height: 100%;
            background: #f3f4f6;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ccc;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-en-attente {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-validee {
            background-color: #d4edda;
            color: #155724;
        }

        .status-rejetee {
            background-color: #f8d7da;
            color: #721c24;
        }

        .status-litige {
            background-color: #ffeaa7;
            color: #e17055;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            margin-top: 12px;
        }

        .action-button {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 10px 12px;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .validate-button {
            background: var(--success-color);
            color: white;
        }

        .validate-button:hover {
            background: #218838;
        }

        .reject-button {
            background: var(--danger-color);
            color: white;
        }

        .reject-button:hover {
            background: #c82333;
        }

        .processed-info {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            margin-top: 12px;
            padding: 8px;
            background: #f8f9fa;
            border-radius: 6px;
        }

        .search-info {
            background: #e3f2fd;
            padding: 8px 16px;
            border-radius: 8px;
            margin: 0 10px 8px 10px;
        }

        .floating-button {
            position: fixed;
            bottom: 30px;
            right: 20px;
            width: 50px;
            height: 50px;
            border-radius: 25px;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 8px rgba(0,0,0,0.3);
            z-index: 1000;
            border: none;
            cursor: pointer;
        }

        .date-input {
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: 16px;
            background: #f9fafb;
            cursor: pointer;
        }

        .date-info {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 12px;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #6b7280;
        }

        .loading-spinner {
            display: inline-block;
            width: 1rem;
            height: 1rem;
            border: 0.2em solid currentColor;
            border-right-color: transparent;
            border-radius: 50%;
            animation: spinner-border 0.75s linear infinite;
        }

        @keyframes spinner-border {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="container-fluid py-3">
        <!-- En-tête -->
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h4 class="mb-0">Mes commandes</h4>
            </div>
            <a style="float:right;" class="btn btn-outline-secondary me-2 d-flex align-items-center gap-2" 
               href="<?php echo rtrim((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER["PHP_SELF"]), '/'); ?>/app/CommandeClient">
                <i class="fas fa-arrow-left me-2"></i>Retour
            </a>
        </div>

        <!-- Formulaire principal -->
        <form method="post" id="mainForm">
            <input type="hidden" name="boutique" value="<?php echo htmlspecialchars($boutique ?? ''); ?>">
            <input type="hidden" name="etat" id="etatInput" value="<?php echo htmlspecialchars($etat); ?>">
            <input type="hidden" name="searchText" id="searchTextInput" value="<?php echo htmlspecialchars($searchText); ?>">

            <!-- Barre de recherche -->
            <div class="row mb-3">
                <div class="col-12">
                    <div class="search-bar p-3">
                        <div class="input-group">
                            <span class="input-group-text bg-transparent border-0">
                                <i class="fas fa-search text-muted"></i>
                            </span>
                            <input type="text" class="form-control border-0" name="searchText" 
                                   placeholder="Rechercher une commande..." 
                                   value="<?php echo htmlspecialchars($searchText); ?>"
                                   onkeyup="document.getElementById('searchTextInput').value = this.value;">
                            <?php if ($searchText): ?>
                                <button type="button" class="btn border-0" onclick="clearSearch()">
                                    <i class="fas fa-times-circle text-muted"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Onglets -->
            <div class="row mb-3">
                <div class="col-12">
                    <div class="tab-container">
                        <div class="d-flex overflow-auto py-3 px-2">
                            <?php
                            $tabs = [
                                ['key' => 'all', 'label' => 'Toutes'],
                                ['key' => 'enattente', 'label' => 'En attente'],
                                ['key' => 'validees', 'label' => 'Validées'],
                                ['key' => 'rejetees', 'label' => 'Rejetées'],
                                ['key' => 'litiges', 'label' => 'Litiges'],
                            ];
                            foreach ($tabs as $tabItem):
                                $active = $etat === $tabItem['key'] || ($tabItem['key'] === 'all' && empty($etat));
                            ?>
                                <button type="submit" name="etat" value="<?php echo $tabItem['key']; ?>" 
                                        class="tab-button me-2 <?php echo $active ? 'active' : ''; ?>">
                                    <?php echo $tabItem['label']; ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <!-- Indicateur de recherche -->
        <?php if ($searchText): ?>
            <div class="row mb-3">
                <div class="col-12">
                    <div class="search-info">
                        <span><?php echo count($rows); ?> commande(s) trouvée(s) pour "<?php echo htmlspecialchars($searchText); ?>"</span>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Messages d'erreur -->
        <?php if ($error): ?>
            <div class="alert alert-danger">Erreur : <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Liste des commandes -->
        <div class="row">
            <div class="col-12">
                <?php if (empty($rows) && !$error): ?>
                    <div class="empty-state">
                        <i class="fas <?php echo $etat === 'litiges' ? 'fa-exclamation-triangle' : 'fa-search'; ?> fa-3x mb-3 text-muted"></i>
                        <p class="fs-5">
                            <?php 
                            if ($searchText) {
                                echo 'Aucune commande trouvée pour votre recherche';
                            } else {
                                echo $etat === 'litiges' ? 'Aucun litige trouvé' : 'Aucune commande trouvée';
                            }
                            ?>
                        </p>
                        <?php if ($searchText): ?>
                            <button class="btn btn-outline-secondary mt-2" onclick="clearSearch()">
                                Effacer la recherche
                            </button>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <?php foreach ($rows as $r): 
                        $isEnAttente = stripos($r['etat_commande'] ?? '', 'en attente') !== false;
                        $statusClass = 'status-en-attente';
                        if (stripos($r['etat_commande'] ?? '', 'validée') !== false) $statusClass = 'status-validee';
                        if (stripos($r['etat_commande'] ?? '', 'rejetée') !== false) $statusClass = 'status-rejetee';
                        if (stripos($r['etat_commande'] ?? '', 'litige') !== false) $statusClass = 'status-litige';
                    ?>
                        <div class="card card-commande">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-auto">
                                        <div class="commande-image">
                                            <?php if (!empty($r['photo_base64'])): ?>
                                                <img src="<?php echo $r['photo_base64']; ?>" alt="<?php echo htmlspecialchars($r['titre'] ?? ''); ?>">
                                            <?php else: ?>
                                                <div class="image-placeholder">
                                                    <i class="fas fa-image fa-2x"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col">
                                        <h6 class="card-title fw-bold"><?php echo htmlspecialchars($r['titre'] ?? 'Article inconnu'); ?></h6>
                                        <p class="card-text text-danger fw-bold fs-6 mb-2">
                                            <?php 
                                            if (!empty($r['montant_commande'])) {
                                                echo number_format((float)$r['montant_commande'], 0, ',', ' ') . ' ' . htmlspecialchars($r['devise'] ?? '');
                                            } elseif (!empty($r['prix_commande'])) {
                                                echo number_format((float)$r['prix_commande'], 0, ',', ' ') . ' ' . htmlspecialchars($r['devise'] ?? '');
                                            } else {
                                                echo 'Prix indisponible';
                                            }
                                            ?>
                                        </p>
                                        
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <small class="text-muted">Prix : <?php echo !empty($r['prix_commande']) ? number_format((float)$r['prix_commande'], 0, ',', ' ') : '—'; ?></small>
                                            <small class="text-muted">Qté : <?php echo !empty($r['quantite_commande']) ? number_format((float)$r['quantite_commande'], 0, ',', ' ') : '—'; ?></small>
                                            <span class="status-badge <?php echo $statusClass; ?>">
                                                <?php echo htmlspecialchars($r['etat_commande'] ?? '—'); ?>
                                            </span>
                                        </div>

                                        <p class="card-text mb-1">
                                            <i class="fas fa-user me-1"></i>
                                            <?php echo htmlspecialchars($r['nom_prenom'] ?? $r['utilisateur_id'] ?? 'Client inconnu'); ?>
                                        </p>
                                        <p class="card-text text-muted small mb-1">
                                            <i class="fas fa-calendar me-1"></i>
                                            <?php echo htmlspecialchars($r['date_commande'] ?? ''); ?> • <?php echo htmlspecialchars($r['heure_commande'] ?? ''); ?>
                                        </p>

                                        <?php if (!empty($r['adresse_livraison'])): ?>
                                            <p class="card-text text-muted small mb-1">
                                                <i class="fas fa-map-marker-alt me-1"></i>
                                                <?php echo htmlspecialchars($r['adresse_livraison']); ?>
                                            </p>
                                        <?php endif; ?>

                                        <?php if (!empty($r['numero_commande'])): ?>
                                            <p class="card-text text-muted small mb-2">
                                                Commande #: <?php echo htmlspecialchars($r['numero_commande']); ?>
                                            </p>
                                        <?php endif; ?>

                                        <?php if ($isEnAttente): ?>
                                            <div class="action-buttons">
                                                <button class="action-button validate-button" 
                                                        onclick="handleValider(<?php echo htmlspecialchars(json_encode($r)); ?>)">
                                                    <i class="fas fa-check-circle"></i>Valider
                                                </button>
                                                <button class="action-button reject-button" 
                                                        onclick="handleRejeter('<?php echo htmlspecialchars($r['numero_commande']); ?>')">
                                                    <i class="fas fa-times-circle"></i>Rejeter
                                                </button>
                                            </div>
                                        <?php else: ?>
                                            <div class="processed-info">
                                                <i class="fas <?php 
                                                    echo stripos($r['etat_commande'] ?? '', 'validée') !== false ? 'fa-check-double' : 
                                                         (stripos($r['etat_commande'] ?? '', 'rejetée') !== false ? 'fa-times-circle' : 'fa-exclamation-triangle');
                                                ?> me-1" style="color: <?php 
                                                    echo stripos($r['etat_commande'] ?? '', 'validée') !== false ? '#28a745' : 
                                                         (stripos($r['etat_commande'] ?? '', 'rejetée') !== false ? '#dc3545' : '#e17055');
                                                ?>"></i>
                                                <span style="color: <?php 
                                                    echo stripos($r['etat_commande'] ?? '', 'validée') !== false ? '#28a745' : 
                                                         (stripos($r['etat_commande'] ?? '', 'rejetée') !== false ? '#dc3545' : '#e17055');
                                                ?>">
                                                    <?php echo htmlspecialchars($r['etat_commande'] ?? '—'); ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Bouton flottant -->
        <button class="floating-button" onclick="navigateToMesCommandes()">
            <i class="far fa-copy"></i>
        </button>
    </div>

    <!-- Modal de validation -->
    <div class="modal fade" id="validationModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Valider la commande</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-3">Veuillez sélectionner la date de livraison prévue :</p>
                    
                    <div class="date-input mb-3" onclick="document.getElementById('datePicker').showPicker()">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-calendar text-danger me-3"></i>
                            <span id="selectedDateText"></span>
                        </div>
                    </div>

                    <input type="date" class="form-control d-none" id="datePicker" 
                           onchange="updateSelectedDate(this.value)">

                    <div class="date-info">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">Date de livraison :</span>
                            <span class="fw-bold" id="deliveryDateText"></span>
                        </div>
                    </div>

                    <div class="date-info">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">Délai de validation :</span>
                            <span class="fw-bold" id="validationDelayText"></span>
                        </div>
                        <small class="text-muted">(Livraison + 3 jours)</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-success" id="confirmValidationBtn" onclick="confirmValidation()">
                        <i class="fas fa-check-circle me-2"></i>Confirmer
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        let selectedCommande = null;
        let dateLivraison = new Date();
        let delaiValidation = null;

        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            updateDateDisplay();
        });

        function clearSearch() {
            document.querySelector('input[name="searchText"]').value = '';
            document.getElementById('searchTextInput').value = '';
            document.getElementById('mainForm').submit();
        }

        function handleValider(commande) {
            selectedCommande = commande;
            dateLivraison = new Date();
            updateDateDisplay();
            
            const modal = new bootstrap.Modal(document.getElementById('validationModal'));
            modal.show();
        }

        function handleRejeter(numeroCommande) {
            if (confirm(`Voulez-vous rejeter la commande #${numeroCommande} ?`)) {
                updateCommandeStatus(numeroCommande, 'Rejetée');
            }
        }

        function updateSelectedDate(dateString) {
            dateLivraison = new Date(dateString);
            updateDateDisplay();
        }

        function updateDateDisplay() {
            if (dateLivraison) {
                // Calculer le délai de validation (date livraison + 3 jours)
                delaiValidation = new Date(dateLivraison);
                delaiValidation.setDate(delaiValidation.getDate() + 3);

                // Mettre à jour l'affichage
                document.getElementById('selectedDateText').textContent = formatDisplayDate(dateLivraison);
                document.getElementById('deliveryDateText').textContent = formatDisplayDate(dateLivraison);
                document.getElementById('validationDelayText').textContent = formatDisplayDate(delaiValidation);
                
                // Mettre à jour le champ date
                document.getElementById('datePicker').value = formatDate(dateLivraison);
            }
        }

        function confirmValidation() {
            if (!selectedCommande) return;
            
            if (confirm(`Voulez-vous valider la commande #${selectedCommande.numero_commande} avec la date de livraison du ${formatDisplayDate(dateLivraison)} ?`)) {
                updateCommandeStatus(
                    selectedCommande.numero_commande, 
                    'En cours', 
                    dateLivraison, 
                    delaiValidation
                );
                
                const modal = bootstrap.Modal.getInstance(document.getElementById('validationModal'));
                modal.hide();
            }
        }

        function updateCommandeStatus(commandeId, newStatus, dateLivraison = null, delaiValidation = null) {
            const formData = new FormData();
            formData.append('action', 'update_commande');
            formData.append('numero_commande', commandeId);
            formData.append('etat', newStatus);
            
            if (dateLivraison) {
                formData.append('date_livraison', formatDate(dateLivraison));
            }
            if (delaiValidation) {
                formData.append('delai_validation', formatDate(delaiValidation));
            }

            // Afficher un indicateur de chargement
            const buttons = document.querySelectorAll('.action-button');
            buttons.forEach(btn => btn.disabled = true);

            fetch(window.location.href, {
    method: 'POST',
    body: formData
})
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Succès: ' + (result.message || `Commande ${newStatus.toLowerCase()} avec succès`));
                    location.reload();
                } else {
                    alert('Erreur: ' + (result.message || 'Erreur lors de la mise à jour'));
                }
            })
            .catch(error => {
                alert('Erreur: Impossible de mettre à jour la commande');
                console.error('Erreur update status:', error);
            })
            .finally(() => {
                buttons.forEach(btn => btn.disabled = false);
            });
        }

        // Fonctions utilitaires
        function formatDate(date) {
            return date.toISOString().split('T')[0];
        }

        function formatDisplayDate(date) {
            return date.toLocaleDateString('fr-FR');
        }

        function navigateToMesCommandes() {
            window.location.href = 'MesCommandes';
        }
    </script>

</body>
</html>