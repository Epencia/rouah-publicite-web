<?php
require 'database/database.php';

// === RÉCUPÉRER LES RETRAITS EN ATTENTE + STATUT SOLDE ===
$query = "
    SELECT 
        t.numero_transaction,
        t.date_transaction,
        t.heure_transaction,
        t.montant_total,
        t.numero_reglement,
        t.mode_reglement,
        t.utilisateur_id,
        u.nom_prenom,
        u.telephone,
        u.matricule,
        u.solde AS solde_stored,
        COALESCE(SUM(CASE WHEN tr.type_transaction IN ('Rechargement', 'Dépôt') THEN tr.montant_total ELSE 0 END), 0) AS total_entrant,
        COALESCE(SUM(CASE WHEN tr.type_transaction IN ('Paiement', 'Retrait') THEN tr.montant_total ELSE 0 END), 0) AS total_sortant
    FROM transactions t
    JOIN utilisateurs u ON t.utilisateur_id = u.utilisateur_id
    LEFT JOIN transactions tr ON u.utilisateur_id = tr.utilisateur_id
    WHERE t.type_transaction = 'Retrait' 
      AND t.etat_transaction = 'En attente'
    GROUP BY t.numero_transaction, u.utilisateur_id
    ORDER BY t.date_transaction DESC, t.heure_transaction DESC
";

try {
    $stmt = $con->query($query);
    $retraits = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Erreur : " . $e->getMessage();
    $retraits = [];
}

// === Calcul du statut solde ===
foreach ($retraits as &$r) {
    $solde_stored = floatval(str_replace(' ', '', $r['solde_stored'] ?? '0'));
    $total_entrant = floatval($r['total_entrant'] ?? 0);
    $total_sortant = floatval($r['total_sortant'] ?? 0);

    $solde_calcule = $total_entrant - $total_sortant;
    $ecart = $solde_stored - $solde_calcule;

    $r['solde_stored_num'] = $solde_stored;
    $r['solde_calcule'] = $solde_calcule;
    $r['ecart'] = $ecart;
    $r['statut_ecart'] = $ecart == 0 ? 'OK' : ($ecart > 0 ? 'Excédent' : 'Déficit');
}
unset($r);

// === TRAITEMENT VALIDER / REJETER ===
if ($_POST['action'] ?? '' === 'valider') {
    $numero = $_POST['numero'];
    $mdp = $_POST['mdp'] ?? '';
    $montant = floatval($_POST['montant']);
    $telephone = $_POST['telephone'];
    $nom = $_POST['nom'];
    $utilisateur_id = $_POST['utilisateur_id'];

    // 1. Vérifier mot de passe admin
    if ($mdp !== $_SESSION['mdp']) {
        echo json_encode(['success' => false, 'message' => 'Mot de passe incorrect.']);
        exit;
    }

    // 2. Vérifier solde utilisateur
    $stmt = $con->prepare("SELECT solde FROM utilisateurs WHERE utilisateur_id = ?");
    $stmt->execute([$utilisateur_id]);
    $solde_user = floatval(str_replace(' ', '', $stmt->fetchColumn() ?? '0'));

    if ($solde_user < $montant) {
        echo json_encode(['success' => false, 'message' => "Solde insuffisant : {$solde_user} FCFA < {$montant} FCFA"]);
        exit;
    }

    // 3. API Wave Payout
    $curl = curl_init();
    $idempotencyKey = uniqid('val_', true);

    curl_setopt_array($curl, [
        CURLOPT_URL => "https://api.wave.com/v1/payout",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS => json_encode([
            "client_reference" => $numero,
            "currency" => "XOF",
            "receive_amount" => $montant,
            "national_id" => "225",
            "mobile" => $telephone,
            "name" => $nom,
            "payment_reason" => "Retrait validé"
        ]),
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer wave_ci_prod_KeFGhwmG2xBwU0lKNvmfsaf24tJ8vuqn2GNFhwQv-zPMSW8N76v8aKxrWi7ccwpvWg6bzwNzekhwC0e-6qDY6jVW20w1RgVojg",
            "Content-Type: application/json",
            "Idempotency-Key: $idempotencyKey"
        ],
    ]);

    $response = curl_exec($curl);
    $responseData = json_decode($response, true);
    curl_close($curl);

    if (isset($responseData['status']) && $responseData['status'] === 'success') {
        $con->beginTransaction();
        try {
            // Mettre à jour transaction
            $stmt = $con->prepare("UPDATE transactions SET etat_transaction = 'Succes', reference_reglement = ? WHERE numero_transaction = ?");
            $stmt->execute([$idempotencyKey, $numero]);

            // Déduire du solde utilisateur
            $stmt = $con->prepare("UPDATE utilisateurs SET solde = solde - ? WHERE utilisateur_id = ?");
            $stmt->execute([$montant, $utilisateur_id]);

            $con->commit();
            echo json_encode(['success' => true, 'message' => 'Retrait validé et envoyé via Wave.']);
        } catch (Exception $e) {
            $con->rollBack();
            echo json_encode(['success' => false, 'message' => 'Erreur DB : ' . $e->getMessage()]);
        }
    } else {
        $msg = $responseData['message'] ?? 'Erreur inconnue API Wave';
        $con->prepare("UPDATE transactions SET motif_transaction = ?, etat_transaction = 'Echec' WHERE numero_transaction = ?")
            ->execute([$msg, $numero]);
        echo json_encode(['success' => false, 'message' => "Échec Wave : $msg"]);
    }
    exit;
}

if ($_POST['action'] ?? '' === 'rejeter') {
    $numero = $_POST['numero'];
    $con->prepare("UPDATE transactions SET etat_transaction = 'Echec', motif_transaction = 'Rejeté par admin' WHERE numero_transaction = ?")
        ->execute([$numero]);
    echo json_encode(['success' => true, 'message' => 'Retrait rejeté.']);
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Retraits en Attente</title>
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
            background-color: #cf222e;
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
            vertical-align: middle;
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
        .btn-valider { background: var(--light-green); color: white; }
        .btn-valider:hover { background: #218838; }
        .btn-rejeter { background: var(--light-red); color: white; }
        .btn-rejeter:hover { background: #c82333; }

        .amount { font-weight: 600; color: var(--light-blue); }
        .solde-ok { color: var(--light-green); }
        .solde-ko { color: var(--light-red); }

        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-ok { background: #d4edda; color: #155724; }
        .badge-excedent { background: #fff3cd; color: #856404; }
        .badge-deficit { background: #f8d7da; color: #721c24; }

        .alert-inline {
            font-size: 12px;
            padding: 6px 10px;
            border-radius: 6px;
            display: inline-block;
        }
        .alert-warning-inline { background: #fff3cd; color: #856404; }
        .alert-danger-inline { background: #f8d7da; color: #721c24; }

        /* === BARRE DE RECHERCHE === */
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

        /* Modal */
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
            max-width: 500px;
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

        @media (max-width: 991px) { .github-main { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <main class="github-main">
        <div class="github-content">
            <div class="github-card">
                <h4>Retraits en Attente de Validation</h4>
                <p class="text-muted">Validez ou rejetez les retraits en attente.</p>

                <!-- === BARRE DE RECHERCHE === -->
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Rechercher par nom, téléphone, matricule, montant..." autocomplete="off">
                </div>

                <?php if (empty($retraits)): ?>
                    <p class="text-center text-muted">Aucun retrait en attente.</p>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table id="retraitsTable">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Heure</th>
                                    <th>Temps écoulé</th>
                                    <th>Demandeur</th>
                                    <th>Téléphone</th>
                                    <th>Mode règlement</th>
                                    <th>Téléphone règlement</th>
                                    <th>Montant</th>
                                    <th>Solde</th>
                                    <th>Statut Solde</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="tableBody">
                                <?php 
                                $now = new DateTime();
                                foreach ($retraits as $r): 
                                    $solde_num = $r['solde_stored_num'];
                                    $dateHeure = DateTime::createFromFormat('Y-m-d H:i:s', $r['date_transaction'] . ' ' . $r['heure_transaction']);
                                    $interval = $now->diff($dateHeure);
                                    
                                    $temps_ecoule = '';
                                    if ($interval->d > 0) {
                                        $temps_ecoule = "Il y a {$interval->d} jour" . ($interval->d > 1 ? 's' : '');
                                    } elseif ($interval->h > 0) {
                                        $temps_ecoule = "Il y a {$interval->h}h " . ($interval->i > 0 ? "{$interval->i}min" : '');
                                    } elseif ($interval->i > 0) {
                                        $temps_ecoule = "Il y a {$interval->i} min";
                                    } else {
                                        $temps_ecoule = "À l'instant";
                                    }
                                ?>
                                    <tr data-search="<?php echo strtolower($r['nom_prenom'] . ' ' . $r['numero_reglement'] . ' ' . $r['matricule'] . ' ' . $r['montant_total']); ?>">
                                        <td><?php echo date('d/m/Y', strtotime($r['date_transaction'])); ?></td>
                                        <td><?php echo substr($r['heure_transaction'], 0, 5); ?></td>
                                        <td><small><?php echo $temps_ecoule; ?></small></td>
                                        <td><strong><?php echo htmlspecialchars($r['nom_prenom']); ?></strong><br>
                                            <small><?php echo $r['matricule']; ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($r['telephone']); ?></td>
                                        <td><?php echo htmlspecialchars($r['mode_reglement']); ?></td>
                                        <td><?php echo htmlspecialchars($r['numero_reglement']); ?></td>
                                        <td class="amount"><?php echo number_format($r['montant_total'], 0, ',', ' '); ?> FCFA</td>
                                        <td class="<?php echo $solde_num >= $r['montant_total'] ? 'solde-ok' : 'solde-ko'; ?>">
                                            <?php echo number_format($solde_num, 0, ',', ' '); ?> FCFA
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php 
                                                echo $r['statut_ecart'] === 'OK' ? 'ok' : 
                                                     ($r['statut_ecart'] === 'Excédent' ? 'excedent' : 'deficit');
                                            ?>">
                                                <?php echo $r['statut_ecart']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($r['statut_ecart'] === 'OK'): ?>
                                                <button class="btn btn-valider" onclick="openModal(
                                                    '<?php echo $r['numero_transaction']; ?>',
                                                    '<?php echo $r['montant_total']; ?>',
                                                    '<?php echo $r['numero_reglement']; ?>',
                                                    '<?php echo addslashes($r['nom_prenom']); ?>',
                                                    '<?php echo $r['utilisateur_id']; ?>'
                                                )">Valider</button>
                                                <button class="btn btn-rejeter" onclick="rejeter('<?php echo $r['numero_transaction']; ?>')">Rejeter</button>
                                            <?php else: ?>
                                                <span class="alert-inline <?php echo $r['statut_ecart'] === 'Excédent' ? 'alert-warning-inline' : 'alert-danger-inline'; ?>">
                                                    Solde incohérent
                                                </span>
                                            <?php endif; ?>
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

    <!-- Modal -->
    <div id="modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h5>Confirmer le Retrait</h5>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <div id="recap"></div>
            <form id="formValider">
                <input type="hidden" id="numero" name="numero">
                <input type="hidden" id="montant" name="montant">
                <input type="hidden" id="telephone" name="telephone">
                <input type="hidden" id="nom" name="nom">
                <input type="hidden" id="utilisateur_id" name="utilisateur_id">
                <input type="hidden" name="action" value="valider">

                <label><strong>Mot de passe admin :</strong></label>
                <input type="password" name="mdp" class="form-control mb-3" required placeholder="Votre mot de passe">

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-valider flex-fill">Confirmer & Envoyer</button>
                    <button type="button" class="btn btn-rejeter flex-fill" onclick="closeModal()">Annuler</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('modal');
        const recap = document.getElementById('recap');
        const form = document.getElementById('formValider');
        const searchInput = document.getElementById('searchInput');
        const tableBody = document.getElementById('tableBody');
        const rows = tableBody.querySelectorAll('tr');

        // === FONCTION DE RECHERCHE ===
        function filterTable() {
            const query = searchInput.value.toLowerCase().trim();
            let visibleCount = 0;

            rows.forEach(row => {
                const searchText = row.getAttribute('data-search');
                if (query === '' || searchText.includes(query)) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });
        }

        searchInput.addEventListener('input', filterTable);

        // === MODAL ===
        function openModal(numero, montant, telephone, nom, utilisateur_id) {
            document.getElementById('numero').value = numero;
            document.getElementById('montant').value = montant;
            document.getElementById('telephone').value = telephone;
            document.getElementById('nom').value = nom;
            document.getElementById('utilisateur_id').value = utilisateur_id;

            recap.innerHTML = `
                <p><strong>Numéro :</strong> ${numero}</p>
                <p><strong>Demandeur :</strong> ${nom}</p>
                <p><strong>Téléphone :</strong> ${telephone}</p>
                <p><strong>Montant :</strong> ${parseInt(montant).toLocaleString()} FCFA</p>
                <hr>
                <p class="text-danger"><strong>Attention :</strong> Cette action est irréversible.</p>
            `;
            modal.style.display = 'flex';
        }

        function closeModal() {
            modal.style.display = 'none';
            form.reset();
        }

        function rejeter(numero) {
            if (!confirm("Rejeter ce retrait ?")) return;
            fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=rejeter&numero=' + numero
            })
            .then(r => r.json())
            .then(data => {
                alert(data.message);
                location.reload();
            });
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

        window.onclick = function(e) {
            if (e.target === modal) closeModal();
        };

        // Initialiser
        filterTable();
    </script>
</body>
</html>