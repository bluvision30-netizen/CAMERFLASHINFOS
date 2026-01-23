<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée']);
    exit;
}

try {
    $articleId = $_GET['articleId'] ?? '';
    
    if (empty($articleId)) {
        echo json_encode([]);
        exit;
    }
    
    $commentsFile = dirname(__DIR__) . '/comments.json';
    
    if (!file_exists($commentsFile)) {
        echo json_encode([]);
        exit;
    }
    
    $commentsContent = file_get_contents($commentsFile);
    $comments = json_decode($commentsContent, true);
    
    if (!$comments || !isset($comments[$articleId])) {
        echo json_encode([]);
        exit;
    }
    
    echo json_encode($comments[$articleId]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>