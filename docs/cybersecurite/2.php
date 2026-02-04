<?php
// ====== CONNEXION A LA BASE DE DONNÉES ======
$host = "localhost";
$user = "root";
$password = "";
$dbname = "geoip";         // <-- Mets ton nom de base

$conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $password);

// ====== RECUPERATION DES POSITIONS ======
$sql = $conn->query("SELECT id_position, latitude, longitude FROM position");
$positions = $sql->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Carte Positions</title>

    <!-- Leaflet CSS -->
    <link rel="stylesheet"
          href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>

    <style>
        #map {
            height: 100vh;
            width: 100%;
        }
    </style>
</head>
<body>

<div id="map"></div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
    // Initialisation de la carte
    var map = L.map('map').setView([5.345, -4.023], 12); // Coordonnées par défaut (Abidjan)

    // Ajout de la couche OpenStreetMap
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '© OpenStreetMap'
    }).addTo(map);

    // Positions envoyées depuis PHP vers JS
    var positions = <?php echo json_encode($positions); ?>;

    // Ajout des marqueurs
    positions.forEach(function(pos) {
        L.marker([pos.latitude, pos.longitude])
            .addTo(map)
            .bindPopup("ID : " + pos.id_position + "<br>Lat : " + pos.latitude + "<br>Long : " + pos.longitude);
    });
</script>

</body>
</html>




<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Afficher GeoJSON sur OpenStreetMap</title>

  <!-- Leaflet CSS -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

  <style>
    #map { height: 100vh; width: 100%; }
  </style>
</head>
<body>

<div id="map"></div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>

// ✅ 1. Initialisation de la carte
const map = L.map("map").setView([0, 0], 2);

// ✅ 2. Fond de carte OpenStreetMap
L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
  maxZoom: 19,
  attribution: "© OpenStreetMap"
}).addTo(map);

// ✅ 3. TON GEOJSON (exemple)
// Remplace ceci par tes données GeoJSON
const dataGeoJSON = {
  "type": "FeatureCollection",
  "features": [
    {
      "type": "Feature",
      "properties": {},
      "geometry": {
        "type": "Point",
        "coordinates": [-4.024, 5.347]
      }
    }
  ]
};

// ✅ 4. Affichage du GeoJSON
const layer = L.geoJSON(dataGeoJSON).addTo(map);

// ✅ 5. Zoom automatique sur les coordonnées
map.fitBounds(layer.getBounds());

</script>
</body>
</html>
