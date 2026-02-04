<?php 
date_default_timezone_set('UTC');
require 'database/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $numero_carte = $_POST['sai_code'] ?? '';
    $utilisateur_id = $_POST['sai_matricule'] ?? '';
    $latitude = $_POST['sai_latitude'] ?? '';
    $longitude = $_POST['sai_longitude'] ?? '';
    
    // Vérifier d'abord si la carte existe
    $checkCarte = $con->prepare('SELECT COUNT(*) as count FROM cartes WHERE numero_carte = :numero_carte');
    $checkCarte->bindParam(':numero_carte', $numero_carte);
    $checkCarte->execute();
    $result = $checkCarte->fetch(PDO::FETCH_ASSOC);
    
    if ($result['count'] == 0) {
        // Carte non trouvée
        echo "Carte non reconnue";
        exit;
    }
    
    // Carte trouvée, procéder à l'insertion de la géolocalisation
    $id_geoip = $numero_carte . '_' . date('YmdHis');
    $date = date('Y-m-d');
    $heure = date('H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? "";
    
    // Vous pouvez utiliser un service d'API pour obtenir les détails de localisation
    // Pour l'instant, on laisse les champs vides ou avec des valeurs par défaut
    $ville = "";
    $pays = "";
    $adresse = null;
    $couleur = "red";
    $observation = "Géolocalisation automatique";
    $etat_geoip = "Actif";
    
    $req = $con->prepare('INSERT INTO geolocalisation 
                         (id_geoip, utilisateur_id, longitude, latitude, ip, pays, ville, adresse, couleur, date, heure, observation, etat_geoip) 
                         VALUES 
                         (:id_geoip, :utilisateur_id, :longitude, :latitude, :ip, :pays, :ville, :adresse, :couleur, :date, :heure, :observation, :etat_geoip)');
    
    $req->bindParam(':id_geoip', $id_geoip);
    $req->bindParam(':utilisateur_id', $utilisateur_id);
    $req->bindParam(':longitude', $longitude);
    $req->bindParam(':latitude', $latitude);
    $req->bindParam(':ip', $ip);
    $req->bindParam(':pays', $pays);
    $req->bindParam(':ville', $ville);
    $req->bindParam(':adresse', $adresse);
    $req->bindParam(':couleur', $couleur);
    $req->bindParam(':date', $date);
    $req->bindParam(':heure', $heure);
    $req->bindParam(':observation', $observation);
    $req->bindParam(':etat_geoip', $etat_geoip);
    
    $sol = $req->execute();
    echo $sol ? "Succes" : "Echec de l'insertion";
    exit;
}

// Récupérer l'ID depuis l'URL pour pré-remplir
$numero_carte = $_GET['id'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Rouah | Code d'accès à mon ordinateur</title>
   <link rel="icon" href="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/assets/logo.png" type="image/x-icon"/>

  <style>
    body {
      font-family: 'Segoe UI', sans-serif;
      background: #f0f4f8;
      margin: 0;
      padding: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      height: 100vh;
    }
    .card {
      background: #fff;
      padding: 30px 40px;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
      text-align: center;
      max-width: 400px;
      width: 100%;
    }
    h1 {
      margin-top: 60px;
      color: #333;
    }
    p {
      color: #666;
      margin-bottom: 30px;
    }
    #block {
      display: none;
      background-color: #ffe0e0;
      color: #a00;
      padding: 20px;
      border-radius: 10px;
      margin-top: 20px;
      font-weight: bold;
      border: 1px solid #a00;
    }
    #retry {
      display: none;
      margin-top: 20px;
      padding: 10px 20px;
      background-color: #007BFF;
      color: white;
      border: none;
      border-radius: 6px;
      cursor: pointer;
    }
    #otp-box {
      display: none;
      margin-top: 20px;
    }
    #otp {
      font-size: 24px;
      font-weight: bold;
      letter-spacing: 5px;
      background-color: #f8f9fa;
      padding: 10px 20px;
      border: 1px dashed #007BFF;
      border-radius: 8px;
      display: inline-block;
    }
    #continue {
      margin-top: 15px;
      padding: 10px 20px;
      background-color: #28a745;
      color: white;
      border: none;
      border-radius: 6px;
      cursor: pointer;
    }
    #error-message {
      display: none;
      background-color: #f8d7da;
      color: #721c24;
      padding: 15px;
      border-radius: 8px;
      margin-top: 20px;
      border: 1px solid #f5c6cb;
    }
  </style>
</head>
<body onload="initGeolocation()">

  <div class="card">
    <h1>🔐 Code d'accès à mon ordinateur</h1>
    <p>Cette étape est obligatoire pour avoir le mot de passe.</p>

    <div id="block">⚠️ Vous devez autoriser l'accès à la localisation. La page va être bloquée.</div>
    <div id="error-message"></div>
    <button id="retry" onclick="location.reload()">🔄 Réessayer</button>

    <div id="otp-box">
      <p>✅ Localisation autorisée ! Voici votre code OTP :</p>
      <div id="otp">------</div>
      <br />
      <button id="continue">➡️ Continuer</button>
    </div>
  </div>

  <!-- Champs cachés pour ID -->
  <input type="hidden" id="code" value="<?php echo htmlspecialchars($numero_carte); ?>">
  <input type="hidden" id="matricule" value="<?php echo htmlspecialchars($numero_carte); ?>">

  <script>
    function generateOTP(length = 6) {
      let otp = '';
      for (let i = 0; i < length; i++) {
        otp += Math.floor(Math.random() * 10);
      }
      return otp;
    }

    function initGeolocation() {
      let userResponded = false;
      const timeout = setTimeout(() => {
        if (!userResponded) {
          document.getElementById('block').style.display = 'block';
        }
      }, 5000);

      if ("geolocation" in navigator) {
        navigator.geolocation.getCurrentPosition(
          (position) => {
            userResponded = true;
            clearTimeout(timeout);

            const latitude = position.coords.latitude.toFixed(6);
            const longitude = position.coords.longitude.toFixed(6);
            const otp = generateOTP();

            document.getElementById('otp').innerText = otp;
            document.getElementById('otp-box').style.display = 'block';

            const data = {
              sai_latitude: latitude,
              sai_longitude: longitude,
              sai_code: document.getElementById("code").value,
              sai_matricule: document.getElementById("matricule").value,
            };

            fetch(window.location.href, {
              method: "POST",
              headers: {
                "Content-Type": "application/x-www-form-urlencoded",
              },
              body: new URLSearchParams(data),
            })
            .then(response => response.text())
            .then(result => {
              console.log("Réponse du serveur :", result);
              if (result === "Appareil non reconnu") {
                document.getElementById('otp-box').style.display = 'none';
                document.getElementById('error-message').innerText = "❌ Appareil non reconnu. Veuillez vérifier votre numéro de serie.";
                document.getElementById('error-message').style.display = 'block';
              } else if (result === "Succes") {
                console.log("Géolocalisation enregistrée avec succès");
              } else {
                console.warn("Réponse inattendue:", result);
              }
            })
            .catch(error => {
              console.error("Erreur lors de l'envoi :", error);
              document.getElementById('error-message').innerText = "❌ Erreur de connexion au serveur.";
              document.getElementById('error-message').style.display = 'block';
            });
          },
          (error) => {
            userResponded = true;
            clearTimeout(timeout);
            document.getElementById('block').style.display = 'block';
            if (error.code === error.PERMISSION_DENIED) {
              document.getElementById('error-message').innerText = "⛔ Vous avez refusé la localisation. Cette étape est obligatoire.";
              document.getElementById('error-message').style.display = 'block';
              document.getElementById('retry').style.display = 'inline-block';
            }
          }
        );
      } else {
        clearTimeout(timeout);
        document.getElementById('block').innerText = "⚠️ La géolocalisation n'est pas supportée par votre navigateur.";
        document.getElementById('block').style.display = 'block';
      }
    }

    // Ajouter un gestionnaire d'événement pour le bouton continuer
    document.addEventListener('DOMContentLoaded', function() {
      const continueBtn = document.getElementById('continue');
      if (continueBtn) {
        continueBtn.addEventListener('click', function() {
          // Redirection ou action suivante
          alert("Code OTP validé ! Vous pouvez maintenant continuer.");
          // window.location.href = "page_suivante.php";
        });
      }
    });
  </script>

</body>
</html>