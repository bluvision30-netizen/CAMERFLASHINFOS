<?php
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

try {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data || !isset($data['order'])) {
        throw new Exception('Données invalides');
    }
    
    $articlesFile = dirname(__DIR__) . '/articles.json';
    
    if (!file_exists($articlesFile)) {
        throw new Exception('Fichier articles.json introuvable');
    }
    
    $articlesContent = file_get_contents($articlesFile);
    $articles = json_decode($articlesContent, true);
    
    if (!$articles || !isset($articles['articles'])) {
        throw new Exception('Structure articles.json invalide');
    }
    
    // Mettre à jour l'ordre et la date de modification
    foreach ($data['order'] as $item) {
        $articleId = $item['id'];
        if (isset($articles['articles'][$articleId])) {
            $articles['articles'][$articleId]['order'] = $item['order'];
            // Mettre à jour la date de modification pour le tri
            $articles['articles'][$articleId]['last_updated'] = $item['last_updated'] ?? date('c');
        }
    }
    
    $articles['lastUpdate'] = date('c');
    
    // Sauvegarder
    if (!file_put_contents($articlesFile, json_encode($articles, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
        throw new Exception('Erreur sauvegarde');
    }
    
    echo json_encode(['success' => true]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>