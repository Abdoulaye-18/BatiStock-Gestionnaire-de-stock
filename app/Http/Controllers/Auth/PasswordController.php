<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Journal;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $motDePasseTemporaire = (bool) $user->doit_changer_mot_de_passe;
        $passwordRules = ['required', Password::defaults(), 'confirmed'];

        if ($motDePasseTemporaire) {
            $passwordRules[] = function (string $attribute, mixed $value, Closure $fail) use ($user): void {
                if (Hash::check($value, $user->password)) {
                    $fail('Le nouveau mot de passe doit être différent du mot de passe temporaire.');
                }
            };
        } else {
            $passwordRules[] = 'different:current_password';
        }

        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => $motDePasseTemporaire
                ? ['nullable', 'current_password']
                : ['required', 'current_password'],
            'password' => $passwordRules,
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'doit_changer_mot_de_passe' => false,
        ])->save();

        Journal::log('mot_de_passe_modifie', 'utilisateur', $user->id);

        return $motDePasseTemporaire
            ? redirect()->route('dashboard')->with('success', 'Mot de passe modifié.')
            : back();
    }
}
