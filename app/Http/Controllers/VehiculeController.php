<?php

namespace App\Http\Controllers;

use App\Http\Requests\VehiculeRequest;
use App\Models\Livraison;
use App\Models\Vehicule;
use App\Services\VehiculeService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class VehiculeController extends Controller
{
    public function __construct(private VehiculeService $service) {}

    public function index(Request $request)
    {
        // Livraisons à venir par véhicule : à réaffecter si le véhicule tombe en panne
        $aVenir = Livraison::whereIn('statut', ['planifiee', 'en_cours'])
            ->whereNotNull('vehicule_id')
            ->selectRaw('vehicule_id, COUNT(*) as n')
            ->groupBy('vehicule_id')
            ->pluck('n', 'vehicule_id');

        return Inertia::render('Vehicules/Index', [
            'vehicules' => Vehicule::orderBy('immatriculation')->get()->map(function (Vehicule $v) use ($aVenir) {
                $n = (int) ($aVenir[$v->id] ?? 0);

                return [
                    'id' => $v->id,
                    'immatriculation' => $v->immatriculation,
                    'type' => $v->type,
                    'capacite_kg' => $v->capacite_kg,
                    'capacite_label' => $v->capacite_kg ? number_format($v->capacite_kg, 0, ',', ' ') . ' kg' : null,
                    'disponible' => (int) $v->disponible,
                    'disponible_label' => $v->disponible
                        ? 'Disponible'
                        : 'Indisponible' . ($n > 0 ? " · {$n} livraison(s) à réaffecter" : ''),
                ];
            }),
            'types' => Vehicule::TYPES,
            'peutModifier' => $request->user()->hasRole('admin', 'gestionnaire'),
        ]);
    }

    public function store(VehiculeRequest $request)
    {
        $this->service->creer($request->validated());

        return back()->with('success', 'Véhicule créé.');
    }

    public function update(VehiculeRequest $request, Vehicule $vehicule)
    {
        $this->service->modifier($vehicule, $request->validated());

        return back()->with('success', 'Véhicule modifié.');
    }

    public function destroy(Vehicule $vehicule)
    {
        $this->service->supprimer($vehicule);

        return back()->with('success', 'Véhicule supprimé.');
    }
}