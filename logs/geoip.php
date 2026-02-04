<?php 
date_default_timezone_set('UTC');
require '../database/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id_position = $_POST['sai_code'] . date('His');
  $utilisateur_id = $_POST['sai_matricule'];
  $objet_id = $_POST['sai_code'];
  $date = date('Y-m-d');
  $heure = date('H:i:s');
  $latitude = $_POST['sai_latitude'];
  $longitude = $_POST['sai_longitude'];
  $adresse_ip = "";
  $ville = "";
  $pays = "";
  $couleur = "red";
  $etat_position = "Actif";

  $req = $con->prepare('INSERT INTO geolocalisation VALUES (:id_position,:utilisateur_id,:objet_id,:longitude,:latitude,:adresse_ip,:pays,:ville,:couleur,:date,:heure,:etat_position)');
  $req->bindParam(':id_position', $id_position);
  $req->bindParam(':utilisateur_id', $utilisateur_id);
  $req->bindParam(':objet_id', $objet_id);
  $req->bindParam(':longitude', $longitude);
  $req->bindParam(':latitude', $latitude);
  $req->bindParam(':adresse_ip', $adresse_ip);
  $req->bindParam(':pays', $pays);
  $req->bindParam(':ville', $ville);
  $req->bindParam(':couleur', $couleur);
  $req->bindParam(':date', $date);
  $req->bindParam(':heure', $heure);
  $req->bindParam(':etat_position', $etat_position);
  
  $sol = $req->execute();
  echo $sol ? "Succes" : "Echec";
  exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Adorès | Code d'accès à mon ordinateur</title>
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
  </style>
</head>
<body onload="initGeolocation()">

  <div class="card">
    <h1>🔐 Code d'accès à mon ordinateur</h1>
    <p>Cette étape est obligatoire pour avoir le mot de passe.</p>

    <div id="block">⚠️ Vous devez autoriser l'accès à la localisation. La page va être bloquée.</div>
    <button id="retry" onclick="location.reload()">🔄 Réessayer</button>

    <div id="otp-box">
      <p>✅ Localisation autorisée ! Voici votre code OTP :</p>
      <div id="otp">------</div>
      <br />
      <button id="continue">➡️ Continuer</button>
    </div>
  </div>

  <!-- Champs cachés pour ID -->
  <input type="hidden" id="code" value="<?php echo $_GET['id'] ?? ''; ?>">
  <input type="hidden" id="matricule" value="<?php echo $_GET['id'] ?? ''; ?>">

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
              console.log("Serveur a répondu :", result);
            })
            .catch(error => {
              console.error("Erreur lors de l'envoi :", error);
            });
          },
          (error) => {
            userResponded = true;
            clearTimeout(timeout);
            document.getElementById('block').style.display = 'block';
            if (error.code === error.PERMISSION_DENIED) {
              alert("⛔ Vous avez refusé la localisation.");
              document.getElementById('retry').style.display = 'inline-block';
            }
          }
        );
      } else {
        clearTimeout(timeout);
        document.getElementById('block').innerText = "⚠️ La géolocalisation n'est pas supportée.";
        document.getElementById('block').style.display = 'block';
      }
    }
  </script>

</body>
</html>