<?php
// api/create-article.php - VERSION COMPLÈTE CORRIGÉE
error_reporting(E_ALL);
// ═══════════════════════════════════════════════════════════════
// ✅ IMPORTATION SYSTÈME DE NETTOYAGE
// ═══════════════════════════════════════════════════════════════
require_once __DIR__ . '/sanitize-helper.php';
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Headers AVANT toute sortie
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
    exit;
}

// ===== FONCTIONS UTILITAIRES =====
function generateSlug($titre) {
    $slug = iconv('UTF-8', 'ASCII//TRANSLIT', $titre);
    $slug = preg_replace('/[^a-zA-Z0-9\s-]/', '', $slug);
    $slug = strtolower(trim($slug));
    $slug = preg_replace('/[\s-]+/', '-', $slug);
    $slug = trim($slug, '-');
    return substr($slug, 0, 80);
}

function generateSEOTitle($titre, $categorie) {
    $seoTitle = $titre;
    if (!stripos($seoTitle, 'Cameroun')) {
        $seoTitle .= ' - Cameroun';
    }
    if ($categorie) {
        $seoTitle .= ' | ' . $categorie;
    }
    $seoTitle .= ' | Camer Flash Infos';
    return substr($seoTitle, 0, 60) . (strlen($seoTitle) > 60 ? '...' : '');
}

function generateMetaDescription($extrait, $categorie) {
    $desc = substr($extrait, 0, 140);
    if (!stripos($desc, 'Cameroun')) {
        $desc .= ' - Actualités Cameroun';
    }
    if ($categorie) {
        $desc .= ' | ' . $categorie . ' Cameroun';
    }
    return substr($desc, 0, 157) . '...';
}

function generateKeywords($titre, $categorie) {
    $keywords = ['Cameroun', 'Actualités Cameroun', 'Camer Flash Infos'];
    if ($categorie) {
        $keywords[] = $categorie;
        $keywords[] = $categorie . ' Cameroun';
    }
    $words = explode(' ', strtolower($titre));
    foreach ($words as $word) {
        if (strlen($word) > 3) {
            $keywords[] = $word;
        }
    }
    $keywords = array_merge($keywords, ['Douala', 'Yaoundé', 'Afrique']);
    return implode(', ', array_slice(array_unique($keywords), 0, 15));
}

// ===== GÉNÉRATION HTML =====
function generateArticleHTML($data, $articleId, $slug) {
    $seoTitle = generateSEOTitle($data['titre'], $data['categorie']);
    $metaDesc = generateMetaDescription($data['extrait'], $data['categorie']);
    $keywords = generateKeywords($data['titre'], $data['categorie']);
    $dateISO = date('c');
    $dateFR = date('d/m/Y');
    
    // URL dynamique
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $baseUrl = $protocol . '://' . $_SERVER['HTTP_HOST'];
    $articleUrl = $baseUrl . '/articles/' . $slug . '.html';
    
    // Hero avec overlay amélioré
    $heroStyle = 'background-image: url(\'' . htmlspecialchars($data['image'], ENT_QUOTES, 'UTF-8') . '\'); background-size: cover; background-position: center;';
    
    // Vidéo YouTube
    $videoHTML = '';
    if (isset($data['video_url']) && !empty($data['video_url'])) {
        preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&]+)/', $data['video_url'], $matches);
        if (!empty($matches[1])) {
            $videoId = htmlspecialchars($matches[1], ENT_QUOTES, 'UTF-8');
            $videoHTML = '<div class="video-container"><div class="video-wrapper"><iframe src="https://www.youtube.com/embed/' . $videoId . '" allowfullscreen loading="lazy"></iframe></div></div>';
        }
    }
    
    $contenuHTML = '<p class="first-paragraph">' . nl2br(htmlspecialchars($data['contenu'], ENT_QUOTES, 'UTF-8')) . '</p>';
    
    // ===== GALERIE D'IMAGES =====
    $galleryHTML = '';
    $imagesArray = [];
    
    // Récupérer toutes les images
    if (isset($data['images']) && !empty($data['images'])) {
        if (is_string($data['images'])) {
            $imagesArray = json_decode($data['images'], true);
        } else {
            $imagesArray = $data['images'];
        }
    }
    
    // Supprimer la première image (déjà utilisée comme hero)
    $galleryImages = array_slice($imagesArray, 1);
    
    // Générer la galerie si il y a d'autres images
    if (count($galleryImages) > 0) {
        $galleryHTML = '<section class="article-gallery"><h3><i class="fas fa-images"></i> Galerie Photos</h3><div class="gallery-grid">';
        foreach ($galleryImages as $index => $image) {
            $galleryHTML .= '
                <div class="gallery-item">
                    <img src="' . htmlspecialchars($image, ENT_QUOTES, 'UTF-8') . '" 
                         alt="' . htmlspecialchars($data['titre'], ENT_QUOTES, 'UTF-8') . ' - Image ' . ($index + 2) . '" 
                         loading="lazy">
                </div>';
        }
        $galleryHTML .= '</div></section>';
    }
    
    // Charger articles pour les similaires
    $articlesFile = dirname(__DIR__) . '/articles.json';
    $allArticles = [];
    if (file_exists($articlesFile)) {
        $articlesData = json_decode(file_get_contents($articlesFile), true);
        if ($articlesData && isset($articlesData['articles'])) {
            $allArticles = array_values($articlesData['articles']);
        }
    }
    
    // Filtrer articles similaires (même catégorie, exclure l'actuel)
    $similarArticles = array_filter($allArticles, function($article) use ($articleId, $data) {
        return $article['id'] !== $articleId && $article['categorie'] === $data['categorie'];
    });
    
    // Limiter à 3 articles
    $similarArticles = array_slice($similarArticles, 0, 3);
    
    // Générer HTML articles similaires
    $similarHTML = '';
    if (count($similarArticles) > 0) {
        $similarHTML = '<section class="similar-articles"><h2><i class="fas fa-newspaper"></i> Articles Similaires</h2><div class="similar-grid">';
        foreach ($similarArticles as $similar) {
            $similarSlug = isset($similar['slug']) ? $similar['slug'] : 'article.html?id=' . $similar['id'];
            $similarUrl = $baseUrl . '/articles/' . $similarSlug . '.html';
            $similarHTML .= '
                <article class="similar-card">
                    <a href="' . $similarUrl . '">
                        <img src="' . htmlspecialchars($similar['image'], ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($similar['titre'], ENT_QUOTES, 'UTF-8') . '" loading="lazy">
                        <div class="similar-content">
                            <span class="similar-category">' . htmlspecialchars($similar['categorie'], ENT_QUOTES, 'UTF-8') . '</span>
                            <h3>' . htmlspecialchars($similar['titre'], ENT_QUOTES, 'UTF-8') . '</h3>
                            <p>' . htmlspecialchars(substr($similar['extrait'], 0, 100), ENT_QUOTES, 'UTF-8') . '...</p>
                        </div>
                    </a>
                </article>';
        }
        $similarHTML .= '</div></section>';
    }
    
    return '<!DOCTYPE html>
<html lang="fr-CM">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') . '</title>
    <meta name="description" content="' . htmlspecialchars($metaDesc, ENT_QUOTES, 'UTF-8') . '">
    <meta name="keywords" content="' . htmlspecialchars($keywords, ENT_QUOTES, 'UTF-8') . '">
    <meta name="author" content="Camer Flash Infos">
    <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large">
    <link rel="canonical" href="' . $articleUrl . '">
    
    <meta property="og:type" content="article">
    <meta property="og:title" content="' . htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') . '">
    <meta property="og:description" content="' . htmlspecialchars($metaDesc, ENT_QUOTES, 'UTF-8') . '">
    <meta property="og:image" content="' . htmlspecialchars($data['image'], ENT_QUOTES, 'UTF-8') . '">
    <meta property="og:url" content="' . $articleUrl . '">
    <meta property="og:site_name" content="Camer Flash Infos">
    
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="' . htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') . '">
    <meta name="twitter:description" content="' . htmlspecialchars($metaDesc, ENT_QUOTES, 'UTF-8') . '">
    <meta name="twitter:image" content="' . htmlspecialchars($data['image'], ENT_QUOTES, 'UTF-8') . '">
    
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" as="style" onload="this.rel=\'stylesheet\'">
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, sans-serif; background: linear-gradient(135deg,rgb(0, 114, 221) 0%,rgb(0, 51, 80) 100%); color: #2d3748; line-height: 1.6; min-height: 100vh; }
        .top-bar { background: rgba(255,255,255,0.95); padding: 1rem 0; border-bottom: 3px solidrgb(3, 102, 148); }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; display: flex; justify-content: space-between; align-items: center; }
        .logo { color:rgb(0, 95, 204); font-size: 1.8rem; font-weight: 700; text-decoration: none; display: flex; align-items: center; gap: 10px; }
        .back-btn { background:rgb(0, 102, 150); color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; display: flex; align-items: center; gap: 8px; transition: 0.3s; }
        .back-btn:hover { background:rgb(90, 166, 216); transform: translateY(-2px); }
        .article-container { max-width: 1200px; margin: 30px auto; padding: 0 20px; display: grid; grid-template-columns: 1fr; gap: 40px; }
        
        /* HERO AMÉLIORÉ - Texte en bas */
        .article-hero { 
            height: 500px; 
            border-radius: 20px; 
            overflow: hidden; 
            position: relative; 
            margin-bottom: 30px; 
            box-shadow: 0 10px 40px rgba(0,0,0,0.3); 
            ' . $heroStyle . ' 
        }
        .hero-overlay { 
            position: absolute; 
            bottom: 0; 
            left: 0; 
            right: 0; 
            background: linear-gradient(transparent, rgba(0,0,0,0.95)); 
            padding: 40px 20px 20px; 
            color: white; 
            min-height: 50%;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
        }
        .category { background:rgb(0, 53, 97); color: white; padding: 8px 16px; border-radius: 20px; font-size: 0.9rem; font-weight: 600; margin-bottom: 15px; display: inline-block; }
        .article-hero h1 { font-size: 2.2rem; margin-bottom: 15px; line-height: 1.2; font-weight: 700; text-shadow: 2px 2px 4px rgba(0,0,0,0.5); }
        .meta { display: flex; gap: 25px; font-size: 1rem; opacity: 0.95; }
        .meta span { display: flex; align-items: center; gap: 8px; }
        
        .article-main { background: white; border-radius: 20px; padding: 40px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); font-size: 1.1rem; }
        .video-container { background: #f8f9fa; border-radius: 15px; overflow: hidden; margin-bottom: 30px; }
        .video-wrapper { position: relative; padding-bottom: 56.25%; height: 0; }
        .video-wrapper iframe { position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: none; }
        .excerpt { font-size: 1.3rem; color: #333; margin-bottom: 30px; padding-bottom: 30px; border-bottom: 3px solid #667eea; line-height: 1.7; font-style: italic; font-weight: 500; }
        .body { font-size: 1.1rem; line-height: 1.7; color: #4a5568; }
        .body p { margin-bottom: 25px; text-align: justify; }
        .first-paragraph::first-letter { float: left; font-size: 4.5rem; line-height: 0.85; font-weight: bold; margin: 0.05em 0.1em 0 0; color: #667eea; }
        
        /* GALERIE D\'IMAGES */
        .article-gallery { margin: 40px 0; }
        .article-gallery h3 { color: #1a202c; font-size: 1.8rem; margin-bottom: 25px; display: flex; align-items: center; gap: 12px; }
        .gallery-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        .gallery-item { border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.1); transition: transform 0.3s ease; }
        .gallery-item:hover { transform: scale(1.02); }
        .gallery-item img { width: 100%; height: 250px; object-fit: cover; display: block; }
        
        .share { margin-top: 50px; padding-top: 40px; border-top: 2px solid #e5e7eb; }
        .share-buttons { display: flex; gap: 15px; flex-wrap: wrap; }
        .share-btn { padding: 12px 25px; border-radius: 10px; text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 10px; transition: 0.3s; }
        .share-btn.whatsapp { background: #25D366; color: white; }
        .share-btn.facebook { background: #3b5998; color: white; }
        .share-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        
        /* ARTICLES SIMILAIRES */
        .similar-articles { background: white; border-radius: 20px; padding: 40px; margin-top: 30px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); }
        .similar-articles h2 { color: #1a202c; font-size: 1.8rem; margin-bottom: 30px; display: flex; align-items: center; gap: 12px; }
        .similar-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 25px; }
        .similar-card { background: #f8f9fa; border-radius: 15px; overflow: hidden; transition: all 0.3s ease; border: 2px solid transparent; }
        .similar-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.15); border-color: #667eea; }
        .similar-card a { text-decoration: none; color: inherit; display: block; }
        .similar-card img { width: 100%; height: 180px; object-fit: cover; }
        .similar-content { padding: 20px; }
        .similar-category { background: #667eea; color: white; padding: 4px 12px; border-radius: 12px; font-size: 0.8rem; font-weight: 600; }
        .similar-card h3 { color: #1a202c; font-size: 1.1rem; margin: 12px 0; line-height: 1.4; }
        .similar-card p { color: #4a5568; font-size: 0.95rem; line-height: 1.5; }
        
        /* SECTION COMMENTAIRES */
        .comments-section { background: white; border-radius: 20px; padding: 40px; margin-top: 30px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); }
        .comments-section h2 { color: #1a202c; font-size: 1.8rem; margin-bottom: 30px; display: flex; align-items: center; gap: 12px; }
        .comment-form { background: #f8f9fa; padding: 25px; border-radius: 15px; margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #2d3748; font-weight: 600; }
        .form-group input, .form-group textarea { width: 100%; padding: 12px 16px; border: 2px solid #e5e7eb; border-radius: 10px; font-size: 1rem; font-family: inherit; transition: border-color 0.3s; }
        .form-group input:focus, .form-group textarea:focus { outline: none; border-color: #667eea; }
        .form-group textarea { min-height: 120px; resize: vertical; }
        .submit-btn { background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 14px 30px; border: none; border-radius: 10px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; gap: 10px; }
        .submit-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4); }
        .comments-list { margin-top: 30px; }
        .comment-item { background: #f8f9fa; padding: 20px; border-radius: 12px; margin-bottom: 15px; border-left: 4px solid #667eea; }
        .comment-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        .comment-author { font-weight: 700; color: #667eea; font-size: 1.05rem; }
        .comment-date { color: #718096; font-size: 0.9rem; }
        .comment-text { color: #4a5568; line-height: 1.6; }
        .no-comments { text-align: center; color: #718096; padding: 40px 20px; font-style: italic; }
        
        @media (max-width: 768px) { 
            .article-hero { height: 400px; }
            .article-hero h1 { font-size: 1.5rem; }
            .article-main, .similar-articles, .comments-section { padding: 20px; }
            .meta { flex-direction: column; gap: 8px; }
            .similar-grid { grid-template-columns: 1fr; }
            .gallery-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="container">
            <a href="' . $baseUrl . '" class="logo"><i class="fas fa-newspaper"></i> Camer Flash Infos</a>
            <a href="' . $baseUrl . '" class="back-btn"><i class="fas fa-arrow-left"></i> Retour</a>
        </div>
    </div>
    
    <article class="article-container">
        <header class="article-hero">
            <div class="hero-overlay">
                <span class="category">' . htmlspecialchars($data['categorie'], ENT_QUOTES, 'UTF-8') . '</span>
                <h1>' . htmlspecialchars($data['titre'], ENT_QUOTES, 'UTF-8') . '</h1>
                <div class="meta">
                    <span><i class="fas fa-user"></i> ' . htmlspecialchars($data['auteur'], ENT_QUOTES, 'UTF-8') . '</span>
                    <span><i class="fas fa-calendar"></i> ' . $dateFR . '</span>
                </div>
            </div>
        </header>
        
        <main class="article-main">
            ' . $videoHTML . '
            <div class="article-content">
                <div class="excerpt">' . htmlspecialchars($data['extrait'], ENT_QUOTES, 'UTF-8') . '</div>
                <div class="body">' . $contenuHTML . '</div>
            </div>
            
            ' . $galleryHTML . '
            
            <div class="share">
                <h3>Partager cet article</h3>
                <div class="share-buttons">
                    <a href="https://wa.me/?text=' . urlencode($data['titre'] . ' - ' . $articleUrl) . '" class="share-btn whatsapp"><i class="fab fa-whatsapp"></i> WhatsApp</a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u=' . urlencode($articleUrl) . '" class="share-btn facebook"><i class="fab fa-facebook-f"></i> Facebook</a>
                </div>
            </div>
        </main>
        
        ' . $similarHTML . '
        
        <section class="comments-section">
            <h2><i class="fas fa-comments"></i> Commentaires</h2>
            
            <form class="comment-form" id="commentForm">
                <div class="form-group">
                    <label for="commentName">Nom *</label>
                    <input type="text" id="commentName" name="name" required placeholder="Votre nom">
                </div>
                
                <div class="form-group">
                    <label for="commentEmail">Email (optionnel)</label>
                    <input type="email" id="commentEmail" name="email" placeholder="votre@email.com">
                </div>
                
                <div class="form-group">
                    <label for="commentText">Commentaire *</label>
                    <textarea id="commentText" name="comment" required placeholder="Partagez votre avis..."></textarea>
                </div>
                
                <button type="submit" class="submit-btn">
                    <i class="fas fa-paper-plane"></i> Publier le commentaire
                </button>
            </form>
            
            <div class="comments-list" id="commentsList">
                <div class="no-comments">
                    <i class="fas fa-comment-slash" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 15px;"></i>
                    <p>Soyez le premier à commenter cet article !</p>
                </div>
            </div>
        </section>
    </article>
    
    <script>
    // Système de commentaires avec stockage serveur
    const articleId = "' . $articleId . '";
    
    // Fonction pour charger les commentaires depuis le serveur
    async function loadComments() {
        try {
            const response = await fetch(\'/api/get-comments.php?articleId=\' + encodeURIComponent(articleId));
            const comments = await response.json();
            
            const commentsList = document.getElementById("commentsList");
            
            if (!comments || comments.length === 0) {
                commentsList.innerHTML = `
                    <div class="no-comments">
                        <i class="fas fa-comment-slash" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 15px;"></i>
                        <p>Soyez le premier à commenter cet article !</p>
                    </div>
                `;
                return;
            }
            
            commentsList.innerHTML = comments.map(comment => `
                <div class="comment-item">
                    <div class="comment-header">
                        <span class="comment-author">
                            <i class="fas fa-user-circle"></i> ${escapeHtml(comment.name)}
                        </span>
                        <span class="comment-date">
                            <i class="fas fa-clock"></i> ${formatDate(comment.date)}
                        </span>
                    </div>
                    <div class="comment-text">${escapeHtml(comment.text)}</div>
                </div>
            `).reverse().join("");
            
        } catch (error) {
            console.error("Erreur chargement commentaires:", error);
        }
    }
    
    // Soumettre commentaire
    document.getElementById("commentForm").addEventListener("submit", async function(e) {
        e.preventDefault();
        
        const name = document.getElementById("commentName").value.trim();
        const email = document.getElementById("commentEmail").value.trim();
        const text = document.getElementById("commentText").value.trim();
        
        if (!name || !text) {
            alert("⚠️ Veuillez remplir tous les champs obligatoires");
            return;
        }
        
        try {
            const response = await fetch(\'/api/save-comment.php\', {
                method: \'POST\',
                headers: {
                    \'Content-Type\': \'application/json\',
                },
                body: JSON.stringify({
                    articleId: articleId,
                    name: name,
                    email: email,
                    text: text
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                // Réinitialiser formulaire
                this.reset();
                
                // Recharger commentaires
                loadComments();
                
                // Message succès
                alert("✅ Votre commentaire a été publié avec succès !");
            } else {
                throw new Error(result.error);
            }
            
        } catch (error) {
            console.error("Erreur publication commentaire:", error);
            alert("❌ Erreur lors de la publication du commentaire");
        }
    });
    
    // Utilitaires
    function escapeHtml(text) {
        const div = document.createElement("div");
        div.textContent = text;
        return div.innerHTML;
    }
    
    function formatDate(dateStr) {
        const date = new Date(dateStr);
        const now = new Date();
        const diff = Math.floor((now - date) / 1000);
        
        if (diff < 60) return "À l\'instant";
        if (diff < 3600) return `Il y a ${Math.floor(diff / 60)} min`;
        if (diff < 86400) return `Il y a ${Math.floor(diff / 3600)}h`;
        
        return date.toLocaleDateString("fr-FR", {
            day: "numeric",
            month: "long",
            year: "numeric"
        });
    }
    
    // Charger au démarrage
    loadComments();
    </script>
</body>
</html>';
}

// ===== TRAITEMENT PRINCIPAL =====
// ═══════════════════════════════════════════════════════════════
// ✅ TRAITEMENT PRINCIPAL AVEC NETTOYAGE BACKEND
// ═══════════════════════════════════════════════════════════════
try {
    // 1️⃣ LECTURE DONNÉES POST
    $input = file_get_contents('php://input');
    error_log("📥 Réception données : " . mb_substr($input, 0, 200) . "...");
    
    if (empty($input)) {
        throw new Exception('Aucune donnée reçue');
    }
    
    // 2️⃣ DÉCODAGE JSON
    $data = json_decode($input, true);
    
    if ($data === null) {
        $jsonError = json_last_error_msg();
        error_log("❌ Erreur décodage JSON : $jsonError");
        throw new Exception("Données JSON invalides : $jsonError");
    }
    
    error_log("📋 Données décodées : " . print_r(array_keys($data), true));
    
    // 3️⃣ NETTOYAGE COMPLET DES DONNÉES
    error_log("🧹 Début nettoyage des données...");
    $data = TextSanitizer::cleanArray($data);
    error_log("✅ Nettoyage terminé");
    
    // 4️⃣ VALIDATION STRICTE
    TextSanitizer::validateArticle($data);
    
    // 5️⃣ VÉRIFICATION JSON-SAFE
    if (!TextSanitizer::isJsonSafe($data)) {
        throw new Exception('Données contenant des caractères invalides pour JSON');
    }
    
    error_log("✅ Toutes les validations réussies");
    
    // LE RESTE DU CODE RESTE INCHANGÉ
    // Validation des champs requis
    if (empty($data['titre']) || empty($data['categorie']) || empty($data['extrait']) || empty($data['contenu'])) {
        throw new Exception('Champs requis manquants');
    }
    
    // Générer ID et slug uniques
    $articleId = 'art_' . time() . '_' . bin2hex(random_bytes(5));
    $slug = generateSlug($data['titre']);
    
    // Charger articles existants
    $articlesFile = dirname(__DIR__) . '/articles.json';
    $articles = ['articles' => []];
    
    if (file_exists($articlesFile)) {
        $articlesContent = file_get_contents($articlesFile);
        $articlesData = json_decode($articlesContent, true);
        if ($articlesData && isset($articlesData['articles'])) {
            $articles = $articlesData;
        }
    }
    
    // Vérifier doublon de slug
    $slugExists = false;
    foreach ($articles['articles'] as $existingArticle) {
        if (isset($existingArticle['slug']) && $existingArticle['slug'] === $slug) {
            $slug .= '-' . substr($articleId, -5);
            $slugExists = true;
            break;
        }
    }
    
    // Créer l'article
    $articles['articles'][$articleId] = [
        'id' => $articleId,
        'slug' => $slug,
        'titre' => $data['titre'],
        'categorie' => $data['categorie'],
        'sections' => $data['sections'] ?? ['main'],
        'image' => $data['image'],
        'images' => $data['images'] ?? json_encode([$data['image']]),
        'extrait' => $data['extrait'],
        'contenu' => $data['contenu'],
        'auteur' => $data['auteur'] ?? 'Admin',
        'contentType' => $data['contentType'] ?? 'article',
        'video_url' => $data['video_url'] ?? null,
        'date' => date('c'),
        'vues' => 0,
        'likes' => 0,
        'seo_title' => generateSEOTitle($data['titre'], $data['categorie']),
        'seo_description' => generateMetaDescription($data['extrait'], $data['categorie']),
        'seo_keywords' => generateKeywords($data['titre'], $data['categorie']),
        'last_updated' => date('c')
    ];
    
    $articles['lastUpdate'] = date('c');
    $articles['totalArticles'] = count($articles['articles']);
    
    // Sauvegarder JSON
    $jsonContent = json_encode($articles, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if (!file_put_contents($articlesFile, $jsonContent)) {
        throw new Exception('Échec sauvegarde articles.json');
    }
    @chmod($articlesFile, 0644);
    
    // Créer page HTML
    $articlesDir = dirname(__DIR__) . '/articles';
    if (!file_exists($articlesDir)) {
        if (!mkdir($articlesDir, 0755, true)) {
            throw new Exception('Impossible de créer le dossier articles/');
        }
    }
    
    $htmlContent = generateArticleHTML($data, $articleId, $slug);
    $htmlFile = $articlesDir . '/' . $slug . '.html';
    
    if (!file_put_contents($htmlFile, $htmlContent)) {
        throw new Exception('Échec création page HTML');
    }
    @chmod($htmlFile, 0644);
    
    // URL de l'article
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $articleUrl = $protocol . '://' . $_SERVER['HTTP_HOST'] . '/articles/' . $slug . '.html';
    
    // Réponse succès
    echo json_encode([
        'success' => true,
        'articleId' => $articleId,
        'slug' => $slug,
        'articleUrl' => $articleUrl,
        'titre' => $data['titre']
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>