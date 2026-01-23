<?php
// api/create-article.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Lire les données POST
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'error' => 'Données invalides']);
    exit;
}

try {
    // Inclure la configuration Supabase
    require_once 'supabase-config.php';
    
    // Préparer l'article pour Supabase
    $articleData = [
        'titre' => $input['titre'],
        'slug' => generateSlug($input['titre']),
        'description' => $input['extrait'],
        'contenu' => $input['contenu'],
        'image_url' => $input['image'],
        'images_urls' => json_decode($input['images'] ?? '[]'),
        'auteur' => $input['auteur'],
        'type_contenu' => $input['contentType'] ?? 'article',
        'video_url' => $input['video_url'] ?? null,
        'sections' => $input['sections'] ?? ['main'],
        'statut' => 'publie',
        'featured' => in_array('featured', $input['sections'] ?? []) ? true : false,
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    // Obtenir l'ID de catégorie
    $categoryId = getCategoryId($input['categorie']);
    if ($categoryId) {
        $articleData['categorie_id'] = $categoryId;
    }
    
    // Insérer dans Supabase
    $response = supabase()->from('articles')->insert([$articleData])->execute();
    
    if (isset($response['error'])) {
        throw new Exception($response['error']['message']);
    }
    
    // Récupérer l'article créé avec la catégorie
    $article = supabase()
        ->from('articles')
        ->select('*, categories(nom, slug)')
        ->eq('slug', $articleData['slug'])
        ->single()
        ->execute();
    
    if (isset($article['error'])) {
        throw new Exception($article['error']['message']);
    }
    
    // Générer la page SEO
    generateSeoPage($article['data']);
    
    echo json_encode([
        'success' => true,
        'message' => 'Article publié avec succès!',
        'article' => $article['data'],
        'articleUrl' => '/articles/' . $articleData['slug'] . '.html'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

function generateSlug($titre) {
    $slug = strtolower($titre);
    $slug = iconv('UTF-8', 'ASCII//TRANSLIT', $slug);
    $slug = preg_replace('/[^a-z0-9]/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug . '-' . time();
}

function getCategoryId($categoryName) {
    // Vérifier si la catégorie existe
    $category = supabase()
        ->from('categories')
        ->select('id')
        ->eq('nom', $categoryName)
        ->single()
        ->execute();
    
    if (isset($category['data'])) {
        return $category['data']['id'];
    }
    
    // Créer la catégorie si elle n'existe pas
    $newCategory = supabase()
        ->from('categories')
        ->insert([
            'nom' => $categoryName,
            'slug' => strtolower(str_replace(' ', '-', $categoryName)),
            'description' => 'Articles sur ' . $categoryName
        ])
        ->select()
        ->single()
        ->execute();
    
    return $newCategory['data']['id'] ?? null;
}

function generateSeoPage($article) {
    $htmlTemplate = <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$article['titre']} | CamerFlash Infos</title>
    <meta name="description" content="{$article['description']}">
    <meta name="author" content="{$article['auteur']}">
    
    <!-- Open Graph -->
    <meta property="og:title" content="{$article['titre']}">
    <meta property="og:description" content="{$article['description']}">
    <meta property="og:image" content="{$article['image_url']}">
    <meta property="og:url" content="https://camerflashinfos.com/articles/{$article['slug']}.html">
    <meta property="og:type" content="article">
    
    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{$article['titre']}">
    <meta name="twitter:description" content="{$article['description']}">
    <meta name="twitter:image" content="{$article['image_url']}">
    
    <!-- Schema.org -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "NewsArticle",
        "headline": "{$article['titre']}",
        "description": "{$article['description']}",
        "image": "{$article['image_url']}",
        "author": {
            "@type": "Person",
            "name": "{$article['auteur']}"
        },
        "publisher": {
            "@type": "Organization",
            "name": "CamerFlash Infos",
            "logo": {
                "@type": "ImageObject",
                "url": "https://camerflashinfos.com/logo.png"
            }
        },
        "datePublished": "{$article['created_at']}",
        "dateModified": "{$article['created_at']}"
    }
    </script>
    
    <link rel="stylesheet" href="/css/style.css">
    <link rel="canonical" href="https://camerflashinfos.com/articles/{$article['slug']}.html">
</head>
<body>
    <!-- Navigation -->
    <nav>...</nav>
    
    <!-- Article -->
    <article class="article-detail">
        <header>
            <h1>{$article['titre']}</h1>
            <div class="article-meta">
                <span class="author">Par {$article['auteur']}</span>
                <span class="date">{$article['created_at']}</span>
                <span class="category">{$article['categories']['nom']}</span>
            </div>
        </header>
        
        <div class="article-image">
            <img src="{$article['image_url']}" alt="{$article['titre']}">
        </div>
        
        <div class="article-content">
            {$article['contenu']}
        </div>
        
        <!-- Galerie d'images -->
        <?php if (!empty(\$article['images_urls'])): ?>
        <div class="article-gallery">
            <?php foreach (\$article['images_urls'] as \$image): ?>
            <img src="{\$image}" alt="Image de l'article">
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <!-- Vidéo YouTube -->
        <?php if (\$article['video_url']): ?>
        <div class="article-video">
            <iframe src="https://www.youtube.com/embed/{extractYouTubeId(\$article['video_url'])}" 
                    frameborder="0" 
                    allowfullscreen></iframe>
        </div>
        <?php endif; ?>
        
        <!-- Partages réseaux sociaux -->
        <div class="social-share">
            <a href="https://www.facebook.com/sharer/sharer.php?u={\$currentUrl}" target="_blank">
                <i class="fab fa-facebook"></i> Partager
            </a>
            <a href="https://wa.me/?text={\$article['titre']} {\$currentUrl}" target="_blank">
                <i class="fab fa-whatsapp"></i> WhatsApp
            </a>
            <a href="https://twitter.com/intent/tweet?text={\$article['titre']}&url={\$currentUrl}" target="_blank">
                <i class="fab fa-twitter"></i> Twitter
            </a>
        </div>
    </article>
    
    <!-- Scripts -->
    <script src="/js/article.js"></script>
    <script src="/api/supabase-config.js"></script>
</body>
</html>
HTML;

    // Créer le dossier articles s'il n'existe pas
    if (!is_dir('../articles')) {
        mkdir('../articles', 0755, true);
    }
    
    // Sauvegarder le fichier HTML
    file_put_contents("../articles/{$article['slug']}.html", $htmlTemplate);
}
?>