<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerifierCompte
{
    /** Seules pages accessibles tant que le mot de passe temporaire n'a pas été changé. */
    private const ROUTES_AUTORISEES = ['profile.edit', 'profile.update', 'password.update', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Compte désactivé : la session en cours est coupée immédiatement
        if ($user && ! $user->actif) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Ce compte est désactivé.']);
        }

        // Mot de passe temporaire : changement obligatoire avant tout le reste
        if ($user && $user->doit_changer_mot_de_passe && ! $request->routeIs(...self::ROUTES_AUTORISEES)) {
            return redirect()->route('profile.edit');
        }

        return $next($request);
    }
}