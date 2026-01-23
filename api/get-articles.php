<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

require_once '../config.php';

try {
    $repo = 'bluvision30-netizen/cfi237-articles';
    $articlesUrl = "https://api.github.com/repos/$repo/contents/articles.json";
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $articlesUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Authorization: token " . GITHUB_TOKEN,
            "Accept: application/vnd.github.v3+json",
            "User-Agent: Abu-Media-Dashboard"
        ]
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $fileData = json_decode($response, true);
        $content = base64_decode($fileData['content']);
        $articlesData = json_decode($content, true);
        
        echo json_encode([
            'success' => true,
            'articles' => $articlesData['articles'] ?? [],
            'totalArticles' => $articlesData['totalArticles'] ?? 0,
            'lastUpdate' => $articlesData['lastUpdate'] ?? null
        ]);
    } else {
        throw new Exception('Impossible de charger les articles depuis GitHub');
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>