// api/articles-supabase.js
import { supabase } from './supabase-config.js';

const ArticlesAPI = {
  // Récupérer tous les articles publiés
  async getAll(limit = null) {
    try {
      let query = supabase
        .from('articles')
        .select(`
          *,
          categories (
            id,
            nom,
            slug
          )
        `)
        .eq('statut', 'publie')
        .order('created_at', { ascending: false });
      
      if (limit) query = query.limit(limit);
      
      const { data, error } = await query;
      if (error) throw error;
      return data;
    } catch (error) {
      console.error('Erreur getAll:', error);
      throw error;
    }
  },

  // Récupérer un article par son slug
  async getBySlug(slug) {
    try {
      const { data, error } = await supabase
        .from('articles')
        .select(`
          *,
          categories (
            id,
            nom,
            slug
          )
        `)
        .eq('slug', slug)
        .eq('statut', 'publie')
        .single();
      
      if (error) throw error;
      
      // Incrémenter les vues
      if (data) {
        await this.incrementViews(data.id);
      }
      
      return data;
    } catch (error) {
      console.error('Erreur getBySlug:', error);
      throw error;
    }
  },

  // Récupérer les articles par catégorie
  async getByCategory(categorieSlug, limit = null) {
    try {
      // D'abord récupérer l'ID de la catégorie
      const { data: categorie } = await supabase
        .from('categories')
        .select('id')
        .eq('slug', categorieSlug)
        .single();
      
      if (!categorie) return [];
      
      let query = supabase
        .from('articles')
        .select(`
          *,
          categories (
            id,
            nom,
            slug
          )
        `)
        .eq('categorie_id', categorie.id)
        .eq('statut', 'publie')
        .order('created_at', { ascending: false });
      
      if (limit) query = query.limit(limit);
      
      const { data, error } = await query;
      if (error) throw error;
      return data;
    } catch (error) {
      console.error('Erreur getByCategory:', error);
      throw error;
    }
  },

  // Récupérer les articles à la une
  async getFeatured(limit = 5) {
    try {
      const { data, error } = await supabase
        .from('articles')
        .select(`
          *,
          categories (
            id,
            nom,
            slug
          )
        `)
        .eq('featured', true)
        .eq('statut', 'publie')
        .order('created_at', { ascending: false })
        .limit(limit);
      
      if (error) throw error;
      return data;
    } catch (error) {
      console.error('Erreur getFeatured:', error);
      throw error;
    }
  },

  // Rechercher des articles
  async search(query) {
    try {
      const { data, error } = await supabase
        .from('articles')
        .select(`
          *,
          categories (
            id,
            nom,
            slug
          )
        `)
        .eq('statut', 'publie')
        .or(`titre.ilike.%${query}%,contenu.ilike.%${query}%,description.ilike.%${query}%`)
        .order('created_at', { ascending: false });
      
      if (error) throw error;
      return data;
    } catch (error) {
      console.error('Erreur search:', error);
      throw error;
    }
  },

  // Incrémenter les vues d'un article
  async incrementViews(articleId) {
    try {
      const { error } = await supabase.rpc('increment_views', {
        article_id: articleId
      });
      
      if (error) throw error;
    } catch (error) {
      console.error('Erreur incrementViews:', error);
    }
  },

  // ADMIN: Créer un nouvel article
  async create(articleData) {
    try {
      const { data, error } = await supabase
        .from('articles')
        .insert([{
          ...articleData,
          created_at: new Date().toISOString()
        }])
        .select()
        .single();
      
      if (error) throw error;
      return data;
    } catch (error) {
      console.error('Erreur create:', error);
      throw error;
    }
  },

  // ADMIN: Mettre à jour un article
  async update(id, articleData) {
    try {
      const { data, error } = await supabase
        .from('articles')
        .update(articleData)
        .eq('id', id)
        .select()
        .single();
      
      if (error) throw error;
      return data;
    } catch (error) {
      console.error('Erreur update:', error);
      throw error;
    }
  },

  // ADMIN: Supprimer un article
  async delete(id) {
    try {
      const { error } = await supabase
        .from('articles')
        .delete()
        .eq('id', id);
      
      if (error) throw error;
      return true;
    } catch (error) {
      console.error('Erreur delete:', error);
      throw error;
    }
  },

  // ADMIN: Récupérer tous les articles (incluant brouillons)
  async getAllAdmin() {
    try {
      const { data, error } = await supabase
        .from('articles')
        .select(`
          *,
          categories (
            id,
            nom,
            slug
          )
        `)
        .order('created_at', { ascending: false });
      
      if (error) throw error;
      return data;
    } catch (error) {
      console.error('Erreur getAllAdmin:', error);
      throw error;
    }
  }
};

export default ArticlesAPI;