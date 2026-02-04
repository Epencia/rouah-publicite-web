<?php
date_default_timezone_set('UTC');
require '../database/database.php';
//session_start();

// Initialize variables
$user = isset($_SESSION['user']) ? $_SESSION['user'] : null;
$matricule = $user['matricule'] ?? null;
$data = [];
$isLoading = true;
$error = null;



// Fetch categories
try {
    $req = $con->prepare('SELECT categorie_id, titre_categorie, etat_categorie, type, TO_BASE64(photo) AS photo64 FROM categories');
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
    <title>Rouah | Catégories</title>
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
            padding: 10px;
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
        .scrollable-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 10px;
        }
        .scrollable-list-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 15px;
            background-color: #fff;
            border-radius: 15px;
            border: 1px solid #ccc;
            text-decoration: none;
            color: inherit;
        }
        .scrollable-list-item:hover {
            background-color: #f8f9fa;
        }
        .image-thumbnail {
            width: 70px;
            height: 70px;
            border-radius: 35px;
            background-color: #C0C0C0;
            object-fit: cover;
        }
        .doctor-categorie {
            font-size: 12px;
            padding: 5px 15px;
            color: #1F41BB;
            text-align: center;
            font-weight: bold;
            width: 100px;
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
                        oninput="filterCategories()"
                    >
                </div>
            <?php } else { ?>
                <div class="empty-container">
                    <div class="empty-text">Aucune donnée disponible</div>
                </div>
            <?php } ?>

            <div class="scrollable-list" id="categoryList">
                <?php foreach ($data as $item) { ?>
                    <a href="partenaires.php?categorie_id=<?php echo htmlspecialchars($item['categorie_id']); ?>" 
                       class="scrollable-list-item"
                       data-titre="<?php echo htmlspecialchars(strtolower($item['titre_categorie'])); ?>">
                        <?php if ($item['photo64']) { ?>
                            <img src="data:<?php echo htmlspecialchars($item['type']); ?>;base64,<?php echo htmlspecialchars($item['photo64']); ?>" 
                                 class="image-thumbnail" alt="<?php echo htmlspecialchars($item['titre_categorie']); ?>">
                        <?php } else { ?>
                            <img src="../assets/logo.png" class="image-thumbnail" alt="Default Logo">
                        <?php } ?>
                        <div class="doctor-categorie"><?php echo htmlspecialchars($item['titre_categorie']); ?></div>
                    </a>
                <?php } ?>
            </div>
        <?php } ?>
    </div>

    <!-- Bootstrap JS and Popper.js -->
    
    <script>
        function filterCategories() {
            const searchText = document.getElementById('searchInput').value.toLowerCase();
            const items = document.querySelectorAll('.scrollable-list-item');
            items.forEach(item => {
                const titre = item.getAttribute('data-titre');
                if (titre.includes(searchText)) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>