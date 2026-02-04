<?php
date_default_timezone_set('UTC');
require 'database/database.php';
//session_start();

// Initialize variables
$user = isset($_SESSION['user']) ? $_SESSION['user'] : null;
$matricule = $user['matricule'] ?? null;
$data = [];
$isLoading = true;
$error = null;
$categorie_id = isset($_GET['categorie_id']) ? filter_var($_GET['categorie_id'], FILTER_SANITIZE_NUMBER_INT) : null;


// Fetch partners
try {
    $req = $con->prepare('
        SELECT 
            boutiques.code_boutique,
            boutiques.nom_boutique,
            boutiques.ville_boutique,
            boutiques.pays_boutique,
            utilisateurs.email,
            utilisateurs.telephone,
            TO_BASE64(utilisateurs.photo) AS photo64,
            utilisateurs.type,
            boutiques.adresse_boutique,
            boutiques.categorie_id,
            boutiques.latitude_boutique,
            boutiques.longitude_boutique,
            boutiques.observation_boutique,
            categories.titre_categorie 
        FROM boutiques 
        LEFT JOIN categories ON boutiques.categorie_id = categories.categorie_id
        LEFT JOIN utilisateurs ON utilisateurs.matricule = boutiques.utilisateur_id
        WHERE boutiques.categorie_id = :code
    ');
    $req->bindParam(':code', $categorie_id);
    $req->execute();
    $data = $req->fetchAll(PDO::FETCH_ASSOC);
    $isLoading = false;
} catch (PDOException $e) {
    $isLoading = false;
    $error = 'Erreur de requête : ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Partenaires</title>
    <!-- Bootstrap CSS -->
    <?php include 'config/content.php'; ?>
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Material Icons -->
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        body {
            background-color: #fff;
            font-family: Arial, sans-serif;
        }
        .container {
            padding: 16px;
            min-height: 100vh;
        }
        .search-bar {
            display: flex;
            align-items: center;
            margin-bottom: 16px;
            background-color: #fff;
            border-radius: 8px;
            border: 1px solid #ccc;
            padding: 0 8px;
        }
        .search-icon {
            padding: 8px;
            color: gray;
            font-size: 24px;
        }
        .input {
            flex: 1;
            height: 40px;
            border: none;
            outline: none;
            font-size: 16px;
        }
        .experience-item {
            margin-bottom: 10px;
            border-radius: 8px;
            border: 1px solid #ccc;
            padding: 12px;
            background-color: #fff;
        }
        .experience-item:hover {
            background-color: #f8f9fa;
        }
        .item-content {
            display: flex;
            align-items: center;
        }
        .image {
            width: 50px;
            height: 50px;
            border-radius: 25px;
            margin-right: 16px;
            object-fit: cover;
        }
        .text-container {
            flex: 1;
        }
        .text {
            font-size: 16px;
            font-weight: 500;
            color: #000;
        }
        .data-container {
            display: flex;
            align-items: center;
            margin-top: 4px;
        }
        .data-text {
            font-size: 14px;
            color: gray;
        }
        .icon {
            margin-right: 8px;
            font-size: 16px;
            color: gray;
        }
        .loading-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .error-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background-color: #fff;
        }
        .error-icon {
            font-size: 150px;
            color: #266EF1;
        }
        .error-text {
            font-size: 18px;
            margin: 10px;
            text-align: center;
        }
        .retry-button {
            background-color: #0099cc;
            color: #fff;
            font-size: 16px;
            font-weight: bold;
            padding: 10px 20px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
        }
        .empty-container {
            margin: 25px 15px 5px;
            background-color: #fff;
            border-radius: 6px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .empty-text {
            font-size: 16px;
            color: #888;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if ($isLoading) { ?>
            <div class="loading-container">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Chargement...</span>
                </div>
            </div>
        <?php } elseif ($error) { ?>
            <div class="error-container">
                <i class="material-icons error-icon">signal_wifi_off</i>
                <div class="error-text"><?php echo htmlspecialchars($error); ?></div>
                <button class="retry-button" onclick="window.location.reload()">Réessayer</button>
            </div>
        <?php } else { ?>
            <?php if (!empty($data)) { ?>
                <div class="search-bar">
                    <i class="bi bi-search search-icon"></i>
                    <input
                        type="text"
                        class="input"
                        placeholder="Rechercher..."
                        id="searchInput"
                        oninput="filterPartners()"
                    >
                </div>
            <?php } else { ?>
                <div class="empty-container">
                    <div class="empty-text">Aucune donnée disponible</div>
                </div>
            <?php } ?>

            <div id="partnerList">
                <?php foreach ($data as $item) { ?>
                    <div class="experience-item"
                         data-nom="<?php echo htmlspecialchars(strtolower($item['nom_boutique'] ?? '')); ?>"
                         data-email="<?php echo htmlspecialchars(strtolower($item['email'] ?? '')); ?>"
                         data-telephone="<?php echo htmlspecialchars(strtolower($item['telephone'] ?? '')); ?>"
                         data-categorie="<?php echo htmlspecialchars(strtolower($item['titre_categorie'] ?? '')); ?>"
                         data-adresse="<?php echo htmlspecialchars(strtolower($item['adresse_boutique'] ?? '')); ?>">
                        <a href="#" class="item-content" onclick="showDescription('<?php echo addslashes($item['observation_boutique'] ?? 'Aucune description disponible'); ?>')">
                            <?php if ($item['photo64']) { ?>
                                <img src="data:<?php echo htmlspecialchars($item['type']); ?>;base64,<?php echo htmlspecialchars($item['photo64']); ?>" 
                                     class="image" alt="<?php echo htmlspecialchars($item['nom_boutique'] ?? 'Boutique'); ?>">
                            <?php } else { ?>
                                <img src="../assets/logo.png" class="image" alt="Default Logo">
                            <?php } ?>
                            <div class="text-container">
                                <div class="text"><?php echo htmlspecialchars($item['nom_boutique'] ?? 'Aucun résultat'); ?></div>
                                <div class="data-container">
                                    <i class="bi bi-person icon"></i>
                                    <div class="data-text"><?php echo htmlspecialchars($item['telephone'] ?? 'Aucun résultat'); ?></div>
                                </div>
                                <div class="data-container">
                                    <i class="bi bi-geo-alt icon"></i>
                                    <div class="data-text"><?php echo htmlspecialchars($item['adresse_boutique'] ?? 'Aucun résultat'); ?></div>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    </div>

    <!-- Bootstrap JS and Popper.js -->
    
    <script>
        function filterPartners() {
            const searchText = document.getElementById('searchInput').value.toLowerCase();
            const items = document.querySelectorAll('.experience-item');
            items.forEach(item => {
                const nom = item.getAttribute('data-nom');
                const email = item.getAttribute('data-email');
                const telephone = item.getAttribute('data-telephone');
                const categorie = item.getAttribute('data-categorie');
                const adresse = item.getAttribute('data-adresse');
                if (nom.includes(searchText) || email.includes(searchText) || telephone.includes(searchText) || 
                    categorie.includes(searchText) || adresse.includes(searchText)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }

        function showDescription(description) {
            alert(description);
        }
    </script>
</body>
</html>