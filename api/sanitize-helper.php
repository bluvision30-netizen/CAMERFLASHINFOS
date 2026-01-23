<?php
/**
 * ═══════════════════════════════════════════════════════════════
 * SOLUTION 2 : SYSTÈME DE NETTOYAGE BACKEND (PHP)
 * ═══════════════════════════════════════════════════════════════
 * Protection contre caractères spéciaux de ChatGPT, Word, etc.
 * @version 1.0.0
 * @author Camer Flash Infos - Protection Système
 */

class TextSanitizer {
    
    /**
     * Caractères à remplacer (mapping)
     */
    private static $replacements = [
        // Apostrophes typographiques
        "\u{2018}" => "'",  // '
        "\u{2019}" => "'",  // '
        "\u{201A}" => "'",  // ‚
        "\u{201B}" => "'",  // ‛
        "\u{2032}" => "'",  // ′ (prime)
        "\u{2035}" => "'",  // ‵
        
        // Guillemets typographiques
        "\u{201C}" => '"',  // "
        "\u{201D}" => '"',  // "
        "\u{201E}" => '"',  // „
        "\u{201F}" => '"',  // ‟
        "\u{2033}" => '"',  // ″ (double prime)
        "\u{2036}" => '"',  // ‶
        
        // Guillemets français
        "\u{00AB}" => '"',  // «
        "\u{00BB}" => '"',  // »
        
        // Espaces spéciaux
        "\u{00A0}" => ' ',  // Espace insécable
        "\u{202F}" => ' ',  // Espace fine insécable
        "\u{2007}" => ' ',  // Espace numérique
        "\u{2060}" => '',   // Word joiner (supprimer)
        "\u{FEFF}" => '',   // Zero-width no-break space
        "\u{200B}" => '',   // Zero-width space
        "\u{200C}" => '',   // Zero-width non-joiner
        "\u{200D}" => '',   // Zero-width joiner
        
        // Tirets
        "\u{2013}" => '-',  // –
        "\u{2014}" => '-',  // —
        "\u{2015}" => '-',  // ―
        "\u{2212}" => '-',  // − (moins mathématique)
        
        // Autres
        "\u{2026}" => '...', // …
        "\u{00D7}" => 'x',   // ×
        "\u{00F7}" => '/',   // ÷
    ];
    
    /**
     * Nettoie le texte de TOUS les caractères problématiques
     * 
     * @param string $text Texte à nettoyer
     * @return string Texte nettoyé
     */
    public static function clean($text) {
        if (empty($text) || !is_string($text)) {
            return '';
        }
        
        $originalLength = mb_strlen($text);
        error_log("🧹 Nettoyage texte : " . mb_substr($text, 0, 50) . "... (longueur: $originalLength)");
        
        // 1️⃣ FORCER UTF-8 (réencoder si nécessaire)
        if (!mb_check_encoding($text, 'UTF-8')) {
            error_log("⚠️ Encodage non-UTF-8 détecté, conversion...");
            $text = mb_convert_encoding($text, 'UTF-8', mb_detect_encoding($text));
        }
        
        // 2️⃣ REMPLACEMENTS DE CARACTÈRES
        $text = strtr($text, self::$replacements);
        
        // 3️⃣ SUPPRIMER CARACTÈRES DE CONTRÔLE (0x00-0x1F sauf \n)
        $text = preg_replace('/[\x00-\x08\x0B-\x0C\x0E-\x1F\x7F]/u', '', $text);
        
        // 4️⃣ NORMALISER SAUTS DE LIGNE
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        
        // 5️⃣ SUPPRIMER ESPACES MULTIPLES (garder les \n)
        $text = preg_replace('/[^\S\n]+/u', ' ', $text);
        
        // 6️⃣ TRIM CHAQUE LIGNE
        $lines = explode("\n", $text);
        $lines = array_map('trim', $lines);
        $text = implode("\n", $lines);
        
        // 7️⃣ LIMITER LIGNES VIDES CONSÉCUTIVES À 2 MAX
        $text = preg_replace('/\n{3,}/', "\n\n", $text);
        
        // 8️⃣ TRIM GLOBAL
        $text = trim($text);
        
        $cleanedLength = mb_strlen($text);
        $removed = $originalLength - $cleanedLength;
        
        if ($removed > 0) {
            error_log("✅ Nettoyage terminé : $removed caractères supprimés");
        }
        
        return $text;
    }
    
    /**
     * Nettoie une URL (pour YouTube, liens externes, etc.)
     * 
     * @param string $url URL à nettoyer
     * @return string URL nettoyée
     */
    public static function cleanUrl($url) {
        if (empty($url) || !is_string($url)) {
            return '';
        }
        
        // Remplacements basiques
        $url = strtr($url, [
            "\u{2018}" => "'",
            "\u{2019}" => "'",
            "\u{201C}" => '"',
            "\u{201D}" => '"',
        ]);
        
        // Supprimer TOUS les espaces (URLs ne doivent pas en contenir)
        $url = preg_replace('/\s+/', '', $url);
        
        return trim($url);
    }
    
    /**
     * Vérifie que les données peuvent être encodées en JSON
     * 
     * @param mixed $data Données à tester
     * @return bool True si encodage JSON possible
     */
    public static function isJsonSafe($data) {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE);
        
        if ($json === false) {
            $error = json_last_error_msg();
            error_log("❌ JSON non-sûr : $error");
            return false;
        }
        
        // Test de décodage
        $decoded = json_decode($json, true);
        if ($decoded === null && $json !== 'null') {
            error_log("❌ JSON décodage échoué");
            return false;
        }
        
        return true;
    }
    
    /**
     * Nettoie récursivement un tableau (tous niveaux)
     * 
     * @param mixed $data Tableau ou valeur à nettoyer
     * @return mixed Données nettoyées
     */
    public static function cleanArray($data) {
        if (is_string($data)) {
            return self::clean($data);
        }
        
        if (!is_array($data)) {
            return $data; // int, bool, null, etc.
        }
        
        $result = [];
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $result[$key] = self::cleanArray($value);
            } else if (is_string($value)) {
                // Traitement spécial pour certaines clés
                if ($key === 'video_url' || strpos($key, 'url') !== false) {
                    $result[$key] = self::cleanUrl($value);
                } else {
                    $result[$key] = self::clean($value);
                }
            } else {
                $result[$key] = $value;
            }
        }
        
        return $result;
    }
    
    /**
     * Valide les champs requis d'un article
     * 
     * @param array $data Données article
     * @throws Exception Si validation échoue
     */
    public static function validateArticle($data) {
        $required = ['titre', 'categorie', 'extrait', 'contenu', 'image'];
        
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new Exception("Champ requis manquant : $field");
            }
        }
        
        // Validation longueurs
        if (mb_strlen($data['titre']) < 10) {
            throw new Exception("Le titre doit contenir au moins 10 caractères");
        }
        
        if (mb_strlen($data['extrait']) < 50) {
            throw new Exception("L'extrait doit contenir au moins 50 caractères");
        }
        
        if (mb_strlen($data['contenu']) < 100) {
            throw new Exception("Le contenu doit contenir au moins 100 caractères");
        }
        
        // Validation URL image
        if (!filter_var($data['image'], FILTER_VALIDATE_URL)) {
            throw new Exception("URL d'image invalide");
        }
        
        // Validation vidéo si type video
        if (isset($data['contentType']) && $data['contentType'] === 'video') {
            if (empty($data['video_url'])) {
                throw new Exception("URL vidéo requise pour le type vidéo");
            }
            
            if (!filter_var($data['video_url'], FILTER_VALIDATE_URL)) {
                throw new Exception("URL vidéo invalide");
            }
        }
        
        error_log("✅ Validation article réussie : " . $data['titre']);
    }
}

/**
 * ═══════════════════════════════════════════════════════════════
 * FIN SANITIZE HELPER
 * ═══════════════════════════════════════════════════════════════
 */
?>