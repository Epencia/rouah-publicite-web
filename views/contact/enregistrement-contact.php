<?php
require 'database/database.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // === AJOUT CONTACT ===
        if (isset($_POST['btn_ajouter'])) {
            $code_contact = 'CON' . date('YmdHis') . rand(100, 999);
            $nom = htmlspecialchars(trim($_POST['sai_nom']));
            $telephone = htmlspecialchars(trim($_POST['sai_telephone']));
            $proprietaire = htmlspecialchars($_POST['sai_proprietaire']);
            $etat = htmlspecialchars($_POST['sai_etat']);

            // Validate inputs
            if (empty($nom) || empty($telephone) || empty($proprietaire) || empty($etat)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }
            if (!preg_match('/^\+?\d{7,15}$/', $telephone)) {
                throw new Exception('Numéro de téléphone invalide (7 à 15 chiffres, + autorisé).');
            }

            // Check for unique telephone
            $stmt = $con->prepare('SELECT COUNT(*) FROM contacts WHERE telephone_contact = ?');
            $stmt->execute([$telephone]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Ce numéro de téléphone est déjà utilisé.');
            }

            // Insert new contact
            $stmt = $con->prepare('INSERT INTO contacts (code_contact, nom_prenom_contact, telephone_contact, proprietaire, etat_contact) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$code_contact, $nom, $telephone, $proprietaire, $etat]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Ajout contact', 'Contacts', "Contact ajouté: $code_contact", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Contact ajouté avec succès.';
        }

        // === MODIFICATION CONTACT ===
        if (isset($_POST['btn_modifier'])) {
            $code_contact = $_POST['code_contact'];
            $nom = htmlspecialchars(trim($_POST['sai_nom']));
            $telephone = htmlspecialchars(trim($_POST['sai_telephone']));
            $proprietaire = htmlspecialchars($_POST['sai_proprietaire']);
            $etat = htmlspecialchars($_POST['sai_etat']);

            // Validate inputs
            if (empty($nom) || empty($telephone) || empty($proprietaire) || empty($etat)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis.');
            }
            if (!preg_match('/^\+?\d{7,15}$/', $telephone)) {
                throw new Exception('Numéro de téléphone invalide.');
            }

            // Check for unique telephone (exclure le contact actuel)
            $stmt = $con->prepare('SELECT COUNT(*) FROM contacts WHERE telephone_contact = ? AND code_contact != ?');
            $stmt->execute([$telephone, $code_contact]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Ce numéro de téléphone est déjà utilisé.');
            }

            // Update contact
            $stmt = $con->prepare('UPDATE contacts SET nom_prenom_contact = ?, telephone_contact = ?, proprietaire = ?, etat_contact = ? WHERE code_contact = ?');
            $stmt->execute([$nom, $telephone, $proprietaire, $etat, $code_contact]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Modification contact', 'Contacts', "Contact modifié: $code_contact", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Contact modifié avec succès.';
        }

        // === SUPPRESSION CONTACT ===
        if (isset($_POST['btn_supprimer'])) {
            $code_contact = $_POST['code_contact'];
            $stmt = $con->prepare('DELETE FROM contacts WHERE code_contact = ?');
            $stmt->execute([$code_contact]);

            // Log audit
            $stmt = $con->prepare('INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['utilisateur_id'], 'Suppression contact', 'Contacts', "Contact supprimé: $code_contact", date('Y-m-d H:i:s'), 'Succès']);
            $message = 'Contact supprimé avec succès.';
        }

        // === RECHERCHE CONTACT ===
        if (isset($_POST['btn_rechercher'])) {
            $search_nom = trim($_POST['sai_rechercher'] ?? '');
            if (!empty($search_nom)) {
                $stmt = $con->prepare('SELECT * FROM contacts WHERE nom_prenom_contact = ?');
                $stmt->execute([$search_nom]);
                $edit_contact = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$edit_contact) {
                    $error = 'Aucun contact trouvé avec ce nom.';
                }
            } else {
                $error = 'Veuillez saisir un nom pour rechercher.';
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch all contacts for search dropdown
$stmt = $con->prepare('SELECT code_contact, nom_prenom_contact FROM contacts ORDER BY nom_prenom_contact');
$stmt->execute();
$liste_contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all users for proprietaire dropdown
$stmt = $con->prepare('SELECT utilisateur_id, nom_prenom, matricule FROM utilisateurs ORDER BY nom_prenom');
$stmt->execute();
$liste_utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Initialize form values
$edit_contact = $edit_contact ?? null;
$nom = $edit_contact['nom_prenom_contact'] ?? '';
$telephone = $edit_contact['telephone_contact'] ?? '';
$proprietaire = $edit_contact['proprietaire'] ?? '';
$etat = $edit_contact['etat_contact'] ?? '';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Enregistrement des Contacts</title>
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
            --light-red: #cf222e;
            --light-hover: #f6f8fa;
            --light-text-secondary: #6a737d;
            --light-card-bg: #ffffff;
        }

        .github-main {
            margin-left: 280px;
            padding: 0;
            background-color: stk var(--light-bg);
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
            border-color: rgba(27, 31, 36, 0.15);
        }

        .github-btn-danger {
            background-color: var(--light-red);
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn-danger:hover {
            background-color: #dc3545;
            border-color: rgba(27, 31, 36, 0.15);
        }

        .github-btn-outline {
            background-color: transparent;
            color: var(--light-text);
            border: 1px solid var(--light-border);
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn-outline:hover {
            background-color: var(--light-hover);
            border-color: var(--light-text);
        }

        .github-content::-webkit-scrollbar {
            width: 8px;
        }

        .github-content::-webkit-scrollbar-track {
            background: transparent;
        }

        .github-content::-webkit-scrollbar-thumb {
            background-color: var(--light-border);
            border-radius: 4px;
        }

        .github-content::-webkit-scrollbar-thumb:hover {
            background-color: var(--light-text-secondary);
        }

        @media (max-width: 991.98px) {
            .github-main { margin-left: 0; }
            .github-card { width: 100%; max-width: 100%; }
        }

        /* Hide buttons based on role */
        <?php if (!empty($_SESSION['role']) && $_SESSION['role'] != 'Administrateur' && $_SESSION['role'] != 'Superviseur'): ?>
            #ajouter, #modifier, #supprimer { display: none; }
        <?php endif; ?>
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Enregistrement des Contacts</h4>
                <div></div>
            </div>

            <!-- ALERTES -->
            <?php if (isset($message)): ?>
                <div class="alert alert-success text-center alert-dismissible fade show">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger text-center alert-dismissible fade show">
                    <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- RECHERCHE -->
            <div class="github-card mb-4">
                <h5 class="github-card-title mb-4">Recherche de contact</h5>
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label for="sai_rechercher" class="form-label">Rechercher par nom</label>
                            <select name="sai_rechercher" id="sai_rechercher" class="form-control" data-live-search="true" data-width="100%">
                                <option value="">=== Faites votre choix ===</option>
                                <?php foreach ($liste_contacts as $contact): ?>
                                    <option value="<?php echo htmlspecialchars($contact['nom_prenom_contact']); ?>" <?php echo ($nom === $contact['nom_prenom_contact']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($contact['nom_prenom_contact']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" name="btn_rechercher" class="btn github-btn w-100">
                            Rechercher
                        </button>
                    </div>
                </form>
            </div>

            <!-- FORMULAIRE CONTACT -->
            <div class="github-card">
                <div class="d-flex align-items-center mb-4">
                    <div class="bg-light rounded-circle d-flex align-items-center justify-content-center me-3" style="width:100px;height:100px;">
                        <i class="bi bi-person-fill text-muted" style="font-size: 48px;"></i>
                    </div>
                    <h5 class="github-card-title mb-0"><?php echo $edit_contact ? 'Modifier Contact' : 'Ajouter Contact'; ?></h5>
                </div>
                <form method="POST">
                    <?php if ($edit_contact): ?>
                        <input type="hidden" name="code_contact" value="<?php echo htmlspecialchars($edit_contact['code_contact']); ?>">
                    <?php endif; ?>
                    
                    <div class="row g-3">
                        <!-- Colonne 1 -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="sai_nom" class="form-label">Nom complet *</label>
                                <input type="text" class="form-control" id="sai_nom" name="sai_nom" value="<?php echo htmlspecialchars($nom); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="sai_telephone" class="form-label">Téléphone *</label>
                                <input type="text" class="form-control" id="sai_telephone" name="sai_telephone" value="<?php echo htmlspecialchars($telephone); ?>" required>
                            </div>
                        </div>
                        
                        <!-- Colonne 2 -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="sai_proprietaire" class="form-label">Propriétaire *</label>
                                <select name="sai_proprietaire" id="sai_proprietaire" class="form-control" required>
                                    <option value="">=== Faites votre choix ===</option>
                                    <?php foreach ($liste_utilisateurs as $user): ?>
                                        <option value="<?php echo htmlspecialchars($user['utilisateur_id']); ?>" <?php echo ($proprietaire === $user['utilisateur_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($user['nom_prenom']); ?> (<?php echo $user['matricule']; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="sai_etat" class="form-label">État *</label>
                                <select name="sai_etat" id="sai_etat" class="form-control" required>
                                    <option value="">=== Faites votre choix ===</option>
                                    <option value="Actif" <?php echo $etat === 'Actif' ? 'selected' : ''; ?>>Actif</option>
                                    <option value="Inactif" <?php echo $etat === 'Inactif' ? 'selected' : ''; ?>>Inactif</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Boutons -->
                    <div class="d-flex justify-content-center gap-2 mt-4">
                        <button id="ajouter" class="btn github-btn" name="btn_ajouter" <?php echo $edit_contact ? 'style="display:none;"' : ''; ?>>
                            Ajouter
                        </button>
                        <button id="modifier" class="btn github-btn" name="btn_modifier" <?php echo !$edit_contact ? 'style="display:none;"' : ''; ?>>
                            Modifier
                        </button>
                        <button id="supprimer" class="btn github-btn-danger" name="btn_supprimer" <?php echo !$edit_contact ? 'style="display:none;"' : ''; ?>
                                onclick="return confirm('Supprimer ce contact ?');">
                            Supprimer
                        </button>
                        <?php if ($edit_contact): ?>
                            <a href="" class="btn github-btn-outline">
                                Annuler
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        // Auto-dismiss alerts
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(a => {
                bootstrap.Alert.getOrCreateInstance(a).close();
            });
        }, 5000);
    </script>
</body>
</html>