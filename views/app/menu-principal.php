<?php
////session_start();


// Static menu data
$menuItems = [
    [
        'id' => '1',
        'icon' => 'credit_card', // Material Icons equivalent
        'titre' => 'MON COMPTE',
        'libelle' => "Suivre l'activité de son compte",
        'src' => 'dashboard'
    ],
    [
        'id' => '2',
        'icon' => 'person_outline',
        'titre' => 'MON PROFIL',
        'libelle' => 'Voir votre profil utilisateur',
        'src' => 'profil'
    ],
    [
        'id' => '3',
        'icon' => 'add_box',
        'titre' => 'PUBLIER UNE ANNONCE',
        'libelle' => 'Publier une annonce',
        'src' => 'EditionAnnonce'
    ],
    [
        'id' => '4',
        'icon' => 'description',
        'titre' => 'MES ANNONCES',
        'libelle' => 'Voir mes annonces',
        'src' => 'MesAnnonces'
    ],
    [
        'id' => '5',
        'icon' => 'map',
        'titre' => 'PUBLICITÉS',
        'libelle' => 'Voir toutes les publicités',
        'src' => 'publicite'
    ],
    [
        'id' => '6',
        'icon' => 'warning',
        'titre' => 'AVIS DE RECHERCHE',
        'libelle' => 'Voir tous les avis de recherche',
        'src' => 'AvisRecherche'
    ],
    [
        'id' => '7',
        'icon' => 'shopping_cart',
        'titre' => 'MES ARTICLES',
        'libelle' => "Voir mon catalogue d'articles",
        'src' => 'EditionArticle'
    ],
    [
        'id' => '8',
        'icon' => 'key',
        'titre' => 'CODE MARCHAND',
        'libelle' => 'Voir votre code unique',
        'src' => 'CodeMarchand'
    ],
    [
        'id' => '9',
        'icon' => 'account_balance',
        'titre' => 'CAISSE & ARGENT',
        'libelle' => 'Gestion de la caisse',
        'src' => 'caisse'
    ],
    [
        'id' => '10',
        'icon' => 'account_balance_wallet',
        'titre' => 'RECHARGEMENT SOLDE',
        'libelle' => 'Recharger votre solde',
        'src' => 'rechargement'
    ],
    [
        'id' => '11',
        'icon' => 'contacts',
        'titre' => 'MES CONTACTS',
        'libelle' => 'Voir mon répertoire téléphonique',
        'src' => 'contact'
    ],
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Principal</title>
    <!-- Bootstrap CSS -->
    <?php include 'config/content.php'; ?>
    <!-- Material Icons -->
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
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
        .list-item {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            border-radius: 8px;
            background-color: #fff;
            padding: 16px;
            border: 1px solid #ccc;
            text-decoration: none;
            color: inherit;
        }
        .list-item:hover {
            background-color: #f8f9fa;
        }
        .card-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #eff1f5;
            margin-right: 16px;
        }
        .card-icon i {
            font-size: 24px;
            color: #000;
        }
        .text-container {
            flex: 1;
        }
        .text {
            font-size: 16px;
            font-weight: 500;
            color: #000;
        }
        .data-text {
            font-size: 14px;
            color: gray;
        }
    </style>
</head>
<body>
    <div class="container">
         <h2 class="fw-bold text-dark">Menu
                        <a style="float:right;" class="btn btn-outline-secondary me-2" href="<?php echo rtrim((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER["PHP_SELF"]), '/'); ?>/app/dashboard">
                            <i class="bi bi-arrow-left me-2"></i>Retour
                        </a>
                    </h2><br>
        <div class="search-bar">
            <i class="bi bi-search search-icon"></i>
            <input
                type="text"
                class="input"
                placeholder="Rechercher..."
                id="searchInput"
                oninput="filterMenu()"
            >
        </div>
        <div id="menuList">
            <?php foreach ($menuItems as $item) { ?>
                <a href="<?php echo rtrim((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER["PHP_SELF"]), '/'); ?>/app/<?php echo htmlspecialchars($item['src']); ?>" class="list-item"
                   data-titre="<?php echo htmlspecialchars(strtolower($item['titre'])); ?>"
                   data-libelle="<?php echo htmlspecialchars(strtolower($item['libelle'])); ?>">
                    <div class="card-icon">
                        <i class="material-icons"><?php echo htmlspecialchars($item['icon']); ?></i>
                    </div>
                    <div class="text-container">
                        <div class="text"><?php echo htmlspecialchars($item['titre']); ?></div>
                        <div class="data-text"><?php echo htmlspecialchars($item['libelle']); ?></div>
                    </div>
                </a>
            <?php } ?>
        </div>
    </div>

    <!-- Bootstrap JS and Popper.js -->
    
    <script>
        function filterMenu() {
            const searchText = document.getElementById('searchInput').value.toLowerCase();
            const items = document.querySelectorAll('.list-item');
            items.forEach(item => {
                const titre = item.getAttribute('data-titre');
                const libelle = item.getAttribute('data-libelle');
                if (titre.includes(searchText) || libelle.includes(searchText)) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>