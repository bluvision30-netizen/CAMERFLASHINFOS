<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if ($data && isset($data['slug'])) {
    $articlesFile = '../articles.json';
    $articles = json_decode(file_get_contents($articlesFile), true);
    
    foreach ($articles['articles'] as &$article) {
        if ($article['slug'] === $data['slug']) {
            $article['vues'] = ($article['vues'] ?? 0) + 1;
            break;
        }
    }
    
    file_put_contents($articlesFile, json_encode($articles, JSON_PRETTY_PRINT));
    echo json_encode(['success' => true, 'views' => $article['vues']]);
} else {
    echo json_encode(['success' => false, 'error' => 'Slug manquant']);
}
?>