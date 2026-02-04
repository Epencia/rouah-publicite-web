<?php
ob_start();
require 'database/database.php'; // $con est la connexion PDO

$message = '';
$found = false;

// === TRAITEMENT AJAX ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['code'])) {
    $code = trim($_POST['code']);

    if (strlen($code) < 2) {
        echo json_encode([
            'success' => false,
            'message' => 'Entrez au moins 2 caractères.'
        ]);
        exit;
    }

    try {
        // Récupérer formation_souscription
        $stmt = $con->prepare("SELECT donnee_json FROM base_donnees WHERE nom_table = 'formation_souscription' LIMIT 1");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new Exception("Table formation_souscription non trouvée.");

        $data = json_decode($row['donnee_json'], true);
        if (json_last_error() !== JSON_ERROR_NONE || !isset($data['contenu'])) {
            throw new Exception("Données JSON invalides.");
        }

        $souscriptions = $data['contenu'];
        $sol = array_filter($souscriptions, fn($s) => 
            isset($s['id_souscription']) && stripos($s['id_souscription'], $code) !== false
        );

        if (empty($sol)) {
            $message = "<p style='color:red;font-weight:bold;'>Désolé ! Aucun enregistrement trouvé avec ce matricule.</p>
                        <p style='color:blue;text-align:justify;'>Veuillez vérifier le matricule et réessayer.</p>
                        <p style='color:blue;text-align:justify;margin-top:15px;'>
                            Pour plus de renseignements, veuillez contacter l'entreprise au <strong>+225 0709107849</strong> (Appel, SMS, WhatsApp) ou par email sur <a href='mailto:adores.tech@gmail.com'>adores.tech@gmail.com</a>
                        </p>";
            echo json_encode(['success' => true, 'html' => "<div class='github-card'>$message</div>"]);
            exit;
        }

        $s = reset($sol); // Premier résultat
        $id_souscription = $s['id_souscription'];
        $utilisateur_matricule = $s['utilisateur'] ?? null;
        $formation_id = $s['formation'] ?? null;
        $etat_souscription = $s['etat_souscription'] ?? 'Inactif';

        // Récupérer utilisateur
        $nom_prenom = 'Inconnu';
        $date_naissance = 'Non renseignée';
        $lieu_naissance = 'Non renseigné';
        $telephone = 'Non renseigné';

        if ($utilisateur_matricule) {
            $stmt_u = $con->prepare("SELECT donnee_json FROM base_donnees WHERE nom_table = 'utilisateur' LIMIT 1");
            $stmt_u->execute();
            $u_row = $stmt_u->fetch(PDO::FETCH_ASSOC);
            if ($u_row) {
                $u_data = json_decode($u_row['donnee_json'], true);
                if (isset($u_data['contenu'])) {
                    foreach ($u_data['contenu'] as $u) {
                        if (isset($u['matricule']) && $u['matricule'] == $utilisateur_matricule) {
                            $nom_prenom = $u['nom_prenom'] ?? 'Inconnu';
                            $date_naissance = !empty($u['date_naissance']) ? date("d-m-Y", strtotime($u['date_naissance'])) : 'Non renseignée';
                            $lieu_naissance = $u['lieu_naissance'] ?? 'Non renseigné';
                            $telephone = $u['telephone'] ?? 'Non renseigné';
                            break;
                        }
                    }
                }
            }
        }

        // Récupérer formation
        $titre_formation = 'Non renseignée';
        $diplome = 'Non renseigné';

        if ($formation_id) {
            $stmt_f = $con->prepare("SELECT donnee_json FROM base_donnees WHERE nom_table = 'formation' LIMIT 1");
            $stmt_f->execute();
            $f_row = $stmt_f->fetch(PDO::FETCH_ASSOC);
            if ($f_row) {
                $f_data = json_decode($f_row['donnee_json'], true);
                if (isset($f_data['contenu'])) {
                    foreach ($f_data['contenu'] as $f) {
                        if (isset($f['id_formation']) && $f['id_formation'] == $formation_id) {
                            $titre_formation = $f['titre_formation'] ?? 'Non renseignée';
                            $diplome = $f['diplome'] ?? 'Non renseigné';
                            break;
                        }
                    }
                }
            }
        }

        // Contact
        $contact = "<p style='color:blue;text-align:justify;margin-top:15px;'>
                        Pour plus de renseignements, veuillez contacter l'entreprise au <strong>+225 0709107849</strong> (Appel, SMS, WhatsApp) ou par email sur <a href='mailto:adores.tech@gmail.com'>adores.tech@gmail.com</a>
                    </p>";

        // Message selon état
        if ($etat_souscription === 'Actif') {
            $message = "<p style='color:green;font-weight:bold;'>Félicitation $nom_prenom. Vous avez validé une formation avec l'entreprise.</p>
                        <p style='color:black;text-align:justify;'>
                            <strong>MATRICULE :</strong> $id_souscription <br>
                            <strong>Né(e) le</strong> $date_naissance à $lieu_naissance <br>
                            <strong>DIPLÔME :</strong> $diplome <br>
                            <strong>MODULE :</strong> $titre_formation
                        </p>" . $contact;
        } elseif ($etat_souscription === 'En cours') {
            $message = "<p style='color:orange;font-weight:bold;'>Bienvenue $nom_prenom. Vous avez une formation en cours qui n'a pas encore été validée par l'entreprise.</p>
                        <p style='color:black;text-align:justify;'>
                            <strong>MATRICULE :</strong> $id_souscription <br>
                            <strong>Né(e) le</strong> $date_naissance à $lieu_naissance <br>
                            <strong>DIPLÔME :</strong> $diplome <br>
                            <strong>MODULE :</strong> $titre_formation
                        </p>" . $contact;
        } else {
            $message = "<p style='color:red;font-weight:bold;'>Désolé ! Vous n'avez aucune formation ou diplôme avec l'entreprise.</p>" . $contact;
        }

        $html = "<div class='github-card'><div class='p-3'>$message</div></div>";
        echo json_encode(['success' => true, 'html' => $html]);
        exit;

    } catch (Exception $e) {
        $html = "<div class='github-card'><div class='alert alert-danger'>Erreur : " . htmlspecialchars($e->getMessage()) . "</div></div>";
        echo json_encode(['success' => true, 'html' => $html]);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Registre de formations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Google+Sans:wght@400;500&display=swap" rel="stylesheet">
    <?php include 'config/content.php'; ?>
    <style>
        :root {
            --light-bg: #f8f9fa;
            --light-border: #e0e0e0;
            --light-blue: #1a73e8;
            --light-green: #28a745;
            --light-card-bg: #ffffff;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.1);
            --shadow-lg: 0 4px 12px rgba(0,0,0,0.15);
        }
        body {
            font-family: 'Google Sans', sans-serif;
            background-color: var(--light-bg);
        }
        .github-main { margin-left: 280px; padding: 0; flex: 1; display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        .github-content { padding: 40px 24px; overflow-y: auto; margin-top: 70px; height: calc(100vh - 70px); }
        .google-search-container {
            max-width: 680px;
            margin: 0 auto 40px;
            padding: 20px 0;
        }
        .google-search {
            display: flex;
            align-items: center;
            background: white;
            border: 1px solid #dadce0;
            border-radius: 50px;
            padding: 12px 20px;
            box-shadow: var(--shadow-sm);
            transition: all 0.2s ease;
            height: 56px;
        }
        .google-search:focus-within {
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            border-color: #dadce0;
        }
        .google-search input {
            flex: 1;
            border: none;
            outline: none;
            font-size: 1.1rem;
            padding: 0 12px;
            color: #202124;
        }
        .google-search input::placeholder {
            color: #9aa0a6;
        }
        .google-search .search-icon {
            color: #9aa0a6;
            font-size: 1.4rem;
        }
        .google-search .btn-search {
            background: #1a73e8;
            color: white;
            border: none;
            border-radius: 50px;
            padding: 8px 24px;
            font-weight: 500;
            transition: background 0.2s;
        }
        .google-search .btn-search:hover {
            background: #1557b0;
        }
        .google-search .clear-btn {
            background: none;
            border: none;
            color: #5f6368;
            font-size: 1.3rem;
            cursor: pointer;
            display: none;
        }
        .github-card {
            background-color: var(--light-card-bg);
            border: 1px solid var(--light-border);
            border-radius: 12px;
            padding: 24px;
            box-shadow: var(--shadow-sm);
            transition: all 0.2s ease;
        }
        .github-card:hover {
            box-shadow: var(--shadow-lg);
        }
        .loading {
            text-align: center;
            padding: 20px;
            color: #5f6368;
        }
        @media (max-width: 991.98px) {
            .github-main { margin-left: 0; }
            .google-search-container { padding: 20px; }
            .google-search { height: 50px; }
            .google-search input { font-size: 1rem; }
        }
    </style>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>
    <main class="github-main">
        <div class="github-content">
            <div class="google-search-container">
                <form id="searchForm" class="google-search">
                    <i class="bi bi-search search-icon"></i>
                    <input type="text" name="code" id="searchInput" placeholder="Entrez le matricule ..." autocomplete="off" autofocus>
                    <button type="button" id="clearBtn" class="clear-btn">&times;</button>
                    <button type="submit" class="btn btn-search">Vérifier</button>
                </form>
                <small class="text-muted d-block text-center mt-3">
                    Saisissez le matricule du diplome pour vérifier le statut de la formation.
                </small>
            </div>

            <div id="resultsContainer">
                <div class="text-center text-muted mt-5">
                    <i class="bi bi-mortarboard-fill" style="font-size: 3rem; opacity: 0.3;"></i>
                    <p class="mt-3">Entrez un matricule pour lancer la vérification</p>
                </div>
            </div>
        </div>
    </main>

    <script>
        const form = document.getElementById('searchForm');
        const input = document.getElementById('searchInput');
        const clearBtn = document.getElementById('clearBtn');
        const resultsContainer = document.getElementById('resultsContainer');
        let timeout;

        input.addEventListener('input', () => {
            clearBtn.style.display = input.value ? 'block' : 'none';
        });

        clearBtn.addEventListener('click', () => {
            input.value = '';
            clearBtn.style.display = 'none';
            input.focus();
            resultsContainer.innerHTML = `
                <div class="text-center text-muted mt-5">
                    <i class="bi bi-mortarboard-fill" style="font-size: 3rem; opacity: 0.3;"></i>
                    <p class="mt-3">Entrez un matricule pour lancer la vérification</p>
                </div>
            `;
        });

        function performSearch() {
            const code = input.value.trim();
            if (code.length < 2) {
                resultsContainer.innerHTML = '<div class="text-center text-muted mt-4">Tapez au moins 2 caractères...</div>';
                return;
            }

            resultsContainer.innerHTML = '<div class="loading">Vérification en cours...</div>';

            fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'code=' + encodeURIComponent(code)
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    resultsContainer.innerHTML = data.html;
                } else {
                    resultsContainer.innerHTML = `<div class="github-card"><div class="alert alert-danger">${data.message}</div></div>`;
                }
            })
            .catch(() => {
                resultsContainer.innerHTML = `<div class="github-card"><div class="alert alert-danger">Erreur réseau.</div></div>`;
            });
        }

        input.addEventListener('input', () => {
            clearTimeout(timeout);
            timeout = setTimeout(performSearch, 500);
        });

        form.addEventListener('submit', e => {
            e.preventDefault();
            clearTimeout(timeout);
            performSearch();
        });

        input.focus();
    </script>
</body>
</html>
<?php ob_end_flush(); ?>