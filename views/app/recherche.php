<?php
require 'database/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $search_term = isset($input['search_term']) ? trim($input['search_term']) : '';

    $response = performSearch($search_term, $con);
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

function performSearch($search_term, $con) {
    if (empty($search_term)) {
        return ['success' => false, 'data' => [], 'count' => 0];
    }

    try {
        $sql_articles = "
            SELECT 
                'article' as result_type,
                a.article_id,
                a.titre,
                a.description,
                a.prix,
                a.devise,
                a.quantite,
                a.youtube_url,
                a.photo as photo_principale,
                a.type_photo as type_photo,
                a.utilisateur_id,
                a.etat,
                u.nom_prenom,
                u.photo as user_photo,
                u.type as user_type_photo
            FROM articles a
            LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id
            WHERE a.etat = 'Actif' 
              AND (a.titre LIKE :search OR a.description LIKE :search OR u.nom_prenom LIKE :search)
        ";

        $sql_annonces = "
            SELECT 
                'annonce' as result_type,
                an.code,
                an.titre,
                an.description,
                an.date,
                an.heure,
                an.categorie,
                an.prix,
                an.quantite,
                an.montant,
                an.vues,
                an.photo as photo_principale,
                an.type as type_photo,
                an.utilisateur_id,
                an.etat,
                an.propriete_json,
                u.nom_prenom,
                u.photo as user_photo,
                u.type as user_type_photo
            FROM annonces an
            LEFT JOIN utilisateurs u ON an.utilisateur_id = u.utilisateur_id
            WHERE an.etat = 'Actif' 
              AND (an.titre LIKE :search OR an.description LIKE :search OR an.categorie LIKE :search OR u.nom_prenom LIKE :search)
        ";

        $stmt_articles = $con->prepare($sql_articles);
        $search_param = "%$search_term%";
        $stmt_articles->bindParam(':search', $search_param);
        $stmt_articles->execute();
        $articles = $stmt_articles->fetchAll(PDO::FETCH_ASSOC);

        $stmt_annonces = $con->prepare($sql_annonces);
        $stmt_annonces->bindParam(':search', $search_param);
        $stmt_annonces->execute();
        $annonces = $stmt_annonces->fetchAll(PDO::FETCH_ASSOC);

        $all_results = array_merge($articles, $annonces);

        usort($all_results, function($a, $b) use ($search_term) {
            $a_score = 0;
            $b_score = 0;
            if (stripos($a['titre'], $search_term) === 0) $a_score += 3;
            if (stripos($b['titre'], $search_term) === 0) $b_score += 3;
            if (stripos($a['titre'], $search_term) !== false) $a_score += 2;
            if (stripos($b['titre'], $search_term) !== false) $b_score += 2;
            if (stripos($a['nom_prenom'], $search_term) !== false) $a_score += 2;
            if (stripos($b['nom_prenom'], $search_term) !== false) $b_score += 2;
            if (stripos($a['description'], $search_term) !== false) $a_score += 1;
            if (stripos($b['description'], $search_term) !== false) $b_score += 1;
            return $b_score - $a_score;
        });

        $formatted_results = [];
        foreach ($all_results as $row) {
            $base_item = [
                'titre' => $row['titre'],
                'description' => $row['description'],
                'utilisateur_id' => $row['utilisateur_id'],
                'etat' => $row['etat'],
                'nom_prenom' => $row['nom_prenom']
            ];

            $user_photo = $row['user_photo'] ? 'data:image/jpeg;base64,' . base64_encode($row['user_photo']) : null;
            $code_annonce = $row['result_type'] === 'article' ? $row['article_id'] : $row['code'];
            $albumQuery = $con->prepare("SELECT image, type FROM albums WHERE code_annonce = :code AND statut='Actif'");
            $albumQuery->bindValue(':code', $code_annonce, PDO::PARAM_STR);
            $albumQuery->execute();
            $albums = $albumQuery->fetchAll(PDO::FETCH_ASSOC);

            $albums_data = [];
            foreach ($albums as $album) {
                $albums_data[] = [
                    'id' => uniqid(),
                    'image' => 'data:' . $album['type'] . ';base64,' . base64_encode($album['image']),
                    'type' => $album['type']
                ];
            }

            $photo_principale = $row['photo_principale'] ? 'data:' . $row['type_photo'] . ';base64,' . base64_encode($row['photo_principale']) : null;

            if ($row['result_type'] === 'article') {
                $formatted_results[] = array_merge($base_item, [
                    'resultType' => 'article',
                    'id' => $row['article_id'],
                    'article_id' => $row['article_id'],
                    'prix' => $row['prix'],
                    'devise' => $row['devise'],
                    'quantite' => $row['quantite'],
                    'youtube_url' => $row['youtube_url'],
                    'photo_principale' => $photo_principale,
                    'type_photo' => $row['type_photo'],
                    'user_photo' => $user_photo,
                    'albums' => $albums_data
                ]);
            } else {
                $propriete_json = $row['propriete_json'] ? json_decode($row['propriete_json'], true) : null;
                $formatted_results[] = array_merge($base_item, [
                    'resultType' => 'annonce',
                    'id' => $row['code'],
                    'code' => $row['code'],
                    'date' => $row['date'],
                    'heure' => $row['heure'],
                    'categorie' => $row['categorie'],
                    'prix' => $row['prix'],
                    'quantite' => $row['quantite'],
                    'montant' => $row['montant'],
                    'vues' => $row['vues'],
                    'photo_principale' => $photo_principale,
                    'type_photo' => $row['type_photo'],
                    'propriete_json' => $propriete_json,
                    'user_photo' => $user_photo,
                    'albums' => $albums_data
                ]);
            }
        }

        return [
            'success' => true,
            'data' => $formatted_results,
            'count' => count($formatted_results),
            'search_term' => $search_term
        ];
    } catch (PDOException $e) {
        error_log("Erreur recherche: " . $e->getMessage());
        return ['success' => false, 'data' => [], 'count' => 0, 'message' => 'Erreur de requête: ' . $e->getMessage()];
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rouah | Recherche </title>
<!-- Bootstrap 5 CSS -->
    <?php include 'config/content.php'; ?>
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
<style>
  body { font-family: Arial, sans-serif; background:#f5f5f5; margin:0; padding:0;}
  .container { max-width:1200px; margin:0 auto; padding:20px;}
  .search-bar { display:flex; background:#fff; border-radius:12px; border:1px solid #E2E8F0; padding:10px 15px; margin-bottom:20px; align-items:center;}
  .search-bar input { flex:1; border:none; outline:none; font-size:16px; color:#333;}
  .search-bar button { border:none; background:#E2E8F0; border-radius:50%; padding:5px 8px; cursor:pointer;}
  .results-count { font-weight:600; margin-bottom:10px; color:#1E293B;}
  .grid { 
    display:grid; 
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); 
    gap:15px;
  }
  @media (min-width: 768px) {
    .grid { grid-template-columns: repeat(4, 1fr); }
  }
  @media (max-width: 767px) {
    .grid { grid-template-columns: repeat(2, 1fr); }
  }
  .card { background:white; border-radius:12px; overflow:hidden; box-shadow:0 2px 4px rgba(0,0,0,0.1); display:flex; flex-direction:column; position:relative;}
  .media-container { position:relative; width:100%; height:150px; overflow:hidden; background:#f0f0f0; }
  .media-container img, .media-container video { width:100%; height:150px; object-fit:cover; display:block; }
  .badge { position:absolute; top:8px; left:8px; background:#1E90FF; color:white; font-size:10px; padding:4px 6px; border-radius:6px; z-index:2;}
  .annonce-badge { background:#fa4447; }
  .quantity-badge { position:absolute; bottom:8px; right:8px; background:rgba(34,197,94,0.9); color:white; font-size:9px; padding:3px 6px; border-radius:4px; z-index:2;}
  .media-count-badge { position:absolute; bottom:8px; left:8px; background:rgba(0,0,0,0.7); color:white; font-size:10px; padding:3px 6px; border-radius:4px; display:flex; align-items:center; gap:3px; z-index:2;}
  .card-content { padding:12px; flex:1; display:flex; flex-direction:column;}
  .card-title { font-size:14px; font-weight:600; color:#333; margin-bottom:6px; line-height:18px;}
  .card-price { font-size:14px; font-weight:bold; color:#1E90FF; margin-bottom:6px;}
  .card-description { font-size:12px; color:#666; line-height:16px; margin-bottom:8px;}
  .user { display:flex; align-items:center; margin-bottom:8px;}
  .user img { width:24px; height:24px; border-radius:50%; margin-right:8px; background:#f0f0f0;}
  .user-info { font-size:11px; color:#666; font-weight:500;}
  .skeleton { background:#e0e0e0; height:150px; border-radius:12px; margin-bottom:10px; }
  .skeleton-text { height:14px; background:#e0e0e0; border-radius:4px; margin:6px 0;}
  .no-results { text-align:center; color:#64748B; padding:40px;}
  .swiper-buttons { position:absolute; top:50%; transform:translateY(-50%); width:100%; display:flex; justify-content:space-between; padding:0 5px; box-sizing:border-box; pointer-events:none; }
  .swiper-buttons button { background:rgba(0,0,0,0.5); border:none; color:white; padding:5px 8px; border-radius:4px; cursor:pointer; pointer-events:auto;}
</style>
</head>
<body>
	
                       <div style="padding:10px">
                       	 <a style="float:left;" class="btn btn-outline-secondary me-2" href="<?php echo rtrim((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER["PHP_SELF"]), '/'); ?>/app/bienvenue">
                            <i class="bi bi-arrow-left me-2"></i>Je cherche
                        </a>
                       </div><br>
                    

<div class="container">
	

  <div class="search-bar">
    <input type="text" id="searchInput" placeholder="Rechercher des articles ou annonces...">
    <button id="clearBtn">x</button>
  </div>
  <div id="resultsCount" class="results-count"></div>
  <div id="resultsGrid" class="grid"></div>
  <div id="noResults" class="no-results" style="display:none;">
    <p>Aucun résultat trouvé</p>
  </div>
</div>

<script>
const searchInput = document.getElementById('searchInput');
const clearBtn = document.getElementById('clearBtn');
const resultsGrid = document.getElementById('resultsGrid');
const resultsCount = document.getElementById('resultsCount');
const noResults = document.getElementById('noResults');
let timeoutId = null;

const formatAmount = (value) => value ? parseFloat(value).toLocaleString("fr-FR", { minimumFractionDigits: 0 }) : "0";

function createSwiper(item) {
  const medias = [];
  if (item.photo_principale) medias.push({ uri: item.photo_principale, type: item.type_photo || 'image/jpeg' });
  if (item.albums) item.albums.forEach(a => medias.push({ uri: a.image, type: a.type || 'image/jpeg' }));

  let currentIndex = 0;
  let autoplayInterval = null;

  const container = document.createElement('div');
  container.className = 'media-container';

  let imgTag = document.createElement(medias[0]?.type?.startsWith('video') ? 'video' : 'img');
  if (medias[0]?.type?.startsWith('video')) { imgTag.controls = true; imgTag.src = medias[0].uri; } 
  else imgTag.src = medias[0]?.uri || '';
  if (medias[0]) container.appendChild(imgTag);

  const updateMedia = (index) => {
    if (medias[index]) {
      container.removeChild(imgTag);
      imgTag = document.createElement(medias[index].type.startsWith('video') ? 'video' : 'img');
      if (medias[index].type.startsWith('video')) { imgTag.controls = true; imgTag.src = medias[index].uri; } 
      else imgTag.src = medias[index].uri;
      container.insertBefore(imgTag, btns || null);
    }
  };

  if (medias.length > 1) {
    const btns = document.createElement('div');
    btns.className = 'swiper-buttons';
    const prevBtn = document.createElement('button');
    prevBtn.textContent = '<';
    const nextBtn = document.createElement('button');
    nextBtn.textContent = '>';
    btns.appendChild(prevBtn);
    btns.appendChild(nextBtn);
    container.appendChild(btns);

    const startAutoplay = () => {
      autoplayInterval = setInterval(() => {
        currentIndex = (currentIndex + 1) % medias.length;
        updateMedia(currentIndex);
      }, 3000);
    };

    const stopAutoplay = () => {
      if (autoplayInterval) {
        clearInterval(autoplayInterval);
        autoplayInterval = null;
      }
    };

    prevBtn.addEventListener('click', () => { 
      stopAutoplay();
      currentIndex = (currentIndex - 1 + medias.length) % medias.length; 
      updateMedia(currentIndex); 
    });

    nextBtn.addEventListener('click', () => { 
      stopAutoplay();
      currentIndex = (currentIndex + 1) % medias.length; 
      updateMedia(currentIndex); 
    });

    container.addEventListener('mouseenter', stopAutoplay);
    container.addEventListener('mouseleave', startAutoplay);

    startAutoplay();
  }

  if (item.resultType === 'article' && item.quantite) {
    const qBadge = document.createElement('div');
    qBadge.className = 'quantity-badge';
    qBadge.textContent = `${item.quantite} dispo.`;
    container.appendChild(qBadge);
  }

  if (medias.length > 1) {
    const mBadge = document.createElement('div');
    mBadge.className = 'media-count-badge';
    mBadge.textContent = `${medias.length} médias`;
    container.appendChild(mBadge);
  }

  return container;
}

const renderCard = (item) => {
  const card = document.createElement('div');
  card.className = 'card';
  const media = createSwiper(item);
  card.appendChild(media);

  const badge = document.createElement('div');
  badge.className = `badge ${item.resultType === 'article' ? '' : 'annonce-badge'}`;
  badge.textContent = item.resultType === 'article' ? 'Article' : 'Annonce';
  card.appendChild(badge);

  const content = document.createElement('div');
  content.className = 'card-content';
  const title = document.createElement('div'); 
  title.className = 'card-title'; 
  title.textContent = item.titre || 'Sans titre';
  
  const price = document.createElement('div'); 
  price.className = 'card-price';
  price.textContent = item.resultType === 'article' 
    ? `${formatAmount(item.prix)} ${item.devise || ''}` 
    : item.montant ? formatAmount(item.montant) : item.prix ? formatAmount(item.prix) : 'Montant non spécifié';
  
  const desc = document.createElement('div'); 
  desc.className = 'card-description'; 
  desc.textContent = item.description || '';

  const userDiv = document.createElement('div'); 
  userDiv.className = 'user';
  const userImg = document.createElement('img'); 
  userImg.src = item.user_photo || '../assets/logo.png'; 
  userImg.onerror = function() { this.style.display = 'none'; };
  const userInfo = document.createElement('div'); 
  userInfo.className = 'user-info'; 
  userInfo.textContent = item.nom_prenom || 'Inconnu';
  userDiv.appendChild(userImg); 
  userDiv.appendChild(userInfo);

  content.appendChild(title); 
  content.appendChild(price); 
  content.appendChild(desc); 
  content.appendChild(userDiv);
  card.appendChild(content);

  card.addEventListener('click', () => {
    const url = item.resultType === 'article' ? `DetailsArticle/${item.article_id}` : `DetailsAnnonce/${item.code}`;
    window.location.href = url;
  });

  return card;
};

const renderSkeletons = (count = 4) => {
  resultsGrid.innerHTML = '';
  for (let i = 0; i < count; i++) {
    const s = document.createElement('div'); 
    s.className = 'card';
    const sMedia = document.createElement('div'); 
    sMedia.className = 'skeleton';
    const sTitle = document.createElement('div'); 
    sTitle.className = 'skeleton-text'; 
    sTitle.style.width = '80%';
    const sPrice = document.createElement('div'); 
    sPrice.className = 'skeleton-text'; 
    sPrice.style.width = '60%';
    const sDesc = document.createElement('div'); 
    sDesc.className = 'skeleton-text'; 
    sDesc.style.width = '40%';
    s.appendChild(sMedia); 
    s.appendChild(sTitle); 
    s.appendChild(sPrice); 
    s.appendChild(sDesc);
    resultsGrid.appendChild(s);
  }
};

const performSearch = async (query) => {
  if (!query.trim()) {
    resultsGrid.innerHTML = '';
    resultsCount.textContent = '';
    noResults.style.display = 'none';
    return;
  }

  renderSkeletons();
  try {
    const response = await fetch(window.location.href, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ search_term: query })
    });
    const data = await response.json();

    resultsGrid.innerHTML = '';
    if (data.success && data.data.length > 0) {
      data.data.forEach(item => resultsGrid.appendChild(renderCard(item)));
      resultsCount.textContent = `${data.data.length} résultat${data.data.length > 1 ? 's' : ''} trouvé${data.data.length > 1 ? 's' : ''}`;
      noResults.style.display = 'none';
    } else {
      resultsCount.textContent = '';
      noResults.style.display = 'block';
    }
  } catch (err) {
    console.error(err);
    resultsGrid.innerHTML = '';
    resultsCount.textContent = '';
    noResults.style.display = 'block';
  }
};

searchInput.addEventListener('input', (e) => {
  clearTimeout(timeoutId);
  timeoutId = setTimeout(() => performSearch(e.target.value), 500);
});

clearBtn.addEventListener('click', () => {
  searchInput.value = '';
  resultsGrid.innerHTML = '';
  resultsCount.textContent = '';
  noResults.style.display = 'none';
});
</script>
</body>
</html>