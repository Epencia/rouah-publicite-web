<?php
////session_start();
// Configuration de la base de données
require 'database/database.php';

// Récupération des données utilisateur (simulé)
$user = [
    'matricule' => $_SESSION['matricule'],
    'nom_prenom' => $_SESSION['nom_prenom'],
    'solde' => $_SESSION['solde']
];

// Récupération du nombre d'annonces
if(isset($user['matricule'])) {
    $req = $con->prepare('SELECT * FROM annonces WHERE utilisateur_id=:matricule AND etat="Actif"');
    $req->bindParam(':matricule', $user['matricule']);
    $req->execute();
    $annonce = $req->rowCount();
}

// Récupération du solde de caisse
$caisse_solde = 0;
if(isset($user['matricule'])) {
    try {
        $utilisateur_id = $user['matricule'];
        
        // Totaux Achat et Vente
        $sqlTotal = "SELECT type_transaction, SUM(montant_total) as total 
                     FROM transactions 
                     WHERE utilisateur_id = :utilisateur_id 
                       AND type_transaction IN ('Achat','Vente') 
                     GROUP BY type_transaction";
        $stmtTotal = $con->prepare($sqlTotal);
        $stmtTotal->execute(['utilisateur_id' => $utilisateur_id]);
        $totaux = $stmtTotal->fetchAll(PDO::FETCH_ASSOC);

        $totalAchat = 0;
        $totalVente = 0;
        foreach ($totaux as $t) {
            if ($t['type_transaction'] === 'Achat') {
                $totalAchat = (float)$t['total'];
            } elseif ($t['type_transaction'] === 'Vente') {
                $totalVente = (float)$t['total'];
            }
        }

        // Calcul du solde
        $caisse_solde = $totalVente - $totalAchat;
    } catch (PDOException $e) {
        $caisse_solde = 0;
    }
}

// Fonction de formatage des montants
function formatAmount($value) {
    if (!$value) return "0";
    return number_format($value, 0, ',', ' ');
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | Tableau de Bord</title>
    <?php include 'config/content.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #fa4447;
            --secondary-color: #0099cc;
            --success-color: #28a745;
            --warning-color: #ff9800;
            --dark-color: #333;
            --light-color: #f5f5f5;
        }
        
        body {
            background-color: var(--light-color);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .dashboard-header {
            padding: 20px 0;
        }
        
        .dashboard-title {
            font-size: 22px;
            font-weight: bold;
            color: var(--dark-color);
        }
        
        .stat-card {
            background-color: white;
            border-radius: 12px;
            padding: 16px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-value {
            font-size: 16px;
            font-weight: bold;
            color: var(--primary-color);
        }
        
        .stat-label {
            font-size: 12px;
            color: #666;
            margin-top: 4px;
        }
        
        .card-wrapper {
            width: 250px;
            height: 400px;
            perspective: 1000px;
            margin: 0 auto;
        }
        
        .card {
            position: absolute;
            width: 100%;
            height: 100%;
            border-radius: 16px;
            backface-visibility: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 10px;
            transition: transform 0.6s;
        }
        
        .card-front {
            background-color: var(--primary-color);
            color: white;
        }
        
        .card-back {
            background-color: var(--primary-color);
            color: white;
            transform: rotateY(180deg);
        }
        
        .card.flipped .card-front {
            transform: rotateY(180deg);
        }
        
        .card.flipped .card-back {
            transform: rotateY(0);
        }
        
        .card-title {
            font-size: 30px;
            font-weight: 700;
            margin-top: -10px;
        }
        
        .card-subtitle {
            font-size: 18px;
            font-weight: 500;
            margin-bottom: -5px;
        }
        
        .qr-box {
            background-color: white;
            padding: 10px;
            border-radius: 12px;
            margin-top: -15px;
        }
        
        .color-tabs {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            margin-bottom: 15px;
        }
        
        .color-tab {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin: 5px;
            cursor: pointer;
            border: 2px solid transparent;
        }
        
        .color-tab.active {
            border-color: #333;
        }
        
        .download-btn {
            background-color: var(--dark-color);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
            font-weight: 600;
        }
        
        .profile-content {
            margin-bottom: 30px;
        }
        
        .bottom-actions {
            text-align: center;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container py-4">
        <div class="dashboard-header">
            <h1 class="dashboard-title">Tableau de Bord</h1>
        </div>
        
<div class="row mb-4">
    <div class="col-4 col-md-4 mb-3">
        <div class="stat-card">
            <div class="stat-value"><?php echo formatAmount($user['solde']); ?></div>
            <div class="stat-label">Solde</div>
        </div>
    </div>
    <div class="col-4 col-md-4 mb-3">
        <div class="stat-card">
            <div class="stat-value"><?php echo $annonce ?? 0; ?></div>
            <div class="stat-label">Annonces</div>
        </div>
    </div>
    <div class="col-4 col-md-4 mb-3">
        <div class="stat-card">
            <div class="stat-value"><?php echo formatAmount($caisse_solde); ?></div>
            <div class="stat-label">Caisse</div>
        </div>
    </div>
</div>
        
        <!-- Carte Rouah -->
        <div class="profile-content">
            <div class="card-wrapper">
                <div class="card" id="flipCard">
                    <div class="card-front card">
                        <div class="top-section text-center mb-3">
                            <div class="card-subtitle">Scannez & Découvrez</div>
                            <img src="../assets/logo.png" alt="Logo Rouah" style="width: 80px; height: 80px;">
                            <div class="card-title">Rouah</div>
                        </div>
                        <div class="qr-box">
                            <!-- QR Code généré avec une bibliothèque JS ou image statique -->
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=<?php echo urlencode('https://rouah.net/app/boutique/'.$user['matricule']); ?>" alt="QR Code">
                        </div>
                    </div>
                    <div class="card-back card">
                        <div class="back-text text-center fw-bold" style="font-size: 30px;">
                            <?php echo $user['nom_prenom']; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Couleurs + bouton Télécharger -->
        <div class="bottom-actions">
            <div class="color-tabs">
                <?php
                $colors = [
                    '#fa4447', '#0099cc', '#28a745', '#ff9800',
                    '#8e44ad', '#e67e22', '#34495e', '#1abc9c',
                    '#f39c12', '#2ecc71', '#c0392b', '#3498db',
                ];
                
                foreach ($colors as $color) {
                    echo '<div class="color-tab" style="background-color: ' . $color . ';" onclick="changeCardColor(\'' . $color . '\')"></div>';
                }
                ?>
            </div>
            <a href="#" class="download-btn" onclick="downloadCard()">
                Télécharger la carte
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fonction pour retourner la carte
        function flipCard() {
            const card = document.getElementById('flipCard');
            card.classList.toggle('flipped');
        }
        
        // Ajouter l'événement de clic sur la carte
        document.getElementById('flipCard').addEventListener('click', flipCard);
        
        // Fonction pour changer la couleur de la carte
        function changeCardColor(color) {
            const cards = document.querySelectorAll('.card-front, .card-back');
            cards.forEach(card => {
                card.style.backgroundColor = color;
            });
            
            // Mettre en surbrillance la couleur sélectionnée
            const tabs = document.querySelectorAll('.color-tab');
            tabs.forEach(tab => {
                tab.classList.remove('active');
                if (tab.style.backgroundColor === color) {
                    tab.classList.add('active');
                }
            });
        }
        
        // Fonction pour télécharger la carte
        function downloadCard() {
            alert('La carte sera enregistrée');
            // Ici, vous pouvez ajouter le code pour générer et télécharger l'image de la carte
        }
        
        // Initialiser avec la première couleur active
        document.addEventListener('DOMContentLoaded', function() {
            const firstTab = document.querySelector('.color-tab');
            if (firstTab) {
                firstTab.classList.add('active');
            }
        });
    </script>
</body>
</html>