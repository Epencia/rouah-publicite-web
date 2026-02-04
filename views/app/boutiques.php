<?php
header('Content-Type: text/html; charset=UTF-8');
date_default_timezone_set('UTC');

$articles = [];
$error = null;
$user_info = ['nom_prenom' => 'Rouah', 'user_photo_base64' => null, 'user_type' => 'image/jpeg'];

try {
    require 'database/database.php';
} catch (Exception $e) {
    $error = ['success' => false, 'message' => 'Erreur de connexion à la base de données : ' . $e->getMessage()];
}

if (!isset($error)) {
  // GET
  if (isset($_GET['id'])) {
    try {
        $stmt = $con->prepare("
            SELECT a.*, u.nom_prenom, u.telephone, u.photo AS user_photo, u.type AS user_type
            FROM articles a
            LEFT JOIN utilisateurs u ON a.utilisateur_id = u.utilisateur_id
            LEFT JOIN licences l 
                ON u.utilisateur_id = l.utilisateur_id
                AND l.etat_licence = 'Actif'
                AND CURDATE() BETWEEN l.date_debut AND l.date_fin
            WHERE a.etat = 'Actif' AND u.matricule=:id
            AND l.code_licence IS NOT NULL
        ");
        $stmt->bindParam(':id',$_GET['id']);
        $stmt->execute();
        $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($articles)) {
            $first_article = $articles[0];
            $user_info['nom_prenom'] = $first_article['nom_prenom'] ?? 'Rouah';
            $user_info['user_photo_base64'] = !empty($first_article['user_photo']) ? base64_encode($first_article['user_photo']) : null;
            $user_info['user_type'] = $first_article['user_type'] ?? 'image/jpeg';
        }

        foreach ($articles as &$article) {
            $article['photo_base64'] = !empty($article['photo']) ? base64_encode($article['photo']) : null;
            unset($article['photo']);
            $article['user_photo_base64'] = !empty($article['user_photo']) ? base64_encode($article['user_photo']) : null;
            unset($article['user_photo']);

            $albumQuery = $con->prepare("SELECT image, type FROM albums WHERE code_annonce = :code AND statut = 'Actif'");
            $albumQuery->bindValue(':code', $article['article_id'], PDO::PARAM_STR);
            $albumQuery->execute();
            $albums = $albumQuery->fetchAll(PDO::FETCH_ASSOC);

            $article['albums'] = array_map(function($m) {
                return [
                    'uri' => 'data:' . $m['type'] . ';base64,' . base64_encode($m['image']),
                    'type' => $m['type']
                ];
            }, $albums);
        }
        unset($article);
    } catch (PDOException $e) {
        $error = ['success' => false, 'message' => 'Erreur de requête : ' . $e->getMessage()];
        $articles = [];
    } catch (Exception $e) {
        $error = ['success' => false, 'message' => 'Erreur inattendue : ' . $e->getMessage()];
        $articles = [];
    }
  }// fin GET
}

$articles_json = json_encode($articles, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$error_json = json_encode($error, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rouah | <?php echo htmlspecialchars($user_info['nom_prenom']); ?></title>
  <?php include 'config/content.php'; ?>
  <link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.css" rel="stylesheet">
  <style>
    body { background-color: #f5f5f5; padding-top: 70px; }
    .navbar-logo { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; margin-right: 10px; }
    .article-container { width: 100%; max-width: 250px; background: white; border-radius: 10px; padding: 10px; margin-bottom: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
    .article-image { width: 100%; height: 150px; object-fit: cover; border-radius: 8px; margin-bottom: 8px; }
    .article-title { font-size: 14px; font-weight: 600; color: #333; margin-bottom: 5px; line-height: 1.2; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
    .article-price { font-size: 14px; font-weight: bold; color: #1E90FF; margin-bottom: 5px; }
    .user-container { display: flex; align-items: center; margin-bottom: 8px; }
    .user-image { width: 30px; height: 30px; border-radius: 15px; margin-right: 8px; object-fit: cover; }
    .user-name { font-size: 12px; color: #666; font-weight: 500; }
    .view-details-btn { background-color: #fa4447; color: white; font-size: 12px; font-weight: bold; border-radius: 5px; padding: 8px; text-align: center; border: none; width: 100%; }
    .view-details-btn:hover { background-color: #e03e41; }
    .youtube-btn { position: absolute; top: 10px; right: 10px; background: #FF0000; color: white; padding: 5px; border-radius: 50%; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; }
    .search-bar { display: flex; align-items: center; background: white; border-radius: 6px; margin: 15px; padding: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
    .search-bar input { border: none; outline: none; flex: 1; font-size: 16px; }
    .modal-content-custom { background: white; border-radius: 10px; width: 90%; max-width: 500px; max-height: 80vh; overflow-y: auto; padding: 15px; margin: auto; }
    .modal-image { width: 100%; height: 200px; object-fit: cover; border-radius: 8px; margin-bottom: 15px; }
    .modal-title { font-size: 18px; font-weight: bold; color: #333; margin-bottom: 10px; }
    .modal-description { font-size: 14px; color: #666; margin-bottom: 10px; line-height: 1.4; text-align: justify; }
    .modal-price, .modal-quantity, .modal-owner { font-size: 14px; color: #666; margin-bottom: 10px; }
    .contact-buttons { display: flex; gap: 10px; margin: 10px 0; }
    .contact-btn { flex: 1; padding: 12px; border-radius: 8px; color: white; text-align: center; font-weight: bold; text-decoration: none; }
    .call-btn { background-color: #2ecc71; } .call-btn:hover { background-color: #27ae60; }
    .sms-btn { background-color: #3498db; } .sms-btn:hover { background-color: #2b82c5; }
    .whatsapp-btn { background-color: #25D366; } .whatsapp-btn:hover { background-color: #20b558; }
    .modal-youtube-btn { display: flex; align-items: center; justify-content: center; background: #FF0000; color: white; padding: 10px; border-radius: 5px; margin-bottom: 15px; text-decoration: none; }
    .modal-youtube-btn:hover { background-color: #e60000; }
    .close-btn { background: #6c757d; color: white; padding: 15px; border-radius: 5px; text-align: center; margin: 15px auto 0 auto; border: none; width: 100%; cursor: pointer; }
    .close-btn:hover { background: #5a6268; }
    .swiper { height: 150px; margin-bottom: 8px; }
    .swiper-slide img { width: 100%; height: 100%; object-fit: cover; border-radius: 8px; }
    .swiper .swiper-pagination-bullet { background: rgba(0,0,0,0.2); width: 8px; height: 8px; margin: 0 3px; }
    .swiper .swiper-pagination-bullet-active { background: #1E90FF; }
    .modal-swiper { height: 200px; margin-bottom: 15px; }
    .store-icon {
  width: 100px;
  height: 60px;
  object-fit: contain;
  transition: transform 0.2s;
}

.store-icon:hover {
  transform: scale(1.1);
}


    /* Grid adjustments for desktop */
    @media (min-width: 768px) {
      .row.justify-content-center > .col-6 { margin-bottom: 15px; }
    }
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light bg-light fixed-top">
  <div class="container-fluid">
    <a class="navbar-brand d-flex align-items-center" href="#">
      <img src="<?php echo $user_info['user_photo_base64'] ? 'data:' . $user_info['user_type'] . ';base64,' . $user_info['user_photo_base64'] : '/assets/logo.png'; ?>" class="navbar-logo" />
      <span><?php echo htmlspecialchars($user_info['nom_prenom']); ?></span>
    </a>

    <!-- Boutons Play Store / App Store à droite -->
    <div class="d-flex ms-auto align-items-center">
      <a href="https://play.google.com/store" target="_blank" class="store-btn me-2">
        <img src="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/assets/play-store.png" alt="Play Store" class="store-icon">
      </a>
      <a href="https://www.apple.com/app-store/" target="_blank" class="store-btn">
        <img src="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/assets/app-store.png" alt="App Store" class="store-icon">
      </a>
    </div>
  </div>
</nav>


<div id="root"></div>

<script src="https://cdn.jsdelivr.net/npm/react@18.2.0/umd/react.production.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/react-dom@18.2.0/umd/react-dom.production.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@babel/standalone@7.22.5/babel.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script type="text/babel">
const { useState, useEffect } = React;

const CatalogueArticle = () => {
  const initialArticles = <?php echo $articles_json ?: '[]'; ?>;
  const initialError = <?php echo $error_json ?: 'null'; ?>;
  const [articles, setArticles] = useState(initialArticles);
  const [filteredArticles, setFilteredArticles] = useState(initialArticles);
  const [searchTerm, setSearchTerm] = useState('');
  const [error, setError] = useState(initialError);
  const [modalVisible, setModalVisible] = useState(false);
  const [selectedArticle, setSelectedArticle] = useState(null);

  const formatAmount = (value) => {
    if (!value) return "0";
    return parseFloat(value).toLocaleString("fr-FR", { minimumFractionDigits: 0 });
  };

  useEffect(() => {
    const filtered = articles.filter(
      item =>
        item.titre?.toLowerCase().includes(searchTerm.toLowerCase()) ||
        item.description?.toLowerCase().includes(searchTerm.toLowerCase()) ||
        item.nom_prenom?.toLowerCase().includes(searchTerm.toLowerCase())
    );
    setFilteredArticles(filtered);
  }, [searchTerm, articles]);

  const openModal = (article) => {
    setSelectedArticle(article);
    setModalVisible(true);
  };

  const closeModal = () => {
    setModalVisible(false);
    setSelectedArticle(null);
  };

  const initializeSwiper = (node) => {
    if (node && !node.swiper) {
      new Swiper(node, {
        loop: true,
        autoplay: { delay: 4000, disableOnInteraction: false },
        pagination: { el: '.swiper-pagination', clickable: true },
        navigation: { nextEl: '.swiper-button-next', prevEl: '.swiper-button-prev' },
      });
    }
  };

  const renderArticle = (item) => {
    const albumImages = item.albums?.filter(m => m.type.startsWith('image/')) || [];
    const sliderImages = item.photo_base64
      ? [{ uri: `data:${item.type_photo || 'image/jpeg'};base64,${item.photo_base64}`, type: item.type_photo || 'image/jpeg' }, ...albumImages]
      : albumImages;
    const youtubeId = item.youtube_url?.includes('youtube.com') ? item.youtube_url.split('v=')[1]?.split('&')[0] : item.youtube_url;

    return (
      <div className="article-container position-relative">
        {sliderImages.length > 0 ? (
          <div className="swiper" ref={initializeSwiper}>
            <div className="swiper-wrapper">
              {sliderImages.map((media, i) => (
                <div className="swiper-slide" key={i}><img src={media.uri} className="article-image"/></div>
              ))}
            </div>
            {sliderImages.length > 1 && <div className="swiper-pagination"></div>}
            {sliderImages.length > 1 && <div className="swiper-button-prev"></div>}
            {sliderImages.length > 1 && <div className="swiper-button-next"></div>}
          </div>
        ) : <img src="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/assets/logo.png" className="article-image"/>}

        {youtubeId && <a href={item.youtube_url} target="_blank" rel="noopener noreferrer" className="youtube-btn"><i className="fab fa-youtube"></i></a>}

        <div className="article-title">{item.titre || 'Sans titre'}</div>
        <div className="article-price">{item.prix ? `${formatAmount(item.prix)} ${item.devise || ''}` : 'Prix non spécifié'}</div>
        <div className="user-container">
          <img src={item.user_photo_base64 ? `data:${item.user_type || 'image/jpeg'};base64,${item.user_photo_base64}` : '<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/assets/logo.png'} className="user-image"/>
          <span className="user-name">{item.nom_prenom || 'Inconnu'}</span>
        </div>
        <button className="view-details-btn" onClick={() => openModal(item)}>Voir détails</button>
      </div>
    );
  };

const renderModalContent = () => {
  if (!selectedArticle) return null;

  const albumImages = selectedArticle.albums?.filter(m => m.type.startsWith('image/')) || [];
  const sliderImages = selectedArticle.photo_base64
    ? [{ uri: `data:${selectedArticle.type_photo || 'image/jpeg'};base64,${selectedArticle.photo_base64}` }, ...albumImages]
    : albumImages;

  const handleCall = () => { window.location.href = `tel:${selectedArticle.telephone}`; };
  const handleSMS = () => { window.location.href = `sms:${selectedArticle.telephone}`; };
  const handleWhatsApp = () => { window.open(`https://wa.me/${selectedArticle.telephone}`, '_blank'); };

  return (
    <div className="modal-content-custom" style={{ overflowY: 'auto', maxHeight: '90vh' }}>
      {sliderImages.length > 0 && (
        <div className="swiper modal-swiper" ref={initializeSwiper}>
          <div className="swiper-wrapper">
            {sliderImages.map((media, i) => (
              <div className="swiper-slide" key={i}><img src={media.uri} className="modal-image" /></div>
            ))}
          </div>
          {sliderImages.length > 1 && <div className="swiper-pagination"></div>}
          {sliderImages.length > 1 && <div className="swiper-button-prev"></div>}
          {sliderImages.length > 1 && <div className="swiper-button-next"></div>}
        </div>
      )}

      <div className="modal-title">{selectedArticle.titre || 'Sans titre'}</div>
      <div className="modal-description">{selectedArticle.description || 'Aucune description'}</div>
      <div className="modal-price">Prix : {selectedArticle.prix ? `${formatAmount(selectedArticle.prix)} ${selectedArticle.devise || ''}` : 'Non spécifié'}</div>
      <div className="modal-quantity">Stock : {formatAmount(selectedArticle.quantite) || 'Non spécifié'}</div>
      <div className="modal-owner">Vendeur : {selectedArticle.nom_prenom || 'Inconnu'}</div>

      <div className="contact-buttons">
        <button onClick={handleCall} className="contact-btn call-btn">📞 Appel</button>
        <button onClick={handleSMS} className="contact-btn sms-btn">✉️ SMS</button>
        <button onClick={handleWhatsApp} className="contact-btn whatsapp-btn">💬 WhatsApp</button>
      </div>

      {selectedArticle.youtube_url && (
        <a href={selectedArticle.youtube_url} target="_blank" rel="noopener noreferrer" className="modal-youtube-btn">
          <i className="fab fa-youtube"></i> Voir la vidéo
        </a>
      )}

      <button className="close-btn" onClick={() => setModalVisible(false)}>Fermer</button>
    </div>
  );
};


  if (error) return <div className="error-container"><div className="error-text">{error.message}</div><button className="retry-btn" onClick={() => window.location.reload()}>Réessayer</button></div>;

  return (
    <div className="container-fluid py-4">
      {articles.length > 0 && (
        <div className="search-bar mb-4">
          <i className="fas fa-search me-2 text-gray-500"></i>
          <input type="text" placeholder="Rechercher un article..." value={searchTerm} onChange={(e) => setSearchTerm(e.target.value)} className="form-control"/>
        </div>
      )}

      <div className="row g-2 justify-content-center">
        {filteredArticles.length > 0 ? filteredArticles.map(item => (
          <div className="col-6 col-md-3 d-flex justify-content-center" key={item.article_id}>{renderArticle(item)}</div>
        )) : <div className="text-center text-muted py-4">{articles.length > 0 ? `Aucun article trouvé pour "${searchTerm}"` : 'Aucun article disponible'}</div>}
      </div>

      {modalVisible && (
  <div className="modal d-block" style={{ backgroundColor: 'rgba(0,0,0,0.5)' }}>
    <div className="modal-dialog modal-dialog-centered" style={{ maxHeight: '90vh', pointerEvents: 'none' }}>
      <div style={{ pointerEvents: 'auto' }}>
        {renderModalContent()}
      </div>
    </div>
  </div>
)}


    </div>
  );
};

ReactDOM.render(<CatalogueArticle />, document.getElementById('root'));
</script>
</body>
</html>
