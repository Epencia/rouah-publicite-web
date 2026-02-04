<?php
// Configuration de la base de données
require 'database/database.php';

date_default_timezone_set('UTC');

// Récupération des chaînes
$req = $con->prepare("SELECT u.matricule, u.utilisateur_id, u.nom_prenom, u.telephone, TO_BASE64(u.photo) AS user_photo, u.type AS user_type
FROM licences l
LEFT JOIN utilisateurs u ON l.utilisateur_id = u.utilisateur_id
       AND l.etat_licence = 'Actif'
       AND CURDATE() BETWEEN l.date_debut AND l.date_fin
WHERE u.etat = 'Actif'
  AND l.code_licence IS NOT NULL 
GROUP BY u.utilisateur_id");
$req->execute();
$chaines = $req->fetchAll(PDO::FETCH_ASSOC);

// Simulation des données utilisateur
$user = [
    'matricule' => '001',
    'nom_prenom' => 'John Doe'
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | Chaînes</title>
    <?php include 'config/content.php'; ?>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #fa4447;
            --card-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        body {
            background-color: #f5f5f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-bottom: 80px;
        }
        
        /* Header Styles */
        .custom-header {
            background-color: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        /* Search Bar */
        .search-bar {
            background-color: white;
            border-radius: 6px;
            margin: 10px;
            padding: 8px 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .search-input {
            border: none;
            outline: none;
            width: 100%;
            padding: 5px 10px;
            font-size: 16px;
        }
        
        /* Grid Layout */
        .chaines-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            padding: 10px;
        }
        
        .chaine-card {
            background-color: white;
            border-radius: 15px;
            border: 1px solid #ccc;
            padding: 15px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            transition: transform 0.2s;
            box-shadow: var(--card-shadow);
        }
        
        .chaine-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        
        .chaine-image {
            width: 70px;
            height: 70px;
            border-radius: 35px;
            object-fit: cover;
            background-color: #C0C0C0;
            margin-bottom: 10px;
        }
        
        .chaine-name {
            font-size: 12px;
            color: var(--primary-color);
            font-weight: bold;
            text-align: center;
            width: 100px;
            line-height: 1.2;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .chaine-id {
            font-size: 12px;
            color: var(--primary-color);
            font-weight: bold;
            text-align: center;
            width: 100px;
            line-height: 1.2;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        /* Skeleton Loading */
        .skeleton-card {
            background-color: white;
            border-radius: 15px;
            border: 1px solid #ccc;
            padding: 15px;
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .skeleton-image {
            width: 70px;
            height: 70px;
            border-radius: 35px;
            background-color: #E0E0E0;
            margin-bottom: 10px;
        }
        
        .skeleton-text {
            width: 80px;
            height: 10px;
            background-color: #E0E0E0;
            border-radius: 4px;
        }
        
        /* Error State */
        .error-container {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
            text-align: center;
            background-color: white;
            min-height: 100vh;
        }
        
        .error-icon {
            font-size: 150px;
            color: var(--primary-color);
            margin-bottom: 20px;
        }
        
        .error-text {
            font-size: 18px;
            color: var(--primary-color);
            margin-bottom: 20px;
            text-align: center;
        }
        
        .retry-button {
            background-color: var(--primary-color);
            color: white;
            padding: 10px 30px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 700;
            border: none;
            cursor: pointer;
        }
        
        /* No Data State */
        .no-data-container {
            background-color: white;
            border-radius: 6px;
            margin: 25px 15px 5px 15px;
            padding: 15px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .no-data-text {
            color: #888;
            text-align: center;
            margin: 0;
        }
        
        /* Floating Button */
        .floating-button {
            position: fixed;
            bottom: 30px;
            right: 20px;
            background-color: var(--primary-color);
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            box-shadow: 0 4px 8px rgba(0,0,0,0.3);
            z-index: 1000;
        }
    </style>
</head>
<body>
    <!-- Header -->
   
    <!-- Content -->
    <main>
        <h2 class="fw-bold text-dark" style="padding: 20px;">Chaines
                        <a style="float:right;" class="btn btn-outline-secondary me-2" href="<?php echo rtrim((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER["PHP_SELF"]), '/'); ?>/app/bienvenue">
                            <i class="bi bi-arrow-left me-2"></i>Retour
                        </a>
                    </h2><br>
        <?php if (empty($chaines)): ?>
            <!-- No Data State -->
            <div class="no-data-container">
                <p class="no-data-text">Aucune donnée disponible</p>
            </div>
        <?php else: ?>
            <!-- Search Bar -->
            <div class="search-bar d-flex align-items-center">
                <i class="fas fa-search text-muted me-2"></i>
                <input type="text" class="search-input" placeholder="Rechercher..." id="searchInput">
            </div>

            <!-- Chaînes Grid -->
            <div class="chaines-grid" id="chainesGrid">
                <?php foreach ($chaines as $item): ?>
                    <div class="chaine-card" data-searchable="<?= htmlspecialchars(strtolower($item['nom_prenom'])) ?>">
                        <?php if ($item['user_photo']): ?>
                            <img src="data:<?= $item['user_type'] ?>;base64,<?= $item['user_photo'] ?>" 
                                 alt="<?= htmlspecialchars($item['nom_prenom']) ?>" 
                                 class="chaine-image">
                        <?php else: ?>
                            <img src="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/assets/logo.png" alt="Logo" class="chaine-image">
                        <?php endif; ?>
                        <div class="chaine-name"><?= htmlspecialchars($item['nom_prenom']) ?></div>
                        <div hidden class="chaine-id"><?= htmlspecialchars($item['matricule']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
   

 
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Recherche en temps réel
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            const chainesGrid = document.getElementById('chainesGrid');
            
            if (searchInput && chainesGrid) {
                searchInput.addEventListener('input', function() {
                    const searchTerm = this.value.toLowerCase();
                    const chaines = chainesGrid.querySelectorAll('.chaine-card');
                    
                    chaines.forEach(chaine => {
                        const searchableText = chaine.getAttribute('data-searchable');
                        if (searchableText.includes(searchTerm)) {
                            chaine.style.display = 'flex';
                        } else {
                            chaine.style.display = 'none';
                        }
                    });
                });
            }

            // Rafraîchissement automatique toutes les 10 secondes
            setInterval(refreshData, 10000);
        });

        function refreshData() {
            // Simuler un rafraîchissement des données
            // Dans une vraie application, vous feriez un appel AJAX ici
            console.log('Rafraîchissement des données...');
        }

        function navigateTo(destination) {
            alert('Navigation vers: ' + destination);
            // Implémentez votre logique de navigation ici
        }

        // Gestion du clic sur une chaîne
        function navigateToProduits(item) {
            // Redirection vers la page des produits avec les données de l'item
            window.location.href = `<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/app/boutique/${item.matricule}`;
        }

        // Ajouter les événements de clic aux cartes chaînes
        document.addEventListener('DOMContentLoaded', function() {
            const chaineCards = document.querySelectorAll('.chaine-card');
            chaineCards.forEach(card => {
                card.addEventListener('click', function() {
                    // Récupérer les données de la chaîne
                    const chaineName = this.querySelector('.chaine-name').textContent;
                     const chaineId = this.querySelector('.chaine-id').textContent;
                    // Rediriger vers la page des produits
                    window.location.href = '<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/app/boutique/' + encodeURIComponent(chaineId);
                });
            });
        });
    </script>
</body>
</html>