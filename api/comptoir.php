<?php
// comptoir.php - API corrigée pour React Native
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With, Accept');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

ob_start();
session_start();
require '../database/database.php';

$response = ['success' => false, 'error' => 'Action inconnue'];

try {
    // === CONNEXION ===
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
        $login = trim($_POST['login'] ?? '');
        $mdp = trim($_POST['mdp'] ?? '');

        if (empty($login) || empty($mdp)) {
            echo json_encode(['success' => false, 'error' => 'Identifiants requis']);
            exit;
        }

        $req = $con->prepare('SELECT * FROM utilisateurs WHERE (login = ? OR telephone = ? OR matricule = ?) AND mdp = ? AND etat = "Actif"');
        $req->execute([$login, $login, $login, $mdp]);
        $user = $req->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Stocker toute la session
            $_SESSION['utilisateur_id'] = $user['utilisateur_id'];
            $_SESSION['login'] = $user['login'];
            $_SESSION['nom_prenom'] = $user['nom_prenom'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['telephone'] = $user['telephone'];
            $_SESSION['matricule'] = $user['matricule'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['photo'] = $user['photo'];
            $_SESSION['type'] = $user['type'];
            $_SESSION['etat'] = $user['etat'];
            $_SESSION['solde'] = $user['solde'];
            $_SESSION['date_saisie'] = $user['date_saisie'];

            // Enregistrer la visite
            $ref = $user['matricule'] ?: $user['utilisateur_id'];
            $stmt = $con->prepare('INSERT INTO visiteurs (date_connexion, heure_connexion, reference, etat_connexion) VALUES (CURDATE(), CURTIME(), ?, "En ligne")');
            $stmt->execute([$ref]);

            echo json_encode(['success' => true, 'user' => $user]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Identifiants incorrects ou compte inactif']);
        }
        exit;
    }

    // === VÉRIFIER SI CONNECTÉ ===
    if (!isset($_SESSION['utilisateur_id'])) {
        echo json_encode(['success' => false, 'error' => 'Non authentifié', 'code' => 'AUTH_REQUIRED']);
        exit;
    }

    $boutique_id = $_SESSION['utilisateur_id'];

    // === ACTIONS ===
    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    switch ($action) {
        // Récupérer le profil utilisateur connecté
        case 'get_profile':
            $user = [
                'utilisateur_id' => $_SESSION['utilisateur_id'],
                'nom_prenom' => $_SESSION['nom_prenom'],
                'email' => $_SESSION['email'],
                'telephone' => $_SESSION['telephone'],
                'matricule' => $_SESSION['matricule'],
                'role' => $_SESSION['role'],
                'photo' => $_SESSION['photo'],
                'type' => $_SESSION['type'],
                'etat' => $_SESSION['etat'],
                'solde' => $_SESSION['solde'],
                'date_saisie' => $_SESSION['date_saisie']
            ];
            echo json_encode(['success' => true, 'user' => $user]);
            break;

        // Scanner client
        case 'get_client_profile':
            $matricule = trim($_POST['matricule'] ?? '');
            if (!preg_match('/^\d{6}$/', $matricule)) {
                echo json_encode(['success' => false, 'error' => 'Matricule invalide (6 chiffres requis)']);
                break;
            }

            $stmt = $con->prepare("SELECT u.*, c.* FROM utilisateurs u LEFT JOIN cartes c ON u.utilisateur_id = c.utilisateur_id WHERE (u.matricule = ? OR c.numero_carte = ?) AND u.etat = 'Actif'");
            $stmt->execute([$matricule, $matricule]);
            $client = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($client) {
                // Vérifier si la carte est active si elle existe
                if ($client['numero_carte'] && $client['etat_carte'] !== 'Actif') {
                    echo json_encode(['success' => false, 'error' => 'Carte inactive - Confisquer et appeler Rouah']);
                    break;
                }

                // Compter les commandes
                $count = $con->prepare("SELECT COUNT(*) FROM commandes WHERE utilisateur_id = ? AND boutique_id = ?");
                $count->execute([$client['utilisateur_id'], $boutique_id]);
                $client['total_commandes'] = (int)$count->fetchColumn();

                $_SESSION['temp_client'] = $client;
                echo json_encode(['success' => true, 'client' => $client]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Client non trouvé']);
            }
            break;

        // Articles
        case 'get_articles':
            $stmt = $con->prepare("SELECT article_id, titre, prix FROM articles WHERE utilisateur_id = ? AND etat = 'Actif' ORDER BY titre");
            $stmt->execute([$boutique_id]);
            $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'articles' => $articles]);
            break;

        // Commandes
        case 'get_commandes':
            $stmt = $con->prepare("SELECT c.*, a.titre as article_titre, u.nom_prenom as client_nom 
                                  FROM commandes c 
                                  LEFT JOIN articles a ON c.article_id = a.article_id 
                                  LEFT JOIN utilisateurs u ON c.utilisateur_id = u.utilisateur_id 
                                  WHERE c.boutique_id = ? 
                                  ORDER BY c.date_commande DESC, c.heure_commande DESC 
                                  LIMIT 50");
            $stmt->execute([$boutique_id]);
            $commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'commandes' => $commandes]);
            break;

        // Clients
        case 'get_clients':
            $stmt = $con->prepare("SELECT DISTINCT u.utilisateur_id, u.nom_prenom, u.matricule, u.telephone, u.email, u.role, 
                                  (SELECT COUNT(*) FROM commandes WHERE utilisateur_id = u.utilisateur_id AND boutique_id = ?) as total_commandes, 
                                  (SELECT COALESCE(SUM(montant_commande),0) FROM commandes WHERE utilisateur_id = u.utilisateur_id AND boutique_id = ?) as total_depense 
                                  FROM commandes c 
                                  JOIN utilisateurs u ON c.utilisateur_id = u.utilisateur_id 
                                  WHERE c.boutique_id = ? 
                                  ORDER BY u.nom_prenom");
            $stmt->execute([$boutique_id, $boutique_id, $boutique_id]);
            $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'clients' => $clients]);
            break;

        // Prestations
        case 'get_prestations':
            $stmt = $con->prepare("SELECT a.article_id, a.titre, a.prix, a.description, 
                                  COUNT(c.numero_commande) as nombre_ventes, 
                                  COALESCE(SUM(c.montant_commande),0) as chiffre_affaires 
                                  FROM articles a 
                                  LEFT JOIN commandes c ON a.article_id = c.article_id AND c.boutique_id = ? 
                                  WHERE a.utilisateur_id = ? AND a.etat = 'Actif' 
                                  GROUP BY a.article_id");
            $stmt->execute([$boutique_id, $boutique_id]);
            $prestations = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'prestations' => $prestations]);
            break;

        // Créer commande
        case 'commander':
            $matricule = trim($_POST['matricule'] ?? '');
            $article_id = $_POST['article_id'] ?? '';
            $quantite = (int)($_POST['quantite'] ?? 1);
            $prix_manuel = (float)($_POST['prix_manuel'] ?? 0);

            if (!preg_match('/^\d{6}$/', $matricule)) {
                echo json_encode(['success' => false, 'error' => 'Matricule invalide (6 chiffres requis)']);
                break;
            }
            
            if (empty($article_id)) {
                echo json_encode(['success' => false, 'error' => 'Sélectionnez une prestation']);
                break;
            }

            // Trouver le client
            $stmt = $con->prepare("SELECT u.*, c.* FROM utilisateurs u LEFT JOIN cartes c ON u.utilisateur_id = c.utilisateur_id WHERE (u.matricule = ? OR c.numero_carte = ?) AND u.etat = 'Actif'");
            $stmt->execute([$matricule, $matricule]);
            $client = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$client) {
                echo json_encode(['success' => false, 'error' => 'Client non trouvé']);
                break;
            }

            // Vérifier la carte si elle existe
            if ($client['numero_carte'] && $client['etat_carte'] !== 'Actif') {
                echo json_encode(['success' => false, 'error' => 'Carte inactive - Confisquer et appeler Rouah']);
                break;
            }

            // Vérifier l'article
            $stmt = $con->prepare("SELECT prix, titre FROM articles WHERE article_id = ? AND utilisateur_id = ?");
            $stmt->execute([$article_id, $boutique_id]);
            $article = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$article) {
                echo json_encode(['success' => false, 'error' => 'Article non trouvé']);
                break;
            }

            $prix_final = $prix_manuel > 0 ? $prix_manuel : $article['prix'];
            $total = $prix_final * $quantite;
            $numero = 'CMD-' . date('YmdHis') . rand(10, 99);

            $stmt = $con->prepare("INSERT INTO commandes (numero_commande, article_id, boutique_id, utilisateur_id, prix_vente, quantite_commande, montant_commande, date_commande, heure_commande, etat_commande) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE(), CURTIME(), 'Validée')");
            $stmt->execute([$numero, $article_id, $boutique_id, $client['utilisateur_id'], $prix_final, $quantite, $total]);

            // Audit
            $audit = $con->prepare("INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) 
                                   VALUES (?, ?, 'Vente comptoir', ?, NOW(), 'Succès')");
            $audit->execute([$_SESSION['utilisateur_id'], 'Commande validée', "N° $numero | $total FCFA"]);

            $_SESSION['temp_client'] = $client;

            echo json_encode(['success' => true, 'message' => "Commande validée ! N° $numero", 'numero' => $numero]);
            break;

        // Stop client
        case 'stop_client':
            unset($_SESSION['temp_client']);
            echo json_encode(['success' => true, 'message' => 'Session client arrêtée']);
            break;

        // Déconnexion
        case 'deconnexion':
            $ref = $_SESSION['matricule'] ?? $_SESSION['utilisateur_id'];
            try {
                $con->prepare("UPDATE visiteurs SET etat_connexion = 'Hors ligne', date_deconnexion = CURDATE(), heure_deconnexion = CURTIME() WHERE reference = ? AND etat_connexion = 'En ligne' ORDER BY id DESC LIMIT 1")->execute([$ref]);
            } catch (Exception $e) {
                // Ignorer les erreurs de déconnexion
            }
            session_destroy();
            echo json_encode(['success' => true, 'message' => 'Déconnecté']);
            break;

        // Action par défaut (si aucune action spécifiée)
        default:
            // Si on est connecté mais pas d'action, retourner le profil
            if (isset($_SESSION['utilisateur_id'])) {
                $user = [
                    'utilisateur_id' => $_SESSION['utilisateur_id'],
                    'nom_prenom' => $_SESSION['nom_prenom'],
                    'email' => $_SESSION['email'],
                    'telephone' => $_SESSION['telephone'],
                    'matricule' => $_SESSION['matricule'],
                    'role' => $_SESSION['role'],
                    'photo' => $_SESSION['photo'],
                    'type' => $_SESSION['type'],
                    'etat' => $_SESSION['etat'],
                    'solde' => $_SESSION['solde'],
                    'date_saisie' => $_SESSION['date_saisie']
                ];
                echo json_encode(['success' => true, 'user' => $user]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Action inconnue ou non autorisée']);
            }
    }
} catch (Exception $e) {
    error_log("API Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Erreur serveur: ' . $e->getMessage()]);
}

ob_end_flush();