<?php

namespace Tests\Feature;

use App\Models\Chantier;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
    }

    private function role(string $code): int
    {
        return (int) Role::where('code', $code)->value('id');
    }

    private function user(string $role = 'gestionnaire'): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role_id' => $this->role($role), 'actif' => true])->save();

        return $u;
    }

    private function creer(User $admin, string $email = 'nouveau@batistock.test', string $role = 'gestionnaire')
    {
        return $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Nouvel Utilisateur', 'email' => $email, 'role_id' => $this->role($role),
        ]);
    }

    public function test_l_admin_cree_un_compte_avec_un_mot_de_passe_temporaire_valide(): void
    {
        $mdp = null;

        $this->creer($this->user('admin'))
            ->assertRedirect()
            ->assertSessionHas('mot_de_passe', function ($v) use (&$mdp) {
                $mdp = $v['valeur'];

                return $v['email'] === 'nouveau@batistock.test';
            });

        $nouveau = User::where('email', 'nouveau@batistock.test')->firstOrFail();
        $this->assertTrue($nouveau->actif);
        $this->assertTrue($nouveau->doit_changer_mot_de_passe);
        $this->assertSame($this->role('gestionnaire'), (int) $nouveau->role_id);

        // Conforme à la politique : 10+ caractères, majuscule, minuscule, chiffre
        $this->assertGreaterThanOrEqual(10, strlen($mdp));
        $this->assertMatchesRegularExpression('/[A-Z]/', $mdp);
        $this->assertMatchesRegularExpression('/[a-z]/', $mdp);
        $this->assertMatchesRegularExpression('/\d/', $mdp);

        // Stocké haché, jamais en clair, et utilisable pour se connecter
        $this->assertNotSame($mdp, $nouveau->password);
        $this->assertTrue(Hash::check($mdp, $nouveau->password));

        $this->post('/logout');
        $this->post('/login', ['email' => 'nouveau@batistock.test', 'password' => $mdp]);
        $this->assertAuthenticatedAs($nouveau);
    }

    public function test_seul_l_admin_accede_a_la_gestion_des_utilisateurs(): void
    {
        foreach (['gestionnaire', 'controle', 'chantier'] as $role) {
            $u = $this->user($role);

            $this->actingAs($u)->get('/utilisateurs')->assertForbidden();
            $this->creer($u, "{$role}@batistock.test")->assertForbidden();
            $this->assertDatabaseMissing('users', ['email' => "{$role}@batistock.test"]);
        }
    }

    public function test_la_liste_n_expose_aucun_mot_de_passe(): void
    {
        $this->user();

        $this->actingAs($this->user('admin'))->get('/utilisateurs')->assertInertia(fn (Assert $page) => $page
            ->component('Utilisateurs/Index')
            ->has('utilisateurs', 2)
            ->missing('utilisateurs.0.password')
            ->missing('utilisateurs.0.remember_token'));
    }

    public function test_email_unique_et_role_valide(): void
    {
        $admin = $this->user('admin');
        $existant = $this->user();

        $this->creer($admin, $existant->email)->assertSessionHasErrors('email');

        $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'X', 'email' => 'x@batistock.test', 'role_id' => 9999,
        ])->assertSessionHasErrors('role_id');
    }

    public function test_l_admin_modifie_nom_email_et_role(): void
    {
        $admin = $this->user('admin');
        $u = $this->user('gestionnaire');

        $this->actingAs($admin)->put("/utilisateurs/{$u->id}", [
            'name' => 'Nom modifié', 'email' => 'modifie@batistock.test', 'role_id' => $this->role('controle'),
        ])->assertRedirect();

        $u->refresh();
        $this->assertSame('Nom modifié', $u->name);
        $this->assertSame('modifie@batistock.test', $u->email);
        $this->assertSame($this->role('controle'), (int) $u->role_id);
    }

    public function test_l_admin_ne_peut_pas_modifier_son_propre_role_ni_se_desactiver(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->put("/utilisateurs/{$admin->id}", [
            'name' => $admin->name, 'email' => $admin->email, 'role_id' => $this->role('gestionnaire'),
        ])->assertSessionHasErrors('role_id');
        $this->assertSame($this->role('admin'), (int) $admin->fresh()->role_id);

        $this->actingAs($admin)->patch("/utilisateurs/{$admin->id}/statut")->assertSessionHasErrors('statut');
        $this->assertTrue($admin->fresh()->actif);

        $this->actingAs($admin)->patch("/utilisateurs/{$admin->id}/mot-de-passe")->assertSessionHasErrors('statut');
    }

    public function test_un_responsable_de_chantiers_actifs_ne_change_pas_de_role(): void
    {
        $admin = $this->user('admin');
        $resp = $this->user('chantier');
        Chantier::create(['nom' => 'Villa', 'etat' => 'actif', 'responsable_id' => $resp->id]);

        $this->actingAs($admin)->put("/utilisateurs/{$resp->id}", [
            'name' => $resp->name, 'email' => $resp->email, 'role_id' => $this->role('gestionnaire'),
        ])->assertSessionHasErrors('role_id');

        $this->assertSame($this->role('chantier'), (int) $resp->fresh()->role_id);
    }

    public function test_un_compte_desactive_est_deconnecte_immediatement_et_ne_peut_plus_se_connecter(): void
    {
        $admin = $this->user('admin');
        $u = $this->user('gestionnaire');

        $this->actingAs($admin)->patch("/utilisateurs/{$u->id}/statut")->assertRedirect();
        $this->assertFalse($u->fresh()->actif);

        // Session déjà ouverte : coupée au prochain clic
        $this->actingAs($u->fresh())->get('/dashboard')->assertRedirect('/login');

        // Nouvelle connexion refusée
        $this->post('/logout');
        $this->post('/login', ['email' => $u->email, 'password' => 'password']);
        $this->assertGuest();

        // Réactivation
        $this->actingAs($admin)->patch("/utilisateurs/{$u->id}/statut")->assertRedirect();
        $this->assertTrue($u->fresh()->actif);
    }

    public function test_la_reinitialisation_invalide_l_ancien_mot_de_passe(): void
    {
        $admin = $this->user('admin');
        $u = $this->user('gestionnaire'); // mot de passe de la factory : « password »
        $nouveau = null;

        $this->actingAs($admin)->patch("/utilisateurs/{$u->id}/mot-de-passe")
            ->assertSessionHas('mot_de_passe', function ($v) use (&$nouveau) {
                $nouveau = $v['valeur'];

                return true;
            });

        $u->refresh();
        $this->assertTrue($u->doit_changer_mot_de_passe);
        $this->assertFalse(Hash::check('password', $u->password));
        $this->assertTrue(Hash::check($nouveau, $u->password));
    }

    public function test_le_mot_de_passe_temporaire_doit_etre_change_avant_tout_acces(): void
    {
        $u = $this->user('gestionnaire');
        $u->forceFill(['doit_changer_mot_de_passe' => true])->save();

        $this->actingAs($u)->get('/dashboard')->assertRedirect('/profile');
        $this->actingAs($u)->get('/articles')->assertRedirect('/profile');
        $this->actingAs($u)->get('/profile')->assertOk();
        $this->actingAs($u)->patch('/profile', [
            'name' => 'Nom modifié',
            'email' => $u->email,
        ])->assertRedirect('/profile');
        $this->assertSame($u->name, $u->fresh()->name);

        // Le nouveau mot de passe doit différer de l'actuel
        $this->actingAs($u)->from('/profile')->put('/password', [
            'current_password' => 'password',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrorsIn('updatePassword', 'password');

        $this->actingAs($u)->from('/profile')->put('/password', [
            'current_password' => 'password',
            'password' => 'MonNouveauPass#2026',
            'password_confirmation' => 'MonNouveauPass#2026',
        ])->assertRedirect('/dashboard');

        $this->assertFalse($u->fresh()->doit_changer_mot_de_passe);
        $this->actingAs($u->fresh())->get('/dashboard')->assertOk();
    }

    public function test_un_nouvel_utilisateur_peut_remplacer_son_mot_de_passe_temporaire_puis_se_reconnecter(): void
    {
        $admin = $this->user('admin');
        $motDePasseTemporaire = null;

        $this->creer($admin)->assertSessionHas('mot_de_passe', function ($motDePasse) use (&$motDePasseTemporaire): bool {
            $motDePasseTemporaire = $motDePasse['valeur'];

            return $motDePasse['email'] === 'nouveau@batistock.test';
        });

        $nouvelUtilisateur = User::where('email', 'nouveau@batistock.test')->firstOrFail();
        $nouveauMotDePasse = 'MonNouveauPass#2026';

        $this->post('/logout')->assertRedirect('/login');

        $this->post('/login', [
            'email' => $nouvelUtilisateur->email,
            'password' => $motDePasseTemporaire,
        ])->assertRedirect('/dashboard');

        $this->get('/dashboard')->assertRedirect('/profile');
        $this->get('/profile')->assertOk();

        $this->put('/password', [
            'password' => $nouveauMotDePasse,
            'password_confirmation' => $nouveauMotDePasse,
        ])->assertSessionHasNoErrors()->assertRedirect('/dashboard');

        $nouvelUtilisateur->refresh();
        $this->assertFalse($nouvelUtilisateur->doit_changer_mot_de_passe);
        $this->assertTrue(Hash::check($nouveauMotDePasse, $nouvelUtilisateur->password));

        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', [
            'email' => $nouvelUtilisateur->email,
            'password' => $motDePasseTemporaire,
        ]);
        $this->assertGuest();

        $this->post('/login', [
            'email' => $nouvelUtilisateur->email,
            'password' => $nouveauMotDePasse,
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($nouvelUtilisateur);
    }

    public function test_un_utilisateur_force_peut_toujours_se_deconnecter(): void
    {
        $u = $this->user('gestionnaire');
        $u->forceFill(['doit_changer_mot_de_passe' => true])->save();

        $this->actingAs($u)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_les_actions_sont_journalisees_sans_jamais_ecrire_le_mot_de_passe(): void
    {
        $mdp = null;

        $this->creer($this->user('admin'))->assertSessionHas('mot_de_passe', function ($v) use (&$mdp) {
            $mdp = $v['valeur'];

            return true;
        });

        $this->assertDatabaseHas('journal_activites', ['action' => 'utilisateur_cree']);

        $contientLeMotDePasse = DB::table('journal_activites')->get()
            ->contains(fn ($ligne) => str_contains((string) $ligne->detail, $mdp));

        $this->assertFalse($contientLeMotDePasse);
    }
}
