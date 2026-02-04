<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | Tableau de bord</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #fa4447;
            --inactive-color: #414d63;
            --white: #fff;
            --shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            padding-bottom: 80px; /* Espace pour la barre de navigation */
            margin: 0;
            padding: 0;
            overflow: hidden; /* Empêche le défilement global */
        }
        
        /* Header Styles */
        .custom-header {
            background-color: var(--white);
            box-shadow: var(--shadow);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
        }
        
        .header-left {
            display: flex;
            align-items: center;
            padding: 10px 0;
        }
        
        .avatar-img {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: 1px solid #ccc;
        }
        
        .header-title {
            color: var(--inactive-color);
            font-size: 20px;
            font-weight: bold;
            margin-left: 8px;
        }
        
        .header-right {
            display: flex;
            align-items: center;
        }
        
        .header-button {
            margin-left: 12px;
            padding: 8px;
            color: var(--inactive-color);
            border: none;
            background: transparent;
        }
        
        .header-button:hover {
            color: var(--primary-color);
        }
        
        /* Navigation Styles */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background-color: var(--white);
            box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
            z-index: 1000;
            padding: 10px 0;
        }
        
        .nav-container {
            display: flex;
            justify-content: space-around;
            align-items: center;
            max-width: 500px;
            margin: 0 auto;
        }
        
        .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none;
            color: var(--inactive-color);
            padding: 5px 10px;
            transition: all 0.3s;
        }
        
        .nav-item.active {
            color: var(--primary-color);
        }
        
        .nav-icon {
            font-size: 24px;
            margin-bottom: 4px;
        }
        
        .nav-label {
            font-size: 12px;
        }
        
        /* Bouton central spécial */
        .nav-center-button {
            position: relative;
            top: -20px;
        }
        
        .main-action-button {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background-color: #000;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 8px rgba(0,0,0,0.3);
            transition: all 0.3s;
            border: none;
            color: var(--white);
        }
        
        .main-action-button:hover, .main-action-button.active {
            background-color: var(--primary-color);
            box-shadow: 0 4px 12px rgba(250, 68, 71, 0.4);
        }
        
        /* Contenu principal - MODIFIÉ pour plein écran */
        .main-content {
            position: fixed;
            top: 60px; /* Hauteur du header */
            left: 0;
            right: 0;
            bottom: 70px; /* Hauteur de la navigation du bas */
            margin: 0;
            padding: 0;
            width: 100%;
            height: calc(100vh - 130px); /* 100vh - header - nav */
            overflow: hidden;
        }
        
        .page {
            display: none;
            width: 100%;
            height: 100%;
            position: absolute;
            top: 0;
            left: 0;
        }
        
        .page.active {
            display: block;
        }
        
        .page-title {
            color: var(--inactive-color);
            margin-bottom: 20px;
            padding: 0 20px;
        }
        
        /* Styles pour les cartes de contenu - MODIFIÉ pour plein écran */
        .content-card {
            background: var(--white);
            border-radius: 0; /* Supprimé les bords arrondis pour plein écran */
            padding: 0;
            margin: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            box-shadow: none; /* Supprimé l'ombre pour plein écran */
        }
        
        /* Styles pour les iframes - MODIFIÉ pour plein écran */
        .content-iframe {
            width: 100%;
            height: 100%;
            border: none;
            border-radius: 0; /* Supprimé les bords arrondis */
            display: block;
        }
        
        .iframe-loading {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100%;
            color: var(--inactive-color);
            background: var(--white);
        }
        
        .placeholder-content {
            text-align: center;
            padding: 40px 20px;
            color: var(--inactive-color);
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            background: var(--white);
        }
        
        .placeholder-content i {
            font-size: 48px;
            margin-bottom: 15px;
            color: #ddd;
        }
        
        /* Styles spécifiques pour les pages avec titre */
        .page-with-title .content-card {
            height: calc(100% - 60px); /* Réduit la hauteur pour accommoder le titre */
        }
        
        .page-with-title .page-title {
            height: 60px;
            display: flex;
            align-items: center;
            margin: 0;
            background: var(--white);
            border-bottom: 1px solid #eee;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .main-content {
                top: 50px;
                bottom: 60px;
                height: calc(100vh - 110px);
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="custom-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div class="header-left">
                    <div class="avatar-img bg-secondary d-flex align-items-center justify-content-center text-white">R</div>
                    <div class="header-title">Rouah</div>
                </div>
                <div class="header-right">
                    <a class="header-button" href='<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/app/CommandeClient'>
                        <i class="fas fa-qrcode"></i>
                    </a>
                    <a class="header-button" href='<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/app/menu'>
                        <i class="fas fa-th"></i>
                    </a>
                    <a class="header-button" href='<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/app/deconnexion'>
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Contenu principal -->
    <main class="main-content">
        <!-- Page Accueil -->
        <div id="accueil" class="page active">
            <div class="content-card">
                <iframe src="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/app/accueil" class="content-iframe" id="iframe-accueil" 
                        onload="iframeLoaded('accueil')" 
                        onerror="iframeError('accueil')"></iframe>
            </div>
        </div>

        <!-- Page Annonces -->
        <div id="annonces" class="page">
            <div class="content-card">
                <iframe src="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/app/annonce" class="content-iframe" id="iframe-annonces" 
                        onload="iframeLoaded('annonces')" 
                        onerror="iframeError('annonces')"></iframe>
            </div>
        </div>

        <!-- Page Publier -->
        <div id="publier" class="page">
            <div class="content-card">
                <iframe src="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/app/EditionAnnonce" class="content-iframe" id="iframe-publier" 
                        onload="iframeLoaded('publier')" 
                        onerror="iframeError('publier')"></iframe>
            </div>
        </div>

        <!-- Page Articles -->
        <div id="articles" class="page">
            <div class="content-card">
                <iframe src="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/app/EditionArticle" class="content-iframe" id="iframe-articles" 
                        onload="iframeLoaded('articles')" 
                        onerror="iframeError('articles')"></iframe>
            </div>
        </div>

        <!-- Page Argent -->
        <div id="argent" class="page">
            <div class="content-card">
                <iframe src="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/app/caisse" class="content-iframe" id="iframe-argent" 
                        onload="iframeLoaded('argent')" 
                        onerror="iframeError('argent')"></iframe>
            </div>
        </div>
    </main>

    <!-- Navigation du bas -->
    <nav class="bottom-nav">
        <div class="nav-container">
            <!-- Accueil -->
            <a href="#" class="nav-item active" onclick="showPage('accueil')">
                <i class="fas fa-home nav-icon"></i>
                <span class="nav-label">Accueil</span>
            </a>
            
            <!-- Annonces -->
            <a href="#" class="nav-item" onclick="showPage('annonces')">
                <i class="fas fa-list-alt nav-icon"></i>
                <span class="nav-label">Annonces</span>
            </a>
            
            <!-- Bouton central Publier -->
            <div class="nav-center-button">
                <button class="main-action-button" onclick="showPage('publier')">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
            
            <!-- Articles -->
            <a href="#" class="nav-item" onclick="showPage('articles')">
                <i class="fas fa-images nav-icon"></i>
                <span class="nav-label">Articles</span>
            </a>
            
            <!-- Argent -->
            <a href="#" class="nav-item" onclick="showPage('argent')">
                <i class="fas fa-university nav-icon"></i>
                <span class="nav-label">Argent</span>
            </a>
        </div>
    </nav>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fonction pour afficher une page spécifique
        function showPage(pageId) {
            // Masquer toutes les pages
            document.querySelectorAll('.page').forEach(page => {
                page.classList.remove('active');
            });
            
            // Afficher la page sélectionnée
            document.getElementById(pageId).classList.add('active');
            
            // Mettre à jour la navigation active
            document.querySelectorAll('.nav-item').forEach(item => {
                item.classList.remove('active');
            });
            
            // Mettre à jour l'élément actif dans la navigation
            if (pageId !== 'publier') {
                const activeNavItem = document.querySelector(`[onclick="showPage('${pageId}')"]`);
                if (activeNavItem) {
                    activeNavItem.classList.add('active');
                }
            } else {
                // Pour le bouton central, on l'active visuellement
                document.querySelector('.main-action-button').classList.add('active');
            }
            
            // Recharger l'iframe si nécessaire (optionnel)
            reloadIframe(pageId);
        }
        
        // Fonction pour recharger l'iframe (optionnel)
        function reloadIframe(pageId) {
            const iframe = document.getElementById(`iframe-${pageId}`);
            // Décommentez la ligne suivante si vous voulez recharger l'iframe à chaque changement de page
            // iframe.src = iframe.src;
        }
        
        // Gestion du chargement des iframes
        function iframeLoaded(pageId) {
            console.log(`Iframe ${pageId} chargée avec succès`);
            // Cacher l'indicateur de chargement si vous en avez un
        }
        
        // Gestion des erreurs de chargement des iframes
        function iframeError(pageId) {
            console.error(`Erreur de chargement de l'iframe ${pageId}`);
            const iframe = document.getElementById(`iframe-${pageId}`);
            const contentCard = iframe.parentElement;
            
            // Remplacer l'iframe par un contenu de secours
            contentCard.innerHTML = `
                <div class="placeholder-content">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h3>Contenu non disponible</h3>
                    <p>Impossible de charger ${pageId}.php</p>
                    <button class="btn btn-primary mt-3" onclick="retryLoad('${pageId}')">
                        <i class="fas fa-redo"></i> Réessayer
                    </button>
                </div>
            `;
        }
        
        // Fonction pour réessayer le chargement
        function retryLoad(pageId) {
            const contentCard = document.querySelector(`#${pageId} .content-card`);
            contentCard.innerHTML = `
                <div class="iframe-loading">
                    <i class="fas fa-spinner fa-spin me-2"></i>
                    Chargement...
                </div>
            `;
            
            // Recréer l'iframe après un court délai
            setTimeout(() => {
                let src = '';
                switch(pageId) {
                    case 'accueil':
                        src = '<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/app/accueil';
                        break;
                    default:
                        src = `${pageId}.php`;
                }
                
                contentCard.innerHTML = `
                    <iframe src="${src}" class="content-iframe" id="iframe-${pageId}" 
                            onload="iframeLoaded('${pageId}')" 
                            onerror="iframeError('${pageId}')"></iframe>
                `;
            }, 500);
        }
        
        // Fonction pour la navigation dans le header
        function navigateTo(destination) {
            alert(`Navigation vers: ${destination}`);
            // Ici vous pouvez ajouter la logique de navigation réelle
        }
        
        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            // Afficher la page d'accueil par défaut
            showPage('accueil');
        });
    </script>
</body>
</html>