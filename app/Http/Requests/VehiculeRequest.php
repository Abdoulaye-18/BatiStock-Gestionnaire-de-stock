<?php

namespace App\Http\Requests;

use App\Models\Vehicule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VehiculeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('admin', 'gestionnaire');
    }

    protected function prepareForValidation(): void
    {
        $immat = $this->input('immatriculation');

        if (is_string($immat) && $immat !== '') {
            $this->merge(['immatriculation' => strtoupper(preg_replace('/\s+/', ' ', trim($immat)))]);
        }
    }

    public function rules(): array
    {
        return [
            'immatriculation' => [
                'required', 'string', 'max:20', 'regex:/^[A-Z0-9\- ]+$/',
                Rule::unique('vehicules', 'immatriculation')->ignore($this->route('vehicule')?->id),
            ],
            'type' => ['required', Rule::in(Vehicule::TYPES)],
            'capacite_kg' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'disponible' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['immatriculation.regex' => 'Lettres, chiffres, tirets et espaces uniquement.'];
    }
}