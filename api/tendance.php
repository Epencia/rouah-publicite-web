<?php
// Configuration des en-têtes
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Configuration du fuseau horaire
date_default_timezone_set('UTC');

// Inclusion de la connexion à la base de données
require '../database/database.php';

// Vérification de la connexion
if (!$con) {
    die(json_encode(['success' => false, 'message' => 'Erreur de connexion à la base de données']));
}

// Fonction pour exécuter les requêtes et gérer les erreurs
function executeQuery($con, $query, $params = []) {
    try {
        $stmt = $con->prepare($query);
        
        if (!empty($params)) {
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return ['error' => $e->getMessage()];
    }
}

// 1. MultiBar du produit le plus vendu et moins vendu par mois
function getMonthlyBestWorstProducts($con) {
    $currentYear = date('Y');
    
    $query = "
        SELECT 
            MONTH(c.date_commande) as mois,
            MONTHNAME(c.date_commande) as nom_mois,
            a.article_id,
            a.titre as produit,
            SUM(CAST(c.quantite_commande AS DECIMAL)) as quantite_vendue
        FROM commandes c
        INNER JOIN articles a ON c.article_id = a.article_id
        WHERE YEAR(c.date_commande) = :year
            AND c.etat_commande = 'Validée'
        GROUP BY MONTH(c.date_commande), a.article_id
        ORDER BY mois, quantite_vendue DESC
    ";
    
    $results = executeQuery($con, $query, [':year' => $currentYear]);
    
    if (isset($results['error'])) {
        return $results;
    }
    
    // Structure pour stocker meilleur et pire par mois
    $monthlyData = [];
    for ($i = 1; $i <= 12; $i++) {
        $monthlyData[$i] = [
            'mois' => $i,
            'nom_mois' => date('F', mktime(0, 0, 0, $i, 1)),
            'meilleur' => null,
            'pire' => null
        ];
    }
    
    // Group by month
    $groupedByMonth = [];
    foreach ($results as $row) {
        $month = $row['mois'];
        $groupedByMonth[$month][] = $row;
    }
    
    // Pour chaque mois, prendre le meilleur et le pire
    foreach ($groupedByMonth as $month => $products) {
        if (count($products) > 0) {
            // Meilleur produit (premier dans le tableau trié)
            $monthlyData[$month]['meilleur'] = [
                'produit' => $products[0]['produit'],
                'quantite' => floatval($products[0]['quantite_vendue']),
                'article_id' => $products[0]['article_id']
            ];
            
            // Pire produit (dernier dans le tableau trié)
            $lastIndex = count($products) - 1;
            $monthlyData[$month]['pire'] = [
                'produit' => $products[$lastIndex]['produit'],
                'quantite' => floatval($products[$lastIndex]['quantite_vendue']),
                'article_id' => $products[$lastIndex]['article_id']
            ];
        }
    }
    
    return array_values($monthlyData);
}

// 2. Top 10 des produits les plus vendus de l'année
function getTop10BestSellingProducts($con) {
    $currentYear = date('Y');
    
    $query = "
        SELECT 
            a.article_id,
            a.titre as produit,
            a.prix,
            a.devise,
            SUM(CAST(c.quantite_commande AS DECIMAL)) as quantite_totale,
            SUM(CAST(c.montant_commande AS DECIMAL)) as chiffre_affaires
        FROM commandes c
        INNER JOIN articles a ON c.article_id = a.article_id
        WHERE YEAR(c.date_commande) = :year
            AND c.etat_commande = 'Validée'
        GROUP BY a.article_id
        ORDER BY quantite_totale DESC
        LIMIT 10
    ";
    
    $results = executeQuery($con, $query, [':year' => $currentYear]);
    
    if (isset($results['error'])) {
        return $results;
    }
    
    // Formatage des résultats
    $formattedResults = [];
    foreach ($results as $item) {
        $formattedResults[] = [
            'id' => $item['article_id'],
            'produit' => $item['produit'],
            'quantite' => floatval($item['quantite_totale']),
            'chiffre_affaires' => floatval($item['chiffre_affaires']),
            'prix' => floatval($item['prix']),
            'devise' => $item['devise'] ?: 'FCFA'
        ];
    }
    
    return $formattedResults;
}

// 3. Top 10 des produits les moins chers
function getTop10CheapestProducts($con) {
    $query = "
        SELECT 
            article_id,
            titre as produit,
            prix,
            devise,
            statut,
            (SELECT COUNT(*) FROM commandes WHERE article_id = a.article_id AND etat_commande = 'Validée') as ventes
        FROM articles a
        WHERE prix > 0 
        ORDER BY CAST(prix AS DECIMAL) ASC
        LIMIT 10
    ";
    
    $results = executeQuery($con, $query);
    
    if (isset($results['error'])) {
        return $results;
    }
    
    // Formatage des résultats
    $formattedResults = [];
    foreach ($results as $item) {
        $formattedResults[] = [
            'id' => $item['article_id'],
            'produit' => $item['produit'],
            'prix' => floatval($item['prix']),
            'devise' => $item['devise'] ?: 'FCFA',
            'ventes' => intval($item['ventes']),
            'statut' => $item['statut']
        ];
    }
    
    return $formattedResults;
}

// Traitement de la requête
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'monthly_best_worst':
            $data = getMonthlyBestWorstProducts($con);
            if (isset($data['error'])) {
                echo json_encode([
                    'success' => false,
                    'message' => $data['error']
                ]);
            } else {
                echo json_encode([
                    'success' => true,
                    'data' => $data,
                    'type' => 'monthly_best_worst',
                    'current_year' => date('Y')
                ]);
            }
            break;
            
        case 'top10_best_selling':
            $data = getTop10BestSellingProducts($con);
            if (isset($data['error'])) {
                echo json_encode([
                    'success' => false,
                    'message' => $data['error']
                ]);
            } else {
                echo json_encode([
                    'success' => true,
                    'data' => $data,
                    'type' => 'top10_best_selling',
                    'current_year' => date('Y')
                ]);
            }
            break;
            
        case 'top10_cheapest':
            $data = getTop10CheapestProducts($con);
            if (isset($data['error'])) {
                echo json_encode([
                    'success' => false,
                    'message' => $data['error']
                ]);
            } else {
                echo json_encode([
                    'success' => true,
                    'data' => $data,
                    'type' => 'top10_cheapest'
                ]);
            }
            break;
            
        case 'all_dashboard_data':
            $monthlyData = getMonthlyBestWorstProducts($con);
            $top10Best = getTop10BestSellingProducts($con);
            $top10Cheapest = getTop10CheapestProducts($con);
            
            // Vérifier les erreurs
            $hasError = false;
            $errorMessage = '';
            
            if (isset($monthlyData['error'])) {
                $hasError = true;
                $errorMessage .= "Erreur monthly_best_worst: " . $monthlyData['error'] . " ";
            }
            if (isset($top10Best['error'])) {
                $hasError = true;
                $errorMessage .= "Erreur top10_best_selling: " . $top10Best['error'] . " ";
            }
            if (isset($top10Cheapest['error'])) {
                $hasError = true;
                $errorMessage .= "Erreur top10_cheapest: " . $top10Cheapest['error'];
            }
            
            if ($hasError) {
                echo json_encode([
                    'success' => false,
                    'message' => $errorMessage
                ]);
            } else {
                echo json_encode([
                    'success' => true,
                    'data' => [
                        'monthly_best_worst' => $monthlyData,
                        'top10_best_selling' => $top10Best,
                        'top10_cheapest' => $top10Cheapest
                    ],
                    'current_year' => date('Y')
                ]);
            }
            break;
            
        default:
            echo json_encode([
                'success' => false,
                'message' => 'Action non spécifiée. Actions disponibles: monthly_best_worst, top10_best_selling, top10_cheapest, all_dashboard_data'
            ]);
            break;
    }
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'Méthode non autorisée. Utilisez GET.'
    ]);
}

// Fermer la connexion si nécessaire
$con = null;
?>