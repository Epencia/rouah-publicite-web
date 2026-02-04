<?php
date_default_timezone_set('UTC');
require 'database/database.php';

// Simulated user data (replace with actual session or authentication logic)
$user = [
    'matricule' => isset($_GET['matricule']) ? $_GET['matricule'] : null
];

// Fetch notification counts
try {
    // Publicités
    $req = $con->prepare('SELECT * FROM annonces, utilisateurs WHERE utilisateurs.matricule=annonces.utilisateur_id AND annonces.categorie="Publicité" AND annonces.etat="Actif"');
    $req->execute();
    $count = $req->rowCount();
} catch (PDOException $e) {
    $count = 0;
}

try {
    // Avis de recherche
    $req = $con->prepare('SELECT * FROM annonces, utilisateurs WHERE utilisateurs.matricule=annonces.utilisateur_id AND annonces.categorie="Avis de recherche" AND annonces.etat="Actif"');
    $req->execute();
    $countAvis = $req->rowCount();
} catch (PDOException $e) {
    $countAvis = 0;
}

try {
    // Articles
    $req = $con->prepare('SELECT * FROM articles WHERE etat="Actif"');
    $req->execute();
    $countArticle = $req->rowCount();
} catch (PDOException $e) {
    $countArticle = 0;
}

try {
    // Outils
    $req = $con->prepare('SELECT * FROM outils WHERE etat="Actif"');
    $req->execute();
    $countOutils = $req->rowCount();
} catch (PDOException $e) {
    $countOutils = 0;
}

try {
    // Versets
    $stmt = $con->prepare("SELECT texte FROM versets WHERE etat = :etat");
    $stmt->execute(['etat' => 'Actif']);
    $versets = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'texte');
} catch (PDOException $e) {
    $versets = [];
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Rouah | Bienvenue</title>

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <!-- Font Awesome 6 -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

  <style>
    :root {
      --primary: #414d63;
      --light-bg: #f8faf9;
      --border: #e2e8f0;
      --text: #2d3748;
      --gray: #718096;
    }

    body {
      background: #fff;
      min-height: 100vh;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }

    .onboarding-card {
      max-width: 420px;
      width: 100%;
      text-align: center;
    }

    .logo {
      width: 80px;
      height: 80px;
      color: white;
      font-size: 38px;
      font-weight: 800;
      border-radius: 20px;
      margin: 0 auto 16px;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .title {
      font-size: 36px;
      font-weight: 800;
      color: var(--primary);
      letter-spacing: -0.5px;
      margin-bottom: 10px;
    }

    .subtitle {
      font-size: 15px;
      color: var(--gray);
      line-height: 1.5;
      margin-bottom: 40px;
      padding: 0 20px;
    }

    /* Cercle des fonctionnalités */
    .circle-wrapper {
      position: relative;
      width: 420px;
      height: 420px;
      max-width: 92vw;
      max-height: 92vw;
      margin: 40px auto;
    }

    .feature {
      position: absolute;
      top: 50%;
      left: 50%;
      width: 100px;
      text-align: center;
      cursor: pointer;
      transition: transform 0.3s ease;
    }

    .feature:hover {
      transform: translate(-50%, -50%) scale(1.08);
    }

    .feature-icon {
      width: 70px;
      height: 70px;
      margin: 0 auto 10px;
      background: var(--light-bg);
      border: 2px solid var(--border);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 26px;
      color: var(--primary);
      box-shadow: 0 4px 10px rgba(0,0,0,0.12);
      transition: all 0.3s ease;
    }

    .feature:hover .feature-icon {
      box-shadow: 0 8px 20px rgba(44,85,48,0.2);
      border-color: #8fb996;
    }

    .feature-name {
      font-size: 12.5px;
      font-weight: 600;
      color: var(--text);
    }

    /* Centre */
    .center-feature {
      z-index: 10;
    }

    .center-feature .feature-icon {
      width: 86px;
      height: 86px;
      background: var(--primary);
      color: white;
      font-size: 34px;
      box-shadow: 0 8px 16px rgba(44,85,48,0.3);
      border: none;
    }

    .center-feature .feature-name {
      margin-top: 12px;
      font-weight: 700;
      font-size: 14px;
      color: var(--primary);
    }

    /* Boutons */
    .auth-buttons {
      display: flex;
      gap: 14px;
      padding: 0 20px;
      margin-top: 20px;
    }

    .btn-auth {
      flex: 1;
      height: 56px;
      border-radius: 14px;
      font-weight: 600;
      font-size: 17px;
      transition: all 0.3s ease;
    }

    .btn-login {
      background: var(--primary);
      color: white;
      border: none;
      box-shadow: 0 4px 10px rgba(44,85,48,0.25);
    }

    .btn-login:hover {
      background: white;
      //transform: translateY(-2px);
      border: 2px solid var(--primary)
    }

    .btn-signup {
      background: white;
      color: var(--primary);
      border: 2px solid var(--border);
    }

    .btn-signup:hover {
      border-color: #414d63;
      background: #f8fff9;
      transform: translateY(-2px);
    }

    @media (max-width: 480px) {
      .circle-wrapper { width: 92vw; height: 92vw; }
      .title { font-size: 32px; }
    }
  </style>
</head>
<body>

  <div class="onboarding-card">
    <!-- Logo & Titre -->
    <div class="logo"><img src="../assets/logo.png" class="logo" alt="Logo"></div>
    <h1 class="title">Rouah</h1>
    <?php if (!empty($versets)) { $randomVerse = $versets[array_rand($versets)];
 ?>
    <p class="subtitle">
      <?php echo htmlspecialchars($randomVerse); ?>    
    </p>
  <?php } ?>

    <!-- Cercle des fonctionnalités -->
    <div class="circle-wrapper" id="circle"></div>

    <!-- Boutons -->
    <div class="auth-buttons">
      <button class="btn btn-auth btn-login" onclick="window.location.href='<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/app/connexion'">
        Connexion
      </button>
      <button class="btn btn-auth btn-signup" onclick="window.location.href='<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/app/inscription'">
        Inscription
      </button>
    </div>
  </div>

  <script>
    const features = [
      { name: "Annonces", src:"annonce", icon: "fa-bullhorn" },
      { name: "Catalogues", src:"catalogue", icon: "fa-book" },
      { name: "Certificats", src:"badge", icon: "fa-id-card" },
      { name: "Comptoir", src:"comptoir", icon: "fa-search" },
      { name: "Outils", src:"outils", icon: "fa-tools" },
      { name: "Partenaires", src:"partenaires", icon: "fa-handshake" },
      { name: "Galeries", src:"galerie", icon: "fa-folder", center: true }
    ];

    const circle = document.getElementById('circle');
    const diameter = circle.offsetWidth;
    const radius = diameter * 0.42;

    features.forEach((feat, i) => {
      const div = document.createElement('div');
      div.className = 'feature';
      if (feat.center) div.classList.add('center-feature');

      const angle = i * 60 - 90; // commence en haut
      const rad = angle * Math.PI / 180;
      const x = radius * Math.cos(rad);
      const y = radius * Math.sin(rad);

      div.style.transform = feat.center 
        ? 'translate(-50%, -50%)' 
        : `translate(calc(-50% + ${x}px), calc(-50% + ${y}px))`;

      div.innerHTML = `
        <div class="feature-icon">
          <i class="fas ${feat.icon}"></i>
        </div>
        <div class="feature-name">${feat.name}</div>
      `;

div.onclick = () => window.location.href = `<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/app/${feat.src}`;

      circle.appendChild(div);
    });
  </script>

</body>
</html>