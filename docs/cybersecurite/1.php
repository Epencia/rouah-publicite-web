<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>CTU – Surveillance System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
    body {
        background: #0a0a0a;
        color: #00eaff;
        font-family: 'Consolas', monospace;
    }

    .header {
        border-bottom: 2px solid #e60000;
        padding: 15px;
        text-transform: uppercase;
        font-size: 25px;
        font-weight: bold;
        color: #ff0000;
        text-align: center;
        letter-spacing: 3px;
    }

    .screen-box {
        background: #111;
        border: 1px solid #0ff;
        padding: 20px;
        margin-top: 20px;
        height: 330px;
        position: relative;
        overflow: hidden;
    }

    .fake-video {
        width: 100%;
        height: 200px;
        background: url('https://dummyimage.com/600x300/000/00eaff&text=VIDEO+FEED+SIMULATION') center/cover;
        border: 1px solid #0ff;
    }

    .scanning {
        color: #ffae00;
        font-size: 20px;
        animation: blink 1s infinite;
    }

    @keyframes blink {
        0%, 50% { opacity: 1; }
        51%, 100% { opacity: 0.3; }
    }

    .alert-box {
        background: rgba(255, 0, 0, 0.1);
        border: 1px solid #ff0000;
        padding: 10px;
        margin-top: 10px;
        color: #ff4a4a;
    }

    .table-dark th, .table-dark td {
        border-color: #0ff !important;
    }

    .log-box {
        background: #111;
        border: 1px solid #0ff;
        padding: 15px;
        height: 200px;
        overflow-y: auto;
        font-size: 13px;
        white-space: pre-line;
    }

    .map-box {
        background: url('https://dummyimage.com/300x200/000/0ff&text=TRACE+ROUTE+MAP') center/cover;
        height: 200px;
        border: 1px solid #0ff;
        margin-top: 10px;
    }
</style>
</head>

<body>

<div class="header">CTU – NATIONAL THREAT MONITORING UNIT</div>

<div class="container mt-4">

    <div class="row">

        <!-- SECTION VIDEO & ANALYSE -->
        <div class="col-md-8">
            <div class="screen-box">
                <h4 class="text-warning">Live Surveillance Feed</h4>

                <div class="fake-video mb-2"></div>

                <p class="scanning">SCANNING FACE MATCH…</p>
                <p>ID Tracking : <span class="text-success">ACTIVE</span></p>
                <p>Signal Encryption : <span class="text-success">LEVEL 7 – ENABLED</span></p>
                <p>Satellite Relay : <span class="text-info">LINK ESTABLISHED</span></p>
            </div>

            <div class="alert-box">
                ⚠ POSSIBLE THREAT DETECTED – FACE MATCH 82%  
                Last Detected Location: **Sector 4 – Los Angeles District**
            </div>

            <h4 class="text-info mt-4">CTU Logs (simulation)</h4>
            <div class="log-box">
                [12:45:22] Facial pattern detected → running match…  
                [12:45:23] Match found: 82.4% similarity  
                [12:45:25] Data cross-checking with CTU database…  
                [12:45:26] Network ping from device ID : XJ-3321  
                [12:45:27] Attempted phone scrambling detected  
                [12:45:30] Trace route launched…  
                [12:45:31] Connection rerouted via 4 proxies  
                [12:45:33] GPS triangulation running…  
                [12:45:34] Suspect dissimulation level: MEDIUM  
                [12:45:35] Updating profile in real-time…
            </div>
        </div>

        <!-- SECTION IDENTITÉ -->
        <div class="col-md-4">
            <h4 class="text-info">Target Information</h4>
            <table class="table table-dark">
                <tr><th>ID CTU</th><td>CTU-445-A9</td></tr>
                <tr><th>Nom</th><td>John Richards (SIMULÉ)</td></tr>
                <tr><th>Âge</th><td>38 ans</td></tr>
                <tr><th>Dernier lieu</th><td>Los Angeles – Zone 4</td></tr>
                <tr><th>Niveau de menace</th><td class="text-danger fw-bold">HIGH RISK</td></tr>
                <tr><th>Dernière activité</th><td>Signal téléphonique capté à 12:45</td></tr>
                <tr><th>Statut</th><td class="text-warning">Évasion en cours</td></tr>
            </table>

            <h4 class="text-info mt-4">Trace Route Map</h4>
            <div class="map-box"></div>

            <div class="alert-box">
                LIVE TRACE ROUTE ACTIVÉ…  
                Proxy Chain: 4 nodes  
                Encryption: AES-4096 (Simulation)
            </div>
        </div>

    </div>

</div>

</body>
</html>
