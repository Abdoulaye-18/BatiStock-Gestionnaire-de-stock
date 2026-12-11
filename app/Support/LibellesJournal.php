<?php

namespace App\Support;

use Illuminate\Support\Str;

class LibellesJournal
{
    /** code => [libellé, couleur du badge] */
    private const ACTIONS = [
        // Sécurité et comptes
        'connexion' => ['Connexion', 'gray'],
        'deconnexion' => ['Déconnexion', 'gray'],
        'connexion_echouee' => ['Échec de connexion', 'danger'],
        'utilisateur_cree' => ['Compte créé', 'success'],
        'utilisateur_modifie' => ['Compte modifié', 'info'],
        'utilisateur_active' => ['Compte réactivé', 'success'],
        'utilisateur_desactive' => ['Compte désactivé', 'warning'],
        'mot_de_passe_reinitialise' => ['Mot de passe réinitialisé', 'warning'],
        'mot_de_passe_modifie' => ['Mot de passe modifié', 'info'],

        // Catalogue et référentiels
        'article_cree' => ['Article créé', 'success'],
        'article_modifie' => ['Article modifié', 'info'],
        'article_active' => ['Article activé', 'success'],
        'article_desactive' => ['Article désactivé', 'warning'],
        'categorie_creee' => ['Catégorie créée', 'success'],
        'categorie_modifiee' => ['Catégorie modifiée', 'info'],
        'categorie_supprimee' => ['Catégorie supprimée', 'warning'],
        'depot_cree' => ['Dépôt créé', 'success'],
        'depot_modifie' => ['Dépôt modifié', 'info'],
        'depot_supprime' => ['Dépôt supprimé', 'warning'],
        'fournisseur_cree' => ['Fournisseur créé', 'success'],
        'fournisseur_modifie' => ['Fournisseur modifié', 'info'],
        'fournisseur_supprime' => ['Fournisseur supprimé', 'warning'],
        'client_cree' => ['Client créé', 'success'],
        'client_modifie' => ['Client modifié', 'info'],
        'client_supprime' => ['Client supprimé', 'warning'],
        'chantier_cree' => ['Chantier créé', 'success'],
        'chantier_modifie' => ['Chantier modifié', 'info'],
        'chantier_supprime' => ['Chantier supprimé', 'warning'],
        'livreur_cree' => ['Livreur créé', 'success'],
        'livreur_modifie' => ['Livreur modifié', 'info'],
        'livreur_supprime' => ['Livreur supprimé', 'warning'],

        // Mouvements de stock
        'mouvement_entree' => ['Entrée de stock', 'success'],
        'mouvement_sortie' => ['Sortie de stock', 'danger'],
        'mouvement_ajustement' => ['Ajustement de stock', 'warning'],
        'mouvement_transfert_sortie' => ['Transfert (sortie)', 'purple'],
        'mouvement_transfert_entree' => ['Transfert (entrée)', 'purple'],

        // Commandes clients
        'commande_creee' => ['Commande créée', 'success'],
        'commande_modifiee' => ['Commande modifiée', 'info'],
        'commande_confirmee' => ['Commande confirmée', 'info'],
        'commande_en_preparation' => ['Commande en préparation', 'info'],
        'commande_partiellement_livree' => ['Commande partiellement livrée', 'purple'],
        'commande_livree' => ['Commande livrée', 'success'],
        'commande_annulee' => ['Commande annulée', 'danger'],

        // Demandes de chantier
        'demande_soumise' => ['Demande soumise', 'success'],
        'demande_approuvee' => ['Demande approuvée', 'success'],
        'demande_refusee' => ['Demande refusée', 'danger'],
        'demande_en_preparation' => ['Demande en préparation', 'info'],
        'demande_partiellement_satisfaite' => ['Demande partiellement satisfaite', 'purple'],
        'demande_satisfaite' => ['Demande satisfaite', 'success'],

        // Livraisons
        'livraison_planifiee' => ['Livraison planifiée', 'purple'],
        'livraison_en_cours' => ['Livraison en cours', 'info'],
        'livraison_livree' => ['Livraison livrée', 'success'],
        'livraison_partiellement_livree' => ['Livraison partielle', 'warning'],
        'livraison_echouee' => ['Livraison échouée', 'danger'],
    
        'export_csv' => ['Export CSV', 'info'],
        
        'vehicule_cree' => ['Véhicule créé', 'success'],
        'vehicule_modifie' => ['Véhicule modifié', 'info'],
        'vehicule_supprime' => ['Véhicule supprimé', 'warning'],
        'livraison_reaffectee' => ['Livraison réaffectée', 'info'],
        'livraison_chargee' => ['Livraison chargée', 'info'],
        'livraison_reportee' => ['Livraison reportée', 'warning'],
        'livraison_reprogrammee' => ['Livraison reprogrammée', 'info'],
        'livraison_retour_stock' => ['Retour en stock', 'warning'],
        'livraison_preuve' => ['Preuve de livraison', 'info'],
    ];

    private const ENTITES = [
        'article' => 'Article', 'categorie' => 'Catégorie', 'entrepot' => 'Dépôt',
        'fournisseur' => 'Fournisseur', 'mouvement' => 'Mouvement', 'client' => 'Client',
        'chantier' => 'Chantier', 'commande' => 'Commande', 'demande' => 'Demande',
        'livraison' => 'Livraison', 'livreur' => 'Livreur', 'utilisateur' => 'Utilisateur',
        'rapport' => 'Rapport',
        'vehicule' => 'Véhicule',
        
        ];

    public static function action(string $code): string
    {
        return self::ACTIONS[$code][0] ?? Str::of($code)->replace('_', ' ')->ucfirst()->toString();
    }

    public static function badge(string $code): string
    {
        return self::ACTIONS[$code][1] ?? 'gray';
    }

    public static function entite(string $code): string
    {
        return self::ENTITES[$code] ?? Str::ucfirst($code);
    }
}