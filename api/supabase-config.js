// ====================================
// CONFIGURATION SUPABASE - NE PAS DUPLIQUER
// Fichier: api/supabase-config.js
// ====================================

(function() {
    'use strict';
    
    // ✅ Vérifier que le CDN Supabase est chargé
    if (typeof supabase === 'undefined') {
        console.error('❌ ERREUR: Le CDN Supabase n\'est pas chargé !');
        console.log('➡️ Ajoutez cette ligne dans le <head> AVANT supabase-config.js:');
        console.log('<script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2"></script>');
        return;
    }
    
    // ✅ Vérifier qu'on ne l'a pas déjà initialisé
    if (window.supabaseClient) {
        console.warn('⚠️ Supabase client déjà initialisé, on ne le recrée pas');
        return;
    }
    
    // ✅ REMPLACEZ PAR VOS VRAIES CLÉS SUPABASE
    const SUPABASE_URL = 'https://gdjubuukjxdulhyimczk.supabase.co';
    const SUPABASE_ANON_KEY = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6ImdkanVidXVranhkdWxoeWltY3prIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NjkwOTYwNDksImV4cCI6MjA4NDY3MjA0OX0.qEmIrZUQdWbN6UX8IA6z8p3PrkFXsDQtVdbD8RSRMK8';
    
    // Validation des clés
    if (SUPABASE_URL.includes('VOTRE-PROJET') || SUPABASE_ANON_KEY.includes('VOTRE-CLE')) {
        console.error('❌ ERREUR: Vous devez remplacer les clés Supabase par les vraies !');
        console.log('➡️ Allez sur https://supabase.com/dashboard');
        console.log('➡️ Project Settings → API');
        console.log('➡️ Copiez "Project URL" et "anon public"');
        return;
    }
    
    try {
        // ✅ Créer le client Supabase UNE SEULE FOIS
        window.supabaseClient = supabase.createClient(SUPABASE_URL, SUPABASE_ANON_KEY);
        console.log('✅ Supabase client créé avec succès');
        console.log('📍 URL:', SUPABASE_URL.replace(/https?:\/\//, ''));
        
        // Test de connexion rapide
        window.supabaseClient
            .from('articles')
            .select('count', { count: 'exact', head: true })
            .then(({ count, error }) => {
                if (error) {
                    console.error('❌ Erreur de connexion Supabase:', error.message);
                    if (error.message.includes('policy')) {
                        console.log('➡️ Les politiques RLS bloquent l\'accès');
                        console.log('➡️ Exécutez le SQL fourni dans Supabase SQL Editor');
                    }
                } else {
                    console.log('✅ Connexion Supabase OK -', count, 'articles trouvés');
                }
            });
            
    } catch (error) {
        console.error('❌ Erreur lors de la création du client Supabase:', error);
    }
    
})();