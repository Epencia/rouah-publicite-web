<?php
// PARTIE PHP - API intégrée
// Ce code s'exécute uniquement si le paramètre GET 'numero_carte' est présent
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['numero_carte'])) {
    
    // Configuration des headers pour l'API
    header("Content-Type: application/json; charset=UTF-8");
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization");
    
    // Récupérer le numéro de carte
    $numero_carte = $_GET['numero_carte'];
    
    // Vérifier si le numéro de carte ne contient que des chiffres
    if (!preg_match('/^\d+$/', $numero_carte)) {
        echo json_encode([
            'success' => false,
            'message' => 'Le numéro de carte doit contenir uniquement des chiffres'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    try {
        // CONFIGURATION DE LA CONNEXION PDO
        // À ADAPTER SELON VOTRE ENVIRONNEMENT
        $host = 'localhost';
        $dbname = 'rouah';
        $username = 'root';
        $password = '';
        
        // Création de la connexion PDO
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
        
        // 1. Vérifier si la carte existe et récupérer l'utilisateur_id
        $sqlCartes = "SELECT utilisateur_id FROM cartes WHERE numero_carte = :numero_carte";
        $stmtCartes = $pdo->prepare($sqlCartes);
        $stmtCartes->execute(['numero_carte' => $numero_carte]);
        $carte = $stmtCartes->fetch();
        
        if (!$carte) {
            echo json_encode([
                'success' => false,
                'message' => 'Carte non trouvée'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        $utilisateur_id = $carte['utilisateur_id'];
        
        // 2. Récupérer les informations de la carte (nom, date de naissance)
        $sqlCarteInfo = "SELECT nom_prenom, date_naissance, lieu_naissance FROM cartes WHERE utilisateur_id = :utilisateur_id";
        $stmtCarteInfo = $pdo->prepare($sqlCarteInfo);
        $stmtCarteInfo->execute(['utilisateur_id' => $utilisateur_id]);
        $infoCarte = $stmtCarteInfo->fetch();
        
        // 3. Récupérer les registres (diplômes) avec jointure sur sociétés
        $sqlRegistres = "
            SELECT 
                r.code,
                r.matricule,
                r.titre,
                r.diplome,
                r.categorie,
                r.niveau,
                r.annee,
                r.qrcode,
                r.observation as description,
                DATE_FORMAT(r.date, '%d %M %Y') as date_formatted,
                r.signature,
                s.nom_societe as organisme,
                s.logo_societe,
                s.type_logo,
                r.fonction
            FROM registres r
            LEFT JOIN societes s ON r.organisme = s.code_societe
            WHERE r.utilisateur_id = :utilisateur_id
            AND r.etat = 'Actif'
            ORDER BY r.date DESC
        ";
        
        $stmtRegistres = $pdo->prepare($sqlRegistres);
        $stmtRegistres->execute(['utilisateur_id' => $utilisateur_id]);
        $registres = $stmtRegistres->fetchAll();
        
        if (empty($registres)) {
            echo json_encode([
                'success' => false,
                'message' => 'Aucun diplôme trouvé pour cette carte'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        // 4. Formater les données pour la réponse
        $resultats = [];
        foreach ($registres as $registre) {
            // Convertir le logo en base64 s'il existe
            $logoBase64 = null;
            if (!empty($registre['logo_societe'])) {
                $logoBase64 = base64_encode($registre['logo_societe']);
            }
            
            $resultats[] = [
                'id' => $registre['code'],
                'matricule' => $registre['matricule'],
                'titre' => $registre['titre'],
                'diplome' => $registre['diplome'],
                'categorie' => $registre['categorie'],
                'niveau' => $registre['niveau'],
                'annee' => $registre['annee'],
                'qrcode' => $registre['qrcode'],
                'description' => $registre['description'] ?? "Nous certifions par la présente que l'intéressé a suivi avec succès le programme de formation.",
                'date' => $registre['date_formatted'],
                'signature' => $registre['signature'],
                'fonction' => $registre['fonction'] ?? '',
                'organisme' => $registre['organisme'],
                'nom_prenom' => $infoCarte['nom_prenom'] ?? '',
                'date_naissance' => $infoCarte['date_naissance'] ?? '',
                'lieu_naissance' => $infoCarte['lieu_naissance'] ?? '',
                'logo_societe' => $logoBase64,
                'type_logo' => $registre['type_logo'] ?? ''
            ];
        }
        
        // 5. Retourner la réponse JSON
        echo json_encode([
            'success' => true,
            'message' => 'Diplômes récupérés avec succès',
            'data' => $resultats,
            'carte_info' => $infoCarte
        ], JSON_UNESCAPED_UNICODE);
        
    } catch (PDOException $e) {
        // Gestion des erreurs PDO
        error_log("Erreur PDO: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Erreur de connexion à la base de données'
        ], JSON_UNESCAPED_UNICODE);
    } catch (Exception $e) {
        // Gestion des autres erreurs
        error_log("Erreur: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Une erreur est survenue'
        ], JSON_UNESCAPED_UNICODE);
    }
    
    // Arrêter l'exécution pour que seule la réponse JSON soit envoyée
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scanner de Diplômes</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- QR Scanner Library -->
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    
    <style>
        :root {
            --primary-color: #cfa24e;
            --secondary-color: #2c3e50;
            --accent-color: #fa4447;
        }
        
        body {
            background-color: #f5f5f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
        }
        
        /* Home Screen */
        .home-screen {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .home-content {
            max-width: 500px;
            text-align: center;
        }
        
        .home-icon {
            color: var(--primary-color);
            font-size: 100px;
            margin-bottom: 30px;
        }
        
        .home-title {
            color: var(--secondary-color);
            font-weight: 700;
            margin-bottom: 15px;
            font-size: 2rem;
        }
        
        .home-subtitle {
            color: #666;
            line-height: 1.6;
            margin-bottom: 40px;
            font-size: 1.1rem;
        }
        
        /* Scanner Screen */
        .scanner-screen {
            display: none;
            min-height: 100vh;
            position: relative;
            background-color: #000;
            overflow: hidden;
        }
        
        #reader {
            width: 100%;
            height: 100vh;
            position: relative;
        }
        
        .scanner-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 10;
        }
        
        .scanner-frame {
            width: 280px;
            height: 280px;
            border: 2px solid white;
            border-radius: 15px;
            position: relative;
            margin: 20px;
            background: transparent;
        }
        
        .scanner-corner {
            position: absolute;
            width: 40px;
            height: 40px;
            border-color: var(--primary-color);
        }
        
        .corner-tl {
            top: -2px;
            left: -2px;
            border-top: 4px solid;
            border-left: 4px solid;
            border-top-left-radius: 10px;
        }
        
        .corner-tr {
            top: -2px;
            right: -2px;
            border-top: 4px solid;
            border-right: 4px solid;
            border-top-right-radius: 10px;
        }
        
        .corner-bl {
            bottom: -2px;
            left: -2px;
            border-bottom: 4px solid;
            border-left: 4px solid;
            border-bottom-left-radius: 10px;
        }
        
        .corner-br {
            bottom: -2px;
            right: -2px;
            border-bottom: 4px solid;
            border-right: 4px solid;
            border-bottom-right-radius: 10px;
        }
        
        .scanner-controls {
            position: absolute;
            top: 30px;
            left: 0;
            width: 100%;
            display: flex;
            justify-content: space-around;
            padding: 0 30px;
            z-index: 20;
        }
        
        .camera-btn {
            background-color: rgba(207, 162, 78, 0.9);
            width: 60px;
            height: 60px;
            border-radius: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 28px;
            border: none;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .camera-btn:hover {
            background-color: rgba(207, 162, 78, 1);
            transform: scale(1.05);
        }
        
        .scanner-instruction {
            position: absolute;
            bottom: 120px;
            color: white;
            font-weight: 600;
            font-size: 18px;
            background-color: rgba(0, 0, 0, 0.7);
            padding: 10px 20px;
            border-radius: 20px;
            text-align: center;
        }
        
        /* Loading States */
        .loading-overlay {
            position: absolute;
            bottom: 70px;
            background-color: rgba(255, 255, 255, 0.95);
            padding: 12px 20px;
            border-radius: 25px;
            border: 2px solid var(--primary-color);
            color: var(--secondary-color);
            font-weight: bold;
            font-size: 16px;
        }
        
        /* Diplôme Card */
        .diploma-card {
            background-color: white;
            border: 3px solid var(--primary-color);
            border-radius: 10px;
            padding: 25px;
            position: relative;
            max-width: 600px;
            margin: 20px auto;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        .decor-corner {
            position: absolute;
            width: 30px;
            height: 30px;
            border-color: var(--primary-color);
        }
        
        .decor-tl {
            top: 4px;
            left: 4px;
            border-top: 3px solid;
            border-left: 3px solid;
            border-top-left-radius: 8px;
        }
        
        .decor-tr {
            top: 4px;
            right: 4px;
            border-top: 3px solid;
            border-right: 3px solid;
            border-top-right-radius: 8px;
        }
        
        .decor-bl {
            bottom: 4px;
            left: 4px;
            border-bottom: 3px solid;
            border-left: 3px solid;
            border-bottom-left-radius: 8px;
        }
        
        .decor-br {
            bottom: 4px;
            right: 4px;
            border-bottom: 3px solid;
            border-right: 3px solid;
            border-bottom-right-radius: 8px;
        }
        
        .diploma-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .diploma-logo, .diploma-seal {
            width: 60px;
            height: 60px;
            object-fit: contain;
            border-radius: 5px;
        }
        
        .diploma-title {
            flex: 1;
            text-align: center;
            color: var(--primary-color);
            font-weight: 900;
            font-size: 1.4rem;
            margin: 0 15px;
        }
        
        .diploma-subtitle {
            text-align: center;
            color: #666;
            font-size: 0.95rem;
            margin-bottom: 15px;
            line-height: 1.5;
        }
        
        .diploma-name {
            text-align: center;
            color: var(--primary-color);
            font-weight: 900;
            font-size: 1.6rem;
            margin-bottom: 8px;
        }
        
        .diploma-info {
            text-align: center;
            color: #666;
            font-size: 0.9rem;
            font-style: italic;
            margin-bottom: 20px;
            line-height: 1.4;
        }
        
        .diploma-description {
            text-align: center;
            color: #444;
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 25px;
            padding: 0 10px;
        }
        
        .diploma-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        
        .diploma-qr {
            width: 70px;
            padding: 5px;
            background: white;
            border-radius: 5px;
        }
        
        .diploma-date {
            flex: 1;
            text-align: center;
            color: #666;
            font-size: 0.85rem;
            font-weight: 500;
            padding: 0 10px;
        }
        
        .diploma-signature {
            text-align: center;
            min-width: 80px;
        }
        
        .signature-label {
            font-size: 0.9rem;
            color: #666;
            font-weight: 500;
            margin-bottom: 3px;
        }
        
        .signature-name {
            font-size: 0.8rem;
            color: #666;
            font-style: italic;
        }
        
        /* Modal */
        .results-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: white;
            z-index: 1000;
            overflow-y: auto;
        }
        
        .modal-header-custom {
            background-color: var(--secondary-color);
            border-bottom: 3px solid var(--primary-color);
            padding: 15px 20px;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .search-container {
            background-color: #f8f9fa;
            border-bottom: 1px solid #e9ecef;
            padding: 15px 20px;
            position: sticky;
            top: 73px;
            z-index: 90;
        }
        
        .search-box {
            border-radius: 10px;
            border: 1px solid #ddd;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }
        
        .search-box input:focus {
            box-shadow: none;
            border-color: var(--primary-color);
        }
        
        /* Error States */
        .error-container {
            min-height: 100vh;
            display: none;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
            text-align: center;
        }
        
        .error-icon {
            color: var(--accent-color);
            font-size: 80px;
            margin-bottom: 20px;
        }
        
        .error-text {
            color: #333;
            font-weight: 700;
            font-size: 1.8rem;
            margin-bottom: 10px;
        }
        
        .error-subtext {
            color: #666;
            text-align: center;
            line-height: 1.4;
            max-width: 400px;
            margin-bottom: 20px;
        }
        
        /* Buttons */
        .btn-custom-primary {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 15px 30px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn-custom-primary:hover {
            background-color: #b88d3e;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(207, 162, 78, 0.3);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .scanner-frame {
                width: 250px;
                height: 250px;
            }
            
            .scanner-controls {
                top: 20px;
                padding: 0 20px;
            }
            
            .camera-btn {
                width: 50px;
                height: 50px;
                font-size: 24px;
            }
            
            .scanner-instruction {
                bottom: 100px;
                font-size: 16px;
                padding: 8px 16px;
            }
            
            .diploma-card {
                margin: 10px;
                padding: 15px;
            }
            
            .diploma-footer {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .diploma-qr, .diploma-date, .diploma-signature {
                width: 100%;
            }
            
            .home-title {
                font-size: 1.8rem;
            }
            
            .home-subtitle {
                font-size: 1rem;
            }
        }
        
        @media (max-width: 480px) {
            .scanner-frame {
                width: 220px;
                height: 220px;
            }
            
            .home-icon {
                font-size: 80px;
            }
            
            .home-title {
                font-size: 1.5rem;
            }
        }
        
        /* Animation */
        @keyframes scan {
            0% { top: 10%; }
            50% { top: 90%; }
            100% { top: 10%; }
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        
        ::-webkit_scrollbar-track {
            background: #f1f1f1;
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 4px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #b88d3e;
        }
    </style>
</head>
<body>
    <!-- Home Screen -->
    <div id="homeScreen" class="home-screen">
        <div class="home-content">
            <i class="fas fa-certificate home-icon"></i>
            <h1 class="home-title">Scanner de Diplômes</h1>
            <p class="home-subtitle">
                Scannez le QR code de votre carte d'identité pour accéder à vos diplômes et certificats officiels
            </p>
            <button id="startScannerBtn" class="btn btn-custom-primary">
                <i class="fas fa-qrcode"></i>
                <span>Démarrer le Scanner</span>
            </button>
            <div class="mt-4">
                <small class="text-muted">
                    <i class="fas fa-info-circle me-1"></i>
                    L'application nécessite l'accès à votre caméra pour scanner les QR codes
                </small>
            </div>
        </div>
    </div>
    
    <!-- Scanner Screen -->
    <div id="scannerScreen" class="scanner-screen">
        <div id="reader"></div>
        <div class="scanner-overlay">
            <div class="scanner-controls">
                <button id="switchCameraBtn" class="camera-btn" title="Changer de caméra">
                    <i class="fas fa-camera-rotate"></i>
                </button>
                <button id="toggleTorchBtn" class="camera-btn" title="Activer/Désactiver le flash">
                    <i class="fas fa-lightbulb"></i>
                </button>
                <button id="stopScannerBtn" class="camera-btn" title="Arrêter le scanner">
                    <i class="fas fa-stop"></i>
                </button>
            </div>
            
            <div class="scanner-frame">
                <div class="scanner-corner corner-tl"></div>
                <div class="scanner-corner corner-tr"></div>
                <div class="scanner-corner corner-bl"></div>
                <div class="scanner-corner corner-br"></div>
                
                <!-- Animation laser -->
                <div class="laser-line" style="
                    position: absolute;
                    top: 50%;
                    left: 0;
                    width: 100%;
                    height: 2px;
                    background: linear-gradient(90deg, transparent, var(--primary-color), transparent);
                    animation: scan 2s linear infinite;
                "></div>
            </div>
            
            <div class="scanner-instruction">
                <i class="fas fa-hand-point-up me-2"></i>
                Pointez la caméra vers le QR Code
            </div>
            
            <div id="loadingOverlay" class="loading-overlay" style="display: none;">
                <i class="fas fa-spinner fa-spin me-2"></i>
                Chargement des données...
            </div>
            
            <div id="codeDisplay" class="loading-overlay" style="display: none;">
                <i class="fas fa-check-circle me-2 text-success"></i>
                Code détecté: <span id="scannedCode" class="fw-bold"></span>
            </div>
        </div>
    </div>
    
    <!-- Results Modal -->
    <div id="resultsModal" class="results-modal">
        <div class="modal-header-custom d-flex justify-content-between align-items-center">
            <div>
                <h5 class="modal-title text-white m-0">
                    <i class="fas fa-graduation-cap me-2"></i>
                    Diplômes Trouvés (<span id="resultsCount">0</span>)
                </h5>
                <small class="text-white-50">Code scanné: <span id="modalScannedCode" class="fw-bold"></span></small>
            </div>
            <button id="closeModalBtn" class="btn btn-link text-white p-0" style="font-size: 28px;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <div class="search-container">
            <div class="input-group search-box">
                <span class="input-group-text bg-white border-0 py-3">
                    <i class="fas fa-search text-secondary"></i>
                </span>
                <input type="text" id="searchInput" class="form-control border-0 py-3" 
                       placeholder="Rechercher par nom, matricule, diplôme...">
                <button id="clearSearchBtn" class="btn btn-link text-secondary border-0 py-3" style="display: none;">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>
            <div id="searchInfo" class="mt-2 ps-2" style="display: none;">
                <small class="text-secondary fst-italic">
                    <i class="fas fa-filter me-1"></i>
                    <span id="searchResultsCount">0</span> résultat(s) trouvé(s)
                </small>
            </div>
        </div>
        
        <div class="modal-body p-4" style="min-height: calc(100vh - 200px);">
            <div id="resultsContainer" class="container"></div>
            
            <div id="noResults" class="text-center py-5" style="display: none;">
                <i class="fas fa-search text-secondary mb-3" style="font-size: 60px;"></i>
                <h5 class="text-secondary mb-2" id="noResultsText">Aucun diplôme trouvé</h5>
                <p class="text-muted mb-4">Essayez avec un autre code QR ou vérifiez vos informations</p>
                <button id="clearSearchBtn2" class="btn btn-outline-secondary" style="display: none;">
                    <i class="fas fa-times me-2"></i>Effacer la recherche
                </button>
            </div>
            
            <div id="loadingResults" class="text-center py-5" style="display: none;">
                <div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;" role="status">
                    <span class="visually-hidden">Chargement...</span>
                </div>
                <h5 class="text-secondary">Chargement des diplômes...</h5>
                <p class="text-muted">Veuillez patienter pendant que nous récupérons vos informations</p>
            </div>
        </div>
        
        <div class="modal-footer border-top py-3 px-4 bg-light">
            <button id="scanAgainBtn" class="btn w-100 btn-custom-primary">
                <i class="fas fa-camera"></i>
                <span>Scanner un autre QR Code</span>
            </button>
        </div>
    </div>
    
    <!-- Error Screen -->
    <div id="errorScreen" class="error-container">
        <i class="fas fa-video-slash error-icon"></i>
        <h2 class="error-text">Accès à la caméra refusé</h2>
        <p class="error-subtext">
            Pour utiliser le scanner de QR codes, vous devez autoriser l'accès à votre caméra.
            Vérifiez les paramètres de votre navigateur et réessayez.
        </p>
        <button id="retryCameraBtn" class="btn btn-custom-primary mt-3">
            <i class="fas fa-redo me-2"></i>Réessayer
        </button>
        <button id="goHomeBtn" class="btn btn-outline-secondary mt-3">
            <i class="fas fa-home me-2"></i>Retour à l'accueil
        </button>
    </div>

    <script>
        // Configuration
        const API_URL = window.location.href; // Utilise l'URL actuelle pour l'API
        
        // Variables d'état
        let scanner = null;
        let currentCameraId = null;
        let isTorchOn = false;
        let currentData = [];
        let filteredData = [];
        let hasCameraPermission = false;
        let cameras = [];
        let currentCameraIndex = 0;
        let isScanning = false;
        
        // Éléments DOM
        const homeScreen = document.getElementById('homeScreen');
        const scannerScreen = document.getElementById('scannerScreen');
        const resultsModal = document.getElementById('resultsModal');
        const errorScreen = document.getElementById('errorScreen');
        
        // Boutons
        const startScannerBtn = document.getElementById('startScannerBtn');
        const switchCameraBtn = document.getElementById('switchCameraBtn');
        const toggleTorchBtn = document.getElementById('toggleTorchBtn');
        const stopScannerBtn = document.getElementById('stopScannerBtn');
        const closeModalBtn = document.getElementById('closeModalBtn');
        const scanAgainBtn = document.getElementById('scanAgainBtn');
        const retryCameraBtn = document.getElementById('retryCameraBtn');
        const goHomeBtn = document.getElementById('goHomeBtn');
        
        // Recherche
        const searchInput = document.getElementById('searchInput');
        const clearSearchBtn = document.getElementById('clearSearchBtn');
        const clearSearchBtn2 = document.getElementById('clearSearchBtn2');
        
        // Containers
        const resultsContainer = document.getElementById('resultsContainer');
        const noResults = document.getElementById('noResults');
        const loadingResults = document.getElementById('loadingResults');
        const searchInfo = document.getElementById('searchInfo');
        
        // Textes
        const resultsCount = document.getElementById('resultsCount');
        const searchResultsCount = document.getElementById('searchResultsCount');
        const noResultsText = document.getElementById('noResultsText');
        const scannedCode = document.getElementById('scannedCode');
        const modalScannedCode = document.getElementById('modalScannedCode');
        const codeDisplay = document.getElementById('codeDisplay');
        const loadingOverlay = document.getElementById('loadingOverlay');
        
        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Application initialisée');
            
            // Vérifier l'accès à la caméra
            checkCameraPermission();
            
            // Événements
            startScannerBtn.addEventListener('click', startScanner);
            switchCameraBtn.addEventListener('click', switchCamera);
            toggleTorchBtn.addEventListener('click', toggleTorch);
            stopScannerBtn.addEventListener('click', stopScannerAndGoHome);
            closeModalBtn.addEventListener('click', closeModal);
            scanAgainBtn.addEventListener('click', resetScan);
            retryCameraBtn.addEventListener('click', checkCameraPermission);
            goHomeBtn.addEventListener('click', () => showScreen(homeScreen));
            
            // Recherche
            searchInput.addEventListener('input', handleSearch);
            clearSearchBtn.addEventListener('click', clearSearch);
            clearSearchBtn2.addEventListener('click', clearSearch);
            
            // Initialiser le scanner
            initScanner();
            
            // Ajouter le style pour l'animation laser
            const style = document.createElement('style');
            style.textContent = `
                @keyframes scan {
                    0% { top: 10%; }
                    50% { top: 90%; }
                    100% { top: 10%; }
                }
                
                @keyframes blink {
                    0%, 100% { opacity: 1; }
                    50% { opacity: 0.3; }
                }
                
                /* Style pour l'élément vidéo du scanner */
                #reader video {
                    width: 100% !important;
                    height: 100% !important;
                    object-fit: cover !important;
                }
                
                #reader {
                    position: relative;
                    width: 100%;
                    height: 100vh;
                }
                
                #reader > div:first-child {
                    width: 100% !important;
                    height: 100% !important;
                }
            `;
            document.head.appendChild(style);
        });
        
        // Vérifier l'accès à la caméra
        async function checkCameraPermission() {
            try {
                console.log('Vérification des permissions caméra...');
                const stream = await navigator.mediaDevices.getUserMedia({ 
                    video: true
                });
                
                // Arrêter le flux pour économiser les ressources
                stream.getTracks().forEach(track => track.stop());
                
                hasCameraPermission = true;
                showScreen(homeScreen);
                console.log('Permission caméra accordée');
            } catch (error) {
                console.error('Erreur caméra:', error);
                hasCameraPermission = false;
                showScreen(errorScreen);
                
                let errorMessage = "Impossible d'accéder à la caméra. ";
                
                if (error.name === 'NotAllowedError') {
                    errorMessage += "L'accès a été refusé. Veuillez autoriser l'accès à la caméra dans les paramètres de votre navigateur.";
                } else if (error.name === 'NotFoundError') {
                    errorMessage += "Aucune caméra n'a été détectée.";
                } else if (error.name === 'NotSupportedError') {
                    errorMessage += "Votre navigateur ne supporte pas l'accès à la caméra.";
                } else {
                    errorMessage += "Erreur: " + error.message;
                }
                
                document.querySelector('.error-subtext').textContent = errorMessage;
            }
        }
        
        // Initialiser le scanner
        function initScanner() {
            if (!window.Html5Qrcode) {
                console.error('Bibliothèque Html5Qrcode non chargée');
                showError('Erreur: Le scanner de QR code n\'est pas disponible. Veuillez recharger la page.');
                return;
            }
            
            scanner = new Html5Qrcode("reader");
            console.log('Scanner initialisé');
        }
        
        // Démarrer le scanner
        async function startScanner() {
            console.log('Démarrage du scanner...');
            
            if (!hasCameraPermission) {
                await checkCameraPermission();
                if (!hasCameraPermission) return;
            }
            
            try {
                // Afficher d'abord l'écran du scanner
                showScreen(scannerScreen);
                codeDisplay.style.display = 'none';
                loadingOverlay.style.display = 'none';
                
                // Nettoyer le conteneur du scanner
                document.getElementById('reader').innerHTML = '';
                
                // Obtenir les caméras disponibles
                cameras = await Html5Qrcode.getCameras();
                console.log('Caméras disponibles:', cameras);
                
                if (cameras && cameras.length > 0) {
                    // Trouver la caméra arrière par défaut
                    let backCameraIndex = -1;
                    for (let i = 0; i < cameras.length; i++) {
                        const label = cameras[i].label.toLowerCase();
                        if (label.includes('back') || 
                            label.includes('rear') || 
                            label.includes('arrière') ||
                            label.includes('environment')) {
                            backCameraIndex = i;
                            break;
                        }
                    }
                    
                    currentCameraIndex = backCameraIndex >= 0 ? backCameraIndex : 0;
                    currentCameraId = cameras[currentCameraIndex].id;
                    
                    console.log('Caméra sélectionnée:', cameras[currentCameraIndex].label, 'ID:', currentCameraId);
                    
                    // Configurer le scanner avec des paramètres optimisés pour la qualité vidéo
                    const config = {
                        fps: 30,
                        qrbox: { 
                            width: 250, 
                            height: 250 
                        },
                        aspectRatio: 1.777778,
                        disableFlip: false
                    };
                    
                    // Options vidéo pour une meilleure qualité
                    const videoConstraints = {
                        facingMode: backCameraIndex >= 0 ? "environment" : "user",
                        width: { min: 640, ideal: 1280, max: 1920 },
                        height: { min: 480, ideal: 720, max: 1080 },
                        frameRate: { ideal: 30, max: 60 }
                    };
                    
                    // Démarrer le scanner avec les options vidéo
                    await scanner.start(
                        currentCameraId,
                        config,
                        (decodedText) => {
                            onScanSuccess(decodedText);
                        },
                        (errorMessage) => {
                            onScanError(errorMessage);
                        },
                        {
                            videoConstraints: videoConstraints
                        }
                    ).then(() => {
                        isScanning = true;
                        console.log('Scanner démarré avec succès');
                        
                        // Forcer le style CSS sur l'élément vidéo après un délai
                        setTimeout(() => {
                            const videoElement = document.querySelector('#reader video');
                            if (videoElement) {
                                console.log('Élément vidéo trouvé, application du style...');
                                videoElement.style.width = '100%';
                                videoElement.style.height = '100%';
                                videoElement.style.objectFit = 'cover';
                                videoElement.style.transform = 'scaleX(1)';
                            } else {
                                console.warn('Élément vidéo non trouvé');
                            }
                        }, 1000);
                    });
                    
                } else {
                    throw new Error('Aucune caméra disponible');
                }
            } catch (error) {
                console.error('Erreur démarrage scanner:', error);
                isScanning = false;
                
                let errorMsg = 'Impossible de démarrer le scanner. ';
                if (error.message.includes('Permission denied') || error.message.includes('NotAllowedError')) {
                    errorMsg += 'Permission refusée. Veuillez autoriser l\'accès à la caméra.';
                    hasCameraPermission = false;
                    showScreen(errorScreen);
                } else if (error.message.includes('No camera found') || error.message.includes('NotFoundError')) {
                    errorMsg += 'Aucune caméra détectée.';
                } else if (error.message.includes('Could not start video stream')) {
                    errorMsg += 'Impossible de démarrer le flux vidéo. La caméra est peut-être utilisée par une autre application.';
                } else {
                    errorMsg += 'Erreur technique: ' + error.message;
                }
                
                showError(errorMsg);
                showScreen(homeScreen);
            }
        }
        
        // Fonction pour afficher les erreurs
        function showError(message) {
            // Créer une alerte Bootstrap
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-danger alert-dismissible fade show position-fixed';
            alertDiv.style.cssText = `
                top: 20px;
                left: 50%;
                transform: translateX(-50%);
                z-index: 9999;
                max-width: 90%;
                text-align: center;
            `;
            alertDiv.innerHTML = `
                <strong>Erreur!</strong> ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            document.body.appendChild(alertDiv);
            
            // Auto-dismiss après 5 secondes
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, 5000);
        }
        
        // Succès du scan
        function onScanSuccess(decodedText) {
            console.log('QR Code détecté:', decodedText);
            
            // Extraire les chiffres du QR code
            const code = decodedText.replace(/\D/g, '');
            
            if (code.length > 0) {
                // Mettre en pause le scanner
                if (scanner && isScanning) {
                    scanner.pause(true);
                    isScanning = false;
                }
                
                // Afficher le code scanné
                scannedCode.textContent = code;
                modalScannedCode.textContent = code;
                codeDisplay.style.display = 'flex';
                codeDisplay.style.animation = 'blink 1s 3';
                
                // Récupérer les certificats
                fetchCertificats(code);
            } else {
                showError('Le QR Code scanné ne contient pas de numéro valide. Veuillez scanner un QR Code de carte d\'identité.');
                
                // Reprendre le scanner après un délai
                setTimeout(() => {
                    if (scanner && !isScanning) {
                        scanner.resume();
                        isScanning = true;
                    }
                }, 2000);
            }
        }
        
        // Erreur du scan
        function onScanError(error) {
            // Ignorer les erreurs normales de scan (pas de QR code détecté)
            if (!error || !error.includes('No QR code found')) {
                console.debug('Erreur de scan:', error);
            }
        }
        
        // Récupérer les certificats depuis l'API
        async function fetchCertificats(numeroCarte) {
            console.log('Récupération des certificats pour le code:', numeroCarte);
            
            loadingOverlay.style.display = 'flex';
            loadingOverlay.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Recherche des diplômes...';
            
            try {
                // Utiliser l'URL actuelle avec le paramètre numero_carte
                const url = new URL(window.location.href);
                url.searchParams.set('numero_carte', numeroCarte);
                
                const response = await fetch(url.toString(), {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                    }
                });
                
                if (!response.ok) {
                    throw new Error(`Erreur HTTP: ${response.status}`);
                }
                
                const result = await response.json();
                console.log('Réponse API:', result);
                
                if (result.success) {
                    // Formater les dates
                    const formattedData = result.data.map(item => ({
                        ...item,
                        date_naissance: item.date_naissance ? formatDate(item.date_naissance) : '',
                        description: item.description || "Nous certifions par la présente que l'intéressé a suivi avec succès le programme de formation."
                    }));
                    
                    currentData = formattedData;
                    filteredData = formattedData;
                    showResults();
                } else {
                    throw new Error(result.message || 'Aucun diplôme trouvé pour ce numéro');
                }
            } catch (error) {
                console.error('Erreur API:', error);
                
                let errorMessage = "Impossible de récupérer les données. ";
                if (error.message.includes('Failed to fetch')) {
                    errorMessage += "Problème de connexion internet.";
                } else if (error.message.includes('Aucun diplôme')) {
                    errorMessage = error.message;
                } else {
                    errorMessage += "Erreur serveur.";
                }
                
                showError(errorMessage);
                resetScan();
            } finally {
                loadingOverlay.style.display = 'none';
            }
        }
        
        // Formater une date
        function formatDate(dateString) {
            try {
                const date = new Date(dateString);
                return date.toLocaleDateString('fr-FR', {
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric'
                });
            } catch (error) {
                return dateString;
            }
        }
        
        // Afficher les résultats
        function showResults() {
            console.log('Affichage des résultats:', filteredData.length, 'diplômes');
            
            resultsCount.textContent = filteredData.length;
            updateResultsDisplay();
            showScreen(resultsModal);
            
            // Arrêter proprement le scanner
            stopScanner();
        }
        
        // Mettre à jour l'affichage des résultats
        function updateResultsDisplay() {
            if (filteredData.length === 0) {
                resultsContainer.innerHTML = '';
                noResults.style.display = 'block';
                loadingResults.style.display = 'none';
                searchInfo.style.display = 'none';
                
                if (searchInput.value.trim()) {
                    noResultsText.textContent = 'Aucun diplôme ne correspond à votre recherche';
                    clearSearchBtn2.style.display = 'block';
                } else {
                    noResultsText.textContent = 'Aucun diplôme trouvé';
                    clearSearchBtn2.style.display = 'none';
                }
            } else {
                noResults.style.display = 'none';
                loadingResults.style.display = 'none';
                searchInfo.style.display = searchInput.value.trim() ? 'block' : 'none';
                searchResultsCount.textContent = filteredData.length;
                
                // Afficher les diplômes
                resultsContainer.innerHTML = filteredData.map((item, index) => createDiplomaCard(item, index)).join('');
            }
        }
        
        // Créer une carte de diplôme
        function createDiplomaCard(item, index) {
            // URL par défaut pour les images
            const defaultLogo = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNTAiIGhlaWdodD0iNTAiIHZpZXdCb3g9IjAgMCA1MCA1MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iNTAiIGhlaWdodD0iNTAiIGZpbGw9IiNGMEYwRjAiLz48dGV4dCB4PSIyNSIgeT0iMjUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxMCIgZmlsbD0iIzY2NiIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPkxPR088L3RleHQ+PC9zdmc+';
            const defaultSeal = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNTAiIGhlaWdodD0iNTAiIHZpZXdCb3g9IjAgMCA1MCA1MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48Y2lyY2xlIGN4PSIyNSIgY3k9IjI1IiByPSIyMCIgZmlsbD0iI0ZGQzAwMCIgZmlsbC1vcGFjaXR5PSIwLjIiLz48Y2lyY2xlIGN4PSIyNSIgY3k9IjI1IiByPSIxNSIgc3Ryb2tlPSIjZmZhYzQ5IiBzdHJva2Utd2lkdGg9IjIiLz48dGV4dCB4PSIyNSIgeT0iMjciIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSI4IiBmaWxsPSIjZmZhYzQ5IiB0ZXh0LWFuY2hvcj0ibWlkZGxlIj5TQ0VBVTwvdGV4dD48L3N2Zz4=';
            
            return `
                <div class="diploma-card mb-4" data-index="${index}">
                    <div class="decor-corner decor-tl"></div>
                    <div class="decor-corner decor-tr"></div>
                    <div class="decor-corner decor-bl"></div>
                    <div class="decor-corner decor-br"></div>
                    
                    <div class="diploma-header">
                        <img src="${item.logo_societe ? `data:${item.type_logo || 'image/png'};base64,${item.logo_societe}` : defaultLogo}" 
                             class="diploma-logo" alt="Logo de l'organisme"
                             onerror="this.src='${defaultLogo}'">
                        
                        <div class="diploma-title">${item.diplome || 'DIPLÔME'}</div>
                        
                        <img src="${defaultSeal}" 
                             class="diploma-seal" alt="Sceau officiel">
                    </div>
                    
                    <div class="diploma-subtitle">
                        <strong>${item.nom_prenom || 'NON RENSEIGNÉ'}</strong><br>
                        ${item.date_naissance ? `Né(e) le ${item.date_naissance}` : ''}
                        ${item.lieu_naissance ? ` à ${item.lieu_naissance}` : ''}
                    </div>
                    
                    <div class="diploma-name">${item.titre || 'Certificat de Formation'}</div>
                    
                    <div class="diploma-info">
                        ${item.matricule ? `<span class="badge bg-primary me-2">Matricule: ${item.matricule}</span>` : ''}
                        ${item.niveau ? `<span class="badge bg-secondary me-2">Niveau: ${item.niveau}</span>` : ''}
                        ${item.categorie ? `<span class="badge bg-info me-2">${item.categorie}</span>` : ''}
                        ${item.annee ? `<span class="badge bg-success">Année: ${item.annee}</span>` : ''}
                    </div>
                    
                    <div class="diploma-description">
                        ${item.description || "Attestation de formation professionnelle."}
                    </div>
                    
                    <div class="diploma-footer">
                        <div class="diploma-qr">
                            <div style="width: 60px; height: 60px; background: #f8f9fa; border-radius: 5px; display: flex; align-items: center; justify-content: center;">
                                <div style="font-size: 24px; color: #666;">
                                    <i class="fas fa-qrcode"></i>
                                </div>
                            </div>
                            <small class="d-block mt-1 text-center">QR Code</small>
                        </div>
                        
                        <div class="diploma-date">
                            ${item.date ? `<div class="fw-bold">Fait le ${item.date}</div>` : ''}
                            ${item.organisme ? `<div class="mt-1"><small>Organisme: ${item.organisme}</small></div>` : ''}
                        </div>
                        
                        <div class="diploma-signature">
                            <div class="signature-label">Signature</div>
                            <div class="signature-name">${item.signature || 'Le Directeur'}</div>
                            ${item.fonction ? `<div class="signature-name"><small>${item.fonction}</small></div>` : ''}
                        </div>
                    </div>
                </div>
            `;
        }
        
        // Gérer la recherche
        function handleSearch() {
            const query = searchInput.value.trim().toLowerCase();
            
            // Afficher/masquer le bouton d'effacement
            clearSearchBtn.style.display = query ? 'block' : 'none';
            
            if (query === '') {
                filteredData = [...currentData];
            } else {
                filteredData = currentData.filter(item => {
                    const searchableFields = [
                        item.nom_prenom || '',
                        item.matricule || '',
                        item.diplome || '',
                        item.titre || '',
                        item.categorie || '',
                        item.organisme || ''
                    ];
                    
                    return searchableFields.some(field => 
                        field.toLowerCase().includes(query)
                    );
                });
            }
            
            resultsCount.textContent = filteredData.length;
            updateResultsDisplay();
        }
        
        // Effacer la recherche
        function clearSearch() {
            searchInput.value = '';
            filteredData = [...currentData];
            resultsCount.textContent = filteredData.length;
            updateResultsDisplay();
            clearSearchBtn.style.display = 'none';
            searchInfo.style.display = 'none';
        }
        
        // Changer de caméra
        async function switchCamera() {
            try {
                if (!scanner || !isScanning || cameras.length < 2) {
                    showError('Une seule caméra est disponible sur cet appareil.');
                    return;
                }
                
                // Calculer l'index de la prochaine caméra
                currentCameraIndex = (currentCameraIndex + 1) % cameras.length;
                currentCameraId = cameras[currentCameraIndex].id;
                
                // Arrêter le scanner actuel
                await scanner.stop();
                isScanning = false;
                
                // Petite pause pour laisser le navigateur libérer la caméra
                await new Promise(resolve => setTimeout(resolve, 300));
                
                // Nettoyer le conteneur
                document.getElementById('reader').innerHTML = '';
                
                // Redémarrer avec la nouvelle caméra
                const config = {
                    fps: 30,
                    qrbox: { width: 250, height: 250 },
                    aspectRatio: 1.777778,
                    disableFlip: false
                };
                
                // Options vidéo
                const videoConstraints = {
                    facingMode: currentCameraIndex === 0 ? "user" : "environment",
                    width: { min: 640, ideal: 1280, max: 1920 },
                    height: { min: 480, ideal: 720, max: 1080 },
                    frameRate: { ideal: 30, max: 60 }
                };
                
                await scanner.start(
                    currentCameraId,
                    config,
                    onScanSuccess,
                    onScanError,
                    {
                        videoConstraints: videoConstraints
                    }
                ).then(() => {
                    isScanning = true;
                    console.log('Caméra changée avec succès');
                    
                    // Reappliquer le style après le changement
                    setTimeout(() => {
                        const videoElement = document.querySelector('#reader video');
                        if (videoElement) {
                            videoElement.style.width = '100%';
                            videoElement.style.height = '100%';
                            videoElement.style.objectFit = 'cover';
                        }
                    }, 500);
                });
                
            } catch (error) {
                console.error('Erreur changement caméra:', error);
                showError('Impossible de changer de caméra. Veuillez réessayer.');
                isScanning = false;
                
                // Réessayer de démarrer le scanner
                setTimeout(startScanner, 1000);
            }
        }
        
        // Activer/désactiver la torche (simulation pour le web)
        function toggleTorch() {
            if (!scanner || !isScanning) return;
            
            isTorchOn = !isTorchOn;
            const icon = toggleTorchBtn.querySelector('i');
            
            if (isTorchOn) {
                icon.className = 'fas fa-lightbulb-slash';
                toggleTorchBtn.title = 'Désactiver le flash';
                console.log('Flash activé (simulation)');
            } else {
                icon.className = 'fas fa-lightbulb';
                toggleTorchBtn.title = 'Activer le flash';
                console.log('Flash désactivé');
            }
        }
        
        // Arrêter le scanner
        async function stopScanner() {
            try {
                if (scanner && isScanning) {
                    await scanner.stop();
                    isScanning = false;
                    console.log('Scanner arrêté');
                    
                    // Nettoyer le conteneur
                    document.getElementById('reader').innerHTML = '';
                }
            } catch (error) {
                console.error('Erreur arrêt scanner:', error);
                isScanning = false;
            }
        }
        
        // Arrêter le scanner et retourner à l'accueil
        async function stopScannerAndGoHome() {
            await stopScanner();
            showScreen(homeScreen);
        }
        
        // Fermer le modal
        function closeModal() {
            resetScan();
        }
        
        // Réinitialiser le scan
        function resetScan() {
            console.log('Réinitialisation du scan...');
            
            // Arrêter le scanner
            stopScanner();
            
            // Réinitialiser les états
            currentData = [];
            filteredData = [];
            searchInput.value = '';
            
            // Afficher l'écran d'accueil
            showScreen(homeScreen);
        }
        
        // Afficher un écran spécifique
        function showScreen(screen) {
            // Cacher tous les écrans
            homeScreen.style.display = 'none';
            scannerScreen.style.display = 'none';
            resultsModal.style.display = 'none';
            errorScreen.style.display = 'none';
            
            // Afficher l'écran demandé
            if (screen === homeScreen || screen === scannerScreen || screen === errorScreen) {
                screen.style.display = 'flex';
            } else {
                screen.style.display = 'block';
            }
            
            console.log('Affichage écran:', screen.id);
        }
        
        // Gestionnaire d'erreurs global
        window.addEventListener('error', function(e) {
            console.error('Erreur globale:', e.error);
        });
        
        // Redémarrer le scanner si la page devient visible
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden && scannerScreen.style.display === 'flex' && !isScanning) {
                console.log('Page redevenue visible, redémarrage du scanner...');
                setTimeout(startScanner, 500);
            }
        });
    </script>
</body>
</html>