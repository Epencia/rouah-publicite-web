<?php
// ---------------------------------------
// TRAITEMENT FORMULAIRE
// ---------------------------------------
$responseMsg = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token      = trim($_POST["token"]);
    $repo_owner = trim($_POST["owner"]);
    $repo_name  = trim($_POST["repo"]);
    $folder     = trim($_POST["path"]); // dossier ou sous-dossier dans le repo

    if (!isset($_FILES['file'])) {
        $responseMsg = "<div class='alert neon-red'>Aucun fichier envoyé.</div>";
    } else {

        $file_tmp  = $_FILES['file']['tmp_name'];
        $filename  = basename($_FILES['file']['name']); // nom du fichier uniquement

        // ----------------------------
        // NETTOYAGE DU CHEMIN
        // ----------------------------
        $folder = str_replace('\\', '/', $folder); // backslash → slash
        $folder = trim($folder, '/');              // supprime slash au début et fin

        if (!empty($folder)) {
            $path = $folder . '/' . $filename;
        } else {
            $path = $filename;
        }

        $file_content = base64_encode(file_get_contents($file_tmp));

        $data = json_encode([
            "message" => "Upload via Cyberpunk Interface",
            "content" => $file_content
        ]);

        $url = "https://api.github.com/repos/$repo_owner/$repo_name/contents/$path";

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer $token",
            "User-Agent: Cyberpunk PHP Script",
            "Content-Type: application/json"
        ]);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response  = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http_code == 201 || $http_code == 200) {
            $responseMsg = "<div class='alert neon-green mt-3'>
                ✔️ Fichier uploadé avec succès dans <strong>$repo_owner/$repo_name</strong><br>
                Chemin : <strong>$path</strong>
            </div>";
        } else {
            $responseMsg = "<div class='alert neon-red mt-3'>
                ❌ Erreur lors de l’envoi.<br>
                <pre>$response</pre>
            </div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Cyberpunk GitHub Uploader</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
/* ======== MODE CYBERPUNK LISIBLE ======== */
body {
    background: #0b0f13;
    color: #e8faff !important;
    font-family: 'Courier New', monospace;
}
.card {
    background: #10151c;
    border: 2px solid #00ffc8;
    border-radius: 12px;
    box-shadow: 0 0 20px rgba(0,255,200,0.4);
}
label { font-weight: bold; color: #e8faff; }
h3, h5 { color: #ffffff; text-shadow: 0 0 8px #00ffc8; }
input, .form-control {
    background: #0d1016 !important;
    color: #ffffff !important;
    border: 1px solid #00ffc8;
    box-shadow: 0 0 5px rgba(0,255,200,0.4);
}
.neon-green {
    background: rgba(0,255,180,0.1);
    border-left: 4px solid #00ffc8;
    color: #00ffc1 !important;
    box-shadow: 0 0 10px rgba(0,255,200,0.5);
}
.neon-red {
    background: rgba(255,70,70,0.15);
    border-left: 4px solid #ff4a4a;
    color: #ff8686 !important;
    box-shadow: 0 0 10px rgba(255,80,80,0.4);
}
button {
    background: #00ffc8 !important;
    color: #000 !important;
    font-weight: bold;
    border-radius: 6px;
    border: none;
    box-shadow: 0 0 12px rgba(0,255,200,0.8);
    transition: 0.2s ease;
}
button:hover {
    box-shadow: 0 0 18px rgba(0,255,200,1);
    transform: scale(1.03);
}
hr {
    border: none;
    height: 2px;
    background: #00ffc8;
    margin-bottom: 20px;
    box-shadow: 0 0 5px rgba(0,255,200,0.6);
}
</style>
</head>

<body>
<div class="container mt-5">
    <div class="card p-4">
        <h3 class="text-center mb-4">⚡ Cyberpunk GitHub Uploader ⚡</h3>

        <?= $responseMsg ?>

        <form method="POST" enctype="multipart/form-data">

            <h5>🔧 Configuration GitHub</h5>
            <div class="mb-3">
                <label>Token GitHub</label>
                <input type="text" class="form-control" name="token" required>
            </div>

            <div class="mb-3">
                <label>Nom du propriétaire (Owner)</label>
                <input type="text" class="form-control" name="owner" required>
            </div>

            <div class="mb-3">
                <label>Nom du repository</label>
                <input type="text" class="form-control" name="repo" required>
            </div>

 
            <div class="mb-3">
                <label>Fichier à envoyer</label>
                <input type="file" class="form-control" name="file" required>
            </div>

            <div class="mb-3">
                <label>Dossier dans le repo (optionnel)</label>
                <input type="text" class="form-control" name="path" placeholder="ex: dossier/sous-dossier">
                <small class="text-muted">Laissez vide pour mettre le fichier à la racine du repo</small>
            </div>

            <button type="submit" class="btn w-100 mt-2">🚀 Envoyer vers GitHub</button>

        </form>
    </div>
</div>
</body>
</html>
