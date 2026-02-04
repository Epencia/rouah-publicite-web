<?php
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
                    
                    // Redirection selon le rôle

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

    $boutique_id = $_SESSION['utilisateur_id'] ?? null;
    $message = $error = '';

    // Si pas connecté → on met $boutique_id à null pour éviter les erreurs
if (!$isLoggedIn) {
    $boutique_id = null;
}

    // Récupérer les informations de l'utilisateur connecté
    $current_user = null;
    if (isset($_SESSION['utilisateur_id'])) {
        $stmt = $con->prepare("SELECT * FROM utilisateurs WHERE utilisateur_id = ?");
        $stmt->execute([$_SESSION['utilisateur_id']]);
        $current_user = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Fonction d'audit
    function audit($con, $action, $details = '') {
        $stmt = $con->prepare("INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, 'Vente comptoir', ?, NOW(), 'Succès')");
        $stmt->execute([$_SESSION['utilisateur_id'], $action, $details]);
    }

    // Chargement des articles
    if (isset($_SESSION['utilisateur_id'])) {
    $stmt = $con->prepare("SELECT article_id, titre, prix FROM articles WHERE utilisateur_id=? and etat = 'Actif' ORDER BY titre");
    $stmt->execute([$_SESSION['utilisateur_id']]);
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // === TOUTES LES ACTIONS POST ===
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        // Vérification matricule + article
        if (isset($_POST['action']) && $_POST['action'] === 'verifier') {
            $matricule = trim($_POST['matricule'] ?? '');
            $article_id = $_POST['article_id'] ?? '';
            $quantite = (int)($_POST['quantite'] ?? 1);
            $prix = (float)($_POST['prix_manuel'] ?? 0);
            $numero_modif = $_POST['numero_modif'] ?? null;

            if (!preg_match('/^\d{6}$/', $matricule)) {
                $error = "Le matricule doit contenir exactement 6 chiffres.";
            } elseif (empty($article_id)) {
                $error = "Veuillez sélectionner une prestation.";
            } else {
                $stmt = $con->prepare("SELECT u.utilisateur_id, u.nom_prenom, u.matricule, u.telephone, u.email, u.photo, u.type,c.* FROM cartes c,utilisateurs u WHERE u.utilisateur_id=c.utilisateur_id AND c.numero_carte = ?");
                $stmt->execute([$matricule]);
                $client = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$client) {
                    $error = "Client non trouvé.";
                } else {
                    // verifier l'etat de la carte
                    if($client['etat_carte']=='Actif'){ 
                    $stmt = $con->prepare("SELECT titre, prix FROM articles WHERE article_id = ?");
                    $stmt->execute([$article_id]);
                    $article = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$article) {
                        $error = "Article introuvable.";
                    } else {
                        $prix_final = $prix > 0 ? $prix : $article['prix'];
                        $_SESSION['temp_vente'] = [
                            'client' => $client,
                            'article' => $article,
                            'article_id' => $article_id,
                            'quantite' => $quantite,
                            'prix_personnalise' => $prix_final,
                            'numero_commande_modif' => $numero_modif
                        ];
                        audit($con, "Préparation " . ($numero_modif ? "modification" : "vente"), "Matricule: $matricule");
                    }
                  }else{
                      $error = "Carte invalide. Veuillez la confisquer et avertir Rouah au +225 0709107849 (Appel, SMS et WhatsApp).";
                  }
                }
            }
        }

        // Valider la commande
        if (isset($_POST['action']) && $_POST['action'] === 'valider_commande') {
            if (!isset($_SESSION['temp_vente'])) {
                $error = "Session perdue.";
            } else {
                $t = $_SESSION['temp_vente'];
                $prix_unitaire = $t['prix_personnalise'] ?? $t['article']['prix'];
                $total = $prix_unitaire * $t['quantite'];

                if (!empty($t['numero_commande_modif'])) {
                    $numero = $t['numero_commande_modif'];
                    $sql = "UPDATE commandes SET article_id = ?, utilisateur_id = ?, prix_vente = ?, quantite_commande = ?, montant_commande = ?
                            WHERE numero_commande = ? AND boutique_id = ? AND etat_commande IN ('En attente', 'En cours')";
                    $stmt = $con->prepare($sql);
                    $stmt->execute([$t['article_id'], $t['client']['utilisateur_id'], $prix_unitaire, $t['quantite'], $total, $numero, $boutique_id]);
                    $message = "Commande modifiée avec succès ! N° $numero";
                    audit($con, "Commande modifiée", "N° $numero | Total: $total FCFA");
                } else {
                    $numero = 'CMD-' . date('YmdHis') . rand(10, 99);
                    $sql = "INSERT INTO commandes (numero_commande, article_id, boutique_id, utilisateur_id, prix_vente, quantite_commande, montant_commande, date_commande, heure_commande, delai_validation, etat_commande)
                            VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE(), CURTIME(), DATE_ADD(NOW(), INTERVAL 7 DAY), 'En attente')";
                    $stmt = $con->prepare($sql);
                    $stmt->execute([$numero, $t['article_id'], $boutique_id, $t['client']['utilisateur_id'], $prix_unitaire, $t['quantite'], $total]);
                    $message = "Commande validée ! N° $numero";
                    audit($con, "Commande validée", "N° $numero | Total: $total FCFA");
                }
                unset($_SESSION['temp_vente']);
            }
        }

        // Annuler
        if (isset($_POST['annuler'])) {
            audit($con, "Annulation", "Vente/modification annulée");
            unset($_SESSION['temp_vente']);
        }

        // Supprimer commande
        if (isset($_POST['supprimer_commande'])) {
            $num = $_POST['numero_commande'];
            $stmt = $con->prepare("DELETE FROM commandes WHERE numero_commande = ? AND boutique_id = ? AND etat_commande IN ('En attente', 'En cours')");
            if ($stmt->execute([$num, $boutique_id]) && $stmt->rowCount()) {
                $message = "Commande supprimée.";
                audit($con, "Commande supprimée", "N° $num");
            }
        }

        // Charger en modification
        if (isset($_POST['modifier_commande'])) {
            $num = $_POST['numero_commande'];
            $stmt = $con->prepare("SELECT c.*, a.titre, a.prix AS prix_article, u.* FROM commandes c
                                   LEFT JOIN articles a ON c.article_id = a.article_id
                                   LEFT JOIN utilisateurs u ON c.utilisateur_id = u.utilisateur_id
                                   WHERE c.numero_commande = ? AND c.boutique_id = ? AND c.etat_commande IN ('En attente', 'En cours')");
            $stmt->execute([$num, $boutique_id]);
            $cmd = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($cmd) {
                $_SESSION['temp_vente'] = [
                    'client' => [
                        'utilisateur_id' => $cmd['utilisateur_id'],
                        'nom_prenom' => $cmd['nom_prenom'],
                        'matricule' => $cmd['matricule'] ?? '',
                        'photo' => $cmd['photo'] ?? null,
                        'type' => $cmd['type'] ?? null
                    ],
                    'article' => ['titre' => $cmd['titre'], 'prix' => $cmd['prix_article']],
                    'article_id' => $cmd['article_id'],
                    'quantite' => $cmd['quantite_commande'],
                    'prix_personnalise' => $cmd['prix_vente'],
                    'numero_commande_modif' => $num
                ];
                audit($con, "Modification ouverte", "Commande N° $num");
            }
        }

        // Pagination
        if (isset($_POST['page'])) {
            $_SESSION['comptoir_page'] = max(1, (int)$_POST['page']);
        }
    }

    // === GESTION DES REQUÊTES AJAX ===
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['ajax'])) {
        $action = $_POST['action'] ?? '';
        
        switch($action) {
            case 'charger_commandes':
            chargerCommandesData($con, $boutique_id);
            break;
            case 'charger_graphiques':
            chargerGraphiquesData($con, $boutique_id);
            break;
            case 'charger_clients':
            chargerClientsData($con, $boutique_id);
            break;

            case 'charger_prestations':
            chargerPrestationsData($con, $boutique_id);
            break;
            case 'charger_prestation':
            chargerPrestationData($con, $boutique_id);
            break;
            case 'ajouter_prestation':
            ajouterPrestation($con, $boutique_id);
            break;
            case 'modifier_prestation':
            modifierPrestation($con, $boutique_id);
            break;
            case 'supprimer_prestation':
            supprimerPrestation($con, $boutique_id);
            break;

        }
        exit;
    }

    // Fonction pour charger les commandes
    function chargerCommandesData($con, $boutique_id) {
        $periode = $_POST['periode'] ?? 'today';
        $statut = $_POST['statut'] ?? 'all';
        
        $sql = "SELECT c.*, a.titre, u.nom_prenom 
                FROM commandes c
                LEFT JOIN articles a ON c.article_id = a.article_id
                LEFT JOIN utilisateurs u ON c.utilisateur_id = u.utilisateur_id
                WHERE c.boutique_id = ?";
        
        $params = [$boutique_id];
        
        // Filtre par période
        switch($periode) {
            case 'today':
                $sql .= " AND c.date_commande = CURDATE()";
                break;
            case 'week':
                $sql .= " AND c.date_commande >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
                break;
            case 'month':
                $sql .= " AND c.date_commande >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
                break;
            case 'year':
                $sql .= " AND YEAR(c.date_commande) = YEAR(CURDATE())";
                break;
        }
        
        // Filtre par statut
        if ($statut !== 'all') {
            $sql .= " AND c.etat_commande = ?";
            $params[] = $statut;
        }
        
        $sql .= " ORDER BY c.date_commande DESC, c.heure_commande DESC";
        
        $stmt = $con->prepare($sql);
        $stmt->execute($params);
        $commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'commandes' => $commandes
        ]);
    }

    // Fonction pour charger les graphiques
    function chargerGraphiquesData($con, $boutique_id) {
        $current_year = date('Y');
        
        // Évolution mensuelle des commandes
        $evolution = array_fill(0, 12, 0);
        $sql_evolution = "SELECT MONTH(date_commande) as mois, COUNT(*) as nb 
                          FROM commandes 
                          WHERE boutique_id = ? AND YEAR(date_commande) = ? 
                          GROUP BY MONTH(date_commande)";
        $stmt = $con->prepare($sql_evolution);
        $stmt->execute([$boutique_id, $current_year]);
        $result_evolution = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($result_evolution as $row) {
            $evolution[$row['mois'] - 1] = (int)$row['nb'];
        }
        
        // Répartition par prestation
        $sql_repartition = "SELECT a.titre, COUNT(*) as nb 
                            FROM commandes c
                            JOIN articles a ON c.article_id = a.article_id
                            WHERE c.boutique_id = ? 
                            GROUP BY a.titre 
                            ORDER BY nb DESC 
                            LIMIT 6";
        $stmt = $con->prepare($sql_repartition);
        $stmt->execute([$boutique_id]);
        $result_repartition = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $labels = [];
        $values = [];
        foreach ($result_repartition as $row) {
            $labels[] = $row['titre'];
            $values[] = (int)$row['nb'];
        }
        
        // Statistiques globales
        $stats = [
            'total_commandes' => 0,
            'chiffre_affaires' => 0,
            'clients_uniques' => 0,
            'prestations' => 0
        ];
        
        // Total commandes
        $sql_total = "SELECT COUNT(*) as total FROM commandes WHERE boutique_id = ?";
        $stmt = $con->prepare($sql_total);
        $stmt->execute([$boutique_id]);
        $stats['total_commandes'] = (int)$stmt->fetchColumn();
        
        // Chiffre d'affaires
        $sql_ca = "SELECT SUM(montant_commande) as ca FROM commandes WHERE boutique_id = ?";
        $stmt = $con->prepare($sql_ca);
        $stmt->execute([$boutique_id]);
        $stats['chiffre_affaires'] = (float)($stmt->fetchColumn() ?? 0);
        
        // Clients uniques
        $sql_clients = "SELECT COUNT(DISTINCT utilisateur_id) as clients FROM commandes WHERE boutique_id = ?";
        $stmt = $con->prepare($sql_clients);
        $stmt->execute([$boutique_id]);
        $stats['clients_uniques'] = (int)$stmt->fetchColumn();
        
        // Nombre de prestations
        $sql_prestations = "SELECT COUNT(*) as prestations FROM articles WHERE utilisateur_id = ? and etat = 'Actif'";
        $stmt = $con->prepare($sql_prestations);
        $stmt->execute([$boutique_id]);
        $stats['prestations'] = (int)$stmt->fetchColumn();
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'evolution' => $evolution,
            'repartition' => [
                'labels' => $labels,
                'values' => $values
            ],
            'stats' => $stats
        ]);
    }

    // Fonction pour charger les clients
    function chargerClientsData($con, $boutique_id) {
    try {
        $recherche = trim($_POST['recherche'] ?? '');
        $tri = $_POST['tri'] ?? 'nom';

        // On prend tous les utilisateurs ayant un matricule à 6 chiffres = clients
        $sql = "SELECT u.utilisateur_id, u.nom_prenom, u.matricule, u.telephone, u.email, u.photo,
                   COUNT(c.numero_commande) as nb_commandes,
                   MAX(c.date_commande) as derniere_commande
            FROM utilisateurs u
            JOIN commandes c ON u.utilisateur_id = c.utilisateur_id
            WHERE c.boutique_id = ?";

        $params = [$boutique_id];

        // Recherche
        if ($recherche !== '') {
            $sql .= " AND (u.nom_prenom LIKE ? OR u.matricule LIKE ? OR u.telephone LIKE ? OR u.email LIKE ?)";
            $like = "%$recherche%";
            $params = array_merge($params, [$like, $like, $like, $like]);
        }

        // Tri
        switch ($tri) {
            case 'commandes':
                $sql .= " ORDER BY nb_commandes DESC, u.nom_prenom ASC";
                break;
            case 'recent':
                $sql .= " ORDER BY stats.derniere_commande DESC NULLS LAST, u.nom_prenom ASC";
                break;
            default:
                $sql .= " ORDER BY u.nom_prenom ASC";
        }

        $stmt = $con->prepare($sql);
        $stmt->execute($params);
        $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Formatage photo pour affichage direct en base64
        foreach ($clients as &$client) {
            if (!empty($client['photo'])) {
                $client['photo'] = base64_encode($client['photo']);
            } else {
                $client['photo'] = null;
            }
        }
        unset($client);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'clients' => $clients
        ], JSON_UNESCAPED_UNICODE);

    } catch (Exception $e) {
        // En cas d'erreur, on renvoie un JSON valide pour que JS ne plante pas
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'error' => 'Erreur serveur: ' . $e->getMessage()
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'error' => 'Erreur base de données: ' . $e->getMessage()
        ]);
    }
    exit;
     }


    // Fonctions PHP pour gérer les prestations
    function chargerPrestationsData($con, $boutique_id) {
        try {
            $recherche = trim($_POST['recherche'] ?? '');
            $statut = ($_POST['statut'] ?? 'Actif') ?: 'Actif';

            $sql = "SELECT * FROM articles WHERE utilisateur_id = ?";
            $params = [$boutique_id];

            
                $sql .= " AND etat = ?";
                $params[] = $statut;
          
            if ($recherche !== '') {
                $sql .= " AND (titre LIKE ? OR description LIKE ?)";
                $like = "%$recherche%";
                $params = array_merge($params, [$like, $like]);
            }

            $sql .= " ORDER BY titre ASC";

            $stmt = $con->prepare($sql);
            $stmt->execute($params);
            $prestations = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Formatage des photos pour l'affichage
            foreach ($prestations as &$prestation) {
                if (!empty($prestation['photo'])) {
                    $prestation['photo'] = base64_encode($prestation['photo']);
                }
            }
            unset($prestation);

            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'prestations' => $prestations
            ], JSON_UNESCAPED_UNICODE);

        } catch (Exception $e) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'error' => 'Erreur serveur: ' . $e->getMessage()
            ]);
        }
    }

    function chargerPrestationData($con, $boutique_id) {
        try {
            $article_id = $_POST['article_id'] ?? '';
            
            $stmt = $con->prepare("SELECT * FROM articles WHERE article_id = ? AND utilisateur_id = ?");
            $stmt->execute([$article_id, $boutique_id]);
            $prestation = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($prestation) {
                if (!empty($prestation['photo'])) {
                    $prestation['photo'] = base64_encode($prestation['photo']);
                }
                
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => true,
                    'prestation' => $prestation
                ], JSON_UNESCAPED_UNICODE);
            } else {
                throw new Exception("Prestation non trouvée");
            }

        } catch (Exception $e) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'error' => 'Erreur: ' . $e->getMessage()
            ]);
        }
    }

    function ajouterPrestation($con, $boutique_id) {
        try {
            $titre = trim($_POST['titre'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $prix = $_POST['prix'] ?? 0;
            $quantite = $_POST['quantite'] ?? null;
            $youtube_url = trim($_POST['youtube_url'] ?? '');
            $etat = $_POST['etat'] ?? 'Actif';

            if (empty($titre) || empty($prix)) {
                throw new Exception("Le titre et le prix sont obligatoires");
            }

            // Gestion de l'upload de photo
            $photo = null;
            $type_photo = null;
            
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $photo = file_get_contents($_FILES['photo']['tmp_name']);
                $type_photo = $_FILES['photo']['type'];
            }

            $article_id = 'ART-' . date('YmdHis') . rand(100, 999);
            
            $sql = "INSERT INTO articles (article_id, titre, description, prix, devise, quantite, youtube_url, photo, type_photo, utilisateur_id, etat) 
                    VALUES (?, ?, ?, ?, 'FCFA', ?, ?, ?, ?, ?, ?)";
            
            $stmt = $con->prepare($sql);
            $stmt->execute([$article_id, $titre, $description, $prix, $quantite, $youtube_url, $photo, $type_photo, $boutique_id, $etat]);

            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'message' => 'Prestation ajoutée avec succès'
            ], JSON_UNESCAPED_UNICODE);

        } catch (Exception $e) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'error' => 'Erreur: ' . $e->getMessage()
            ]);
        }
    }

    function modifierPrestation($con, $boutique_id) {
        try {
            $article_id = $_POST['article_id'] ?? '';
            $titre = trim($_POST['titre'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $prix = $_POST['prix'] ?? 0;
            $quantite = $_POST['quantite'] ?? null;
            $youtube_url = trim($_POST['youtube_url'] ?? '');
            $etat = $_POST['etat'] ?? 'Actif';

            if (empty($article_id) || empty($titre) || empty($prix)) {
                throw new Exception("Données manquantes");
            }

            // Vérifier que la prestation appartient bien à l'utilisateur
            $stmt = $con->prepare("SELECT article_id FROM articles WHERE article_id = ? AND utilisateur_id = ?");
            $stmt->execute([$article_id, $boutique_id]);
            
            if (!$stmt->fetch()) {
                throw new Exception("Prestation non trouvée");
            }

            // Gestion de l'upload de photo
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $photo = file_get_contents($_FILES['photo']['tmp_name']);
                $type_photo = $_FILES['photo']['type'];
                
                $sql = "UPDATE articles SET titre = ?, description = ?, prix = ?, quantite = ?, youtube_url = ?, photo = ?, type_photo = ?, etat = ? 
                        WHERE article_id = ? AND utilisateur_id = ?";
                $stmt = $con->prepare($sql);
                $stmt->execute([$titre, $description, $prix, $quantite, $youtube_url, $photo, $type_photo, $etat, $article_id, $boutique_id]);
            } else {
                $sql = "UPDATE articles SET titre = ?, description = ?, prix = ?, quantite = ?, youtube_url = ?, etat = ? 
                        WHERE article_id = ? AND utilisateur_id = ?";
                $stmt = $con->prepare($sql);
                $stmt->execute([$titre, $description, $prix, $quantite, $youtube_url, $etat, $article_id, $boutique_id]);
            }

            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'message' => 'Prestation modifiée avec succès'
            ], JSON_UNESCAPED_UNICODE);

        } catch (Exception $e) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'error' => 'Erreur: ' . $e->getMessage()
            ]);
        }
    }

    function supprimerPrestation($con, $boutique_id) {
        try {
            $article_id = $_POST['article_id'] ?? '';

            if (empty($article_id)) {
                throw new Exception("ID prestation manquant");
            }

            $stmt = $con->prepare("DELETE FROM articles WHERE article_id = ? AND utilisateur_id = ?");
            $stmt->execute([$article_id, $boutique_id]);

            if ($stmt->rowCount() > 0) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => true,
                    'message' => 'Prestation supprimée avec succès'
                ], JSON_UNESCAPED_UNICODE);
            } else {
                throw new Exception("Prestation non trouvée ou déjà supprimée");
            }

        } catch (Exception $e) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'error' => 'Erreur: ' . $e->getMessage()
            ]);
        }
    }

    $page = $_SESSION['comptoir_page'] ?? 1;
    $page = max(1, (int)$page);
    $current_client_id = $_SESSION['temp_vente']['client']['utilisateur_id'] ?? null;

    // Pagination des commandes
    $limit = 5;
    $offset = ($page - 1) * $limit;
    $sql_count = "SELECT COUNT(*) FROM commandes WHERE boutique_id = ?";
    $sql_list = "SELECT c.*, a.titre, u.nom_prenom FROM commandes c
                 LEFT JOIN articles a ON c.article_id = a.article_id
                 LEFT JOIN utilisateurs u ON c.utilisateur_id = u.utilisateur_id
                 WHERE c.boutique_id = ?";
    $params_count = [$boutique_id];
    $params_list = [$boutique_id];

    if ($current_client_id) {
        $sql_count .= " AND utilisateur_id = ?";
        $sql_list .= " AND c.utilisateur_id = ?";
        $params_count[] = $params_list[] = $current_client_id;
    }

    $total_stmt = $con->prepare($sql_count);
    $total_stmt->execute($params_count);
    $total_records = $total_stmt->fetchColumn();
    $total_pages = ceil($total_records / $limit);

    $sql_list .= " ORDER BY c.date_commande DESC, c.heure_commande DESC LIMIT $limit OFFSET $offset";
    $stmt = $con->prepare($sql_list);
    $stmt->execute($params_list);
    $commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);


// === GESTION DE LA DÉCONNEXION ===
if (isset($_POST['deconnexion'])) {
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
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | Console <?php echo $isLoggedIn ? '' : ' - Connexion'; ?></title>
    <?php include 'config/content.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700&family=Roboto+Mono:wght@400;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
    <style>
        :root {
            --primary: #00eaff;
            --danger: #e60000;
            --warning: #ffae00;
            --success: #00ff4c;
            --bg-dark: #0a0a0a;
            --bg-darker: #050505;
            --bg-card: #111;
            --text: #f0f6fc;
            --green:#39ff14;
             --red:#ff2d55; --cyan:#00f5ff; --purple:#9d4edd; --orange:#ff9f1c;
             --bg:#0d1117; --panel:#161b22; --border:#30363d;
        }

        body {
            background: var(--bg-dark);
            color: var(--text);
            font-family: 'Consolas', 'Courier New', monospace;
            overflow-x: hidden;
            position: relative;
        }

        body::before {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                repeating-linear-gradient(
                    0deg,
                    rgba(0, 234, 255, 0.03) 0px,
                    rgba(0, 234, 255, 0.03) 1px,
                    transparent 1px,
                    transparent 2px
                );
            pointer-events: none;
            z-index: 1000;
        }

.header { text-align:center; padding:30px 20px; border-bottom:1px solid var(--border); position:relative; }
.header::before { content:""; position:absolute; top:0; left:0; right:0; height:3px; background: linear-gradient(90deg, transparent, var(--green), transparent); }
h1 { font-family:'Orbitron',sans-serif; font-size:2.4em; color:var(--green); text-shadow:0 0 10px rgba(57,255,20,0.5); letter-spacing:3px; }
.subtitle { color:var(--cyan); margin-top:8px; font-size:0.9em; opacity:0.8; }
.modal-title { color: var(--cyan); font-size: 1.2em; font-weight: bold; }

        @keyframes scanline {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        .screen-box {
            background: var(--bg-card);
            border: 1px solid var(--primary);
            padding: 20px;
            margin-bottom: 20px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 0 10px rgba(0, 234, 255, 0.2);
            transition: all 0.3s ease;
        }

        .screen-box:hover {
            box-shadow: 0 0 15px rgba(0, 234, 255, 0.4);
        }

        .alert-box {
            background: rgba(255, 0, 0, 0.1);
            border: 1px solid var(--danger);
            padding: 10px;
            margin-top: 10px;
            color: #ff4a4a;
            position: relative;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .alert-box:hover {
            background: rgba(255, 0, 0, 0.2);
            box-shadow: 0 0 10px rgba(255, 0, 0, 0.3);
        }

        .alert-box::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: var(--danger);
        }

        .table-dark th, .table-dark td {
            border-color: var(--primary) !important;
        }

        .status-indicator {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 5px;
        }

        .status-active {
            background-color: var(--success);
            box-shadow: 0 0 5px var(--success);
        }

        .status-warning {
            background-color: var(--warning);
            box-shadow: 0 0 5px var(--warning);
        }

        .status-danger {
            background-color: var(--danger);
            box-shadow: 0 0 5px var(--danger);
        }

        .btn-ctu {
            background: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
            padding: 8px 15px;
            height: 50px;
            transition: all 0.3s ease;
        }

        .btn-ctu:hover {
            background: rgba(0, 234, 255, 0.1);
            box-shadow: 0 0 10px rgba(0, 234, 255, 0.5);
        }

        .btn-success-ctu {
            background: transparent;
            border: 1px solid var(--success);
            color: var(--success);
            height: 50px;
        }

        .btn-success-ctu:hover {
            background: rgba(0, 255, 76, 0.1);
            box-shadow: 0 0 10px rgba(0, 255, 76, 0.5);
        }

        .btn-danger-ctu {
            background: transparent;
            border: 1px solid var(--danger);
            color: var(--danger);
            height: 50px;
        }

        .btn-danger-ctu2 {
            background: transparent;
            border: 1px solid var(--danger);
            color: var(--danger);
        }

        .btn-danger-ctu:hover {
            background: rgba(230, 0, 0, 0.1);
            box-shadow: 0 0 10px rgba(230, 0, 0, 0.5);
        }

        .btn-warning-ctu {
            background: transparent;
            border: 1px solid var(--warning);
            color: var(--warning);
        }

        .btn-warning-ctu:hover {
            background: rgba(255, 174, 0, 0.1);
            box-shadow: 0 0 10px rgba(255, 174, 0, 0.5);
        }

        .btn-info-ctu {
            background: transparent;
            border: 1px solid var(--cyan);
            color: var(--cyan);
        }

        .btn-info-ctu:hover {
            background: rgba(0, 245, 255, 0.1);
            box-shadow: 0 0 10px rgba(0, 245, 255, 0.5);
        }

        .form-control-ctu {
            background: var(--bg-darker);
            border: 1px solid var(--primary);
            color: var(--text);
            padding: 12px 15px;
            font-family: 'Consolas', monospace;
        }

        .form-control-ctu:focus {
            outline: none;
            box-shadow: 0 0 10px rgba(0, 234, 255, 0.5);
            background: var(--bg-darker);
            color: var(--text);
            border-color: var(--primary);
        }

        .matricule-input {
            font-size: 2rem;
            letter-spacing: 12px;
            text-align: center;
            font-weight: bold;
            background: rgba(0, 234, 255, 0.1) !important;
            height: 50px;
        }

        .prix-input {
            background: rgba(0, 255, 76, 0.1) !important;
            font-weight: bold;
            color: var(--success) !important;
            text-align: center;
            font-size: 1.4rem;
            height: 50px;
        }

        .total-price {
            font-size: 3rem;
            font-weight: 800;
            color: var(--success);
            text-shadow: 0 0 10px rgba(0, 255, 76, 0.5);
            height: 50px;
        }

        .client-photo {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border: 6px solid var(--bg-card);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.4);
            border-radius: 50%;
            border: 2px solid var(--primary);
        }

        .user-photo {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid var(--primary);
            margin: 0 auto 15px;
            display: block;
        }

        .scan-line {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--success);
            box-shadow: 0 0 10px var(--success);
            animation: scan 6s linear infinite;
            z-index: 1000;
        }

        @keyframes scan {
            0% { transform: translateY(-100%); }
            100% { transform: translateY(200vh); }
        }

        .badge-ctu {
            border-radius: 6px;
            font-weight: bold;
            font-family: 'Consolas', monospace;
            border: 1px solid;
        }

        .modal-ctu {
            background: rgba(5, 5, 5, 0.95);
            z-index: 1060 !important;
        }

        .modal-ctu .modal-content {
            background: var(--bg-card);
            border: 1px solid var(--primary);
            color: var(--text);
            box-shadow: 0 0 20px rgba(0, 234, 255, 0.3);
        }

        .modal-ctu .modal-header {
            border-bottom: 1px solid var(--primary);
            background: var(--bg-darker);
        }

        .modal-ctu .modal-footer {
            border-top: 1px solid var(--primary);
            background: var(--bg-darker);
        }

        .scanner-border {
            border: 4px solid var(--success);
            border-radius: 12px;
            box-shadow: 0 0 20px rgba(0, 255, 76, 0.6);
        }

        .glitch-text {
            position: relative;
            display: inline-block;
        }

        .glitch-text::before,
        .glitch-text::after {
            content: attr(data-text);
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
        }

        .glitch-text::before {
            left: 2px;
            text-shadow: -2px 0 #ff00c1;
            clip: rect(44px, 450px, 56px, 0);
            animation: glitch-anim 5s infinite linear alternate-reverse;
        }

        .glitch-text::after {
            left: -2px;
            text-shadow: -2px 0 #00fff9;
            clip: rect(44px, 450px, 56px, 0);
            animation: glitch-anim2 5s infinite linear alternate-reverse;
        }

        .stats-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 15px;
}

.stat-item {
    border: 1px solid var(--primary);
    transition: all 0.3s ease;
}

.stat-item:hover {
    box-shadow: 0 0 10px rgba(0, 234, 255, 0.3);
    transform: translateY(-2px);
}

.stat-label {
    font-size: 0.9em;
    margin-bottom: 5px;
}

.stat-value {
    text-shadow: 0 0 5px currentColor;
}

/* Responsive pour les tableaux */
@media (max-width: 768px) {
    .table-responsive {
        font-size: 0.8rem;
    }
    
    .modal-xl {
        margin: 10px;
    }
}

/* Style pour les spinners */
.spinner-border.text-primary {
    border-color: var(--primary) transparent var(--primary) transparent;
}

        @keyframes glitch-anim {
            0% { clip: rect(31px, 9999px, 94px, 0); }
            4.166666667% { clip: rect(90px, 9999px, 33px, 0); }
            8.333333333% { clip: rect(17px, 9999px, 62px, 0); }
            12.5% { clip: rect(52px, 9999px, 65px, 0); }
            16.666666667% { clip: rect(85px, 9999px, 15px, 0); }
            20.833333333% { clip: rect(78px, 9999px, 39px, 0); }
            25% { clip: rect(42px, 9999px, 39px, 0); }
            29.166666667% { clip: rect(84px, 9999px, 15px, 0); }
            33.333333333% { clip: rect(7px, 9999px, 32px, 0); }
            37.5% { clip: rect(34px, 9999px, 56px, 0); }
            41.666666667% { clip: rect(62px, 9999px, 39px, 0); }
            45.833333333% { clip: rect(87px, 9999px, 25px, 0); }
            50% { clip: rect(23px, 9999px, 85px, 0); }
            54.166666667% { clip: rect(5px, 9999px, 52px, 0); }
            58.333333333% { clip: rect(84px, 9999px, 27px, 0); }
            62.5% { clip: rect(43px, 9999px, 12px, 0); }
            66.666666667% { clip: rect(33px, 9999px, 73px, 0); }
            70.833333333% { clip: rect(47px, 9999px, 82px, 0); }
            75% { clip: rect(18px, 9999px, 100px, 0); }
            79.166666667% { clip: rect(19px, 9999px, 15px, 0); }
            83.333333333% { clip: rect(73px, 9999px, 10px, 0); }
            87.5% { clip: rect(62px, 9999px, 34px, 0); }
            91.666666667% { clip: rect(75px, 9999px, 67px, 0); }
            95.833333333% { clip: rect(27px, 9999px, 87px, 0); }
            100% { clip: rect(84px, 9999px, 47px, 0); }
        }

        .system-time {
            background: var(--bg-card);
            border: 1px solid var(--primary);
            padding: 10px 15px;
            font-size: 18px;
            z-index: 1050;
            box-shadow: 0 0 10px rgba(0, 234, 255, 0.3);
        }

        

         /* Uniformisation des hauteurs */
        .input-group-ctu {
            height: 55px;
        }

        .input-group-ctu .form-control,
        .input-group-ctu .btn {
            height: 100%;
        }

        #video {
            width: 100%;
            height: 300px;
            object-fit: cover;
            display: block;
        }

        .control-panel {
            background: var(--bg-card);
            border: 1px solid var(--primary);
            padding: 15px;
            margin-top: 20px;
            border-radius: 8px;
        }

        .control-panel h5 {
            color: var(--cyan);
            border-bottom: 1px solid var(--primary);
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        .control-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .control-buttons .btn {
            flex: 1;
            min-width: 120px;
        }

        .user-info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 15px;
        }

        .user-info-item {
            background: var(--bg-darker);
            border: 1px solid var(--primary);
            border-radius: 8px;
            padding: 15px;
        }

        .user-info-label {
            font-size: 0.9em;
            color: var(--cyan);
            margin-bottom: 5px;
        }

        .user-info-value {
            font-size: 1.1em;
            font-weight: bold;
            color: var(--text);
        }

        /* CORRECTIONS POUR LES MODALS */
        .modal-backdrop {
            z-index: 1050 !important;
            background-color: rgba(0, 0, 0, 0.8) !important;
        }

        .modal-ctu.show {
            display: block !important;
            opacity: 1 !important;
        }

        .modal-ctu .modal-dialog {
            transform: translate(0, 0) !important;
        }

        .modal-ctu.fade .modal-dialog {
            transition: transform 0.3s ease-out;
            transform: translate(0, -50px);
        }

        .modal-ctu.show .modal-dialog {
            transform: translate(0, 0);
        }

        .graph-container {
            width: 100%;
            height: 200px;
            background: linear-gradient(45deg, #0a0a0a, #1a1a1a);
            border: 1px solid var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-size: 14px;
            position: relative;
        }

        .chart-container {
            background: var(--bg-card);
            border: 1px solid var(--primary);
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }

        .chart-container h5 {
            color: var(--warning);
            margin-bottom: 15px;
            text-align: center;
        }

        .chart-container canvas {
            max-height: 250px;
        }

        /* Styles pour le modal de connexion */
        .login-modal {
            background: rgba(5, 5, 5, 0.98);
            z-index: 9999;
        }

        .login-modal .modal-content {
            background: var(--bg-card);
            border: 2px solid var(--primary);
            box-shadow: 0 0 30px rgba(0, 234, 255, 0.5);
            color: var(--text);
        }

        .login-modal .modal-header {
            border-bottom: 1px solid var(--primary);
            background: var(--bg-darker);
        }

        .login-modal .modal-body {
            padding: 2rem;
        }

        .login-logo {
            text-align: center;
            margin-bottom: 2rem;
        }

        .login-logo h2 {
            color: var(--green);
            font-family: 'Orbitron', sans-serif;
            text-shadow: 0 0 10px rgba(57, 255, 20, 0.5);
        }

        .form-control-login {
            background: var(--bg-darker);
            border: 1px solid var(--primary);
            color: var(--text);
            padding: 12px 15px;
            margin-bottom: 1rem;
            font-family: 'Consolas', monospace;
        }

        .form-control-login:focus {
            outline: none;
            box-shadow: 0 0 10px rgba(0, 234, 255, 0.5);
            background: var(--bg-darker);
            color: var(--text);
            border-color: var(--primary);
        }

        .form-control-login::placeholder {
            color:#bfbfbf;
            opacity: 1;
        }

        .btn-login {
            background: transparent;
            border: 1px solid var(--success);
            color: var(--success);
            padding: 12px;
            width: 100%;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }

        .btn-login:hover {
            background: rgba(0, 255, 76, 0.1);
            box-shadow: 0 0 15px rgba(0, 255, 76, 0.5);
        }

        .login-error {
            background: rgba(255, 0, 0, 0.1);
            border: 1px solid var(--danger);
            padding: 10px;
            margin-bottom: 1rem;
            color: #ff4a4a;
            border-radius: 4px;
        }

        #footext {
            color:#666;
            opacity: 0.1;
        }


        .footer { text-align:center; padding:40px 20px; color:#666; font-size:0.8em; border-top:1px solid var(--border); margin-top:60px; }


        @media (max-width: 768px) {
            .matricule-input {
                font-size: 1.5rem;
                letter-spacing: 8px;
            }
            
            .total-price {
                font-size: 2rem;
            }
            
            .client-photo {
                width: 80px;
                height: 80px;
            }

            .user-info-grid {
                grid-template-columns: 1fr;
            }

            .control-buttons .btn {
                flex: 0 0 calc(50% - 10px);
                min-width: auto;
            }
        }
    </style>
</head>
<body>

<div class="scan-line"></div>

<!-- Modal de connexion -->
<?php if (!$isLoggedIn): ?>
<div class="modal fade login-modal show" id="loginModal" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="false" style="display: block;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="loginModalLabel">
                    <i class="fas fa-user-shield"></i> ACCÈS SÉCURISÉ
                </h5>
            </div>
            <div class="modal-body">
                <div class="login-logo">
                    <h2>ROUAH CONSOLE</h2>
                    <p class="text-cyan">Système de cybersécurité</p>
                </div>

                <?php if (isset($errors['general'])): ?>
                    <div class="login-error">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $errors['general']; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" id="loginForm">
                    <div class="mb-3">
                        <label class="form-label">IDENTIFIANT</label>
                        <input type="text" name="login" class="form-control form-control-login" 
                               value="<?php echo htmlspecialchars($login); ?>" 
                               placeholder="Votre identifiant" required autofocus>
                        <?php if (isset($errors['login'])): ?>
                            <small class="text-danger"><?php echo $errors['login']; ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">MOT DE PASSE</label>
                        <input type="password" name="mdp" class="form-control form-control-login" 
                               placeholder="Votre mot de passe" required>
                        <?php if (isset($errors['mdp'])): ?>
                            <small class="text-danger"><?php echo $errors['mdp']; ?></small>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-login">
                        <i class="fas fa-sign-in-alt"></i> SE CONNECTER
                    </button>
                </form>

                <div class="text-center mt-3">
                    <small style="color:#666; opacity:0.7;">Système Sécurisé</small>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal-backdrop fade show"></div>
<?php endif; ?>

<!-- Contenu principal (affiché seulement si connecté) -->
<?php if ($isLoggedIn): ?>

<div class="header">
    <h1>ROUAH CONSOLE</h1>
    <div class="subtitle">Système de cybersécurité <div id="system-time">--:--:--</div></div>
</div>

<div class="container mt-4">
   
    <?php if ($message): ?>
        <div class="alert-box">
            <i class="fas fa-check-circle"></i> <strong>SUCCÈS:</strong> <?= $message ?>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert-box">
            <i class="fas fa-exclamation-triangle"></i> <strong>ERREUR:</strong> <?= $error ?>
        </div>
    <?php endif; ?>

    <!-- Le reste du contenu de l'application... -->
    <!-- === FORMULAIRE ACTIF (nouvelle vente ou modification) === -->
    <?php if (isset($_SESSION['temp_vente'])):
        $t = $_SESSION['temp_vente'];
        $total = ($t['prix_personnalise'] ?? $t['article']['prix']) * $t['quantite'];
        $photo = !empty($t['client']['photo']) ? 'data:image/jpeg;base64,' . base64_encode($t['client']['photo']) : 'https://via.placeholder.com/120?text=Photo';
        $is_modif = !empty($t['numero_commande_modif']);
    ?>
        <div class="screen-box" style="border-color: <?= $is_modif ? 'var(--warning)' : 'var(--success)' ?>;">
            <div class="text-center mb-4" style="color: <?= $is_modif ? 'var(--warning)' : 'var(--success)' ?>;">
                <h4>
                    <i class="fas fa-<?= $is_modif ? 'edit' : 'shopping-cart' ?>"></i>
                    <?= $is_modif ? "MODIFICATION COMMANDE N° " . $t['numero_commande_modif'] : "NOUVELLE TRANSACTION EN COURS" ?>
                </h4>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="verifier">
                <?php if ($is_modif): ?>
                    <input type="hidden" name="numero_modif" value="<?= $t['numero_commande_modif'] ?>">
                <?php endif; ?>

                <div class="row g-3 align-items-end mb-4">
                    <div class="col-lg-3">
                        <label class="form-label fw-bold text-primary">NUMÉRO CARTE</label>
                        <div class="input-group">
                            <input type="text" name="matricule" id="matricule_input" class="form-control form-control-ctu matricule-input"
                                   value="<?= htmlspecialchars($t['client']['matricule'] ?? '') ?>" maxlength="6" inputmode="numeric" required>
                            <button type="button" class="btn btn-ctu" data-bs-toggle="modal" data-bs-target="#qrModal">
                                <i class="fas fa-qrcode fs-4"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <label class="form-label fw-bold text-primary">PRESTATIONS</label>
                        <select name="article_id" id="article_select" class="form-control form-control-ctu" style="border-radius: 6px;height: 50px;" required onchange="updatePrix()">
                            <option value="">-- Sélectionner une prestation --</option>
                            <?php foreach ($articles as $art): ?>
                                <option value="<?= $art['article_id'] ?>" data-prix="<?= $art['prix'] ?>"
                                    <?= ($t['article_id'] ?? '') == $art['article_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($art['titre']) ?> — <?= number_format($art['prix']) ?> FCFA
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-2">
                        <label class="form-label fw-bold text-primary">PRIX UNITAIRE</label>
                        <input type="number" name="prix_manuel" id="prix_manuel" class="form-control form-control-ctu text-center prix-input"
                               value="<?= $t['prix_personnalise'] ?? $t['article']['prix'] ?>" min="0" step="100">
                    </div>
                    <div class="col-lg-1">
                        <label class="form-label fw-bold text-primary">QUANTITÉ</label>
                        <input type="number" name="quantite" class="form-control form-control-ctu text-center" value="<?= $t['quantite'] ?>" min="1" required>
                    </div>
                    <div class="col-lg-2">
                        <button type="submit" class="btn btn-ctu w-100">
                            <i class="fas fa-sync-alt"></i> Actualiser
                        </button>
                    </div>
                </div>
            </form>

            <div class="row text-center text-md-start align-items-center bg-dark p-4 rounded-3 mt-3">
                <div class="col-md-3 text-center">
                    <img src="<?= $photo ?>" alt="Client" class="client-photo">
                    <h5 class="mt-3 fw-bold text-success"><?= htmlspecialchars($t['client']['nom_prenom']) ?></h5>
                    <span class="badge badge-ctu" style="border-color: var(--primary); color: var(--primary);">
                        <span class="status-indicator status-active"></span> IDENTIFIÉ
                    </span>
                </div>
                <div class="col-md-5">
                    <h3 class="text-primary fw-bold"><?= htmlspecialchars($t['article']['titre']) ?></h3>
                    <h4 class="text-light"><?= $t['quantite'] ?> × <span class="text-success fw-bold"><?= number_format($t['prix_personnalise'] ?? $t['article']['prix']) ?> FCFA</span></h4>
                </div>
                <div class="col-md-4 text-md-end">
                    <h2 class="total-price"><?= number_format($total) ?> FCFA</h2>
                    <div class="mt-3">
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="valider_commande">
                            <button type="submit" class="btn btn-success-ctu btn-lg px-4">
                                <i class="fas fa-check"></i> <?= $is_modif ? 'Modifier' : 'Valider' ?>
                            </button>
                        </form>
                        <form method="POST" class="d-inline ms-2">
                            <button type="submit" name="annuler" class="btn btn-danger-ctu btn-lg">
                                <i class="fas fa-times"></i> Annuler
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Formulaire nouvelle vente -->
        <div class="screen-box">
            <div class="text-center mb-4 text-success">
                <h4><i class="fas fa-terminal"></i> TERMINAL DE VENTE COMPTOIR</h4>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="verifier">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-3">
                        <label class="form-label fw-bold text-primary">NUMÉRO CARTE</label>
                        <div class="input-group">
                            <input type="text" name="matricule" id="matricule_input" class="form-control form-control-ctu matricule-input" 
                                   maxlength="6" inputmode="numeric" required autofocus placeholder="000000">
                            <button type="button" class="btn btn-ctu" data-bs-toggle="modal" data-bs-target="#qrModal">
                                <i class="fas fa-qrcode fs-4"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <label class="form-label fw-bold text-primary">PRESTATIONS</label>
                        <select name="article_id" id="article_select" class="form-control form-control-ctu" style="border-radius: 6px;height: 50px;" required onchange="updatePrix()">
                            <option value="">-- Sélectionner une prestation --</option>
                            <?php foreach ($articles as $art): ?>
                                <option value="<?= $art['article_id'] ?>" data-prix="<?= $art['prix'] ?>">
                                    <?= htmlspecialchars($art['titre']) ?> — <?= number_format($art['prix']) ?> FCFA
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-2">
                        <label class="form-label fw-bold text-primary">PRIX UNITAIRE</label>
                        <input type="text" id="prix_unitaire" class="form-control form-control-ctu text-center prix-input" readonly placeholder="0 FCFA">
                    </div>
                    <div class="col-lg-1">
                        <label class="form-label fw-bold text-primary">QUANTITÉ</label>
                        <input type="number" name="quantite" min="1" value="1" class="form-control form-control-ctu text-center" required>
                    </div>
                    <div class="col-lg-2">
                        <button type="submit" class="btn btn-success-ctu w-100">
                            <i class="fas fa-search"></i> Vérifier
                        </button>
                    </div>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- Liste des commandes -->
    <div class="screen-box">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="text-primary mb-0">
                <i class="fas fa-list-ul"></i> COMMANDES <?= $current_client_id ? 'CLIENT ACTIF' : 'EN COURS' ?>
            </h4>
            <span class="badge badge-ctu" style="border-color: var(--primary); color: var(--primary);">
                <?= $total_records ?> COMMANDE(S)
            </span>
        </div>
        
        <div class="table-responsive">
            <table class="table table-dark table-hover mb-0">
                <thead>
                    <tr>
                        <th>N° COMMANDE</th>
                        <th>CLIENT</th>
                        <th>PRESTATION</th>
                        <th class="text-center">QUANTITÉ</th>
                        <th class="text-center">MONTANT</th>
                        <th>DATE/HEURE</th>
                        <th>STATUT</th>
                        <th class="text-center">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($commandes)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fas fa-inbox fa-2x d-block mb-2"></i>
                                AUCUNE COMMANDE EN COURS
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($commandes as $c): ?>
                            <tr>
                                <td><strong class="text-primary"><?= $c['numero_commande'] ?></strong></td>
                                <td><?= htmlspecialchars($c['nom_prenom'] ?? 'Inconnu') ?></td>
                                <td><?= htmlspecialchars($c['titre'] ?? 'Supprimé') ?></td>
                                <td class="text-center"><?= $c['quantite_commande'] ?></td>
                                <td class="text-center text-success fw-bold"><?= number_format($c['montant_commande']) ?> FCFA</td>
                                <td><?= date('d/m/Y H:i', strtotime($c['date_commande'].' '.$c['heure_commande'])) ?></td>
                                <td>
                                    <span class="badge badge-ctu" style="border-color: var(--warning); color: var(--warning);">
                                        <?= $c['etat_commande'] ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <?php if (in_array($c['etat_commande'], ['En attente', 'En cours'])): ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="modifier_commande" value="1">
                                            <input type="hidden" name="numero_commande" value="<?= $c['numero_commande'] ?>">
                                            <button type="submit" class="btn btn-warning-ctu btn-sm me-1" title="Modifier">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        </form>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Supprimer cette commande ?')">
                                            <input type="hidden" name="supprimer_commande" value="1">
                                            <input type="hidden" name="numero_commande" value="<?= $c['numero_commande'] ?>">
                                            <button type="submit" class="btn btn-danger-ctu2 btn-sm" title="Supprimer">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_pages > 1): ?>
        <div class="mt-3">
            <nav>
                <ul class="pagination justify-content-center mb-0">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="page" value="<?= $page-1 ?>">
                            <button type="submit" class="page-link btn-ctu">
                                <i class="fas fa-chevron-left"></i> Précédent
                            </button>
                        </form>
                    </li>
                    <?php for ($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
                        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="page" value="<?= $i ?>">
                                <button type="submit" class="page-link btn-ctu <?= $i == $page ? 'bg-primary text-dark' : '' ?>">
                                    <?= $i ?>
                                </button>
                            </form>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="page" value="<?= $page+1 ?>">
                            <button type="submit" class="page-link btn-ctu">
                                Suivant <i class="fas fa-chevron-right"></i>
                            </button>
                        </form>
                    </li>
                </ul>
            </nav>
        </div>
        <?php endif; ?>


        <!-- Panneau de contrôle amélioré -->
        <div class="control-panel mt-4">
            <h5 class="text-info mb-3">
                <i class="fas fa-cogs"></i> Panneau de Contrôle
            </h5>

            <div class="row g-3">

                <div class="col-6 col-md-3">
                    <button class="btn btn-ctu w-100 d-flex align-items-center justify-content-center gap-2" onclick="ouvrirModal('graphiqueModal')">
                        <i class="fas fa-chart-bar"></i> Graphiques
                    </button>
                </div>

                <div class="col-6 col-md-3">
                    <button class="btn btn-ctu w-100 d-flex align-items-center justify-content-center gap-2" onclick="ouvrirModal('clientModal')">
                        <i class="fas fa-user-friends"></i> Clients
                    </button>
                </div>

                <div class="col-6 col-md-3">
                    <button class="btn btn-ctu w-100 d-flex align-items-center justify-content-center gap-2" onclick="ouvrirModal('commandeModal')">
                        <i class="fas fa-shopping-cart"></i> Commandes
                    </button>
                </div>

                <div class="col-6 col-md-3">
                    <button class="btn btn-ctu w-100 d-flex align-items-center justify-content-center gap-2" onclick="ouvrirModal('prestationModal')">
                        <i class="fas fa-briefcase"></i> Prestations
                    </button>
                </div>

                <div class="col-6 col-md-3">
                    <button class="btn btn-ctu w-100 d-flex align-items-center justify-content-center gap-2" onclick="ouvrirModalAjoutPrestation()">
                        <i class="fas fa-briefcase"></i> Ajouter Prestation
                    </button>
                </div>

                <div class="col-6 col-md-3">
                    <button class="btn btn-ctu w-100 d-flex align-items-center justify-content-center gap-2" onclick="ouvrirModal('prestationModal')">
                        <i class="fas fa-user-shield"></i> Utilisateurs
                    </button>
                </div>



                <div class="col-6 col-md-3">
                    <button class="btn btn-ctu w-100 d-flex align-items-center justify-content-center gap-2" onclick="ouvrirModal('userModal')">
                        <i class="fas fa-user-secret"></i> Mon Profil
                    </button>
                </div>

                <div class="col-6 col-md-3">
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="deconnexion" value="1">
                        <button type="submit" class="btn btn-ctu w-100 d-flex align-items-center justify-content-center gap-2">
                            <i class="fas fa-lock"></i> Déconnexion
                        </button>
                    </form>
                </div>

            </div>
        </div>



    </div>
</div>

<!-- Modal QR Code amélioré avec bouton fermer -->
<div class="modal fade modal-ctu" id="qrModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-primary">
                    <i class="fas fa-qrcode"></i> SCANNER QR CODE CLIENT
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-4 bg-dark">
                <div class="scanner-container">
                    <div class="scanner-border">
                        <video id="video" playsinline></video>
                        <div class="scanner-overlay"></div>
                    </div>
                </div>
                <canvas id="canvas" style="display: none;"></canvas>
                <p class="text-light mt-3">
                    <i class="fas fa-info-circle"></i> Positionnez le QR Code dans le cadre
                </p>
                <div class="row mt-3">
                    <div class="col-6">
                        <button class="btn btn-ctu w-100" id="switchCamera">
                            <i class="fas fa-camera-rotate"></i> Changer caméra
                        </button>
                    </div>
                    <div class="col-6">
                        <button class="btn btn-danger-ctu w-100" data-bs-dismiss="modal">
                            <i class="fas fa-times"></i> Fermer
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Informations Utilisateur -->
<div class="modal fade modal-ctu" id="userModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-primary">
                    <i class="fas fa-user-shield"></i> INFORMATIONS AGENT
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <?php if ($current_user): 
                    $user_photo = !empty($current_user['photo']) ? 'data:image/jpeg;base64,' . base64_encode($current_user['photo']) : 'https://via.placeholder.com/100?text=Agent';
                ?>
                    <div class="text-center mb-4">
                        <img src="<?= $user_photo ?>" alt="Agent" class="user-photo">
                        <h3 class="text-success"><?= htmlspecialchars($current_user['nom_prenom']) ?></h3>
                        <span class="badge badge-ctu" style="border-color: var(--primary); color: var(--primary);">
                            <span class="status-indicator status-active"></span> EN SERVICE
                        </span>
                    </div>

                    <div class="user-info-grid">
                        <div class="user-info-item">
                            <div class="user-info-label">MATRICULE</div>
                            <div class="user-info-value"><?= htmlspecialchars($current_user['matricule']) ?></div>
                        </div>
                        <div class="user-info-item">
                            <div class="user-info-label">TÉLÉPHONE</div>
                            <div class="user-info-value"><?= htmlspecialchars($current_user['telephone'] ?? 'Non renseigné') ?></div>                        
                        </div>
                        <div class="user-info-item">
                            <div class="user-info-label">EMAIL</div>
                            <div class="user-info-value"><?= htmlspecialchars($current_user['email'] ?? 'Non renseigné') ?></div>
                        </div>
                        <div class="user-info-item">
                            <div class="user-info-label">ROLE</div>
                            <div class="user-info-value"><?= htmlspecialchars($current_user['role'] ?? 'Non renseigné') ?></div>
                        </div>
                    </div>

                    <div class="mt-4 p-3 bg-dark rounded-3">
                        <h6 class="text-warning mb-3"><i class="fas fa-chart-line"></i> STATISTIQUES SESSION</h6>
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="user-info-label">COMMANDES</div>
                                <div class="user-info-value"><?= $total_records ?></div>
                            </div>
                            <div class="col-4">
                                <div class="user-info-label">BOUTIQUE</div>
                                <div class="user-info-value">#<?= $boutique_id ?></div>
                            </div>
                            <div class="col-4">
                                <div class="user-info-label">STATUT</div>
                                <div class="user-info-value text-success"><?= htmlspecialchars($current_user['etat'] ?? 'Non renseigné') ?></div>
                            </div>
                        </div>
                    </div>

                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                        <h4 class="text-warning">AGENT NON IDENTIFIÉ</h4>
                        <p class="text-muted">Aucune information utilisateur disponible</p>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ctu" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Fermer
                </button>
                <button type="button" class="btn btn-success-ctu">
                    <i class="fas fa-sync-alt"></i> Actualiser
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Commandes -->
<div class="modal fade modal-ctu" id="commandeModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-primary">
                    <i class="fas fa-list-ul"></i> HISTORIQUE DES COMMANDES
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-primary">PÉRIODE</label>
                        <select id="periode_commande" class="form-control form-control-ctu">
                            <option value="today">Aujourd'hui</option>
                            <option value="week">Cette semaine</option>
                            <option value="month">Ce mois</option>
                            <option value="year">Cette année</option>
                            <option value="all">Toutes</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-primary">STATUT</label>
                        <select id="statut_commande" class="form-control form-control-ctu">
                            <option value="all">Tous les statuts</option>
                            <option value="En attente">En attente</option>
                            <option value="En cours">En cours</option>
                            <option value="Validée">Validée</option>
                            <option value="Rejetée">Rejetée</option>
                        </select>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-dark table-hover">
                        <thead>
                            <tr>
                                <th>N° COMMANDE</th>
                                <th>DATE</th>
                                <th>CLIENT</th>
                                <th>PRESTATION</th>
                                <th class="text-center">QUANTITÉ</th>
                                <th class="text-center">MONTANT</th>
                                <th>STATUT</th>
                            </tr>
                        </thead>
                        <tbody id="commandes-body">
                            <!-- Les données seront chargées via AJAX -->
                        </tbody>
                    </table>
                </div>
                
                <div class="text-center mt-3">
                    <div class="spinner-border text-primary" id="loading-commandes" style="display: none;"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ctu" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Fermer
                </button>
                <button type="button" class="btn btn-success-ctu" onclick="chargerCommandes()">
                    <i class="fas fa-sync-alt"></i> Actualiser
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Graphiques -->
<div class="modal fade modal-ctu" id="graphiqueModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-primary">
                    <i class="fas fa-chart-bar"></i> ANALYTIQUES ET STATISTIQUES
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row">
                    <div class="col-md-6">
                        <div class="chart-container">
                        <h6 class="text-warning mb-3"><i class="fas fa-chart-line"></i> ÉVOLUTION DES COMMANDES - <?= date('Y') ?></h6>
                        <canvas id="evolutionChart"></canvas>
                    </div>
                    </div>
                    <div class="col-md-6">
                        <div class="chart-container">
                        <h6 class="text-warning mb-3"><i class="fas fa-chart-pie"></i> RÉPARTITION PAR PRESTATION</h6>
                        <canvas id="polarChart"></canvas>
                       </div>
                    </div>
                </div>


                
                <div class="row mt-2">
                    
    <h6 class="text-warning"><i class="fas fa-chart-bar"></i> STATISTIQUES GLOBALES</h6>
    <div class="row g-1">
        <div class="col-6 col-md-3">
            <div class="stat-item bg-dark p-3 rounded-3 text-center">
                <div class="stat-label text-cyan">Commandes Total</div>
                <div class="stat-value text-success fs-3 fw-bold" id="total-commandes">0</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-item bg-dark p-3 rounded-3 text-center">
                <div class="stat-label text-cyan">Chiffre d'Affaires</div>
                <div class="stat-value text-success fs-3 fw-bold" id="total-ca">0 FCFA</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-item bg-dark p-3 rounded-3 text-center">
                <div class="stat-label text-cyan">Clients Uniques</div>
                <div class="stat-value text-success fs-3 fw-bold" id="total-clients">0</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-item bg-dark p-3 rounded-3 text-center">
                <div class="stat-label text-cyan">Prestations</div>
                <div class="stat-value text-success fs-3 fw-bold" id="total-prestations">0</div>
            </div>
        </div>
    </div>

                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ctu" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Fermer
                </button>
                <button type="button" class="btn btn-success-ctu" onclick="chargerGraphiques()">
                    <i class="fas fa-sync-alt"></i> Actualiser
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Clients -->
<div class="modal fade modal-ctu" id="clientModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-primary">
                    <i class="fas fa-users"></i> BASE CLIENTÈLE
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-primary">RECHERCHE</label>
                        <input type="text" id="recherche_client" class="form-control form-control-ctu" placeholder="Nom, téléphone, email...">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-primary">TRIER PAR</label>
                        <select id="tri_client" class="form-control form-control-ctu">
                            <option value="nom">Nom A-Z</option>
                            <option value="commandes">Nombre de commandes</option>
                            <option value="recent">Plus récent</option>
                        </select>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-dark table-hover">
                        <thead>
                            <tr>
                                <th>PHOTO</th>
                                <th>NOM & PRÉNOM</th>
                                <th>MATRICULE</th>
                                <th>TÉLÉPHONE</th>
                                <th>EMAIL</th>
                                <th class="text-center">COMMANDES</th>
                                <th class="text-center">DERNIÈRE COMMANDE</th>
                            </tr>
                        </thead>
                        <tbody id="clients-body">
                            <!-- Les données seront chargées via AJAX -->
                        </tbody>
                    </table>
                </div>
                
                <div class="text-center mt-3">
                    <div class="spinner-border text-primary" id="loading-clients" style="display: none;"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ctu" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Fermer
                </button>
                <button type="button" class="btn btn-success-ctu" onclick="chargerClients()">
                    <i class="fas fa-sync-alt"></i> Actualiser
                </button>
            </div>
        </div>
    </div>
</div>


<!-- Modal Prestations -->
<div class="modal fade modal-ctu" id="prestationModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-primary">
                    <i class="fas fa-cube"></i> GESTION DES PRESTATIONS
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-primary">RECHERCHE</label>
                        <input type="text" id="recherche_prestation" class="form-control form-control-ctu" placeholder="Nom, description...">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-primary">FILTRER PAR STATUT</label>
                        <select id="statut_prestation" class="form-control form-control-ctu">
                            <option value="Actif">Actif</option>
                            <option value="Inactif">Inactif</option>
                        </select>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-dark table-hover">
                        <thead>
                            <tr>
                                <th>PHOTO</th>
                                <th>NOM</th>
                                <th>DESCRIPTION</th>
                                <th class="text-center">PRIX</th>
                                <th class="text-center">QUANTITÉ</th>
                                <th class="text-center">VIDÉO</th>
                                <th class="text-center">STATUT</th>
                                <th class="text-center">ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody id="prestations-body">
                            <!-- Les données seront chargées via AJAX -->
                        </tbody>
                    </table>
                </div>
                
                <div class="text-center mt-3">
                    <div class="spinner-border text-primary" id="loading-prestations" style="display: none;"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ctu" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Fermer
                </button>
                <button type="button" class="btn btn-success-ctu" onclick="chargerPrestations()">
                    <i class="fas fa-sync-alt"></i> Actualiser
                </button>

            </div>
        </div>
    </div>
</div>

<!-- Modal Ajout/Modification Prestation -->
<div class="modal fade modal-ctu" id="ajoutPrestationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-primary" id="ajoutPrestationModalTitle">
                    <i class="fas fa-plus-circle"></i> NOUVELLE PRESTATION
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="form-prestation" enctype="multipart/form-data">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-primary">NOM DE LA PRESTATION *</label>
                            <input type="text" name="titre" class="form-control form-control-ctu" required 
                                   placeholder="Ex: Formation Web Design">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-primary">PRIX (FCFA) *</label>
                            <input type="number" name="prix" class="form-control form-control-ctu" required 
                                   min="0" step="100" placeholder="Ex: 50000">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold text-primary">DESCRIPTION</label>
                            <textarea name="description" class="form-control form-control-ctu" rows="3" 
                                      placeholder="Description détaillée de la prestation..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-primary">QUANTITÉ DISPONIBLE</label>
                            <input type="number" name="quantite" class="form-control form-control-ctu" 
                                   min="0" value="1" placeholder="Quantité en stock">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-primary">STATUT</label>
                            <select name="etat" class="form-control form-control-ctu">
                                <option value="Actif">Actif</option>
                                <option value="Inactif">Inactif</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold text-primary">LIEN YOUTUBE (OPTIONNEL)</label>
                            <input type="url" name="youtube_url" class="form-control form-control-ctu" 
                                   placeholder="https://www.youtube.com/watch?v=...">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold text-primary">PHOTO (OPTIONNELLE)</label>
                            <input type="file" name="photo" class="form-control form-control-ctu" 
                                   accept="image/*" id="photo-prestation">
                            <div class="mt-2 text-center">
                                <img id="preview-photo" src="" style="max-width: 200px; max-height: 150px; display: none;" 
                                     class="img-thumbnail mt-2" alt="Aperçu photo">
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="article_id" id="edit_article_id" value="">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ctu" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Annuler
                </button>
                <button type="button" class="btn btn-success-ctu" onclick="sauvegarderPrestation()">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<!-- Footer -->
<div class="footer">
    ROUAH CONSOLE • Système de cybersécurité
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Variables globales pour les graphiques
let evolutionChart = null;
let polarChart = null;

// === FONCTIONS PRINCIPALES POUR LES MODALS ===

// Fonction pour ouvrir les modals
function ouvrirModal(modalId) {
    console.log("Ouverture du modal:", modalId);
    const modalElement = document.getElementById(modalId);
    if (modalElement) {
        const modal = new bootstrap.Modal(modalElement);
        modal.show();
        
        // Charger les données selon le modal ouvert
        switch(modalId) {
            case 'commandeModal':
                setTimeout(() => chargerCommandes(), 300);
                break;
            case 'graphiqueModal':
                setTimeout(() => chargerGraphiques(), 300);
                break;
            case 'clientModal':
                setTimeout(() => chargerClients(), 300);
                break;
            case 'prestationModal':
                setTimeout(() => chargerPrestations(), 300);
                break;
        }
    } else {
        console.error("Modal non trouvé:", modalId);
    }
}

// === FONCTIONS DE CHARGEMENT DES DONNÉES ===

// Chargement des commandes
async function chargerCommandes() {
    const periode = document.getElementById('periode_commande').value;
    const statut = document.getElementById('statut_commande').value;
    const loading = document.getElementById('loading-commandes');
    const tbody = document.getElementById('commandes-body');
    
    try {
        if (loading) loading.style.display = 'block';
        if (tbody) tbody.innerHTML = '';

        const formData = new FormData();
        formData.append('action', 'charger_commandes');
        formData.append('periode', periode);
        formData.append('statut', statut);

        const response = await fetch('?ajax=1', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success && tbody) {
            let html = '';
            if (data.commandes.length > 0) {
                data.commandes.forEach(commande => {
                    html += `
                        <tr>
                            <td><strong class="text-primary">${commande.numero_commande}</strong></td>
                            <td>${commande.date_commande}</td>
                            <td>${commande.nom_prenom || 'Inconnu'}</td>
                            <td>${commande.titre || 'Supprimé'}</td>
                            <td class="text-center">${commande.quantite_commande}</td>
                            <td class="text-center text-success fw-bold">${parseInt(commande.montant_commande).toLocaleString()} FCFA</td>
                            <td>
                                <span class="badge badge-ctu" style="border-color: ${getStatusColor(commande.etat_commande)}; color: ${getStatusColor(commande.etat_commande)};">
                                    ${commande.etat_commande}
                                </span>
                            </td>
                        </tr>
                    `;
                });
            } else {
                html = '<tr><td colspan="7" class="text-center text-muted py-4">Aucune commande trouvée</td></tr>';
            }
            tbody.innerHTML = html;
        } else {
            throw new Error(data.message || 'Erreur de chargement');
        }
    } catch (error) {
        console.error('Erreur:', error);
        if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-4">Erreur de chargement des commandes</td></tr>';
    } finally {
        if (loading) loading.style.display = 'none';
    }
}

// Chargement des graphiques
async function chargerGraphiques() {
    try {
        const formData = new FormData();
        formData.append('action', 'charger_graphiques');

        const response = await fetch('?ajax=1', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Mise à jour des statistiques
            if (document.getElementById('total-commandes')) {
                document.getElementById('total-commandes').textContent = data.stats.total_commandes.toLocaleString();
            }
            if (document.getElementById('total-ca')) {
                document.getElementById('total-ca').textContent = parseInt(data.stats.chiffre_affaires).toLocaleString() + ' FCFA';
            }
            if (document.getElementById('total-clients')) {
                document.getElementById('total-clients').textContent = data.stats.clients_uniques.toLocaleString();
            }
            if (document.getElementById('total-prestations')) {
                document.getElementById('total-prestations').textContent = data.stats.prestations.toLocaleString();
            }
            
            // Graphique d'évolution
            creerGraphiqueEvolution(data.evolution);
            
            // Graphique polaire
            creerGraphiquePolar(data.repartition);
        } else {
            throw new Error(data.message || 'Erreur de chargement');
        }
    } catch (error) {
        console.error('Erreur:', error);
    }
}

// Chargement des clients
async function chargerClients() {
    const recherche = document.getElementById('recherche_client')?.value || '';
    const tri = document.getElementById('tri_client')?.value || 'nom';
    const loading = document.getElementById('loading-clients');
    const tbody = document.getElementById('clients-body');
    
    try {
        if (loading) loading.style.display = 'block';
        if (tbody) tbody.innerHTML = '';

        const formData = new FormData();
        formData.append('action', 'charger_clients');
        formData.append('recherche', recherche);
        formData.append('tri', tri);

        const response = await fetch('?ajax=1', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();

        if (data.success && tbody) {
            let html = '';
            if (data.clients.length > 0) {
                data.clients.forEach(client => {
                    const photo = client.photo ? `data:${client.type};base64,${client.photo}` : 'https://rouah.net/assets/logo.png';
                    const derniereCommande = client.derniere_commande ? new Date(client.derniere_commande).toLocaleDateString('fr-FR') : 'Aucune';
                    html += `
                        <tr>
                            <td>
                                <img src="${photo}" alt="Client" style="width: 40px; height: 40px; border-radius: 50%; border: 1px solid var(--primary); object-fit: cover;">
                            </td>
                            <td>${client.nom_prenom}</td>
                            <td>${client.matricule}</td>
                            <td>${client.telephone || 'Non renseigné'}</td>
                            <td>${client.email || 'Non renseigné'}</td>
                            <td class="text-center">
                                <span class="badge badge-ctu" style="border-color: var(--success); color: var(--success);">
                                    ${client.nb_commandes}
                                </span>
                            </td>
                            <td class="text-center">${derniereCommande}</td>
                        </tr>
                    `;
                });
            } else {
                html = '<tr><td colspan="7" class="text-center text-muted py-4">Aucun client trouvé</td></tr>';
            }
            tbody.innerHTML = html;
        } else {
            throw new Error(data.message || 'Erreur de chargement');
        }
    } catch (error) {
        console.error('Erreur:', error);
        if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-4">Erreur de chargement des clients</td></tr>';
    } finally {
        if (loading) loading.style.display = 'none';
    }
}

// Fonction pour charger les prestations
async function chargerPrestations() {
    const recherche = document.getElementById('recherche_prestation')?.value || '';
    const statut = document.getElementById('statut_prestation')?.value || 'Actif';
    const loading = document.getElementById('loading-prestations');
    const tbody = document.getElementById('prestations-body');
    
    try {
        if (loading) loading.style.display = 'block';
        if (tbody) tbody.innerHTML = '';

        const formData = new FormData();
        formData.append('action', 'charger_prestations');
        formData.append('recherche', recherche);
        formData.append('statut', statut);

        const response = await fetch('?ajax=1', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();

        if (data.success && tbody) {
            let html = '';
            if (data.prestations.length > 0) {
                data.prestations.forEach(prestation => {
                    const photo = prestation.photo ? `data:${prestation.type_photo};base64,${prestation.photo}` : 'https://via.placeholder.com/60x60?text=No+Img';
                    const hasVideo = prestation.youtube_url ? '<i class="fas fa-video text-success"></i>' : '<i class="fas fa-video-slash text-muted"></i>';
                    const statutColor = prestation.etat === 'Actif' ? 'success' : 'danger';
                    
                    html += `
                        <tr>
                            <td>
                                <img src="${photo}" alt="${prestation.titre}" 
                                     style="width: 60px; height: 60px; object-fit: cover; border-radius: 6px; border: 1px solid var(--primary);"
                                     onerror="this.src='https://via.placeholder.com/60x60?text=No+Img'">
                            </td>
                            <td>
                                <strong class="text-primary">${prestation.titre}</strong>
                            </td>
                            <td>
                                <small class="text-muted">${prestation.description ? prestation.description.substring(0, 50) + '...' : 'Aucune description'}</small>
                            </td>
                            <td class="text-center text-success fw-bold">
                                ${parseInt(prestation.prix).toLocaleString()} FCFA
                            </td>
                            <td class="text-center">
                                <span class="badge badge-ctu" style="border-color: var(--cyan); color: var(--cyan);">
                                    ${prestation.quantite || '∞'}
                                </span>
                            </td>
                            <td class="text-center">
                                ${hasVideo}
                            </td>
                            <td class="text-center">
                                <span class="badge badge-ctu" style="border-color: var(--${statutColor}); color: var(--${statutColor});">
                                    ${prestation.etat}
                                </span>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-warning-ctu btn-sm me-1" 
                                        onclick="modifierPrestation('${prestation.article_id}')" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="button" class="btn btn-danger-ctu2 btn-sm" 
                                        onclick="supprimerPrestation('${prestation.article_id}', '${prestation.titre}')" title="Supprimer">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                });
            } else {
                html = '<tr><td colspan="8" class="text-center text-muted py-4">Aucune prestation trouvée</td></tr>';
            }
            tbody.innerHTML = html;
        } else {
            throw new Error(data.message || 'Erreur de chargement');
        }
    } catch (error) {
        console.error('Erreur:', error);
        if (tbody) tbody.innerHTML = '<tr><td colspan="8" class="text-center text-danger py-4">Erreur de chargement des prestations</td></tr>';
    } finally {
        if (loading) loading.style.display = 'none';
    }
}

// Fonction pour ouvrir le modal d'ajout
function ouvrirModalAjoutPrestation() {
    document.getElementById('ajoutPrestationModalTitle').innerHTML = '<i class="fas fa-plus-circle"></i> NOUVELLE PRESTATION';
    document.getElementById('form-prestation').reset();
    document.getElementById('edit_article_id').value = '';
    document.getElementById('preview-photo').style.display = 'none';
    
    const modal = new bootstrap.Modal(document.getElementById('ajoutPrestationModal'));
    modal.show();
}

// Fonction pour modifier une prestation
async function modifierPrestation(articleId) {
    try {
        const formData = new FormData();
        formData.append('action', 'charger_prestation');
        formData.append('article_id', articleId);

        const response = await fetch('?ajax=1', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();

        if (data.success) {
            const prestation = data.prestation;
            
            // Remplir le formulaire
            document.getElementById('ajoutPrestationModalTitle').innerHTML = '<i class="fas fa-edit"></i> MODIFIER PRESTATION';
            document.getElementById('edit_article_id').value = prestation.article_id;
            document.querySelector('input[name="titre"]').value = prestation.titre || '';
            document.querySelector('input[name="prix"]').value = prestation.prix || '';
            document.querySelector('textarea[name="description"]').value = prestation.description || '';
            document.querySelector('input[name="quantite"]').value = prestation.quantite || '';
            document.querySelector('select[name="etat"]').value = prestation.etat || 'Actif';
            document.querySelector('input[name="youtube_url"]').value = prestation.youtube_url || '';
            
            // Afficher la photo si elle existe
            const preview = document.getElementById('preview-photo');
            if (prestation.photo) {
                preview.src = `data:${prestation.type_photo};base64,${prestation.photo}`;
                preview.style.display = 'block';
            } else {
                preview.style.display = 'none';
            }
            
            const modal = new bootstrap.Modal(document.getElementById('ajoutPrestationModal'));
            modal.show();
        } else {
            throw new Error(data.message || 'Erreur de chargement');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur lors du chargement de la prestation');
    }
}

// Fonction pour sauvegarder une prestation
async function sauvegarderPrestation() {
    try {
        const form = document.getElementById('form-prestation');
        const formData = new FormData(form);
        
        const articleId = document.getElementById('edit_article_id').value;
        const action = articleId ? 'modifier_prestation' : 'ajouter_prestation';
        
        formData.append('action', action);
        if (articleId) {
            formData.append('article_id', articleId);
        }

        const response = await fetch('?ajax=1', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();

        if (data.success) {
            // Fermer le modal et recharger la liste
            const modal = bootstrap.Modal.getInstance(document.getElementById('ajoutPrestationModal'));
            modal.hide();
            
            chargerPrestations();
            
            // Afficher un message de succès
            alert(data.message || 'Prestation sauvegardée avec succès!');
        } else {
            throw new Error(data.message || 'Erreur de sauvegarde');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur lors de la sauvegarde: ' + error.message);
    }
}

// Fonction pour supprimer une prestation
function supprimerPrestation(articleId, titre) {
    if (confirm(`Êtes-vous sûr de vouloir supprimer la prestation "${titre}" ?`)) {
        const formData = new FormData();
        formData.append('action', 'supprimer_prestation');
        formData.append('article_id', articleId);

        fetch('?ajax=1', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                chargerPrestations();
                alert(data.message || 'Prestation supprimée avec succès!');
            } else {
                throw new Error(data.message || 'Erreur de suppression');
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            alert('Erreur lors de la suppression: ' + error.message);
        });
    }
}

// Aperçu de la photo avant upload
document.getElementById('photo-prestation')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    const preview = document.getElementById('preview-photo');
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        }
        reader.readAsDataURL(file);
    } else {
        preview.style.display = 'none';
    }
});

// === FONCTIONS DE CRÉATION DES GRAPHIQUES ===

function creerGraphiqueEvolution(data) {
    const ctx = document.getElementById('evolutionChart')?.getContext('2d');
    if (!ctx) return;
    
    if (evolutionChart) {
        evolutionChart.destroy();
    }
    
    evolutionChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun', 'Jul', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'],
            datasets: [{
                label: 'Nombre de commandes',
                data: data,
                borderColor: '#00eaff',
                backgroundColor: 'rgba(0, 234, 255, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#00eaff',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: {
                        color: '#f0f6fc',
                        font: {
                            size: 12,
                            family: "'Consolas', 'Courier New', monospace"
                        }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(5, 5, 5, 0.9)',
                    titleColor: '#00eaff',
                    bodyColor: '#f0f6fc',
                    borderColor: '#00eaff',
                    borderWidth: 1
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(255,255,255,0.1)'
                    },
                    ticks: {
                        color: '#f0f6fc',
                        font: {
                            family: "'Consolas', 'Courier New', monospace"
                        }
                    }
                },
                x: {
                    grid: {
                        color: 'rgba(255,255,255,0.1)'
                    },
                    ticks: {
                        color: '#f0f6fc',
                        font: {
                            family: "'Consolas', 'Courier New', monospace"
                        }
                    }
                }
            }
        }
    });
}

function creerGraphiquePolar(data) {
    const ctx = document.getElementById('polarChart')?.getContext('2d');
    if (!ctx) return;
    
    if (polarChart) {
        polarChart.destroy();
    }
    
    // Couleurs cyberpunk pour le graphique polaire
    const colors = [
        'rgba(0, 234, 255, 0.7)',   // Cyan
        'rgba(57, 255, 20, 0.7)',   // Vert
        'rgba(255, 45, 85, 0.7)',   // Rouge
        'rgba(157, 78, 221, 0.7)',  // Violet
        'rgba(255, 159, 28, 0.7)',  // Orange
        'rgba(0, 245, 255, 0.7)'    // Cyan clair
    ];
    
    polarChart = new Chart(ctx, {
        type: 'polarArea',
        data: {
            labels: data.labels,
            datasets: [{
                data: data.values,
                backgroundColor: colors,
                borderColor: colors.map(color => color.replace('0.7', '1')),
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        color: '#f0f6fc',
                        padding: 15,
                        font: {
                            size: 11,
                            family: "'Consolas', 'Courier New', monospace"
                        }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(5, 5, 5, 0.9)',
                    titleColor: '#00eaff',
                    bodyColor: '#f0f6fc',
                    borderColor: '#00eaff',
                    borderWidth: 1
                }
            },
            scales: {
                r: {
                    grid: {
                        color: 'rgba(255,255,255,0.1)'
                    },
                    ticks: {
                        color: '#f0f6fc',
                        backdropColor: 'transparent'
                    }
                }
            }
        }
    });
}

// === FONCTIONS UTILITAIRES ===

function getStatusColor(status) {
    switch(status) {
        case 'En attente': return 'var(--warning)';
        case 'En cours': return 'var(--cyan)';
        case 'Validée': return 'var(--success)';
        case 'Rejetée': return 'var(--danger)';
        default: return 'var(--primary)';
    }
}

// === GESTIONNAIRES D'ÉVÉNEMENTS ===

document.addEventListener('DOMContentLoaded', function() {
    console.log("Initialisation de l'interface Rouah Console...");

    // Recherche en temps réel pour les clients
    const rechercheClient = document.getElementById('recherche_client');
    if (rechercheClient) {
        let searchTimer;
        rechercheClient.addEventListener('input', function() {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                chargerClients();
            }, 500);
        });
    }

    // Changement de tri pour les clients
    const triClient = document.getElementById('tri_client');
    if (triClient) {
        triClient.addEventListener('change', function() {
            chargerClients();
        });
    }

    // Changement de filtre pour les commandes
    const periodeCommande = document.getElementById('periode_commande');
    if (periodeCommande) {
        periodeCommande.addEventListener('change', function() {
            chargerCommandes();
        });
    }

    const statutCommande = document.getElementById('statut_commande');
    if (statutCommande) {
        statutCommande.addEventListener('change', function() {
            chargerCommandes();
        });
    }

    // Initialisation des écouteurs pour les modals existants
    const modals = ['commandeModal', 'graphiqueModal', 'clientModal', 'userModal', 'prestationModal'];
    modals.forEach(modalId => {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.addEventListener('show.bs.modal', function() {
                console.log(`Modal ${modalId} ouvert`);
            });
        }
    });
});

// === FONCTIONS EXISTANTES ===

// Mise à jour de l'heure système
function updateSystemTime() {
    const now = new Date();
    const timeString = now.toLocaleTimeString('fr-FR', {hour12: false});
    const systemTime = document.getElementById('system-time');
    if (systemTime) {
        systemTime.textContent = timeString;
    }
}
setInterval(updateSystemTime, 1000);
updateSystemTime();

// Mise à jour automatique du prix
function updatePrix() {
    const select = document.getElementById('article_select');
    const prixManuel = document.getElementById('prix_manuel');
    const prixReadonly = document.getElementById('prix_unitaire');

    if (select && select.selectedIndex > 0) {
        const prix = select.options[select.selectedIndex].dataset.prix;

        if (prixManuel) {
            if (!prixManuel.value || prixManuel.value == prixManuel.dataset.default) {
                prixManuel.value = prix;
                prixManuel.dataset.default = prix;
            }
        }
        if (prixReadonly) {
            prixReadonly.value = Number(prix).toLocaleString() + ' FCFA';
        }
    }
}

// Scanner QR Code
let stream = null;
const video = document.getElementById('video');
const canvas = document.getElementById('canvas');
if (canvas) {
    var ctx = canvas.getContext('2d');
}

const qrModal = document.getElementById('qrModal');
if (qrModal) {
    qrModal.addEventListener('shown.bs.modal', () => {
        if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
            navigator.mediaDevices.getUserMedia({ video: { facingMode: "environment" } })
                .then(s => {
                    stream = s;
                    if (video) {
                        video.srcObject = stream;
                        video.play();
                        requestAnimationFrame(tick);
                    }
                })
                .catch(err => {
                    console.error('Erreur caméra:', err);
                });
        }
    });

    qrModal.addEventListener('hidden.bs.modal', () => {
        if (stream) {
            stream.getTracks().forEach(track => track.stop());
            stream = null;
        }
        if (video) {
            video.srcObject = null;
        }
    });
}

function tick() {
    if (video && video.readyState === video.HAVE_ENOUGH_DATA && canvas && ctx) {
        canvas.height = video.videoHeight;
        canvas.width = video.videoWidth;
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
        const code = jsQR(imageData.data, imageData.width, imageData.height);
        if (code) {
            const matricule = code.data.match(/\d{6}$/);
            if (matricule) {
                const matriculeInput = document.getElementById('matricule_input');
                if (matriculeInput) {
                    matriculeInput.value = matricule[0];
                }
                const modal = bootstrap.Modal.getInstance(document.getElementById('qrModal'));
                if (modal) {
                    const closeButton = document.querySelector('#qrModal .btn-close') 
                                     || document.querySelector('#qrModal button[data-bs-dismiss="modal"]')
                                     || document.querySelector('#qrModal .btn-danger-ctu');
                    if (closeButton) {
                        closeButton.click();
                    } else {
                        bootstrap.Modal.getInstance(document.getElementById('qrModal'))?.hide();
                    }
                }
            }
        }
    }
    if (qrModal && qrModal.classList.contains('show')) {
        requestAnimationFrame(tick);
    }
}

// Effet de scintillement aléatoire
function randomFlicker() {
    const elements = document.querySelectorAll('.screen-box, .alert-box');
    if (elements.length > 0) {
        const randomElement = elements[Math.floor(Math.random() * elements.length)];
        randomElement.style.opacity = '0.7';
        setTimeout(() => {
            randomElement.style.opacity = '1';
        }, 100);
    }
}
setInterval(randomFlicker, 5000);

// Au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    updatePrix();
    const prixManuel = document.getElementById('prix_manuel');
    if (prixManuel && !prixManuel.dataset.default) {
        prixManuel.dataset.default = prixManuel.value;
    }
});
</script>
</body>
</html>