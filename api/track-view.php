<?php
// api/track-view.php - SYSTÈME DE VUES PERMANENT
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
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['articleId'])) {
        throw new Exception('articleId manquant');
    }
    
    $articleId = $input['articleId'];
    $userIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    // Générer fingerprint unique
    $fingerprint = md5($userIp . $userAgent);
    
    // Charger articles.json
    $articlesFile = dirname(__DIR__) . '/articles.json';
    
    if (!file_exists($articlesFile)) {
        throw new Exception('Fichier articles.json introuvable');
    }
    
    $data = json_decode(file_get_contents($articlesFile), true);
    
    if (!isset($data['articles'][$articleId])) {
        throw new Exception('Article introuvable');
    }
    
    // ✅ ANTI-SPAM: Vérifier si déjà vu dans les 24h
    $viewsFile = dirname(__DIR__) . '/views_log.json';
    $viewsLog = file_exists($viewsFile) ? json_decode(file_get_contents($viewsFile), true) : [];
    
    $now = time();
    $cooldown = 24 * 3600; // 24 heures
    
    // Nettoyer anciennes vues (>7 jours)
    $viewsLog = array_filter($viewsLog, function($view) use ($now) {
        return ($now - $view['timestamp']) < (7 * 24 * 3600);
    });
    
    // Vérifier si cette personne a déjà vu cet article récemment
    $alreadyViewed = false;
    foreach ($viewsLog as $view) {
        if ($view['articleId'] === $articleId && 
            $view['fingerprint'] === $fingerprint && 
            ($now - $view['timestamp']) < $cooldown) {
            $alreadyViewed = true;
            break;
        }
    }
    
    if (!$alreadyViewed) {
        // ✅ INCRÉMENTER VUE
        $data['articles'][$articleId]['vues'] = ($data['articles'][$articleId]['vues'] ?? 0) + 1;
        $data['articles'][$articleId]['last_viewed'] = date('c');
        $data['lastUpdate'] = date('c');
        
        // Sauvegarder articles.json
        if (!file_put_contents($articlesFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
            throw new Exception('Échec sauvegarde articles.json');
        }
        
        // ✅ LOGGER LA VUE
        $viewsLog[] = [
            'articleId' => $articleId,
            'fingerprint' => $fingerprint,
            'timestamp' => $now,
            'date' => date('c')
        ];
        
        file_put_contents($viewsFile, json_encode($viewsLog, JSON_PRETTY_PRINT));
        @chmod($viewsFile, 0644);
    }
    
    echo json_encode([
        'success' => true,
        'vues' => $data['articles'][$articleId]['vues'],
        'alreadyViewed' => $alreadyViewed,
        'message' => $alreadyViewed ? 'Vue déjà comptée' : 'Vue enregistrée'
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>