<?php
// api/get-articles.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

try {
    // Inclure la configuration Supabase
    require_once 'supabase-config.php';
    
    // Récupérer tous les articles avec leurs catégories
    $response = supabase()
        ->from('articles')
        ->select('*, categories(nom, slug)')
        ->order('created_at', ['ascending' => false])
        ->execute();
    
    if (isset($response['error'])) {
        throw new Exception($response['error']['message']);
    }
    
    echo json_encode([
        'success' => true,
        'data' => $response['data']
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>