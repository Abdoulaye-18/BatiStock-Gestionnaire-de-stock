<?php

namespace App\Http\Controllers\Api\Livreur;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Journal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'Identifiants incorrects.']);
        }

        if (! $user->actif) {
            throw ValidationException::withMessages(['email' => 'Ce compte est désactivé.']);
        }

        if (! $user->hasRole('livreur') || ! $user->livreur) {
            throw ValidationException::withMessages(['email' => "Ce compte n'a pas accès à l'application livreur."]);
        }

        $token = $user->createToken($data['device_name'] ?? 'mobile', ['livreur'], now()->addDays(14));

        return response()->json([
            'token' => $token->plainTextToken,
            'doit_changer_mot_de_passe' => (bool) $user->doit_changer_mot_de_passe,
            'utilisateur' => $this->profil($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnecté.']);
    }

    public function moi(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'doit_changer_mot_de_passe' => (bool) $user->doit_changer_mot_de_passe,
            'utilisateur' => $this->profil($user),
        ]);
    }

    public function motDePasse(Request $request): JsonResponse
    {
        $data = $request->validate([
            'mot_de_passe_actuel' => ['required', 'string'],
            'mot_de_passe' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = $request->user();

        if (! Hash::check($data['mot_de_passe_actuel'], $user->password)) {
            throw ValidationException::withMessages(['mot_de_passe_actuel' => 'Mot de passe actuel incorrect.']);
        }

        $user->forceFill(['password' => $data['mot_de_passe'], 'doit_changer_mot_de_passe' => false])->save();

        Journal::log('mot_de_passe_modifie', 'utilisateur', $user->id, "{$user->email} (application livreur)");

        return response()->json(['message' => 'Mot de passe modifié.']);
    }

    public function disponibilite(Request $request): JsonResponse
    {
        $data = $request->validate(['disponible' => ['required', 'boolean']]);
        $livreur = $request->user()->livreur;

        if (! $data['disponible'] && $livreur->livraisons()->where('statut', 'en_cours')->exists()) {
            throw ValidationException::withMessages(['disponible' => 'Terminez votre livraison en cours avant de vous déclarer indisponible.']);
        }

        $livreur->update(['disponible' => $data['disponible']]);

        return response()->json(['utilisateur' => $this->profil($request->user()->fresh('livreur'))]);
    }

    private function profil(User $user): array
    {
        return [
            'id' => $user->id,
            'nom' => $user->name,
            'email' => $user->email,
            'telephone' => $user->livreur?->telephone,
            'disponible' => (bool) $user->livreur?->disponible,
        ];
    }
}
