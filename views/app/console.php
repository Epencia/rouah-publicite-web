<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rouah Console Web</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Highlight.js pour la coloration syntaxique -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.8.0/styles/monokai.min.css">
    <style>
        :root {
            --bg-dark: #0a0a0a;
            --bg-darker: #000;
            --green: #0f0;
            --red: #f44;
            --blue: #88f;
            --gray: #666;
            --light-gray: #ccc;
            --dark-gray: #222;
            --terminal-green: #00ff00;
            --terminal-red: #ff4444;
            --terminal-blue: #8888ff;
        }

        body {
            background-color: var(--bg-darker);
            color: var(--light-gray);
            font-family: 'Courier New', monospace;
            overflow: hidden;
            margin: 0;
            padding: 0;
            height: 100vh;
        }

        .terminal-container {
            display: flex;
            flex-direction: column;
            height: 100vh;
            background-color: var(--bg-darker);
        }

        .terminal-header {
            background-color: var(--bg-dark);
            border-bottom: 1px solid var(--dark-gray);
            padding: 10px 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: var(--green);
            font-weight: bold;
        }

        .status-indicator {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .status-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }

        .status-dot.online { background-color: var(--green); }
        .status-dot.offline { background-color: var(--red); }

        .terminal-body {
            flex: 1;
            overflow-y: auto;
            padding: 15px;
            background-color: var(--bg-darker);
        }

        .terminal-log {
            font-family: 'Courier New', monospace;
            font-size: 14px;
            line-height: 1.4;
            margin-bottom: 5px;
            white-space: pre-wrap;
            word-wrap: break-word;
        }

        .command-line { color: var(--green); font-weight: bold; }
        .error-line { color: var(--red); }
        .success-line { color: var(--green); }
        .info-line { color: var(--blue); }
        .file-line { color: var(--blue); }
        .dir-line { color: var(--green); }

        .terminal-input {
            background-color: var(--bg-dark);
            border-top: 1px solid var(--dark-gray);
            padding: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .prompt {
            color: var(--green);
            font-weight: bold;
            font-size: 16px;
            user-select: none;
        }

        #commandInput {
            flex: 1;
            background-color: var(--dark-gray);
            border: 1px solid #333;
            color: var(--green);
            padding: 10px 15px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            font-size: 14px;
        }

        #commandInput:focus {
            outline: none;
            border-color: var(--green);
            box-shadow: 0 0 0 2px rgba(0, 255, 0, 0.2);
        }

        .send-btn {
            background-color: var(--dark-gray);
            border: 1px solid #333;
            color: var(--green);
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .send-btn:hover {
            background-color: var(--green);
            color: var(--bg-darker);
        }

        .terminal-footer {
            background-color: rgba(17, 17, 17, 0.9);
            color: var(--gray);
            font-size: 12px;
            text-align: center;
            padding: 8px;
            font-family: 'Courier New', monospace;
        }

        /* Modal styles */
        .modal-terminal {
            background-color: rgba(0, 0, 0, 0.9);
        }

        .modal-terminal .modal-content {
            background-color: var(--bg-dark);
            color: var(--light-gray);
            border: 1px solid var(--green);
        }

        .modal-terminal .modal-header {
            border-bottom: 1px solid var(--dark-gray);
            color: var(--green);
        }

        .modal-terminal .modal-footer {
            border-top: 1px solid var(--dark-gray);
        }

        /* API File Manager */
        .api-manager {
            max-height: 80vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .api-header {
            display: flex;
            gap: 10px;
            padding: 10px;
            background-color: var(--bg-dark);
            border-bottom: 1px solid var(--dark-gray);
            flex-wrap: wrap;
        }

        .api-header-btn {
            padding: 6px 12px;
            background-color: var(--dark-gray);
            border: 1px solid #333;
            color: var(--green);
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            font-family: 'Courier New', monospace;
        }

        .api-path-bar {
            padding: 10px;
            background-color: var(--bg-darker);
            border-bottom: 1px solid #111;
            color: var(--gray);
            font-size: 12px;
            font-family: 'Courier New', monospace;
        }

        .api-items-list {
            flex: 1;
            overflow-y: auto;
            max-height: 50vh;
        }

        .api-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            border-bottom: 1px solid var(--dark-gray);
            transition: background-color 0.2s;
        }

        .api-item:hover {
            background-color: rgba(255, 255, 255, 0.05);
        }

        .api-item-left {
            flex: 1;
        }

        .api-item-name {
            color: white;
            font-family: 'Courier New', monospace;
        }

        .api-item-name.dir {
            color: var(--green);
        }

        .api-item-meta {
            color: var(--gray);
            font-size: 11px;
            margin-top: 4px;
            font-family: 'Courier New', monospace;
        }

        .api-item-actions {
            display: flex;
            gap: 8px;
        }

        .api-small-btn {
            padding: 6px 10px;
            background-color: #333;
            color: white;
            border-radius: 4px;
            font-size: 11px;
            cursor: pointer;
            border: none;
            font-family: 'Courier New', monospace;
        }

        .api-small-btn.delete {
            background-color: #660000;
        }

        /* Loading spinner */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(0, 255, 0, 0.3);
            border-radius: 50%;
            border-top-color: var(--green);
            animation: spin 1s ease-in-out infinite;
            margin-right: 10px;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Web terminal styles */
        .web-terminal {
            width: 100%;
            height: 70vh;
            border: 1px solid var(--dark-gray);
            background-color: var(--bg-darker);
        }

        /* Scrollbar styling */
        ::-webkit-scrollbar {
            width: 10px;
        }

        ::-webkit-scrollbar-track {
            background: var(--bg-dark);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--dark-gray);
            border-radius: 5px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .terminal-log { font-size: 12px; }
            .api-header { flex-direction: column; }
            .api-header-btn { width: 100%; margin-bottom: 5px; }
        }

        /* Alert styles */
        .alert-terminal {
            background-color: var(--bg-dark);
            border: 1px solid var(--dark-gray);
            color: var(--light-gray);
        }

        /* Table styles for data display */
        .terminal-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
            font-family: 'Courier New', monospace;
        }

        .terminal-table th {
            background-color: var(--dark-gray);
            color: var(--green);
            padding: 8px;
            text-align: left;
            border: 1px solid #333;
        }

        .terminal-table td {
            padding: 8px;
            border: 1px solid #333;
            color: var(--light-gray);
        }

        .terminal-table tr:nth-child(even) {
            background-color: rgba(255, 255, 255, 0.05);
        }
    </style>
</head>
<body>
    <div class="terminal-container" id="terminalContainer">
        <!-- Terminal Header -->
        <div class="terminal-header">
            <div>🚀 Rouah Console Web</div>
            <div class="status-indicator">
                <div class="status-dot offline" id="dbStatusDot"></div>
                <span id="dbStatusText">DB Offline</span>
            </div>
        </div>

        <!-- Terminal Body (Logs) -->
        <div class="terminal-body" id="terminalBody">
            <div class="terminal-log">========================================</div>
            <div class="terminal-log command-line">🚀 Rouah Console Web</div>
            <div class="terminal-log">Mode ROUAH uniquement - Toutes les commandes doivent commencer par 'rouah'</div>
            <div class="terminal-log">Exemple: 'rouah help' ou 'rouah web google.com'</div>
            <div class="terminal-log">Tapez 'rouah clear' pour nettoyer l'écran</div>
            <div class="terminal-log">========================================</div>
        </div>

        <!-- Terminal Input -->
        <div class="terminal-input">
            <div class="prompt">$</div>
            <input type="text" id="commandInput" placeholder="rouah help" autocomplete="off">
            <button class="send-btn" id="sendBtn">
                <i class="fas fa-paper-plane"></i> Envoyer
            </button>
        </div>

        <!-- Terminal Footer -->
        <div class="terminal-footer" id="terminalFooter">
            <span id="commandCount">0</span> commandes | 
            <span id="logCount">6</span> logs | 
            ↑/↓ historique | 
            <span id="connectionStatus">En ligne</span>
        </div>
    </div>

    <!-- Modals -->
    <!-- API File Manager Modal -->
    <div class="modal fade modal-terminal" id="apiModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="apiModalTitle">
                        <i class="fas fa-folder"></i> Gestionnaire de Fichiers API
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body api-manager">
                    <div class="api-header">
                        <button class="api-header-btn" id="apiRootBtn">
                            <i class="fas fa-home"></i> Racine
                        </button>
                        <button class="api-header-btn" id="apiUpBtn">
                            <i class="fas fa-level-up-alt"></i> Up
                        </button>
                        <button class="api-header-btn" id="apiCreateFileBtn">
                            <i class="fas fa-file"></i> +Fichier
                        </button>
                        <button class="api-header-btn" id="apiCreateFolderBtn">
                            <i class="fas fa-folder"></i> +Dossier
                        </button>
                        <button class="api-header-btn" id="apiRefreshBtn">
                            <i class="fas fa-sync-alt"></i> Rafraîchir
                        </button>
                    </div>
                    <div class="api-path-bar" id="apiPathBar">
                        📂 Chemin: <span id="currentPath">/</span>
                    </div>
                    <div class="api-items-list" id="apiItemsList">
                        <div class="text-center p-5">
                            <div class="loading"></div>
                            <div class="text-muted mt-2">Chargement...</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times"></i> Fermer
                    </button>
                    <div class="text-muted ms-auto" id="apiUrlDisplay"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- File Editor Modal -->
    <div class="modal fade modal-terminal" id="fileEditorModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="fileEditorTitle">
                        <i class="fas fa-edit"></i> Éditeur de Fichier
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <input type="text" class="form-control bg-dark text-light" id="fileNameInput" placeholder="Nom du fichier">
                    </div>
                    <textarea class="form-control bg-dark text-light font-monospace" 
                              id="fileEditor" 
                              rows="20" 
                              style="resize: none;"
                              placeholder="Contenu du fichier..."></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times"></i> Annuler
                    </button>
                    <button type="button" class="btn btn-success" id="saveFileBtn">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Web View Modal -->
    <div class="modal fade modal-terminal" id="webViewModal" tabindex="-1">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="webViewTitle">
                        <i class="fas fa-globe"></i> Navigation Web
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <iframe src="" class="web-terminal" id="webViewFrame" sandbox="allow-same-origin allow-scripts allow-forms"></iframe>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Highlight.js -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.8.0/highlight.min.js"></script>
    
    <script>
        // ===============================
        // ROUAH CLI WEB TERMINAL PRO
        // ===============================
        class RouahConsole {
            constructor() {
                this.logs = [];
                this.commandHistory = [];
                this.historyIndex = -1;
                this.dbConnected = false;
                this.dbConnection = null;
                this.apiUrl = "https://rouah.net/terminal.php";
                this.apiItems = [];
                this.currentDir = "/";
                this.selectedApiFile = null;
                this.apiFileContent = "";
                this.isLoading = false;
                
                this.init();
            }

            init() {
                // Load command history from localStorage
                this.loadCommandHistory();
                
                // Setup event listeners
                this.setupEventListeners();
                
                // Update footer stats
                this.updateFooter();
                
                // Add initial logs
                this.addLog("========================================", "info");
                this.addLog("🚀 Rouah Console Web Initialisée", "command");
                this.addLog("Prêt à recevoir des commandes...", "info");
                this.addLog("Tapez 'rouah help' pour la liste des commandes", "info");
                this.addLog("========================================", "info");
            }

            setupEventListeners() {
                const input = document.getElementById('commandInput');
                const sendBtn = document.getElementById('sendBtn');
                const terminalBody = document.getElementById('terminalBody');
                
                // Send command on button click
                sendBtn.addEventListener('click', () => this.handleSubmit());
                
                // Send command on Enter key
                input.addEventListener('keypress', (e) => {
                    if (e.key === 'Enter') {
                        this.handleSubmit();
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        this.navigateHistory('up');
                    } else if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        this.navigateHistory('down');
                    }
                });
                
                // Auto-scroll to bottom when new logs added
                const observer = new MutationObserver(() => {
                    terminalBody.scrollTop = terminalBody.scrollHeight;
                });
                observer.observe(terminalBody, { childList: true, subtree: true });
                
                // API File Manager Events
                this.setupApiEvents();
                
                // Focus input on page load
                input.focus();
            }

            setupApiEvents() {
                // API modal buttons
                document.getElementById('apiRootBtn')?.addEventListener('click', () => {
                    this.currentDir = "/";
                    this.apiListDir();
                });
                
                document.getElementById('apiUpBtn')?.addEventListener('click', () => {
                    this.apiUpFolder();
                });
                
                document.getElementById('apiCreateFileBtn')?.addEventListener('click', () => {
                    this.apiCreateEntry(false);
                });
                
                document.getElementById('apiCreateFolderBtn')?.addEventListener('click', () => {
                    this.apiCreateEntry(true);
                });
                
                document.getElementById('apiRefreshBtn')?.addEventListener('click', () => {
                    this.apiListDir();
                });
                
                // File editor save button
                document.getElementById('saveFileBtn')?.addEventListener('click', () => {
                    this.apiWriteFile();
                });
            }

            addLog(message, type = "normal") {
                const logElement = document.createElement('div');
                logElement.className = 'terminal-log';
                
                switch(type) {
                    case 'command':
                        logElement.classList.add('command-line');
                        break;
                    case 'error':
                        logElement.classList.add('error-line');
                        break;
                    case 'success':
                        logElement.classList.add('success-line');
                        break;
                    case 'info':
                        logElement.classList.add('info-line');
                        break;
                    case 'file':
                        logElement.classList.add('file-line');
                        break;
                    case 'dir':
                        logElement.classList.add('dir-line');
                        break;
                }
                
                logElement.textContent = message;
                document.getElementById('terminalBody').appendChild(logElement);
                this.logs.push({message, type, timestamp: new Date()});
                this.updateFooter();
            }

            loadCommandHistory() {
                const history = localStorage.getItem('rouah_commandHistory');
                if (history) {
                    this.commandHistory = JSON.parse(history);
                }
            }

            saveCommandHistory(command) {
                this.commandHistory.push(command);
                // Keep only last 50 commands
                if (this.commandHistory.length > 50) {
                    this.commandHistory = this.commandHistory.slice(-50);
                }
                localStorage.setItem('rouah_commandHistory', JSON.stringify(this.commandHistory));
                this.updateFooter();
            }

            updateFooter() {
                document.getElementById('commandCount').textContent = this.commandHistory.length;
                document.getElementById('logCount').textContent = this.logs.length;
                
                // Update DB status
                const statusDot = document.getElementById('dbStatusDot');
                const statusText = document.getElementById('dbStatusText');
                if (this.dbConnected) {
                    statusDot.className = 'status-dot online';
                    statusText.textContent = 'DB Connected';
                } else {
                    statusDot.className = 'status-dot offline';
                    statusText.textContent = 'DB Offline';
                }
            }

            navigateHistory(direction) {
                if (this.commandHistory.length === 0) return;
                
                const input = document.getElementById('commandInput');
                
                if (direction === 'up') {
                    if (this.historyIndex < this.commandHistory.length - 1) {
                        this.historyIndex++;
                    }
                } else if (direction === 'down') {
                    if (this.historyIndex > 0) {
                        this.historyIndex--;
                    } else {
                        this.historyIndex = -1;
                        input.value = '';
                        return;
                    }
                }
                
                if (this.historyIndex >= 0) {
                    input.value = this.commandHistory[this.commandHistory.length - 1 - this.historyIndex];
                }
            }

            async handleSubmit() {
                const input = document.getElementById('commandInput');
                const command = input.value.trim();
                
                if (!command) return;
                
                this.addLog(`$ ${command}`, 'command');
                this.saveCommandHistory(command);
                
                const result = await this.executeCommand(command);
                if (result) {
                    this.addLog(result, result.startsWith('❌') ? 'error' : 'success');
                }
                
                input.value = '';
                this.historyIndex = -1;
                input.focus();
            }

            parseCommand(fullCmd) {
                const parts = fullCmd.match(/(?:[^\s"']+|['"][^'"]*['"])+/g) || [];
                return parts.map(part => part.replace(/^['"]|['"]$/g, ''));
            }

            async executeCommand(fullCmd) {
                // All commands must start with "rouah"
                if (!fullCmd.toLowerCase().startsWith('rouah')) {
                    return "❌ Toutes les commandes doivent commencer par 'rouah'\nExemple: rouah help, rouah web google.com";
                }
                
                const commandWithoutRouah = fullCmd.substring(5).trim();
                const args = this.parseCommand(commandWithoutRouah);
                const cmd = args[0]?.toLowerCase();
                
                if (!cmd) return "Commande vide après 'rouah'";

                switch (cmd) {
                    case 'help':
                        return this.getHelpText();
                    
                    case 'clear':
                    case 'cls':
                        document.getElementById('terminalBody').innerHTML = '';
                        this.logs = [];
                        this.updateFooter();
                        return "";
                    
                    case 'echo':
                        return args.slice(1).join(' ');
                    
                    case 'date':
                        return new Date().toLocaleString();
                    
                    case 'pwd':
                        return window.location.href;
                    
                    case 'ls':
                        return await this.listFiles(args[1]);
                    
                    case 'web':
                    case 'open':
                        if (args[1]) {
                            this.openWebView(args[1]);
                            return `🌐 Ouverture de ${args[1]} dans WebView...`;
                        }
                        return "❌ URL requise";
                    
                    case 'api':
                        if (!args[1]) {
                            return `❌ URL API requise\nUsage: rouah api <url>\n\nExemples:\n  rouah api http://localhost/api/files\n  rouah api https://api.monsite.com`;
                        }
                        return await this.handleApiCommand(args[1]);
                    
                    case 'modal':
                        if (args[1]) {
                            this.showModal(args.slice(1).join(' '));
                            return "📱 Modal ouvert";
                        }
                        return "❌ Contenu requis";
                    
                    case 'history':
                        return this.commandHistory.slice(-10).map((cmd, i) => `${i+1}: ${cmd}`).join('\n');
                    
                    case 'ip':
                        return await this.getIPInfo();
                    
                    case 'whoami':
                        return await this.getUserInfo();
                    
                    case 'ping':
                        return await this.pingHost(args[1]);
                    
                    case 'scan':
                        return await this.networkScan();
                    
                    case 'log':
                        return await this.readLogs(args[1] || '50');
                    
                    case 'connect':
                        return await this.connectToDatabase(args[1], { url: args[2] });
                    
                    case 'disconnect':
                        this.dbConnected = false;
                        this.dbConnection = null;
                        return "✅ Déconnecté de la base de données";
                    
                    case 'query':
                        return await this.executeQuery(args.slice(1).join(' '));
                    
                    case 'status':
                        return this.getStatusInfo();
                    
                    case 'keyboard':
                        document.getElementById('commandInput').blur();
                        return "⌨️ Focus retiré du clavier";
                    
                    case 'copy':
                        return await this.copyToClipboard(args.slice(1).join(' '));
                    
                    case 'paste':
                        return await this.pasteFromClipboard();
                    
                    case 'location':
                        return await this.getLocation();
                    
                    case 'device':
                        return await this.getDeviceInfo();
                    
                    case 'network':
                        return await this.wifiInfo();
                    
                    case 'notify':
                        return await this.sendNotification(args.slice(1).join(' '));
                    
                    case 'export':
                        return await this.exportData(args[1]);
                    
                    default:
                        return `Commande non reconnue: ${cmd}\nTapez 'rouah help' pour la liste des commandes`;
                }
            }

            getHelpText() {
                return `
📋 COMMANDES ROUAH DISPONIBLES (toutes commencent par 'rouah'):

📁 FICHIERS & SYSTEME
  rouah ls [path]          - Lister les fichiers
  rouah pwd                - Afficher l'URL courante
  rouah echo <text>        - Afficher texte
  rouah date               - Date et heure
  rouah clear/cls          - Nettoyer l'écran
  rouah keyboard           - Retirer le focus clavier

🌐 API FILE MANAGER (URL REQUISE)
  rouah api <url>          - Connexion à une API de fichiers
  Exemples API:
    rouah api https://monsite.com/files.php
    rouah api 192.168.1.100:8080/api

🌐 RÉSEAU & WEB
  rouah web <url>          - Ouvrir site web
  rouah open <url>         - Ouvrir site web
  rouah ip                 - Adresse IP
  rouah ping <host>        - Tester connexion
  rouah scan               - Scanner réseau (simulation)

📱 APPAREIL & CAPTÉEURS (simulation)
  rouah location           - Position GPS (simulation)
  rouah device             - Info appareil
  rouah network            - Info réseau
  rouah notify <msg>       - Envoyer notification
  rouah copy <text>        - Copier dans presse-papier
  rouah paste              - Coller du presse-papier

🗄️ BASE DE DONNÉES
  rouah connect <type> [url]- Connecter à une BD
  rouah disconnect         - Déconnecter BD
  rouah query <sql>        - Exécuter requête
  rouah status             - Statut connexion

📊 UTILITAIRES
  rouah history            - Historique commandes
  rouah log [n]            - Afficher les logs
  rouah modal <text>       - Ouvrir modal
  rouah whoami             - Info utilisateur
  rouah export <data>      - Exporter données

💡 Toutes les commandes doivent commencer par 'rouah'
💡 Exemples: rouah web google.com, rouah api https://monsite.com/api.php
💡 Utilisez ↑/↓ pour l'historique
💡 Tapez 'rouah keyboard' pour retirer le focus clavier
                `;
            }

            // ============================
            // API FILE MANAGER FUNCTIONS
            // ============================
            async handleApiCommand(url) {
                if (!url) {
                    return "❌ URL API requise\nUsage: rouah api <url>";
                }
                
                this.isLoading = true;
                this.addLog(`🔗 Connexion à ${url}...`, 'info');
                
                try {
                    // Validate and format URL
                    if (!url.startsWith('http')) {
                        url = 'https://' + url;
                    }
                    
                    // Save URL
                    this.apiUrl = url;
                    localStorage.setItem('rouah_apiUrl', url);
                    
                    // Test connection by listing root directory
                    await this.apiListDir();
                    
                    // Open file manager modal
                    const apiModal = new bootstrap.Modal(document.getElementById('apiModal'));
                    document.getElementById('apiUrlDisplay').textContent = url;
                    apiModal.show();
                    
                    return `✅ Connecté à ${url}\n📁 Gestionnaire de fichiers ouvert`;
                } catch (error) {
                    return `❌ Erreur API: ${error.message}\nURL: ${url}`;
                } finally {
                    this.isLoading = false;
                }
            }

            async apiListDir(dir = null) {
                if (dir !== null) {
                    this.currentDir = dir;
                }
                
                const apiUrl = this.apiUrl;
                const currentDir = this.currentDir;
                
                try {
                    const response = await fetch('api_handler.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            action: 'list',
                            api_url: apiUrl,
                            dir: currentDir
                        })
                    });
                    
                    const data = await response.json();
                    
                    if (data.error) {
                        throw new Error(data.error);
                    }
                    
                    this.apiItems = data.items || [];
                    this.renderApiItems();
                    document.getElementById('currentPath').textContent = currentDir;
                    
                } catch (error) {
                    this.addLog(`❌ Erreur listDir: ${error.message}`, 'error');
                    this.showError(`Erreur: ${error.message}`);
                }
            }

            renderApiItems() {
                const container = document.getElementById('apiItemsList');
                if (this.apiItems.length === 0) {
                    container.innerHTML = `
                        <div class="text-center p-5">
                            <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                            <div class="text-muted">Dossier vide</div>
                            <small class="text-muted">Utilisez les boutons ci-dessus pour créer un fichier ou dossier</small>
                        </div>
                    `;
                    return;
                }
                
                let html = '';
                this.apiItems.forEach((item, index) => {
                    const isDir = item.type === 'dir';
                    const icon = isDir ? 'fa-folder' : 'fa-file';
                    const colorClass = isDir ? 'dir' : '';
                    
                    html += `
                        <div class="api-item">
                            <div class="api-item-left">
                                <div class="api-item-name ${colorClass}" style="cursor: pointer;" onclick="rouahConsole.apiItemClick('${item.name}', ${isDir})">
                                    <i class="fas ${icon} me-2"></i>${item.name}
                                </div>
                                <div class="api-item-meta">
                                    ${item.type} • ${item.size || '-'} • ${item.modified || '-'}
                                </div>
                            </div>
                            <div class="api-item-actions">
                                ${!isDir ? `
                                    <button class="api-small-btn" onclick="rouahConsole.apiEditFile('${item.name}')">
                                        <i class="fas fa-edit"></i> Modifier
                                    </button>
                                ` : ''}
                                <button class="api-small-btn" onclick="rouahConsole.apiRenamePrompt('${item.name}')">
                                    <i class="fas fa-pencil-alt"></i> Renommer
                                </button>
                                <button class="api-small-btn delete" onclick="rouahConsole.apiDeleteFile('${item.name}')">
                                    <i class="fas fa-trash"></i> Supprimer
                                </button>
                            </div>
                        </div>
                    `;
                });
                
                container.innerHTML = html;
            }

            apiItemClick(name, isDir) {
                if (isDir) {
                    // Enter directory
                    const newPath = this.currentDir === '/' ? `/${name}` : `${this.currentDir}/${name}`;
                    this.currentDir = newPath.replace(/\/+/g, '/');
                    this.apiListDir();
                } else {
                    // Open file for editing
                    this.apiEditFile(name);
                }
            }

            apiUpFolder() {
                if (this.currentDir === '/') return;
                
                const parts = this.currentDir.split('/').filter(Boolean);
                parts.pop();
                const newPath = parts.length === 0 ? '/' : `/${parts.join('/')}`;
                this.currentDir = newPath;
                this.apiListDir();
            }

            async apiEditFile(name) {
                const filePath = this.currentDir === '/' ? `/${name}` : `${this.currentDir}/${name}`;
                
                try {
                    const response = await fetch('api_handler.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            action: 'read',
                            api_url: this.apiUrl,
                            file: filePath
                        })
                    });
                    
                    const data = await response.json();
                    
                    if (data.error) {
                        throw new Error(data.error);
                    }
                    
                    this.selectedApiFile = filePath;
                    this.apiFileContent = data.content || '';
                    
                    // Show editor modal
                    const editorModal = new bootstrap.Modal(document.getElementById('fileEditorModal'));
                    document.getElementById('fileNameInput').value = name;
                    document.getElementById('fileEditor').value = this.apiFileContent;
                    document.getElementById('fileEditorTitle').innerHTML = `<i class="fas fa-edit"></i> Éditer: ${name}`;
                    editorModal.show();
                    
                } catch (error) {
                    this.showError(`Erreur lecture: ${error.message}`);
                }
            }

            async apiWriteFile() {
                if (!this.selectedApiFile) return;
                
                const fileName = document.getElementById('fileNameInput').value;
                const content = document.getElementById('fileEditor').value;
                const filePath = this.currentDir === '/' ? `/${fileName}` : `${this.currentDir}/${fileName}`;
                
                try {
                    const response = await fetch('api_handler.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            action: 'write',
                            api_url: this.apiUrl,
                            file: filePath,
                            content: content
                        })
                    });
                    
                    const data = await response.json();
                    
                    if (data.error) {
                        throw new Error(data.error);
                    }
                    
                    // Close modal and refresh list
                    bootstrap.Modal.getInstance(document.getElementById('fileEditorModal')).hide();
                    this.apiListDir();
                    this.addLog(`✅ Fichier enregistré: ${fileName}`, 'success');
                    
                } catch (error) {
                    this.showError(`Erreur écriture: ${error.message}`);
                }
            }

            async apiDeleteFile(name) {
                if (!confirm(`Supprimer "${name}" ?`)) return;
                
                const filePath = this.currentDir === '/' ? `/${name}` : `${this.currentDir}/${name}`;
                
                try {
                    const response = await fetch('api_handler.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            action: 'delete',
                            api_url: this.apiUrl,
                            file: filePath
                        })
                    });
                    
                    const data = await response.json();
                    
                    if (data.error) {
                        throw new Error(data.error);
                    }
                    
                    this.apiListDir();
                    this.addLog(`✅ Fichier supprimé: ${name}`, 'success');
                    
                } catch (error) {
                    this.showError(`Erreur suppression: ${error.message}`);
                }
            }

            apiCreateEntry(isFolder) {
                const name = prompt(isFolder ? 'Nom du dossier:' : 'Nom du fichier:');
                if (!name) return;
                
                const type = isFolder ? 'folder' : 'file';
                const filePath = this.currentDir === '/' ? `/${name}` : `${this.currentDir}/${name}`;
                
                fetch('api_handler.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'create',
                        api_url: this.apiUrl,
                        file: filePath,
                        type: type
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        throw new Error(data.error);
                    }
                    
                    this.apiListDir();
                    this.addLog(`✅ ${isFolder ? 'Dossier' : 'Fichier'} créé: ${name}`, 'success');
                })
                .catch(error => {
                    this.showError(`Erreur création: ${error.message}`);
                });
            }

            apiRenamePrompt(oldName) {
                const newName = prompt('Nouveau nom:', oldName);
                if (!newName || newName === oldName) return;
                
                const oldPath = this.currentDir === '/' ? `/${oldName}` : `${this.currentDir}/${oldName}`;
                const newPath = this.currentDir === '/' ? `/${newName}` : `${this.currentDir}/${newName}`;
                
                fetch('api_handler.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'rename',
                        api_url: this.apiUrl,
                        old: oldPath,
                        new: newPath
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        throw new Error(data.error);
                    }
                    
                    this.apiListDir();
                    this.addLog(`✅ Renommé: ${oldName} → ${newName}`, 'success');
                })
                .catch(error => {
                    this.showError(`Erreur renommage: ${error.message}`);
                });
            }

            // ============================
            // OTHER COMMAND FUNCTIONS
            // ============================
            async listFiles(path) {
                // Simulated file listing
                return `📁 Répertoire: ${path || 'root'}\n` +
                       `📄 index.html\n` +
                       `📄 style.css\n` +
                       `📁 images/\n` +
                       `📁 documents/\n` +
                       `📄 README.md`;
            }

            openWebView(url) {
                if (!url.startsWith('http')) {
                    url = 'https://' + url;
                }
                
                const frame = document.getElementById('webViewFrame');
                frame.src = url;
                
                const modal = new bootstrap.Modal(document.getElementById('webViewModal'));
                document.getElementById('webViewTitle').innerHTML = `<i class="fas fa-globe"></i> ${url}`;
                modal.show();
            }

            showModal(content) {
                alert(`📱 Modal Content:\n\n${content}`);
            }

            async getIPInfo() {
                try {
                    const response = await fetch('https://api.ipify.org?format=json');
                    const data = await response.json();
                    return `🌐 Adresse IP: ${data.ip}`;
                } catch (e) {
                    return `🌐 Adresse IP: ${window.location.hostname || 'Localhost'}`;
                }
            }

            async getUserInfo() {
                return `👤 Utilisateur: ${navigator.userAgent.split(' ')[0]}\n` +
                       `Navigateur: ${navigator.userAgent}\n` +
                       `Langue: ${navigator.language}\n` +
                       `En ligne: ${navigator.onLine ? '✅' : '❌'}`;
            }

            async pingHost(host) {
                if (!host) return "❌ Usage: rouah ping <host>";
                
                const start = Date.now();
                try {
                    const response = await fetch(`https://${host}`, { method: 'HEAD', mode: 'no-cors' });
                    const duration = Date.now() - start;
                    return `🏓 ${host}: accessible - ${duration}ms`;
                } catch (e) {
                    return `❌ ${host}: inaccessible`;
                }
            }

            networkScan() {
                return `🔍 Scan réseau (simulation):\n` +
                       `1. 192.168.1.1 - Routeur\n` +
                       `2. 192.168.1.2 - Serveur\n` +
                       `3. 192.168.1.100 - Mobile\n` +
                       `4. 192.168.1.101 - Tablet`;
            }

            readLogs(limit) {
                const limitNum = parseInt(limit) || 50;
                return this.logs.slice(-limitNum).map(log => `${log.timestamp.toLocaleTimeString()}: ${log.message}`).join('\n');
            }

            async connectToDatabase(type, params) {
                this.isLoading = true;
                
                try {
                    switch (type) {
                        case 'sqlite':
                            await new Promise(resolve => setTimeout(resolve, 1000));
                            this.dbConnected = true;
                            this.dbConnection = { type: 'sqlite', connected: true };
                            return "✅ Connecté à SQLite (simulation)";
                        
                        case 'rest':
                            if (!params.url) return "❌ URL requise";
                            const response = await fetch(params.url);
                            if (response.ok) {
                                this.dbConnected = true;
                                this.dbConnection = { type: 'rest', url: params.url };
                                return `✅ Connecté à ${params.url}`;
                            }
                            return "❌ Connexion échouée";
                        
                        case 'mysql':
                            await new Promise(resolve => setTimeout(resolve, 800));
                            this.dbConnected = true;
                            this.dbConnection = { type: 'mysql', connected: true };
                            return "✅ Connecté à MySQL (simulation)";
                        
                        default:
                            return "❌ Type de base de données non supporté";
                    }
                } catch (error) {
                    return `❌ Erreur connexion: ${error.message}`;
                } finally {
                    this.isLoading = false;
                    this.updateFooter();
                }
            }

            async executeQuery(query) {
                if (!this.dbConnected) return "❌ Non connecté à une base de données";
                
                this.isLoading = true;
                try {
                    await new Promise(resolve => setTimeout(resolve, 500));
                    
                    if (query.toLowerCase().includes('select')) {
                        return `📊 Résultat de requête SELECT:\n` +
                               `┌────┬─────────────────┬─────────────────────┐\n` +
                               `│ ID │ Nom             │ Email               │\n` +
                               `├────┼─────────────────┼─────────────────────┤\n` +
                               `│ 1  │ John Doe        │ john@email.com      │\n` +
                               `│ 2  │ Jane Smith      │ jane@email.com      │\n` +
                               `│ 3  │ Bob Wilson      │ bob@email.com       │\n` +
                               `└────┴─────────────────┴─────────────────────┘\n` +
                               `3 lignes retournées`;
                    } else if (query.toLowerCase().includes('insert')) {
                        return `✅ Insertion réussie (simulation)\nLignes affectées: 1`;
                    } else {
                        return `✅ Requête exécutée (simulation): ${query}`;
                    }
                } catch (error) {
                    return `❌ Erreur requête: ${error.message}`;
                } finally {
                    this.isLoading = false;
                }
            }

            getStatusInfo() {
                return `📊 Statut Système:\n` +
                       `Base de données: ${this.dbConnected ? '✅ Connecté' : '❌ Déconnecté'}\n` +
                       `Type: ${this.dbConnection?.type || 'Aucun'}\n` +
                       `API URL: ${this.apiUrl}\n` +
                       `Commandes historisées: ${this.commandHistory.length}\n` +
                       `Logs en mémoire: ${this.logs.length}\n` +
                       `Navigateur: ${navigator.userAgent.split(' ')[0]}`;
            }

            async copyToClipboard(text) {
                try {
                    await navigator.clipboard.writeText(text);
                    return "✅ Copié dans le presse-papier";
                } catch (e) {
                    return "❌ Erreur copie: " + e.message;
                }
            }

            async pasteFromClipboard() {
                try {
                    const text = await navigator.clipboard.readText();
                    return `📋 Presse-papier:\n${text}`;
                } catch (e) {
                    return "❌ Erreur collage: " + e.message;
                }
            }

            async getLocation() {
                // Simulation for web
                return `📍 Position (simulation):\n` +
                       `Latitude: 48.8566\n` +
                       `Longitude: 2.3522\n` +
                       `Ville: Paris, FR\n` +
                       `Note: En web, la géolocalisation réelle nécessite HTTPS et permission`;
            }

            getDeviceInfo() {
                return `📱 Informations Appareil:\n` +
                       `Navigateur: ${navigator.userAgent}\n` +
                       `Langue: ${navigator.language}\n` +
                       `Plateforme: ${navigator.platform}\n` +
                       `En ligne: ${navigator.onLine ? '✅' : '❌'}\n` +
                       `Cookies: ${navigator.cookieEnabled ? '✅' : '❌'}\n` +
                       `Résolution: ${window.screen.width}x${window.screen.height}`;
            }

            wifiInfo() {
                return `📡 Réseau:\n` +
                       `Type: ${navigator.connection ? navigator.connection.effectiveType : 'N/A'}\n` +
                       `Connecté: ${navigator.onLine ? '✅' : '❌'}\n` +
                       `URL: ${window.location.href}\n` +
                       `Hôte: ${window.location.hostname}`;
            }

            sendNotification(msg) {
                if (!msg) return "❌ Usage: rouah notify <message>";
                
                if (Notification.permission === 'granted') {
                    new Notification('Rouah CLI', { body: msg });
                    return "✅ Notification envoyée";
                } else if (Notification.permission !== 'denied') {
                    Notification.requestPermission().then(permission => {
                        if (permission === 'granted') {
                            new Notification('Rouah CLI', { body: msg });
                        }
                    });
                    return "⚠️ Permission notification demandée";
                }
                return "❌ Permission notification refusée";
            }

            exportData(type) {
                const timestamp = new Date().toISOString().replace(/[:.]/g, '-');
                const filename = `rouah-export-${type || 'data'}-${timestamp}.txt`;
                const content = `Export Rouah Console - ${new Date().toLocaleString()}\n\n` +
                                `Commandes: ${JSON.stringify(this.commandHistory, null, 2)}\n\n` +
                                `Logs:\n${this.logs.map(log => `${log.timestamp}: ${log.message}`).join('\n')}`;
                
                const blob = new Blob([content], { type: 'text/plain' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = filename;
                a.click();
                URL.revokeObjectURL(url);
                
                return `✅ Exporté: ${filename}`;
            }

            showError(message) {
                alert(`❌ Erreur:\n${message}`);
            }
        }

        // Initialize the console when page loads
        document.addEventListener('DOMContentLoaded', () => {
            window.rouahConsole = new RouahConsole();
        });
    </script>

    <!-- PHP API Handler (embedded in same file) -->
    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['CONTENT_TYPE']) && 
        strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
        
        $input = json_decode(file_get_contents('php://input'), true);
        $action = $input['action'] ?? '';
        $api_url = $input['api_url'] ?? '';
        
        header('Content-Type: application/json');
        
        // Security: Validate API URL
        if (!filter_var($api_url, FILTER_VALIDATE_URL)) {
            echo json_encode(['error' => 'URL API invalide']);
            exit;
        }
        
        // Simulate API responses for demo
        switch ($action) {
            case 'list':
                // Simulate listing files
                $dir = $input['dir'] ?? '/';
                $items = [
                    ['name' => 'index.html', 'type' => 'file', 'size' => '1.2KB', 'modified' => '2024-01-15'],
                    ['name' => 'style.css', 'type' => 'file', 'size' => '4.5KB', 'modified' => '2024-01-15'],
                    ['name' => 'script.js', 'type' => 'file', 'size' => '8.7KB', 'modified' => '2024-01-15'],
                    ['name' => 'images', 'type' => 'dir', 'size' => '--', 'modified' => '2024-01-14'],
                    ['name' => 'uploads', 'type' => 'dir', 'size' => '--', 'modified' => '2024-01-13'],
                ];
                echo json_encode(['items' => $items, 'path' => $dir]);
                break;
                
            case 'read':
                // Simulate reading file
                $file = $input['file'] ?? '';
                $content = "<!-- Simulated file content for: " . htmlspecialchars($file) . " -->\n" .
                          "<!DOCTYPE html>\n<html>\n<head>\n    <title>Simulated File</title>\n</head>\n" .
                          "<body>\n    <h1>File: " . htmlspecialchars(basename($file)) . "</h1>\n" .
                          "    <p>This is simulated content for demonstration purposes.</p>\n" .
                          "    <p>In a real implementation, this would fetch from: " . htmlspecialchars($api_url) . "</p>\n" .
                          "</body>\n</html>";
                echo json_encode(['content' => $content, 'file' => $file]);
                break;
                
            case 'write':
                // Simulate writing file
                $file = $input['file'] ?? '';
                $content = $input['content'] ?? '';
                echo json_encode(['success' => true, 'message' => 'File written', 'file' => $file]);
                break;
                
            case 'delete':
                // Simulate deleting file
                $file = $input['file'] ?? '';
                echo json_encode(['success' => true, 'message' => 'File deleted', 'file' => $file]);
                break;
                
            case 'create':
                // Simulate creating file/folder
                $file = $input['file'] ?? '';
                $type = $input['type'] ?? 'file';
                echo json_encode(['success' => true, 'message' => ucfirst($type) . ' created', 'file' => $file]);
                break;
                
            case 'rename':
                // Simulate renaming
                $old = $input['old'] ?? '';
                $new = $input['new'] ?? '';
                echo json_encode(['success' => true, 'message' => 'Renamed', 'old' => $old, 'new' => $new]);
                break;
                
            default:
                echo json_encode(['error' => 'Action non supportée: ' . $action]);
        }
        exit;
    }
    ?>
</body>
</html>