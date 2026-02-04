<?php
// Configuration de la base de données
require 'database/database.php';

// Simulation des données utilisateur
$user = isset($_SESSION['utilisateur_id']) ? $_SESSION['utilisateur_id'] : [
    'matricule' => $_SESSION['utilisateur_id'] ,
    'nom_prenom' => $_SESSION['nom_prenom']
];

// Traitement des requêtes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $code = uniqid("LIC-");
        $formule = $_POST['formule'] ?? 'Standard';
        $prix = 2000; // Prix fixe
        $dateDebut = $_POST['date_debut'] ?? null;
        $duree = (int)($_POST['duree'] ?? 0);
        $utilisateur_id = $user['matricule'];
        $etat = "Actif";

        if (!$dateDebut || !$duree || !$utilisateur_id) {
            $error = "Tous les champs sont obligatoires";
        } else {
            // Montant total à payer
            $montantTotal = $prix * $duree;

            // Vérifier le solde de l'utilisateur
            $check = $con->prepare("SELECT solde FROM utilisateurs WHERE matricule = :id");
            $check->execute([':id' => $utilisateur_id]);
            $userData = $check->fetch(PDO::FETCH_ASSOC);

            if (!$userData) {
                $error = "Utilisateur introuvable";
            } elseif ($userData['solde'] < $montantTotal) {
                $error = "solde_insuffisant";
            } else {
                // Déduire le solde
                $nouveauSolde = $userData['solde'] - $montantTotal;
                $updateSolde = $con->prepare("UPDATE utilisateurs SET solde = :solde WHERE matricule = :id");
                $updateSolde->execute([':solde' => $nouveauSolde, ':id' => $utilisateur_id]);

                // Insérer la transaction
                $numeroTransaction = uniqid("TRX-");
                $dateTransaction = date("Y-m-d");
                $heureTransaction = date("H:i:s");

                $insertTransaction = $con->prepare("
                    INSERT INTO transactions (
                        numero_transaction, date_transaction, heure_transaction,
                        montant, frais, montant_total,
                        type_transaction, motif_transaction, mode_reglement,
                        utilisateur_id, etat
                    ) VALUES (
                        :num, :date, :heure, :montant, '0', :total,
                        'Paiement', 'Paiement licence', 'Solde',
                        :user, 'Succes'
                    )
                ");

                $insertTransaction->execute([
                    ':num' => $numeroTransaction,
                    ':date' => $dateTransaction,
                    ':heure' => $heureTransaction,
                    ':montant' => $montantTotal,
                    ':total' => $montantTotal,
                    ':user' => $utilisateur_id
                ]);

                // Calcul de la date de fin
                $dateFin = date('Y-m-d', strtotime("$dateDebut +$duree months"));

                // Ajouter la licence
                $stmt = $con->prepare("
                    INSERT INTO licences (
                        code_licence, formule, prix_licence, date_debut, date_fin,
                        duree, utilisateur_id, etat_licence
                    ) VALUES (
                        :code, :formule, :prix, :date_debut, :date_fin,
                        :duree, :utilisateur_id, :etat
                    )
                ");

                $ok = $stmt->execute([
                    ':code' => $code,
                    ':formule' => $formule,
                    ':prix' => $prix,
                    ':date_debut' => $dateDebut,
                    ':date_fin' => $dateFin,
                    ':duree' => $duree,
                    ':utilisateur_id' => $utilisateur_id,
                    ':etat' => $etat,
                ]);

                if ($ok) {
                    $success = "Licence ajoutée avec succès";
                } else {
                    $error = "Erreur lors de l'insertion";
                }
            }
        }
    } catch (Exception $e) {
        $error = "Erreur serveur: " . $e->getMessage();
    }
}

// Récupération des licences
try {
    $stmt = $con->query("SELECT * FROM licences WHERE utilisateur_id = :matricule ORDER BY date_debut DESC");
    $req->bindParam(':matricule', $user['matricule']);
    $licences = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $licences = [];
    $error = "Erreur lors du chargement des licences";
}

// Fonctions utilitaires
function formatDate($dateStr) {
    if (!$dateStr) return "-";
    $date = new DateTime($dateStr);
    return $date->format('d-m-Y');
}

function getDateFin($dateDebut, $dureeMois) {
    if (!$dateDebut || !$dureeMois) return "-";
    $d = new DateTime($dateDebut);
    $d->modify("+$dureeMois months");
    return formatDate($d->format('Y-m-d'));
}

function formatPrice($price) {
    if (!$price) return "-";
    $num = intval($price) ?: 0;
    return number_format($num, 0, ',', ' ');
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | Licences</title>
    <?php include 'config/content.php'; ?>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #fa4447;
            --secondary-color: #414d63;
            --success-color: #28a745;
            --danger-color: #dc3545;
        }
        
        body {
            background-color: #f5f6fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-bottom: 100px;
        }
        
        .header {
            background: white;
            padding: 20px 0;
            border-bottom: 1px solid #dee2e6;
            margin-bottom: 20px;
        }
        
        .search-input {
            border-radius: 8px;
            padding: 12px 15px;
            border: 1px solid #ddd;
            margin-bottom: 20px;
        }
        
        .licence-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border-left: 4px solid;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .licence-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .licence-card.actif { border-left-color: var(--success-color); }
        .licence-card.inactif { border-left-color: var(--danger-color); }
        
        .card-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .card-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #eff1f5;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
        }
        
        .card-title {
            font-size: 18px;
            font-weight: bold;
            color: var(--secondary-color);
            margin: 0;
        }
        
        .data-text {
            color: #333;
            font-size: 14px;
            margin-bottom: 8px;
        }
        
        .data-bold {
            font-weight: bold;
            color: #000;
        }
        
        .etat-text {
            font-weight: bold;
            margin-top: 10px;
        }
        
        .add-button {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--primary-color);
            color: white;
            padding: 14px 30px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: bold;
            box-shadow: 0 4px 12px rgba(250, 68, 71, 0.3);
            z-index: 1000;
            border: none;
        }
        
        .add-button:hover {
            background: #e03e41;
            color: white;
        }
        
        .modal-content {
            border-radius: 15px;
            border: none;
        }
        
        .modal-header {
            border-bottom: 1px solid #dee2e6;
            padding: 20px;
        }
        
        .modal-title {
            color: var(--primary-color);
            font-weight: bold;
            text-align: center;
            margin: 0;
        }
        
        .form-control {
            border-radius: 8px;
            padding: 12px;
            border: 1px solid #ccc;
            margin-bottom: 15px;
        }
        
        .fixed-price {
            text-align: center;
            font-weight: bold;
            margin-bottom: 15px;
            color: var(--secondary-color);
        }
        
        .save-btn {
            background: var(--secondary-color);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            width: 100%;
            font-weight: bold;
        }
        
        .cancel-btn {
            color: var(--danger-color);
            text-align: center;
            margin-top: 10px;
            text-decoration: none;
            display: block;
        }
        
        .skeleton-card {
            background: #e0e0e0;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
        }
        
        .skeleton-line {
            height: 12px;
            background: #ccc;
            border-radius: 4px;
            margin-bottom: 10px;
        }
        
        .skeleton-short { width: 40%; }
        .skeleton-medium { width: 60%; }
        .skeleton-long { width: 80%; }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            color: #dee2e6;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="container">

         <h2 class="fw-bold text-dark">
                        <a style="float:right;" class="btn btn-outline-secondary me-2" href="<?php echo rtrim((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER["PHP_SELF"]), '/'); ?>/app/menu">
                            <i class="bi bi-arrow-left me-2"></i>Retour
                        </a>
                    </h2><br>

        <!-- Messages d'alerte -->
        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <?php if ($error === 'solde_insuffisant'): ?>
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    ⚠️ Solde insuffisant. Veuillez recharger votre compte.
                    <div class="mt-2">
                        <a href="paiement.php" class="btn btn-sm btn-warning">Recharger le compte</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Barre de recherche -->
        <input type="text" class="form-control search-input" placeholder="🔍 Rechercher une licence..." id="searchInput">

        <!-- Liste des licences -->
        <div id="licencesList">
            <?php if (empty($licences)): ?>
                <div class="empty-state">
                    <i class="fas fa-shield-alt"></i>
                    <p>Aucune licence trouvée</p>
                </div>
            <?php else: ?>
                <?php foreach ($licences as $licence): ?>
                    <div class="licence-card <?php echo $licence['etat_licence'] === 'Actif' ? 'actif' : 'inactif'; ?>">
                        <div class="card-header">
                            <div class="card-icon">
                                <i class="fas fa-shield-alt"></i>
                            </div>
                            <h3 class="card-title"><?php echo htmlspecialchars($licence['formule'] ?? 'Standard'); ?></h3>
                        </div>
                        
                        <p class="data-text">
                            💰 Prix : <span class="data-bold"><?php echo formatPrice($licence['prix_licence']); ?> F</span>
                        </p>
                        
                        <p class="data-text">
                            📅 Début : <span class="data-bold"><?php echo formatDate($licence['date_debut']); ?></span>
                        </p>
                        
                        <p class="data-text">
                            🗓️ Fin : <span class="data-bold"><?php echo getDateFin($licence['date_debut'], $licence['duree']); ?></span>
                        </p>
                        
                        <p class="data-text">
                            ⏱️ Durée : <span class="data-bold"><?php echo htmlspecialchars($licence['duree']); ?> mois</span>
                        </p>
                        
                        <p class="etat-text" style="color: <?php echo $licence['etat_licence'] === 'Actif' ? 'var(--success-color)' : 'var(--danger-color)'; ?>">
                            ⚙️ <?php echo htmlspecialchars($licence['etat_licence']); ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bouton d'ajout -->
    <button class="add-button" data-bs-toggle="modal" data-bs-target="#licenceModal">
        + Payer une licence
    </button>

    <!-- Modal d'ajout de licence -->
    <div class="modal fade" id="licenceModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nouvelle Licence</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <!-- Formule (fixe) -->
                        <input type="text" class="form-control" value="Standard" readonly>
                        
                        <!-- Date de début -->
                        <input type="date" class="form-control" name="date_debut" id="dateDebut" required 
                               min="<?php echo date('Y-m-d'); ?>">
                        
                        <!-- Durée -->
                        <input type="number" class="form-control" name="duree" placeholder="Durée (en mois)" 
                               min="1" max="60" required>
                        
                        <!-- Prix fixe -->
                        <p class="fixed-price">💰 Prix : 2 000 F (fixe)</p>
                        
                        <button type="submit" class="save-btn">Enregistrer</button>
                        <button type="button" class="cancel-btn" data-bs-dismiss="modal">Annuler</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Recherche en temps réel
        document.getElementById('searchInput').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const cards = document.querySelectorAll('.licence-card');
            
            cards.forEach(card => {
                const title = card.querySelector('.card-title').textContent.toLowerCase();
                if (title.includes(searchTerm)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
            
            // Afficher/masquer l'état vide
            const visibleCards = Array.from(cards).filter(card => card.style.display !== 'none');
            const emptyState = document.querySelector('.empty-state');
            if (emptyState) {
                emptyState.style.display = visibleCards.length === 0 ? 'block' : 'none';
            }
        });

        // Calcul automatique de la date minimum
        document.addEventListener('DOMContentLoaded', function() {
            // Récupérer la date de fin la plus récente
            const dateFinElements = document.querySelectorAll('.data-text:nth-child(3) .data-bold');
            let maxDate = new Date();
            
            dateFinElements.forEach(element => {
                const dateText = element.textContent;
                if (dateText !== '-') {
                    const [day, month, year] = dateText.split('-');
                    const date = new Date(year, month - 1, day);
                    if (date > maxDate) {
                        maxDate = date;
                    }
                }
            });
            
            // Définir la date minimum pour le formulaire
            const dateDebutInput = document.getElementById('dateDebut');
            if (maxDate > new Date()) {
                dateDebutInput.min = maxDate.toISOString().split('T')[0];
            } else {
                dateDebutInput.min = new Date().toISOString().split('T')[0];
            }
        });

        // Réinitialiser le formulaire quand le modal est fermé
        document.getElementById('licenceModal').addEventListener('hidden.bs.modal', function() {
            document.querySelector('form').reset();
        });
    </script>
</body>
</html>