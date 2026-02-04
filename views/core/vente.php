<?php
ob_start();
//session_start();
require 'database/database.php';
// Vérifier si l'utilisateur est connecté
$isLoggedIn = isset($_SESSION['utilisateur_id']);
// Si l'utilisateur n'est pas connecté, afficher le modal de connexion
if (!$isLoggedIn) {
    // Traitement du formulaire de connexion
    $errors = [];
    $login = '';
    $mdp = '';
    $isSubmitting = false;
    $success = false;
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
        $login = isset($_POST['login']) ? trim($_POST['login']) : '';
        $mdp = isset($_POST['mdp']) ? trim($_POST['mdp']) : '';
        $isSubmitting = true;
        // Validation
        if (!$login) {
            $errors['login'] = 'Le champ Utilisateur est obligatoire';
        }
        if (!$mdp) {
            $errors['mdp'] = 'Le champ Mot de passe est obligatoire';
        }
        // Authentification
        if (empty($errors)) {
            try {
                $req = $con->prepare('SELECT * FROM utilisateurs
                    WHERE (login = :login OR telephone = :login OR matricule = :login) AND mdp = :mdp AND etat = "Actif"');
                $req->bindParam(':login', $login);
                $req->bindParam(':mdp', $mdp);
                $req->execute();
                $user = $req->fetchAll();
                if (!empty($user)) {
                    // Stocker les données de session
                    $_SESSION['utilisateur_id'] = $user[0]['utilisateur_id'];
                    $_SESSION['login'] = $user[0]['login'];
                    $_SESSION['nom_prenom'] = $user[0]['nom_prenom'];
                    $_SESSION['email'] = $user[0]['email'];
                    $_SESSION['mdp'] = $user[0]['mdp'];
                    $_SESSION['telephone'] = $user[0]['telephone'];
                    $_SESSION['matricule'] = $user[0]['matricule'];
                    $_SESSION['role'] = $user[0]['role'];
                    $_SESSION['date_saisie'] = $user[0]['date_saisie'];
                    $_SESSION['photo'] = $user[0]['photo'];
                    $_SESSION['type'] = $user[0]['type'];
                    $_SESSION['etat'] = $user[0]['etat'];
                    $_SESSION['solde'] = $user[0]['solde'];
                    // Enregistrement dans la table visiteurs
                    $reference = $user[0]['utilisateur_id'];
                    if (!empty($user[0]['matricule'])) {
                        $reference = $user[0]['matricule'];
                    }
                    $stmt = $con->prepare('
                        INSERT INTO visiteurs
                        (date_connexion, heure_connexion, reference, etat_connexion)
                        VALUES (CURDATE(), CURTIME(), ?, "En ligne")
                    ');
                    $stmt->execute([$reference]);
                    $success = true;
                    $isLoggedIn = true;
                    // Redirection
                    //header('Location: ' . $_SERVER['PHP_SELF']);
                    //exit;
                } else {
                    $errors['general'] = 'Nom d\'utilisateur ou mot de passe incorrect';
                }
            } catch (PDOException $e) {
                $errors['general'] = 'Erreur de connexion : ' . $e->getMessage();
            }
        }
    }
}
// Si l'utilisateur est connecté, charger les données normales
if ($isLoggedIn) {
    $boutique_id = $_SESSION['utilisateur_id'] ?? null;
    $message = $error = '';
   
    // Récupérer les informations de l'utilisateur connecté
    $current_user = null;
    if (isset($_SESSION['utilisateur_id'])) {
        $stmt = $con->prepare("SELECT * FROM utilisateurs WHERE utilisateur_id = ?");
        $stmt->execute([$_SESSION['utilisateur_id']]);
        $current_user = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Récupérer la liste des commandes pour le modal
    $commandes = [];
    if (isset($_SESSION['utilisateur_id'])) {
        $stmt = $con->prepare("
            SELECT c.*, a.titre as article_titre, u.nom_prenom as client_nom 
            FROM commandes c 
            LEFT JOIN articles a ON c.article_id = a.article_id
            LEFT JOIN utilisateurs u ON c.utilisateur_id = u.utilisateur_id
            WHERE c.boutique_id = ? 
            ORDER BY c.date_commande DESC, c.heure_commande DESC 
            LIMIT 50
        ");
        $stmt->execute([$boutique_id]);
        $commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Récupérer la liste des clients pour le modal
    $clients = [];
    if (isset($_SESSION['utilisateur_id'])) {
        $stmt = $con->prepare("
            SELECT DISTINCT u.utilisateur_id, u.nom_prenom, u.matricule, u.telephone, u.email, u.role,
                   (SELECT COUNT(*) FROM commandes WHERE utilisateur_id = u.utilisateur_id AND boutique_id = ?) as total_commandes,
                   (SELECT SUM(montant_commande) FROM commandes WHERE utilisateur_id = u.utilisateur_id AND boutique_id = ?) as total_depense
            FROM commandes c
            JOIN utilisateurs u ON c.utilisateur_id = u.utilisateur_id
            WHERE c.boutique_id = ?
            ORDER BY u.nom_prenom
        ");
        $stmt->execute([$boutique_id, $boutique_id, $boutique_id]);
        $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Récupérer la liste des prestations pour le modal
$prestations = [];
if (isset($_SESSION['utilisateur_id'])) {
    $stmt = $con->prepare("
        SELECT 
            a.article_id,
            a.titre,
            a.prix,
            a.description,
            a.statut,
            a.etat,
            COUNT(c.numero_commande) as nombre_ventes,
            SUM(c.montant_commande) as chiffre_affaires
        FROM articles a
        LEFT JOIN commandes c ON a.article_id = c.article_id 
            AND c.boutique_id = ?
        WHERE a.utilisateur_id = ? 
            AND a.etat = 'Actif'
        GROUP BY a.article_id
    ");
    $stmt->execute([$boutique_id, $_SESSION['utilisateur_id']]);
    $prestations = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
    
    // Fonction d'audit
    function audit($con, $action, $details = '') {
        $stmt = $con->prepare("INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, 'Vente comptoir', ?, NOW(), 'Succès')");
        $stmt->execute([$_SESSION['utilisateur_id'], $action, $details]);
    }
    // Chargement des articles
    $articles = [];
    if (isset($_SESSION['utilisateur_id'])) {
        $stmt = $con->prepare("SELECT article_id, titre, prix FROM articles WHERE utilisateur_id=? and etat = 'Actif' ORDER BY titre");
        $stmt->execute([$_SESSION['utilisateur_id']]);
        $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    // Variables pour les données scannées
    $scannedUser = $_SESSION['temp_client'] ?? null;
    $userCommandesCount = 0;
    // === TOUTES LES ACTIONS POST ===
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
         // === Récupération du profil client via AJAX (CORRIGÉ) ===
if (isset($_POST['action']) && $_POST['action'] === 'get_client_profile' && !empty($_POST['matricule'])) {
   
    // Nettoyer tout buffer éventuel + forcer JSON
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    $matricule = trim($_POST['matricule']);
    if (!preg_match('/^\d{6}$/', $matricule)) {
        echo json_encode(['success' => false, 'error' => 'Matricule invalide']);
        exit;
    }
    try {
        $stmt = $con->prepare("
            SELECT u.*, c.*
            FROM utilisateurs u
            JOIN cartes c ON u.utilisateur_id = c.utilisateur_id
            WHERE c.numero_carte = ? AND c.etat_carte = 'Actif'
        ");
        $stmt->execute([$matricule]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($client) {
            // Compter les commandes du client dans cette boutique
            $count = $con->prepare("SELECT COUNT(*) FROM commandes WHERE utilisateur_id = ? AND boutique_id = ?");
            $count->execute([$client['utilisateur_id'], $boutique_id]);
            $client['total_commandes'] = (int)$count->fetchColumn();
            // Stocker en session pour affichage direct après scan
            $_SESSION['temp_client'] = $client;
            echo json_encode(['success' => true, 'client' => $client]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Client non trouvé ou carte inactive']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
    }
    exit;
}
        // Créer une commande
        if (isset($_POST['action']) && $_POST['action'] === 'commander') {
            $matricule = trim($_POST['matricule'] ?? '');
            $article_id = $_POST['article_id'] ?? '';
            $quantite = (int)($_POST['quantite'] ?? 1);
            $prix = (float)($_POST['prix_manuel'] ?? 0);
           
            if (!preg_match('/^\d{6}$/', $matricule)) {
                $error = "Le matricule doit contenir exactement 6 chiffres.";
            } elseif (empty($article_id)) {
                $error = "Veuillez sélectionner une prestation.";
            } else {
                $stmt = $con->prepare("SELECT u.utilisateur_id, u.nom_prenom, u.matricule, u.telephone, u.email, u.photo, u.type, u.solde, u.role, u.date_saisie, c.* FROM cartes c,utilisateurs u WHERE u.utilisateur_id=c.utilisateur_id AND c.numero_carte = ?");
                $stmt->execute([$matricule]);
                $client = $stmt->fetch(PDO::FETCH_ASSOC);
               
                if (!$client) {
                    $error = "Client non trouvé.";
                } else {
                    if($client['etat_carte']=='Actif'){
                        $stmt = $con->prepare("SELECT titre, prix FROM articles WHERE article_id = ?");
                        $stmt->execute([$article_id]);
                        $article = $stmt->fetch(PDO::FETCH_ASSOC);
                       
                        if (!$article) {
                            $error = "Article introuvable.";
                        } else {
                            $prix_final = $prix > 0 ? $prix : $article['prix'];
                            $total = $prix_final * $quantite;
                           
                            // Créer directement la commande
                            $numero = 'CMD-' . date('YmdHis') . rand(10, 99);
                            $sql = "INSERT INTO commandes (numero_commande, article_id, boutique_id, utilisateur_id, prix_vente, quantite_commande, montant_commande, date_commande, heure_commande, delai_validation, etat_commande)
                                    VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE(), CURTIME(), DATE_ADD(NOW(), INTERVAL 7 DAY), 'Validée')";
                            $stmt = $con->prepare($sql);
                            $stmt->execute([$numero, $article_id, $boutique_id, $client['utilisateur_id'], $prix_final, $quantite, $total]);
                           
                            $message = "Commande validée ! N° $numero";
                            audit($con, "Commande validée", "N° $numero | Total: $total FCFA");
                           
                            // Stocker le client scanné pour affichage
                            $_SESSION['temp_client'] = $client;
                            $scannedUser = $client;
                           
                            // Récupérer les commandes du client
                            $stmt = $con->prepare("SELECT COUNT(*) as total FROM commandes WHERE utilisateur_id = ? AND boutique_id = ?");
                            $stmt->execute([$client['utilisateur_id'], $boutique_id]);
                            $userCommandesCount = $stmt->fetchColumn();
                        }
                    } else {
                        $error = "Carte invalide. Veuillez la confisquer et avertir Rouah au +225 0709107849 (Appel, SMS et WhatsApp).";
                    }
                }
            }
        }
        // Stop Client (Détruire session client)
        if (isset($_POST['stop_client'])) {
            audit($con, "Session client arrêtée", "Client: " . ($_SESSION['temp_client']['nom_prenom'] ?? 'Inconnu'));
            unset($_SESSION['temp_client']);
            $scannedUser = null;
            $userCommandes = [];
            $message = "Session client arrêtée avec succès.";
        }
    }
}
// === GESTION DE LA DÉCONNEXION ===
if (isset($_POST['deconnexion'])) {
    header("Refresh:0");
    // Récupérer la référence (utilisateur_id ou matricule)
    $reference = $_SESSION['utilisateur_id'] ?? null;
    if (empty($reference) && !empty($_SESSION['matricule'])) {
        $reference = $_SESSION['matricule'];
    }
   
    if ($reference) {
        try {
            // Récupérer la dernière session "En ligne"
            $stmt = $con->prepare('
                SELECT date_connexion, heure_connexion
                FROM visiteurs
                WHERE reference = ?
                  AND etat_connexion = "En ligne"
                ORDER BY id DESC
                LIMIT 1
            ');
            $stmt->execute([$reference]);
            $session = $stmt->fetch(PDO::FETCH_ASSOC);
           
            if ($session) {
                $date_connexion = $session['date_connexion'];
                $heure_connexion = $session['heure_connexion'];
                // Calculer la durée
                $date_deconnexion = date('Y-m-d');
                $heure_deconnexion = date('H:i:s');
                // Durée en jours (différence entre dates)
                $duree_date = (new DateTime($date_deconnexion))->diff(new DateTime($date_connexion))->days;
                // Durée en heures/minutes (différence entre heures)
                $start = new DateTime("$date_connexion $heure_connexion");
                $end = new DateTime("$date_deconnexion $heure_deconnexion");
                $interval = $start->diff($end);
                // Format: "Xh Ym" ou "Y jours" si > 1 jour
                if ($duree_date > 0) {
                    $duree_heure = "$duree_date jour" . ($duree_date > 1 ? 's' : '');
                } else {
                    $heures = $interval->h;
                    $minutes = $interval->i;
                    $duree_heure = ($heures > 0 ? $heures . 'h ' : '') . $minutes . 'm';
                }
               
                // Mise à jour finale
                $stmt = $con->prepare('
                    UPDATE visiteurs
                    SET
                        etat_connexion = "Hors ligne",
                        date_deconnexion = CURDATE(),
                        heure_deconnexion = CURTIME(),
                        duree_date = ?,
                        duree_heure = ?
                    WHERE reference = ?
                      AND etat_connexion = "En ligne"
                    ORDER BY id DESC
                    LIMIT 1
                ');
                $stmt->execute([$duree_date, $duree_heure, $reference]);
            }
        } catch (Exception $e) {
            error_log("Erreur déconnexion : " . $e->getMessage());
        }
    }
   
    // --- Destruction complète de la session ---
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
   
    // --- Redirection vers la même page pour afficher le modal de connexion ---
    //header('Location: ' . $_SERVER['PHP_SELF']);
    //exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Rouah Pro | Système Professionnel de Vente</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
<?php include 'config/content.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
<style>
  :root{
    --bg:#010214;
    --panel:#0a1a2f;
    --neon:#00ffea;
    --red:#ff3366;
    --purple:#9d4edd;
    --muted:#94a3b8;
    --success:#39ff14;
    --accent:#00ff9d;
    --cyan:#00f5ff;
    --dark:#161b22;
  }
  *{box-sizing:border-box;}
  body,html{height:100%; margin:0; background:var(--bg); color:#e0f7fa; font-family:'Segoe UI',sans-serif; overflow:hidden;}
  .header{background:rgba(10,26,47,0.8); backdrop-filter:blur(10px); border-bottom:1px solid rgba(0,255,234,0.1); padding:12px 20px; display:flex; justify-content:space-between; align-items:center; position:sticky; top:0; z-index:1000;}
  .logo{width:46px;height:46px;border-radius:12px;background:linear-gradient(135deg,#003366,#00ffea);display:flex;align-items:center;justify-content:center;box-shadow:0 0 20px rgba(0,255,234,0.3);}
  .chip{background:rgba(0,255,234,0.08);border:1px solid rgba(0,255,234,0.2);padding:6px 12px;border-radius:50px;font-size:0.85rem;}
  .main{padding:20px; height:calc(100vh - 70px); overflow-y:auto;}
  .panel{background:var(--panel); border:1px solid rgba(0,255,234,0.1); border-radius:12px; padding:16px; box-shadow:0 4px 20px rgba(0,0,0,0.4);}
  .terminal{background:#000; border-radius:10px; height:300px; overflow:auto; padding:12px; font-family:'Courier New',monospace; font-size:14px; border:1px solid var(--neon);}
  .terminal-input{background:transparent; border:none; color:var(--neon); width:100%; padding:8px 0; outline:none; font-family:inherit;}
  .threat-counter{font-size:2.5rem; font-weight:bold; color:var(--red); text-shadow:0 0 15px var(--red);}
  footer{padding:12px; text-align:center; font-size:0.8rem; color:var(--muted); background:rgba(0,0,0,0.3);}
  .neon-btn{background:linear-gradient(90deg,var(--neon),#00aaff); color:#000; font-weight:bold; border:none;}
  .neon-btn:hover{box-shadow:0 0 20px rgba(0,255,234,0.6);}
 
  /* Radar amélioré du premier script */
  #radar-container {
        position: relative;
        width: 100%;
        height: 280px;
        background:
            radial-gradient(circle at center, rgba(10, 26, 47, 0.9) 0%, rgba(0, 0, 0, 0.95) 70%),
            repeating-linear-gradient(0deg, transparent 0px, transparent 1px, rgba(0, 255, 157, 0.03) 2px, transparent 3px);
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid rgba(0, 255, 157, 0.3);
        box-shadow:
            inset 0 0 50px rgba(0,255,234,0.3)
            0 0 30px rgba(0,255,234,0.3);
    }
    #radarCanvas {
        width: 100%;
        height: 100%;
        image-rendering: crisp-edges;
        filter:
            drop-shadow(0 0 10px #00ff9d)
            drop-shadow(0 0 20px rgba(0, 255, 157, 0.3));
    }
    .radar-blip {
        position: absolute;
        width: 14px;
        height: 14px;
        background: #00ff9d;
        border-radius: 50%;
        box-shadow:
            0 0 15px #00ff9d,
            0 0 30px #00ff9d,
            inset 0 0 8px rgba(255, 255, 255, 0.8);
        transform: translate(-50%, -50%);
        animation: blipPulse 3s infinite;
        z-index: 10;
        border: 1px solid rgba(255, 255, 255, 0.6);
        transition: all 0.3s ease;
    }
    .radar-blip:hover {
        transform: translate(-50%, -50%) scale(1.8);
        box-shadow:
            0 0 25px #00ff9d,
            0 0 50px #00ff9d,
            inset 0 0 12px rgba(255, 255, 255, 0.9);
        z-index: 20;
    }
    .radar-blip.warning {
        background: #ffa502;
        box-shadow:
            0 0 15px #ffa502,
            0 0 30px #ffa502,
            inset 0 0 8px rgba(255, 255, 255, 0.8);
        animation: blipPulseWarning 2s infinite;
    }
    .radar-blip.warning:hover {
        box-shadow:
            0 0 25px #ffa502,
            0 0 50px #ffa502,
            inset 0 0 12px rgba(255, 255, 255, 0.9);
    }
    .radar-blip.critical {
        background: #ff4757;
        box-shadow:
            0 0 15px #ff4757,
            0 0 30px #ff4757,
            inset 0 0 8px rgba(255, 255, 255, 0.8);
        animation: blipPulseCritical 1.5s infinite;
    }
    .radar-blip.critical:hover {
        box-shadow:
            0 0 25px #ff4757,
            0 0 50px #ff4757,
            inset 0 0 12px rgba(255, 255, 255, 0.9);
    }
    @keyframes blipPulse {
        0%, 100% {
            transform: translate(-50%, -50%) scale(1);
            opacity: 0.9;
        }
        50% {
            transform: translate(-50%, -50%) scale(1.4);
            opacity: 1;
        }
    }
    @keyframes blipPulseWarning {
        0%, 100% {
            transform: translate(-50%, -50%) scale(1);
            opacity: 0.9;
        }
        50% {
            transform: translate(-50%, -50%) scale(1.6);
            opacity: 1;
        }
    }
    @keyframes blipPulseCritical {
        0%, 100% {
            transform: translate(-50%, -50%) scale(1);
            opacity: 1;
        }
        50% {
            transform: translate(-50%, -50%) scale(1.8);
            opacity: 1;
            box-shadow:
                0 0 20px #ff4757,
                0 0 40px #ff4757,
                inset 0 0 10px rgba(255, 255, 255, 0.9);
        }
    }
    
    /* Styles pour les modals */
    .modal-custom {
        background: rgba(5, 5, 5, 0.95);
    }
    .modal-content-custom {
        background: var(--panel);
        border: 2px solid var(--neon);
        border-radius: 12px;
        color: #e0f7fa;
        box-shadow: 0 0 30px rgba(0, 255, 234, 0.3);
    }
    .modal-header-custom {
        border-bottom: 1px solid rgba(0, 255, 234, 0.2);
        background: rgba(0, 20, 40, 0.3);
        padding: 15px 20px;
        display: flex;
    justify-content: space-between;
    }
    .modal-title-custom {
        color: var(--neon);
        font-family: 'Segoe UI', sans-serif;
        font-weight: 600;
        margin: 0;
    }
    .btn-close-custom {
        background: none;
        border: none;
        color: var(--neon);
        font-size: 1.5rem;
        opacity: 0.7;
        transition: all 0.3s;
    }
    .btn-close-custom:hover {
        opacity: 1;
        color: var(--red);
    }
    .modal-body-custom {
        padding: 20px;
        max-height: 70vh;
        overflow-y: auto;
    }
    
    /* Table stylée pour les modals */
    /* Correction pour les tables des modals - Fond sombre */
.table-modal {
    background: transparent;
    color: #e0f7fa;
    font-size: 0.9rem;
    border-collapse: separate;
    border-spacing: 0;
}

.table-modal thead {
    position: sticky;
    top: 0;
    z-index: 10;
}

.table-modal thead th {
    background: rgba(0, 20, 40, 0.8); /* Plus sombre */
    border-bottom: 2px solid var(--neon);
    color: var(--neon);
    font-weight: 600;
    padding: 12px 15px;
    backdrop-filter: blur(10px);
}

.table-modal tbody {
    background: rgba(5, 15, 30, 0.6); /* Fond sombre pour tout le tbody */
}

.table-modal tbody tr {
    background: rgba(10, 26, 47, 0.4); /* Fond des lignes */
    border-bottom: 1px solid rgba(0, 255, 234, 0.15);
    transition: all 0.3s;
}

.table-modal tbody tr:hover {
    background: rgba(0, 255, 234, 0.1); /* Effet hover plus subtil */
    transform: translateX(4px);
}

.table-modal tbody td {
    padding: 12px 15px;
    vertical-align: middle;
    background: transparent; /* Transparent pour voir le fond de la ligne */
    color: white;
}

/* Pour les lignes paires (zebra striping) */
.table-modal tbody tr:nth-child(even) {
    background: rgba(10, 26, 47, 0.6);
}

/* Correction pour le modal body */


/* Correction pour les messages vides */
.table-modal tbody tr td.text-center {
    background: transparent !important;
}    
    /* Badge pour les statuts */
    .badge-status {
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    .badge-en-attente {
        background: rgba(255, 165, 2, 0.2);
        color: #ffa502;
        border: 1px solid rgba(255, 165, 2, 0.3);
    }
    .badge-validee {
        background: rgba(57, 255, 20, 0.2);
        color: #39ff14;
        border: 1px solid rgba(57, 255, 20, 0.3);
    }
    .badge-annulee {
        background: rgba(255, 71, 87, 0.2);
        color: #ff4757;
        border: 1px solid rgba(255, 71, 87, 0.3);
    }
 
  /* Profil */
  .profile-card{text-align:center;}
  .profile-img{width:80px;height:80px;border-radius:50%;border:3px solid var(--neon);margin:0 auto 15px;overflow:hidden;background:#0a1a2f;}
  .profile-img img{width:100%;height:100%;object-fit:cover;}
  .profile-field{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid rgba(255,255,255,0.1);}
  .profile-label{color:var(--muted);}
  .profile-value{font-weight:bold;}
  .profile-status{display:inline-block;padding:4px 12px;border-radius:20px;background:rgba(57,255,20,0.2);color:var(--success);font-size:0.8rem;margin-top:10px;}
 
  /* Widget Vente */
  .vente-input, .vente-select {
    background: rgba(0, 20, 40, 0.5);
    border: 1px solid rgba(0, 255, 234, 0.3);
    color: white;
    border-radius: 6px;
    padding: 8px 12px;
    margin-bottom: 10px;
  }
  .vente-input:focus, .vente-select:focus {
    outline: none;
    border-color: var(--neon);
    box-shadow: 0 0 10px rgba(0, 255, 234, 0.3);
  }
  .vente-label {
    color: var(--muted);
    font-size: 0.9rem;
    margin-bottom: 4px;
    display: block;
  }
  .total-vente {
    font-size: 1.3rem;
    font-weight: bold;
    color: var(--neon);
    text-align: center;
    padding: 10px;
    border-top: 1px solid rgba(0, 255, 234, 0.2);
    margin-top: 15px;
  }
 
  /* Login Modal */
  .login-modal {
    background: rgba(5, 5, 5, 0.98);
    z-index: 9999;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .login-modal .modal-content2 {
    background: var(--panel);
    border: 2px solid var(--cyan);
    box-shadow: 0 0 30px rgba(0,255,234,0.1);
    color: var(--text);
    border-radius: 8px;
    overflow: hidden;
    width: 90%;
    max-width: 400px;
  }
  .login-modal .modal-header2 {
    border-bottom: 1px solid rgba(0,255,234,0.1);
    background: var(--bg);
    padding: 16px;
  }
  .login-modal .modal-body {
    padding: 2rem;
  }
  .login-logo {
    text-align: center;
    margin-bottom: 2rem;
  }
  .login-logo h2 {
    color: var(--cyan);
    font-family: 'Orbitron', sans-serif;
    text-shadow: 0 0 10px rgba(57, 255, 20, 0.5);
    margin-bottom: 0.5rem;
  }
  .login-logo p {
    color: var(--cyan);
    font-size: 0.9rem;
  }
  .form-control-login {
    background: var(--panel);
    border: 1px solid var(--cyan);
    color: var(--text);
    padding: 12px 15px;
    margin-bottom: 1rem;
    font-family: 'Consolas', monospace;
    width: 100%;
    box-sizing: border-box;
    border-radius: 4px;
  }
  .form-control-login:focus {
    outline: none;
    box-shadow: 0 0 10px rgba(0, 234, 255, 0.5);
    background: var(--bg);
    color: var(--text);
    border-color: var(--accent);
  }
  .btn-login {
    background: transparent;
    border: 1px solid var(--cyan);
    color: var(--cyan);
    padding: 12px;
    width: 100%;
    font-size: 1.1rem;
    transition: all 0.3s ease;
    cursor: pointer;
    border-radius: 4px;
    font-family: 'Roboto Mono', monospace;
  }
  .btn-login:hover {
    background: rgba(0, 255, 76, 0.1);
    box-shadow: 0 0 15px rgba(0, 255, 76, 0.5);
  }
  .login-error {
    background: rgba(255, 0, 0, 0.1);
    border: 1px solid var(--red);
    padding: 10px;
    margin-bottom: 1rem;
    color: #ff4a4a;
    border-radius: 4px;
    font-size: 0.9rem;
  }
  .text-danger {
    color: var(--red) !important;
    font-size: 0.9em;
    display: block;
    margin-top: 5px;
  }
 
  /* Scanner Container */
  .scanner-container {
    position: relative;
    width: 100%;
    height: 280px;
    background: #000;
    border-radius: 12px;
    overflow: hidden;
    margin-bottom: 15px;
    border: 2px solid var(--accent);
  }
  #scannerVideo {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }
  .scanner-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    background: linear-gradient(transparent 40%, rgba(0,255,234,0.1) 100%);
    mix-blend-mode: screen;
  }
 
  /* Client Profile */
  .client-profile {
    background: rgba(0, 20, 40, 0.3);
    border: 1px solid rgba(0, 255, 234, 0.2);
    border-radius: 10px;
    padding: 15px;
    margin-top: 15px;
  }
  .client-avatar {
    width: 70px;
    height: 70px;
    border-radius: 50%;
    border: 2px solid var(--neon);
    object-fit: cover;
    margin-right: 15px;
  }
  .client-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
    margin-top: 15px;
    text-align: center;
  }
  .stat-item {
    padding: 8px;
    background: rgba(0,0,0,0.3);
    border-radius: 6px;
    border: 1px solid rgba(0,255,234,0.2);
  }
  .stat-value {
    color: var(--neon);
    font-size: 1rem;
    font-weight: bold;
  }
  .stat-label {
    font-size: 0.7rem;
    color: var(--muted);
  }
 
  /* Message Box */
  .message-box {
    padding: 10px 15px;
    border-radius: 6px;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 10px;
  }
  .message-success {
    background: rgba(0,255,76,0.15);
    border-left: 4px solid var(--success);
    color: var(--success);
  }
  .message-error {
    background: rgba(255,71,87,0.15);
    border-left: 4px solid var(--red);
    color: #ff4a4a;
  }
 
  /* Console */
  #console {
    background: #000;
    color: var(--accent);
    padding: 15px;
    border-radius: 6px;
    font-family: "Courier New", monospace;
    font-size: 0.85rem;
    height: 220px;
    overflow-y: auto;
    border: 1px solid rgba(0,255,234,0.3);
    white-space: pre-wrap;
    margin: 0;
  }
</style>
</head>
<body>
<!-- Modal de Connexion -->
<?php if (!$isLoggedIn): ?>
<div class="login-modal" id="loginModal">
    <div class="modal-content2">
        <div class="modal-header2">
            <h5 class="modal-title" style="text-align: center; color: var(--cyan); font-family: 'Orbitron', sans-serif;">
                <i class="fas fa-user-shield"></i>  ACCÈS SÉCURISÉ
            </h5>
        </div>
        <div class="modal-body">
            <div class="login-logo">
                <h2>Rouah Pro</h2>
                <p class="text-cyan" style="color:white">Système Professionnel de Vente</p>
            </div>
            <?php if (isset($errors['general'])): ?>
                <div class="login-error">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $errors['general']; ?>
                </div>
            <?php endif; ?>
            <form method="POST" id="loginForm">
                <div class="mb-3">
                    <label class="form-label" style="color: var(--cyan);">Identifiant</label>
                    <input type="text" name="login" class="form-control-login"
                           value="<?php echo htmlspecialchars($login); ?>"
                           placeholder="Votre identifiant" required autofocus>
                    <?php if (isset($errors['login'])): ?>
                        <small class="text-danger"><?php echo $errors['login']; ?></small>
                    <?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" style="color: var(--cyan);">Mot de passe</label>
                    <input type="password" name="mdp" class="form-control-login"
                           placeholder="Votre mot de passe" required>
                    <?php if (isset($errors['mdp'])): ?>
                        <small class="text-danger"><?php echo $errors['mdp']; ?></small>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn-login" name="login_submit">
                    <i class="fas fa-sign-in-alt"></i> SE CONNECTER
                </button>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($isLoggedIn): ?>
<!-- MODALS -->
<!-- Modal Profil Utilisateur -->
<div class="modal fade" id="profilModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content modal-content-custom">
            <div class="modal-header modal-header-custom">
                <h5 class="modal-title modal-title-custom">
                    <i class="fas fa-user-shield"></i> PROFIL UTILISATEUR
                </h5>
                <button type="button" class="btn-close-custom" data-bs-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body modal-body-custom">
                <div class="row">
                    <div class="col-md-4 text-center">
                        <?php if (!empty($_SESSION['photo'])): ?>
                            <img src="data:<?php echo $_SESSION['type']; ?>;base64,<?php echo base64_encode($_SESSION['photo']); ?>"
                                 class="profile-img" alt="Photo utilisateur">
                        <?php else: ?>
                            <div class="profile-img d-flex align-items-center justify-content-center">
                                <i class="fas fa-user fa-3x" style="color: var(--neon);"></i>
                            </div>
                        <?php endif; ?>
                        <h4 class="mt-3" style="color: var(--neon);"><?php echo htmlspecialchars($_SESSION['nom_prenom']); ?></h4>
                        <div class="profile-status">
                            <i class="fas fa-circle"></i> <?php echo htmlspecialchars($_SESSION['etat']); ?>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="profile-field">
                            <span class="profile-label">Rôle :</span>
                            <span class="profile-value"><?php echo htmlspecialchars($_SESSION['role']); ?></span>
                        </div>
                        <div class="profile-field">
                            <span class="profile-label">Matricule :</span>
                            <span class="profile-value"><?php echo htmlspecialchars($_SESSION['matricule']); ?></span>
                        </div>
                        <div class="profile-field">
                            <span class="profile-label">Email :</span>
                            <span class="profile-value"><?php echo htmlspecialchars($_SESSION['email']); ?></span>
                        </div>
                        <div class="profile-field">
                            <span class="profile-label">Téléphone :</span>
                            <span class="profile-value"><?php echo htmlspecialchars($_SESSION['telephone']); ?></span>
                        </div>
                        <div class="profile-field">
                            <span class="profile-label">Date d'inscription :</span>
                            <span class="profile-value"><?php echo htmlspecialchars($_SESSION['date_saisie']); ?></span>
                        </div>
                        <div class="profile-field">
                            <span class="profile-label">Solde :</span>
                            <span class="profile-value" style="color: var(--success);">
                                <?php echo number_format($_SESSION['solde'] ?? 0); ?> FCFA
                            </span>
                        </div>
                        <div class="mt-4">
                            <h6 style="color: var(--neon);"><i class="fas fa-chart-line"></i> Statistiques</h6>
                            <div class="row text-center mt-3">
                                <div class="col-6 mb-3">
                                    <div class="stat-item">
                                        <div class="stat-value"><?php echo count($commandes); ?></div>
                                        <div class="stat-label">Commandes totales</div>
                                    </div>
                                </div>
                                <div class="col-6 mb-3">
                                    <div class="stat-item">
                                        <div class="stat-value"><?php echo count($clients); ?></div>
                                        <div class="stat-label">Clients</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Liste des Commandes -->
<div class="modal fade" id="commandesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content modal-content-custom">
            <div class="modal-header modal-header-custom">
                <h5 class="modal-title modal-title-custom">
                    <i class="fas fa-list-alt"></i> LISTE DES COMMANDES
                </h5>
                <button type="button" class="btn-close-custom" data-bs-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body modal-body-custom">
                <div class="table-responsive">
                    <table class="table table-modal">
                        <thead>
                            <tr>
                                <th>N° Commande</th>
                                <th>Date</th>
                                <th>Client</th>
                                <th>Article</th>
                                <th>Quantité</th>
                                <th>Montant</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($commandes)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4" style="color: var(--muted);">
                                        <i class="fas fa-inbox fa-2x mb-3"></i><br>
                                        Aucune commande enregistrée
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($commandes as $commande): ?>
                                    <tr>
                                        <td>
                                            <span style="color: var(--neon); font-weight: 600;">
                                                <?php echo htmlspecialchars($commande['numero_commande']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($commande['date_commande']); ?><br>
                                            <small style="color: var(--muted);"><?php echo htmlspecialchars($commande['heure_commande']); ?></small>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($commande['client_nom'] ?? 'N/A'); ?><br>
                                            <small style="color: var(--muted);">
                                                ID: <?php echo htmlspecialchars($commande['utilisateur_id']); ?>
                                            </small>
                                        </td>
                                        <td><?php echo htmlspecialchars($commande['article_titre'] ?? 'N/A'); ?></td>
                                        <td class="text-center"><?php echo htmlspecialchars($commande['quantite_commande']); ?></td>
                                        <td style="color: var(--success); font-weight: 600;">
                                            <?php echo number_format($commande['montant_commande'], 0, ',', ' '); ?> FCFA
                                        </td>
                                        <td>
                                            <?php
                                            $status_class = '';
                                            $status_text = $commande['etat_commande'];
                                            switch($commande['etat_commande']) {
                                                case 'En attente':
                                                    $status_class = 'badge-en-attente';
                                                    break;
                                                case 'Validée':
                                                    $status_class = 'badge-validee';
                                                    break;
                                                case 'Annulée':
                                                    $status_class = 'badge-annulee';
                                                    break;
                                                default:
                                                    $status_class = 'badge-en-attente';
                                            }
                                            ?>
                                            <span class="badge-status <?php echo $status_class; ?>">
                                                <?php echo $status_text; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mt-3 text-end" style="color: var(--muted); font-size: 0.9rem;">
                    <i class="fas fa-info-circle"></i> Affichage des 50 dernières commandes
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Liste des Clients -->
<div class="modal fade" id="clientsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content modal-content-custom">
            <div class="modal-header modal-header-custom">
                <h5 class="modal-title modal-title-custom">
                    <i class="fas fa-users"></i> LISTE DES CLIENTS
                </h5>
                <button type="button" class="btn-close-custom" data-bs-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body modal-body-custom">
                <div class="table-responsive">
                    <table class="table table-modal">
                        <thead>
                            <tr>
                                <th>Nom & Prénom</th>
                                <th>Matricule</th>
                                <th>Téléphone</th>
                                <th>Email</th>
                                <th>Rôle</th>
                                <th>Commandes</th>
                                <th>Dépense totale</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($clients)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4" style="color: var(--muted);">
                                        <i class="fas fa-user-friends fa-2x mb-3"></i><br>
                                        Aucun client enregistré
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($clients as $client): ?>
                                    <tr>
                                        <td>
                                            <span style="color: var(--neon); font-weight: 600;">
                                                <?php echo htmlspecialchars($client['nom_prenom']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($client['matricule']); ?></td>
                                        <td><?php echo htmlspecialchars($client['telephone']); ?></td>
                                        <td><?php echo htmlspecialchars($client['email']); ?></td>
                                        <td>
                                            <span class="badge-status" style="background: rgba(0,255,234,0.1); color: var(--neon); border: 1px solid rgba(0,255,234,0.3);">
                                                <?php echo htmlspecialchars($client['role']); ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span style="color: var(--neon); font-weight: 600;">
                                                <?php echo htmlspecialchars($client['total_commandes']); ?>
                                            </span>
                                        </td>
                                        <td style="color: var(--success); font-weight: 600;">
                                            <?php echo number_format($client['total_depense'] ?? 0, 0, ',', ' '); ?> FCFA
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="stat-item">
                                <div class="stat-value"><?php echo count($clients); ?></div>
                                <div class="stat-label">Clients actifs</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="stat-item">
                                <div class="stat-value">
                                    <?php 
                                    $total_depense = array_sum(array_column($clients, 'total_depense'));
                                    echo number_format($total_depense, 0, ',', ' ');
                                    ?> FCFA
                                </div>
                                <div class="stat-label">Chiffre d'affaires total</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Liste des Prestations -->
<div class="modal fade" id="prestationsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content modal-content-custom">
            <div class="modal-header modal-header-custom">
                <h5 class="modal-title modal-title-custom">
                    <i class="fas fa-boxes"></i> LISTE DES PRESTATIONS
                </h5>
                <button type="button" class="btn-close-custom" data-bs-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body modal-body-custom">
                <!-- Statistiques en haut -->
                <div class="row mb-4">
                    <div class="col-md-3 col-6 mb-3">
                        <div class="stat-item">
                            <div class="stat-value"><?php echo count($prestations); ?></div>
                            <div class="stat-label">Prestations actives</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="stat-item">
                            <div class="stat-value">
                                <?php 
                                $totalCA = 0;
                                foreach ($prestations as $presta) {
                                    $totalCA += $presta['chiffre_affaires'] ?? 0;
                                }
                                echo number_format($totalCA, 0, ',', ' ');
                                ?>
                            </div>
                            <div class="stat-label">Chiffre d'affaires total</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="stat-item">
                            <div class="stat-value">
                                <?php 
                                $totalVentes = 0;
                                foreach ($prestations as $presta) {
                                    $totalVentes += $presta['nombre_ventes'] ?? 0;
                                }
                                echo number_format($totalVentes, 0, ',', ' ');
                                ?>
                            </div>
                            <div class="stat-label">Ventes totales</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="stat-item">
                            <div class="stat-value">
                                <?php 
                                $prixMoyen = count($prestations) > 0 ? 
                                    array_sum(array_column($prestations, 'prix')) / count($prestations) : 0;
                                echo number_format($prixMoyen, 0, ',', ' ');
                                ?>
                            </div>
                            <div class="stat-label">Prix moyen</div>
                        </div>
                    </div>
                </div>
                
                <!-- Table des prestations -->
                <div class="table-responsive">
                    <table class="table table-modal">
                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Prestation</th>
                                <th>Description</th>
                                <th>Prix</th>
                                <th>Ventes</th>
                                <th>Chiffre d'affaires</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($prestations)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4" style="color: var(--muted);">
                                        <i class="fas fa-box-open fa-2x mb-3"></i><br>
                                        Aucune prestation enregistrée
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($prestations as $index => $presta): ?>
                                    <tr>
                                        <td style="color: var(--muted);"><?php echo htmlspecialchars($presta['article_id']); ?></td>
                                        <td>
                                            <span style="color: var(--neon); font-weight: 600;">
                                                <?php echo htmlspecialchars($presta['titre']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (!empty($presta['description'])): ?>
                                                <span style="color: #e0f7fa; font-size: 0.9rem;">
                                                    <?php echo htmlspecialchars(substr($presta['description'], 0, 80)); ?>
                                                    <?php if (strlen($presta['description']) > 80): ?>...<?php endif; ?>
                                                </span>
                                            <?php else: ?>
                                                <span style="color: var(--muted); font-style: italic;">Aucune description</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="color: var(--success); font-weight: 600;">
                                            <?php echo number_format($presta['prix'], 0, ',', ' '); ?> FCFA
                                        </td>
                                        <td class="text-center">
                                            <span style="color: var(--neon); font-weight: 600;">
                                                <?php echo $presta['nombre_ventes'] ?? 0; ?>
                                            </span>
                                        </td>
                                        <td style="color: #00ffea; font-weight: 600;">
                                            <?php echo number_format($presta['chiffre_affaires'] ?? 0, 0, ',', ' '); ?> FCFA
                                        </td>
                                        <td>
                                            <?php if ($presta['etat'] === 'Actif'): ?>
                                                <span class="badge-status badge-validee">
                                                    <i class="fas fa-check-circle"></i> Actif
                                                </span>
                                            <?php else: ?>
                                                <span class="badge-status badge-annulee">
                                                    <i class="fas fa-times-circle"></i> Inactif
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Résumé en bas -->
                <div class="mt-4 pt-3 border-top border-secondary">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="d-flex align-items-center">
                                <div class="me-3">
                                    <i class="fas fa-money-bill-wave fa-2x" style="color: var(--success);"></i>
                                </div>
                                <div>
                                    <div style="color: var(--muted); font-size: 0.9rem;">Revenu moyen par prestation</div>
                                    <div style="color: var(--neon); font-weight: 600;">
                                        <?php 
                                        $revenuMoyen = count($prestations) > 0 ? 
                                            ($totalCA / count($prestations)) : 0;
                                        echo number_format($revenuMoyen, 0, ',', ' ') . ' FCFA';
                                        ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex align-items-center">
                                <div class="me-3">
                                    <i class="fas fa-chart-line fa-2x" style="color: var(--neon);"></i>
                                </div>
                                <div>
                                    <div style="color: var(--muted); font-size: 0.9rem;">Prestation la plus vendue</div>
                                    <div style="color: var(--success); font-weight: 600;">
                                        <?php 
                                        if (!empty($prestations)) {
                                            $mostSold = array_reduce($prestations, function($carry, $item) {
                                                return ($carry['nombre_ventes'] ?? 0) > ($item['nombre_ventes'] ?? 0) ? $carry : $item;
                                            }, $prestations[0]);
                                            echo htmlspecialchars($mostSold['titre']);
                                        } else {
                                            echo 'Aucune';
                                        }
                                        ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex align-items-center">
                                <div class="me-3">
                                    <i class="fas fa-crown fa-2x" style="color: #ffa502;"></i>
                                </div>
                                <div>
                                    <div style="color: var(--muted); font-size: 0.9rem;">Plus rentable</div>
                                    <div style="color: #ffa502; font-weight: 600;">
                                        <?php 
                                        if (!empty($prestations)) {
                                            $mostProfitable = array_reduce($prestations, function($carry, $item) {
                                                return ($carry['chiffre_affaires'] ?? 0) > ($item['chiffre_affaires'] ?? 0) ? $carry : $item;
                                            }, $prestations[0]);
                                            echo htmlspecialchars($mostProfitable['titre']);
                                        } else {
                                            echo 'Aucune';
                                        }
                                        ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="header">
  <div class="d-flex align-items-center gap-3">
    <div class="logo"><i class="fas fa-shield-halved fa-xl"></i></div>
    <div>
      <div style="font-weight:800; font-size:1.4rem;">Rouah Pro</div>
      <div style="font-size:0.8rem; opacity:0.8;">
        Connecté : <?php echo htmlspecialchars($_SESSION['nom_prenom'] ?? 'Utilisateur'); ?>
        | <span id="clock"><?php echo date('H:i:s'); ?></span>
      </div>
    </div>
  </div>
  <div class="d-flex align-items-center gap-3">
    <form method="POST" style="margin:0;">
      <input type="hidden" name="deconnexion" value="1">
      <button type="submit" class="btn btn-sm btn-outline-danger">
        <i class="fas fa-sign-out-alt"></i> Déconnexion
      </button>
    </form>
  </div>
</div>

<div class="main container-fluid">
  <div class="row g-4">
    <!-- LEFT COLUMN -->
    <div class="col-lg-4">
      <!-- Scanner Container -->
      <div class="panel text-center" id="scannerPanel">
        <h5><i class="fas fa-qrcode"></i> Scanner QR Client</h5>
       
        <?php if ($message): ?>
          <div class="message-box message-success">
            <i class="fas fa-check-circle"></i> <?php echo $message; ?>
          </div>
        <?php endif; ?>
       
        <?php if ($error): ?>
          <div class="message-box message-error">
            <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
          </div>
        <?php endif; ?>
       
        <!-- Radar Container amélioré -->
        <div id="radarContainer">
          <div id="radar-container">
            <canvas id="radarCanvas"></canvas>
          </div>
        </div>
       
        <!-- Scanner container (caché par défaut) -->
        <div class="scanner-container" id="scannerContainer" style="display: none;">
          <video id="scannerVideo" playsinline></video>
          <div class="scanner-overlay"></div>
        </div>
       
        <div class="d-flex gap-2 mt-3">
          <button id="toggleScannerBtn" class="btn btn-sm btn-outline-info flex-fill"><i class="fas fa-qrcode"></i> Scanner QR</button>
          <button class="btn btn-sm btn-outline-warning flex-fill" id="stopScannerBtn" style="display:none;">
            <i class="fas fa-stop"></i> Arrêter Scanner
          </button>
          <button class="btn btn-sm btn-outline-danger flex-fill" onclick="stopClient()" id="stopClientBtn"
                  style="<?php echo isset($_SESSION['temp_client']) ? 'display:block' : 'display:none'; ?>">
            <i class="fas fa-user-slash"></i> Stop Client
          </button>
        </div>
      </div>
      <!-- Profil Client -->
      <div class="panel mt-4">
        <h6><i class="fas fa-user"></i> Profil Client</h6>
        <div id="clientProfile">
          <?php if (isset($scannedUser)): ?>
            <div class="client-profile">
              <div class="d-flex align-items-center mb-3">
                <?php if (!empty($scannedUser['photo'])): ?>
                  <img src="data:<?php echo $scannedUser['type']; ?>;base64,<?php echo base64_encode($scannedUser['photo']); ?>"
                       class="client-avatar" alt="Photo client">
                <?php else: ?>
                  <div class="client-avatar d-flex align-items-center justify-content-center">
                    <i class="fas fa-user fa-2x" style="color: var(--neon);"></i>
                  </div>
                <?php endif; ?>
                <div>
                  <h5 style="color:var(--neon);"><?php echo htmlspecialchars($scannedUser['nom_prenom']); ?></h5>
                  <p class="mb-1"><strong>Matricule:</strong> <?php echo $scannedUser['matricule']; ?></p>
                </div>
              </div>
             
              <div class="client-stats">
                <div class="stat-item">
                  <div class="stat-value"><?php echo isset($userCommandesCount) ? $userCommandesCount : '0'; ?></div>
                  <div class="stat-label">Commandes</div>
                </div>
                <div class="stat-item">
                  <div class="stat-value"><?php echo $scannedUser['telephone']; ?></div>
                  <div class="stat-label">Téléphone</div>
                </div>
                <div class="stat-item">
                  <div class="stat-value"><?php echo $scannedUser['role']; ?></div>
                  <div class="stat-label">Role</div>
                </div>
              </div>
            </div>
          <?php else: ?>
            <div class="text-center py-4">
              <i class="fas fa-user-circle fa-3x mb-3" style="color:var(--muted);"></i>
              <p style="color:var(--muted);">Aucun client scanné</p>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <!-- CENTER COLUMN -->
    <div class="col-lg-5">
      <!-- Widget Comptoir de Vente -->
      <div class="panel mb-4">
        <h5><i class="fas fa-cash-register"></i> Comptoir de Vente</h5>
       
        <form method="POST" id="commandeForm">
          <input type="hidden" name="action" value="commander">
         
          <div class="mb-3">
            <label class="vente-label">Matricule Client (6 chiffres)</label>
            <div class="input-group">
              <input type="text"
                     name="matricule"
                     id="matricule_input"
                     class="form-control vente-input"
                     maxlength="6"
                     pattern="\d{6}"
                     placeholder="123456"
                     required
                     value="<?php echo isset($_SESSION['temp_client']['matricule']) ? htmlspecialchars($_SESSION['temp_client']['matricule']) : ''; ?>">
              <button style="height:41.5px" type="button" class="btn btn-outline-info" onclick="startScanner()">
                <i class="fas fa-qrcode"></i>
              </button>
            </div>
          </div>
         
          <div class="row g-3 mb-3">
            <div class="col-md-8">
              <label class="vente-label">Prestation</label>
              <select name="article_id" id="article_select" class="form-select vente-select" required onchange="updatePrix()">
                <option value="">-- Sélectionnez une prestation --</option>
                <?php foreach ($articles as $art): ?>
                  <option value="<?= $art['article_id'] ?>" data-prix="<?= $art['prix'] ?>">
                    <?= htmlspecialchars($art['titre']) ?> — <?= number_format($art['prix']) ?> FCFA
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="vente-label">Quantité</label>
              <input type="number"
                     name="quantite"
                     id="quantite_input"
                     class="form-control vente-input"
                     min="1"
                     value="1"
                     required>
            </div>
          </div>
         
          <div class="total-vente" id="totalVente">
            Total: 0.00 FCFA
          </div>
         
          <div class="d-grid gap-2 mt-3">
            <button type="submit" class="btn btn-outline-info">
              <i class="fas fa-check-circle"></i> Valider la Vente
            </button>
          </div>
        </form>
      </div>
      <!-- Terminal -->
      <div class="panel">
        <h6><i class="fas fa-terminal"></i> Journal des Opérations</h6>
        <pre id="console"><?php echo date('H:i:s'); ?> - Système Rouah Pro initialisé ✓
<?php echo date('H:i:s'); ?> - Session: <?php echo htmlspecialchars($_SESSION['nom_prenom'] ?? ''); ?>
<?php if ($message): ?><?php echo date('H:i:s'); ?> - <?php echo $message; ?><?php endif; ?></pre>
      </div>
    </div>
    <!-- RIGHT COLUMN -->
    <div class="col-lg-3">
      <!-- Profil Utilisateur -->
      <div class="panel text-center mb-4">
        <h5><i class="fas fa-user-shield"></i> <?php echo htmlspecialchars($_SESSION['nom_prenom'] ?? 'Utilisateur'); ?></h5>
        <?php if (!empty($_SESSION['photo'])): ?>
          <img src="data:<?php echo $_SESSION['type']; ?>;base64,<?php echo base64_encode($_SESSION['photo']); ?>"
               class="client-avatar mb-3" width="100" style="border:3px solid var(--neon);">
        <?php else: ?>
          <div class="client-avatar mb-3 mx-auto d-flex align-items-center justify-content-center"
               style="width:100px;height:100px;border:3px solid var(--neon);background:var(--panel);">
            <i class="fas fa-user fa-3x" style="color:var(--neon);"></i>
          </div>
        <?php endif; ?>
        <p class="mb-1"><strong>Rôle :</strong> <?php echo htmlspecialchars($_SESSION['role'] ?? 'N/A'); ?></p>
        <p class="mb-1"><strong>Matricule :</strong> <?php echo htmlspecialchars($_SESSION['matricule'] ?? 'N/A'); ?></p>
        <p class="mb-3"><strong>Téléphone :</strong> <?php echo htmlspecialchars($_SESSION['telephone'] ?? 'N/A'); ?></p>
      </div>
      <!-- Statistiques Rapides -->
      <div class="panel">
        <h6><i class="fas fa-chart-bar"></i> Statistiques</h6>
        <div class="row text-center mt-3">
          <div class="col-6 mb-3">
            <div class="stat-item">
              <div class="stat-value" id="totalVentes"><?php echo count($commandes); ?></div>
              <div class="stat-label">Ventes Total</div>
            </div>
          </div>
          <div class="col-6 mb-3">
            <div class="stat-item">
              <div class="stat-value" id="totalRevenue">
                <?php 
                $totalCA = 0;
                foreach ($commandes as $cmd) {
                    $totalCA += $cmd['montant_commande'];
                }
                echo number_format($totalCA, 0, ',', ' ');
                ?>
              </div>
              <div class="stat-label">CA (FCFA)</div>
            </div>
          </div>
          <div class="col-6">
            <div class="stat-item">
              <div class="stat-value"><?php echo count($articles); ?></div>
              <div class="stat-label">Prestations</div>
            </div>
          </div>
          <div class="col-6">
            <div class="stat-item">
              <div class="stat-value" id="clientsScanned"><?php echo count($clients); ?></div>
              <div class="stat-label">Clients</div>
            </div>
          </div>
        </div>
      </div>
      <!-- Actions Rapides -->

      <div class="panel mt-4">
  <h6><i class="fas fa-bolt"></i> Panneau de Contrôle</h6>
  <div class="row g-2 mt-3">  <!-- g-2 pour un espacement régulier -->
    <div class="col-6">
      <button class="btn btn-outline-warning w-100" onclick="openProfilModal()">
        <i class="fas fa-user"></i> Mon Profil
      </button>
    </div>
    <div class="col-6">
      <button class="btn btn-outline-info w-100" onclick="openPrestationsModal()">
        <i class="fas fa-boxes"></i> Prestations
      </button>
    </div>
    <div class="col-6">
      <button class="btn btn-outline-primary w-100" onclick="openCommandesModal()">
        <i class="fas fa-list-alt"></i> Commandes
      </button>
    </div>
    <div class="col-6">
      <button class="btn btn-outline-success w-100" onclick="openClientsModal()">
        <i class="fas fa-users"></i> Clients
      </button>
    </div>
  </div>
</div>

    </div>
  </div>
</div>

<footer>© Rouah Pro — Système Professionnel de Vente — <?php echo htmlspecialchars($_SESSION['nom_prenom'] ?? ''); ?></footer>
<?php endif; ?>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// === VARIABLES GLOBALES ===
let scannerActive = false;
let videoStream = null;
let animationFrameId = null;
const videoElement = document.getElementById('scannerVideo');
const radarContainer = document.getElementById('radarContainer');
const scannerContainer = document.getElementById('scannerContainer');
const toggleScannerBtn = document.getElementById('toggleScannerBtn');
const stopScannerBtn = document.getElementById('stopScannerBtn');
const stopClientBtn = document.getElementById('stopClientBtn');
const consoleElement = document.getElementById('console');
const radarCanvas = document.getElementById('radarCanvas');
let radarCtx = null;
let radarAngle = 0;
let lastScannedMatricule = null;
let scanCooldown = false;

// === FONCTIONS POUR LES MODALS ===
function openProfilModal() {
    const profilModal = new bootstrap.Modal(document.getElementById('profilModal'));
    profilModal.show();
}

function openCommandesModal() {
    const commandesModal = new bootstrap.Modal(document.getElementById('commandesModal'));
    commandesModal.show();
}

function openClientsModal() {
    const clientsModal = new bootstrap.Modal(document.getElementById('clientsModal'));
    clientsModal.show();
}

function openPrestationsModal() {
    const prestationsModal = new bootstrap.Modal(document.getElementById('prestationsModal'));
    prestationsModal.show();
}

// === RADAR AMÉLIORÉ (du premier script) ===
function initRadarCanvas() {
    const canvas = document.getElementById('radarCanvas');
    if (!canvas) return;
   
    const ctx = canvas.getContext('2d');
    const width = canvas.width = canvas.offsetWidth;
    const height = canvas.height = canvas.offsetHeight;
    const centerX = width / 2;
    const centerY = height / 2;
    const maxRadius = Math.min(width, height) / 2 - 20;
   
    let rotation = 0;
   
    function drawRadar() {
        // Clear canvas
        ctx.clearRect(0, 0, width, height);
       
        // Draw concentric circles
        ctx.strokeStyle = 'rgba(0, 255, 157, 0.2)';
        ctx.lineWidth = 1;
       
        for (let i = 1; i <= 4; i++) {
            const radius = (maxRadius / 4) * i;
            ctx.beginPath();
            ctx.arc(centerX, centerY, radius, 0, 2 * Math.PI);
            ctx.stroke();
        }
       
        // Draw crosshairs
        ctx.strokeStyle = 'rgba(0, 255, 157, 0.3)';
        ctx.beginPath();
        ctx.moveTo(centerX, centerY - maxRadius);
        ctx.lineTo(centerX, centerY + maxRadius);
        ctx.moveTo(centerX - maxRadius, centerY);
        ctx.lineTo(centerX + maxRadius, centerY);
        ctx.stroke();
       
        // Draw scanning line
        ctx.strokeStyle = 'rgba(0, 255, 157, 0.8)';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(centerX, centerY);
        ctx.lineTo(
            centerX + Math.cos(rotation) * maxRadius,
            centerY + Math.sin(rotation) * maxRadius
        );
        ctx.stroke();
       
        // Draw scan arc
        const gradient = ctx.createRadialGradient(centerX, centerY, 0, centerX, centerY, maxRadius);
        gradient.addColorStop(0, 'rgba(0, 255, 157, 0.1)');
        gradient.addColorStop(1, 'rgba(0, 255, 157, 0)');
       
        ctx.fillStyle = gradient;
        ctx.beginPath();
        ctx.moveTo(centerX, centerY);
        ctx.arc(centerX, centerY, maxRadius, rotation - 0.3, rotation + 0.3);
        ctx.closePath();
        ctx.fill();
       
        // Update rotation
        rotation += 0.02;
        if (rotation > 2 * Math.PI) {
            rotation = 0;
        }
       
        requestAnimationFrame(drawRadar);
    }
   
    drawRadar();
}

// Fonctions pour les blips radar (simulation)
function updateRadarBlips() {
    const radarContainerEl = document.getElementById('radar-container');
    if (!radarContainerEl) return;
   
    // Clear existing blips
    const existingBlips = document.querySelectorAll('.radar-blip');
    existingBlips.forEach(blip => blip.remove());
   
    // Simuler quelques blips pour démonstration
    const blips = [
        { type: 'normal', x: 30, y: 40 },
        { type: 'warning', x: 60, y: 30 },
        { type: 'normal', x: 70, y: 60 },
        { type: 'critical', x: 40, y: 70 },
        { type: 'normal', x: 20, y: 50 }
    ];
   
    blips.forEach((blip, index) => {
        const blipElement = document.createElement('div');
        blipElement.className = 'radar-blip';
       
        if (blip.type === 'warning') {
            blipElement.classList.add('warning');
        } else if (blip.type === 'critical') {
            blipElement.classList.add('critical');
        }
       
        // Position aléatoire pour la démonstration
        blipElement.style.left = `${blip.x}%`;
        blipElement.style.top = `${blip.y}%`;
       
        // Info bulle
        blipElement.title = `Point ${index + 1} - Statut: ${blip.type.toUpperCase()}`;
       
        radarContainerEl.appendChild(blipElement);
    });
}

// === SCANNER QR ===
async function startScanner() {
    try {
        logToConsole('Initialisation du scanner QR...', 'info');
       
        // Basculer vers le scanner
        document.getElementById('radar-container').style.display = 'none';
        scannerContainer.style.display = 'block';
       
        // Demander l'accès à la caméra
        videoStream = await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: 'environment',
                width: { ideal: 1280 },
                height: { ideal: 720 }
            }
        });
       
        // Afficher le flux vidéo
        videoElement.srcObject = videoStream;
        await videoElement.play();
       
        // Mettre à jour l'interface
        scannerActive = true;
        toggleScannerBtn.style.display = 'none';
        stopScannerBtn.style.display = 'block';
       
        // Démarrer la détection QR
        startQRDetection();
       
        logToConsole('Scanner QR activé ✓', 'success');
       
    } catch (error) {
        logToConsole('Erreur caméra: ' + error.message, 'error');
        alert('Impossible d\'accéder à la caméra. Vérifiez les permissions.');
        stopScanner();
    }
}

function stopScanner() {
    // Arrêter la détection QR
    if (animationFrameId) {
        cancelAnimationFrame(animationFrameId);
        animationFrameId = null;
    }
   
    // Arrêter le flux vidéo
    if (videoStream) {
        videoStream.getTracks().forEach(track => track.stop());
        videoStream = null;
    }
   
    // Réinitialiser la vidéo
    videoElement.srcObject = null;
   
    // Revenir au radar
    document.getElementById('radar-container').style.display = 'block';
    scannerContainer.style.display = 'none';
   
    // Mettre à jour l'interface
    scannerActive = false;
    toggleScannerBtn.style.display = 'block';
    stopScannerBtn.style.display = 'none';
   
    // Réinitialiser le cooldown
    scanCooldown = false;
    lastScannedMatricule = null;
   
    // Redémarrer l'animation du radar
    initRadarCanvas();
   
    logToConsole('Scanner désactivé', 'info');
}

function startQRDetection() {
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
   
    function scanFrame() {
        if (!scannerActive || scanCooldown) {
            if (scannerActive) {
                animationFrameId = requestAnimationFrame(scanFrame);
            }
            return;
        }
       
        if (videoElement.readyState === videoElement.HAVE_ENOUGH_DATA) {
            // Ajuster la taille du canvas
            canvas.width = videoElement.videoWidth;
            canvas.height = videoElement.videoHeight;
           
            // Dessiner l'image de la vidéo
            ctx.drawImage(videoElement, 0, 0, canvas.width, canvas.height);
           
            // Extraire les données d'image
            const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
           
            // Détecter le QR code avec jsQR
            const code = jsQR(imageData.data, canvas.width, canvas.height, {
                inversionAttempts: "dontInvert",
            });
           
            // Si un QR code est détecté
            if (code) {
                const matricule = code.data.trim();
               
                // Valider le format du matricule (6 chiffres)
                if (/^\d{6}$/.test(matricule)) {
                    handleQRDetected(matricule);
                } else {
                    logToConsole(`QR code détecté mais format invalide: "${matricule}"`, 'warning');
                }
            }
        }
       
        // Continuer le scan
        if (scannerActive) {
            animationFrameId = requestAnimationFrame(scanFrame);
        }
    }
   
    // Démarrer la boucle de scan
    animationFrameId = requestAnimationFrame(scanFrame);
}

function handleQRDetected(matricule) {
    if (!scannerActive || scanCooldown) return;
   
    // Vérifier si c'est le même matricule que le précédent
    if (lastScannedMatricule === matricule) {
        return;
    }
   
    lastScannedMatricule = matricule;
    scanCooldown = true;
   
    logToConsole(`QR Code détecté: ${matricule}`, 'success');
   
    // Remplir automatiquement le champ matricule
    const matriculeInput = document.getElementById('matricule_input');
    if (matriculeInput) {
        matriculeInput.value = matricule;
        matriculeInput.focus();
       
        // Mettre en évidence le champ
        matriculeInput.style.borderColor = 'var(--success)';
        matriculeInput.style.boxShadow = '0 0 10px rgba(0, 255, 76, 0.5)';
       
        // Remettre le style normal après 2 secondes
        setTimeout(() => {
            matriculeInput.style.borderColor = '';
            matriculeInput.style.boxShadow = '';
        }, 2000);
    }
   
    // Récupérer et afficher le profil du client
    fetchClientProfile(matricule);
   
    // Activer le cooldown pour éviter les scans multiples
    setTimeout(() => {
        scanCooldown = false;
        lastScannedMatricule = null;
    }, 2000);
}

function fetchClientProfile(matricule) {
    logToConsole(`Récupération du profil client: ${matricule}`, 'info');
   
    const formData = new FormData();
    formData.append('action', 'get_client_profile');
    formData.append('matricule', matricule);
   
    fetch(window.location.href, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        // Vérifier si la réponse est valide
        if (!response.ok) {
            throw new Error(`Erreur HTTP: ${response.status}`);
        }
        return response.text().then(text => {
            // Vérifier si le texte est vide
            if (!text || text.trim() === '') {
                throw new Error('Réponse vide du serveur');
            }
            try {
                return JSON.parse(text);
            } catch (e) {
                console.error('JSON parsing error:', e, 'Response text:', text);
                throw new Error('Réponse JSON invalide');
            }
        });
    })
    .then(data => {
        if (data.success) {
            displayClientProfile(data.client);
            logToConsole(`Profil chargé: ${data.client.nom_prenom}`, 'success');
           
            // Afficher le bouton Stop Client
            if (stopClientBtn) {
                stopClientBtn.style.display = 'block';
            }
           
            // Mettre à jour le compteur de clients
            document.getElementById('clientsScanned').textContent = '1';
        } else {
            logToConsole(`Erreur: ${data.error}`, 'error');
        }
    })
    .catch(error => {
        logToConsole(`Erreur de récupération: ${error.message}`, 'error');
        console.error('Fetch error:', error);
    });
}

function displayClientProfile(client) {
    const clientProfileDiv = document.getElementById('clientProfile');
    if (!clientProfileDiv) return;
   
    let photoHTML = '';
    if (client.photo && client.type) {
        // Convertir le BLOB en base64
        const binaryString = atob(client.photo);
        const bytes = new Uint8Array(binaryString.length);
        for (let i = 0; i < binaryString.length; i++) {
            bytes[i] = binaryString.charCodeAt(i);
        }
        const blob = new Blob([bytes], { type: client.type });
        photoHTML = `<img src="${URL.createObjectURL(blob)}" class="client-avatar" alt="Photo client">`;
    } else {
        photoHTML = `<div class="client-avatar d-flex align-items-center justify-content-center">
            <i class="fas fa-user fa-2x" style="color: var(--neon);"></i>
        </div>`;
    }
   
    const profileHTML = `
        <div class="client-profile">
            <div class="d-flex align-items-center mb-3">
                ${photoHTML}
                <div>
                    <h5 style="color:var(--neon);">${client.nom_prenom}</h5>
                    <p class="mb-1"><strong>Matricule:</strong> ${client.matricule}</p>
                </div>
            </div>
           
            <div class="client-stats">
                <div class="stat-item">
                    <div class="stat-value">${client.total_commandes || '0'}</div>
                    <div class="stat-label">Commandes</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value">${client.role || 'Client'}</div>
                    <div class="stat-label">Rôle</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value">${new Date(client.date_saisie).toLocaleDateString('fr-FR')}</div>
                    <div class="stat-label">Inscrit</div>
                </div>
            </div>
        </div>
    `;
   
    clientProfileDiv.innerHTML = profileHTML;
}

// === FUNCTIONS UTILITAIRES ===
function stopClient() {
    if (confirm('Voulez-vous arrêter la session client actuelle ?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.style.display = 'none';
       
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'stop_client';
        input.value = '1';
       
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
    }
}

function logToConsole(message, type = 'info') {
    const timestamp = new Date().toLocaleTimeString();
    const colors = {
        'info': '#00ffea',
        'error': '#ff3366',
        'warning': '#ffa502',
        'success': '#39ff14'
    };
   
    const color = colors[type] || colors.info;
    const logEntry = `[${timestamp}] <span style="color: ${color}">${message}</span>\n`;
   
    consoleElement.innerHTML = logEntry + consoleElement.innerHTML;
   
    // Limiter à 50 lignes
    const lines = consoleElement.innerHTML.split('\n');
    if (lines.length > 50) {
        consoleElement.innerHTML = lines.slice(0, 50).join('\n');
    }
}

function updatePrix() {
    const select = document.getElementById('article_select');
    const quantite = document.getElementById('quantite_input');
    const totalVente = document.getElementById('totalVente');
   
    if (select && select.selectedIndex > 0) {
        const prix = select.options[select.selectedIndex].getAttribute('data-prix') || '0';
        const qty = quantite ? parseInt(quantite.value) || 1 : 1;
        const total = parseInt(prix) * qty;
        totalVente.textContent = `Total: ${total.toLocaleString()} FCFA`;
    } else {
        totalVente.textContent = 'Total: 0.00 FCFA';
    }
}

// === INITIALISATION ===
document.addEventListener('DOMContentLoaded', function() {
    // Initialiser le radar amélioré
    initRadarCanvas();
    updateRadarBlips();
   
    // Initialiser l'horloge
    function updateClock() {
        const now = new Date();
        const clockElement = document.getElementById('clock');
        if (clockElement) {
            clockElement.textContent = now.toLocaleTimeString('fr-FR', {hour12: false});
        }
    }
    updateClock();
    setInterval(updateClock, 1000);
   
    // Initialiser les logs
    logToConsole('Système Rouah Pro initialisé', 'success');
    logToConsole('Radar de détection de QR Code activé', 'info');
    logToConsole('Interface de vente prête', 'info');
   
    // Événements
    if (toggleScannerBtn) {
        toggleScannerBtn.addEventListener('click', startScanner);
    }
    if (stopScannerBtn) {
        stopScannerBtn.addEventListener('click', stopScanner);
    }
   
    // Mettre à jour le prix quand la quantité change
    const quantiteInput = document.getElementById('quantite_input');
    if (quantiteInput) {
        quantiteInput.addEventListener('input', updatePrix);
    }
   
    // Validation du formulaire
    const commandeForm = document.getElementById('commandeForm');
    if (commandeForm) {
        commandeForm.addEventListener('submit', function(e) {
            const matriculeInput = document.getElementById('matricule_input');
            const articleSelect = document.getElementById('article_select');
           
            if (!/^\d{6}$/.test(matriculeInput.value.trim())) {
                e.preventDefault();
                alert('Le matricule doit contenir exactement 6 chiffres.');
                matriculeInput.focus();
                return false;
            }
           
            if (!articleSelect.value) {
                e.preventDefault();
                alert('Veuillez sélectionner une prestation.');
                articleSelect.focus();
                return false;
            }
           
            logToConsole('Validation de la commande en cours...', 'info');
            return true;
        });
    }
   
    // Redimensionner le radar
    window.addEventListener('resize', function() {
        if (!scannerActive) {
            initRadarCanvas();
        }
    });
   
    // Animer les blips du radar
    setInterval(updateRadarBlips, 5000);
});
</script>
</body>
</html>