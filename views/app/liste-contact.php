<?php
date_default_timezone_set('UTC');
require 'database/database.php';

// Initialize variables
$contacts = [];
$error = null;
$isLoading = false;
$status = 'Aucun contact récupéré';
$successMessage = null;

// Check for user matricule in session
$matricule = isset($_SESSION['matricule']) ? $_SESSION['matricule'] : null;
if (!$matricule) {
    header('Location: connexion.php');
    exit;
}

// Fetch contacts
try {
    $req = $con->prepare('SELECT * FROM contacts WHERE proprietaire = :matricule');
    $req->bindParam(':matricule', $matricule);
    $req->execute();
    $contacts = $req->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Erreur de requête : ' . $e->getMessage();
}

// Handle contact file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['contacts_file'])) {
    $isLoading = true;
    $file = $_FILES['contacts_file'];
    
    if ($file['type'] === 'text/csv' && $file['error'] === UPLOAD_ERR_OK) {
        try {
            $checkStmt = $con->prepare('SELECT COUNT(*) FROM contacts WHERE telephone_contact = :telephone_contact');
            $stmt = $con->prepare('INSERT INTO contacts (code_contact, nom_prenom_contact, telephone_contact, etat_contact, proprietaire) VALUES (:code_contact, :nom_prenom_contact, :telephone_contact, :etat_contact, :proprietaire)');

            $handle = fopen($file['tmp_name'], 'r');
            $successCount = 0;
            $skippedCount = 0;
            $row = 0;

            while (($data = fgetcsv($handle)) !== false) {
                if ($row++ === 0) continue; // Skip header row
                $name = !empty($data[0]) ? trim($data[0]) : 'Inconnu';
                $phone = !empty($data[1]) ? preg_replace('/\D/', '', $data[1]) : '';

                if (!$phone) continue;

                // Check if phone number exists
                $checkStmt->execute([':telephone_contact' => $phone]);
                $exists = $checkStmt->fetchColumn();

                if ($exists > 0) {
                    $skippedCount++;
                    continue;
                }

                // Insert new contact
                $code_contact = uniqid('contact_');
                $etat_contact = 'Actif';
                $stmt->execute([
                    ':code_contact' => $code_contact,
                    ':nom_prenom_contact' => $name,
                    ':telephone_contact' => $phone,
                    ':etat_contact' => $etat_contact,
                    ':proprietaire' => $matricule
                ]);
                $successCount++;
            }
            fclose($handle);

            $successMessage = "$successCount contact(s) enregistré(s) avec succès, $skippedCount contact(s) déjà existant(s)";
            // Refresh contacts
            $req = $con->prepare('SELECT * FROM contacts WHERE proprietaire = :matricule');
            $req->bindParam(':matricule', $matricule);
            $req->execute();
            $contacts = $req->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $error = 'Erreur lors de l\'envoi des contacts : ' . $e->getMessage();
        }
    } else {
        $error = 'Veuillez uploader un fichier CSV valide';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | Contacts</title>
    <!-- Bootstrap CSS -->
    <?php include 'config/content.php'; ?>
    <!-- Ionicons (via CDN) -->
    <link href="https://unpkg.com/ionicons@5.5.2/dist/css/ionicons.min.css" rel="stylesheet">
    <!-- Feather Icons -->
    <link href="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #fff;
            font-family: Arial, sans-serif;
        }
        .container {
            padding: 16px;
            min-height: 100vh;
        }
        .search-bar {
            display: flex;
            align-items: center;
            margin-bottom: 16px;
            background-color: #fff;
            border-radius: 8px;
            border: 1px solid #E5E5EA;
            padding: 0 12px;
        }
        .search-input {
            flex: 1;
            height: 40px;
            border: none;
            outline: none;
            font-size: 16px;
            color: #000;
        }
        .contact-item {
            padding: 15px;
            margin-bottom: 5px;
            border-radius: 8px;
            border: 1px solid #ddd;
            background-color: #fff;
        }
        .contact-info {
            display: flex;
            align-items: center;
        }
        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 20px;
            background-color: #fa4447;
            display: flex;
            justify-content: center;
            align-items: center;
            margin-right: 12px;
        }
        .avatar-text {
            color: #fff;
            font-weight: bold;
            font-size: 14px;
        }
        .contact-details {
            flex: 1;
        }
        .name {
            font-size: 16px;
            font-weight: 500;
            color: #000;
        }
        .phone {
            font-size: 14px;
            color: #888;
            margin-top: 2px;
        }
        .error-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100vh;
            background-color: #fff;
        }
        .error-icon {
            font-size: 150px;
            color: #266EF1;
        }
        .error-text {
            font-size: 18px;
            margin: 10px;
            text-align: center;
        }
        .retry-button {
            background-color: #0099cc;
            color: #fff;
            font-size: 16px;
            font-weight: bold;
            padding: 10px 20px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
        }
        .empty-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px;
        }
        .empty-icon {
            font-size: 48px;
            color: #C7C7CC;
        }
        .empty-text {
            font-size: 16px;
            color: #000;
            margin-top: 10px;
        }
        .floating-button {
            position: fixed;
            bottom: 30px;
            right: 20px;
            background-color: #fa4447;
            width: 50px;
            height: 50px;
            border-radius: 25px;
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
            z-index: 1000;
        }
        .floating-button i {
            color: #fff;
            font-size: 24px;
        }
        .skeleton-card {
            display: flex;
            align-items: center;
            padding: 15px;
            margin-bottom: 5px;
            border-radius: 8px;
            background-color: #f0f0f0;
        }
        .skeleton-avatar {
            width: 40px;
            height: 40px;
            border-radius: 20px;
            background-color: #e0e0e0;
            margin-right: 12px;
        }
        .skeleton-text-container {
            flex: 1;
        }
        .skeleton-text-short {
            height: 10px;
            width: 40%;
            background-color: #e0e0e0;
            margin-bottom: 6px;
            border-radius: 4px;
        }
        .skeleton-text-long {
            height: 10px;
            width: 70%;
            background-color: #e0e0e0;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="container">

         <h2 class="fw-bold text-dark">Contacts
                        <a style="float:right;" class="btn btn-outline-secondary me-2" href="<?php echo rtrim((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER["PHP_SELF"]), '/'); ?>/app/menu">
                            <i class="bi bi-arrow-left me-2"></i>Retour
                        </a>
                    </h2><br>

        <?php if ($error) { ?>
            <div class="error-container">
                <i class="ion-icon error-icon" name="wifi-off"></i>
                <div class="error-text"><?php echo htmlspecialchars($error); ?></div>
                <button class="retry-button" onclick="window.location.reload()">Réessayer</button>
            </div>
        <?php } elseif ($isLoading) { ?>
            <div>
                <?php for ($i = 0; $i < 6; $i++) { ?>
                    <div class="skeleton-card">
                        <div class="skeleton-avatar"></div>
                        <div class="skeleton-text-container">
                            <div class="skeleton-text-short"></div>
                            <div class="skeleton-text-long"></div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        <?php } else { ?>
            <?php if ($successMessage) { ?>
                <div class="alert alert-success" role="alert">
                    <?php echo htmlspecialchars($successMessage); ?>
                </div>
            <?php } ?>

            <?php if (!empty($contacts)) { ?>
                <div class="search-bar">
                    <i class="ion-icon" name="search" style="font-size: 18px; color: #8E8E93;"></i>
                    <input
                        type="text"
                        class="search-input"
                        placeholder="Rechercher..."
                        id="searchInput"
                        oninput="filterContacts()"
                    >
                </div>
            <?php } else { ?>
                <div class="empty-container">
                    <i class="ion-icon empty-icon" name="people-outline"></i>
                    <div class="empty-text">Aucune donnée disponible</div>
                </div>
            <?php } ?>

            <div id="contactList">
                <?php foreach ($contacts as $item) {
                    $initials = implode('', array_map(function($n) { return $n[0] ?? ''; }, explode(' ', $item['nom_prenom_contact']))) . strtoupper(substr($item['nom_prenom_contact'], 0, 3));
                ?>
                    <div class="contact-item" data-name="<?php echo htmlspecialchars(strtolower($item['nom_prenom_contact'])); ?>" data-phone="<?php echo htmlspecialchars(strtolower($item['telephone_contact'])); ?>">
                        <div class="contact-info">
                            <div class="avatar">
                                <span class="avatar-text"><?php echo htmlspecialchars($initials); ?></span>
                            </div>
                            <div class="contact-details">
                                <div class="name"><?php echo htmlspecialchars($item['nom_prenom_contact']); ?></div>
                                <div class="phone"><?php echo htmlspecialchars($item['telephone_contact'] ?: 'Aucun numéro'); ?></div>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>

            <form id="uploadForm" enctype="multipart/form-data" style="display: none;">
                <input type="file" id="contactsFile" name="contacts_file" accept=".csv" onchange="submitContacts()">
            </form>
            <button class="floating-button" onclick="document.getElementById('contactsFile').click()">
                <i data-feather="refresh-cw"></i>
            </button>
        <?php } ?>
    </div>

    <!-- Bootstrap JS and Popper.js -->
    
    <!-- Feather Icons JS -->
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
    <script>
        feather.replace();

        function filterContacts() {
            const searchText = document.getElementById('searchInput').value.toLowerCase();
            const contacts = document.querySelectorAll('.contact-item');
            contacts.forEach(contact => {
                const name = contact.getAttribute('data-name');
                const phone = contact.getAttribute('data-phone');
                if (name.includes(searchText) || phone.includes(searchText)) {
                    contact.style.display = 'block';
                } else {
                    contact.style.display = 'none';
                }
            });

            const contactList = document.getElementById('contactList');
            const emptyMessage = document.createElement('div');
            emptyMessage.className = 'empty-container';
            emptyMessage.innerHTML = `
                <i class="ion-icon empty-icon" name="people-outline"></i>
                <div class="empty-text">${searchText ? 'Aucun résultat' : 'Aucun contact'}</div>
            `;
            contactList.querySelector('.empty-container')?.remove();
            if (!Array.from(contacts).some(c => c.style.display === 'block')) {
                contactList.appendChild(emptyMessage);
            }
        }

        function submitContacts() {
            const fileInput = document.getElementById('contactsFile');
            if (fileInput.files.length > 0) {
                document.getElementById('uploadForm').submit();
            }
        }
    </script>
</body>
</html>