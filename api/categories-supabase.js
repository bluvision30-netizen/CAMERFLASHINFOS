// api/categories-supabase.js
import { supabase } from './supabase-config.js';

const CategoriesAPI = {
  // Récupérer toutes les catégories
  async getAll() {
    try {
      const { data, error } = await supabase
        .from('categories')
        .select('*')
        .order('nom', { ascending: true });
      
      if (error) throw error;
      return data;
    } catch (error) {
      console.error('Erreur getAll:', error);
      throw error;
    }
  },

  // Récupérer une catégorie par son slug
  async getBySlug(slug) {
    try {
      const { data, error } = await supabase
        .from('categories')
        .select('*')
        .eq('slug', slug)
        .single();
      
      if (error) throw error;
      return data;
    } catch (error) {
      console.error('Erreur getBySlug:', error);
      throw error;
    }
  },

  // Récupérer une catégorie avec le nombre d'articles
  async getWithCount() {
    try {
      const { data, error } = await supabase
        .from('categories')
        .select(`
          *,
          articles!categorie_id(count)
        `)
        .order('nom', { ascending: true });
      
      if (error) throw error;
      return data;
    } catch (error) {
      console.error('Erreur getWithCount:', error);
      throw error;
    }
  }
};

export default CategoriesAPI;