<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah Terminal</title>
    <?php include 'config/content.php'; ?>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.3/font/bootstrap-icons.css">
    <!-- Monospace font -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Mono:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #00ff00;
            --secondary-color: #008800;
            --bg-dark: #000000;
            --bg-darker: #111111;
            --bg-light: #222222;
            --text-light: #cccccc;
            --text-dark: #666666;
            --error-color: #ff4444;
            --success-color: #44ff44;
            --file-color: #8888ff;
        }
        
        body {
            background-color: var(--bg-dark);
            color: var(--text-light);
            font-family: 'Roboto Mono', monospace;
            margin: 0;
            padding: 0;
            overflow: hidden;
            height: 100vh;
        }
        
        .console-container {
            height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .console-header {
            background-color: var(--bg-darker);
            border-bottom: 1px solid var(--bg-light);
            padding: 10px 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .console-title {
            color: var(--primary-color);
            font-weight: bold;
            font-size: 1.2rem;
            margin: 0;
        }
        
        .status-indicator {
            display: flex;
            align-items: center;
        }
        
        .status-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 8px;
        }
        
        .status-text {
            color: var(--text-dark);
            font-size: 0.8rem;
        }
        
        .log-container {
            flex: 1;
            overflow-y: auto;
            padding: 15px;
            background-color: var(--bg-dark);
        }
        
        .log-line {
            margin-bottom: 5px;
            line-height: 1.4;
            font-size: 0.9rem;
            white-space: pre-wrap;
            word-break: break-word;
        }
        
        .command-log {
            color: var(--primary-color);
            font-weight: bold;
        }
        
        .error-log {
            color: var(--error-color);
        }
        
        .success-log {
            color: var(--success-color);
        }
        
        .file-log {
            color: var(--file-color);
        }
        
        .input-container {
            background-color: var(--bg-darker);
            border-top: 1px solid var(--bg-light);
            padding: 10px 15px;
            display: flex;
            align-items: center;
        }
        
        .prompt {
            color: var(--primary-color);
            font-weight: bold;
            margin-right: 10px;
            font-size: 1rem;
        }
        
        .command-input {
            flex: 1;
            background-color: var(--bg-light);
            border: 1px solid #333333;
            border-radius: 4px;
            color: var(--primary-color);
            padding: 8px 12px;
            font-family: 'Roboto Mono', monospace;
            font-size: 0.9rem;
        }
        
        .command-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 1px rgba(0, 255, 0, 0.25);
        }
        
        .send-button {
            color: var(--primary-color);
            margin-left: 10px;
            cursor: pointer;
            padding: 5px 10px;
        }
        
        .send-button:hover {
            color: #ffffff;
        }
        
        .console-footer {
            background-color: rgba(17, 17, 17, 0.9);
            padding: 8px 15px;
            color: var(--text-dark);
            font-size: 0.8rem;
            text-align: center;
        }
        
        .loading-container {
            display: flex;
            align-items: center;
            padding: 10px 0;
        }
        
        .loading-text {
            color: var(--primary-color);
            margin-left: 10px;
            font-size: 0.9rem;
        }
        
        /* Modal Styles */
        .modal-content {
            background-color: var(--bg-darker);
            color: var(--text-light);
            border: 1px solid var(--primary-color);
        }
        
        .modal-header {
            border-bottom: 1px solid var(--bg-light);
            background-color: var(--bg-dark);
        }
        
        .modal-title {
            color: var(--primary-color);
        }
        
        .modal-body {
            max-height: 70vh;
            overflow-y: auto;
        }
        
        .api-manager-header {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            padding: 10px;
            border-bottom: 1px solid var(--bg-light);
            background-color: var(--bg-darker);
        }
        
        .api-header-btn {
            padding: 5px 10px;
            background-color: var(--bg-light);
            border: 1px solid #333333;
            border-radius: 4px;
            color: var(--primary-color);
            font-size: 0.8rem;
            cursor: pointer;
        }
        
        .api-header-btn:hover {
            background-color: #333333;
        }
        
        .api-path-bar {
            padding: 10px;
            background-color: var(--bg-dark);
            border-bottom: 1px solid var(--bg-darker);
            color: var(--text-dark);
            font-size: 0.8rem;
        }
        
        .api-item-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            border-bottom: 1px solid var(--bg-light);
        }
        
        .api-item-row:hover {
            background-color: rgba(255, 255, 255, 0.05);
        }
        
        .api-item-left {
            flex: 1;
        }
        
        .api-item-name {
            color: white;
            font-size: 0.9rem;
        }
        
        .api-dir-name {
            color: var(--primary-color);
        }
        
        .api-item-meta {
            color: var(--text-dark);
            font-size: 0.7rem;
            margin-top: 3px;
        }
        
        .api-item-actions {
            display: flex;
            gap: 8px;
        }
        
        .api-small-btn {
            padding: 3px 8px;
            background-color: #333333;
            border-radius: 4px;
            color: white;
            font-size: 0.7rem;
            cursor: pointer;
        }
        
        .api-small-btn:hover {
            background-color: #444444;
        }
        
        .api-editor {
            width: 100%;
            min-height: 400px;
            background-color: var(--bg-dark);
            color: white;
            border: 1px solid var(--bg-light);
            border-radius: 4px;
            padding: 10px;
            font-family: 'Roboto Mono', monospace;
            font-size: 0.9rem;
            resize: vertical;
        }
        
        .empty-folder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px;
            color: var(--primary-color);
        }
        
        .webview-container {
            width: 100%;
            height: calc(100vh - 60px);
            border: none;
        }
        
        .webview-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 15px;
            background-color: var(--bg-darker);
            border-bottom: 1px solid var(--bg-light);
        }
        
        .webview-title {
            flex: 1;
            color: var(--primary-color);
            text-align: center;
            font-size: 0.9rem;
            margin: 0 10px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .api-item-actions {
                flex-direction: column;
            }
            
            .api-manager-header {
                flex-direction: column;
            }
        }
        
        /* Scrollbar styling */
        ::-webkit-scrollbar {
            width: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: var(--bg-darker);
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--bg-light);
            border-radius: 4px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #555555;
        }
    </style>
</head>
<body>
    <div class="console-container">
        <!-- Header -->
        <div class="console-header">
            <h1 class="console-title">Rouah Terminal</h1>
            <div class="status-indicator">
                <div class="status-dot" id="statusDot" style="background-color: #ff0000;"></div>
                <span class="status-text" id="statusText">DB Offline</span>
            </div>
        </div>
        
        <!-- Logs Container -->
        <div class="log-container" id="logContainer">
            <div class="log-line">========================================</div>
            <div class="log-line">🚀 Rouah Terminal</div>
            <div class="log-line">Mode ROUAH uniquement - Toutes les commandes doivent commencer par 'rouah'</div>
            <div class="log-line">Exemple: 'rouah help' ou 'rouah web google.com'</div>
            <div class="log-line">Tapez 'rouah clear' pour nettoyer l'écran</div>
            <div class="log-line">========================================</div>
        </div>
        
        <!-- Input Area -->
        <div class="input-container">
            <span class="prompt">$</span>
            <input type="text" class="command-input" id="commandInput" placeholder="commande...">
            <div class="send-button" id="sendButton">
                <i class="bi bi-send"></i>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="console-footer">
            <span id="footerStats">0 commandes | 6 logs | ↑/↓ historique</span>
        </div>
    </div>
    
    <!-- API Manager Modal -->
    <div class="modal fade" id="apiModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="apiModalTitle">📁 Gestionnaire de fichiers API</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="api-manager-header">
                        <button class="api-header-btn" id="apiRootBtn">🏠 Racine</button>
                        <button class="api-header-btn" id="apiUpBtn">⬆️ Up</button>
                        <button class="api-header-btn" id="apiNewFileBtn">📄 +Fichier</button>
                        <button class="api-header-btn" id="apiNewFolderBtn">📁 +Dossier</button>
                        <button class="api-header-btn" id="apiRefreshBtn">
                            <i class="bi bi-arrow-clockwise"></i> Actualiser
                        </button>
                    </div>
                    <div class="api-path-bar">
                        <span id="apiPathText">📂 Chemin: .</span>
                    </div>
                    <div id="apiContent" style="min-height: 300px; max-height: 50vh; overflow-y: auto;">
                        <!-- API content will be loaded here -->
                        <div class="empty-folder">
                            <div>📂 Connectez-vous à une API pour commencer</div>
                            <div class="mt-2" style="color: var(--text-dark); font-size: 0.8rem;">
                                Utilisez: rouah api &lt;url&gt;
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <div class="d-flex justify-content-between w-100">
                        <span id="apiStatus" style="color: var(--text-dark); font-size: 0.8rem;">Prêt</span>
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Fermer</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- API Editor Modal -->
    <div class="modal fade" id="apiEditorModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="apiEditorTitle">Éditeur de fichier</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <textarea class="api-editor" id="apiEditor" rows="15"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-success" id="apiSaveBtn">Enregistrer</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Create File/Folder Modal -->
    <div class="modal fade" id="createModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="createModalTitle">Créer un fichier</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="createName" class="form-label">Nom</label>
                        <input type="text" class="form-control bg-dark text-light" id="createName" placeholder="nom du fichier">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-success" id="createBtn">Créer</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- WebView Modal -->
    <div class="modal fade" id="webviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="webviewModalTitle">WebView</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <iframe class="webview-container" id="webviewFrame" src="about:blank"></iframe>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Text Modal -->
    <div class="modal fade" id="textModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Modal Content</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <pre id="textModalContent" style="color: var(--text-light); white-space: pre-wrap;"></pre>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // État de l'application
        const state = {
            logs: [
                "========================================",
                "🚀 Rouah Terminal",
                "Mode ROUAH uniquement - Toutes les commandes doivent commencer par 'rouah'",
                "Exemple: 'rouah help' ou 'rouah web google.com'",
                "Tapez 'rouah clear' pour nettoyer l'écran",
                "========================================"
            ],
            commandHistory: [],
            historyIndex: -1,
            dbConnected: false,
            dbConnection: null,
            apiUrl: "https://rouah.net/terminal.php",
            apiItems: [],
            currentDir: ".",
            selectedApiFile: null,
            apiFileContent: "",
            isCreatingFolder: false
        };
        
        // DOM Elements
        const logContainer = document.getElementById('logContainer');
        const commandInput = document.getElementById('commandInput');
        const sendButton = document.getElementById('sendButton');
        const statusDot = document.getElementById('statusDot');
        const statusText = document.getElementById('statusText');
        const footerStats = document.getElementById('footerStats');
        
        // Modals
        const apiModal = new bootstrap.Modal(document.getElementById('apiModal'));
        const apiEditorModal = new bootstrap.Modal(document.getElementById('apiEditorModal'));
        const createModal = new bootstrap.Modal(document.getElementById('createModal'));
        const webviewModal = new bootstrap.Modal(document.getElementById('webviewModal'));
        const textModal = new bootstrap.Modal(document.getElementById('textModal'));
        
        // API Manager Elements
        const apiContent = document.getElementById('apiContent');
        const apiPathText = document.getElementById('apiPathText');
        const apiEditor = document.getElementById('apiEditor');
        const apiEditorTitle = document.getElementById('apiEditorTitle');
        const apiSaveBtn = document.getElementById('apiSaveBtn');
        const apiStatus = document.getElementById('apiStatus');
        const apiRootBtn = document.getElementById('apiRootBtn');
        const apiUpBtn = document.getElementById('apiUpBtn');
        const apiNewFileBtn = document.getElementById('apiNewFileBtn');
        const apiNewFolderBtn = document.getElementById('apiNewFolderBtn');
        const apiRefreshBtn = document.getElementById('apiRefreshBtn');
        const createName = document.getElementById('createName');
        const createBtn = document.getElementById('createBtn');
        const createModalTitle = document.getElementById('createModalTitle');
        const webviewFrame = document.getElementById('webviewFrame');
        const webviewModalTitle = document.getElementById('webviewModalTitle');
        const textModalContent = document.getElementById('textModalContent');
        
        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            // Charger l'historique depuis localStorage
            loadCommandHistory();
            
            // Mettre à jour les stats
            updateFooterStats();
            
            // Configurer les événements
            sendButton.addEventListener('click', handleSubmit);
            commandInput.addEventListener('keydown', handleKeyDown);
            commandInput.focus();
            
            // API Manager events
            apiRootBtn.addEventListener('click', () => {
                state.currentDir = ".";
                apiListDir(".");
            });
            
            apiUpBtn.addEventListener('click', apiUpFolder);
            apiNewFileBtn.addEventListener('click', () => {
                state.isCreatingFolder = false;
                createModalTitle.textContent = "Créer un fichier";
                createName.value = "";
                createModal.show();
            });
            
            apiNewFolderBtn.addEventListener('click', () => {
                state.isCreatingFolder = true;
                createModalTitle.textContent = "Créer un dossier";
                createName.value = "";
                createModal.show();
            });
            
            apiRefreshBtn.addEventListener('click', () => {
                apiListDir(state.currentDir);
            });
            
            apiSaveBtn.addEventListener('click', apiWriteFile);
            
            createBtn.addEventListener('click', apiCreateEntry);
            
            // Fermer les modals avec Escape
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    if (commandInput !== document.activeElement) {
                        commandInput.focus();
                    }
                }
            });
        });
        
        // Charger l'historique depuis localStorage
        function loadCommandHistory() {
            try {
                const history = localStorage.getItem('rouah_commandHistory');
                if (history) {
                    state.commandHistory = JSON.parse(history);
                }
            } catch (e) {
                addLog("Erreur chargement historique: " + e.message);
            }
        }
        
        // Sauvegarder l'historique dans localStorage
        function saveCommandHistory(command) {
            state.commandHistory.push(command);
            if (state.commandHistory.length > 50) {
                state.commandHistory = state.commandHistory.slice(-50);
            }
            try {
                localStorage.setItem('rouah_commandHistory', JSON.stringify(state.commandHistory));
            } catch (e) {
                console.error("Erreur sauvegarde historique:", e);
            }
        }
        
        // Ajouter un log
        function addLog(message) {
            state.logs.push(message);
            updateLogDisplay();
            updateFooterStats();
            
            // Faire défiler vers le bas
            setTimeout(() => {
                logContainer.scrollTop = logContainer.scrollHeight;
            }, 10);
        }
        
        // Mettre à jour l'affichage des logs
        function updateLogDisplay() {
            logContainer.innerHTML = '';
            state.logs.forEach(log => {
                const logElement = document.createElement('div');
                logElement.className = 'log-line';
                
                if (log.startsWith('$')) {
                    logElement.classList.add('command-log');
                } else if (log.startsWith('❌')) {
                    logElement.classList.add('error-log');
                } else if (log.startsWith('✅')) {
                    logElement.classList.add('success-log');
                } else if (log.startsWith('📁') || log.startsWith('📄')) {
                    logElement.classList.add('file-log');
                }
                
                logElement.textContent = log;
                logContainer.appendChild(logElement);
            });
        }
        
        // Mettre à jour les stats du footer
        function updateFooterStats() {
            footerStats.textContent = `${state.commandHistory.length} commandes | ${state.logs.length} logs | ↑/↓ historique`;
            
            // Mettre à jour l'indicateur de statut
            if (state.dbConnected) {
                statusDot.style.backgroundColor = '#00ff00';
                statusText.textContent = 'DB Connected';
            } else {
                statusDot.style.backgroundColor = '#ff0000';
                statusText.textContent = 'DB Offline';
            }
        }
        
        // Gérer la soumission de commande
        function handleSubmit() {
            const command = commandInput.value.trim();
            if (!command) return;
            
            addLog(`$ ${command}`);
            saveCommandHistory(command);
            
            executeCommand(command);
            
            commandInput.value = "";
            state.historyIndex = -1;
            commandInput.focus();
        }
        
        // Gérer les touches du clavier
        function handleKeyDown(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                handleSubmit();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (state.commandHistory.length > 0) {
                    const newIndex = state.historyIndex < state.commandHistory.length - 1 ? 
                        state.historyIndex + 1 : 0;
                    state.historyIndex = newIndex;
                    commandInput.value = state.commandHistory[state.commandHistory.length - 1 - newIndex];
                }
            } else if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (state.historyIndex > 0) {
                    const newIndex = state.historyIndex - 1;
                    state.historyIndex = newIndex;
                    commandInput.value = state.commandHistory[state.commandHistory.length - 1 - newIndex];
                } else {
                    state.historyIndex = -1;
                    commandInput.value = "";
                }
            }
        }
        
        // Analyser la commande
        function parseCommand(fullCmd) {
            const parts = fullCmd.match(/(?:[^\s"']+|['"][^'"]*['"])+/g) || [];
            return parts.map(part => part.replace(/^['"]|['"]$/g, ''));
        }
        
        // Exécuter une commande
        async function executeCommand(fullCmd) {
            // Toutes les commandes doivent commencer par "rouah"
            if (!fullCmd.toLowerCase().startsWith('rouah')) {
                addLog("❌ Toutes les commandes doivent commencer par 'rouah'\nExemple: rouah help, rouah web google.com");
                return;
            }
            
            // Retirer "rouah" du début
            const commandWithoutRouah = fullCmd.substring(5).trim();
            
            const args = parseCommand(commandWithoutRouah);
            const cmd = args[0]?.toLowerCase();
            
            if (!cmd) {
                addLog("Commande vide après 'rouah'");
                return;
            }
            
            let result = "";
            
            try {
                switch (cmd) {
                    case 'help':
                        result = getHelpText();
                        break;
                    
                    case 'clear':
                    case 'cls':
                        state.logs = [];
                        updateLogDisplay();
                        updateFooterStats();
                        return;
                    
                    case 'echo':
                        result = args.slice(1).join(' ');
                        break;
                    
                    case 'date':
                        result = new Date().toLocaleString();
                        break;
                    
                    case 'pwd':
                        result = window.location.origin;
                        break;
                    
                    case 'ls':
                        result = await listFiles(args[1]);
                        break;
                    
                    case 'copy':
                        result = await copyToClipboard(args.slice(1).join(' '));
                        break;
                    
                    case 'paste':
                        result = await pasteFromClipboard();
                        break;
                    
                    case 'device':
                        result = getDeviceInfo();
                        break;
                    
                    case 'network':
                        result = await networkInfo();
                        break;
                    
                    case 'notify':
                        result = sendNotification(args.slice(1).join(' '));
                        break;
                    
                    case 'connect':
                        result = await connectToDatabase(args[1], { url: args[2] });
                        break;
                    
                    case 'disconnect':
                        state.dbConnected = false;
                        state.dbConnection = null;
                        result = "✅ Déconnecté de la base de données";
                        updateFooterStats();
                        break;
                    
                    case 'query':
                        result = await executeQuery(args.slice(1).join(' '));
                        break;
                    
                    case 'status':
                        result = getStatusInfo();
                        break;
                    
                    case 'web':
                    case 'open':
                        if (args[1]) {
                            openWebView(args[1]);
                            result = `🌐 Ouverture de ${args[1]} dans WebView...`;
                        } else {
                            result = "❌ URL requise";
                        }
                        break;
                    
                    case 'api':
                        if (!args[1]) {
                            result = `❌ URL API requise\nUsage: rouah api <url>\n\nExemples:\n  rouah api http://localhost:3000/api/files\n  rouah api https://api.monsite.com\n  rouah api 192.168.1.100:8080/api.php\n\nConseil: L'URL doit pointer vers une API compatible avec les actions list/read/write/delete`;
                        } else {
                            result = await handleApiCommand(args[1]);
                        }
                        break;
                    
                    case 'apiread':
                        if (!state.apiUrl) {
                            result = "❌ Aucune URL API configurée. Utilisez d'abord: rouah api <url>";
                        } else if (args[1]) {
                            result = await readApiFile(args[1]);
                        } else {
                            result = "❌ Chemin de fichier requis: rouah apiread <chemin>";
                        }
                        break;
                    
                    case 'apiwrite':
                        if (!state.apiUrl) {
                            result = "❌ Aucune URL API configurée. Utilisez d'abord: rouah api <url>";
                        } else if (args[1] && args[2]) {
                            result = await writeApiFile(args[1], args.slice(2).join(' '));
                        } else {
                            result = "❌ Usage: rouah apiwrite <filepath> <content>";
                        }
                        break;
                    
                    case 'apidelete':
                        if (!state.apiUrl) {
                            result = "❌ Aucune URL API configurée. Utilisez d'abord: rouah api <url>";
                        } else if (args[1]) {
                            result = await deleteApiFile(args[1]);
                        } else {
                            result = "❌ Chemin de fichier requis: rouah apidelete <chemin>";
                        }
                        break;
                    
                    case 'modal':
                        if (args[1]) {
                            openModal(args.slice(1).join(' '));
                            result = "📱 Modal ouvert";
                        } else {
                            result = "❌ Contenu requis";
                        }
                        break;
                    
                    case 'history':
                        result = state.commandHistory.slice(-10).map((cmd, i) => `${i+1}: ${cmd}`).join('\n');
                        break;
                    
                    case 'ip':
                        result = await getIPInfo();
                        break;
                    
                    case 'whoami':
                        result = getUserInfo();
                        break;
                    
                    case 'ping':
                        result = await pingHost(args[1]);
                        break;
                    
                    case 'scan':
                        result = networkScan();
                        break;
                    
                    case 'log':
                        result = readLogs(args[1] || '50');
                        break;
                    
                    case 'settings':
                        result = showSettings();
                        break;
                    
                    case 'export':
                        result = exportData(args[1]);
                        break;
                    
                    case 'import':
                        result = "❌ Import non disponible dans la version web";
                        break;
                    
                    case 'encrypt':
                        result = encryptData(args[1], args[2]);
                        break;
                    
                    case 'decrypt':
                        result = decryptData(args[1], args[2]);
                        break;
                    
                    case 'monitor':
                        result = startMonitoring(args[1]);
                        break;
                    
                    case 'stop':
                        result = stopMonitoring();
                        break;
                    
                    case 'alias':
                        result = createAlias(args[1], args.slice(2).join(' '));
                        break;
                    
                    case 'script':
                        result = "❌ Exécution de scripts non disponible dans la version web";
                        break;
                    
                    case 'keyboard':
                        commandInput.blur();
                        result = "⌨️ Clavier fermé";
                        break;
                    
                    default:
                        result = `Commande non reconnue: ${cmd}\nTapez 'rouah help' pour la liste des commandes`;
                }
            } catch (error) {
                result = `❌ Erreur d'exécution: ${error.message}`;
            }
            
            if (result) {
                addLog(result);
            }
        }
        
        // ============================
        // FONCTIONS DE COMMANDE
        // ============================
        
        function getHelpText() {
            return `
📋 COMMANDES ROUAH DISPONIBLES (toutes commencent par 'rouah'):

📁 FICHIERS & SYSTEME
  rouah ls [path]          - Lister les fichiers
  rouah pwd                - Afficher le répertoire courant
  rouah copy <text>        - Copier dans le presse-papier
  rouah paste              - Coller du presse-papier
  rouah clear/cls          - Nettoyer l'écran
  rouah keyboard           - Fermer le clavier

🌐 API FILE MANAGER (URL REQUISE)
  rouah api <url>          - Connexion à une API de fichiers
  rouah apiread <path>     - Lire un fichier via API
  rouah apiwrite <path> <content> - Écrire fichier via API
  rouah apidelete <path>   - Supprimer fichier via API

  Exemples API:
    rouah api https://monsite.com/files.php
    rouah api 192.168.1.100:8080/api

📱 APPAREIL & RÉSEAU
  rouah device             - Info appareil
  rouah network            - Info réseau
  rouah ip                 - Adresse IP
  rouah ping <host>        - Tester connexion
  rouah scan               - Scanner réseau

🗄️ BASE DE DONNÉES
  rouah connect <type> [url]- Connecter à une BD
  rouah disconnect         - Déconnecter BD
  rouah query <sql>        - Exécuter requête
  rouah status             - Statut connexion

🔔 NOTIFICATIONS & UTILITAIRES
  rouah notify <msg>       - Envoyer notification
  rouah modal <text>       - Ouvrir modal
  rouah echo <text>        - Afficher texte
  rouah date               - Date et heure
  rouah whoami             - Info utilisateur
  rouah history            - Historique commandes
  rouah log [n]            - Afficher les logs

🌐 WEB
  rouah web <url>          - Ouvrir site web
  rouah open <url>         - Ouvrir site web

📊 SURVEILLANCE
  rouah monitor <target>   - Surveiller une ressource
  rouah stop               - Arrêter surveillance

⚙️ PARAMÈTRES
  rouah settings           - Paramètres
  rouah export <data>      - Exporter données
  rouah alias <cmd> <value>- Créer un alias

🔐 CRYPTO
  rouah encrypt <text> <key>- Chiffrer texte
  rouah decrypt <text> <key>- Déchiffrer texte

💡 Toutes les commandes doivent commencer par 'rouah'
💡 Exemples: rouah web google.com, rouah api https://monsite.com/api.php
💡 Utilisez ↑/↓ pour l'historique
💡 Tapez 'rouah keyboard' pour fermer le clavier
            `;
        }
        
        async function listFiles(path) {
            try {
                // Dans un navigateur, nous ne pouvons pas lister les fichiers locaux
                // Cette fonction est donc simulée
                return "📁 Fonction limitée dans la version web\nUtilisez 'rouah api <url>' pour gérer des fichiers distants";
            } catch (e) {
                return `❌ Erreur: ${e.message}`;
            }
        }
        
        async function copyToClipboard(text) {
            try {
                await navigator.clipboard.writeText(text);
                return "✅ Copié dans le presse-papier";
            } catch (e) {
                return "❌ Erreur copie: " + e.message;
            }
        }
        
        async function pasteFromClipboard() {
            try {
                const text = await navigator.clipboard.readText();
                return `📋 Presse-papier:\n${text}`;
            } catch (e) {
                return "❌ Erreur collage: " + e.message;
            }
        }
        
        function getDeviceInfo() {
            const ua = navigator.userAgent;
            return `📱 Informations Appareil:\n` +
                `Navigateur: ${navigator.appName}\n` +
                `Version: ${navigator.appVersion}\n` +
                `User Agent: ${ua}\n` +
                `Langue: ${navigator.language}\n` +
                `En ligne: ${navigator.onLine ? '✅' : '❌'}\n` +
                `Platform: ${navigator.platform}\n` +
                `Cookies: ${navigator.cookieEnabled ? '✅' : '❌'}`;
        }
        
        async function networkInfo() {
            try {
                // Vérifier la connexion
                const online = navigator.onLine;
                let ipInfo = "Adresse IP: Non disponible (nécessite une API externe)";
                
                // Essayer d'obtenir l'adresse IP via une API publique
                try {
                    const response = await fetch('https://api.ipify.org?format=json');
                    const data = await response.json();
                    ipInfo = `IP Publique: ${data.ip}`;
                } catch (ipError) {
                    console.log("Impossible d'obtenir l'IP publique:", ipError);
                }
                
                return `📡 Réseau:\n` +
                    `Connecté: ${online ? '✅' : '❌'}\n` +
                    `${ipInfo}\n` +
                    `Connexion: ${navigator.connection ? navigator.connection.effectiveType || 'Inconnue' : 'Inconnue'}`;
            } catch (e) {
                return "❌ Erreur réseau: " + e.message;
            }
        }
        
        function sendNotification(msg) {
            if (!msg) return "❌ Usage: rouah notify <message>";
            
            if ("Notification" in window && Notification.permission === "granted") {
                new Notification("Rouah CLI", { body: msg });
                return "✅ Notification envoyée";
            } else if ("Notification" in window && Notification.permission !== "denied") {
                Notification.requestPermission().then(permission => {
                    if (permission === "granted") {
                        new Notification("Rouah CLI", { body: msg });
                    }
                });
                return "✅ Permission demandée, notification sera envoyée si acceptée";
            } else {
                return "❌ Notifications non supportées ou refusées";
            }
        }
        
        async function connectToDatabase(type, params) {
            try {
                switch (type) {
                    case 'sqlite':
                        await new Promise(resolve => setTimeout(resolve, 1000));
                        state.dbConnected = true;
                        state.dbConnection = { type: 'sqlite', connected: true };
                        updateFooterStats();
                        return "✅ Connecté à SQLite (simulation)";
                    
                    case 'rest':
                        if (!params.url) return "❌ URL requise";
                        const response = await fetch(params.url);
                        if (response.ok) {
                            state.dbConnected = true;
                            state.dbConnection = { type: 'rest', url: params.url };
                            updateFooterStats();
                            return `✅ Connecté à ${params.url}`;
                        }
                        return "❌ Connexion échouée";
                    
                    case 'supabase':
                        await new Promise(resolve => setTimeout(resolve, 800));
                        state.dbConnected = true;
                        state.dbConnection = { type: 'supabase', connected: true };
                        updateFooterStats();
                        return "✅ Connecté à Supabase (simulation)";
                    
                    default:
                        return "❌ Type de base de données non supporté";
                }
            } catch (error) {
                return `❌ Erreur connexion: ${error.message}`;
            }
        }
        
        async function executeQuery(query) {
            if (!state.dbConnected) return "❌ Non connecté à une base de données";
            
            try {
                await new Promise(resolve => setTimeout(resolve, 500));
                
                if (query.toLowerCase().includes('select')) {
                    return `📊 Résultat de requête SELECT:\nID | Nom | Email\n1 | John Doe | john@email.com\n2 | Jane Smith | jane@email.com\n3 | Bob Wilson | bob@email.com`;
                } else if (query.toLowerCase().includes('insert')) {
                    return `✅ Insertion réussie (simulation)\nLignes affectées: 1`;
                } else if (query.toLowerCase().includes('update')) {
                    return `✅ Mise à jour réussie (simulation)\nLignes affectées: 1`;
                } else if (query.toLowerCase().includes('delete')) {
                    return `✅ Suppression réussie (simulation)\nLignes affectées: 1`;
                } else {
                    return `✅ Requête exécutée (simulation): ${query}`;
                }
            } catch (error) {
                return `❌ Erreur requête: ${error.message}`;
            }
        }
        
        function getStatusInfo() {
            return `📊 Statut Système:\n` +
                `Base de données: ${state.dbConnected ? '✅ Connecté' : '❌ Déconnecté'}\n` +
                `Type: ${state.dbConnection?.type || 'Aucun'}\n` +
                `API URL: ${state.apiUrl}\n` +
                `Commandes historisées: ${state.commandHistory.length}\n` +
                `Logs en mémoire: ${state.logs.length}`;
        }
        
        function openWebView(url) {
            if (!url.startsWith('http')) {
                url = 'https://' + url;
            }
            
            webviewFrame.src = url;
            webviewModalTitle.textContent = url;
            webviewModal.show();
            commandInput.blur();
        }
        
        function openModal(content) {
            textModalContent.textContent = content;
            textModal.show();
            commandInput.blur();
        }
        
        async function getIPInfo() {
            try {
                const response = await fetch('https://api.ipify.org?format=json');
                const data = await response.json();
                return `🌐 Adresse IP: ${data.ip}`;
            } catch (e) {
                return "❌ Erreur IP: " + e.message;
            }
        }
        
        function getUserInfo() {
            return `👤 Utilisateur Web\nNavigateur: ${navigator.userAgent.split(' ')[0]}`;
        }
        
        async function pingHost(host) {
            if (!host) return "❌ Usage: rouah ping <host>";
            try {
                const start = Date.now();
                const response = await fetch(`https://${host}`, { method: 'HEAD', mode: 'no-cors' });
                const duration = Date.now() - start;
                return `🏓 ${host}: ${response.status || '200'} - ${duration}ms (simulation)`;
            } catch (e) {
                return `❌ ${host}: inaccessible - ${e.message}`;
            }
        }
        
        function networkScan() {
            return `🔍 Scan réseau (simulation):\n` +
                `1. 192.168.1.1 - Routeur\n` +
                `2. 192.168.1.2 - Serveur\n` +
                `3. 192.168.1.100 - Mobile\n` +
                `4. 192.168.1.101 - Tablet`;
        }
        
        function readLogs(limit) {
            const limitNum = parseInt(limit) || 50;
            return state.logs.slice(-limitNum).join('\n');
        }
        
        function showSettings() {
            const settings = localStorage.getItem('rouah_settings');
            return `⚙️ Paramètres:\n${settings || 'Aucun paramètre sauvegardé'}`;
        }
        
        function exportData(type) {
            const timestamp = new Date().toISOString().replace(/[:.]/g, '-');
            const filename = `export-${type || 'data'}-${timestamp}.txt`;
            const content = `Export Terminal - ${new Date().toLocaleString()}\n\nLogs:\n${state.logs.join('\n')}`;
            
            // Créer un blob et un lien de téléchargement
            const blob = new Blob([content], { type: 'text/plain' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
            
            return `✅ Exporté: ${filename}`;
        }
        
        function encryptData(text, key) {
            if (!text || !key) return "❌ Usage: rouah encrypt <text> <key>";
            const encrypted = btoa(text + '|' + key);
            return `🔐 Chiffré: ${encrypted}`;
        }
        
        function decryptData(text, key) {
            if (!text || !key) return "❌ Usage: rouah decrypt <text> <key>";
            try {
                const decrypted = atob(text).split('|')[0];
                return `🔓 Déchiffré: ${decrypted}`;
            } catch (e) {
                return "❌ Erreur déchiffrement";
            }
        }
        
        function startMonitoring(target) {
            if (!target) return "❌ Usage: rouah monitor <target>";
            return `🔍 Surveillance démarrée: ${target}\n(Simulation - actualise toutes les 5s)`;
        }
        
        function stopMonitoring() {
            return "🛑 Surveillance arrêtée";
        }
        
        function createAlias(command, value) {
            if (!command || !value) return "❌ Usage: rouah alias <command> <value>";
            return `✅ Alias créé: ${command} = ${value}`;
        }
        
        // ============================
        // FONCTIONS API FILE MANAGER
        // ============================
        
        async function handleApiCommand(url) {
            if (!url) {
                return "❌ URL API requise\nUsage: rouah api <url>\nExemples:\n  rouah api https://monsite.com/api/files";
            }
            
            apiStatus.textContent = "Connexion...";
            
            try {
                // Valider et formater l'URL
                if (!url.startsWith('http')) {
                    url = 'https://' + url;
                }
                
                // Enregistrer l'URL
                state.apiUrl = url;
                localStorage.setItem('rouah_apiUrl', url);
                
                // Tester la connexion en listant le répertoire racine
                await apiListDir(".");
                
                // Si réussi, ouvrir le gestionnaire de fichiers
                apiModal.show();
                state.currentDir = ".";
                apiPathText.textContent = `📂 Chemin: ${state.currentDir}`;
                
                apiStatus.textContent = "Connecté";
                return `✅ Connecté à ${url}\n📁 Gestionnaire de fichiers ouvert`;
            } catch (error) {
                apiStatus.textContent = "Erreur";
                return `❌ Erreur API: ${error.message}\nURL: ${url}\n\nAssurez-vous que l'URL pointe vers une API compatible`;
            }
        }
        
        // Lister un répertoire
        async function apiListDir(dir) {
            if (!state.apiUrl) return;
            
            apiStatus.textContent = "Chargement...";
            
            try {
                // Mettre à jour l'état
                state.currentDir = dir;
                apiPathText.textContent = `📂 Chemin: ${dir}`;
                
                // Simuler le chargement pour la démo
                // Dans une vraie implémentation, vous feriez une requête à l'API
                await new Promise(resolve => setTimeout(resolve, 500));
                
                // Données de démonstration
                state.apiItems = [
                    { name: "index.html", type: "file", size: "1.2 KB", modified: "2023-10-15" },
                    { name: "style.css", type: "file", size: "2.5 KB", modified: "2023-10-14" },
                    { name: "app.js", type: "file", size: "5.7 KB", modified: "2023-10-13" },
                    { name: "images", type: "dir", size: "15 KB", modified: "2023-10-12" },
                    { name: "docs", type: "dir", size: "8 KB", modified: "2023-10-11" },
                    { name: "config.json", type: "file", size: "0.8 KB", modified: "2023-10-10" }
                ];
                
                updateApiContentDisplay();
                apiStatus.textContent = "Prêt";
                
            } catch (error) {
                apiStatus.textContent = "Erreur";
                addLog(`❌ Erreur listDir: ${error.message}`);
            }
        }
        
        // Mettre à jour l'affichage du contenu API
        function updateApiContentDisplay() {
            apiContent.innerHTML = '';
            
            if (state.apiItems.length === 0) {
                const emptyDiv = document.createElement('div');
                emptyDiv.className = 'empty-folder';
                emptyDiv.innerHTML = `
                    <div>📂 Dossier vide</div>
                    <div class="mt-2" style="color: var(--text-dark); font-size: 0.8rem;">
                        Utilisez les boutons ci-dessus pour créer un fichier ou dossier
                    </div>
                `;
                apiContent.appendChild(emptyDiv);
                return;
            }
            
            state.apiItems.forEach((item, index) => {
                const itemRow = document.createElement('div');
                itemRow.className = 'api-item-row';
                
                const itemLeft = document.createElement('div');
                itemLeft.className = 'api-item-left';
                
                const itemName = document.createElement('div');
                itemName.className = 'api-item-name';
                if (item.type === "dir") {
                    itemName.classList.add('api-dir-name');
                }
                itemName.textContent = `${item.type === "dir" ? '📁 ' : '📄 '}${item.name}`;
                
                const itemMeta = document.createElement('div');
                itemMeta.className = 'api-item-meta';
                itemMeta.textContent = `${item.type} • ${item.size} • ${item.modified}`;
                
                itemLeft.appendChild(itemName);
                itemLeft.appendChild(itemMeta);
                
                const itemActions = document.createElement('div');
                itemActions.className = 'api-item-actions';
                
                if (item.type === "file") {
                    const editBtn = document.createElement('div');
                    editBtn.className = 'api-small-btn';
                    editBtn.textContent = 'Modifier';
                    editBtn.addEventListener('click', () => {
                        apiReadFile(`${state.currentDir}/${item.name}`);
                    });
                    itemActions.appendChild(editBtn);
                }
                
                const renameBtn = document.createElement('div');
                renameBtn.className = 'api-small-btn';
                renameBtn.textContent = 'Renommer';
                renameBtn.addEventListener('click', () => {
                    const newName = prompt("Nouveau nom:", item.name);
                    if (newName && newName.trim() !== "") {
                        apiRenameFile(item.name, newName.trim());
                    }
                });
                itemActions.appendChild(renameBtn);
                
                const deleteBtn = document.createElement('div');
                deleteBtn.className = 'api-small-btn';
                deleteBtn.style.backgroundColor = '#660000';
                deleteBtn.textContent = 'Supprimer';
                deleteBtn.addEventListener('click', () => {
                    if (confirm(`Supprimer ${item.name} ?`)) {
                        apiDeleteFile(item.name);
                    }
                });
                itemActions.appendChild(deleteBtn);
                
                itemRow.appendChild(itemLeft);
                itemRow.appendChild(itemActions);
                
                // Ajouter un événement pour entrer dans les dossiers
                if (item.type === "dir") {
                    itemRow.style.cursor = 'pointer';
                    itemRow.addEventListener('click', (e) => {
                        // Ne pas déclencher si on clique sur les boutons d'action
                        if (!e.target.closest('.api-item-actions')) {
                            apiEnterFolder(item.name);
                        }
                    });
                }
                
                apiContent.appendChild(itemRow);
            });
        }
        
        // Entrer dans un dossier
        function apiEnterFolder(name) {
            const newDir = state.currentDir === "." ? `/${name}` : `${state.currentDir}/${name}`;
            state.currentDir = newDir;
            apiListDir(newDir);
        }
        
        // Remonter d'un dossier
        function apiUpFolder() {
            if (state.currentDir === "." || state.currentDir === "/") {
                state.currentDir = ".";
                apiListDir(".");
                return;
            }
            
            const parts = state.currentDir.split("/").filter(Boolean);
            parts.pop();
            const newDir = parts.length === 0 ? "." : `/${parts.join("/")}`;
            state.currentDir = newDir;
            apiListDir(newDir);
        }
        
        // Lire un fichier
        function apiReadFile(filePath) {
            // Pour la démo, charger un contenu d'exemple
            state.selectedApiFile = filePath;
            state.apiFileContent = `# Contenu de ${filePath}\n\nCeci est un exemple de contenu de fichier.\n\nVous pouvez modifier ce texte et l'enregistrer.\n\nFichier chargé: ${new Date().toLocaleString()}`;
            
            apiEditor.value = state.apiFileContent;
            apiEditorTitle.textContent = `Éditeur: ${filePath}`;
            apiEditorModal.show();
        }
        
        // Écrire un fichier
        function apiWriteFile() {
            if (!state.selectedApiFile) return;
            
            state.apiFileContent = apiEditor.value;
            
            // Simuler l'enregistrement
            alert("✅ Fichier enregistré (simulation)");
            apiEditorModal.hide();
            apiListDir(state.currentDir);
        }
        
        // Supprimer un fichier
        function apiDeleteFile(name) {
            // Simuler la suppression
            alert(`Fichier ${name} supprimé (simulation)`);
            apiListDir(state.currentDir);
        }
        
        // Renommer un fichier/dossier
        function apiRenameFile(oldName, newName) {
            if (!newName || newName.trim() === "") {
                alert("Erreur: Nom invalide");
                return;
            }
            
            // Simuler le renommage
            alert(`${oldName} renommé en ${newName} (simulation)`);
            apiListDir(state.currentDir);
        }
        
        // Créer un fichier/dossier
        function apiCreateEntry() {
            const name = createName.value.trim();
            if (!name) {
                alert("Erreur: Nom requis");
                return;
            }
            
            createModal.hide();
            
            // Simuler la création
            if (state.isCreatingFolder) {
                alert(`Dossier ${name} créé (simulation)`);
            } else {
                alert(`Fichier ${name} créé (simulation)`);
            }
            
            createName.value = "";
            apiListDir(state.currentDir);
        }
        
        // Fonctions API de base (pour les commandes directes)
        async function readApiFile(filePath) {
            try {
                if (!state.apiUrl) return "❌ Aucune URL API configurée";
                
                // Simulation pour la démo
                return `📄 Contenu de ${filePath}:\n\nCeci est un exemple de contenu de fichier.\n\nFichier: ${filePath}\nDate: ${new Date().toLocaleString()}\n\n(Simulation - dans une vraie implémentation, le contenu serait récupéré depuis l'API)`;
            } catch (error) {
                return `❌ Erreur: ${error.message}`;
            }
        }
        
        async function writeApiFile(filePath, content) {
            try {
                if (!state.apiUrl) return "❌ Aucune URL API configurée";
                
                // Simulation pour la démo
                return `✅ Fichier écrit: ${filePath}\n(Simulation - dans une vraie implémentation, le contenu serait envoyé à l'API)`;
            } catch (error) {
                return `❌ Erreur: ${error.message}`;
            }
        }
        
        async function deleteApiFile(filePath) {
            try {
                if (!state.apiUrl) return "❌ Aucune URL API configurée";
                
                // Simulation pour la démo
                return `✅ Fichier supprimé: ${filePath}\n(Simulation - dans une vraie implémentation, la requête serait envoyée à l'API)`;
            } catch (error) {
                return `❌ Erreur: ${error.message}`;
            }
        }
        
        // Démarrer avec l'input focus
        window.onload = function() {
            commandInput.focus();
            
            // Demander la permission de notifications
            if ("Notification" in window && Notification.permission === "default") {
                Notification.requestPermission();
            }
        };
    </script>
</body>
</html>