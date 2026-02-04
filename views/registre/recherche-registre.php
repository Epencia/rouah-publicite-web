<?php
ob_start();
require 'database/database.php';
$results = [];
$search_query = '';
$execution_time = 0;
$audit_logged = false;
$error = '';

// === TRAITEMENT AJAX EN POST ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search_query'])) {
    $start_time = microtime(true);
    $search_query = trim($_POST['search_query'] ?? '');
    $user_id = $_SESSION['utilisateur_id'] ?? $_SERVER['REMOTE_ADDR'] ?? 'anonyme';

    if (strlen($search_query) < 2) {
        echo json_encode([
            'success' => false,
            'message' => 'Tapez au moins 2 caractères.'
        ]);
        exit;
    }

    $keywords = preg_split('/\s+/', $search_query);
    $keywords = array_filter($keywords, 'strlen');
    $keywords = array_map('preg_quote', $keywords);

    if (empty($keywords)) {
        echo json_encode([
            'success' => false,
            'message' => 'Aucun mot-clé valide.'
        ]);
        exit;
    }

    try {
        $stmt = $con->query("SELECT code, nom_table, nom_base, donnee_json FROM base_donnees");
        $tables = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $results = [];

        foreach ($tables as $table) {
            $data = json_decode($table['donnee_json'], true);
            if (json_last_error() !== JSON_ERROR_NONE || !isset($data['contenu'])) continue;

            foreach ($data['contenu'] as $index => $row) {
                $found = false;
                $matched_fields = [];
                foreach ($row as $field => $value) {
                    if (is_scalar($value)) {
                        $value_str = (string)$value;
                        foreach ($keywords as $kw) {
                            if (stripos($value_str, $kw) !== false) {
                                $found = true;
                                $matched_fields[] = [
                                    'field' => $field,
                                    'value' => $value_str
                                ];
                                break;
                            }
                        }
                    }
                }
                if ($found) {
                    $results[] = [
                        'table' => $table['nom_table'],
                        'base' => $table['nom_base'],
                        'ligne' => $index + 1,
                        'champs' => $matched_fields,
                        'full_row' => $row
                    ];
                }
            }
        }

        $execution_time = round((microtime(true) - $start_time) * 1000, 2);
        $etat_audit = 'Succès';

        $details = json_encode([
            'table' => 'base_donnees',
            'requete' => $search_query,
            'mots clés' => $keywords,
            'resultats' => count($results),
            'temps execution' => $execution_time
        ], JSON_UNESCAPED_UNICODE);

        $audit_stmt = $con->prepare("
            INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit)
            VALUES (?, 'Recherche', 'Base Données', ?, NOW(), ?)
        ");
        $audit_stmt->execute([$user_id, $details, $etat_audit]);
        $audit_logged = true;

        // === RENDU HTML DES RÉSULTATS ===
        ob_start();
        ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">
                Résultats pour : <strong>"<?= htmlspecialchars($search_query) ?>"</strong>
            </h5>
            <div class="stats">
                <span class="badge bg-primary"><?= count($results) ?> résultat(s)</span>
                <span class="ms-2">en <?= $execution_time ?> ms</span>
                <span class="badge bg-success audit-badge ms-2">Audit OK</span>
            </div>
        </div>

        <?php if (empty($results)): ?>
            <div class="no-results">
                <i class="bi bi-search"></i>
                <p class="mb-0">Aucun résultat trouvé pour <strong>"<?= htmlspecialchars($search_query) ?>"</strong></p>
                <p class="text-muted">Essayez avec d'autres mots-clés.</p>
            </div>
        <?php else: ?>
            <div class="results-container">
                <?php foreach ($results as $i => $res): ?>
                    <div class="result-item" data-index="<?= $i ?>">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <strong>Table :</strong> <code><?= htmlspecialchars($res['table']) ?></code>
                                <span class="text-muted mx-2">•</span>
                                <strong>Base :</strong> <code><?= htmlspecialchars($res['base']) ?></code>
                                <span class="text-muted mx-2">•</span>
                                <strong>Ligne :</strong> <?= $res['ligne'] ?>
                            </div>
                            <small class="text-primary">Voir les détails</small>
                        </div>
                        <div class="mt-2 small">
                            <?php foreach ($res['champs'] as $field): ?>
                                <div class="mb-1">
                                    <i class="bi bi-check-circle-fill text-success"></i>
                                    <code><?= htmlspecialchars($field['field']) ?></code>:
                                    <?= str_ireplace(
                                        $keywords,
                                        array_map(fn($kw) => "<span class='match-highlight'>$kw</span>", $keywords),
                                        htmlspecialchars(substr($field['value'], 0, 150)) . (strlen($field['value']) > 150 ? '...' : '')
                                    ) ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php
        $html = ob_get_clean();

        echo json_encode([
            'success' => true,
            'html' => $html,
            'results' => $results,
            'keywords' => $keywords
        ]);
        exit;

    } catch (Exception $e) {
        $execution_time = round((microtime(true) - $start_time) * 1000, 2);
        $etat_audit = 'ERROR';
        $details = json_encode([
            'table' => 'base_donnees',
            'requete' => $search_query,
            'erreur' => $e->getMessage(),
            'temps execution' => $execution_time
        ], JSON_UNESCAPED_UNICODE);

        try {
            $audit_stmt = $con->prepare("
                INSERT INTO audits (utilisateur_id, action, module, details, date_action, etat_audit)
                VALUES (?, 'Recherche', 'Base Données', ?, NOW(), ?)
            ");
            $audit_stmt->execute([$user_id, $details, $etat_audit]);
        } catch (Exception $audit_e) {
            error_log("Échec audit : " . $audit_e->getMessage());
        }

        echo json_encode([
            'success' => false,
            'message' => 'Erreur de recherche : ' . $e->getMessage()
        ]);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Recherche</title>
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
            font-family: 'Google Sans', 'Segoe UI', sans-serif;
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
        .result-item {
            border-bottom: 1px solid #eee;
            padding: 16px 0;
            cursor: pointer;
            transition: background 0.2s;
            border-radius: 8px;
            margin: 0 -8px;
            padding: 12px 8px;
        }
        .result-item:hover {
            background-color: #f8f9fa;
        }
        .result-item:last-child {
            border-bottom: none;
        }
        .match-highlight {
            background-color: #fff3cd;
            padding: 2px 6px;
            border-radius: 4px;
            font-weight: 500;
        }
        .stats {
            font-size: 0.9rem;
            color: #5f6368;
        }
        .table-detail th {
            background-color: #f8f9fa;
            font-weight: 500;
        }
        .no-results {
            text-align: center;
            padding: 60px 20px;
            color: #5f6368;
        }
        .no-results i {
            font-size: 4rem;
            color: #dadce0;
            margin-bottom: 16px;
        }
        .audit-badge {
            font-size: 0.75rem;
            opacity: 0.8;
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
                    <input type="text" name="search_query" id="searchInput" placeholder="Rechercher par mot(s) clé(s)..." autocomplete="off" autofocus>
                    <button type="button" id="clearBtn" class="clear-btn">&times;</button>
                    <button type="submit" class="btn btn-search">Rechercher</button>
                </form>
                <small class="text-muted d-block text-center mt-3">
                    Séparez les mots par des espaces. La recherche est automatique.
                </small>
            </div>

            <div id="resultsContainer">
                <div class="text-center text-muted mt-5">
                    <i class="bi bi-search" style="font-size: 3rem; opacity: 0.3;"></i>
                    <p class="mt-3">Entrez un terme pour lancer la recherche</p>
                </div>
            </div>
        </div>
    </main>

    <!-- Modal Détail -->
    <div class="modal fade" id="detailModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header border-0 pb-2">
                    <h5 class="modal-title">Détail de la ligne</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body pt-2" id="detail-content"></div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        const form = document.getElementById('searchForm');
        const input = document.getElementById('searchInput');
        const clearBtn = document.getElementById('clearBtn');
        const resultsContainer = document.getElementById('resultsContainer');
        let timeout;
        let currentResults = [];
        let currentKeywords = [];

        input.addEventListener('input', () => {
            clearBtn.style.display = input.value ? 'block' : 'none';
        });

        clearBtn.addEventListener('click', () => {
            input.value = '';
            clearBtn.style.display = 'none';
            input.focus();
            resultsContainer.innerHTML = `
                <div class="text-center text-muted mt-5">
                    <i class="bi bi-search" style="font-size: 3rem; opacity: 0.3;"></i>
                    <p class="mt-3">Entrez un terme pour lancer la recherche</p>
                </div>
            `;
        });

        function performSearch() {
            const query = input.value.trim();
            if (query.length < 2) {
                resultsContainer.innerHTML = '<div class="text-center text-muted mt-4">Tapez au moins 2 caractères...</div>';
                return;
            }

            resultsContainer.innerHTML = '<div class="loading">Recherche en cours...</div>';

            fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'search_query=' + encodeURIComponent(query)
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    resultsContainer.innerHTML = `<div class="github-card">${data.html}</div>`;
                    currentResults = data.results;
                    currentKeywords = data.keywords;
                    attachClickEvents();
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
            timeout = setTimeout(performSearch, 400);
        });

        form.addEventListener('submit', e => {
            e.preventDefault();
            clearTimeout(timeout);
            performSearch();
        });

        function attachClickEvents() {
            document.querySelectorAll('.result-item').forEach(item => {
                item.addEventListener('click', function() {
                    const index = this.dataset.index;
                    const row = currentResults[index].full_row;
                    const table = currentResults[index].table;
                    const base = currentResults[index].base;
                    const ligne = currentResults[index].ligne;

                    let html = `
                        <div class="mb-3 text-muted small">
                            <strong>Table :</strong> <code>${table}</code> |
                            <strong>Base :</strong> <code>${base}</code> |
                            <strong>Ligne :</strong> ${ligne}
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered table-detail">
                                <thead>
                                    <tr>
                                        <th style="width: 30%;">Champ</th>
                                        <th>Valeur</th>
                                    </tr>
                                </thead>
                                <tbody>
                    `;

                    for (const [key, value] of Object.entries(row)) {
                        let displayValue = value === null ? '<em class="text-muted">null</em>' :
                                         (typeof value === 'object' ? '<em class="text-muted">objet</em>' :
                                         htmlspecialchars(String(value)));

                        if (currentKeywords.length > 0 && typeof value === 'string') {
                            displayValue = displayValue.replace(
                                new RegExp('(' + currentKeywords.map(escapeRegExp).join('|') + ')', 'gi'),
                                '<span class="match-highlight">$1</span>'
                            );
                        }

                        html += `<tr><td><code>${key}</code></td><td>${displayValue}</td></tr>`;
                    }

                    html += `</tbody></table></div>`;
                    document.getElementById('detail-content').innerHTML = html;
                    new bootstrap.Modal(document.getElementById('detailModal')).show();
                });
            });
        }

        function htmlspecialchars(str) {
            return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                      .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
        }

        function escapeRegExp(string) {
            return string.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        }

        input.focus();
    </script>
</body>
</html>
<?php ob_end_flush(); ?>