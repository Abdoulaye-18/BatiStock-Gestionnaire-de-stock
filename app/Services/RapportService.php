<?php

namespace App\Services;

use App\Models\Entrepot;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RapportService
{
    public const TYPES = ['stock', 'mouvements', 'consommation', 'clients', 'chantiers'];

    public const TYPES_MOUVEMENT = [
        'entree' => 'Entrée',
        'sortie' => 'Sortie',
        'ajustement' => 'Ajustement',
        'transfert_sortie' => 'Transfert (sortie)',
        'transfert_entree' => 'Transfert (entrée)',
    ];

    /**
     * @return array{titre: string, colonnes: array, requete: Builder, formater: Closure, totaux: array}
     */
    public function construire(string $type, array $f): array
    {
        return match ($type) {
            'mouvements' => $this->mouvements($f),
            'consommation' => $this->consommation($f),
            'clients' => $this->clients($f),
            'chantiers' => $this->chantiers($f),
            default => $this->stock($f),
        };
    }

    /** Totaux calculés sur la même requête que le tableau (donc les mêmes filtres). */
    public function totaux(array $rapport): array
    {
        $definitions = array_values($rapport['totaux']);
        $expressions = collect($definitions)->map(fn ($t, $i) => "{$t['expr']} as t{$i}")->implode(', ');

        $ligne = DB::query()
            ->fromSub((clone $rapport['requete'])->reorder(), 't')
            ->selectRaw($expressions)
            ->first();

        return collect($definitions)->map(function ($t, $i) use ($ligne) {
            $valeur = $ligne->{"t{$i}"} ?? 0;

            return [
                'label' => $t['label'],
                'type' => $t['type'],
                'valeur' => $t['type'] === 'montant' ? (float) $valeur : (int) $valeur,
            ];
        })->all();
    }

    // ------------------------------------------------------------------
    // 1. État des stocks
    // ------------------------------------------------------------------

    private function stock(array $f): array
    {
        $depots = Entrepot::orderBy('nom')
            ->when($f['entrepot_id'] ?? null, fn ($q, $v) => $q->whereKey($v))
            ->get(['id', 'nom']);

        $requete = DB::table('articles as a')
            ->join('categories as c', 'c.id', '=', 'a.categorie_id')
            ->join('unites as u', 'u.id', '=', 'a.unite_id')
            ->leftJoin('stock_articles as s', function ($j) use ($f) {
                $j->on('s.article_id', '=', 'a.id');

                if (! empty($f['entrepot_id'])) {
                    $j->where('s.entrepot_id', '=', $f['entrepot_id']);
                }
            })
            ->where('a.actif', 1)
            ->when($f['article_id'] ?? null, fn ($q, $v) => $q->where('a.id', $v))
            ->when($f['categorie_id'] ?? null, fn ($q, $v) => $q->where('a.categorie_id', $v))
            ->groupBy('a.id', 'a.reference', 'a.nom', 'c.nom', 'u.code', 'a.seuil_alerte')
            ->select('a.reference', 'a.nom as article', 'c.nom as categorie', 'u.code as unite', 'a.seuil_alerte as seuil')
            ->selectRaw('COALESCE(SUM(s.quantite), 0) as total')
            ->selectRaw("CASE WHEN COALESCE(SUM(s.quantite), 0) <= 0 THEN 'Rupture'
                              WHEN COALESCE(SUM(s.quantite), 0) < a.seuil_alerte THEN 'Faible'
                              ELSE 'Normal' END as statut");

        $colonnes = [
            'reference' => $this->col('Référence'),
            'article' => $this->col('Article'),
            'categorie' => $this->col('Catégorie'),
        ];

        foreach ($depots as $depot) {
            $requete->selectRaw("COALESCE(SUM(CASE WHEN s.entrepot_id = ? THEN s.quantite END), 0) as depot_{$depot->id}", [$depot->id]);
            $colonnes["depot_{$depot->id}"] = $this->col($depot->nom, 'nombre');
        }

        $colonnes += [
            'total' => $this->col('Stock total', 'nombre'),
            'unite' => $this->col('Unité'),
            'seuil' => $this->col('Seuil', 'nombre'),
            'statut' => $this->col('Statut'),
        ];

        if (! empty($f['statut'])) {
            $requete->having('statut', '=', ucfirst($f['statut']));
        }

        $requete->orderBy('a.nom');

        return $this->rapport('État des stocks', $colonnes, $requete, [
            ['label' => 'Articles', 'expr' => 'COUNT(*)', 'type' => 'nombre'],
            ['label' => 'Unités en stock', 'expr' => 'SUM(t.total)', 'type' => 'nombre'],
            ['label' => 'Articles faibles ou en rupture', 'expr' => "SUM(CASE WHEN t.statut <> 'Normal' THEN 1 ELSE 0 END)", 'type' => 'nombre'],
        ]);
    }

    // ------------------------------------------------------------------
    // 2. Mouvements de stock
    // ------------------------------------------------------------------

    private function mouvements(array $f): array
    {
        $requete = DB::table('mouvements_stock as m')
            ->join('stock_articles as s', 's.id', '=', 'm.stock_article_id')
            ->join('articles as a', 'a.id', '=', 's.article_id')
            ->join('entrepots as e', 'e.id', '=', 's.entrepot_id')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->leftJoin('fournisseurs as f', 'f.id', '=', 'm.fournisseur_id')
            ->leftJoin('livraisons as l', function ($j) {
                $j->on('l.id', '=', 'm.origine_id')->where('m.origine_type', '=', 'livraison');
            })
            ->select(
                'm.date_mouvement as date', 'm.type', 'a.reference', 'a.nom as article', 'e.nom as depot',
                'm.quantite', 'm.motif', 'u.name as utilisateur', 'f.nom as fournisseur', 'l.numero as livraison'
            )
            ->when($f['article_id'] ?? null, fn ($q, $v) => $q->where('s.article_id', $v))
            ->when($f['categorie_id'] ?? null, fn ($q, $v) => $q->where('a.categorie_id', $v))
            ->when($f['entrepot_id'] ?? null, fn ($q, $v) => $q->where('s.entrepot_id', $v))
            ->when($f['type_mouvement'] ?? null, fn ($q, $v) => $q->where('m.type', $v));

        $this->periode($requete, 'm.date_mouvement', $f)
            ->orderByDesc('m.date_mouvement')
            ->orderByDesc('m.id');

        $colonnes = [
            'date' => $this->col('Date'),
            'type' => $this->col('Type'),
            'reference' => $this->col('Référence'),
            'article' => $this->col('Article'),
            'depot' => $this->col('Dépôt'),
            'quantite' => $this->col('Quantité', 'nombre'),
            'motif' => $this->col('Motif'),
            'utilisateur' => $this->col('Utilisateur'),
            'origine' => $this->col('Origine'),
        ];

        return $this->rapport('Mouvements de stock', $colonnes, $requete, [
            ['label' => 'Mouvements', 'expr' => 'COUNT(*)', 'type' => 'nombre'],
            ['label' => 'Quantité entrée', 'expr' => "SUM(CASE WHEN t.type = 'entree' THEN t.quantite ELSE 0 END)", 'type' => 'nombre'],
            ['label' => 'Quantité sortie', 'expr' => "-SUM(CASE WHEN t.type = 'sortie' THEN t.quantite ELSE 0 END)", 'type' => 'nombre'],
        ], fn ($r) => [
            'date' => Carbon::parse($r->date)->format('d/m/Y H:i'),
            'type' => self::TYPES_MOUVEMENT[$r->type] ?? $r->type,
            'reference' => $r->reference,
            'article' => $r->article,
            'depot' => $r->depot,
            'quantite' => $r->quantite,
            'motif' => $r->motif,
            'utilisateur' => $r->utilisateur,
            'origine' => $r->fournisseur ?? ($r->livraison ? "Livraison {$r->livraison}" : null),
        ]);
    }

    // ------------------------------------------------------------------
    // 3. Consommation par article (sorties uniquement)
    // ------------------------------------------------------------------

    private function consommation(array $f): array
    {
        $requete = DB::table('mouvements_stock as m')
            ->join('stock_articles as s', 's.id', '=', 'm.stock_article_id')
            ->join('articles as a', 'a.id', '=', 's.article_id')
            ->join('categories as c', 'c.id', '=', 'a.categorie_id')
            ->join('unites as u', 'u.id', '=', 'a.unite_id')
            ->where('m.type', 'sortie')
            ->when($f['article_id'] ?? null, fn ($q, $v) => $q->where('s.article_id', $v))
            ->when($f['categorie_id'] ?? null, fn ($q, $v) => $q->where('a.categorie_id', $v))
            ->when($f['entrepot_id'] ?? null, fn ($q, $v) => $q->where('s.entrepot_id', $v))
            ->groupBy('a.id', 'a.reference', 'a.nom', 'c.nom', 'u.code')
            ->select('a.reference', 'a.nom as article', 'c.nom as categorie', 'u.code as unite')
            ->selectRaw('COUNT(*) as nb_sorties')
            ->selectRaw('-SUM(m.quantite) as quantite_sortie');

        $this->periode($requete, 'm.date_mouvement', $f)
            ->orderByDesc('quantite_sortie')
            ->orderBy('a.nom');

        $colonnes = [
            'reference' => $this->col('Référence'),
            'article' => $this->col('Article'),
            'categorie' => $this->col('Catégorie'),
            'unite' => $this->col('Unité'),
            'nb_sorties' => $this->col('Nombre de sorties', 'nombre'),
            'quantite_sortie' => $this->col('Quantité sortie', 'nombre'),
        ];

        return $this->rapport('Consommation par article', $colonnes, $requete, [
            ['label' => 'Articles concernés', 'expr' => 'COUNT(*)', 'type' => 'nombre'],
            ['label' => 'Nombre de sorties', 'expr' => 'SUM(t.nb_sorties)', 'type' => 'nombre'],
        ]);
    }

    // ------------------------------------------------------------------
    // 4. Livraisons par client (livrées ou partielles, à la date de remise)
    // ------------------------------------------------------------------

    private function clients(array $f): array
    {
        $requete = DB::table('lignes_livraison as ll')
            ->join('livraisons as l', 'l.id', '=', 'll.livraison_id')
            ->join('commandes_client as cc', 'cc.id', '=', 'l.commande_id')
            ->join('clients as cl', 'cl.id', '=', 'cc.client_id')
            ->join('articles as a', 'a.id', '=', 'll.article_id')
            ->leftJoin('lignes_commande as lc', function ($j) {
                $j->on('lc.commande_id', '=', 'cc.id')->on('lc.article_id', '=', 'll.article_id');
            })
            ->whereIn('l.statut', ['livree', 'partiellement_livree'])
            ->when($f['client_id'] ?? null, fn ($q, $v) => $q->where('cc.client_id', $v))
            ->when($f['article_id'] ?? null, fn ($q, $v) => $q->where('ll.article_id', $v))
            ->when($f['categorie_id'] ?? null, fn ($q, $v) => $q->where('a.categorie_id', $v))
            ->when($f['entrepot_id'] ?? null, fn ($q, $v) => $q->where('ll.entrepot_id', $v))
            ->groupBy('cl.id', 'cl.nom')
            ->select('cl.nom as client')
            ->selectRaw('COUNT(DISTINCT cc.id) as nb_commandes')
            ->selectRaw('COUNT(DISTINCT l.id) as nb_livraisons')
            ->selectRaw('SUM(ll.qte_livree) as quantite_livree')
            ->selectRaw('SUM(ll.qte_livree * COALESCE(lc.prix_unitaire, 0)) as montant');

        $this->periode($requete, 'l.date_effective', $f)
            ->orderByDesc('montant')
            ->orderBy('cl.nom');

        $colonnes = [
            'client' => $this->col('Client'),
            'nb_commandes' => $this->col('Commandes', 'nombre'),
            'nb_livraisons' => $this->col('Livraisons', 'nombre'),
            'quantite_livree' => $this->col('Quantité livrée', 'nombre'),
            'montant' => $this->col('Montant livré', 'montant'),
        ];

        return $this->rapport('Livraisons par client', $colonnes, $requete, [
            ['label' => 'Clients', 'expr' => 'COUNT(*)', 'type' => 'nombre'],
            ['label' => 'Livraisons', 'expr' => 'SUM(t.nb_livraisons)', 'type' => 'nombre'],
            ['label' => 'Montant livré', 'expr' => 'SUM(t.montant)', 'type' => 'montant'],
        ]);
    }

    // ------------------------------------------------------------------
    // 5. Matériaux servis par chantier
    // ------------------------------------------------------------------

    private function chantiers(array $f): array
    {
        $requete = DB::table('lignes_livraison as ll')
            ->join('livraisons as l', 'l.id', '=', 'll.livraison_id')
            ->join('demandes_chantier as d', 'd.id', '=', 'l.demande_id')
            ->join('chantiers as ch', 'ch.id', '=', 'd.chantier_id')
            ->join('articles as a', 'a.id', '=', 'll.article_id')
            ->leftJoin('users as r', 'r.id', '=', 'ch.responsable_id')
            ->whereIn('l.statut', ['livree', 'partiellement_livree'])
            ->when($f['chantier_id'] ?? null, fn ($q, $v) => $q->where('ch.id', $v))
            ->when($f['article_id'] ?? null, fn ($q, $v) => $q->where('ll.article_id', $v))
            ->when($f['categorie_id'] ?? null, fn ($q, $v) => $q->where('a.categorie_id', $v))
            ->when($f['entrepot_id'] ?? null, fn ($q, $v) => $q->where('ll.entrepot_id', $v))
            ->groupBy('ch.id', 'ch.nom', 'ch.localisation', 'r.name')
            ->select('ch.nom as chantier', 'ch.localisation', 'r.name as responsable')
            ->selectRaw('COUNT(DISTINCT d.id) as nb_demandes')
            ->selectRaw('COUNT(DISTINCT l.id) as nb_livraisons')
            ->selectRaw('SUM(ll.qte_livree) as quantite_servie')
            ->selectRaw('MAX(l.date_effective) as derniere_livraison');

        $this->periode($requete, 'l.date_effective', $f)
            ->orderByDesc('quantite_servie')
            ->orderBy('ch.nom');

        $colonnes = [
            'chantier' => $this->col('Chantier'),
            'localisation' => $this->col('Localisation'),
            'responsable' => $this->col('Responsable'),
            'nb_demandes' => $this->col('Demandes servies', 'nombre'),
            'nb_livraisons' => $this->col('Livraisons', 'nombre'),
            'quantite_servie' => $this->col('Quantité servie', 'nombre'),
            'derniere_livraison' => $this->col('Dernière livraison'),
        ];

        return $this->rapport('Matériaux servis par chantier', $colonnes, $requete, [
            ['label' => 'Chantiers', 'expr' => 'COUNT(*)', 'type' => 'nombre'],
            ['label' => 'Demandes servies', 'expr' => 'SUM(t.nb_demandes)', 'type' => 'nombre'],
            ['label' => 'Livraisons', 'expr' => 'SUM(t.nb_livraisons)', 'type' => 'nombre'],
        ], fn ($r) => [
            'chantier' => $r->chantier,
            'localisation' => $r->localisation,
            'responsable' => $r->responsable,
            'nb_demandes' => $r->nb_demandes,
            'nb_livraisons' => $r->nb_livraisons,
            'quantite_servie' => $r->quantite_servie,
            'derniere_livraison' => $r->derniere_livraison ? Carbon::parse($r->derniere_livraison)->format('d/m/Y') : null,
        ]);
    }

    // ------------------------------------------------------------------
    // Outils
    // ------------------------------------------------------------------

    private function col(string $label, string $type = 'texte'): array
    {
        return ['label' => $label, 'type' => $type];
    }

    private function periode(Builder $requete, string $colonne, array $f): Builder
    {
        return $requete
            ->when($f['date_debut'] ?? null, fn ($q, $v) => $q->whereDate($colonne, '>=', $v))
            ->when($f['date_fin'] ?? null, fn ($q, $v) => $q->whereDate($colonne, '<=', $v));
    }

    private function rapport(string $titre, array $colonnes, Builder $requete, array $totaux, ?callable $avant = null): array
    {
        return [
            'titre' => $titre,
            'colonnes' => $colonnes,
            'requete' => $requete,
            'totaux' => $totaux,
            'formater' => $this->formateur($colonnes, $avant),
        ];
    }

    /** Ne garde que les colonnes déclarées et type les nombres (MySQL renvoie les SUM en texte). */
    private function formateur(array $colonnes, ?callable $avant = null): Closure
    {
        return function ($ligne) use ($colonnes, $avant) {
            $valeurs = $avant ? $avant($ligne) : (array) $ligne;
            $sortie = [];

            foreach ($colonnes as $cle => $colonne) {
                $v = $valeurs[$cle] ?? null;

                $sortie[$cle] = match ($colonne['type']) {
                    'nombre' => $v === null ? null : (int) $v,
                    'montant' => $v === null ? null : (float) $v,
                    default => $v,
                };
            }

            return $sortie;
        };
    }
}