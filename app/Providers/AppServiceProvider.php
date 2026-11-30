<?php

namespace App\Providers;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use App\Support\Journal;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(fn () => Password::min(10)->letters()->mixedCase()->numbers());
        // Traçabilité des connexions : seul l'email est conservé, jamais le mot de passe
Event::listen(Login::class, fn (Login $e) => Journal::log('connexion', 'utilisateur', $e->user->id, $e->user->email));

Event::listen(Logout::class, function (Logout $e) {
    if ($e->user) {
        Journal::log('deconnexion', 'utilisateur', $e->user->id, $e->user->email);
    }
});

Event::listen(Failed::class, fn (Failed $e) => Journal::log(
    'connexion_echouee', 'utilisateur', $e->user?->id, 'Email saisi : ' . ($e->credentials['email'] ?? 'inconnu')
));
        Vite::prefetch(concurrency: 3);
    }
}
