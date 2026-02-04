<?php
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type");

// --------------------------------------------
// CONFIG : définir la racine autorisée
// --------------------------------------------
$ROOT = realpath(__DIR__); // racine du site
$ACTION = $_GET['action'] ?? $_POST['action'] ?? null;

// Sécuriser le chemin fourni
function safePath($path, $root)
{
    $clean = realpath($path);

    // Si le fichier n'existe pas encore (ex: création), realpath = false
    if ($clean === false) {
        $clean = realpath(dirname($path));
        if ($clean === false) return false;
        $clean = $clean . "/" . basename($path);
    }

    // Vérifie que ce fichier est dans la racine autorisée
    if (strpos($clean, $root) !== 0) return false;

    return $clean;
}

// Réponse JSON
function respond($data)
{
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

// ==================================================
// 1. LISTE DES FICHIERS & DOSSIERS
// ==================================================
if ($ACTION === "list") {
    $dir = $_GET['dir'] ?? ".";
    $path = safePath($GLOBALS['ROOT'] . "/" . $dir, $GLOBALS['ROOT']);

    if (!$path || !is_dir($path)) {
        respond(["error" => "Répertoire invalide"]);
    }

    $files = scandir($path);

    $result = [];
    foreach ($files as $f) {
        if ($f === ".") continue;

        $full = $path . "/" . $f;
        $result[] = [
            "name" => $f,
            "type" => is_dir($full) ? "dir" : "file",
            "size" => is_file($full) ? filesize($full) : null,
            "modified" => date("Y-m-d H:i:s", filemtime($full))
        ];
    }

    respond(["path" => $path, "items" => $result]);
}

// ==================================================
// 2. LIRE UN FICHIER
// ==================================================
if ($ACTION === "read") {
    $file = $_GET['file'] ?? null;
    $path = safePath($GLOBALS['ROOT'] . "/" . $file, $GLOBALS['ROOT']);

    if (!$path || !is_file($path)) respond(["error" => "Fichier introuvable"]);

    respond([
        "file" => $file,
        "content" => file_get_contents($path)
    ]);
}

// ==================================================
// 3. MODIFIER UN FICHIER
// ==================================================
if ($ACTION === "write") {
    $file = $_POST['file'] ?? null;
    $content = $_POST['content'] ?? "";

    $path = safePath($GLOBALS['ROOT'] . "/" . $file, $GLOBALS['ROOT']);

    if (!$path) respond(["error" => "Chemin invalide"]);

    file_put_contents($path, $content);

    respond(["success" => true, "message" => "Fichier mis à jour"]);
}

// ==================================================
// 4. CRÉER UN FICHIER
// ==================================================
if ($ACTION === "create") {
    $file = $_POST['file'] ?? null;

    $path = safePath($GLOBALS['ROOT'] . "/" . $file, $GLOBALS['ROOT']);
    if (!$path) respond(["error" => "Chemin invalide"]);

    file_put_contents($path, ""); // fichier vide

    respond(["success" => true, "message" => "Fichier créé"]);
}

// ==================================================
// 5. RENOMMER UN FICHIER / DOSSIER
// ==================================================
if ($ACTION === "rename") {
    $old = $_POST['old'] ?? null;
    $new = $_POST['new'] ?? null;

    $oldPath = safePath($GLOBALS['ROOT'] . "/" . $old, $GLOBALS['ROOT']);
    $newPath = safePath($GLOBALS['ROOT'] . "/" . $new, $GLOBALS['ROOT']);

    if (!$oldPath || !$newPath) respond(["error" => "Chemin invalide"]);

    rename($oldPath, $newPath);

    respond(["success" => true, "message" => "Nom modifié"]);
}

// ==================================================
// 6. SUPPRIMER FICHIER
// ==================================================
if ($ACTION === "delete") {
    $file = $_POST['file'] ?? null;

    $path = safePath($GLOBALS['ROOT'] . "/" . $file, $GLOBALS['ROOT']);
    if (!$path || !is_file($path)) respond(["error" => "Fichier introuvable"]);

    unlink($path);

    respond(["success" => true, "message" => "Fichier supprimé"]);
}

// --------------------------------------------------
// ACTION NON RECONNUE
// --------------------------------------------------
respond(["error" => "Aucune action valide"]);
?>
