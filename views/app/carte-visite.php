<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Générateur de Cartes de Visite Professionnelles</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    
    <!-- QR Code Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    
    <!-- jsPDF pour génération PDF -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    
    <style>
        :root {
            --primary-classic: #2c3e50;
            --secondary-classic: #34495e;
            --primary-modern: #3498db;
            --secondary-modern: #2980b9;
            --primary-creative: #9b59b6;
            --secondary-creative: #8e44ad;
            --primary-professional: #27ae60;
            --secondary-professional: #219653;
            --primary-elegant: #7f8c8d;
            --secondary-elegant: #95a5a6;
            --primary-bold: #e74c3c;
            --secondary-bold: #c0392b;
        }
        
        * {
            font-family: 'Roboto', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding-top: 20px;
            padding-bottom: 40px;
        }
        
        .app-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            overflow: hidden;
            min-height: 90vh;
        }
        
        /* Header */
        .app-header {
            background: linear-gradient(135deg, #2c3e50 0%, #4a6491 100%);
            color: white;
            padding: 25px 30px;
            position: relative;
            overflow: hidden;
        }
        
        .app-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 100" opacity="0.1"><path d="M0,50 Q250,0 500,50 T1000,50 V100 H0 Z" fill="white"/></svg>');
            background-size: 100% 100%;
        }
        
        .header-title {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 2.5rem;
            margin-bottom: 10px;
            position: relative;
            z-index: 2;
        }
        
        .header-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
            position: relative;
            z-index: 2;
        }
        
        /* Navigation tabs */
        .nav-tabs-custom {
            border-bottom: 3px solid #e9ecef;
            position: relative;
            z-index: 100;
        }
        
        .nav-tabs-custom .nav-link {
            border: none;
            padding: 15px 25px;
            font-weight: 600;
            color: #6c757d;
            transition: all 0.3s ease;
            position: relative;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .nav-tabs-custom .nav-link:hover {
            color: #495057;
            background: #f8f9fa;
        }
        
        .nav-tabs-custom .nav-link.active {
            color: #fff;
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            border-radius: 10px 10px 0 0;
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }
        
        .nav-tabs-custom .nav-link i {
            font-size: 1.2rem;
        }
        
        /* Preview Section */
        .preview-section {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 40px 20px;
            text-align: center;
            border-bottom: 1px solid #dee2e6;
        }
        
        .preview-title {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 25px;
            font-size: 1.5rem;
        }
        
        /* Business Card Preview */
        .business-card-container {
            perspective: 1000px;
            width: 340px;
            height: 220px;
            margin: 0 auto 30px;
            cursor: pointer;
            transition: transform 0.3s ease;
        }
        
        .business-card-container:hover {
            transform: translateY(-5px);
        }
        
        .business-card {
            width: 100%;
            height: 100%;
            position: relative;
            transform-style: preserve-3d;
            transition: transform 0.8s;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
        }
        
        .business-card.flipped {
            transform: rotateY(180deg);
        }
        
        .card-front, .card-back {
            position: absolute;
            width: 100%;
            height: 100%;
            backface-visibility: hidden;
            border-radius: 12px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-sizing: border-box;
        }
        
        .card-back {
            transform: rotateY(180deg);
            background: white;
        }
        
        .card-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            opacity: 0.05;
            pointer-events: none;
        }
        
        .card-logo {
            max-width: 120px;
            max-height: 60px;
            object-fit: contain;
            margin-bottom: 15px;
        }
        
        .card-name {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 1.4rem;
            margin-bottom: 5px;
            line-height: 1.2;
        }
        
        .card-title {
            font-weight: 500;
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 5px;
        }
        
        .card-company {
            font-weight: 600;
            font-size: 1rem;
            color: #2c3e50;
            margin-bottom: 15px;
        }
        
        .card-contact {
            font-size: 0.8rem;
            line-height: 1.6;
        }
        
        .card-contact i {
            width: 16px;
            text-align: center;
            margin-right: 8px;
        }
        
        .qrcode-container {
            text-align: center;
            margin: auto;
        }
        
        #qrcode {
            width: 80px;
            height: 80px;
            margin: 0 auto;
        }
        
        .qr-hint {
            font-size: 0.7rem;
            color: #666;
            margin-top: 5px;
        }
        
        .flip-hint {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: rgba(255,255,255,0.9);
            border-radius: 50%;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .flip-hint i {
            font-size: 0.9rem;
            color: #333;
        }
        
        /* Section Styles */
        .section-container {
            padding: 30px;
        }
        
        .section-title {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 3px solid;
            font-size: 1.3rem;
        }
        
        /* Templates */
        .template-card {
            border-radius: 10px;
            overflow: hidden;
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
        }
        
        .template-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .template-card.selected {
            border-color: #3498db;
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }
        
        .template-preview {
            height: 100px;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .template-name {
            padding: 15px;
            text-align: center;
            font-weight: 600;
        }
        
        /* Layout Options */
        .layout-option {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .layout-option:hover {
            border-color: #3498db;
            transform: translateY(-3px);
        }
        
        .layout-option.selected {
            border-color: #3498db;
            background: linear-gradient(135deg, rgba(52, 152, 219, 0.1) 0%, rgba(41, 128, 185, 0.1) 100%);
        }
        
        .layout-icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
            color: #3498db;
        }
        
        .layout-name {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .layout-desc {
            font-size: 0.9rem;
            color: #666;
        }
        
        /* Color Picker */
        .color-option {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.3s ease;
        }
        
        .color-option:hover {
            transform: scale(1.1);
        }
        
        .color-option.selected {
            border-color: #333;
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
        }
        
        /* Form Styles */
        .form-group-icon {
            position: relative;
        }
        
        .form-group-icon i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            z-index: 4;
        }
        
        .form-group-icon input,
        .form-group-icon textarea {
            padding-left: 45px;
        }
        
        .form-group-icon textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        /* Style Options */
        .style-option {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            transition: all 0.3s ease;
        }
        
        .style-option:hover {
            background: #e9ecef;
        }
        
        .style-label {
            font-weight: 500;
            color: #495057;
        }
        
        /* Button Styles */
        .btn-custom {
            padding: 12px 25px;
            font-weight: 600;
            border-radius: 10px;
            border: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .btn-custom-lg {
            padding: 15px 30px;
            font-size: 1.1rem;
        }
        
        /* Export Options */
        .export-option {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 25px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .export-option:hover {
            border-color: #3498db;
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        .export-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #3498db;
        }
        
        /* Tips Box */
        .tips-box {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border-left: 4px solid #2196f3;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }
        
        .tips-title {
            font-weight: 600;
            color: #1976d2;
            margin-bottom: 10px;
        }
        
        .tips-list {
            margin-bottom: 0;
        }
        
        .tips-list li {
            margin-bottom: 8px;
            color: #455a64;
        }
        
        /* Modal Styles */
        .color-picker-modal .modal-dialog {
            max-width: 400px;
        }
        
        .color-grid {
            display: grid;
            grid-template-columns: repeat(8, 1fr);
            gap: 10px;
            margin: 20px 0;
        }
        
        .color-cell {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.2s ease;
        }
        
        .color-cell:hover {
            transform: scale(1.1);
        }
        
        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .business-card-container {
                width: 300px;
                height: 195px;
            }
            
            .header-title {
                font-size: 2rem;
            }
            
            .nav-tabs-custom .nav-link {
                padding: 12px 15px;
                font-size: 0.9rem;
            }
            
            .section-container {
                padding: 20px;
            }
        }
        
        @media (max-width: 576px) {
            .business-card-container {
                width: 280px;
                height: 182px;
            }
            
            .header-title {
                font-size: 1.8rem;
            }
            
            .nav-tabs-custom {
                overflow-x: auto;
                flex-wrap: nowrap;
            }
            
            .nav-tabs-custom .nav-link {
                padding: 10px;
                font-size: 0.8rem;
            }
        }
        
        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 50px;
            height: 50px;
            border: 3px solid rgba(52, 152, 219, 0.3);
            border-radius: 50%;
            border-top-color: #3498db;
            animation: spin 1s ease-in-out infinite;
            margin: 20px auto;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Success Message */
        .alert-success-custom {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            border: 1px solid #c3e6cb;
            color: #155724;
            border-radius: 10px;
            padding: 15px 20px;
            margin: 15px 0;
        }
        
        /* Card Textures */
        .texture-dots {
            background-image: radial-gradient(currentColor 1px, transparent 1px);
            background-size: 8px 8px;
        }
        
        .texture-lines {
            background-image: repeating-linear-gradient(0deg, currentColor, currentColor 1px, transparent 1px, transparent 4px);
        }
        
        .texture-grid {
            background-image: 
                linear-gradient(currentColor 1px, transparent 1px),
                linear-gradient(90deg, currentColor 1px, transparent 1px);
            background-size: 8px 8px;
        }
        
        /* Print Preview */
        @media print {
            body * {
                visibility: hidden;
            }
            
            .business-card-container,
            .business-card-container * {
                visibility: visible;
            }
            
            .business-card-container {
                position: absolute;
                left: 0;
                top: 0;
            }
        }
        
        /* Scrollbar Styling */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 4px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="app-container">
            <!-- Header -->
            <div class="app-header">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="header-title">
                            <i class="fas fa-id-card me-3"></i>
                            Générateur de Cartes de Visite
                        </h1>
                        <p class="header-subtitle">
                            Créez des cartes de visite professionnelles personnalisées en quelques clics
                        </p>
                    </div>
                    <div class="col-md-4 text-end">
                        <div class="badge bg-light text-dark p-3">
                            <div class="fs-6">Format standard</div>
                            <div class="fs-4 fw-bold">85 × 55 mm</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Navigation Tabs -->
            <ul class="nav nav-tabs nav-tabs-custom nav-justified" id="mainTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="preview-tab" data-bs-toggle="tab" data-bs-target="#preview" type="button" role="tab">
                        <i class="fas fa-eye"></i>
                        <span class="d-none d-md-inline">Aperçu</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="design-tab" data-bs-toggle="tab" data-bs-target="#design" type="button" role="tab">
                        <i class="fas fa-palette"></i>
                        <span class="d-none d-md-inline">Design</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button" role="tab">
                        <i class="fas fa-user-edit"></i>
                        <span class="d-none d-md-inline">Informations</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="export-tab" data-bs-toggle="tab" data-bs-target="#export" type="button" role="tab">
                        <i class="fas fa-file-export"></i>
                        <span class="d-none d-md-inline">Exporter</span>
                    </button>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content" id="mainTabContent">
                
                <!-- Preview Tab -->
                <div class="tab-pane fade show active" id="preview" role="tabpanel">
                    <div class="preview-section">
                        <h3 class="preview-title">Aperçu de votre carte de visite</h3>
                        
                        <div class="business-card-container" id="businessCardContainer">
                            <div class="business-card" id="businessCard">
                                <!-- Front Side -->
                                <div class="card-front" id="cardFront">
                                    <div class="card-overlay" id="cardTexture"></div>
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div class="mb-3" id="logoContainer">
                                                <!-- Logo will be inserted here -->
                                            </div>
                                            <h2 class="card-name" id="previewName">Jean DUPONT</h2>
                                            <div class="card-title" id="previewTitle">Directeur Commercial</div>
                                            <div class="card-company" id="previewCompany">ENTREPRISE INNOVANTE</div>
                                        </div>
                                        <div id="photoContainer">
                                            <!-- Photo will be inserted here -->
                                        </div>
                                    </div>
                                    
                                    <div class="mt-3 card-contact" id="contactInfo">
                                        <div><i class="fas fa-phone"></i> <span id="previewPhone">+33 1 23 45 67 89</span></div>
                                        <div><i class="fas fa-envelope"></i> <span id="previewEmail">jean.dupont@entreprise.com</span></div>
                                        <div><i class="fas fa-globe"></i> <span id="previewWebsite">www.entreprise-innovante.com</span></div>
                                    </div>
                                </div>
                                
                                <!-- Back Side -->
                                <div class="card-back" id="cardBack">
                                    <div class="d-flex flex-column justify-content-center h-100">
                                        <div class="qrcode-container">
                                            <div id="qrcode"></div>
                                            <div class="qr-hint">Scannez pour me contacter</div>
                                        </div>
                                        <div class="mt-4 text-center">
                                            <div class="card-company mb-2" id="previewCompanyBack">ENTREPRISE INNOVANTE</div>
                                            <div class="card-contact">
                                                <div id="previewAddress">123 Avenue des Champs, 75008 Paris</div>
                                                <div class="mt-2">
                                                    <i class="fab fa-linkedin"></i> <span id="previewLinkedin">linkedin.com/in/jeandupont</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flip-hint" id="flipButton">
                                <i class="fas fa-sync-alt"></i>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Cliquez sur la carte pour voir le verso ou sur l'icône de rotation pour retourner la carte
                        </div>
                    </div>
                </div>
                
                <!-- Design Tab -->
                <div class="tab-pane fade" id="design" role="tabpanel">
                    <div class="section-container">
                        <!-- Templates -->
                        <div class="mb-5">
                            <h3 class="section-title" style="border-color: #3498db;">
                                <i class="fas fa-th-large me-2"></i>
                                Modèles prédéfinis
                            </h3>
                            <div class="row g-4" id="templatesContainer">
                                <!-- Templates will be generated by JavaScript -->
                            </div>
                        </div>
                        
                        <!-- Layout Options -->
                        <div class="mb-5">
                            <h3 class="section-title" style="border-color: #9b59b6;">
                                <i class="fas fa-layer-group me-2"></i>
                                Mise en page
                            </h3>
                            <div class="row g-4" id="layoutsContainer">
                                <!-- Layouts will be generated by JavaScript -->
                            </div>
                        </div>
                        
                        <!-- Color Options -->
                        <div class="mb-5">
                            <h3 class="section-title" style="border-color: #e74c3c;">
                                <i class="fas fa-fill-drip me-2"></i>
                                Couleurs
                            </h3>
                            <div class="row g-3 mb-4">
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Couleur principale</label>
                                        <input type="color" class="form-control form-control-color" id="primaryColor" value="#2c3e50" title="Choisir la couleur principale">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Couleur secondaire</label>
                                        <input type="color" class="form-control form-control-color" id="secondaryColor" value="#3498db" title="Choisir la couleur secondaire">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Arrière-plan</label>
                                        <input type="color" class="form-control form-control-color" id="backgroundColor" value="#ffffff" title="Choisir la couleur de fond">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Couleur du texte</label>
                                        <input type="color" class="form-control form-control-color" id="textColor" value="#333333" title="Choisir la couleur du texte">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label fw-bold">Palettes de couleurs prédéfinies</label>
                                <div class="d-flex flex-wrap gap-2" id="colorPalettes">
                                    <!-- Color palettes will be generated by JavaScript -->
                                </div>
                            </div>
                        </div>
                        
                        <!-- Style Options -->
                        <div class="mb-5">
                            <h3 class="section-title" style="border-color: #27ae60;">
                                <i class="fas fa-paint-brush me-2"></i>
                                Options de style
                            </h3>
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <div class="style-option">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="style-label">
                                                <i class="fas fa-border-all me-2"></i>
                                                Coins arrondis
                                            </span>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="roundedCorners" checked>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="style-option">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="style-label">
                                                <i class="fas fa-graduation-cap me-2"></i>
                                                Dégradé de fond
                                            </span>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="gradientBackground">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="style-option">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="style-label">
                                                <i class="fas fa-shadow me-2"></i>
                                                Ombre portée
                                            </span>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="cardShadow" checked>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="style-option">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="style-label">
                                                <i class="fas fa-border-style me-2"></i>
                                                Bordure
                                            </span>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="cardBorder" checked>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="style-option">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="style-label">
                                                <i class="fas fa-qrcode me-2"></i>
                                                QR Code
                                            </span>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="showQRCode" checked>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="style-option">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="style-label">
                                                <i class="fas fa-image me-2"></i>
                                                Logo
                                            </span>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="showLogo">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Texture Options -->
                            <div class="mt-4">
                                <label class="form-label fw-bold mb-3">
                                    <i class="fas fa-texture me-2"></i>
                                    Texture de fond
                                </label>
                                <div class="row g-3" id="textureOptions">
                                    <!-- Texture options will be generated by JavaScript -->
                                </div>
                            </div>
                            
                            <!-- Logo and Photo Upload -->
                            <div class="row mt-5">
                                <div class="col-md-6">
                                    <div class="card border-0 shadow-sm h-100">
                                        <div class="card-body text-center">
                                            <i class="fas fa-image fa-3x mb-3 text-primary"></i>
                                            <h5 class="card-title">Logo d'entreprise</h5>
                                            <p class="card-text text-muted">Ajoutez le logo de votre entreprise</p>
                                            <input type="file" class="form-control" id="logoUpload" accept="image/*" style="display: none;">
                                            <button class="btn btn-outline-primary mt-3" onclick="document.getElementById('logoUpload').click()">
                                                <i class="fas fa-upload me-2"></i>
                                                Télécharger logo
                                            </button>
                                            <button class="btn btn-outline-danger mt-2" id="removeLogoBtn" style="display: none;">
                                                <i class="fas fa-trash me-2"></i>
                                                Supprimer
                                            </button>
                                            <div id="logoPreview" class="mt-3"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card border-0 shadow-sm h-100">
                                        <div class="card-body text-center">
                                            <i class="fas fa-camera fa-3x mb-3 text-primary"></i>
                                            <h5 class="card-title">Photo de profil</h5>
                                            <p class="card-text text-muted">Ajoutez votre photo professionnelle</p>
                                            <input type="file" class="form-control" id="photoUpload" accept="image/*" style="display: none;">
                                            <button class="btn btn-outline-primary mt-3" onclick="document.getElementById('photoUpload').click()">
                                                <i class="fas fa-upload me-2"></i>
                                                Télécharger photo
                                            </button>
                                            <button class="btn btn-outline-danger mt-2" id="removePhotoBtn" style="display: none;">
                                                <i class="fas fa-trash me-2"></i>
                                                Supprimer
                                            </button>
                                            <div id="photoPreview" class="mt-3"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Information Tab -->
                <div class="tab-pane fade" id="info" role="tabpanel">
                    <div class="section-container">
                        <h3 class="section-title" style="border-color: #2c3e50;">
                            <i class="fas fa-id-card-alt me-2"></i>
                            Informations personnelles
                        </h3>
                        
                        <form id="contactForm">
                            <div class="row g-4">
                                <!-- Personal Information -->
                                <div class="col-md-6">
                                    <h5 class="mb-4 text-primary">
                                        <i class="fas fa-user me-2"></i>
                                        Informations personnelles
                                    </h5>
                                    <div class="form-group-icon mb-3">
                                        <i class="fas fa-user"></i>
                                        <input type="text" class="form-control" id="firstName" placeholder="Prénom" value="Jean">
                                    </div>
                                    <div class="form-group-icon mb-3">
                                        <i class="fas fa-user"></i>
                                        <input type="text" class="form-control" id="lastName" placeholder="Nom" value="DUPONT">
                                    </div>
                                    <div class="form-group-icon mb-3">
                                        <i class="fas fa-briefcase"></i>
                                        <input type="text" class="form-control" id="title" placeholder="Poste/Position" value="Directeur Commercial">
                                    </div>
                                </div>
                                
                                <!-- Company Information -->
                                <div class="col-md-6">
                                    <h5 class="mb-4 text-primary">
                                        <i class="fas fa-building me-2"></i>
                                        Informations entreprise
                                    </h5>
                                    <div class="form-group-icon mb-3">
                                        <i class="fas fa-building"></i>
                                        <input type="text" class="form-control" id="company" placeholder="Entreprise" value="ENTREPRISE INNOVANTE">
                                    </div>
                                    <div class="form-group-icon mb-3">
                                        <i class="fas fa-phone"></i>
                                        <input type="text" class="form-control" id="phone" placeholder="Téléphone fixe" value="+33 1 23 45 67 89">
                                    </div>
                                    <div class="form-group-icon mb-3">
                                        <i class="fas fa-mobile-alt"></i>
                                        <input type="text" class="form-control" id="mobile" placeholder="Téléphone mobile" value="+33 6 12 34 56 78">
                                    </div>
                                </div>
                                
                                <!-- Contact Information -->
                                <div class="col-md-6">
                                    <h5 class="mb-4 text-primary">
                                        <i class="fas fa-address-card me-2"></i>
                                        Contact
                                    </h5>
                                    <div class="form-group-icon mb-3">
                                        <i class="fas fa-envelope"></i>
                                        <input type="email" class="form-control" id="email" placeholder="Email" value="jean.dupont@entreprise.com">
                                    </div>
                                    <div class="form-group-icon mb-3">
                                        <i class="fas fa-globe"></i>
                                        <input type="text" class="form-control" id="website" placeholder="Site web" value="www.entreprise-innovante.com">
                                    </div>
                                    <div class="form-group-icon mb-3">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <textarea class="form-control" id="address" placeholder="Adresse">123 Avenue des Champs, 75008 Paris</textarea>
                                    </div>
                                </div>
                                
                                <!-- Social Media -->
                                <div class="col-md-6">
                                    <h5 class="mb-4 text-primary">
                                        <i class="fas fa-share-alt me-2"></i>
                                        Réseaux sociaux
                                    </h5>
                                    <div class="form-group-icon mb-3">
                                        <i class="fab fa-linkedin"></i>
                                        <input type="text" class="form-control" id="linkedin" placeholder="Profil LinkedIn" value="linkedin.com/in/jeandupont">
                                    </div>
                                    <div class="form-group-icon mb-3">
                                        <i class="fab fa-twitter"></i>
                                        <input type="text" class="form-control" id="twitter" placeholder="Compte Twitter" value="@jdupont">
                                    </div>
                                    <div class="form-group-icon mb-3">
                                        <i class="fab fa-facebook"></i>
                                        <input type="text" class="form-control" id="facebook" placeholder="Page Facebook" value="">
                                    </div>
                                    <div class="form-group-icon mb-3">
                                        <i class="fab fa-instagram"></i>
                                        <input type="text" class="form-control" id="instagram" placeholder="Compte Instagram" value="">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="row mt-5">
                                <div class="col-md-6">
                                    <button type="button" class="btn btn-primary btn-custom btn-custom-lg w-100" onclick="generateQRCode()">
                                        <i class="fas fa-qrcode me-2"></i>
                                        Générer QR Code vCard
                                    </button>
                                </div>
                                <div class="col-md-6">
                                    <button type="button" class="btn btn-success btn-custom btn-custom-lg w-100" onclick="copyContactInfo()">
                                        <i class="fas fa-copy me-2"></i>
                                        Copier les informations
                                    </button>
                                </div>
                            </div>
                            
                            <!-- QR Code Generation -->
                            <div class="mt-5" id="qrCodeSection">
                                <h5 class="mb-3 text-primary">
                                    <i class="fas fa-qrcode me-2"></i>
                                    QR Code vCard
                                </h5>
                                <div class="card">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col-md-4 text-center">
                                                <div id="dynamicQRCode"></div>
                                                <small class="text-muted d-block mt-2">Scannez pour enregistrer le contact</small>
                                            </div>
                                            <div class="col-md-8">
                                                <p>
                                                    Le QR Code génère un vCard contenant toutes vos informations de contact.
                                                    Quand quelqu'un le scanne, il peut directement vous ajouter à ses contacts.
                                                </p>
                                                <div class="input-group mb-3">
                                                    <input type="text" class="form-control" id="qrData" readonly>
                                                    <button class="btn btn-outline-secondary" type="button" onclick="copyQRCode()">
                                                        <i class="fas fa-copy"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Export Tab -->
                <div class="tab-pane fade" id="export" role="tabpanel">
                    <div class="section-container">
                        <h3 class="section-title" style="border-color: #f39c12;">
                            <i class="fas fa-file-export me-2"></i>
                            Exporter votre carte
                        </h3>
                        
                        <!-- Export Formats -->
                        <div class="mb-5">
                            <h4 class="mb-4">
                                <i class="fas fa-print me-2"></i>
                                Formats d'impression
                            </h4>
                            <div class="row g-4">
                                <div class="col-md-3 col-sm-6">
                                    <div class="export-option" onclick="exportPDF('standard')">
                                        <div class="export-icon">
                                            <i class="fas fa-id-card"></i>
                                        </div>
                                        <h5>Standard EU</h5>
                                        <p class="text-muted">85 × 55 mm</p>
                                        <small class="text-primary">Format européen standard</small>
                                    </div>
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <div class="export-option" onclick="exportPDF('us')">
                                        <div class="export-icon">
                                            <i class="fas fa-flag-usa"></i>
                                        </div>
                                        <h5>Standard US</h5>
                                        <p class="text-muted">89 × 51 mm</p>
                                        <small class="text-primary">Format américain standard</small>
                                    </div>
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <div class="export-option" onclick="exportPDF('square')">
                                        <div class="export-icon">
                                            <i class="fas fa-square"></i>
                                        </div>
                                        <h5>Carré</h5>
                                        <p class="text-muted">70 × 70 mm</p>
                                        <small class="text-primary">Format carré moderne</small>
                                    </div>
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <div class="export-option" onclick="exportPDF('mini')">
                                        <div class="export-icon">
                                            <i class="fas fa-id-card-alt"></i>
                                        </div>
                                        <h5>Mini</h5>
                                        <p class="text-muted">70 × 42 mm</p>
                                        <small class="text-primary">Format compact</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Export Options -->
                        <div class="mb-5">
                            <h4 class="mb-4">
                                <i class="fas fa-download me-2"></i>
                                Options d'export
                            </h4>
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <div class="export-option" onclick="exportAsImage()">
                                        <div class="d-flex align-items-center">
                                            <div class="export-icon">
                                                <i class="fas fa-image"></i>
                                            </div>
                                            <div class="ms-3">
                                                <h5>Exporter en image</h5>
                                                <p class="text-muted mb-0">PNG haute résolution</p>
                                            </div>
                                            <div class="ms-auto">
                                                <i class="fas fa-arrow-right"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="export-option" onclick="exportPrintReady()">
                                        <div class="d-flex align-items-center">
                                            <div class="export-icon">
                                                <i class="fas fa-file-pdf"></i>
                                            </div>
                                            <div class="ms-3">
                                                <h5>PDF Print-Ready</h5>
                                                <p class="text-muted mb-0">Pour impression professionnelle</p>
                                            </div>
                                            <div class="ms-auto">
                                                <i class="fas fa-arrow-right"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Print Tips -->
                        <div class="tips-box">
                            <h5 class="tips-title">
                                <i class="fas fa-lightbulb me-2"></i>
                                Conseils d'impression
                            </h5>
                            <ul class="tips-list">
                                <li>Utilisez du papier épais (300g/m²) pour une meilleure tenue</li>
                                <li>Choisissez une finition brillante ou mate selon vos préférences</li>
                                <li>Vérifiez les marges de sécurité (3mm minimum)</li>
                                <li>Pour impression offset, exportez en format PDF/X-1a</li>
                                <li>Utilisez des encres Pantone pour des couleurs plus éclatantes</li>
                            </ul>
                        </div>
                        
                        <!-- Bulk Export -->
                        <div class="mt-5">
                            <h4 class="mb-4">
                                <i class="fas fa-copy me-2"></i>
                                Export en lot
                            </h4>
                            <div class="card">
                                <div class="card-body">
                                    <p>Générez plusieurs cartes à la fois pour votre équipe :</p>
                                    <div class="input-group mb-3">
                                        <input type="number" class="form-control" id="quantity" value="1" min="1" max="100">
                                        <button class="btn btn-primary" onclick="bulkExport()">
                                            <i class="fas fa-download me-2"></i>
                                            Générer <span id="quantityDisplay">1</span> carte(s)
                                        </button>
                                    </div>
                                    <small class="text-muted">
                                        Les cartes seront générées dans un fichier PDF multi-pages
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Footer -->
            <div class="border-top p-4 text-center">
                <p class="text-muted mb-0">
                    <i class="fas fa-copyright me-1"></i>
                    Générateur de Cartes de Visite Professionnelles • 
                    Tous droits réservés • 
                    <a href="#" class="text-decoration-none">Conditions d'utilisation</a> • 
                    <a href="#" class="text-decoration-none">Politique de confidentialité</a>
                </p>
            </div>
        </div>
    </div>

    <!-- Color Picker Modal -->
    <div class="modal fade color-picker-modal" id="colorPickerModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Sélectionner une couleur</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="color-grid" id="colorPickerGrid">
                        <!-- Colors will be generated by JavaScript -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Loading Modal -->
    <div class="modal fade" id="loadingModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-body text-center py-5">
                    <div class="loading"></div>
                    <h5 class="mt-4">Génération en cours...</h5>
                    <p class="text-muted">Veuillez patienter</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // ===============================
        // CARTE DE VISITE GENERATOR
        // ===============================
        
        class BusinessCardGenerator {
            constructor() {
                this.templates = [
                    { 
                        id: 'classic', 
                        name: 'Classique', 
                        primary: '#2c3e50', 
                        secondary: '#34495e',
                        icon: 'building',
                        gradient: false
                    },
                    { 
                        id: 'modern', 
                        name: 'Moderne', 
                        primary: '#3498db', 
                        secondary: '#2980b9',
                        icon: 'home',
                        gradient: true
                    },
                    { 
                        id: 'creative', 
                        name: 'Créatif', 
                        primary: '#9b59b6', 
                        secondary: '#8e44ad',
                        icon: 'palette',
                        gradient: true
                    },
                    { 
                        id: 'professional', 
                        name: 'Professionnel', 
                        primary: '#27ae60', 
                        secondary: '#219653',
                        icon: 'briefcase',
                        gradient: false
                    },
                    { 
                        id: 'elegant', 
                        name: 'Élégant', 
                        primary: '#7f8c8d', 
                        secondary: '#95a5a6',
                        icon: 'gem',
                        gradient: false
                    },
                    { 
                        id: 'bold', 
                        name: 'Audacieux', 
                        primary: '#e74c3c', 
                        secondary: '#c0392b',
                        icon: 'fire',
                        gradient: true
                    },
                    { 
                        id: 'minimal', 
                        name: 'Minimaliste', 
                        primary: '#ecf0f1', 
                        secondary: '#bdc3c7',
                        icon: 'minus',
                        gradient: false
                    }
                ];
                
                this.layouts = [
                    { 
                        id: 'layout1', 
                        name: 'Standard', 
                        icon: 'th-large', 
                        description: 'Logo + Nom + Contact',
                        orientation: 'horizontal'
                    },
                    { 
                        id: 'layout2', 
                        name: 'Centré', 
                        icon: 'align-center', 
                        description: 'Tout centré',
                        orientation: 'horizontal'
                    },
                    { 
                        id: 'layout3', 
                        name: 'Double face', 
                        icon: 'clone', 
                        description: 'Recto-verso',
                        orientation: 'horizontal'
                    },
                    { 
                        id: 'layout4', 
                        name: 'Vertical', 
                        icon: 'mobile-alt', 
                        description: 'Portrait',
                        orientation: 'vertical'
                    },
                    { 
                        id: 'layout5', 
                        name: 'Asymétrique', 
                        icon: 'object-group', 
                        description: 'Design moderne',
                        orientation: 'horizontal'
                    }
                ];
                
                this.textures = [
                    { id: 'none', name: 'Aucune', icon: 'ban' },
                    { id: 'dots', name: 'Points', icon: 'circle' },
                    { id: 'lines', name: 'Lignes', icon: 'grip-lines' },
                    { id: 'grid', name: 'Grille', icon: 'th' }
                ];
                
                this.predefinedColors = [
                    '#2c3e50', '#34495e', '#7f8c8d', '#95a5a6', // Gris
                    '#3498db', '#2980b9', '#1abc9c', '#16a085', // Bleu/Turquoise
                    '#27ae60', '#219653', '#f1c40f', '#f39c12', // Vert/Jaune
                    '#e74c3c', '#c0392b', '#9b59b6', '#8e44ad', // Rouge/Violet
                    '#1a1a1a', '#ffffff', '#ecf0f1', '#bdc3c7'  // Noir/Blanc
                ];
                
                this.currentDesign = {
                    template: 'modern',
                    primaryColor: '#3498db',
                    secondaryColor: '#2980b9',
                    backgroundColor: '#ffffff',
                    textColor: '#333333',
                    gradient: true,
                    shadow: true,
                    border: true,
                    roundedCorners: true,
                    texture: 'none',
                    showQRCode: true,
                    showLogo: false,
                    orientation: 'horizontal'
                };
                
                this.contactInfo = {
                    firstName: 'Jean',
                    lastName: 'DUPONT',
                    title: 'Directeur Commercial',
                    company: 'ENTREPRISE INNOVANTE',
                    phone: '+33 1 23 45 67 89',
                    mobile: '+33 6 12 34 56 78',
                    email: 'jean.dupont@entreprise.com',
                    website: 'www.entreprise-innovante.com',
                    address: '123 Avenue des Champs, 75008 Paris',
                    linkedin: 'linkedin.com/in/jeandupont',
                    twitter: '@jdupont',
                    facebook: '',
                    instagram: ''
                };
                
                this.logoImage = null;
                this.photoImage = null;
                this.qrCode = null;
                
                this.init();
            }
            
            init() {
                this.renderTemplates();
                this.renderLayouts();
                this.renderTextures();
                this.setupEventListeners();
                this.updatePreview();
                this.setupQRCode();
            }
            
            renderTemplates() {
                const container = document.getElementById('templatesContainer');
                container.innerHTML = '';
                
                this.templates.forEach(template => {
                    const templateHTML = `
                        <div class="col-lg-3 col-md-4 col-sm-6">
                            <div class="template-card ${this.currentDesign.template === template.id ? 'selected' : ''}" 
                                 data-template="${template.id}">
                                <div class="template-preview" 
                                     style="--primary-color: ${template.primary}; --secondary-color: ${template.secondary};">
                                    <i class="fas fa-${template.icon} fa-2x text-white"></i>
                                </div>
                                <div class="template-name">${template.name}</div>
                            </div>
                        </div>
                    `;
                    container.innerHTML += templateHTML;
                });
                
                // Add event listeners
                document.querySelectorAll('.template-card').forEach(card => {
                    card.addEventListener('click', () => {
                        const templateId = card.getAttribute('data-template');
                        this.applyTemplate(templateId);
                    });
                });
            }
            
            renderLayouts() {
                const container = document.getElementById('layoutsContainer');
                container.innerHTML = '';
                
                this.layouts.forEach(layout => {
                    const layoutHTML = `
                        <div class="col-md">
                            <div class="layout-option ${this.currentDesign.orientation === layout.orientation ? 'selected' : ''}" 
                                 data-layout="${layout.id}">
                                <div class="layout-icon">
                                    <i class="fas fa-${layout.icon}"></i>
                                </div>
                                <div class="layout-name">${layout.name}</div>
                                <div class="layout-desc">${layout.description}</div>
                            </div>
                        </div>
                    `;
                    container.innerHTML += layoutHTML;
                });
                
                // Add event listeners
                document.querySelectorAll('.layout-option').forEach(option => {
                    option.addEventListener('click', () => {
                        const layoutId = option.getAttribute('data-layout');
                        const layout = this.layouts.find(l => l.id === layoutId);
                        if (layout) {
                            this.currentDesign.orientation = layout.orientation;
                            this.updatePreview();
                            this.renderLayouts();
                        }
                    });
                });
            }
            
            renderTextures() {
                const container = document.getElementById('textureOptions');
                container.innerHTML = '';
                
                this.textures.forEach(texture => {
                    const textureHTML = `
                        <div class="col-lg-3 col-md-6">
                            <div class="texture-option card ${this.currentDesign.texture === texture.id ? 'border-primary' : ''}" 
                                 data-texture="${texture.id}">
                                <div class="card-body text-center">
                                    <i class="fas fa-${texture.icon} fa-2x mb-3"></i>
                                    <h6 class="card-title">${texture.name}</h6>
                                </div>
                            </div>
                        </div>
                    `;
                    container.innerHTML += textureHTML;
                });
                
                // Add event listeners
                document.querySelectorAll('.texture-option').forEach(option => {
                    option.addEventListener('click', () => {
                        const textureId = option.getAttribute('data-texture');
                        this.currentDesign.texture = textureId;
                        this.updatePreview();
                        this.renderTextures();
                    });
                });
            }
            
            applyTemplate(templateId) {
                const template = this.templates.find(t => t.id === templateId);
                if (template) {
                    this.currentDesign.template = templateId;
                    this.currentDesign.primaryColor = template.primary;
                    this.currentDesign.secondaryColor = template.secondary;
                    this.currentDesign.gradient = template.gradient;
                    
                    // Update color pickers
                    document.getElementById('primaryColor').value = template.primary;
                    document.getElementById('secondaryColor').value = template.secondary;
                    document.getElementById('gradientBackground').checked = template.gradient;
                    
                    this.updatePreview();
                    this.renderTemplates();
                }
            }
            
            updatePreview() {
                // Update card styles
                const cardFront = document.getElementById('cardFront');
                const cardBack = document.getElementById('cardBack');
                const cardTexture = document.getElementById('cardTexture');
                const businessCard = document.getElementById('businessCard');
                
                // Set background
                if (this.currentDesign.gradient) {
                    cardFront.style.background = `linear-gradient(135deg, ${this.currentDesign.primaryColor} 0%, ${this.currentDesign.secondaryColor} 100%)`;
                    cardBack.style.background = `linear-gradient(135deg, ${this.currentDesign.primaryColor} 0%, ${this.currentDesign.secondaryColor} 100%)`;
                } else {
                    cardFront.style.background = this.currentDesign.backgroundColor;
                    cardBack.style.background = this.currentDesign.backgroundColor;
                }
                
                // Set text colors
                cardFront.style.color = this.currentDesign.textColor;
                cardBack.style.color = this.currentDesign.textColor;
                
                // Set border radius
                const borderRadius = this.currentDesign.roundedCorners ? '12px' : '0';
                businessCard.style.borderRadius = borderRadius;
                
                // Set texture
                cardTexture.className = 'card-overlay';
                if (this.currentDesign.texture !== 'none') {
                    cardTexture.classList.add(`texture-${this.currentDesign.texture}`);
                    cardTexture.style.color = this.currentDesign.textColor;
                }
                
                // Set orientation
                if (this.currentDesign.orientation === 'vertical') {
                    document.querySelector('.business-card-container').style.width = '220px';
                    document.querySelector('.business-card-container').style.height = '340px';
                } else {
                    document.querySelector('.business-card-container').style.width = '340px';
                    document.querySelector('.business-card-container').style.height = '220px';
                }
                
                // Update contact info preview
                this.updateContactPreview();
            }
            
            updateContactPreview() {
                // Update name
                const fullName = `${this.contactInfo.firstName} ${this.contactInfo.lastName}`;
                document.getElementById('previewName').textContent = fullName;
                
                // Update title and company
                document.getElementById('previewTitle').textContent = this.contactInfo.title;
                document.getElementById('previewCompany').textContent = this.contactInfo.company;
                document.getElementById('previewCompanyBack').textContent = this.contactInfo.company;
                
                // Update contact info
                document.getElementById('previewPhone').textContent = this.contactInfo.phone;
                document.getElementById('previewEmail').textContent = this.contactInfo.email;
                document.getElementById('previewWebsite').textContent = this.contactInfo.website;
                document.getElementById('previewAddress').textContent = this.contactInfo.address;
                document.getElementById('previewLinkedin').textContent = this.contactInfo.linkedin;
            }
            
            setupQRCode() {
                this.generateQRCode();
            }
            
            generateQRCode() {
                // Create vCard content
                const vCard = `BEGIN:VCARD
VERSION:3.0
N:${this.contactInfo.lastName};${this.contactInfo.firstName}
FN:${this.contactInfo.firstName} ${this.contactInfo.lastName}
ORG:${this.contactInfo.company}
TITLE:${this.contactInfo.title}
TEL;TYPE=WORK,VOICE:${this.contactInfo.phone}
TEL;TYPE=CELL:${this.contactInfo.mobile}
EMAIL:${this.contactInfo.email}
URL:${this.contactInfo.website}
ADR;TYPE=WORK:;;${this.contactInfo.address}
END:VCARD`;
                
                // Display vCard data
                document.getElementById('qrData').value = vCard;
                
                // Generate QR Code
                document.getElementById('dynamicQRCode').innerHTML = '';
                this.qrCode = new QRCode(document.getElementById('dynamicQRCode'), {
                    text: vCard,
                    width: 128,
                    height: 128,
                    colorDark: this.currentDesign.primaryColor,
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.H
                });
                
                // Update main QR code on card
                if (document.getElementById('qrcode').firstChild) {
                    document.getElementById('qrcode').removeChild(document.getElementById('qrcode').firstChild);
                }
                new QRCode(document.getElementById('qrcode'), {
                    text: vCard,
                    width: 80,
                    height: 80,
                    colorDark: this.currentDesign.textColor,
                    colorLight: "transparent",
                    correctLevel: QRCode.CorrectLevel.H
                });
            }
            
            setupEventListeners() {
                // Color pickers
                document.getElementById('primaryColor').addEventListener('input', (e) => {
                    this.currentDesign.primaryColor = e.target.value;
                    this.updatePreview();
                    this.generateQRCode();
                });
                
                document.getElementById('secondaryColor').addEventListener('input', (e) => {
                    this.currentDesign.secondaryColor = e.target.value;
                    this.updatePreview();
                });
                
                document.getElementById('backgroundColor').addEventListener('input', (e) => {
                    this.currentDesign.backgroundColor = e.target.value;
                    this.updatePreview();
                });
                
                document.getElementById('textColor').addEventListener('input', (e) => {
                    this.currentDesign.textColor = e.target.value;
                    this.updatePreview();
                    this.generateQRCode();
                });
                
                // Style toggles
                document.getElementById('roundedCorners').addEventListener('change', (e) => {
                    this.currentDesign.roundedCorners = e.target.checked;
                    this.updatePreview();
                });
                
                document.getElementById('gradientBackground').addEventListener('change', (e) => {
                    this.currentDesign.gradient = e.target.checked;
                    this.updatePreview();
                });
                
                document.getElementById('cardShadow').addEventListener('change', (e) => {
                    this.currentDesign.shadow = e.target.checked;
                    const card = document.querySelector('.business-card-container');
                    if (e.target.checked) {
                        card.style.boxShadow = '0 15px 35px rgba(0,0,0,0.2)';
                    } else {
                        card.style.boxShadow = 'none';
                    }
                });
                
                document.getElementById('cardBorder').addEventListener('change', (e) => {
                    this.currentDesign.border = e.target.checked;
                    const card = document.querySelector('.business-card');
                    if (e.target.checked) {
                        card.style.border = `2px solid ${this.currentDesign.primaryColor}`;
                    } else {
                        card.style.border = 'none';
                    }
                });
                
                document.getElementById('showQRCode').addEventListener('change', (e) => {
                    this.currentDesign.showQRCode = e.target.checked;
                    const qrSection = document.getElementById('qrCodeSection');
                    const qrContainer = document.querySelector('.qrcode-container');
                    if (e.target.checked) {
                        qrSection.style.display = 'block';
                        qrContainer.style.display = 'block';
                    } else {
                        qrSection.style.display = 'none';
                        qrContainer.style.display = 'none';
                    }
                });
                
                document.getElementById('showLogo').addEventListener('change', (e) => {
                    this.currentDesign.showLogo = e.target.checked;
                    const logoContainer = document.getElementById('logoContainer');
                    if (e.target.checked) {
                        logoContainer.style.display = 'block';
                    } else {
                        logoContainer.style.display = 'none';
                    }
                });
                
                // Contact form inputs
                const contactFields = ['firstName', 'lastName', 'title', 'company', 'phone', 'mobile', 
                                      'email', 'website', 'address', 'linkedin', 'twitter', 'facebook', 'instagram'];
                
                contactFields.forEach(field => {
                    const input = document.getElementById(field);
                    if (input) {
                        input.addEventListener('input', (e) => {
                            this.contactInfo[field] = e.target.value;
                            this.updatePreview();
                        });
                    }
                });
                
                // Logo upload
                document.getElementById('logoUpload').addEventListener('change', (e) => {
                    this.handleImageUpload(e.target.files[0], 'logo');
                });
                
                document.getElementById('removeLogoBtn').addEventListener('click', () => {
                    this.removeImage('logo');
                });
                
                // Photo upload
                document.getElementById('photoUpload').addEventListener('change', (e) => {
                    this.handleImageUpload(e.target.files[0], 'photo');
                });
                
                document.getElementById('removePhotoBtn').addEventListener('click', () => {
                    this.removeImage('photo');
                });
                
                // Card flip
                document.getElementById('flipButton').addEventListener('click', () => {
                    this.flipCard();
                });
                
                document.getElementById('businessCardContainer').addEventListener('click', (e) => {
                    if (e.target.closest('.flip-hint')) return;
                    this.flipCard();
                });
                
                // Quantity input
                document.getElementById('quantity').addEventListener('input', (e) => {
                    document.getElementById('quantityDisplay').textContent = e.target.value;
                });
            }
            
            handleImageUpload(file, type) {
                if (!file) return;
                
                if (!file.type.match('image.*')) {
                    alert('Veuillez sélectionner une image valide');
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = (e) => {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.className = 'img-fluid';
                    
                    if (type === 'logo') {
                        this.logoImage = e.target.result;
                        document.getElementById('logoPreview').innerHTML = '';
                        document.getElementById('logoPreview').appendChild(img);
                        document.getElementById('removeLogoBtn').style.display = 'inline-block';
                        
                        // Add to card preview
                        const logoContainer = document.getElementById('logoContainer');
                        logoContainer.innerHTML = '';
                        const cardLogo = img.cloneNode(true);
                        cardLogo.className = 'card-logo';
                        logoContainer.appendChild(cardLogo);
                        
                    } else if (type === 'photo') {
                        this.photoImage = e.target.result;
                        document.getElementById('photoPreview').innerHTML = '';
                        document.getElementById('photoPreview').appendChild(img);
                        document.getElementById('removePhotoBtn').style.display = 'inline-block';
                        
                        // Add to card preview
                        const photoContainer = document.getElementById('photoContainer');
                        photoContainer.innerHTML = '';
                        const cardPhoto = img.cloneNode(true);
                        cardPhoto.className = 'card-photo';
                        cardPhoto.style.width = '60px';
                        cardPhoto.style.height = '60px';
                        cardPhoto.style.borderRadius = '50%';
                        cardPhoto.style.objectFit = 'cover';
                        cardPhoto.style.border = `2px solid ${this.currentDesign.primaryColor}`;
                        photoContainer.appendChild(cardPhoto);
                    }
                };
                
                reader.readAsDataURL(file);
            }
            
            removeImage(type) {
                if (type === 'logo') {
                    this.logoImage = null;
                    document.getElementById('logoPreview').innerHTML = '';
                    document.getElementById('removeLogoBtn').style.display = 'none';
                    document.getElementById('logoContainer').innerHTML = '';
                } else if (type === 'photo') {
                    this.photoImage = null;
                    document.getElementById('photoPreview').innerHTML = '';
                    document.getElementById('removePhotoBtn').style.display = 'none';
                    document.getElementById('photoContainer').innerHTML = '';
                }
            }
            
            flipCard() {
                document.getElementById('businessCard').classList.toggle('flipped');
            }
            
            copyContactInfo() {
                const contactText = `${this.contactInfo.firstName} ${this.contactInfo.lastName}
${this.contactInfo.title} @ ${this.contactInfo.company}

📞 ${this.contactInfo.phone}
📱 ${this.contactInfo.mobile}
✉️ ${this.contactInfo.email}
🌐 ${this.contactInfo.website}
📍 ${this.contactInfo.address}

${this.contactInfo.linkedin ? `LinkedIn: ${this.contactInfo.linkedin}\n` : ''}${this.contactInfo.twitter ? `Twitter: ${this.contactInfo.twitter}` : ''}`;
                
                navigator.clipboard.writeText(contactText)
                    .then(() => {
                        alert('Les informations ont été copiées dans le presse-papier !');
                    })
                    .catch(err => {
                        console.error('Erreur lors de la copie:', err);
                        alert('Impossible de copier les informations');
                    });
            }
            
            copyQRCode() {
                const qrData = document.getElementById('qrData').value;
                navigator.clipboard.writeText(qrData)
                    .then(() => {
                        alert('QR Code vCard copié dans le presse-papier !');
                    })
                    .catch(err => {
                        console.error('Erreur lors de la copie:', err);
                        alert('Impossible de copier le QR Code');
                    });
            }
            
            async exportPDF(format) {
                const loadingModal = new bootstrap.Modal(document.getElementById('loadingModal'));
                loadingModal.show();
                
                try {
                    // Dimensions in mm
                    const dimensions = {
                        standard: { width: 85, height: 55 },
                        us: { width: 88.9, height: 50.8 },
                        square: { width: 70, height: 70 },
                        mini: { width: 70, height: 42 }
                    };
                    
                    const dim = dimensions[format] || dimensions.standard;
                    
                    // Create HTML for PDF
                    const htmlContent = `
                        <!DOCTYPE html>
                        <html>
                        <head>
                            <style>
                                @page { margin: 0; size: ${dim.width}mm ${dim.height}mm; }
                                body {
                                    margin: 0;
                                    padding: 3mm;
                                    width: ${dim.width}mm;
                                    height: ${dim.height}mm;
                                    font-family: Arial, sans-serif;
                                    ${this.currentDesign.gradient ? 
                                        `background: linear-gradient(135deg, ${this.currentDesign.primaryColor} 0%, ${this.currentDesign.secondaryColor} 100%);` :
                                        `background: ${this.currentDesign.backgroundColor};`
                                    }
                                    ${this.currentDesign.border ? `border: 0.5mm solid ${this.currentDesign.primaryColor};` : ''}
                                    ${this.currentDesign.roundedCorners ? 'border-radius: 2mm;' : ''}
                                    color: ${this.currentDesign.textColor};
                                    box-sizing: border-box;
                                    display: flex;
                                    flex-direction: column;
                                    justify-content: space-between;
                                }
                                
                                .card-header {
                                    display: flex;
                                    justify-content: space-between;
                                    align-items: flex-start;
                                }
                                
                                .card-name {
                                    font-size: 4mm;
                                    font-weight: bold;
                                    margin: 0 0 1mm 0;
                                }
                                
                                .card-title {
                                    font-size: 2.5mm;
                                    color: ${this.currentDesign.secondaryColor};
                                    margin: 0 0 1mm 0;
                                }
                                
                                .card-company {
                                    font-size: 3mm;
                                    font-weight: bold;
                                    margin: 0 0 2mm 0;
                                }
                                
                                .card-contact {
                                    font-size: 2mm;
                                    line-height: 1.4;
                                }
                                
                                .card-logo {
                                    max-width: 20mm;
                                    max-height: 10mm;
                                }
                                
                                .card-photo {
                                    width: 15mm;
                                    height: 15mm;
                                    border-radius: 50%;
                                    border: 0.3mm solid ${this.currentDesign.primaryColor};
                                    object-fit: cover;
                                }
                                
                                .qrcode {
                                    width: 15mm;
                                    height: 15mm;
                                    margin: 0 auto;
                                }
                            </style>
                        </head>
                        <body>
                            <div class="card-header">
                                <div>
                                    ${this.logoImage ? `<img src="${this.logoImage}" class="card-logo" alt="Logo">` : ''}
                                </div>
                                ${this.photoImage ? `<img src="${this.photoImage}" class="card-photo" alt="Photo">` : ''}
                            </div>
                            
                            <div>
                                <h1 class="card-name">${this.contactInfo.firstName} ${this.contactInfo.lastName}</h1>
                                <div class="card-title">${this.contactInfo.title}</div>
                                <div class="card-company">${this.contactInfo.company}</div>
                                
                                <div class="card-contact">
                                    ${this.contactInfo.phone ? `<div>📞 ${this.contactInfo.phone}</div>` : ''}
                                    ${this.contactInfo.email ? `<div>✉️ ${this.contactInfo.email}</div>` : ''}
                                    ${this.contactInfo.website ? `<div>🌐 ${this.contactInfo.website}</div>` : ''}
                                </div>
                            </div>
                            
                            <div style="text-align: center;">
                                ${this.currentDesign.showQRCode ? '<div class="qrcode"></div>' : ''}
                                <div style="font-size: 1.8mm; color: #666; margin-top: 1mm;">
                                    ${this.contactInfo.address}
                                </div>
                            </div>
                        </body>
                        </html>
                    `;
                    
                    // Create PDF
                    const { jsPDF } = window.jspdf;
                    const doc = new jsPDF({
                        orientation: dim.width > dim.height ? 'landscape' : 'portrait',
                        unit: 'mm',
                        format: [dim.width, dim.height]
                    });
                    
                    // Add HTML content
                    doc.html(htmlContent, {
                        callback: function(doc) {
                            doc.save(`carte-visite-${format}.pdf`);
                            loadingModal.hide();
                        },
                        x: 0,
                        y: 0,
                        width: dim.width,
                        windowWidth: dim.width * 4 // Scale for better quality
                    });
                    
                } catch (error) {
                    console.error('Erreur lors de la génération du PDF:', error);
                    loadingModal.hide();
                    alert('Une erreur est survenue lors de la génération du PDF');
                }
            }
            
            async exportAsImage() {
                const loadingModal = new bootstrap.Modal(document.getElementById('loadingModal'));
                loadingModal.show();
                
                try {
                    const card = document.getElementById('businessCardContainer');
                    
                    html2canvas(card, {
                        scale: 3,
                        backgroundColor: null,
                        useCORS: true,
                        logging: false
                    }).then(canvas => {
                        const link = document.createElement('a');
                        link.download = 'carte-de-visite.png';
                        link.href = canvas.toDataURL('image/png');
                        link.click();
                        loadingModal.hide();
                    });
                    
                } catch (error) {
                    console.error('Erreur lors de l\'export en image:', error);
                    loadingModal.hide();
                    alert('Une erreur est survenue lors de l\'export en image');
                }
            }
            
            exportPrintReady() {
                this.exportPDF('standard');
            }
            
            bulkExport() {
                const quantity = parseInt(document.getElementById('quantity').value) || 1;
                alert(`Génération de ${quantity} cartes en PDF multi-pages...`);
                this.exportPDF('standard');
            }
        }
        
        // Initialize the application
        let cardGenerator;
        document.addEventListener('DOMContentLoaded', () => {
            cardGenerator = new BusinessCardGenerator();
            window.cardGenerator = cardGenerator;
            
            // Show loading animation
            document.getElementById('dynamicQRCode').innerHTML = '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>';
            
            // Initialize QR Code after a short delay
            setTimeout(() => {
                cardGenerator.generateQRCode();
            }, 500);
            
            // Initialize tabs
            const triggerTabList = document.querySelectorAll('#mainTabs button');
            triggerTabList.forEach(triggerEl => {
                triggerEl.addEventListener('click', event => {
                    event.preventDefault();
                    const tab = new bootstrap.Tab(triggerEl);
                    tab.show();
                });
            });
        });
        
        // Global functions for button clicks
        function generateQRCode() {
            cardGenerator.generateQRCode();
            alert('QR Code vCard généré avec succès !');
        }
        
        function copyContactInfo() {
            cardGenerator.copyContactInfo();
        }
        
        function exportPDF(format) {
            cardGenerator.exportPDF(format);
        }
        
        function exportAsImage() {
            cardGenerator.exportAsImage();
        }
        
        function exportPrintReady() {
            cardGenerator.exportPrintReady();
        }
        
        function bulkExport() {
            cardGenerator.bulkExport();
        }
        
        function copyQRCode() {
            cardGenerator.copyQRCode();
        }
    </script>
</body>
</html>