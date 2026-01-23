<?php
// api/supabase-config.php

// Votre configuration Supabase
define('SUPABASE_URL', 'https://gdjubuukjxdulhyimczk.supabase.co');
define('SUPABASE_KEY', 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6ImdkanVidXVranhkdWxoeWltY3prIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NjkwOTYwNDksImV4cCI6MjA4NDY3MjA0OX0.qEmIrZUQdWbN6UX8IA6z8p3PrkFXsDQtVdbD8RSRMK8');

// Fonction pour appeler Supabase
function supabase() {
    return new SupabaseClient();
}

class SupabaseClient {
    private $url;
    private $key;
    
    public function __construct() {
        $this->url = SUPABASE_URL;
        $this->key = SUPABASE_KEY;
    }
    
    public function from($table) {
        return new SupabaseQuery($this->url, $this->key, $table);
    }
}

class SupabaseQuery {
    private $url;
    private $key;
    private $table;
    private $query = [];
    
    public function __construct($url, $key, $table) {
        $this->url = $url;
        $this->key = $key;
        $this->table = $table;
    }
    
    public function select($columns = '*') {
        $this->query['select'] = $columns;
        return $this;
    }
    
    public function eq($column, $value) {
        $this->query['filters'][] = ['column' => $column, 'value' => $value];
        return $this;
    }
    
    public function order($column, $options = ['ascending' => true]) {
        $this->query['order'] = ['column' => $column, 'options' => $options];
        return $this;
    }
    
    public function execute() {
        $url = $this->url . '/rest/v1/' . $this->table;
        
        // Construire l'URL avec les paramètres
        $params = [];
        if (isset($this->query['select'])) {
            $params['select'] = $this->query['select'];
        }
        
        // Ajouter les filtres
        if (isset($this->query['filters'])) {
            foreach ($this->query['filters'] as $filter) {
                $url .= '?' . $filter['column'] . '=eq.' . urlencode($filter['value']);
            }
        }
        
        // Ajouter l'ordre
        if (isset($this->query['order'])) {
            $url .= (strpos($url, '?') !== false ? '&' : '?') . 'order=' . 
                   $this->query['order']['column'] . '.' . 
                   ($this->query['order']['options']['ascending'] ? 'asc' : 'desc');
        }
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'apikey: ' . $this->key,
                'Authorization: Bearer ' . $this->key,
                'Content-Type: application/json'
            ]
        ]);
        
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            return ['error' => ['message' => $error]];
        }
        
        return json_decode($response, true);
    }
    
    public function insert($data) {
        $url = $this->url . '/rest/v1/' . $this->table;
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => [
                'apikey: ' . $this->key,
                'Authorization: Bearer ' . $this->key,
                'Content-Type: application/json',
                'Prefer: return=representation'
            ]
        ]);
        
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            return ['error' => ['message' => $error]];
        }
        
        return json_decode($response, true);
    }
    
    public function single() {
        $this->query['single'] = true;
        return $this;
    }
}
?>