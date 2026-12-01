<?php

namespace App\Services;

use App\Models\Livraison;
use App\Models\Vehicule;
use App\Support\Journal;
use Illuminate\Validation\ValidationException;

class VehiculeService
{
    public function creer(array $data): Vehicule
    {
        $v = Vehicule::create($data);
        Journal::log('vehicule_cree', 'vehicule', $v->id, "{$v->immatriculation} ({$v->type})");

        return $v;
    }

    public function modifier(Vehicule $v, array $data): void
    {
        $v->update($data);
        Journal::log('vehicule_modifie', 'vehicule', $v->id, $v->immatriculation . ($v->disponible ? '' : ' : indisponible'));
    }

    public function supprimer(Vehicule $v): void
    {
        if (Livraison::where('vehicule_id', $v->id)->exists()) {
            throw ValidationException::withMessages([
                'suppression' => 'Suppression impossible : ce véhicule a des livraisons. Passez-le à « Indisponible ».',
            ]);
        }

        Journal::log('vehicule_supprime', 'vehicule', $v->id, $v->immatriculation);
        $v->delete();
    }
}