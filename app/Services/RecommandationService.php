<?php

namespace App\Services;

use App\Models\Article;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Prévoit les ruptures de stock et recommande les quantités à commander.
 *
 * Méthode (entièrement vérifiable, aucune donnée inventée) :
 *  1. consommation journalière = moyenne pondérée des sorties nettes sur 14, 30 et 90 jours
 *     (les matériaux rapportés au dépôt après une livraison partielle sont retirés) ;
 *  2. stock disponible = stock réel - besoins déjà engagés (commandes et demandes en cours)
 *     + ce qui est déjà chargé dans un véhicule (déjà sorti du stock) ;
 *  3. couverture = stock disponible / consommation journalière ;
 *  4. point de commande = consommation x délai fournisseur + stock de sécurité ;
 *  5. quantité recommandée = quantité cible - stock disponible, dès que le point de commande est atteint.
 */
class RecommandationService
{
    public const URGENCES = [
        'critique' => 'Critique',
        'haute' => 'À commander',
        'moyenne' => 'À surveiller',
        'ok' => 'Suffisant',
    ];

    public function parametres(): array
    {
        return [
            'delai_appro_jours' => (int) config('recommandation.delai_appro_jours'),
            'horizon_jours' => (int) config('recommandation.horizon_jours'),
            'securite_jours' => (int) config('recommandation.securite_jours'),
        ];
    }

    public function analyser(?Carbon $aujourdhui = null): array
    {
        $jour = ($aujourdhui ?? today())->copy()->startOfDay();
        $p = $this->parametres();

        $articles = Article::where('actif', true)->with(['categorie:id,nom', 'unite:id,code'])->orderBy('nom')->get();

        $stocks = DB::table('stock_articles')->selectRaw('article_id, SUM(quantite) as total')->groupBy('article_id')->pluck('total', 'article_id');
        $conso = $this->consommations($jour);
        $engages = $this->engages();
        $fournisseurs = $this->derniersFournisseurs();

        $lignes = $articles->map(fn (Article $a) => $this->evaluer(
            $a, (int) ($stocks[$a->id] ?? 0), $conso[$a->id] ?? null, $engages[$a->id] ?? 0, $fournisseurs[$a->id] ?? null, $p, $jour,
        ))->sort(fn ($x, $y) => [$x['rang'], $x['couverture_jours'] ?? 9999, $x['nom']] <=> [$y['rang'], $y['couverture_jours'] ?? 9999, $y['nom']])
            ->map(fn ($l) => collect($l)->except('rang')->all())
            ->values()
            ->all();

        $compte = fn (string $u) => count(array_filter($lignes, fn ($l) => $l['urgence'] === $u));

        return [
            'genere_le' => now()->toIso8601String(),
            'parametres' => $p,
            'resume' => [
                'articles_analyses' => count($lignes),
                'critiques' => $compte('critique'),
                'a_commander' => $compte('haute'),
                'a_surveiller' => $compte('moyenne'),
                'suffisants' => $compte('ok'),
                'quantite_totale' => (int) array_sum(array_column($lignes, 'quantite_recommandee')),
                'sans_historique' => count(array_filter($lignes, fn ($l) => $l['conso_jour'] <= 0)),
            ],
            'lignes' => $lignes,
        ];
    }

    private function evaluer(Article $a, int $stock, ?array $c, int $engage, ?array $fournisseur, array $p, Carbon $jour): array
    {
        $seuil = (int) $a->seuil_alerte;
        $dispo = max(0, $stock - $engage);
        $delai = $p['delai_appro_jours'];
        $conso = $c['conso_jour'] ?? 0.0;
        $tendance = $c['tendance'] ?? null;

        $base = [
            'article_id' => $a->id,
            'reference' => $a->reference,
            'nom' => $a->nom,
            'categorie' => $a->categorie?->nom,
            'unite' => $a->unite->code,
            'stock' => $stock,
            'engage' => $engage,
            'disponible' => $dispo,
            'seuil_alerte' => $seuil,
            'conso_jour' => round($conso, 2),
            'tendance_pct' => $tendance,
            'fournisseur' => $fournisseur['nom'] ?? null,
            'fournisseur_telephone' => $fournisseur['telephone'] ?? null,
        ];

        // Aucune sortie récente : on ne peut pas prévoir, on s'appuie sur le seuil d'alerte
        if ($conso <= 0) {
            $urgence = $seuil > 0 && $dispo <= 0 ? 'critique' : ($seuil > 0 && $dispo < $seuil ? 'haute' : 'ok');
            $quantite = in_array($urgence, ['critique', 'haute'], true) ? max(1, $seuil * 2 - $dispo) : 0;

            return $base + [
                'securite' => $seuil,
                'point_commande' => $seuil,
                'couverture_jours' => null,
                'rupture_estimee' => null,
                'urgence' => $urgence,
                'urgence_label' => self::URGENCES[$urgence],
                'quantite_recommandee' => $quantite,
                'confiance' => 'faible',
                'raison' => $urgence === 'ok'
                    ? "Aucune sortie sur 90 jours et stock au-dessus du seuil d'alerte ({$seuil})."
                    : "Aucune sortie sur 90 jours : recommandation fondée uniquement sur le seuil d'alerte ({$seuil}).",
                'rang' => $this->rang($urgence),
            ];
        }

        $securite = max($seuil, (int) ceil($conso * $p['securite_jours']));
        $pointCommande = (int) ceil($conso * $delai) + $securite;
        $cible = (int) ceil($conso * ($delai + $p['horizon_jours'])) + $securite;
        $couverture = $dispo / $conso;

        $urgence = match (true) {
            $dispo <= 0, $couverture < $delai => 'critique',
            $dispo <= $pointCommande => 'haute',
            $couverture < $delai + $p['horizon_jours'] / 2 => 'moyenne',
            default => 'ok',
        };

        $quantite = in_array($urgence, ['critique', 'haute'], true) ? max(1, $cible - $dispo) : 0;
        $jours = (int) floor($couverture);
        $rupture = $jour->copy()->addDays($jours);

        $texte = [];

        $texte[] = match ($urgence) {
            'critique' => $dispo <= 0
                ? 'Stock disponible épuisé.'
                : "Rupture estimée dans {$jours} jour(s) (le {$rupture->format('d/m/Y')}), avant l'arrivée possible d'une commande fournisseur ({$delai} jours).",
            'haute' => "Le stock disponible ({$dispo}) a atteint le point de commande ({$pointCommande}) : rupture estimée le {$rupture->format('d/m/Y')}.",
            'moyenne' => "À surveiller : rupture estimée dans {$jours} jour(s), le point de commande n'est pas encore atteint.",
            default => "Stock suffisant pour environ {$jours} jour(s).",
        };

        $texte[] = 'Consommation moyenne : ' . $this->nombre($conso) . " {$a->unite->code}/jour" . match (true) {
            $tendance === null => '.',
            $tendance >= 10 => ", en hausse de {$tendance} % sur 14 jours.",
            $tendance <= -10 => ', en baisse de ' . abs($tendance) . ' % sur 14 jours.',
            default => ', stable.',
        };

        if ($engage > 0) {
            $texte[] = "{$engage} unité(s) sont déjà réservées par des commandes ou demandes en cours.";
        }

        if ($quantite > 0) {
            $texte[] = "Commander {$quantite} pour couvrir {$p['horizon_jours']} jours après réception, avec une réserve de sécurité de {$securite}.";
        }

        return $base + [
            'securite' => $securite,
            'point_commande' => $pointCommande,
            'couverture_jours' => round($couverture, 1),
            'rupture_estimee' => $rupture->toDateString(),
            'rupture_estimee_label' => $rupture->format('d/m/Y'),
            'urgence' => $urgence,
            'urgence_label' => self::URGENCES[$urgence],
            'quantite_recommandee' => $quantite,
            'confiance' => $c['confiance'],
            'raison' => implode(' ', $texte),
            'rang' => $this->rang($urgence),
        ];
    }

    private function rang(string $urgence): int
    {
        return array_search($urgence, array_keys(self::URGENCES), true);
    }

    private function nombre(float $n): string
    {
        return number_format($n, $n < 10 ? 1 : 0, ',', ' ');
    }

    /**
     * Sorties nettes par article sur 90 jours : sorties moins matériaux rapportés au dépôt après livraison.
     *
     * @return array<int, array{conso_jour: float, tendance: ?int, confiance: string}>
     */
    private function consommations(Carbon $jour): array
    {
        $lignes = DB::table('mouvements_stock as m')
            ->join('stock_articles as s', 's.id', '=', 'm.stock_article_id')
            ->where('m.date_mouvement', '>=', $jour->copy()->subDays(90)->toDateTimeString())
            ->where(function ($q) {
                $q->where('m.type', 'sortie')
                    ->orWhere(fn ($w) => $w->where('m.type', 'ajustement')->where('m.quantite', '>', 0)->where('m.motif', 'like', 'Retour livraison%'));
            })
            ->selectRaw("s.article_id, DATE(m.date_mouvement) as jour, SUM(CASE WHEN m.type = 'sortie' THEN ABS(m.quantite) ELSE -m.quantite END) as net")
            ->groupBy('s.article_id', DB::raw('DATE(m.date_mouvement)'))
            ->get()
            ->groupBy('article_id');

        $resultat = [];

        foreach ($lignes as $articleId => $jours) {
            $somme = ['14' => 0, '28' => 0, '30' => 0, '90' => 0];
            $joursActifs = 0;
            $anciennete = 1;

            foreach ($jours as $ligne) {
                $net = (int) $ligne->net;
                $ecoule = max(0, intdiv($jour->timestamp - Carbon::parse($ligne->jour)->startOfDay()->timestamp, 86400));

                if ($net > 0) {
                    $joursActifs++;
                    $anciennete = max($anciennete, $ecoule + 1);
                }

                $somme['90'] += $net;
                if ($ecoule < 30) $somme['30'] += $net;
                if ($ecoule < 28) $somme['28'] += $net;
                if ($ecoule < 14) $somme['14'] += $net;
            }

            // Fenêtre effective : un article récent n'est pas pénalisé par des jours sans historique
            $fenetre = fn (int $w) => min($w, max($anciennete, 7));
            $taux = fn (int $total, int $w) => max(0, $total) / $fenetre($w);
            $conso = 0.5 * $taux($somme['14'], 14) + 0.3 * $taux($somme['30'], 30) + 0.2 * $taux($somme['90'], 90);

            $precedent = $somme['28'] - $somme['14'];
            $tendance = $precedent > 0 ? (int) round(($somme['14'] - $precedent) / $precedent * 100) : null;

            $resultat[$articleId] = [
                'conso_jour' => $conso,
                'tendance' => $tendance,
                'confiance' => $joursActifs >= 8 ? 'elevee' : ($joursActifs >= 3 ? 'moyenne' : 'faible'),
            ];
        }

        return $resultat;
    }

    /**
     * Besoins déjà promis (commandes et demandes en cours) moins ce qui est déjà chargé dans un véhicule
     * (ces quantités sont déjà sorties du stock : les compter deux fois fausserait la prévision).
     *
     * @return array<int, int>
     */
    private function engages(): array
    {
        $commandes = DB::table('lignes_commande as l')
            ->join('commandes_client as c', 'c.id', '=', 'l.commande_id')
            ->whereIn('c.statut', ['confirmee', 'en_preparation', 'partiellement_livree'])
            ->selectRaw('l.article_id, SUM(l.quantite - COALESCE(l.quantite_livree, 0)) as q')
            ->groupBy('l.article_id')->pluck('q', 'article_id');

        $demandes = DB::table('lignes_demande as l')
            ->join('demandes_chantier as d', 'd.id', '=', 'l.demande_id')
            ->whereIn('d.statut', ['approuvee', 'en_preparation', 'partiellement_satisfaite'])
            ->selectRaw('l.article_id, SUM(l.quantite - COALESCE(l.quantite_servie, 0)) as q')
            ->groupBy('l.article_id')->pluck('q', 'article_id');

        $enTransit = DB::table('lignes_livraison as ll')
            ->join('livraisons as li', 'li.id', '=', 'll.livraison_id')
            ->whereNotNull('li.chargee_le')
            ->whereIn('li.statut', ['planifiee', 'en_cours', 'reportee'])
            ->selectRaw('ll.article_id, SUM(ll.qte_prevue) as q')
            ->groupBy('ll.article_id')->pluck('q', 'article_id');

        $resultat = [];

        foreach ($commandes->keys()->merge($demandes->keys())->unique() as $id) {
            $resultat[$id] = max(0, (int) ($commandes[$id] ?? 0) + (int) ($demandes[$id] ?? 0) - (int) ($enTransit[$id] ?? 0));
        }

        return $resultat;
    }

    /** @return array<int, array{nom: string, telephone: ?string}> */
    private function derniersFournisseurs(): array
    {
        return DB::table('mouvements_stock as m')
            ->join('stock_articles as s', 's.id', '=', 'm.stock_article_id')
            ->join('fournisseurs as f', 'f.id', '=', 'm.fournisseur_id')
            ->where('m.type', 'entree')
            ->orderByDesc('m.date_mouvement')->orderByDesc('m.id')
            ->select('s.article_id', 'f.nom', 'f.telephone')
            ->get()
            ->unique('article_id')
            ->mapWithKeys(fn ($r) => [$r->article_id => ['nom' => $r->nom, 'telephone' => $r->telephone]])
            ->all();
    }
}