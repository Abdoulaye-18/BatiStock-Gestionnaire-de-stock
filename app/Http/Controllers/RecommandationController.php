<?php

namespace App\Http\Controllers;

use App\Services\AnalyseIAService;
use App\Services\RecommandationService;
use App\Support\Csv;
use App\Support\Journal;
use Inertia\Inertia;

class RecommandationController extends Controller
{
    public function __construct(
        private RecommandationService $service,
        private AnalyseIAService $ia,
    ) {}

    public function index()
    {
        $analyse = $this->service->analyser();

        return Inertia::render('Recommandations/Index', [
            'analyse' => $analyse,
            'ia_configuree' => filled(config('services.anthropic.key')),
            // Chargée seulement quand l'utilisateur clique sur « Générer l'analyse IA » (appel externe, quelques secondes)
            'analyse_ia' => Inertia::optional(fn () => $this->ia->generer($analyse)),
        ]);
    }

    /** Commande recommandée au format CSV (articles à commander uniquement, regroupés par fournisseur). */
    public function exporter()
    {
        $lignes = collect($this->service->analyser()['lignes'])
            ->where('quantite_recommandee', '>', 0)
            ->sortBy(fn ($l) => [$l['fournisseur'] ?? 'zzz', $l['nom']])
            ->map(fn ($l) => $l + [
                'rupture' => $l['rupture_estimee_label'] ?? '',
                'conso' => number_format($l['conso_jour'], 1, ',', ''),
            ])
            ->values();

        Journal::log('export_csv', 'recommandation', null, "Commande recommandée ({$lignes->count()} article(s))");

        return Csv::telecharger('commande-recommandee-' . now()->format('Ymd-His') . '.csv', [
            'fournisseur' => ['label' => 'Fournisseur (dernier utilisé)', 'type' => 'texte'],
            'reference' => ['label' => 'Référence', 'type' => 'texte'],
            'nom' => ['label' => 'Article', 'type' => 'texte'],
            'unite' => ['label' => 'Unité', 'type' => 'texte'],
            'disponible' => ['label' => 'Stock disponible', 'type' => 'nombre'],
            'conso' => ['label' => 'Consommation par jour', 'type' => 'texte'],
            'rupture' => ['label' => 'Rupture estimée', 'type' => 'texte'],
            'urgence_label' => ['label' => 'Urgence', 'type' => 'texte'],
            'quantite_recommandee' => ['label' => 'Quantité à commander', 'type' => 'nombre'],
        ], $lignes, [[
            'label' => 'Total des quantités recommandées', 'type' => 'nombre', 'valeur' => $lignes->sum('quantite_recommandee'),
        ]]);
    }
}