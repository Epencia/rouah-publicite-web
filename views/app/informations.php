<?php
date_default_timezone_set('UTC');
require 'database/database.php';

// Fetch FAQ data
try {
    $req = $con->prepare('SELECT * FROM informations WHERE etat="Actif"');
    $req->execute();
    $data = $req->fetchAll(PDO::FETCH_ASSOC);
    $error = null;
} catch (PDOException $e) {
    $data = [];
    $error = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | Informations</title>
    <!-- Bootstrap CSS -->
    <?php include 'config/content.php'; ?>
    <!-- Feather Icons -->
    <link href="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #fff;
            font-family: Arial, sans-serif;
        }
        .container {
            padding: 16px;
        }
        .search-bar {
            display: flex;
            align-items: center;
            margin-bottom: 16px;
            background-color: #fff;
            border-radius: 8px;
            border: 1px solid #ccc;
        }
        .search-icon {
            padding: 8px;
            color: gray;
        }
        .search-input {
            flex: 1;
            height: 40px;
            border: none;
            outline: none;
            font-size: 16px;
        }
        .no-data {
            margin: 25px 15px 5px;
            padding: 10px 15px;
            background-color: #fff;
            border-radius: 6px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            text-align: center;
            color: #888;
        }
        .accordion-item {
            margin-bottom: 10px;
            border: 1px solid #ccc;
            border-radius: 8px;
        }
        .accordion-button {
            background-color: #fff;
            color: #333;
            font-size: 17px;
            font-weight: bold;
            text-align: justify;
            padding: 12px;
            border-radius: 8px;
        }
        .accordion-button:not(.collapsed) {
            background-color: #f8f9fa;
            color: #333;
        }
        .accordion-body {
            padding: 12px;
            font-size: 16px;
            text-align: justify;
            color: #333;
        }
        .loading-container, .error-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100vh;
            background-color: #fff;
        }
        .error-icon {
            font-size: 150px;
            color: #fa4447;
        }
        .error-text {
            font-size: 18px;
            color: #333;
            margin: 10px;
            text-align: center;
        }
        .retry-button {
            background-color: #fa4447;
            color: #fff;
            font-size: 16px;
            font-weight: bold;
            padding: 10px 20px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="container">

         <h2 class="fw-bold text-dark">Informations
                        <a style="float:right;" class="btn btn-outline-secondary me-2" href="<?php echo rtrim((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER["PHP_SELF"]), '/'); ?>/app/bienvenue">
                            <i class="bi bi-arrow-left me-2"></i>Retour
                        </a>
                    </h2><br>

        <?php if ($error) { ?>
            <div class="error-container">
                <i data-feather="wifi-off" class="error-icon"></i>
                <div class="error-text">Pas de connexion internet !</div>
                <button class="retry-button" onclick="window.location.reload()">Réessayer</button>
            </div>
        <?php } elseif (empty($data)) { ?>
            <div class="no-data">Aucune donnée disponible</div>
        <?php } else { ?>
            <div class="search-bar">
                <i data-feather="search" class="search-icon"></i>
                <input type="text" class="search-input" id="searchInput" placeholder="Rechercher...">
            </div>
            <div class="accordion" id="faqAccordion">
                <?php foreach ($data as $item) { ?>
                    <div class="accordion-item" data-question="<?php echo htmlspecialchars(strtolower($item['question'])); ?>" data-reponse="<?php echo htmlspecialchars(strtolower($item['reponse'])); ?>">
                        <h2 class="accordion-header" id="heading<?php echo $item['id']; ?>">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $item['id']; ?>" aria-expanded="false" aria-controls="collapse<?php echo $item['id']; ?>">
                                <?php echo htmlspecialchars($item['question']); ?>
                            </button>
                        </h2>
                        <div id="collapse<?php echo $item['id']; ?>" class="accordion-collapse collapse" aria-labelledby="heading<?php echo $item['id']; ?>" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                <?php echo htmlspecialchars($item['reponse'] ?: 'Pas de réponse'); ?>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    </div>

    <!-- Bootstrap JS and Popper.js -->
    
    <!-- Feather Icons JS -->
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
    <script>
        // Initialize Feather Icons
        feather.replace();

        // Search functionality
        const searchInput = document.getElementById('searchInput');
        const accordionItems = document.querySelectorAll('.accordion-item');

        searchInput.addEventListener('input', () => {
            const searchTerm = searchInput.value.toLowerCase();
            accordionItems.forEach(item => {
                const question = item.dataset.question;
                const reponse = item.dataset.reponse;
                if (question.includes(searchTerm) || reponse.includes(searchTerm)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>