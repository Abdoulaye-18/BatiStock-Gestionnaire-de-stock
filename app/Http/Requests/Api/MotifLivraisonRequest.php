<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** Échec ou report d'une livraison : le motif est obligatoire. */
class MotifLivraisonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('livreur');
    }

    public function rules(): array
    {
        return [
            'motif' => ['required', 'string', 'max:255'],
            'observation' => ['nullable', 'string', 'max:500'],
        ];
    }
}
