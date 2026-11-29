<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use App\Support\Journal;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
{
    $validated = $request->validateWithBag('updatePassword', [
        'current_password' => ['required', 'current_password'],
        'password' => ['required', Password::defaults(), 'confirmed', 'different:current_password'],
    ]);

    $user = $request->user();
    $etaitObligatoire = (bool) $user->doit_changer_mot_de_passe;

    $user->forceFill([
        'password' => Hash::make($validated['password']),
        'doit_changer_mot_de_passe' => false,
    ])->save();

    Journal::log('mot_de_passe_modifie', 'utilisateur', $user->id);

    return $etaitObligatoire
        ? redirect()->route('dashboard')->with('success', 'Mot de passe modifié.')
        : back();
}
}
