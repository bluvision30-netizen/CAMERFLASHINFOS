// api/create-article.js
import { supabaseClient } from './supabase-config.js';

export async function createArticle(articleData) {
    try {
        // 1. Préparer les données pour Supabase
        const supabaseArticle = {
            titre: articleData.titre,
            slug: generateSlug(articleData.titre),
            description: articleData.extrait,
            contenu: articleData.contenu,
            image_url: articleData.image,
            images_urls: JSON.parse(articleData.images || '[]'),
            auteur: articleData.auteur,
            type_contenu: articleData.contentType || 'article',
            video_url: articleData.video_url || null,
            sections: articleData.sections || ['main'],
            statut: 'publie',
            featured: articleData.sections?.includes('featured') || false,
            // Associer la catégorie
            categorie_id: await getCategoryId(articleData.categorie)
        };

        // 2. Insérer dans Supabase
        const { data, error } = await supabaseClient
            .from('articles')
            .insert([supabaseArticle])
            .select(`
                *,
                categories (nom, slug)
            `)
            .single();

        if (error) throw error;

        // 3. Générer la page HTML SEO
        await generateSeoPage(data);

        return {
            success: true,
            message: 'Article publié avec succès!',
            article: data,
            articleUrl: `/articles/${data.slug}.html`
        };

    } catch (error) {
        console.error('Erreur création article:', error);
        return {
            success: false,
            error: error.message
        };
    }
}

// Fonction pour générer un slug
function generateSlug(titre) {
    return titre
        .toLowerCase()
        .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9]/g, '-')
        .replace(/-+/g, '-')
        .replace(/^-|-$/g, '');
}

// Fonction pour obtenir l'ID de catégorie
async function getCategoryId(categoryName) {
    const { data, error } = await supabaseClient
        .from('categories')
        .select('id')
        .eq('nom', categoryName)
        .single();

    if (error || !data) {
        // Créer la catégorie si elle n'existe pas
        const { data: newCategory } = await supabaseClient
            .from('categories')
            .insert([
                {
                    nom: categoryName,
                    slug: categoryName.toLowerCase().replace(/ /g, '-'),
                    description: `Articles sur ${categoryName}`
                }
            ])
            .select()
            .single();
        
        return newCategory.id;
    }

    return data.id;
}