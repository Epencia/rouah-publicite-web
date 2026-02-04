<?php
//session_start();
require 'database/database.php';



// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add Compte
        if (isset($_POST['btn_ajouter'])) {
            $classe = htmlspecialchars($_POST['sai_classe']);
            $code = strtoupper(trim(htmlspecialchars($_POST['sai_code'])));
            $libelle = htmlspecialchars($_POST['sai_libelle']);
            $statut = htmlspecialchars($_POST['sai_statut']);

            // Validation
            if (empty($classe) || empty($code) || empty($libelle)) {
                throw new Exception('Classe, Code et Libellé sont obligatoires.');
            }
            if (!preg_match('/^[1-9]$/', $classe)) {
                throw new Exception('La classe doit être un chiffre de 1 à 9.');
            }
            if (!preg_match('/^[0-9A-Z]{1,10}$/', $code)) {
                throw new Exception('Le code doit être alphanumérique (max 10 caractères).');
            }
            if (strlen($libelle) > 255) {
                throw new Exception('Le libellé ne doit pas dépasser 255 caractères.');
            }

            // Vérifier unicité du code
            $stmt = $con->prepare('SELECT COUNT(*) FROM plan_comptable WHERE code = ?');
            $stmt->execute([$code]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Ce code existe déjà dans le plan comptable.');
            }

            // Insertion
            $stmt = $con->prepare('
                INSERT INTO plan_comptable (classe, code, libelle, statut) 
                VALUES (?, ?, ?, ?)
            ');
            $stmt->execute([$classe, $code, $libelle, $statut]);

            // Audit
            $stmt = $con->prepare('
                INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) 
                VALUES (?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $_SESSION['utilisateur_id'],
                'Ajout compte',
                'Plan Comptable',
                "Compte ajouté: $code ($libelle)",
                date('Y-m-d H:i:s'),
                'Succès'
            ]);

            $message = 'Compte ajouté avec succès.';

        }

        // Update Compte
        if (isset($_POST['btn_modifier'])) {
            $id = $_POST['compte_id'];
            $classe = htmlspecialchars($_POST['sai_classe']);
            $code = strtoupper(trim(htmlspecialchars($_POST['sai_code'])));
            $libelle = htmlspecialchars($_POST['sai_libelle']);
            $statut = htmlspecialchars($_POST['sai_statut']);

            // Validation
            if (empty($classe) || empty($code) || empty($libelle)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }
            if (!preg_match('/^[1-9]$/', $classe)) {
                throw new Exception('La classe doit être un chiffre de 1 à 9.');
            }
            if (!preg_match('/^[0-9A-Z]{1,10}$/', $code)) {
                throw new Exception('Le code doit être alphanumérique (max 10 caractères).');
            }

            // Vérifier unicité du code (sauf pour lui-même)
            $stmt = $con->prepare('SELECT COUNT(*) FROM plan_comptable WHERE code = ? AND id != ?');
            $stmt->execute([$code, $id]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Ce code est déjà utilisé par un autre compte.');
            }

            // Mise à jour
            $stmt = $con->prepare('
                UPDATE plan_comptable 
                SET classe = ?, code = ?, libelle = ?, statut = ? 
                WHERE id = ?
            ');
            $stmt->execute([$classe, $code, $libelle, $statut, $id]);

            // Audit
            $stmt = $con->prepare('
                INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) 
                VALUES (?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $_SESSION['utilisateur_id'],
                'Modification compte',
                'Plan Comptable',
                "Compte modifié: $code ($libelle)",
                date('Y-m-d H:i:s'),
                'Succès'
            ]);

            $message = 'Compte modifié avec succès.';

        }

        // Delete Compte
        if (isset($_POST['btn_supprimer'])) {
            $id = $_POST['compte_id'];

            // Récupérer le code pour l'audit
            $stmt = $con->prepare('SELECT code, libelle FROM plan_comptable WHERE id = ?');
            $stmt->execute([$id]);
            $compte = $stmt->fetch(PDO::FETCH_ASSOC);

            $stmt = $con->prepare('DELETE FROM plan_comptable WHERE id = ?');
            $stmt->execute([$id]);

            // Audit
            $stmt = $con->prepare('
                INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) 
                VALUES (?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $_SESSION['utilisateur_id'],
                'Suppression compte',
                'Plan Comptable',
                "Compte supprimé: {$compte['code']} ({$compte['libelle']})",
                date('Y-m-d H:i:s'),
                'Succès'
            ]);

            $message = 'Compte supprimé avec succès.';

        }

        // Search Compte
        if (isset($_POST['btn_rechercher'])) {
            $search_code = trim($_POST['sai_rechercher'] ?? '');
            if (!empty($search_code)) {
                $stmt = $con->prepare('SELECT * FROM plan_comptable WHERE code = ?');
                $stmt->execute([$search_code]);
                $edit_compte = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$edit_compte) {
                    $error = 'Aucun compte trouvé avec ce code.';
                }
            } else {
                $error = 'Veuillez entrer un code pour rechercher.';
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Liste des comptes pour recherche
$stmt = $con->prepare('SELECT id, code, libelle FROM plan_comptable ORDER BY code');
$stmt->execute();
$liste_comptes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Initialiser les valeurs du formulaire
$classe = $edit_compte['classe'] ?? '';
$code = $edit_compte['code'] ?? '';
$libelle = $edit_compte['libelle'] ?? '';
$statut = $edit_compte['statut'] ?? 'Actif';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Enregistrement de Plan Comptable</title>
    <?php include 'config/content.php'; ?>
    
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <style>
        :root {
            --light-bg: #f5f5f5;
            --light-border: #e0e0e0;
            --light-blue: #0366d6;
            --light-text: #24292e;
            --light-green: #28a745;
            --light-hover: #f6f8fa;
            --light-text-secondary: #6a737d;
            --light-card-bg: #ffffff;
        }

        .github-main {
            margin-left: 280px;
            padding: 0;
            background-color: var(--light-bg);
            flex: 1;
            display: flex;
            flex-direction: column;
            height: 100vh;
            overflow: hidden;
        }

        .github-content {
            padding: 24px;
            overflow-y: auto;
            margin-top: 70px;
            height: calc(100vh - 70px);
        }

        .github-header {
            padding-bottom: 16px;
            border-bottom: 1px solid var(--light-border);
            margin-bottom: 24px;
        }

        .github-card {
            background-color: var(--light-card-bg);
            border: 1px solid var(--light-border);
            border-radius: 8px;
            padding: 20px;
            width: 100%;
            max-width: 100%;
            transition: all 0.2s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .github-card:hover {
            border-color: var(--light-blue);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .github-card-title {
            font-size: 16px;
            font-weight: 500;
            margin-bottom: 8px;
            color: var(--light-text);
        }

        .github-btn {
            background-color: var(--light-green);
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn:hover {
            background-color: #2ea043;
        }

        .github-btn-danger {
            background-color: #cf222e;
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
        }

        .github-btn-danger:hover {
            background-color: #dc3545;
        }

        .github-btn-outline {
            background-color: transparent;
            color: var(--light-text);
            border: 1px solid var(--light-border);
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
        }

        .github-btn-outline:hover {
            background-color: var(--light-hover);
            border-color: var(--light-text);
        }

        .github-content::-webkit-scrollbar {
            width: 8px;
        }

        .github-content::-webkit-scrollbar-track { background: transparent; }
        .github-content::-webkit-scrollbar-thumb {
            background-color: var(--light-border);
            border-radius: 4px;
        }

        @media (max-width: 991.98px) {
            .github-main { margin-left: 0; }
            .github-card { width: 100%; max-width: 100%; }
        }

        /* Masquer les boutons selon le rôle */
        <?php if ($_SESSION['role'] !== 'Administrateur' && $_SESSION['role'] !== 'Superviseur'): ?>
            #ajouter, #modifier, #supprimer { display: none; }
        <?php endif; ?>
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Enregistrement de Plan Comptable</h4>
            </div>

            <?php if (isset($message)): ?>
                <div class="alert alert-success text-center"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger text-center"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Recherche -->
            <div class="github-card mb-4">
                <h5 class="github-card-title mb-4">Recherche de compte</h5>
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <label for="sai_rechercher" class="form-label">Rechercher par code</label>
                        <select name="sai_rechercher" id="sai_rechercher" class="selectpicker form-control" data-live-search="true" data-width="100%">
                            <option value="">=== Faites votre choix ===</option>
                            <?php foreach ($liste_comptes as $c): ?>
                                <option value="<?php echo htmlspecialchars($c['code']); ?>" 
                                    <?php echo ($code === $c['code']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($c['code'] . ' - ' . $c['libelle']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" name="btn_rechercher" class="btn github-btn w-100">
                            <i class="bi bi-search me-2"></i>Rechercher
                        </button>
                    </div>
                </form>
            </div>

            <!-- Formulaire -->
            <div class="github-card">
                <h5 class="github-card-title mb-4">
                    <?php echo isset($edit_compte) ? 'Modifier Compte' : 'Ajouter Compte'; ?>
                </h5>
                <form method="POST">
                    <?php if (isset($edit_compte)): ?>
                        <input type="hidden" name="compte_id" value="<?php echo $edit_compte['id']; ?>">
                    <?php endif; ?>

                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="sai_classe" class="form-label">Classe (1-9)</label>
                            <input type="text" class="form-control" id="sai_classe" name="sai_classe" 
                                   value="<?php echo htmlspecialchars($classe); ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label for="sai_code" class="form-label">Code</label>
                            <input type="text" class="form-control" id="sai_code" name="sai_code" 
                                   maxlength="10" value="<?php echo htmlspecialchars($code); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label for="sai_libelle" class="form-label">Libellé</label>
                            <input type="text" class="form-control" id="sai_libelle" name="sai_libelle" 
                                   maxlength="255" value="<?php echo htmlspecialchars($libelle); ?>" required>
                        </div>
                        <div class="col-md-2">
                            <label for="sai_statut" class="form-label">Statut</label>
                            <select name="sai_statut" id="sai_statut" class="form-control">
                                <option value="Actif" <?php echo $statut === 'Actif' ? 'selected' : ''; ?>>Actif</option>
                                <option value="Inactif" <?php echo $statut === 'Inactif' ? 'selected' : ''; ?>>Inactif</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex justify-content-center gap-2 mt-4">
                        <button id="ajouter" class="btn github-btn" name="btn_ajouter" 
                                <?php echo isset($edit_compte) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-check-circle me-1"></i>Ajouter
                        </button>
                        <button id="modifier" class="btn github-btn" name="btn_modifier" 
                                <?php echo !isset($edit_compte) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-pencil me-1"></i>Modifier
                        </button>
                        <button id="supprimer" class="btn github-btn-danger" name="btn_supprimer" 
                                <?php echo !isset($edit_compte) ? 'style="display:none;"' : ''; ?>>
                            <i class="bi bi-trash me-1"></i>Supprimer
                        </button>
                        <?php if (isset($edit_compte)): ?>
                            <a href="" class="btn github-btn-outline">
                                <i class="bi bi-x-circle me-1"></i>Annuler
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </main>

    
</body>
</html>