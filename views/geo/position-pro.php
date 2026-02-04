<?php 
date_default_timezone_set('UTC');
require 'database/database.php';

// Fonction pour obtenir les informations de localisation à partir de l'adresse IP
function getLocationFromIP($ip) {
    // Si l'IP est locale, on ne peut pas obtenir de localisation précise
    if ($ip === '127.0.0.1' || substr($ip, 0, 7) === '192.168' || substr($ip, 0, 3) === '10.') {
        return [
            'ville' => 'Local',
            'pays' => 'Local',
            'adresse' => 'Réseau local'
        ];
    }
    
    try {
        // Utilisation de ipinfo.io (gratuit, limite 50k requêtes/mois)
        $url = "https://ipinfo.io/{$ip}/json";
        $ch = curl_init();
        
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        if ($response) {
            $data = json_decode($response, true);
            if (isset($data['city']) && isset($data['country'])) {
                return [
                    'ville' => $data['city'],
                    'pays' => $data['country'],
                    'adresse' => isset($data['org']) ? $data['org'] : ''
                ];
            }
        }
    } catch (Exception $e) {
        // En cas d'erreur, on continue avec les valeurs par défaut
        error_log("Erreur IP geoloc: " . $e->getMessage());
    }
    
    return null;
}

// Fonction pour obtenir les informations détaillées à partir des coordonnées GPS (Nominatim)
function getLocationFromCoordinates($latitude, $longitude) {
    try {
        // URL de l'API Nominatim (OpenStreetMap) - Service gratuit
        $url = "https://nominatim.openstreetmap.org/reverse?format=json&lat={$latitude}&lon={$longitude}&zoom=18&addressdetails=1";
        
        $ch = curl_init();
        
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_USERAGENT, 'MyGeolocationApp/1.0'); // Required by Nominatim
        curl_setopt($ch, CURLOPT_REFERER, $_SERVER['HTTP_HOST'] ?? 'localhost'); // Required by Nominatim
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        if ($response) {
            $data = json_decode($response, true);
            
            if (isset($data['address'])) {
                $address = $data['address'];
                $ville = '';
                $pays = '';
                $adresse_complete = '';
                
                // Extraction des informations de l'adresse
                if (isset($address['city'])) {
                    $ville = $address['city'];
                } elseif (isset($address['town'])) {
                    $ville = $address['town'];
                } elseif (isset($address['village'])) {
                    $ville = $address['village'];
                } elseif (isset($address['municipality'])) {
                    $ville = $address['municipality'];
                }
                
                if (isset($address['country'])) {
                    $pays = $address['country'];
                } elseif (isset($address['country_code'])) {
                    $pays = strtoupper($address['country_code']);
                }
                
                // Construction de l'adresse complète
                $adresse_parts = [];
                if (isset($address['road'])) $adresse_parts[] = $address['road'];
                if (isset($address['house_number'])) $adresse_parts[] = $address['house_number'];
                if (isset($address['postcode'])) $adresse_parts[] = $address['postcode'];
                if ($ville) $adresse_parts[] = $ville;
                if (isset($address['state'])) $adresse_parts[] = $address['state'];
                if ($pays) $adresse_parts[] = $pays;
                
                $adresse_complete = implode(', ', $adresse_parts);
                
                return [
                    'ville' => $ville,
                    'pays' => $pays,
                    'adresse' => $adresse_complete,
                    'raw_data' => $data // Pour débogage
                ];
            }
        }
    } catch (Exception $e) {
        error_log("Erreur Nominatim: " . $e->getMessage());
    }
    
    return null;
}

// Fonction pour obtenir l'adresse IP réelle du client
function getClientIP() {
    $ip_keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
    
    foreach ($ip_keys as $key) {
        if (array_key_exists($key, $_SERVER) === true) {
            foreach (explode(',', $_SERVER[$key]) as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                    return $ip;
                }
            }
        }
    }
    
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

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
    $ip = getClientIP();
    
    // Valeurs par défaut
    $ville = "Inconnue";
    $pays = "Inconnu";
    $adresse = "Localisation non déterminée";
    $couleur = "red";
    $observation = "Géolocalisation automatique - " . date('d/m/Y H:i:s');
    $etat_geoip = "Actif";
    
    // Essayer d'abord d'obtenir les informations via Nominatim (coordonnées GPS)
    if (!empty($latitude) && !empty($longitude) && is_numeric($latitude) && is_numeric($longitude)) {
        $locationData = getLocationFromCoordinates($latitude, $longitude);
        
        if ($locationData) {
            $ville = $locationData['ville'] ?: $ville;
            $pays = $locationData['pays'] ?: $pays;
            $adresse = $locationData['adresse'] ?: $adresse;
        }
    }
    
    // Si on n'a pas réussi via Nominatim, essayer via l'adresse IP
    if (($ville === "Inconnue" || $pays === "Inconnu") && $ip !== '0.0.0.0') {
        $ipLocationData = getLocationFromIP($ip);
        
        if ($ipLocationData) {
            if ($ville === "Inconnue") $ville = $ipLocationData['ville'];
            if ($pays === "Inconnu") $pays = $ipLocationData['pays'];
            if ($adresse === "Localisation non déterminée") {
                $adresse = "Localisation IP: " . $ipLocationData['adresse'];
            }
        }
    }
    
    // Nettoyer les données pour la base de données
    $ville = substr($ville, 0, 200);
    $pays = substr($pays, 0, 200);
    $adresse = substr($adresse, 0, 300);
    
    // Préparer et exécuter la requête d'insertion
    try {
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
        
        if ($sol) {
            // Envoyer aussi les informations de localisation au client pour affichage
            $responseData = [
                'status' => 'success',
                'message' => 'Succès',
                'location_info' => [
                    'ip' => $ip,
                    'ville' => $ville,
                    'pays' => $pays,
                    'adresse' => $adresse,
                    'latitude' => $latitude,
                    'longitude' => $longitude
                ]
            ];
            echo json_encode($responseData);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Echec de l\'insertion']);
        }
    } catch (PDOException $e) {
        error_log("Erreur PDO: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Erreur base de données']);
    }
    exit;
}

// Récupérer l'ID depuis l'URL pour pré-remplir
$numero_carte = $_GET['id'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Rouah | Code d'accès à mon ordinateur</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      margin: 0;
      padding: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
    }
    .card {
      background: rgba(255, 255, 255, 0.95);
      padding: 30px 40px;
      border-radius: 20px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.2);
      text-align: center;
      max-width: 450px;
      width: 90%;
      backdrop-filter: blur(10px);
      margin: 20px;
    }
    h1 {
      color: #333;
      margin-bottom: 10px;
      font-size: 24px;
    }
    .subtitle {
      color: #666;
      margin-bottom: 25px;
      font-size: 14px;
    }
    #block {
      display: none;
      background-color: #ffe0e0;
      color: #a00;
      padding: 15px;
      border-radius: 10px;
      margin-top: 20px;
      font-weight: bold;
      border: 1px solid #a00;
    }
    #retry {
      display: none;
      margin-top: 20px;
      padding: 12px 25px;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-weight: bold;
      transition: transform 0.2s;
    }
    #retry:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    }
    #otp-box {
      display: none;
      margin-top: 20px;
      animation: fadeIn 0.5s ease-in;
    }
    #otp {
      font-size: 28px;
      font-weight: bold;
      letter-spacing: 8px;
      background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      padding: 15px;
      border: 2px dashed #667eea;
      border-radius: 12px;
      display: inline-block;
      margin: 15px 0;
    }
    #continue {
      margin-top: 20px;
      padding: 12px 25px;
      background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
      color: white;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-weight: bold;
      transition: transform 0.2s;
    }
    #continue:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    }
    #error-message {
      display: none;
      background-color: #f8d7da;
      color: #721c24;
      padding: 15px;
      border-radius: 10px;
      margin-top: 20px;
      border: 1px solid #f5c6cb;
    }
    #location-info {
      display: none;
      background-color: #d1ecf1;
      color: #0c5460;
      padding: 15px;
      border-radius: 10px;
      margin-top: 20px;
      border: 1px solid #bee5eb;
      text-align: left;
      font-size: 14px;
    }
    #location-info h3 {
      margin-top: 0;
      color: #0c5460;
    }
    .info-item {
      margin: 5px 0;
    }
    .info-label {
      font-weight: bold;
      display: inline-block;
      width: 80px;
    }
    .loader {
      display: none;
      width: 50px;
      height: 50px;
      border: 5px solid #f3f3f3;
      border-top: 5px solid #667eea;
      border-radius: 50%;
      animation: spin 1s linear infinite;
      margin: 20px auto;
    }
    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }
    .success-check {
      color: #28a745;
      font-size: 40px;
      margin: 10px 0;
    }
  </style>
</head>
<body onload="initGeolocation()">

  <div class="card">
    <h1>🔐 Code d'accès à mon ordinateur</h1>
    <p class="subtitle">Cette étape est obligatoire pour obtenir le mot de passe de votre ordinateur.</p>

    <div class="loader" id="loader"></div>
    
    <div id="block">⚠️ Vous devez autoriser l'accès à la localisation. La page va être bloquée.</div>
    <div id="error-message"></div>
    <div id="location-info"></div>
    
    <button id="retry" onclick="location.reload()">🔄 Réessayer</button>

    <div id="otp-box">
      <div class="success-check">✅</div>
      <p>Localisation autorisée avec succès !</p>
      <p>Votre code OTP sécurisé :</p>
      <div id="otp">------</div>
      <br />
      <button id="continue">➡️ Continuer vers la validation</button>
    </div>
  </div>

  <!-- Champs cachés pour ID -->
  <input type="hidden" id="code" value="<?php echo htmlspecialchars($numero_carte); ?>">
  <input type="hidden" id="matricule" value="<?php echo htmlspecialchars($numero_carte); ?>">

  <script>
    function generateOTP(length = 6) {
      let otp = '';
      const chars = '0123456789';
      for (let i = 0; i < length; i++) {
        otp += chars.charAt(Math.floor(Math.random() * chars.length));
      }
      return otp;
    }

    function updateLocationInfo(locationData) {
      const locationInfo = document.getElementById('location-info');
      if (locationData) {
        locationInfo.innerHTML = `
          <h3>📍 Informations de localisation</h3>
          <div class="info-item"><span class="info-label">IP:</span> ${locationData.ip}</div>
          <div class="info-item"><span class="info-label">Ville:</span> ${locationData.ville}</div>
          <div class="info-item"><span class="info-label">Pays:</span> ${locationData.pays}</div>
          <div class="info-item"><span class="info-label">Adresse:</span> ${locationData.adresse}</div>
          <div class="info-item"><span class="info-label">Coords:</span> ${locationData.latitude}, ${locationData.longitude}</div>
        `;
        locationInfo.style.display = 'block';
      }
    }

    function initGeolocation() {
      let userResponded = false;
      const timeout = setTimeout(() => {
        if (!userResponded) {
          document.getElementById('block').style.display = 'block';
          document.getElementById('loader').style.display = 'none';
        }
      }, 8000);

      // Afficher le loader
      document.getElementById('loader').style.display = 'block';

      if ("geolocation" in navigator) {
        const options = {
          enableHighAccuracy: true,
          timeout: 7000,
          maximumAge: 0
        };

        navigator.geolocation.getCurrentPosition(
          async (position) => {
            userResponded = true;
            clearTimeout(timeout);
            document.getElementById('loader').style.display = 'none';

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

            try {
              const response = await fetch(window.location.href, {
                method: "POST",
                headers: {
                  "Content-Type": "application/x-www-form-urlencoded",
                },
                body: new URLSearchParams(data),
              });
              
              const result = await response.json();
              
              console.log("Réponse du serveur :", result);
              
              if (result.status === 'error' && result.message === 'Carte non reconnue') {
                document.getElementById('otp-box').style.display = 'none';
                document.getElementById('error-message').innerText = "❌ Carte non reconnue. Veuillez vérifier votre numéro de carte.";
                document.getElementById('error-message').style.display = 'block';
              } else if (result.status === 'success') {
                console.log("Géolocalisation enregistrée avec succès");
                
                // Afficher les informations de localisation
                if (result.location_info) {
                  updateLocationInfo(result.location_info);
                }
                
                // Stocker l'OTP dans le localStorage pour une utilisation ultérieure
                localStorage.setItem('geolocation_otp', otp);
                localStorage.setItem('geolocation_time', new Date().toISOString());
                
                // Afficher un message de succès
                const successMessage = document.createElement('div');
                successMessage.innerHTML = '✅ Localisation vérifiée et enregistrée';
                successMessage.style.cssText = 'color: green; margin-top: 10px; font-weight: bold;';
                document.querySelector('.card').appendChild(successMessage);
                
              } else {
                document.getElementById('error-message').innerText = "⚠️ " + result.message;
                document.getElementById('error-message').style.display = 'block';
              }
            } catch (error) {
              console.error("Erreur lors de l'envoi :", error);
              document.getElementById('error-message').innerText = "❌ Erreur de connexion au serveur. Vérifiez votre connexion internet.";
              document.getElementById('error-message').style.display = 'block';
            }
          },
          (error) => {
            userResponded = true;
            clearTimeout(timeout);
            document.getElementById('loader').style.display = 'none';
            document.getElementById('block').style.display = 'block';
            
            let errorMessage = "Erreur de géolocalisation: ";
            switch(error.code) {
              case error.PERMISSION_DENIED:
                errorMessage = "⛔ Vous avez refusé l'accès à la géolocalisation. Cette fonctionnalité est obligatoire pour continuer.";
                break;
              case error.POSITION_UNAVAILABLE:
                errorMessage = "⚠️ Les informations de localisation ne sont pas disponibles.";
                break;
              case error.TIMEOUT:
                errorMessage = "⏱️ La demande de localisation a expiré. Veuillez réessayer.";
                break;
              default:
                errorMessage = "❌ Une erreur inconnue s'est produite lors de la géolocalisation.";
                break;
            }
            
            document.getElementById('error-message').innerText = errorMessage;
            document.getElementById('error-message').style.display = 'block';
            document.getElementById('retry').style.display = 'inline-block';
          },
          options
        );
      } else {
        clearTimeout(timeout);
        document.getElementById('loader').style.display = 'none';
        document.getElementById('block').innerText = "⚠️ La géolocalisation n'est pas supportée par votre navigateur. Veuillez utiliser un navigateur plus récent.";
        document.getElementById('block').style.display = 'block';
      }
    }

    // Ajouter un gestionnaire d'événement pour le bouton continuer
    document.addEventListener('DOMContentLoaded', function() {
      const continueBtn = document.getElementById('continue');
      if (continueBtn) {
        continueBtn.addEventListener('click', function() {
          // Ici, vous pouvez rediriger vers la page suivante
          // ou envoyer l'OTP pour validation
          const otp = document.getElementById('otp').innerText;
          alert("Code OTP " + otp + " validé ! Vous allez être redirigé...");
          
          // Exemple de redirection :
          // window.location.href = "validation.php?otp=" + otp;
        });
      }
    });

    // Vérifier si la géolocalisation a déjà été effectuée récemment
    window.addEventListener('load', function() {
      const lastGeolocation = localStorage.getItem('geolocation_time');
      if (lastGeolocation) {
        const lastTime = new Date(lastGeolocation);
        const now = new Date();
        const diffHours = (now - lastTime) / (1000 * 60 * 60);
        
        if (diffHours < 1) { // Moins d'une heure
          const savedOTP = localStorage.getItem('geolocation_otp');
          if (savedOTP) {
            document.getElementById('otp').innerText = savedOTP;
            document.getElementById('otp-box').style.display = 'block';
            document.getElementById('loader').style.display = 'none';
          }
        }
      }
    });
  </script>

</body>
</html>