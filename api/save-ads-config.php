<?php
// /api/save-ads-config.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents('php://input');
    $config = json_decode($input, true);
    
    if ($config) {
        // Sauvegarder dans un fichier JSON accessible à tous
        $result = file_put_contents('../ads-config.json', json_encode($config, JSON_PRETTY_PRINT));
        
        if ($result !== false) {
            echo json_encode(['success' => true, 'message' => 'Configuration sauvegardée']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Erreur écriture fichier']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Données invalides']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
}
?>