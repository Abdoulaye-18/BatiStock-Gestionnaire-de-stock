<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class PreuveLivraisonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('livreur');
    }

    public function rules(): array
    {
        return [
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
