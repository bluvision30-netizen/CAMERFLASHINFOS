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
    
    if (!$data || empty($data['articleId']) || empty($data['name']) || empty($data['text'])) {
        throw new Exception('Données invalides');
    }
    
    $commentsFile = dirname(__DIR__) . '/comments.json';
    $comments = [];
    
    if (file_exists($commentsFile)) {
        $commentsContent = file_get_contents($commentsFile);
        $commentsData = json_decode($commentsContent, true);
        if ($commentsData) {
            $comments = $commentsData;
        }
    }
    
    // Initialiser les commentaires pour cet article si nécessaire
    if (!isset($comments[$data['articleId']])) {
        $comments[$data['articleId']] = [];
    }
    
    // Ajouter le nouveau commentaire
    $comments[$data['articleId']][] = [
        'id' => 'com_' . time() . '_' . bin2hex(random_bytes(5)),
        'name' => $data['name'],
        'email' => $data['email'] ?? '',
        'text' => $data['text'],
        'date' => date('c'),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ];
    
    // Sauvegarder
    if (!file_put_contents($commentsFile, json_encode($comments, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
        throw new Exception('Erreur sauvegarde commentaire');
    }
    
    echo json_encode(['success' => true]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>