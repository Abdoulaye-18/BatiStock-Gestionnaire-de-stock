<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReaffectationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('admin', 'gestionnaire');
    }

    public function rules(): array
    {
        $livraison = $this->route('livraison');

        // Disponible, OU déjà affecté à cette livraison (on peut changer l'un sans toucher l'autre).
        // Le groupe imbriqué est indispensable : sans lui, le « OU » contournerait le contrôle.
        return [
            'livreur_id' => ['required', Rule::exists('livreurs', 'id')->where(
                fn ($q) => $q->where(fn ($g) => $g->where('disponible', true)->orWhere('id', $livraison->livreur_id))
            )],
            'vehicule_id' => ['required', Rule::exists('vehicules', 'id')->where(
                fn ($q) => $q->where(fn ($g) => $g->where('disponible', true)->orWhere('id', $livraison->vehicule_id))
            )],
        ];
    }

    public function messages(): array
    {
        return [
            'livreur_id.exists' => 'Livreur invalide ou indisponible.',
            'vehicule_id.exists' => 'Véhicule invalide ou indisponible.',
        ];
    }
}