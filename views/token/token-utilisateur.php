<?php
////session_start();
require 'database/database.php';

try {
    // Récupérer les tokens groupés par utilisateur avec les informations utilisateur
    $stmt = $con->prepare('
        SELECT 
            u.utilisateur_id,
            u.nom_prenom,
            u.login,
            u.telephone,
            u.email,
            u.role,
            u.etat,
            COUNT(ut.id) as nombre_tokens,
            GROUP_CONCAT(ut.push_token SEPARATOR "|||") as tokens
        FROM utilisateurs u
        LEFT JOIN user_tokens ut ON u.utilisateur_id = ut.utilisateur_id
        GROUP BY u.utilisateur_id, u.nom_prenom, u.login, u.telephone, u.email, u.role, u.etat
        ORDER BY u.nom_prenom
    ');
    $stmt->execute();
    $users_tokens = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Statistiques générales
    $total_users = count($users_tokens);
    $users_with_tokens = 0;
    $total_tokens = 0;
    
    foreach ($users_tokens as $user) {
        if ($user['nombre_tokens'] > 0) {
            $users_with_tokens++;
            $total_tokens += $user['nombre_tokens'];
        }
    }
    
} catch (Exception $e) {
    $error = "Erreur lors du chargement des tokens: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Rouah | Tokens Utilisateurs</title>
    <?php include 'config/content.php'; ?>
    
</head>
<body>
    <?php include 'config/dashboard.php'; ?>

    <style>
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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            border-left: 4px solid;
            transition: transform 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card.total { border-left-color: #4e73df; }
        .stat-card.with-tokens { border-left-color: #1cc88a; }
        .stat-card.without-tokens { border-left-color: #e74a3b; }
        .stat-card.tokens { border-left-color: #f6c23e; }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--light-text);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.9rem;
            color: var(--light-text-secondary);
            text-transform: uppercase;
            font-weight: 600;
        }

        .stat-icon {
            font-size: 2rem;
            opacity: 0.7;
            margin-bottom: 15px;
        }

        .user-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            border-left: 4px solid #4e73df;
        }

        .user-card.no-tokens {
            border-left-color: #e74a3b;
            opacity: 0.7;
        }

        .user-header {
            display: flex;
            justify-content: between;
            align-items: start;
            margin-bottom: 15px;
            gap: 15px;
        }

        .user-info {
            flex: 1;
        }

        .user-name {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--light-text);
        }

        .user-details {
            color: var(--light-text-secondary);
            font-size: 0.9rem;
        }

        .token-badge {
            background: #f6c23e;
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .token-list {
            background: var(--light-hover);
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
        }

        .token-item {
            background: white;
            border: 1px solid var(--light-border);
            border-radius: 6px;
            padding: 12px;
            margin-bottom: 8px;
            font-family: monospace;
            font-size: 0.85rem;
            word-break: break-all;
            display: flex;
            justify-content: between;
            align-items: center;
        }

        .token-item:last-child {
            margin-bottom: 0;
        }

        .copy-btn {
            background: none;
            border: 1px solid var(--light-border);
            border-radius: 4px;
            padding: 4px 8px;
            font-size: 0.75rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .copy-btn:hover {
            background: var(--light-blue);
            color: white;
            border-color: var(--light-blue);
        }

        .no-tokens-message {
            text-align: center;
            color: var(--light-text-secondary);
            font-style: italic;
            padding: 20px;
        }

        .search-box {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }

        .filter-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filter-btn {
            background: white;
            border: 1px solid var(--light-border);
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .filter-btn.active {
            background: var(--light-blue);
            color: white;
            border-color: var(--light-blue);
        }

        .filter-btn:hover {
            background: var(--light-hover);
        }

        @media (max-width: 991.98px) {
            .github-main {
                margin-left: 0;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .user-header {
                flex-direction: column;
            }
        }

        @media (max-width: 576px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .github-content {
                padding: 16px;
            }
        }
    </style>

    <main class="github-main">
        <div class="github-content">
            <div class="github-header">
                <h4 class="mb-2">Tokens Utilisateurs</h4>
                <p class="text-muted mb-0">Liste des tokens push groupés par utilisateur</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Cartes de statistiques -->
            <div class="stats-grid">
                <div class="stat-card total">
                    <div class="stat-icon text-primary">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_users; ?></div>
                    <div class="stat-label">Utilisateurs Total</div>
                </div>

                <div class="stat-card with-tokens">
                    <div class="stat-icon text-success">
                        <i class="bi bi-check-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo $users_with_tokens; ?></div>
                    <div class="stat-label">Avec Tokens</div>
                </div>

                <div class="stat-card without-tokens">
                    <div class="stat-icon text-danger">
                        <i class="bi bi-x-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_users - $users_with_tokens; ?></div>
                    <div class="stat-label">Sans Tokens</div>
                </div>

                <div class="stat-card tokens">
                    <div class="stat-icon text-warning">
                        <i class="bi bi-key"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_tokens; ?></div>
                    <div class="stat-label">Tokens Total</div>
                </div>
            </div>

            <!-- Barre de recherche et filtres -->
            <div class="search-box">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="searchInput" class="form-label">Rechercher un utilisateur</label>
                            <input type="text" class="form-control" id="searchInput" placeholder="Nom, email, téléphone...">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Filtrer par statut</label>
                        <div class="filter-buttons">
                            <button class="filter-btn active" data-filter="all">Tous (<?php echo $total_users; ?>)</button>
                            <button class="filter-btn" data-filter="with-tokens">Avec tokens (<?php echo $users_with_tokens; ?>)</button>
                            <button class="filter-btn" data-filter="without-tokens">Sans tokens (<?php echo $total_users - $users_with_tokens; ?>)</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Liste des utilisateurs avec leurs tokens -->
            <div id="usersList">
                <?php if (empty($users_tokens)): ?>
                    <div class="alert alert-info text-center">
                        <i class="bi bi-info-circle me-2"></i>Aucun utilisateur trouvé dans la base de données.
                    </div>
                <?php else: ?>
                    <?php foreach ($users_tokens as $user): ?>
                        <div class="user-card <?php echo $user['nombre_tokens'] == 0 ? 'no-tokens' : ''; ?>" 
                             data-user-id="<?php echo htmlspecialchars($user['utilisateur_id']); ?>"
                             data-has-tokens="<?php echo $user['nombre_tokens'] > 0 ? 'true' : 'false'; ?>">
                            
                            <div class="user-header">
                                <div class="user-info">
                                    <div class="user-name">
                                        <?php echo htmlspecialchars($user['nom_prenom']); ?>
                                        <?php if ($user['nombre_tokens'] > 0): ?>
                                            <span class="token-badge ms-2">
                                                <i class="bi bi-key me-1"></i><?php echo $user['nombre_tokens']; ?> token(s)
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="user-details">
                                        <span class="me-3"><i class="bi bi-person me-1"></i><?php echo htmlspecialchars($user['login']); ?></span>
                                        <span class="me-3"><i class="bi bi-telephone me-1"></i><?php echo htmlspecialchars($user['telephone'] ?? 'Non renseigné'); ?></span>
                                        <span class="me-3"><i class="bi bi-envelope me-1"></i><?php echo htmlspecialchars($user['email'] ?? 'Non renseigné'); ?></span>
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($user['role']); ?></span>
                                        <span class="badge <?php echo $user['etat'] === 'Actif' ? 'bg-success' : 'bg-danger'; ?> ms-1">
                                            <?php echo htmlspecialchars($user['etat']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <?php if ($user['nombre_tokens'] > 0 && !empty($user['tokens'])): ?>
                                <div class="token-list">
                                    <h6 class="mb-3">Tokens Push :</h6>
                                    <?php 
                                    $tokens = explode('|||', $user['tokens']);
                                    foreach ($tokens as $index => $token): 
                                        if (!empty(trim($token))):
                                    ?>
                                        <div class="token-item">
                                            <span class="token-text"><?php echo htmlspecialchars($token); ?></span>
                                            <button class="copy-btn" data-token="<?php echo htmlspecialchars($token); ?>">
                                                <i class="bi bi-clipboard me-1"></i>Copier
                                            </button>
                                        </div>
                                    <?php 
                                        endif;
                                    endforeach; 
                                    ?>
                                </div>
                            <?php elseif ($user['nombre_tokens'] == 0): ?>
                                <div class="no-tokens-message">
                                    <i class="bi bi-key me-2"></i>Cet utilisateur n'a aucun token push enregistré.
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        // Fonction de recherche
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const userCards = document.querySelectorAll('.user-card');
            
            userCards.forEach(card => {
                const userName = card.querySelector('.user-name').textContent.toLowerCase();
                const userDetails = card.querySelector('.user-details').textContent.toLowerCase();
                const userTokens = card.querySelector('.token-text') ? card.querySelector('.token-text').textContent.toLowerCase() : '';
                
                if (userName.includes(searchTerm) || userDetails.includes(searchTerm) || userTokens.includes(searchTerm)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });

        // Fonction de filtrage
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                // Retirer la classe active de tous les boutons
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                // Ajouter la classe active au bouton cliqué
                this.classList.add('active');
                
                const filter = this.getAttribute('data-filter');
                const userCards = document.querySelectorAll('.user-card');
                
                userCards.forEach(card => {
                    const hasTokens = card.getAttribute('data-has-tokens') === 'true';
                    
                    switch(filter) {
                        case 'all':
                            card.style.display = 'block';
                            break;
                        case 'with-tokens':
                            card.style.display = hasTokens ? 'block' : 'none';
                            break;
                        case 'without-tokens':
                            card.style.display = !hasTokens ? 'block' : 'none';
                            break;
                    }
                });
            });
        });

        // Fonction de copie des tokens
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('copy-btn') || e.target.closest('.copy-btn')) {
                const button = e.target.classList.contains('copy-btn') ? e.target : e.target.closest('.copy-btn');
                const token = button.getAttribute('data-token');
                
                navigator.clipboard.writeText(token).then(() => {
                    // Animation de succès
                    const originalText = button.innerHTML;
                    button.innerHTML = '<i class="bi bi-check me-1"></i>Copié!';
                    button.style.background = '#1cc88a';
                    button.style.color = 'white';
                    button.style.borderColor = '#1cc88a';
                    
                    setTimeout(() => {
                        button.innerHTML = originalText;
                        button.style.background = '';
                        button.style.color = '';
                        button.style.borderColor = '';
                    }, 2000);
                }).catch(err => {
                    console.error('Erreur lors de la copie: ', err);
                    alert('Erreur lors de la copie du token');
                });
            }
        });

        // Fonction pour exporter la liste des tokens
        function exportTokens() {
            const users = <?php echo json_encode($users_tokens); ?>;
            let csvContent = "data:text/csv;charset=utf-8,";
            
            // En-tête CSV
            csvContent += "Nom;Login;Email;Téléphone;Rôle;État;Nombre de Tokens;Tokens\n";
            
            // Données
            users.forEach(user => {
                const tokens = user['tokens'] ? user['tokens'].replace(/"/g, '""').replace(/\|\|\|/g, ', ') : '';
                const row = [
                    `"${user['nom_prenom']}"`,
                    `"${user['login']}"`,
                    `"${user['email'] || ''}"`,
                    `"${user['telephone'] || ''}"`,
                    `"${user['role']}"`,
                    `"${user['etat']}"`,
                    user['nombre_tokens'],
                    `"${tokens}"`
                ].join(';');
                
                csvContent += row + "\n";
            });
            
            // Téléchargement
            const encodedUri = encodeURI(csvContent);
            const link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", "tokens_utilisateurs_<?php echo date('Y-m-d'); ?>.csv");
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        // Ajouter le bouton d'export si nécessaire
        const exportButton = document.createElement('button');
        exportButton.className = 'btn github-btn';
        exportButton.innerHTML = '<i class="bi bi-download me-2"></i>Exporter en CSV';
        exportButton.onclick = exportTokens;
        document.querySelector('.github-header').appendChild(exportButton);
    </script>

    
</body>
</html>