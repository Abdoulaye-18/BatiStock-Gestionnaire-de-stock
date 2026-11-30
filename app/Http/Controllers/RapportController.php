<?php

namespace App\Http\Controllers;

use App\Http\Requests\RapportRequest;
use App\Models\Article;
use App\Models\Categorie;
use App\Models\Chantier;
use App\Models\Client;
use App\Models\Entrepot;
use App\Services\RapportService;
use App\Support\Csv;
use App\Support\Journal;
use Inertia\Inertia;

class RapportController extends Controller
{
    public function __construct(private RapportService $service) {}

    public function index(RapportRequest $request)
    {
        $f = $request->filtres();
        $rapport = $this->service->construire($f['type'], $f);

        return Inertia::render('Rapports/Index', [
            'type' => $f['type'],
            'filtres' => $f,
            'titre' => $rapport['titre'],
            'colonnes' => collect($rapport['colonnes'])->map(fn ($c, $cle) => ['cle' => $cle] + $c)->values(),
            'lignes' => $rapport['requete']->paginate(25)->withQueryString()->through($rapport['formater']),
            'totaux' => $this->service->totaux($rapport),
            'options' => [
                'articles' => Article::orderBy('nom')->get(['id', 'reference', 'nom'])
                    ->map(fn ($a) => ['id' => $a->id, 'label' => "{$a->reference} - {$a->nom}"]),
                'categories' => Categorie::orderBy('nom')->get(['id', 'nom']),
                'entrepots' => Entrepot::orderBy('nom')->get(['id', 'nom']),
                'clients' => Client::orderBy('nom')->get(['id', 'nom']),
                'chantiers' => Chantier::orderBy('nom')->get(['id', 'nom']),
                'types_mouvement' => collect(RapportService::TYPES_MOUVEMENT)
                    ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
            ],
        ]);
    }

    public function export(RapportRequest $request)
    {
        $f = $request->filtres();
        $rapport = $this->service->construire($f['type'], $f);

        // Toute extraction de données est tracée
        $filtres = collect($f)->except('type')->map(fn ($v, $k) => "{$k}={$v}")->implode(', ');
        Journal::log('export_csv', 'rapport', null, $rapport['titre'] . ($filtres ? " ({$filtres})" : ''));

        return Csv::telecharger(
            "rapport-{$f['type']}-" . now()->format('Ymd-His') . '.csv',
            $rapport['colonnes'],
            $rapport['requete']->cursor()->map($rapport['formater']),
            $this->service->totaux($rapport),
        );
    }
}