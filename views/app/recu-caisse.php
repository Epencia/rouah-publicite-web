<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reçu Caisse - Gestionnaire de Tickets</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome pour les icônes -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Roboto+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --thermal-color: #000000;
            --modern-color: #2c3e50;
            --colorful-color: #e74c3c;
            --minimal-color: #7f8c8d;
            --premium-color: #d4af37;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
            color: #333;
        }
        
        .receipt-font {
            font-family: 'Roboto Mono', monospace;
        }
        
        /* Header Styles */
        .app-header {
            background: linear-gradient(135deg, var(--modern-color), #1a2530);
            color: white;
            padding: 1.2rem 0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .app-title {
            font-weight: 700;
            font-size: 1.8rem;
            margin: 0;
        }
        
        .current-date {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-top: 0.2rem;
        }
        
        /* Design selector button */
        .design-selector-btn {
            background-color: rgba(255, 255, 255, 0.15);
            border: none;
            border-radius: 50%;
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            transition: all 0.3s;
        }
        
        .design-selector-btn:hover {
            background-color: rgba(255, 255, 255, 0.25);
            transform: scale(1.05);
        }
        
        /* Main container */
        .main-container {
            padding: 1.5rem 0;
        }
        
        /* Receipt Preview */
        .receipt-preview-container {
            margin-bottom: 2rem;
        }
        
        .receipt-preview {
            max-width: 320px;
            margin: 0 auto;
            border: 1px solid #ddd;
            border-radius: 8px;
            background-color: white;
            padding: 1.5rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            position: relative;
        }
        
        .receipt-preview-header {
            text-align: center;
            padding-bottom: 1rem;
            border-bottom: 2px solid;
            margin-bottom: 1rem;
        }
        
        .store-name-preview {
            font-weight: 700;
            font-size: 1.1rem;
            margin-bottom: 0.4rem;
        }
        
        .store-address-preview {
            font-size: 0.8rem;
            color: #666;
            line-height: 1.4;
        }
        
        .receipt-type-badge {
            font-size: 0.9rem;
            font-weight: 700;
            text-align: center;
            margin-bottom: 0.8rem;
            text-transform: uppercase;
        }
        
        .receipt-details-preview {
            display: flex;
            justify-content: space-between;
            font-size: 0.8rem;
            color: #666;
            margin-bottom: 1rem;
            flex-wrap: wrap;
        }
        
        .receipt-detail {
            margin-bottom: 0.3rem;
        }
        
        .items-preview {
            margin-bottom: 1rem;
        }
        
        .item-preview {
            margin-bottom: 0.8rem;
        }
        
        .item-desc {
            font-size: 0.9rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 0.2rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .item-details {
            display: flex;
            justify-content: space-between;
            font-size: 0.8rem;
            color: #666;
        }
        
        .more-items-text {
            font-size: 0.8rem;
            color: #666;
            text-align: center;
            font-style: italic;
            margin-top: 0.5rem;
        }
        
        .totals-preview {
            border-top: 1px solid #ddd;
            padding-top: 0.8rem;
            margin-top: 0.8rem;
        }
        
        .total-row-preview {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .total-label-preview {
            font-size: 0.9rem;
            font-weight: 700;
            color: #333;
        }
        
        .total-value-preview {
            font-size: 1rem;
            font-weight: 700;
        }
        
        .payments-preview {
            margin-top: 0.8rem;
        }
        
        .payment-preview {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.3rem;
        }
        
        .payment-method {
            font-size: 0.8rem;
            color: #666;
        }
        
        .payment-amount {
            font-size: 0.8rem;
            font-weight: 600;
            color: #333;
        }
        
        .barcode-preview {
            text-align: center;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #eee;
        }
        
        .barcode-text {
            font-size: 1.5rem;
            letter-spacing: 3px;
            font-family: 'Roboto Mono', monospace;
            margin-bottom: 0.2rem;
        }
        
        .barcode-number {
            font-size: 0.8rem;
            color: #666;
        }
        
        .preview-note {
            font-size: 0.7rem;
            color: #999;
            text-align: center;
            margin-top: 1rem;
            font-style: italic;
        }
        
        /* Quick Actions */
        .quick-actions {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        
        .quick-btn {
            flex: 1;
            min-width: 120px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.6rem 0.8rem;
            border-radius: 20px;
            border: none;
            color: white;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.3s;
        }
        
        .quick-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }
        
        /* Form Sections */
        .form-section {
            background-color: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            border-left: 4px solid;
        }
        
        .section-title {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 1.2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.2rem;
        }
        
        .config-row {
            margin-bottom: 1.2rem;
        }
        
        .config-label {
            font-size: 0.95rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .type-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        
        .type-btn {
            padding: 0.5rem 0.8rem;
            border-radius: 6px;
            border: 1px solid #e0e0e0;
            background-color: #f8f9fa;
            font-size: 0.85rem;
            font-weight: 600;
            color: #333;
            transition: all 0.2s;
        }
        
        .type-btn.active {
            color: white;
        }
        
        .row-inputs {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .input-group-custom {
            margin-bottom: 1rem;
        }
        
        .input-label {
            font-size: 0.85rem;
            color: #666;
            margin-bottom: 0.3rem;
            font-weight: 600;
        }
        
        .form-control-custom {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 0.75rem;
            font-size: 0.95rem;
            background-color: #fafafa;
            width: 100%;
        }
        
        .form-control-custom:focus {
            border-color: #80bdff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
            background-color: white;
        }
        
        /* Items Form */
        .item-form {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            border: 1px solid #e9ecef;
        }
        
        .item-header {
            display: flex;
            align-items: center;
            margin-bottom: 0.8rem;
            gap: 0.8rem;
        }
        
        .item-number {
            font-size: 0.85rem;
            font-weight: 700;
            color: #666;
        }
        
        .item-code-input {
            flex: 1;
        }
        
        .delete-item-btn {
            color: #e74c3c;
            background: none;
            border: none;
            font-size: 1.1rem;
            cursor: pointer;
        }
        
        .add-item-btn {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            color: white;
            font-size: 1.2rem;
        }
        
        /* Payment Form */
        .payment-form {
            display: flex;
            align-items: center;
            margin-bottom: 0.8rem;
            gap: 0.8rem;
        }
        
        .payment-method-row {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex: 1;
        }
        
        .payment-method-label {
            font-size: 0.95rem;
            font-weight: 600;
            color: #333;
            text-transform: capitalize;
        }
        
        .payment-input {
            flex: 1;
            text-align: right;
        }
        
        .payment-summary {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        
        .summary-label {
            font-size: 0.95rem;
            color: #333;
        }
        
        .summary-value {
            font-size: 0.95rem;
            font-weight: 600;
            color: #333;
        }
        
        .change-row {
            border-top: 1px solid #e0e0e0;
            padding-top: 0.7rem;
            margin-top: 0.7rem;
        }
        
        .change-label {
            font-size: 0.95rem;
            font-weight: 700;
            color: #27ae60;
        }
        
        .change-value {
            font-size: 1.1rem;
            font-weight: 700;
            color: #27ae60;
        }
        
        /* Options Grid */
        .options-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .option-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            width: 48%;
        }
        
        .option-text {
            font-size: 0.9rem;
            color: #333;
        }
        
        .paper-width-selector {
            margin-top: 1rem;
        }
        
        .paper-width-label {
            font-size: 0.95rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 0.8rem;
        }
        
        .width-buttons {
            display: flex;
            gap: 0.8rem;
        }
        
        .width-btn {
            flex: 1;
            padding: 0.7rem 0;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
            background-color: #f8f9fa;
            text-align: center;
            font-size: 0.9rem;
            font-weight: 600;
            color: #333;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .width-btn.active {
            color: white;
        }
        
        /* Generate Button */
        .action-container {
            margin-top: 2rem;
            margin-bottom: 3rem;
        }
        
        .generate-btn {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1.2rem 1.5rem;
            border-radius: 12px;
            border: none;
            color: white;
            font-weight: 700;
            font-size: 1.1rem;
            transition: all 0.3s;
            width: 100%;
            margin-bottom: 1rem;
        }
        
        .generate-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
        }
        
        .generate-btn-content {
            flex: 1;
            margin: 0 1rem;
        }
        
        .generate-btn-text {
            font-size: 1.3rem;
        }
        
        .generate-btn-subtext {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-top: 0.2rem;
        }
        
        .final-note {
            text-align: center;
            font-size: 0.9rem;
            color: #666;
            font-style: italic;
        }
        
        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            backdrop-filter: blur(4px);
        }
        
        .modal-content {
            background-color: white;
            border-radius: 15px;
            padding: 1.5rem;
            width: 90%;
            max-width: 500px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .modal-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        
        .design-option {
            display: flex;
            align-items: center;
            padding: 1rem;
            margin-bottom: 0.8rem;
            border-radius: 10px;
            border: 1px solid #eee;
            background-color: #f8f9fa;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .design-option:hover {
            background-color: #e9ecef;
        }
        
        .design-option.active {
            border-width: 2px;
        }
        
        .design-info {
            flex: 1;
            margin-left: 1rem;
        }
        
        .design-name {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 0.2rem;
        }
        
        .design-description {
            font-size: 0.85rem;
            color: #666;
        }
        
        .close-modal-btn {
            padding: 0.8rem;
            border-radius: 10px;
            border: none;
            color: white;
            font-weight: 700;
            font-size: 1rem;
            text-align: center;
            width: 100%;
            margin-top: 1rem;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .close-modal-btn:hover {
            opacity: 0.9;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .row-inputs {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .quick-btn {
                min-width: calc(50% - 0.5rem);
            }
            
            .options-grid {
                flex-direction: column;
            }
            
            .option-item {
                width: 100%;
            }
            
            .width-buttons {
                flex-direction: column;
            }
        }
        
        @media (max-width: 576px) {
            .app-title {
                font-size: 1.5rem;
            }
            
            .header-content {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .design-selector-btn {
                position: absolute;
                top: 1rem;
                right: 1rem;
            }
            
            .quick-btn {
                min-width: 100%;
            }
            
            .type-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="app-header">
        <div class="container">
            <div class="header-content">
                <div>
                    <h1 class="app-title">RECU DE CAISSE</h1>
                    <div class="current-date" id="currentDate"></div>
                </div>
                <button class="design-selector-btn" id="designSelectorBtn">
                    <i class="fas fa-palette"></i>
                </button>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-container">
        <div class="container">
            <!-- Receipt Preview -->
            <div class="receipt-preview-container">
                <div class="receipt-preview" id="receiptPreview">
                    <!-- Preview content will be generated by JavaScript -->
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <button class="quick-btn" id="saleBtn" style="background-color: var(--modern-color);">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Vente</span>
                </button>
                <button class="quick-btn" id="creditBtn" style="background-color: #27ae60;">
                    <i class="fas fa-cash-register"></i>
                    <span>Avoir</span>
                </button>
                <button class="quick-btn" id="refundBtn" style="background-color: #e74c3c;">
                    <i class="fas fa-money-check-alt"></i>
                    <span>Rembours.</span>
                </button>
                <button class="quick-btn" id="quickBtn" style="background-color: #f39c12;">
                    <i class="fas fa-bolt"></i>
                    <span>Rapide</span>
                </button>
            </div>

            <!-- Receipt Configuration Form -->
            <div class="form-section" id="configSection">
                <h2 class="section-title">
                    <i class="fas fa-cog"></i>
                    Configuration
                </h2>
                
                <div class="config-row">
                    <div class="config-label">Type de reçu:</div>
                    <div class="type-buttons">
                        <button class="type-btn" data-type="vente">Vente</button>
                        <button class="type-btn" data-type="avoir">Avoir</button>
                        <button class="type-btn" data-type="remboursement">Remboursement</button>
                        <button class="type-btn" data-type="acompte">Acompte</button>
                    </div>
                </div>
                
                <div class="row-inputs">
                    <div class="input-group-custom">
                        <div class="input-label">N° reçu</div>
                        <input type="text" class="form-control-custom" id="receiptNumber" value="RC-2023-0015">
                    </div>
                    <div class="input-group-custom">
                        <div class="input-label">Caisse</div>
                        <input type="text" class="form-control-custom" id="cashier" value="CAISSE 01">
                    </div>
                </div>
            </div>

            <!-- Client Information -->
            <div class="form-section" id="clientSection">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-user"></i>
                        Client
                    </h2>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="showCustomerInfo" checked>
                        <label class="form-check-label" for="showCustomerInfo">Afficher</label>
                    </div>
                </div>
                
                <div class="input-group-custom">
                    <div class="input-label">Nom du client</div>
                    <input type="text" class="form-control-custom" id="customerName" placeholder="Nom du client">
                </div>
                
                <div class="row-inputs">
                    <div class="input-group-custom">
                        <div class="input-label">Téléphone</div>
                        <input type="text" class="form-control-custom" id="customerPhone" placeholder="Téléphone">
                    </div>
                    <div class="input-group-custom">
                        <div class="input-label">Email</div>
                        <input type="email" class="form-control-custom" id="customerEmail" placeholder="Email">
                    </div>
                </div>
            </div>

            <!-- Items -->
            <div class="form-section" id="itemsSection">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-boxes"></i>
                        Articles (<span id="itemsCount">1</span>)
                    </h2>
                    <button class="add-item-btn" id="addItemBtn" style="background-color: var(--modern-color);">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
                
                <div id="itemsContainer">
                    <!-- Items will be added here by JavaScript -->
                </div>
            </div>

            <!-- Payments -->
            <div class="form-section" id="paymentsSection">
                <h2 class="section-title">
                    <i class="fas fa-credit-card"></i>
                    Paiements
                </h2>
                
                <div id="paymentsContainer">
                    <!-- Payments will be added here by JavaScript -->
                </div>
                
                <div class="payment-summary">
                    <div class="summary-row">
                        <span class="summary-label">À payer:</span>
                        <span class="summary-value" id="totalToPay">49.99 F</span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Payé:</span>
                        <span class="summary-value" id="totalPaid">0 F</span>
                    </div>
                    <div class="summary-row change-row" id="changeRow" style="display: none;">
                        <span class="change-label">Monnaie à rendre:</span>
                        <span class="change-value" id="changeAmount">0 F</span>
                    </div>
                </div>
            </div>

            <!-- Print Options -->
            <div class="form-section" id="optionsSection">
                <h2 class="section-title">
                    <i class="fas fa-print"></i>
                    Options d'impression
                </h2>
                
                <div class="options-grid">
                    <div class="option-item">
                        <input type="checkbox" class="form-check-input" id="showBarcode" checked>
                        <label class="option-text" for="showBarcode">Code barre</label>
                    </div>
                    
                    <div class="option-item">
                        <input type="checkbox" class="form-check-input" id="showCustomerInfoCheck" checked>
                        <label class="option-text" for="showCustomerInfoCheck">Info client</label>
                    </div>
                    
                    <div class="option-item">
                        <input type="checkbox" class="form-check-input" id="detailedItems" checked>
                        <label class="option-text" for="detailedItems">Articles détaillés</label>
                    </div>
                    
                    <div class="option-item">
                        <input type="checkbox" class="form-check-input" id="thermalStyle">
                        <label class="option-text" for="thermalStyle">Style thermique</label>
                    </div>
                </div>
                
                <div class="paper-width-selector">
                    <div class="paper-width-label">Largeur du reçu:</div>
                    <div class="width-buttons">
                        <div class="width-btn active" data-width="58">58mm</div>
                        <div class="width-btn" data-width="80">80mm</div>
                        <div class="width-btn" data-width="110">110mm</div>
                    </div>
                </div>
            </div>

            <!-- Generate Button -->
            <div class="action-container">
                <button class="generate-btn" id="generateBtn" style="background-color: var(--modern-color);">
                    <i class="fas fa-print fa-lg"></i>
                    <div class="generate-btn-content">
                        <div class="generate-btn-text">IMPRIMER LE RECU</div>
                        <div class="generate-btn-subtext">
                            Total: <span id="finalTotal">49.99</span> F • <span id="finalItemsCount">1</span> article(s)
                        </div>
                    </div>
                    <i class="fas fa-chevron-right"></i>
                </button>
                
                <div class="final-note" id="finalNote">
                    Ce reçu sera généré au format standard 58mm
                </div>
            </div>
        </div>
    </main>

    <!-- Design Modal -->
    <div class="modal-overlay" id="designModal" style="display: none;">
        <div class="modal-content">
            <h2 class="modal-title">Style du reçu</h2>
            
            <div id="designOptionsContainer">
                <!-- Design options will be added here by JavaScript -->
            </div>
            
            <button class="close-modal-btn" id="closeModalBtn" style="background-color: var(--modern-color);">
                Fermer
            </button>
        </div>
    </div>

    <!-- JavaScript -->
    <script>
        // Application state
        const appState = {
            currentDateTime: new Date(),
            storeInfo: {
                name: 'BOUTIQUE EXEMPLE',
                address: '123 Rue du Commerce\n75001 Paris',
                phone: '01 23 45 67 89',
                email: 'contact@boutique.com',
                siret: '123 456 789 00012',
                tva: 'FR12345678901',
                website: 'www.boutique-exemple.com'
            },
            receiptSettings: {
                type: 'vente',
                number: 'RC-' + new Date().getFullYear() + '-' + (Math.floor(Math.random() * 1000)).toString().padStart(4, '0'),
                date: new Date().toISOString().split('T')[0],
                time: new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }),
                cashier: 'CAISSE 01',
                customerName: '',
                customerEmail: '',
                customerPhone: '',
                notes: 'Merci de votre visite !\nPériode de retour : 30 jours\nTicket requis pour tout échange',
                footerText: 'Ce ticket est votre justificatif de paiement\nConservez-le pour tout échange ou garantie'
            },
            items: [
                { 
                    id: '1', 
                    code: 'PROD001', 
                    description: 'Produit Exemple', 
                    quantity: 1, 
                    unitPrice: 49.99, 
                    discount: 0,
                    taxRate: 20 
                }
            ],
            payments: [
                { method: 'espèces', amount: 0, icon: 'money-bill-wave' },
                { method: 'carte', amount: 0, icon: 'credit-card' },
                { method: 'chèque', amount: 0, icon: 'money-check' },
                { method: 'virement', amount: 0, icon: 'university' }
            ],
            printOptions: {
                showLogo: true,
                showCustomerInfo: true,
                showBarcode: true,
                detailedItems: true,
                thermalStyle: false,
                paperWidth: 58
            },
            selectedDesign: 'modern',
            designs: [
                { id: 'thermal', name: 'Thermique', color: '#000000', icon: 'print', description: 'Style ticket de caisse classique' },
                { id: 'modern', name: 'Moderne', color: '#2c3e50', icon: 'receipt', description: 'Design épuré professionnel' },
                { id: 'colorful', name: 'Coloré', color: '#e74c3c', icon: 'palette', description: 'Reçu coloré pour boutique' },
                { id: 'minimal', name: 'Minimaliste', color: '#7f8c8d', icon: 'stream', description: 'Simple et efficace' },
                { id: 'premium', name: 'Premium', color: '#d4af37', icon: 'gem', description: 'Reçu haut de gamme' }
            ]
        };

        // DOM Elements
        const currentDateEl = document.getElementById('currentDate');
        const designSelectorBtn = document.getElementById('designSelectorBtn');
        const designModal = document.getElementById('designModal');
        const closeModalBtn = document.getElementById('closeModalBtn');
        const designOptionsContainer = document.getElementById('designOptionsContainer');
        const receiptPreview = document.getElementById('receiptPreview');
        const saleBtn = document.getElementById('saleBtn');
        const creditBtn = document.getElementById('creditBtn');
        const refundBtn = document.getElementById('refundBtn');
        const quickBtn = document.getElementById('quickBtn');
        const receiptNumber = document.getElementById('receiptNumber');
        const cashier = document.getElementById('cashier');
        const customerName = document.getElementById('customerName');
        const customerPhone = document.getElementById('customerPhone');
        const customerEmail = document.getElementById('customerEmail');
        const showCustomerInfo = document.getElementById('showCustomerInfo');
        const showCustomerInfoCheck = document.getElementById('showCustomerInfoCheck');
        const itemsCount = document.getElementById('itemsCount');
        const itemsContainer = document.getElementById('itemsContainer');
        const addItemBtn = document.getElementById('addItemBtn');
        const paymentsContainer = document.getElementById('paymentsContainer');
        const totalToPay = document.getElementById('totalToPay');
        const totalPaid = document.getElementById('totalPaid');
        const changeRow = document.getElementById('changeRow');
        const changeAmount = document.getElementById('changeAmount');
        const showBarcode = document.getElementById('showBarcode');
        const detailedItems = document.getElementById('detailedItems');
        const thermalStyle = document.getElementById('thermalStyle');
        const finalTotal = document.getElementById('finalTotal');
        const finalItemsCount = document.getElementById('finalItemsCount');
        const finalNote = document.getElementById('finalNote');
        const generateBtn = document.getElementById('generateBtn');
        const typeButtons = document.querySelectorAll('.type-btn');
        const widthButtons = document.querySelectorAll('.width-btn');

        // Initialize the application
        function init() {
            updateDateTime();
            setupEventListeners();
            renderDesignOptions();
            renderItems();
            renderPayments();
            updateReceiptPreview();
            updateTotals();
            
            // Set initial design
            applyDesign(appState.selectedDesign);
            
            // Update time every minute
            setInterval(updateDateTime, 60000);
        }

        // Update current date and time
        function updateDateTime() {
            const now = new Date();
            appState.currentDateTime = now;
            appState.receiptSettings.time = now.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
            
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            currentDateEl.textContent = now.toLocaleDateString('fr-FR', options);
        }

        // Setup event listeners
        function setupEventListeners() {
            // Design selector
            designSelectorBtn.addEventListener('click', () => {
                designModal.style.display = 'flex';
            });
            
            closeModalBtn.addEventListener('click', () => {
                designModal.style.display = 'none';
            });
            
            // Quick actions
            saleBtn.addEventListener('click', () => changeReceiptType('vente'));
            creditBtn.addEventListener('click', () => changeReceiptType('avoir'));
            refundBtn.addEventListener('click', () => changeReceiptType('remboursement'));
            quickBtn.addEventListener('click', generateQuickReceipt);
            
            // Form inputs
            receiptNumber.addEventListener('input', (e) => {
                appState.receiptSettings.number = e.target.value;
                updateReceiptPreview();
            });
            
            cashier.addEventListener('input', (e) => {
                appState.receiptSettings.cashier = e.target.value;
                updateReceiptPreview();
            });
            
            customerName.addEventListener('input', (e) => {
                appState.receiptSettings.customerName = e.target.value;
                updateReceiptPreview();
            });
            
            customerPhone.addEventListener('input', (e) => {
                appState.receiptSettings.customerPhone = e.target.value;
            });
            
            customerEmail.addEventListener('input', (e) => {
                appState.receiptSettings.customerEmail = e.target.value;
            });
            
            showCustomerInfo.addEventListener('change', (e) => {
                appState.printOptions.showCustomerInfo = e.target.checked;
            });
            
            showCustomerInfoCheck.addEventListener('change', (e) => {
                appState.printOptions.showCustomerInfo = e.target.checked;
                showCustomerInfo.checked = e.target.checked;
            });
            
            showBarcode.addEventListener('change', (e) => {
                appState.printOptions.showBarcode = e.target.checked;
                updateReceiptPreview();
            });
            
            detailedItems.addEventListener('change', (e) => {
                appState.printOptions.detailedItems = e.target.checked;
            });
            
            thermalStyle.addEventListener('change', (e) => {
                appState.printOptions.thermalStyle = e.target.checked;
                updateReceiptPreview();
            });
            
            // Type buttons
            typeButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const type = button.getAttribute('data-type');
                    changeReceiptType(type);
                });
            });
            
            // Width buttons
            widthButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const width = parseInt(button.getAttribute('data-width'));
                    
                    // Update active state
                    widthButtons.forEach(btn => btn.classList.remove('active'));
                    button.classList.add('active');
                    
                    // Update state
                    appState.printOptions.paperWidth = width;
                    
                    // Update note
                    finalNote.textContent = `Ce reçu sera généré au format standard ${width}mm`;
                });
            });
            
            // Generate button
            generateBtn.addEventListener('click', generateReceiptPDF);
            
            // Close modal when clicking outside
            window.addEventListener('click', (e) => {
                if (e.target === designModal) {
                    designModal.style.display = 'none';
                }
            });
        }

        // Render design options in modal
        function renderDesignOptions() {
            designOptionsContainer.innerHTML = '';
            
            appState.designs.forEach(design => {
                const designOption = document.createElement('div');
                designOption.className = `design-option ${appState.selectedDesign === design.id ? 'active' : ''}`;
                designOption.style.borderColor = appState.selectedDesign === design.id ? design.color : '#eee';
                designOption.innerHTML = `
                    <i class="fas fa-${design.icon}" style="color: ${design.color}; font-size: 1.5rem;"></i>
                    <div class="design-info">
                        <div class="design-name" style="color: ${design.color};">${design.name}</div>
                        <div class="design-description">${design.description}</div>
                    </div>
                `;
                
                designOption.addEventListener('click', () => {
                    applyDesign(design.id);
                    designModal.style.display = 'none';
                });
                
                designOptionsContainer.appendChild(designOption);
            });
        }

        // Apply selected design
        function applyDesign(designId) {
            appState.selectedDesign = designId;
            const design = appState.designs.find(d => d.id === designId);
            
            // Update CSS variables
            document.documentElement.style.setProperty('--modern-color', design.color);
            
            // Update UI elements with new color
            const elementsToUpdate = [
                designSelectorBtn,
                saleBtn,
                addItemBtn,
                generateBtn,
                closeModalBtn
            ];
            
            elementsToUpdate.forEach(el => {
                if (el) el.style.backgroundColor = design.color;
            });
            
            // Update form section borders
            const formSections = document.querySelectorAll('.form-section');
            formSections.forEach(section => {
                section.style.borderLeftColor = design.color;
            });
            
            // Update active type buttons
            document.querySelectorAll('.type-btn.active').forEach(btn => {
                btn.style.backgroundColor = design.color;
            });
            
            // Update active width buttons
            document.querySelectorAll('.width-btn.active').forEach(btn => {
                btn.style.backgroundColor = design.color;
            });
            
            // Update receipt preview
            updateReceiptPreview();
            
            // Re-render design options to update active state
            renderDesignOptions();
        }

        // Calculate totals
        function calculateTotals() {
            let subtotal = 0;
            let totalDiscount = 0;
            let totalTax = 0;

            appState.items.forEach(item => {
                const itemTotal = item.quantity * item.unitPrice;
                const itemDiscount = itemTotal * (item.discount / 100);
                const itemSubtotal = itemTotal - itemDiscount;
                subtotal += itemSubtotal;
                totalDiscount += itemDiscount;
                totalTax += itemSubtotal * (item.taxRate / 100);
            });

            const total = subtotal + totalTax;
            const totalPaidAmount = appState.payments.reduce((sum, payment) => sum + payment.amount, 0);
            const change = totalPaidAmount - total;

            return {
                subtotal: subtotal.toFixed(2),
                totalDiscount: totalDiscount.toFixed(2),
                totalTax: totalTax.toFixed(2),
                total: total.toFixed(2),
                totalPaid: totalPaidAmount.toFixed(2),
                change: change > 0 ? change.toFixed(2) : '0.00'
            };
        }

        // Update totals display
        function updateTotals() {
            const totals = calculateTotals();
            
            totalToPay.textContent = `${totals.total} F`;
            totalPaid.textContent = `${totals.totalPaid} F`;
            finalTotal.textContent = totals.total;
            
            if (parseFloat(totals.change) > 0) {
                changeRow.style.display = 'flex';
                changeAmount.textContent = `${totals.change} F`;
            } else {
                changeRow.style.display = 'none';
            }
            
            // Update generate button
            finalItemsCount.textContent = appState.items.length;
        }

        // Render items
        function renderItems() {
            itemsContainer.innerHTML = '';
            itemsCount.textContent = appState.items.length;
            
            appState.items.forEach((item, index) => {
                const itemForm = document.createElement('div');
                itemForm.className = 'item-form';
                itemForm.innerHTML = `
                    <div class="item-header">
                        <span class="item-number">#${index + 1}</span>
                        <input type="text" class="form-control-custom item-code-input" value="${item.code}" 
                               placeholder="Code" data-id="${item.id}" data-field="code">
                        ${appState.items.length > 1 ? 
                          `<button class="delete-item-btn" data-id="${item.id}">
                               <i class="fas fa-trash"></i>
                           </button>` : 
                          ''}
                    </div>
                    
                    <input type="text" class="form-control-custom mb-2" value="${item.description}" 
                           placeholder="Description du produit" data-id="${item.id}" data-field="description">
                    
                    <div class="row-inputs">
                        <div class="input-group-custom">
                            <div class="input-label">Qté</div>
                            <input type="number" class="form-control-custom" value="${item.quantity}" 
                                   data-id="${item.id}" data-field="quantity" min="1">
                        </div>
                        
                        <div class="input-group-custom">
                            <div class="input-label">Prix unitaire</div>
                            <input type="number" class="form-control-custom" value="${item.unitPrice}" 
                                   data-id="${item.id}" data-field="unitPrice" min="0" step="0.01">
                        </div>
                        
                        <div class="input-group-custom">
                            <div class="input-label">Remise %</div>
                            <input type="number" class="form-control-custom" value="${item.discount}" 
                                   data-id="${item.id}" data-field="discount" min="0" max="100" step="0.1">
                        </div>
                    </div>
                `;
                
                itemsContainer.appendChild(itemForm);
            });
            
            // Add event listeners to item inputs
            document.querySelectorAll('.item-form input').forEach(input => {
                input.addEventListener('input', (e) => {
                    const id = e.target.getAttribute('data-id');
                    const field = e.target.getAttribute('data-field');
                    let value = e.target.value;
                    
                    if (field === 'quantity' || field === 'unitPrice' || field === 'discount') {
                        value = parseFloat(value) || 0;
                    }
                    
                    updateItem(id, field, value);
                });
            });
            
            // Add event listeners to delete buttons
            document.querySelectorAll('.delete-item-btn').forEach(button => {
                button.addEventListener('click', (e) => {
                    const id = e.target.closest('button').getAttribute('data-id');
                    removeItem(id);
                });
            });
        }

        // Add new item
        function addItem() {
            const newId = (appState.items.length + 1).toString();
            const newItem = {
                id: newId,
                code: 'PROD' + (appState.items.length + 1).toString().padStart(3, '0'),
                description: 'Nouveau produit',
                quantity: 1,
                unitPrice: 0,
                discount: 0,
                taxRate: 20
            };
            
            appState.items.push(newItem);
            renderItems();
            updateReceiptPreview();
            updateTotals();
        }

        // Remove item
        function removeItem(id) {
            if (appState.items.length > 1) {
                appState.items = appState.items.filter(item => item.id !== id);
                renderItems();
                updateReceiptPreview();
                updateTotals();
            }
        }

        // Update item
        function updateItem(id, field, value) {
            appState.items = appState.items.map(item => 
                item.id === id ? { ...item, [field]: value } : item
            );
            
            updateReceiptPreview();
            updateTotals();
        }

        // Render payments
        function renderPayments() {
            paymentsContainer.innerHTML = '';
            
            appState.payments.forEach((payment, index) => {
                const paymentForm = document.createElement('div');
                paymentForm.className = 'payment-form';
                paymentForm.innerHTML = `
                    <div class="payment-method-row">
                        <i class="fas fa-${payment.icon}" style="color: var(--modern-color);"></i>
                        <span class="payment-method-label">${payment.method}</span>
                    </div>
                    <input type="number" class="form-control-custom payment-input" 
                           value="${payment.amount}" placeholder="Montant" 
                           data-index="${index}" min="0" step="0.01">
                `;
                
                paymentsContainer.appendChild(paymentForm);
            });
            
            // Add event listeners to payment inputs
            document.querySelectorAll('.payment-input').forEach(input => {
                input.addEventListener('input', (e) => {
                    const index = parseInt(e.target.getAttribute('data-index'));
                    const value = parseFloat(e.target.value) || 0;
                    
                    updatePayment(index, 'amount', value);
                });
            });
        }

        // Update payment
        function updatePayment(index, field, value) {
            appState.payments[index][field] = value;
            updateReceiptPreview();
            updateTotals();
        }

        // Update receipt preview
        function updateReceiptPreview() {
            const design = appState.designs.find(d => d.id === appState.selectedDesign);
            const totals = calculateTotals();
            
            // Filter items for preview (show only first 3)
            const previewItems = appState.items.slice(0, 3);
            
            // Filter payments for preview (show only those with amount > 0)
            const previewPayments = appState.payments.filter(p => p.amount > 0).slice(0, 2);
            
            receiptPreview.innerHTML = `
                <div class="receipt-preview-header" style="border-bottom-color: ${design.color};">
                    <div class="store-name-preview" style="color: ${design.color};">${appState.storeInfo.name}</div>
                    <div class="store-address-preview">${appState.storeInfo.address.replace(/\n/g, '<br>')}</div>
                </div>
                
                <div class="receipt-type-badge" style="color: ${design.color};">${appState.receiptSettings.type.toUpperCase()}</div>
                
                <div class="receipt-details-preview">
                    <div class="receipt-detail">N°: ${appState.receiptSettings.number}</div>
                    <div class="receipt-detail">${appState.receiptSettings.date} ${appState.receiptSettings.time}</div>
                    <div class="receipt-detail">Caisse: ${appState.receiptSettings.cashier}</div>
                    <div class="receipt-detail">Client: ${appState.receiptSettings.customerName || 'Non renseigné'}</div>
                </div>
                
                <div class="items-preview">
                    ${previewItems.map(item => `
                        <div class="item-preview">
                            <div class="item-desc">${item.description}</div>
                            <div class="item-details">
                                <span class="item-qty">${item.quantity} x</span>
                                <span class="item-price">${item.unitPrice.toFixed(2)} F</span>
                                <span class="item-total">${(item.quantity * item.unitPrice).toFixed(2)} F</span>
                            </div>
                        </div>
                    `).join('')}
                    
                    ${appState.items.length > 3 ? 
                      `<div class="more-items-text">... et ${appState.items.length - 3} autres articles</div>` : 
                      ''}
                </div>
                
                <div class="totals-preview">
                    <div class="total-row-preview">
                        <span class="total-label-preview">TOTAL:</span>
                        <span class="total-value-preview" style="color: ${design.color};">${totals.total} F</span>
                    </div>
                </div>
                
                ${previewPayments.length > 0 ? `
                    <div class="payments-preview">
                        ${previewPayments.map(payment => `
                            <div class="payment-preview">
                                <span class="payment-method">${payment.method}:</span>
                                <span class="payment-amount">${payment.amount.toFixed(2)} F</span>
                            </div>
                        `).join('')}
                    </div>
                ` : ''}
                
                ${appState.printOptions.showBarcode ? `
                    <div class="barcode-preview">
                        <div class="barcode-text">⎸⎸▌⎹⎹ ▐⎸⎸⎹⎹ ⎸▌⎸⎹⎹▌</div>
                        <div class="barcode-number">${appState.receiptSettings.number}</div>
                    </div>
                ` : ''}
                
                <div class="preview-note">Aperçu du reçu</div>
            `;
            
            // Apply thermal style if selected
            if (appState.printOptions.thermalStyle) {
                receiptPreview.classList.add('receipt-font');
                receiptPreview.style.backgroundColor = '#fff';
                receiptPreview.style.color = '#000';
                receiptPreview.style.textAlign = 'center';
            } else {
                receiptPreview.classList.remove('receipt-font');
                receiptPreview.style.textAlign = 'left';
            }
        }

        // Change receipt type
        function changeReceiptType(type) {
            appState.receiptSettings.type = type;
            
            // Update active type button
            typeButtons.forEach(button => {
                const buttonType = button.getAttribute('data-type');
                if (buttonType === type) {
                    button.classList.add('active');
                    button.style.backgroundColor = appState.designs.find(d => d.id === appState.selectedDesign).color;
                } else {
                    button.classList.remove('active');
                    button.style.backgroundColor = '';
                }
            });
            
            // Update receipt number prefix
            const prefixes = {
                'vente': 'RC',
                'avoir': 'AV',
                'remboursement': 'REM',
                'acompte': 'AC'
            };
            
            const prefix = prefixes[type] || 'RC';
            const newNumber = `${prefix}-${new Date().getFullYear()}-${(Math.floor(Math.random() * 1000)).toString().padStart(4, '0')}`;
            
            appState.receiptSettings.number = newNumber;
            receiptNumber.value = newNumber;
            
            updateReceiptPreview();
        }

        // Generate quick receipt
        function generateQuickReceipt() {
            const totals = calculateTotals();
            const total = parseFloat(totals.total);
            
            // Fill payments automatically
            const newPayments = appState.payments.map(payment => {
                if (payment.method === 'espèces') {
                    // Round up to nearest 5 for cash
                    const roundedAmount = Math.ceil(total / 5) * 5;
                    return { ...payment, amount: roundedAmount };
                } else if (payment.method === 'carte') {
                    return { ...payment, amount: total };
                }
                return payment;
            });
            
            appState.payments = newPayments;
            renderPayments();
            updateReceiptPreview();
            updateTotals();
            
            alert('Reçu préparé: Les paiements ont été remplis automatiquement');
        }

        // Generate barcode
        function generateBarcode() {
            const chars = '0123456789';
            let barcode = '';
            for (let i = 0; i < 13; i++) {
                barcode += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            return barcode;
        }

        // Generate PDF receipt
        function generateReceiptPDF() {
            const totals = calculateTotals();
            
            if (parseFloat(totals.totalPaid) < parseFloat(totals.total)) {
                alert('Attention: Le montant payé est inférieur au total');
                return;
            }
            
            // In a real application, this would generate an actual PDF
            // For this example, we'll just show a preview alert
            const design = appState.designs.find(d => d.id === appState.selectedDesign);
            const barcode = generateBarcode();
            
            const receiptDetails = `
                === RECU DE CAISSE ===
                
                ${appState.storeInfo.name}
                ${appState.storeInfo.address}
                Tél: ${appState.storeInfo.phone}
                
                Type: ${appState.receiptSettings.type.toUpperCase()}
                N°: ${appState.receiptSettings.number}
                Date: ${appState.receiptSettings.date} ${appState.receiptSettings.time}
                Caisse: ${appState.receiptSettings.cashier}
                
                Articles:
                ${appState.items.map(item => 
                  `- ${item.description} (${item.code}): ${item.quantity} x ${item.unitPrice.toFixed(2)} F = ${(item.quantity * item.unitPrice).toFixed(2)} F`
                ).join('\n')}
                
                Sous-total: ${totals.subtotal} F
                TVA: ${totals.totalTax} F
                TOTAL: ${totals.total} F
                
                Paiements:
                ${appState.payments.filter(p => p.amount > 0).map(p => 
                  `- ${p.method}: ${p.amount.toFixed(2)} F`
                ).join('\n')}
                
                Total payé: ${totals.totalPaid} F
                ${parseFloat(totals.change) > 0 ? `Monnaie: ${totals.change} F` : ''}
                
                ${appState.printOptions.showBarcode ? `Code barre: ${barcode}` : ''}
                
                ${appState.receiptSettings.notes}
                ${appState.receiptSettings.footerText}
                
                Design: ${design.name}
                Largeur: ${appState.printOptions.paperWidth}mm
            `;
            
            // In a real application, you would use a library like jsPDF or html2pdf
            // For this example, we'll just show an alert with the receipt details
            alert(`Reçu généré avec succès !\n\nVous pouvez maintenant imprimer ce reçu.\n\n${receiptDetails}`);
            
            // For a real implementation, uncomment the following and use a PDF library:
            /*
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF({
                orientation: 'portrait',
                unit: 'mm',
                format: [appState.printOptions.paperWidth, 'auto']
            });
            
            // Add receipt content to PDF
            doc.text(receiptDetails, 10, 10);
            
            // Save the PDF
            doc.save(`recu-${appState.receiptSettings.number}.pdf`);
            */
        }

        // Initialize the app when DOM is loaded
        document.addEventListener('DOMContentLoaded', init);
        
        // Add item button event listener
        addItemBtn.addEventListener('click', addItem);
    </script>
</body>
</html>