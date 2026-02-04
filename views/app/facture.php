<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Générateur de Factures Professionnel</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-classique: #2c3e50;
            --primary-moderne: #3498db;
            --primary-minimaliste: #7f8c8d;
            --primary-professionnel: #27ae60;
            --primary-creatif: #9b59b6;
            --primary-artistique: #e67e22;
            
            --bg-classique: #f8f9fa;
            --bg-moderne: #ffffff;
            --bg-minimaliste: #ffffff;
            --bg-professionnel: #f8fff9;
            --bg-creatif: #f9f7fc;
            --bg-artistique: #fff7f0;
            
            --border-classique: #bdc3c7;
            --border-moderne: #e0e0e0;
            --border-minimaliste: #ecf0f1;
            --border-professionnel: #d5f5e3;
            --border-creatif: #e8daef;
            --border-artistique: #f5cba7;
        }
        
        * {
            font-family: 'Roboto', sans-serif;
        }
        
        body {
            background-color: #f5f5f5;
            color: #333;
        }
        
        .header-title {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
        }
        
        /* En-tête */
        .app-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 0 0 20px 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        /* Design modal */
        .design-modal .modal-content {
            border-radius: 15px;
            overflow: hidden;
        }
        
        .design-option {
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
            border-radius: 10px;
            padding: 20px 10px;
        }
        
        .design-option:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .design-option.selected {
            border-color: currentColor !important;
        }
        
        /* Facture preview */
        .invoice-preview {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            overflow: hidden;
        }
        
        .invoice-preview:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.12);
        }
        
        .invoice-header {
            border-bottom: 3px solid;
            padding-bottom: 20px;
        }
        
        .company-name {
            font-size: 1.4rem;
            font-weight: 700;
        }
        
        .invoice-title-text {
            font-size: 1.8rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .info-section-card {
            border-radius: 10px;
            padding: 15px;
            height: 100%;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }
        
        /* Tableau des articles */
        .items-table {
            border-collapse: separate;
            border-spacing: 0;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }
        
        .items-table th {
            padding: 15px;
            font-weight: 600;
            border: none !important;
        }
        
        .items-table td {
            padding: 12px 15px;
            vertical-align: middle;
        }
        
        .items-table tbody tr:nth-child(even) {
            background-color: rgba(0,0,0,0.02);
        }
        
        .items-table tbody tr:hover {
            background-color: rgba(0,0,0,0.04);
        }
        
        /* Formulaire */
        .form-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }
        
        .form-section:hover {
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
        }
        
        .form-section-title {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid;
        }
        
        .form-control, .form-select {
            border-radius: 8px;
            padding: 12px;
            border: 1px solid #dee2e6;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
            border-color: #3498db;
        }
        
        .form-label {
            font-weight: 500;
            color: #555;
            margin-bottom: 5px;
        }
        
        .item-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            border: 1px solid #e9ecef;
            transition: all 0.3s ease;
        }
        
        .item-card:hover {
            background: #f1f3f4;
            border-color: #dee2e6;
        }
        
        .item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .item-number {
            font-weight: 600;
            color: #666;
            font-size: 0.9rem;
        }
        
        .btn-delete-item {
            color: #e74c3c;
            background: none;
            border: none;
            padding: 5px;
            transition: all 0.3s ease;
        }
        
        .btn-delete-item:hover {
            color: #c0392b;
            transform: scale(1.1);
        }
        
        .btn-delete-item:disabled {
            color: #ccc;
            cursor: not-allowed;
        }
        
        .btn-add-item {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            transition: all 0.3s ease;
        }
        
        .btn-add-item:hover {
            transform: scale(1.1);
        }
        
        /* Bouton générer */
        .btn-generate {
            padding: 15px 30px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 12px;
            border: none;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .btn-generate:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }
        
        .info-note {
            font-size: 0.9rem;
            color: #666;
            font-style: italic;
            text-align: center;
            margin-top: 10px;
        }
        
        /* Totaux */
        .totals-container {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            max-width: 400px;
            margin-left: auto;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
        }
        
        .total-label {
            font-weight: 500;
            color: #333;
        }
        
        .total-value {
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        .grand-total {
            border-top: 2px solid;
            margin-top: 10px;
            padding-top: 15px;
            font-size: 1.2rem;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .invoice-header {
                flex-direction: column;
                text-align: center;
            }
            
            .company-info, .invoice-title {
                width: 100% !important;
                margin-bottom: 20px;
            }
            
            .invoice-title {
                text-align: center !important;
            }
            
            .info-sections {
                flex-direction: column;
            }
            
            .info-section-card {
                margin-bottom: 15px;
            }
            
            .row-inputs {
                flex-direction: column;
            }
            
            .input-group {
                width: 100% !important;
                margin-bottom: 10px;
            }
            
            .totals-container {
                max-width: 100%;
            }
        }
        
        /* Animation pour le chargement */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .fade-in {
            animation: fadeIn 0.5s ease forwards;
        }
        
        /* Style pour les champs de prix */
        .currency-input {
            position: relative;
        }
        
        .currency-input::after {
            content: 'F';
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
            font-weight: 500;
        }
        
        /* Style pour les statuts */
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-paid {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-overdue {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        /* Scroll personnalisé */
        ::-webkit-scrollbar {
            width: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }
        
        /* Effet de surbrillance pour les champs modifiés */
        .form-control.changed {
            background-color: rgba(52, 152, 219, 0.1);
            border-color: #3498db;
        }
        
        /* Ajustements pour les tablettes */
        @media (min-width: 768px) and (max-width: 991px) {
            .col-md-4, .col-md-3, .col-md-2 {
                flex: 0 0 auto;
                width: 50%;
            }
        }
    </style>
</head>
<body>
    <!-- En-tête de l'application -->
    <header class="app-header py-4 mb-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="header-title mb-1">
                        <i class="fas fa-file-invoice-dollar me-2"></i>
                        Générateur de Factures
                    </h1>
                    <p class="mb-0 opacity-75">Créez des factures professionnelles en quelques clics</p>
                </div>
                <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#designModal">
                    <i class="fas fa-palette me-2"></i>
                    Changer le design
                </button>
            </div>
        </div>
    </header>

    <div class="container">
        <!-- Modal de sélection du design -->
        <div class="modal fade design-modal" id="designModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-palette me-2"></i>
                            Choisissez un design pour votre facture
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-4" id="designOptions">
                            <!-- Les options seront générées par JavaScript -->
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            Fermer
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Aperçu de la facture -->
        <div class="row mb-5">
            <div class="col-12">
                <div class="card border-0 invoice-preview" id="invoicePreview">
                    <div class="card-body p-4">
                        <!-- En-tête de la facture -->
                        <div class="d-flex justify-content-between invoice-header mb-4">
                            <div class="company-info" style="width: 60%;">
                                <h2 class="company-name mb-2">VOTRE ENTREPRISE</h2>
                                <p class="text-muted mb-1">123 Rue de l'Exemple<br>75000 Abidjan</p>
                                <p class="text-muted mb-1">
                                    <i class="fas fa-phone me-1"></i>
                                    +225 08 12 45 67 89
                                </p>
                                <p class="text-muted mb-1">
                                    <i class="fas fa-envelope me-1"></i>
                                    contact@entreprise.com
                                </p>
                                <p class="text-muted mb-0">
                                    <i class="fas fa-id-card me-1"></i>
                                    RCCM: CI-ABJ-XXXX-B-XXXXX
                                </p>
                            </div>
                            <div class="invoice-title text-end" style="width: 35%;">
                                <h1 class="invoice-title-text mb-3">FACTURE</h1>
                                <div class="bg-light p-3 rounded">
                                    <p class="mb-1"><strong>N°:</strong> <span id="invoiceNumberPreview">FAC-2023-001</span></p>
                                    <p class="mb-1"><strong>Date:</strong> <span id="invoiceDatePreview">2023-10-27</span></p>
                                    <p class="mb-0"><strong>Échéance:</strong> <span id="invoiceDueDatePreview">2023-11-26</span></p>
                                </div>
                            </div>
                        </div>

                        <!-- Informations client/émetteur -->
                        <div class="row info-sections mb-4">
                            <div class="col-md-6 mb-3 mb-md-0">
                                <div class="info-section-card h-100">
                                    <h5 class="mb-3">
                                        <i class="fas fa-building me-2"></i>
                                        Émetteur
                                    </h5>
                                    <p class="mb-1"><strong id="companyNamePreview">VOTRE ENTREPRISE</strong></p>
                                    <p class="mb-1 text-muted" id="companyAddressPreview">123 Rue de l'Exemple, 75000 Abidjan</p>
                                    <p class="mb-1 text-muted" id="companyPhonePreview">+225 08 12 45 67 89</p>
                                    <p class="mb-0 text-muted" id="companyEmailPreview">contact@entreprise.com</p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-section-card h-100">
                                    <h5 class="mb-3">
                                        <i class="fas fa-user me-2"></i>
                                        Client
                                    </h5>
                                    <p class="mb-1"><strong id="clientNamePreview">Nom du client</strong></p>
                                    <p class="mb-1 text-muted" id="clientAddressPreview">Adresse du client</p>
                                    <p class="mb-1 text-muted" id="clientPhonePreview">Téléphone du client</p>
                                    <p class="mb-0 text-muted" id="clientEmailPreview">Email du client</p>
                                </div>
                            </div>
                        </div>

                        <!-- Tableau des articles -->
                        <div class="mb-4">
                            <h5 class="mb-3">
                                <i class="fas fa-list me-2"></i>
                                Articles de la facture
                            </h5>
                            <div class="table-responsive">
                                <table class="table items-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 40%;">Description</th>
                                            <th style="width: 10%;">Quantité</th>
                                            <th style="width: 15%;">Prix unitaire</th>
                                            <th style="width: 10%;">TVA %</th>
                                            <th style="width: 15%;">Total HT</th>
                                            <th style="width: 10%;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="invoiceItemsPreview">
                                        <!-- Les articles seront générés par JavaScript -->
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Totaux -->
                        <div class="totals-container">
                            <div class="total-row">
                                <span class="total-label">Sous-total HT:</span>
                                <span class="total-value" id="subtotalPreview">0 F</span>
                            </div>
                            <div class="total-row">
                                <span class="total-label">TVA:</span>
                                <span class="total-value" id="taxPreview">0 F</span>
                            </div>
                            <div class="total-row grand-total">
                                <span class="total-label fw-bold">TOTAL TTC:</span>
                                <span class="total-value fw-bold" id="totalPreview">0 F</span>
                            </div>
                        </div>

                        <!-- Notes et conditions -->
                        <div class="mt-4 pt-3 border-top">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <h6 class="fw-bold mb-2">
                                        <i class="fas fa-file-contract me-2"></i>
                                        Conditions de paiement
                                    </h6>
                                    <p class="text-muted mb-0" id="paymentTermsPreview">30 jours nets</p>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="fw-bold mb-2">
                                        <i class="fas fa-sticky-note me-2"></i>
                                        Notes
                                    </h6>
                                    <p class="text-muted mb-0" id="notesPreview">Merci pour votre confiance !</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Formulaire de saisie -->
        <div class="row">
            <div class="col-lg-8">
                <!-- Informations entreprise -->
                <div class="form-section">
                    <h4 class="form-section-title">
                        <i class="fas fa-building me-2"></i>
                        Votre Entreprise
                    </h4>
                    <div class="mb-3">
                        <label for="companyName" class="form-label">Nom de l'entreprise</label>
                        <input type="text" class="form-control" id="companyName" value="VOTRE ENTREPRISE">
                    </div>
                    <div class="mb-3">
                        <label for="companyAddress" class="form-label">Adresse</label>
                        <textarea class="form-control" id="companyAddress" rows="2">123 Rue de l'Exemple\n75000 Abidjan</textarea>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="companyPhone" class="form-label">Téléphone</label>
                            <input type="text" class="form-control" id="companyPhone" value="+225 08 12 45 67 89">
                        </div>
                        <div class="col-md-6">
                            <label for="companyEmail" class="form-label">Email</label>
                            <input type="email" class="form-control" id="companyEmail" value="contact@entreprise.com">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="companyRCCM" class="form-label">RCCM / Numéro d'identification</label>
                        <input type="text" class="form-control" id="companyRCCM" value="CI-ABJ-XXXX-B-XXXXX">
                    </div>
                </div>

                <!-- Informations client -->
                <div class="form-section">
                    <h4 class="form-section-title">
                        <i class="fas fa-user me-2"></i>
                        Informations Client
                    </h4>
                    <div class="mb-3">
                        <label for="clientName" class="form-label">Nom du client</label>
                        <input type="text" class="form-control" id="clientName" placeholder="Entrez le nom du client">
                    </div>
                    <div class="mb-3">
                        <label for="clientAddress" class="form-label">Adresse du client</label>
                        <textarea class="form-control" id="clientAddress" rows="2" placeholder="Adresse complète du client"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="clientPhone" class="form-label">Téléphone</label>
                            <input type="text" class="form-control" id="clientPhone" placeholder="Numéro de téléphone">
                        </div>
                        <div class="col-md-6">
                            <label for="clientEmail" class="form-label">Email</label>
                            <input type="email" class="form-control" id="clientEmail" placeholder="Adresse email">
                        </div>
                    </div>
                </div>

                <!-- Articles de la facture -->
                <div class="form-section">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4 class="form-section-title mb-0">
                            <i class="fas fa-list me-2"></i>
                            Articles de la Facture
                        </h4>
                        <button class="btn btn-success btn-add-item" id="addItemBtn">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                    
                    <div id="itemsContainer">
                        <!-- Les articles seront ajoutés ici -->
                    </div>
                </div>

                <!-- Informations facture -->
                <div class="form-section">
                    <h4 class="form-section-title">
                        <i class="fas fa-file-invoice me-2"></i>
                        Informations Facture
                    </h4>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="invoiceNumber" class="form-label">Numéro de facture</label>
                            <input type="text" class="form-control" id="invoiceNumber" value="FAC-2023-001">
                        </div>
                        <div class="col-md-6">
                            <label for="invoiceDate" class="form-label">Date</label>
                            <input type="date" class="form-control" id="invoiceDate" value="2023-10-27">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="invoiceDueDate" class="form-label">Date d'échéance</label>
                            <input type="date" class="form-control" id="invoiceDueDate" value="2023-11-26">
                        </div>
                        <div class="col-md-6">
                            <label for="paymentTerms" class="form-label">Conditions de paiement</label>
                            <select class="form-select" id="paymentTerms">
                                <option value="30 jours nets">30 jours nets</option>
                                <option value="À réception">À réception</option>
                                <option value="30% acompte, solde à réception">30% acompte, solde à réception</option>
                                <option value="15 jours nets">15 jours nets</option>
                                <option value="60 jours nets">60 jours nets</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="notes" rows="3">Merci pour votre confiance !</textarea>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <!-- Panneau de contrôle -->
                <div class="sticky-top" style="top: 100px;">
                    <div class="form-section">
                        <h4 class="form-section-title">
                            <i class="fas fa-cogs me-2"></i>
                            Contrôles
                        </h4>
                        
                        <div class="mb-4">
                            <label class="form-label">Design sélectionné</label>
                            <div class="d-flex align-items-center p-3 rounded" id="currentDesignDisplay">
                                <i class="fas fa-desktop me-3 fs-4"></i>
                                <div>
                                    <h6 class="mb-0">Moderne</h6>
                                    <small class="text-muted">Design bleu moderne</small>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Statut de la facture</label>
                            <div class="d-flex gap-2">
                                <button class="btn btn-outline-success flex-fill status-btn" data-status="paid">
                                    Payée
                                </button>
                                <button class="btn btn-outline-warning flex-fill status-btn active" data-status="pending">
                                    En attente
                                </button>
                                <button class="btn btn-outline-danger flex-fill status-btn" data-status="overdue">
                                    En retard
                                </button>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Actions rapides</label>
                            <div class="d-grid gap-2">
                                <button class="btn btn-outline-primary" onclick="duplicateInvoice()">
                                    <i class="fas fa-copy me-2"></i>
                                    Dupliquer la facture
                                </button>
                                <button class="btn btn-outline-secondary" onclick="resetForm()">
                                    <i class="fas fa-redo me-2"></i>
                                    Réinitialiser
                                </button>
                                <button class="btn btn-outline-info" onclick="saveTemplate()">
                                    <i class="fas fa-save me-2"></i>
                                    Sauvegarder modèle
                                </button>
                            </div>
                        </div>

                        <!-- Résumé -->
                        <div class="card border-0 bg-light">
                            <div class="card-body">
                                <h5 class="card-title mb-3">
                                    <i class="fas fa-chart-bar me-2"></i>
                                    Résumé
                                </h5>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Nombre d'articles:</span>
                                    <strong id="itemsCount">1</strong>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Sous-total HT:</span>
                                    <strong id="summarySubtotal">100 F</strong>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>TVA totale:</span>
                                    <strong id="summaryTax">20 F</strong>
                                </div>
                                <div class="d-flex justify-content-between mb-3">
                                    <span>Total TTC:</span>
                                    <strong id="summaryTotal">120 F</strong>
                                </div>
                                <div class="alert alert-info mb-0">
                                    <small>
                                        <i class="fas fa-info-circle me-1"></i>
                                        Tous les montants sont en Francs CFA
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bouton générer -->
                    <div class="mt-4">
                        <button class="btn-generate w-100" id="generateBtn">
                            <i class="fas fa-file-pdf"></i>
                            Générer & Télécharger la Facture
                        </button>
                        <p class="info-note">
                            La facture sera générée au format PDF et pourra être imprimée
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jsPDF pour générer le PDF -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    
    <script>
        // ===============================
        // GÉNÉRATEUR DE FACTURES
        // ===============================
        
        class InvoiceGenerator {
            constructor() {
                this.designs = [
                    { 
                        id: 'classique', 
                        name: 'Classique', 
                        color: '#2c3e50',
                        icon: 'building',
                        bgColor: '#f8f9fa',
                        borderColor: '#bdc3c7'
                    },
                    { 
                        id: 'moderne', 
                        name: 'Moderne', 
                        color: '#3498db',
                        icon: 'desktop',
                        bgColor: '#ffffff',
                        borderColor: '#e0e0e0'
                    },
                    { 
                        id: 'minimaliste', 
                        name: 'Minimaliste', 
                        color: '#7f8c8d',
                        icon: 'minus',
                        bgColor: '#ffffff',
                        borderColor: '#ecf0f1'
                    },
                    { 
                        id: 'professionnel', 
                        name: 'Professionnel', 
                        color: '#27ae60',
                        icon: 'briefcase',
                        bgColor: '#f8fff9',
                        borderColor: '#d5f5e3'
                    },
                    { 
                        id: 'creatif', 
                        name: 'Créatif', 
                        color: '#9b59b6',
                        icon: 'palette',
                        bgColor: '#f9f7fc',
                        borderColor: '#e8daef'
                    },
                    { 
                        id: 'artistique', 
                        name: 'Artistique', 
                        color: '#e67e22',
                        icon: 'brush',
                        bgColor: '#fff7f0',
                        borderColor: '#f5cba7'
                    }
                ];
                
                this.currentDesign = 'moderne';
                this.items = [
                    { 
                        id: '1', 
                        description: 'Produit ou service', 
                        quantity: 1, 
                        unitPrice: 100, 
                        taxRate: 20 
                    }
                ];
                
                this.invoiceInfo = {
                    number: 'FAC-2023-001',
                    date: new Date().toISOString().split('T')[0],
                    dueDate: new Date(Date.now() + 30 * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
                    paymentTerms: '30 jours nets',
                    notes: 'Merci pour votre confiance !'
                };
                
                this.companyInfo = {
                    name: 'VOTRE ENTREPRISE',
                    address: '123 Rue de l\'Exemple\n75000 Abidjan',
                    phone: '+225 08 12 45 67 89',
                    email: 'contact@entreprise.com',
                    rccm: 'CI-ABJ-XXXX-B-XXXXX'
                };
                
                this.clientInfo = {
                    name: '',
                    address: '',
                    phone: '',
                    email: ''
                };
                
                this.init();
            }
            
            init() {
                this.renderDesignOptions();
                this.setDesign('moderne');
                this.renderItems();
                this.setupEventListeners();
                this.updatePreview();
            }
            
            renderDesignOptions() {
                const container = document.getElementById('designOptions');
                container.innerHTML = '';
                
                this.designs.forEach(design => {
                    const option = document.createElement('div');
                    option.className = 'col-md-4 col-sm-6';
                    option.innerHTML = `
                        <div class="design-option text-center ${this.currentDesign === design.id ? 'selected' : ''}" 
                             data-design="${design.id}"
                             style="color: ${design.color}; border-color: ${design.color}">
                            <i class="fas fa-${design.icon} fa-3x mb-3"></i>
                            <h5 class="mb-1">${design.name}</h5>
                            <small class="text-muted">Design ${design.name.toLowerCase()}</small>
                        </div>
                    `;
                    container.appendChild(option);
                });
                
                // Ajouter les écouteurs d'événements
                document.querySelectorAll('.design-option').forEach(option => {
                    option.addEventListener('click', () => {
                        const designId = option.getAttribute('data-design');
                        this.setDesign(designId);
                    });
                });
            }
            
            setDesign(designId) {
                this.currentDesign = designId;
                const design = this.designs.find(d => d.id === designId);
                
                // Mettre à jour l'affichage du design courant
                const display = document.getElementById('currentDesignDisplay');
                display.style.backgroundColor = design.bgColor;
                display.style.border = `1px solid ${design.borderColor}`;
                display.innerHTML = `
                    <i class="fas fa-${design.icon} me-3 fs-4" style="color: ${design.color}"></i>
                    <div>
                        <h6 class="mb-0" style="color: ${design.color}">${design.name}</h6>
                        <small class="text-muted">Design ${design.name.toLowerCase()}</small>
                    </div>
                `;
                
                // Mettre à jour la prévisualisation
                const preview = document.getElementById('invoicePreview');
                const designStyle = this.getDesignStyle();
                
                preview.style.borderColor = designStyle.primaryColor;
                preview.style.backgroundColor = designStyle.backgroundColor;
                
                // Mettre à jour les bordures et couleurs
                document.querySelectorAll('.form-section-title').forEach(el => {
                    el.style.borderBottomColor = designStyle.primaryColor;
                });
                
                // Mettre à jour les boutons
                const generateBtn = document.getElementById('generateBtn');
                generateBtn.style.backgroundColor = designStyle.primaryColor;
                generateBtn.style.color = 'white';
                
                const addItemBtn = document.getElementById('addItemBtn');
                addItemBtn.style.backgroundColor = designStyle.primaryColor;
                addItemBtn.style.color = 'white';
                
                // Re-render les options de design
                this.renderDesignOptions();
                
                // Mettre à jour le modal Bootstrap
                const modal = bootstrap.Modal.getInstance(document.getElementById('designModal'));
                if (modal) {
                    setTimeout(() => modal.hide(), 300);
                }
            }
            
            getDesignStyle() {
                const design = this.designs.find(d => d.id === this.currentDesign);
                return {
                    primaryColor: design.color,
                    backgroundColor: design.bgColor,
                    borderColor: design.borderColor
                };
            }
            
            renderItems() {
                const container = document.getElementById('itemsContainer');
                container.innerHTML = '';
                
                this.items.forEach((item, index) => {
                    const itemElement = document.createElement('div');
                    itemElement.className = 'item-card fade-in';
                    itemElement.innerHTML = `
                        <div class="item-header">
                            <span class="item-number">Article #${item.id}</span>
                            <button class="btn btn-delete-item" 
                                    onclick="invoiceGenerator.removeItem('${item.id}')"
                                    ${this.items.length <= 1 ? 'disabled' : ''}>
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <input type="text" 
                                   class="form-control item-description" 
                                   value="${item.description}"
                                   data-id="${item.id}"
                                   data-field="description">
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <label class="form-label">Quantité</label>
                                <input type="number" 
                                       class="form-control item-quantity" 
                                       value="${item.quantity}"
                                       data-id="${item.id}"
                                       data-field="quantity"
                                       min="1">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Prix unitaire (F)</label>
                                <input type="number" 
                                       class="form-control item-unit-price" 
                                       value="${item.unitPrice}"
                                       data-id="${item.id}"
                                       data-field="unitPrice"
                                       min="0"
                                       step="1">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">TVA (%)</label>
                                <input type="number" 
                                       class="form-control item-tax-rate" 
                                       value="${item.taxRate}"
                                       data-id="${item.id}"
                                       data-field="taxRate"
                                       min="0"
                                       max="100"
                                       step="0.1">
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <div>
                                    <label class="form-label">Total HT</label>
                                    <div class="fw-bold text-primary" style="font-size: 1.1rem;">
                                        ${(item.quantity * item.unitPrice).toFixed(0)} F
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    container.appendChild(itemElement);
                });
                
                this.updateItemEventListeners();
            }
            
            updateItemEventListeners() {
                // Écouteurs pour les champs d'articles
                document.querySelectorAll('.item-description, .item-quantity, .item-unit-price, .item-tax-rate').forEach(input => {
                    input.addEventListener('input', (e) => {
                        const id = e.target.getAttribute('data-id');
                        const field = e.target.getAttribute('data-field');
                        const value = e.target.value;
                        
                        this.updateItem(id, field, field === 'description' ? value : parseFloat(value) || 0);
                    });
                });
            }
            
            addItem() {
                const newId = (this.items.length + 1).toString();
                this.items.push({
                    id: newId,
                    description: 'Nouvel article',
                    quantity: 1,
                    unitPrice: 0,
                    taxRate: 20
                });
                
                this.renderItems();
                this.updatePreview();
                this.updateSummary();
            }
            
            removeItem(id) {
                if (this.items.length > 1) {
                    this.items = this.items.filter(item => item.id !== id);
                    this.renderItems();
                    this.updatePreview();
                    this.updateSummary();
                }
            }
            
            updateItem(id, field, value) {
                const itemIndex = this.items.findIndex(item => item.id === id);
                if (itemIndex !== -1) {
                    this.items[itemIndex][field] = value;
                    this.updatePreview();
                    this.updateSummary();
                    
                    // Mettre en évidence le champ modifié
                    const input = document.querySelector(`[data-id="${id}"][data-field="${field}"]`);
                    if (input) {
                        input.classList.add('changed');
                        setTimeout(() => input.classList.remove('changed'), 1000);
                    }
                }
            }
            
            calculateTotals() {
                let subtotal = 0;
                let totalTax = 0;
                
                this.items.forEach(item => {
                    const itemTotal = item.quantity * item.unitPrice;
                    subtotal += itemTotal;
                    totalTax += itemTotal * (item.taxRate / 100);
                });
                
                const total = subtotal + totalTax;
                
                return {
                    subtotal: subtotal.toFixed(0),
                    totalTax: totalTax.toFixed(0),
                    total: total.toFixed(0)
                };
            }
            
            updatePreview() {
                // Mettre à jour les informations de l'entreprise
                document.getElementById('companyNamePreview').textContent = this.companyInfo.name;
                document.getElementById('companyAddressPreview').textContent = this.companyInfo.address.replace(/\n/g, ', ');
                document.getElementById('companyPhonePreview').textContent = this.companyInfo.phone;
                document.getElementById('companyEmailPreview').textContent = this.companyInfo.email;
                
                // Mettre à jour les informations du client
                document.getElementById('clientNamePreview').textContent = this.clientInfo.name || 'Nom du client';
                document.getElementById('clientAddressPreview').textContent = this.clientInfo.address || 'Adresse du client';
                document.getElementById('clientPhonePreview').textContent = this.clientInfo.phone || 'Téléphone du client';
                document.getElementById('clientEmailPreview').textContent = this.clientInfo.email || 'Email du client';
                
                // Mettre à jour les informations de la facture
                document.getElementById('invoiceNumberPreview').textContent = this.invoiceInfo.number;
                document.getElementById('invoiceDatePreview').textContent = this.invoiceInfo.date;
                document.getElementById('invoiceDueDatePreview').textContent = this.invoiceInfo.dueDate;
                
                // Mettre à jour les articles
                const itemsContainer = document.getElementById('invoiceItemsPreview');
                itemsContainer.innerHTML = '';
                
                this.items.forEach(item => {
                    const itemTotal = item.quantity * item.unitPrice;
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${item.description}</td>
                        <td>${item.quantity}</td>
                        <td>${item.unitPrice.toFixed(0)} F</td>
                        <td>${item.taxRate}%</td>
                        <td>${itemTotal.toFixed(0)} F</td>
                        <td>
                            <button class="btn btn-sm btn-outline-danger" onclick="invoiceGenerator.removeItem('${item.id}')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    `;
                    itemsContainer.appendChild(row);
                });
                
                // Mettre à jour les totaux
                const totals = this.calculateTotals();
                document.getElementById('subtotalPreview').textContent = totals.subtotal + ' F';
                document.getElementById('taxPreview').textContent = totals.totalTax + ' F';
                document.getElementById('totalPreview').textContent = totals.total + ' F';
                
                // Mettre à jour les notes
                document.getElementById('paymentTermsPreview').textContent = this.invoiceInfo.paymentTerms;
                document.getElementById('notesPreview').textContent = this.invoiceInfo.notes;
            }
            
            updateSummary() {
                const totals = this.calculateTotals();
                
                document.getElementById('itemsCount').textContent = this.items.length;
                document.getElementById('summarySubtotal').textContent = totals.subtotal + ' F';
                document.getElementById('summaryTax').textContent = totals.totalTax + ' F';
                document.getElementById('summaryTotal').textContent = totals.total + ' F';
            }
            
            setupEventListeners() {
                // Informations entreprise
                document.getElementById('companyName').addEventListener('input', (e) => {
                    this.companyInfo.name = e.target.value;
                    this.updatePreview();
                });
                
                document.getElementById('companyAddress').addEventListener('input', (e) => {
                    this.companyInfo.address = e.target.value;
                    this.updatePreview();
                });
                
                document.getElementById('companyPhone').addEventListener('input', (e) => {
                    this.companyInfo.phone = e.target.value;
                    this.updatePreview();
                });
                
                document.getElementById('companyEmail').addEventListener('input', (e) => {
                    this.companyInfo.email = e.target.value;
                    this.updatePreview();
                });
                
                document.getElementById('companyRCCM').addEventListener('input', (e) => {
                    this.companyInfo.rccm = e.target.value;
                });
                
                // Informations client
                document.getElementById('clientName').addEventListener('input', (e) => {
                    this.clientInfo.name = e.target.value;
                    this.updatePreview();
                });
                
                document.getElementById('clientAddress').addEventListener('input', (e) => {
                    this.clientInfo.address = e.target.value;
                    this.updatePreview();
                });
                
                document.getElementById('clientPhone').addEventListener('input', (e) => {
                    this.clientInfo.phone = e.target.value;
                    this.updatePreview();
                });
                
                document.getElementById('clientEmail').addEventListener('input', (e) => {
                    this.clientInfo.email = e.target.value;
                    this.updatePreview();
                });
                
                // Informations facture
                document.getElementById('invoiceNumber').addEventListener('input', (e) => {
                    this.invoiceInfo.number = e.target.value;
                    this.updatePreview();
                });
                
                document.getElementById('invoiceDate').addEventListener('input', (e) => {
                    this.invoiceInfo.date = e.target.value;
                    this.updatePreview();
                });
                
                document.getElementById('invoiceDueDate').addEventListener('input', (e) => {
                    this.invoiceInfo.dueDate = e.target.value;
                    this.updatePreview();
                });
                
                document.getElementById('paymentTerms').addEventListener('change', (e) => {
                    this.invoiceInfo.paymentTerms = e.target.value;
                    this.updatePreview();
                });
                
                document.getElementById('notes').addEventListener('input', (e) => {
                    this.invoiceInfo.notes = e.target.value;
                    this.updatePreview();
                });
                
                // Bouton ajouter article
                document.getElementById('addItemBtn').addEventListener('click', () => {
                    this.addItem();
                });
                
                // Bouton générer
                document.getElementById('generateBtn').addEventListener('click', () => {
                    this.generatePDF();
                });
                
                // Boutons statut
                document.querySelectorAll('.status-btn').forEach(btn => {
                    btn.addEventListener('click', (e) => {
                        document.querySelectorAll('.status-btn').forEach(b => b.classList.remove('active'));
                        e.target.classList.add('active');
                    });
                });
            }
            
            async generatePDF() {
                // Validation
                if (!this.clientInfo.name || !this.clientInfo.address) {
                    alert('Veuillez remplir les informations du client');
                    return;
                }
                
                // Changer le texte du bouton pendant la génération
                const generateBtn = document.getElementById('generateBtn');
                const originalText = generateBtn.innerHTML;
                generateBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Génération en cours...';
                generateBtn.disabled = true;
                
                try {
                    // Créer le contenu HTML pour le PDF
                    const totals = this.calculateTotals();
                    const designStyle = this.getDesignStyle();
                    
                    const htmlContent = `
                        <!DOCTYPE html>
                        <html>
                        <head>
                            <meta charset="UTF-8">
                            <title>Facture ${this.invoiceInfo.number}</title>
                            <style>
                                body {
                                    font-family: Arial, sans-serif;
                                    margin: 0;
                                    padding: 40px;
                                    color: #333;
                                }
                                .invoice-container {
                                    max-width: 800px;
                                    margin: 0 auto;
                                    border: 3px solid ${designStyle.primaryColor};
                                    padding: 40px;
                                    border-radius: 10px;
                                }
                                .header {
                                    display: flex;
                                    justify-content: space-between;
                                    align-items: flex-start;
                                    margin-bottom: 40px;
                                    padding-bottom: 20px;
                                    border-bottom: 3px solid ${designStyle.primaryColor};
                                }
                                .company-info {
                                    flex: 1;
                                }
                                .invoice-title {
                                    text-align: right;
                                }
                                h1 {
                                    color: ${designStyle.primaryColor};
                                    margin: 0 0 10px 0;
                                    font-size: 32px;
                                }
                                .info-sections {
                                    display: flex;
                                    justify-content: space-between;
                                    margin-bottom: 40px;
                                }
                                .section {
                                    flex: 1;
                                    padding: 20px;
                                    background: ${designStyle.backgroundColor};
                                    border-radius: 8px;
                                    margin: 0 10px;
                                    border: 1px solid ${designStyle.borderColor};
                                }
                                table {
                                    width: 100%;
                                    border-collapse: collapse;
                                    margin: 40px 0;
                                }
                                th {
                                    background: ${designStyle.primaryColor};
                                    color: white;
                                    padding: 15px;
                                    text-align: left;
                                    font-weight: bold;
                                }
                                td {
                                    padding: 15px;
                                    border-bottom: 1px solid #ddd;
                                }
                                .totals {
                                    text-align: right;
                                    margin-top: 40px;
                                }
                                .total-row {
                                    display: flex;
                                    justify-content: space-between;
                                    max-width: 300px;
                                    margin-left: auto;
                                    margin-bottom: 10px;
                                }
                                .grand-total {
                                    font-size: 1.2em;
                                    font-weight: bold;
                                    color: ${designStyle.primaryColor};
                                    border-top: 2px solid #333;
                                    padding-top: 15px;
                                }
                                .footer {
                                    text-align: center;
                                    margin-top: 60px;
                                    padding-top: 30px;
                                    border-top: 1px solid #ddd;
                                    color: #666;
                                    font-size: 14px;
                                }
                                .company-name {
                                    color: ${designStyle.primaryColor};
                                    font-size: 24px;
                                    font-weight: bold;
                                    margin-bottom: 10px;
                                }
                            </style>
                        </head>
                        <body>
                            <div class="invoice-container">
                                <div class="header">
                                    <div class="company-info">
                                        <div class="company-name">${this.companyInfo.name}</div>
                                        <p>${this.companyInfo.address.replace(/\n/g, '<br>')}</p>
                                        <p>Tél: ${this.companyInfo.phone}</p>
                                        <p>Email: ${this.companyInfo.email}</p>
                                        <p>RCCM: ${this.companyInfo.rccm}</p>
                                    </div>
                                    <div class="invoice-title">
                                        <h1>FACTURE</h1>
                                        <p><strong>N°:</strong> ${this.invoiceInfo.number}</p>
                                        <p><strong>Date:</strong> ${this.invoiceInfo.date}</p>
                                        <p><strong>Échéance:</strong> ${this.invoiceInfo.dueDate}</p>
                                    </div>
                                </div>
                                
                                <div class="info-sections">
                                    <div class="section">
                                        <h3>Émetteur</h3>
                                        <p><strong>${this.companyInfo.name}</strong></p>
                                        <p>${this.companyInfo.address.replace(/\n/g, '<br>')}</p>
                                        <p>Tél: ${this.companyInfo.phone}</p>
                                        <p>Email: ${this.companyInfo.email}</p>
                                    </div>
                                    <div class="section">
                                        <h3>Client</h3>
                                        <p><strong>${this.clientInfo.name}</strong></p>
                                        <p>${this.clientInfo.address.replace(/\n/g, '<br>')}</p>
                                        <p>Tél: ${this.clientInfo.phone}</p>
                                        <p>Email: ${this.clientInfo.email}</p>
                                    </div>
                                </div>
                                
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Description</th>
                                            <th>Qté</th>
                                            <th>Prix unitaire</th>
                                            <th>TVA %</th>
                                            <th>Total HT</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${this.items.map(item => {
                                            const itemTotal = item.quantity * item.unitPrice;
                                            return `
                                                <tr>
                                                    <td>${item.description}</td>
                                                    <td>${item.quantity}</td>
                                                    <td>${item.unitPrice.toFixed(0)} F</td>
                                                    <td>${item.taxRate}%</td>
                                                    <td>${itemTotal.toFixed(0)} F</td>
                                                </tr>
                                            `;
                                        }).join('')}
                                    </tbody>
                                </table>
                                
                                <div class="totals">
                                    <div class="total-row">
                                        <span>Sous-total HT:</span>
                                        <span>${totals.subtotal} F</span>
                                    </div>
                                    <div class="total-row">
                                        <span>TVA:</span>
                                        <span>${totals.totalTax} F</span>
                                    </div>
                                    <div class="total-row grand-total">
                                        <span>TOTAL TTC:</span>
                                        <span>${totals.total} F</span>
                                    </div>
                                </div>
                                
                                <div class="footer">
                                    <p><strong>Conditions de paiement:</strong> ${this.invoiceInfo.paymentTerms}</p>
                                    <p><strong>Notes:</strong> ${this.invoiceInfo.notes}</p>
                                    <p>Facture générée électroniquement - Ne nécessite pas de signature</p>
                                </div>
                            </div>
                        </body>
                        </html>
                    `;
                    
                    // Créer une nouvelle fenêtre pour l'impression
                    const printWindow = window.open('', '_blank');
                    printWindow.document.write(htmlContent);
                    printWindow.document.close();
                    
                    // Attendre que le contenu soit chargé
                    printWindow.onload = function() {
                        printWindow.print();
                        printWindow.onafterprint = function() {
                            printWindow.close();
                        };
                    };
                    
                    // Simuler un délai pour l'impression
                    setTimeout(() => {
                        generateBtn.innerHTML = originalText;
                        generateBtn.disabled = false;
                    }, 2000);
                    
                } catch (error) {
                    console.error('Erreur lors de la génération:', error);
                    alert('Une erreur est survenue lors de la génération du PDF');
                    
                    generateBtn.innerHTML = originalText;
                    generateBtn.disabled = false;
                }
            }
        }
        
        // Fonctions globales
        function duplicateInvoice() {
            const newNumber = prompt('Entrez le nouveau numéro de facture:', 'FAC-2023-002');
            if (newNumber) {
                invoiceGenerator.invoiceInfo.number = newNumber;
                document.getElementById('invoiceNumber').value = newNumber;
                invoiceGenerator.updatePreview();
                alert('Facture dupliquée avec succès !');
            }
        }
        
        function resetForm() {
            if (confirm('Êtes-vous sûr de vouloir réinitialiser le formulaire ?')) {
                invoiceGenerator.items = [
                    { 
                        id: '1', 
                        description: 'Produit ou service', 
                        quantity: 1, 
                        unitPrice: 100, 
                        taxRate: 20 
                    }
                ];
                
                invoiceGenerator.clientInfo = {
                    name: '',
                    address: '',
                    phone: '',
                    email: ''
                };
                
                document.getElementById('clientName').value = '';
                document.getElementById('clientAddress').value = '';
                document.getElementById('clientPhone').value = '';
                document.getElementById('clientEmail').value = '';
                
                invoiceGenerator.renderItems();
                invoiceGenerator.updatePreview();
                invoiceGenerator.updateSummary();
                
                alert('Formulaire réinitialisé !');
            }
        }
        
        function saveTemplate() {
            const templateName = prompt('Nom du modèle:', 'Mon modèle de facture');
            if (templateName) {
                const template = {
                    name: templateName,
                    date: new Date().toISOString(),
                    companyInfo: invoiceGenerator.companyInfo,
                    items: invoiceGenerator.items,
                    design: invoiceGenerator.currentDesign
                };
                
                // Sauvegarder dans le localStorage
                const templates = JSON.parse(localStorage.getItem('invoiceTemplates') || '[]');
                templates.push(template);
                localStorage.setItem('invoiceTemplates', JSON.stringify(templates));
                
                alert(`Modèle "${templateName}" sauvegardé avec succès !`);
            }
        }
        
        // Initialiser l'application
        let invoiceGenerator;
        document.addEventListener('DOMContentLoaded', () => {
            invoiceGenerator = new InvoiceGenerator();
            window.invoiceGenerator = invoiceGenerator; // Exposer globalement
            
            // Initialiser les dates
            const today = new Date();
            const dueDate = new Date(today);
            dueDate.setDate(today.getDate() + 30);
            
            document.getElementById('invoiceDate').value = today.toISOString().split('T')[0];
            document.getElementById('invoiceDueDate').value = dueDate.toISOString().split('T')[0];
            
            // Mettre à jour les infos de la facture
            invoiceGenerator.invoiceInfo.date = today.toISOString().split('T')[0];
            invoiceGenerator.invoiceInfo.dueDate = dueDate.toISOString().split('T')[0];
            invoiceGenerator.updatePreview();
            
            // Animation d'entrée
            document.querySelectorAll('.form-section').forEach((section, index) => {
                section.style.animationDelay = `${index * 0.1}s`;
                section.classList.add('fade-in');
            });
        });
    </script>
</body>
</html>