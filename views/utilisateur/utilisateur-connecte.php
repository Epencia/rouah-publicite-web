<?php
require 'database/database.php';
//session_start();

// --- Génération du token CSRF ---
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


// --- Gestion de la déconnexion forcée via POST ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deconnecter']) && isset($_POST['csrf_token'])) {
    if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Token invalide.";
    } else {
        $ref = trim($_POST['deconnecter']);
        try {
            // Récupérer la session en ligne
            $stmt = $con->prepare('
                SELECT date_connexion, heure_connexion 
                FROM visiteurs 
                WHERE reference = ? AND etat_connexion = "En ligne"
                ORDER BY id DESC LIMIT 1
            ');
            $stmt->execute([$ref]);
            $session = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($session) {
                $date_connexion = $session['date_connexion'];
                $heure_connexion = $session['heure_connexion'];

                $date_deconnexion = date('Y-m-d');
                $heure_deconnexion = date('H:i:s');

                // Calcul durée
                $start = new DateTime("$date_connexion $heure_connexion");
                $end = new DateTime("$date_deconnexion $heure_deconnexion");
                $interval = $start->diff($end);

                $duree_date = $interval->days;
                $duree_heure = ($interval->h > 0 ? $interval->h . 'h ' : '') . $interval->i . 'm';

                // Mise à jour
                $stmt = $con->prepare('
                    UPDATE visiteurs 
                    SET etat_connexion = "Hors ligne",
                        date_deconnexion = CURDATE(),
                        heure_deconnexion = CURTIME(),
                        duree_date = ?,
                        duree_heure = ?
                    WHERE reference = ? AND etat_connexion = "En ligne"
                    ORDER BY id DESC LIMIT 1
                ');
                $stmt->execute([$duree_date, $duree_heure, $ref]);
            }
        } catch (Exception $e) {
            error_log("Erreur déconnexion : " . $e->getMessage());
        }
    }
    // Régénérer le token
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    // --- Redirection sécurisée ---
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'];
$dir = dirname($_SERVER['PHP_SELF']);
$base = $protocol . $host . ($dir === '/' ? '' : rtrim($dir, '/'));

header("Location: $base/utilisateur/connecte");
    exit;
}

// --- Récupérer les utilisateurs connectés ---
try {
    $stmt = $con->prepare('
        SELECT v.*, u.nom_prenom, u.matricule, u.photo, u.role 
        FROM visiteurs v
        LEFT JOIN utilisateurs u ON (v.reference = u.utilisateur_id OR v.reference = u.matricule)
        WHERE v.etat_connexion = "En ligne"
        ORDER BY v.date_connexion DESC, v.heure_connexion DESC
    ');
    $stmt->execute();
    $connectes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Erreur : " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah | Utilisateurs Connectés</title>
    <?php include 'config/content.php'; ?>
    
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

        .user-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--light-border);
            margin-bottom: 16px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--light-border);
            margin-bottom: 24px;
        }

        .page-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--light-text);
        }

        .badge-online {
            background-color: #28a745;
            color: white;
            font-size: 0.75rem;
            padding: 4px 8px;
            border-radius: 12px;
        }

        .user-card {
            background: white;
            border: 1px solid var(--light-border);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .user-card:hover {
            border-color: var(--light-blue);
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(0,0,0,0.1);
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #e1e4e8;
        }

        .user-avatar-placeholder {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
        }

        .user-info h6 {
            margin: 0;
            font-weight: 600;
            color: var(--light-text);
        }

        .user-meta {
            font-size: 0.875rem;
            color: #586069;
            margin: 4px 0 0;
        }

        .connection-time {
            font-size: 0.8rem;
            color: #28a745;
            font-weight: 500;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #586069;
        }

        .empty-state i {
            font-size: 3rem;
            color: #d1d5da;
            margin-bottom: 16px;
        }

        .refresh-btn {
            background: none;
            border: 1px solid var(--light-border);
            border-radius: 6px;
            padding: 6px 10px;
            color: var(--light-text);
            font-size: 0.9rem;
        }

        .refresh-btn:hover {
            background-color: var(--light-hover);
            border-color: var(--light-blue);
        }

        .btn-deconnect {
            background-color: #cf222e;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 6px 12px;
            font-size: 0.8rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-deconnect:hover {
            background-color: #dc3545;
        }

        @media (max-width: 991.98px) {
            .github-main {
                margin-left: 0;
            }
            .github-card {
                width: 100%;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <main class="github-main">
        <div class="github-content">
            <div class="page-header">
                <div>
                    <h4 class="page-title mb-1">
                        <i class="bi bi-people-fill text-success"></i>
                        Utilisateurs Connectés
                    </h4>
                    <p class="text-muted mb-0">En temps réel • <?php echo count($connectes); ?> en ligne</p>
                </div>
                <button class="refresh-btn" onclick="location.reload()">
                    <i class="bi bi-arrow-clockwise"></i> Actualiser
                </button>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if (empty($connectes)): ?>
                <div class="empty-state">
                    <i class="bi bi-person-slash"></i>
                    <h5>Aucun utilisateur connecté</h5>
                    <p>Tous les utilisateurs sont actuellement hors ligne.</p>
                </div>
            <?php else: ?>
                <div class="connectes-list">
                    <?php foreach ($connectes as $user): ?>
                        <?php
                        $initiales = '';
                        if (!empty($user['nom_prenom'])) {
                            $parts = explode(' ', trim($user['nom_prenom']));
                            $initiales = mb_substr($parts[0], 0, 1);
                            if (count($parts) > 1) {
                                $initiales .= mb_substr(end($parts), 0, 1);
                            }
                            $initiales = strtoupper($initiales);
                        }

                        $photo = !empty($user['photo']) ? 'data:image/png;base64,' . base64_encode($user['photo']) : null;
                        $connecte_depuis = new DateTime($user['date_connexion'] . ' ' . $user['heure_connexion']);
                        $maintenant = new DateTime();
                        $duree = $connecte_depuis->diff($maintenant);
                        $temps = '';
                        if ($duree->days > 0) {
                            $temps = $duree->days . ' jour' . ($duree->days > 1 ? 's' : '');
                        } elseif ($duree->h > 0) {
                            $temps = $duree->h . 'h ' . $duree->i . 'm';
                        } else {
                            $temps = $duree->i . ' minute' . ($duree->i > 1 ? 's' : '');
                        }

                        $ref = $user['reference'];
                        ?>
                        <div class="user-card">
                            <div>
                                <?php if ($photo): ?>
                                    <img src="<?php echo $photo; ?>" alt="Avatar" class="user-avatar">
                                <?php else: ?>
                                    <div class="user-avatar-placeholder"><?php echo htmlspecialchars($initiales); ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="user-info flex-grow-1">
                                <h6>
                                    <?php echo htmlspecialchars($user['nom_prenom'] ?? 'Inconnu'); ?>
                                    <span class="badge-online">En ligne</span>
                                </h6>
                                <div class="user-meta">
                                    <span><i class="bi bi-person-badge"></i> <?php echo htmlspecialchars($user['matricule'] ?? $ref); ?></span>
                                    <span class="mx-2">•</span>
                                    <span><i class="bi bi-shield-fill"></i> <?php echo htmlspecialchars($user['role'] ?? 'N/A'); ?></span>
                                </div>
                                <div class="connection-time">
                                    <i class="bi bi-clock-history"></i>
                                    Connecté depuis <?php echo htmlspecialchars($temps); ?>
                                </div>
                            </div>
                            <div class="text-end">
                                <small class="text-muted d-block mb-2">
                                    <?php echo date('d/m H:i', strtotime($user['date_connexion'] . ' ' . $user['heure_connexion'])); ?>
                                </small>

                                <!-- Bouton POST avec confirmation -->
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Déconnecter cet utilisateur ?');">
                                    <input type="hidden" name="deconnecter" value="<?php echo htmlspecialchars($ref); ?>">
                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                    <button type="submit" class="btn-deconnect">
                                        <i class="bi bi-box-arrow-right"></i> Déconnecter
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Auto-refresh 30s -->
    <script>
        setTimeout(() => location.reload(), 30000);
    </script>

    
</body>
</html>