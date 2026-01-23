<?php
// api/delete-article.php - VERSION HOSTINGER COMPATIBLE
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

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

// ===== TRAITEMENT PRINCIPAL =====
try {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data) {
        throw new Exception('JSON invalide ou vide');
    }
    
    if (empty($data['id'])) {
        throw new Exception('ID article manquant');
    }
    
    $articleId = $data['id'];
    
    // ✅ 1. CHARGER articles.json (même méthode que create)
    $articlesFile = dirname(__DIR__) . '/articles.json';
    
    if (!file_exists($articlesFile)) {
        throw new Exception('Fichier articles.json introuvable');
    }
    
    $articlesContent = file_get_contents($articlesFile);
    $articles = json_decode($articlesContent, true);
    
    if (!$articles || !isset($articles['articles'])) {
        throw new Exception('Structure de articles.json invalide');
    }
    
    // ✅ 2. VÉRIFIER SI L'ARTICLE EXISTE
    if (!isset($articles['articles'][$articleId])) {
        throw new Exception("Article non trouvé (ID: $articleId)");
    }
    
    $article = $articles['articles'][$articleId];
    $articleSlug = $article['slug'] ?? '';
    $articleTitle = $article['titre'] ?? 'Sans titre';
    
    // ✅ 3. SUPPRIMER L'ARTICLE DU JSON
    unset($articles['articles'][$articleId]);
    
    // Mettre à jour les métadonnées
    $articles['lastUpdate'] = date('c');
    $articles['totalArticles'] = count($articles['articles']);
    
    // Sauvegarder le JSON mis à jour
    if (!file_put_contents($articlesFile, json_encode($articles, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
        throw new Exception('Échec sauvegarde articles.json après suppression');
    }
    
    // ✅ 4. SUPPRIMER LA PAGE HTML SI ELLE EXISTE
    $deletedFiles = [];
    if ($articleSlug) {
        $htmlFile = dirname(__DIR__) . '/articles/' . $articleSlug . '.html';
        
        if (file_exists($htmlFile)) {
            if (unlink($htmlFile)) {
                $deletedFiles[] = $articleSlug . '.html';
            } else {
                // Ne pas bloquer la suppression si le fichier HTML ne peut pas être supprimé
                error_log("Avertissement: Impossible de supprimer $htmlFile");
            }
        }
    }
    
    // ✅ 5. VÉRIFIER PERMISSIONS DU FICHIER JSON
    @chmod($articlesFile, 0644);
    
    echo json_encode([
        'success' => true,
        'deletedId' => $articleId,
        'deletedTitle' => $articleTitle,
        'deletedFiles' => $deletedFiles,
        'remainingArticles' => $articles['totalArticles'],
        'message' => '✅ Article supprimé avec succès!'
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'debug' => [
            'articleId_received' => $articleId ?? 'none',
            'input_data' => $data ?? 'none'
        ]
    ], JSON_UNESCAPED_UNICODE);
}
?>