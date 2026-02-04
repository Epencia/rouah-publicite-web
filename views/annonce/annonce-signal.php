<?php
require 'database/database.php';

// === TRAITEMENT POST : INTERDIRE ===
if ($_POST['action'] ?? '' === 'interdire') {
    $code = $_POST['code'];
    $mdp = $_POST['mdp'] ?? '';

    if ($mdp !== $_SESSION['mdp']) {
        echo json_encode(['success' => false, 'message' => 'Mot de passe incorrect.']);
        exit;
    }

    try {
        $stmt = $con->prepare("UPDATE annonces SET etat = 'Interdit' WHERE code = ?");
        $stmt->execute([$code]);
        echo json_encode(['success' => true, 'message' => 'Annonce interdite avec succès.']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur : ' . $e->getMessage()]);
    }
    exit;
}

// === RÉCUPÉRER LES ANNONCES ===
$query = "
    SELECT 
        a.code, a.titre, a.description, a.date, a.heure, a.prix, a.telephone,
        a.utilisateur_id, a.signal_json,
        u.nom_prenom AS auteur_nom, u.matricule AS auteur_matricule
    FROM annonces a
    JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id
    WHERE a.signal_json IS NOT NULL 
      AND a.signal_json != '' 
      AND a.signal_json != 'null'
    ORDER BY a.date DESC, a.heure DESC
";

try {
    $stmt = $con->query($query);
    $annonces = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Erreur : " . $e->getMessage();
    $annonces = [];
}

// === RÉSOLUTION DES SIGNALEMENTS ===
foreach ($annonces as &$a) {
    $signal_ids = array_filter(array_map('trim', explode(';', $a['signal_json'])));
    $signaleurs = [];

    if (!empty($signal_ids)) {
        $placeholders = str_repeat('?,', count($signal_ids) - 1) . '?';
        $stmt = $con->prepare("
            SELECT utilisateur_id, nom_prenom, matricule 
            FROM utilisateurs 
            WHERE utilisateur_id IN ($placeholders)
        ");
        $stmt->execute($signal_ids);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($users as $user) {
            $signaleurs[] = htmlspecialchars($user['nom_prenom']) . ' <small class="text-muted">(' . htmlspecialchars($user['matricule']) . ')</small>';
        }
    }

    $a['signaleurs_list'] = !empty($signaleurs) ? implode('<br>', $signaleurs) : 'Aucun';
    $a['nb_signaleurs'] = count($signaleurs);
}
unset($a);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Annonces Signalées</title>
    <?php include 'config/content.php'; ?>
    <style>
        :root {
            --light-bg: #f5f5f5;
            --light-border: #e0e0e0;
            --light-blue: #0366d6;
            --light-green: #28a745;
            --light-red: #dc3545;
            --light-orange: #fd7e14;
            --light-card-bg: #ffffff;
            --light-text: #24292e;
            --light-muted: #6a737d;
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
            background-color: var(--light-blue);
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .github-btn:hover {
            background-color: red;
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

        .github-content::-webkit-scrollbar-thumb {
            background-color: var(--light-border);
            border-radius: 4px;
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
            margin-bottom: 20px;
        }

        .github-card:hover {
            border-color: var(--light-blue);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .github-card h4 {
            color: var(--light-text);
            margin-bottom: 16px;
            border-bottom: 2px solid var(--light-blue);
            padding-bottom: 8px;
            font-weight: 600;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        th {
            background: #f8f9fa;
            text-align: left;
            padding: 12px 10px;
            font-weight: 600;
            color: var(--light-text);
            border-bottom: 2px solid var(--light-border);
        }
        td {
            padding: 10px;
            border-bottom: 1px solid var(--light-border);
            vertical-align: top;
        }
        tr:hover { background: #f8f9fa; }

        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-voir { background: var(--light-blue); color: white; }
        .btn-voir:hover { background: #0056b3; }
        .btn-rejeter { background: var(--light-red); color: white; }
        .btn-rejeter:hover { background: #c82333; }
        .btn-outline { background: transparent; color: var(--light-text); border: 1px solid var(--light-border); }
        .btn-outline:hover { background: #f8f9fa; }

        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-warning { background: #fff3cd; color: #856404; }

        .amount { font-weight: 600; color: var(--light-blue); }
        .text-small { font-size: 12px; color: var(--light-muted); }

        .search-box {
            margin-bottom: 16px;
            position: relative;
        }
        .search-box input {
            width: 100%;
            padding: 10px 36px 10px 12px;
            border: 1px solid var(--light-border);
            border-radius: 6px;
            font-size: 14px;
        }
        .search-box input:focus {
            outline: none;
            border-color: var(--light-blue);
            box-shadow: 0 0 0 3px rgba(3, 102, 214, 0.1);
        }
        .search-box::after {
            content: 'Search';
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--light-muted);
            font-size: 16px;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }
        .modal-content {
            background: white;
            padding: 24px;
            border-radius: 8px;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            padding-bottom: 8px;
            border-bottom: 1px solid var(--light-border);
        }
        .close { font-size: 24px; cursor: pointer; color: var(--light-muted); }

        @media (max-width: 991px) {
            .github-main { margin-left: 0; }
        }
    </style>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <main class="github-main">
        <div class="github-content">
            <div class="github-card">
                <h4>Annonces Signalées</h4>
                <p class="text-muted">Cliquez sur "Voir" pour examiner et interdire si nécessaire.</p>

                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Rechercher par titre, auteur, téléphone..." autocomplete="off">
                </div>

                <?php if (empty($annonces)): ?>
                    <p class="text-center text-muted">Aucune annonce signalée.</p>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table id="annoncesTable">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Annonce</th>
                                    <th>Auteur</th>
                                    <th>Téléphone</th>
                                    <th>Prix</th>
                                    <th>Signalements</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="tableBody">
                                <?php foreach ($annonces as $a): ?>
                                    <tr data-search="<?php echo strtolower($a['titre'] . ' ' . $a['auteur_nom'] . ' ' . $a['telephone']); ?>">
                                        <td>
                                            <?php echo date('d/m/Y', strtotime($a['date'])); ?><br>
                                            <small class="text-small"><?php echo substr($a['heure'], 0, 5); ?></small>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($a['titre']); ?></strong><br>
                                            <small class="text-small"><?php echo htmlspecialchars(substr($a['description'], 0, 80)); ?>...</small>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($a['auteur_nom']); ?><br>
                                            <small class="text-small"><?php echo htmlspecialchars($a['auteur_matricule']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($a['telephone']); ?></td>
                                        <td class="amount"><?php echo number_format((float)$a['prix'], 0, ',', ' '); ?> FCFA</td>
                                        <td>
                                            <span class="badge badge-warning">
                                                <?php echo $a['nb_signaleurs']; ?> signalement<?php echo $a['nb_signaleurs'] > 1 ? 's' : ''; ?>
                                            </span><br>
                                            <small><?php echo $a['signaleurs_list']; ?></small>
                                        </td>
                                        <td>
                                            <!-- CORRECTION ICI : json_encode() pour échapper proprement -->
                                            <button class="btn btn-voir" onclick='openModal(<?php 
                                                echo json_encode([
                                                    $a['code'],
                                                    $a['titre'],
                                                    $a['description'],
                                                    $a['auteur_nom'],
                                                    $a['telephone'],
                                                    number_format((float)$a['prix'], 0, ',', ' ') . ' FCFA',
                                                    $a['signaleurs_list']
                                                ]);
                                            ?>)'>Voir</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- MODAL -->
    <div id="modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h5>Détails de l'Annonce</h5>
                <span class="close" onclick="closeModal()">×</span>
            </div>
            <div id="recap"></div>
            <form id="formInterdire">
                <input type="hidden" id="code" name="code">
                <input type="hidden" name="action" value="interdire">

                <label><strong>Mot de passe admin :</strong></label>
                <input type="password" name="mdp" class="form-control mb-3" required placeholder="Confirmez pour interdire">

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-rejeter flex-fill">Interdire</button>
                    <button type="button" class="btn btn-outline flex-fill" onclick="closeModal()">Annuler</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('modal');
        const recap = document.getElementById('recap');
        const form = document.getElementById('formInterdire');

        function openModal([code, titre, description, auteur, telephone, prix, signaleurs]) {
            document.getElementById('code').value = code;

            recap.innerHTML = `
                <p><strong>Titre :</strong> ${titre}</p>
                <p><strong>Description :</strong> ${description}</p>
                <p><strong>Auteur :</strong> ${auteur}</p>
                <p><strong>Téléphone :</strong> ${telephone}</p>
                <p><strong>Prix :</strong> ${prix}</p>
                <hr>
                <p><strong>Signalé par :</strong><br>${signaleurs}</p>
                <hr>
                <p class="text-danger"><strong>Attention :</strong> Interdire masquera définitivement l'annonce.</p>
            `;
            modal.style.display = 'flex';
        }

        function closeModal() {
            modal.style.display = 'none';
            form.reset();
        }

        form.onsubmit = function(e) {
            e.preventDefault();
            const fd = new FormData(form);
            fetch('', {
                method: 'POST',
                body: fd
            })
            .then(r => r.json())
            .then(data => {
                alert(data.message);
                if (data.success) location.reload();
                else closeModal();
            });
        };

        // Recherche
        const searchInput = document.getElementById('searchInput');
        const rows = document.querySelectorAll('#tableBody tr');
        searchInput.addEventListener('input', () => {
            const query = searchInput.value.toLowerCase();
            rows.forEach(row => {
                const text = row.getAttribute('data-search');
                row.style.display = text.includes(query) ? '' : 'none';
            });
        });

        window.onclick = e => { if (e.target === modal) closeModal(); };
    </script>
</body>
</html>