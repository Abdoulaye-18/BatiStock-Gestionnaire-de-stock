<?php

namespace App\Http\Requests;

use App\Services\RapportService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RapportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('admin', 'gestionnaire', 'controle');
    }

    public function rules(): array
    {
        return [
            'type' => ['nullable', Rule::in(RapportService::TYPES)],
            'date_debut' => ['nullable', 'date'],
            'date_fin' => ['nullable', 'date', 'after_or_equal:date_debut'],
            'article_id' => ['nullable', 'integer', 'exists:articles,id'],
            'categorie_id' => ['nullable', 'integer', 'exists:categories,id'],
            'entrepot_id' => ['nullable', 'integer', 'exists:entrepots,id'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'chantier_id' => ['nullable', 'integer', 'exists:chantiers,id'],
            'type_mouvement' => ['nullable', Rule::in(array_keys(RapportService::TYPES_MOUVEMENT))],
            'statut' => ['nullable', Rule::in(['normal', 'faible', 'rupture'])],
        ];
    }

    /** Filtres validés et non vides, avec le rapport « stock » par défaut. */
    public function filtres(): array
    {
        return array_filter($this->validated(), fn ($v) => $v !== null && $v !== '') + ['type' => 'stock'];
    }
}