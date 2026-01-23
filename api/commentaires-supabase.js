// api/commentaires-supabase.js
import { supabase } from './supabase-config.js';

const CommentairesAPI = {
  // Récupérer les commentaires approuvés d'un article
  async getByArticle(articleId) {
    try {
      const { data, error } = await supabase
        .from('commentaires')
        .select('*')
        .eq('article_id', articleId)
        .eq('approuve', true)
        .order('created_at', { ascending: false });
      
      if (error) throw error;
      return data;
    } catch (error) {
      console.error('Erreur getByArticle:', error);
      throw error;
    }
  },

  // Ajouter un nouveau commentaire
  async create(commentaireData) {
    try {
      const { data, error } = await supabase
        .from('commentaires')
        .insert([{
          ...commentaireData,
          approuve: false, // Par défaut, les commentaires doivent être approuvés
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

  // ADMIN: Approuver un commentaire
  async approve(id) {
    try {
      const { data, error } = await supabase
        .from('commentaires')
        .update({ approuve: true })
        .eq('id', id)
        .select()
        .single();
      
      if (error) throw error;
      return data;
    } catch (error) {
      console.error('Erreur approve:', error);
      throw error;
    }
  },

  // ADMIN: Supprimer un commentaire
  async delete(id) {
    try {
      const { error } = await supabase
        .from('commentaires')
        .delete()
        .eq('id', id);
      
      if (error) throw error;
      return true;
    } catch (error) {
      console.error('Erreur delete:', error);
      throw error;
    }
  },

  // ADMIN: Récupérer tous les commentaires (incluant non approuvés)
  async getAllAdmin() {
    try {
      const { data, error } = await supabase
        .from('commentaires')
        .select(`
          *,
          articles (
            id,
            titre,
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

export default CommentairesAPI;