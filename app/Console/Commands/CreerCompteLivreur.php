<?php

namespace App\Console\Commands;

use App\Models\Livreur;
use App\Models\Role;
use App\Models\User;
use App\Support\Journal;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreerCompteLivreur extends Command
{
    protected $signature = 'livreur:compte {livreur : Identifiant du livreur} {email : Adresse e-mail de connexion}';

    protected $description = "Crée le compte d'un livreur existant pour l'application mobile (mot de passe temporaire).";

    public function handle(): int
    {
        $livreur = Livreur::find($this->argument('livreur'));

        if (! $livreur) {
            $this->error('Livreur introuvable.');

            return self::FAILURE;
        }

        if ($livreur->user_id) {
            $this->error("{$livreur->nom} a déjà un compte.");

            return self::FAILURE;
        }

        $email = $this->argument('email');

        if (User::where('email', $email)->exists()) {
            $this->error('Cette adresse e-mail est déjà utilisée.');

            return self::FAILURE;
        }

        $role = Role::where('code', 'livreur')->first();

        if (! $role) {
            $this->error("Le rôle « livreur » n'existe pas : lancez php artisan migrate.");

            return self::FAILURE;
        }

        $motDePasse = Str::password(10, symbols: false);

        DB::transaction(function () use ($livreur, $email, $role, $motDePasse) {
            $user = new User();
            $user->forceFill([
                'name' => $livreur->nom,
                'email' => $email,
                'password' => Hash::make($motDePasse),
                'role_id' => $role->id,
                'actif' => true,
                'doit_changer_mot_de_passe' => true,
                'email_verified_at' => now(),
            ])->save();

            $livreur->update(['user_id' => $user->id]);

            Journal::log('utilisateur_cree', 'utilisateur', $user->id, "{$email} (livreur)");
        });

        $this->info("Compte créé pour {$livreur->nom}.");
        $this->line("E-mail : {$email}");
        $this->line("Mot de passe temporaire : {$motDePasse} (à changer à la première connexion)");

        return self::SUCCESS;
    }
}