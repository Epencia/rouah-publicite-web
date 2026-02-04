<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>NSA PRISM - IDENTITY INTELLIGENCE FUSION CENTER</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link href="https://fonts.googleapis.com/css2?family=Roboto+Mono:wght@300;400;500;700&display=swap" rel="stylesheet">
<style>
body {
    background: #000;
    color: #0ff;
    font-family: 'Roboto Mono', monospace;
    overflow-x: hidden;
}
.glow-text { text-shadow: 0 0 12px #0ff, 0 0 24px #0ff; }
.glow-red { text-shadow: 0 0 12px #f00, 0 0 24px #f00; }
.glow-orange { text-shadow: 0 0 12px #ff8800, 0 0 24px #ff8800; }
.header-title { font-size: 2.5rem; letter-spacing: 6px; animation: flicker 4s infinite alternate; }
@keyframes flicker { 0%,100%{opacity:1;}50%{opacity:0.8;} }
.scanline {
    position: fixed; top:0; width:100%; height:6px;
    background: linear-gradient(to bottom, transparent, rgba(0,255,255,0.5));
    animation: scan 9s linear infinite; pointer-events:none; z-index:1000;
}
@keyframes scan { 0%{transform:translateY(-100%);} 100%{transform:translateY(100vh);} }
.search-bar { background: rgba(0,30,40,0.8); border:2px solid #0ff; box-shadow:0 0 20px #0ff; border-radius:5px; }
.result-card {
    background: rgba(0,30,40,0.7); border:1px solid #0ff; box-shadow:0 0 15px rgba(0,255,255,0.4);
    backdrop-filter: blur(6px); transition: all 0.3s; border-radius:8px;
}
.result-card:hover { box-shadow: 0 0 30px rgba(0,255,255,0.8); transform: scale(1.02);}
.photo-scan { position: relative; overflow: hidden; border-radius:6px; }
.photo-scan::after {
    content:''; position:absolute; top:0; left:0; right:0; bottom:0;
    background: linear-gradient(90deg, transparent 40%, rgba(0,255,255,0.4) 50%, transparent 60%);
    animation: facial-scan 2.5s infinite linear;
}
@keyframes facial-scan {0%{transform:translateX(-100%);}100%{transform:translateX(100%);} }
.intel-panel { background: rgba(0,20,30,0.7); border-left:4px solid #0ff; max-height:65vh; overflow-y:auto; border-radius:6px; }
.timeline-entry { border-left:2px solid #0ff; padding-left:15px; position:relative; margin-bottom:10px; }
.timeline-entry::before { content:''; position:absolute; left:-7px; top:8px; width:12px; height:12px; background:#0ff; border-radius:50%; box-shadow:0 0 10px #0ff; }
.status-bar { background: rgba(0,255,255,0.05); border-top:1px solid #0ff; padding:6px 20px; font-size:0.85rem; }
.loading { animation:pulse 1.5s infinite; }
@keyframes pulse {0%{opacity:0.6;}50%{opacity:1;}100%{opacity:0.6;} }
@media(max-width:992px){ .photo-scan{width:100% !important; height:auto !important;} .col-md-4, .col-md-8{flex:100%; max-width:100%;} }
</style>
</head>
<body>

<div class="scanline"></div>

<div class="container-fluid py-4 px-3">
    <div class="text-center mb-4">
        <h1 class="header-title glow-text">PRISM - IDENTITY INTELLIGENCE FUSION</h1>
        <p class="text-warning glow-orange fs-5">NATIONAL SECURITY AGENCY // SPECIAL COLLECTION SERVICE</p>
        <p id="current-time" class="fs-6 mt-1"></p>
    </div>

    <!-- Barre de recherche -->
    <div class="row justify-content-center mb-4">
        <div class="col-lg-8">
            <div class="input-group search-bar">
                <span class="input-group-text bg-black border-0 text-cyan"><i class="bi bi-search"></i></span>
                <input type="text" id="searchInput" class="form-control bg-black text-cyan border-0 fs-5" 
                       placeholder="Rechercher par nom, matricule, SSN, téléphone, email, plaque, IP..." autocomplete="off">
                <button class="btn btn-outline-cyan glow-text" id="searchBtn"><i class="bi bi-arrow-right"></i> QUERY</button>
            </div>
            <small class="text-secondary d-block text-center mt-2">Supports: NOM, SSN, TEL, EMAIL, PLATE, IP, PASSPORT, BIOMETRICS</small>
        </div>
    </div>

    <!-- Zone de résultats -->
    <div id="resultsSection" class="d-none">
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="result-card p-3" id="mainDossier"></div>
            </div>
            <div class="col-lg-4 d-flex flex-column gap-3">
                <h5 class="glow-text">FUSION INTELLIGENCE STREAM</h5>
                <div class="intel-panel p-2">
                    <h6 class="glow-orange"><i class="bi bi-diagram-3"></i> ASSOCIATED ENTITIES</h6>
                    <div id="associations"></div>
                </div>
                <div class="intel-panel p-2">
                    <h6 class="glow-orange"><i class="bi bi-clock-history"></i> RECENT ACTIVITY TIMELINE</h6>
                    <div id="timeline"></div>
                </div>
                <div class="intel-panel p-2">
                    <h6 class="glow-orange"><i class="bi bi-database"></i> DATA SOURCES FUSION</h6>
                    <div id="sources"></div>
                </div>
            </div>
        </div>
    </div>

    <div id="initialMessage" class="text-center mt-5">
        <h3 class="text-secondary">EN ATTENTE DE REQUÊTE ANALYSTE</h3>
        <p class="text-muted">Entrez un identifiant pour lancer la fusion d'intelligence multi-source</p>
    </div>
</div>

<div class="status-bar fixed-bottom text-end"><small>SYSTEM: ONLINE // CLASSIFICATION: TS//SI//NOFORN // QUERY LOG: ENABLED // <span id="uptime"></span></small></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const database = [
    {id:"SUB-7741", name:"Alexander James Kane", dob:"14/03/1987", ssn:"XXX-XX-7741", nationality:"USA",
    photo:"https://randomuser.me/api/portraits/men/32.jpg", threat:"ELEVATED", clearance:"TS/SCI", status:"ACTIVE - FIELD",
    phone:"+1-555-0199", email:"a.kane@shadowmail.net", address:"[REDACTED - LEVEL 4]",
    associations:["Kane, Elena (Épouse)","Viktor Petrov (Contact Moscou)","Orion Cell Group"],
    timeline:["2025-12-22 14:30 - Entrée frontière Canada-USA","2025-12-21 09:15 - Communication cryptée avec source RU","2025-12-20 23:47 - Accès terminal sécurisé ORION","2025-12-19 02:11 - Détection biométrique aéroport CDG"],
    sources:["ECHELON SIGINT","PRISM Metadata","FBI NCIC","DHS Traveler","NSA Biometrics","CIA HUMINT"]},
    {id:"SUB-8920", name:"Elena Maria Petrova", dob:"22/08/1990", ssn:"Foreign National", nationality:"Russie / USA",
    photo:"https://randomuser.me/api/portraits/women/44.jpg", threat:"HIGH", clearance:"NONE", status:"WATCHLIST",
    phone:"+7-999-123-4567", email:"[INTERCEPTED]", address:"Moscow & New York",
    associations:["Kane, Alexander (Époux)","FSB Directorate K","GRU Asset?"],
    timeline:["2025-12-23 03:20 - Message crypté reçu de Moscou","2025-12-22 18:00 - Réunion avec contact non identifié","2025-12-21 11:45 - Voyage vers Washington D.C."],
    sources:["FISA Warrant","Five Eyes SIGINT","MI6 Liaison","Passport Control"]}
];

const searchInput=document.getElementById('searchInput');
const searchBtn=document.getElementById('searchBtn');
const resultsSection=document.getElementById('resultsSection');
const initialMessage=document.getElementById('initialMessage');
const mainDossier=document.getElementById('mainDossier');
const associations=document.getElementById('associations');
const timeline=document.getElementById('timeline');
const sources=document.getElementById('sources');

function performSearch(){
    const query=searchInput.value.trim().toLowerCase();
    if(!query) return;
    mainDossier.innerHTML=`<div class="text-center loading">LOADING INTELLIGENCE...</div>`;
    resultsSection.classList.remove('d-none'); initialMessage.classList.add('d-none');

    setTimeout(()=>{
        const result = database.filter(p =>
            p.name.toLowerCase().includes(query) ||
            p.id.toLowerCase().includes(query) ||
            p.ssn.toLowerCase().includes(query) ||
            p.phone.includes(query) ||
            p.email.toLowerCase().includes(query)
        );
        if(result.length){
            displaySubject(result[0]);
        } else {
            mainDossier.innerHTML=`<h4 class="text-warning glow-orange">NO MATCH FOUND // QUERY: "${query}"</h4><p>Aucun sujet correspondant dans les bases fusionnées.</p>`;
        }
    }, 700);
}

function displaySubject(subject){
    const threatClass = (subject.threat==="HIGH" || subject.threat==="CRITICAL") ? 'glow-red' : 'glow-orange';
    mainDossier.innerHTML=`
        <div class="row">
            <div class="col-md-4 text-center position-relative">
                <div class="photo-scan d-inline-block" style="width:280px;height:340px;border:3px solid #0ff;box-shadow:0 0 20px #0ff;">
                    <img src="${subject.photo}" class="img-fluid h-100 w-100" style="object-fit:cover;">
                </div>
                <h3 class="mt-2 glow-text">${subject.id}</h3>
                <h4 class="${threatClass}">THREAT: ${subject.threat}</h4>
                <span class="badge bg-${subject.threat==="HIGH"?"danger":"warning"} fs-6">MATCH: 99.8%</span>
            </div>
            <div class="col-md-8">
                <h2 class="glow-text">${subject.name}</h2>
                <div class="row mt-3">
                    <div class="col-6">
                        <p><strong>Date de naissance:</strong> ${subject.dob}</p>
                        <p><strong>Nationalité:</strong> ${subject.nationality}</p>
                        <p><strong>SSN/Passeport:</strong> ${subject.ssn}</p>
                        <p><strong>Téléphone:</strong> ${subject.phone}</p>
                    </div>
                    <div class="col-6">
                        <p><strong>Email:</strong> ${subject.email}</p>
                        <p><strong>Statut:</strong> <span class="text-success">${subject.status}</span></p>
                        <p><strong>Habilitation:</strong> ${subject.clearance}</p>
                        <p><strong>Adresse:</strong> ${subject.address}</p>
                    </div>
                </div>
            </div>
        </div>
    `;
    associations.innerHTML = subject.associations.map(a=>`<p class="mb-1">→ ${a}</p>`).join('');
    timeline.innerHTML = subject.timeline.map(t=>`<div class="timeline-entry"><small class="text-secondary">${t.split(' - ')[0]}</small><br><span>${t.split(' - ')[1]}</span></div>`).join('');
    sources.innerHTML = subject.sources.map(s=>`<div class="badge bg-dark text-cyan border border-cyan me-2 mb-2">${s}</div>`).join('');
}

searchBtn.addEventListener('click',performSearch);
searchInput.addEventListener('keypress', e=>{if(e.key==='Enter') performSearch();});

function updateTime(){
    const now=new Date();
    document.getElementById('current-time').textContent=now.toLocaleDateString('fr-FR',{weekday:'long',year:'numeric',month:'long',day:'numeric'})+' '+now.toLocaleTimeString('fr-FR',{hour12:false});
}
let uptimeSeconds=0;
setInterval(()=>{
    uptimeSeconds+=43;
    const d=Math.floor(uptimeSeconds/86400), h=Math.floor((uptimeSeconds%86400)/3600), m=Math.floor((uptimeSeconds%3600)/60);
    document.getElementById('uptime').textContent=`UPTIME: ${d}d ${h}h ${m}m`;
},43000);
updateTime(); setInterval(updateTime,1000);
</script>
</body>
</html>
