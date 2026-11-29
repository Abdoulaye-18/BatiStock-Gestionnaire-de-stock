<?php

namespace App\Services;

use App\Models\Chantier;
use App\Models\Role;
use App\Models\User;
use App\Support\Journal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserService
{
    /** @return array{0: User, 1: string} l'utilisateur et son mot de passe temporaire (affiché une seule fois) */
    public function creer(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $motDePasse = $this->genererMotDePasse();

            $user = new User();
            $user->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($motDePasse),
                'role_id' => $data['role_id'],
                'actif' => true,
                'doit_changer_mot_de_passe' => true,
                'email_verified_at' => now(),
            ])->save();

            Journal::log('utilisateur_cree', 'utilisateur', $user->id, "{$user->email} ({$user->role->code})");

            return [$user, $motDePasse];
        });
    }

    public function modifier(User $user, array $data, User $admin): void
    {
        DB::transaction(function () use ($user, $data, $admin) {
            $u = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $nouveauRole = Role::findOrFail($data['role_id']);

            if ((int) $u->role_id !== (int) $nouveauRole->id) {
                if ($u->id === $admin->id) {
                    throw ValidationException::withMessages([
                        'role_id' => 'Vous ne pouvez pas modifier votre propre rôle.',
                    ]);
                }

                if ($u->role?->code === 'chantier' && $nouveauRole->code !== 'chantier'
                    && Chantier::where('responsable_id', $u->id)->where('etat', 'actif')->exists()) {
                    throw ValidationException::withMessages([
                        'role_id' => 'Cet utilisateur est responsable de chantiers actifs : réaffectez-les d\'abord.',
                    ]);
                }
            }

            $u->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'role_id' => $nouveauRole->id,
            ])->save();

            Journal::log('utilisateur_modifie', 'utilisateur', $u->id, "{$u->email} ({$nouveauRole->code})");
        });
    }

    /** Désactive ou réactive un compte. Jamais de suppression : la traçabilité doit rester intacte. */
    public function basculer(User $user, User $admin): void
    {
        if ($user->id === $admin->id) {
            throw ValidationException::withMessages(['statut' => 'Vous ne pouvez pas désactiver votre propre compte.']);
        }

        DB::transaction(function () use ($user) {
            $u = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $u->forceFill(['actif' => ! $u->actif])->save();

            Journal::log($u->actif ? 'utilisateur_active' : 'utilisateur_desactive', 'utilisateur', $u->id, $u->email);
        });
    }

    /** Nouveau mot de passe temporaire : l'ancien est invalidé et le changement devient obligatoire. */
    public function reinitialiser(User $user, User $admin): string
    {
        if ($user->id === $admin->id) {
            throw ValidationException::withMessages([
                'statut' => 'Pour changer votre propre mot de passe, utilisez votre profil.',
            ]);
        }

        return DB::transaction(function () use ($user) {
            $motDePasse = $this->genererMotDePasse();

            $user->forceFill([
                'password' => Hash::make($motDePasse),
                'doit_changer_mot_de_passe' => true,
                'remember_token' => null,
            ])->save();

            // Le mot de passe n'est JAMAIS écrit dans le journal
            Journal::log('mot_de_passe_reinitialise', 'utilisateur', $user->id, $user->email);

            return $motDePasse;
        });
    }

    /** 12 caractères, sans symboles ambigus, avec majuscule, minuscule et chiffre (politique de l'application). */
    private function genererMotDePasse(): string
    {
        do {
            $motDePasse = Str::password(12, symbols: false);
        } while (! preg_match('/[A-Z]/', $motDePasse)
            || ! preg_match('/[a-z]/', $motDePasse)
            || ! preg_match('/\d/', $motDePasse));

        return $motDePasse;
    }
}