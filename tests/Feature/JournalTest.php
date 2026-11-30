<?php

namespace Tests\Feature;

use App\Models\JournalActivite;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class JournalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
    }

    private function user(string $role = 'gestionnaire'): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role_id' => Role::where('code', $role)->value('id'), 'actif' => true])->save();

        return $u;
    }

    private function ligne(?int $userId, string $action, ?string $entite = null, ?string $detail = null, $date = null): void
    {
        DB::table('journal_activites')->insert([
            'user_id' => $userId, 'action' => $action, 'entite' => $entite,
            'entite_id' => $entite ? 1 : null, 'detail' => $detail, 'ip' => '127.0.0.1',
            'created_at' => $date ?? now(),
        ]);
    }

    public function test_seul_l_admin_consulte_le_journal(): void
    {
        foreach (['gestionnaire', 'controle', 'chantier'] as $role) {
            $this->actingAs($this->user($role))->get('/journal')->assertForbidden();
        }

        $this->actingAs($this->user('admin'))->get('/journal')->assertOk();
    }

    public function test_une_connexion_reussie_est_journalisee(): void
    {
        $u = $this->user();

        $this->post('/login', ['email' => $u->email, 'password' => 'password']);

        $this->assertDatabaseHas('journal_activites', [
            'action' => 'connexion', 'user_id' => $u->id, 'detail' => $u->email, 'ip' => '127.0.0.1',
        ]);
    }

    public function test_un_echec_de_connexion_est_journalise_sans_le_mot_de_passe(): void
    {
        $u = $this->user();

        $this->post('/login', ['email' => $u->email, 'password' => 'MauvaisMotDePasse123']);

        $this->assertGuest();
        $this->assertDatabaseHas('journal_activites', ['action' => 'connexion_echouee', 'user_id' => null]);

        $fuite = DB::table('journal_activites')->get()
            ->contains(fn ($l) => str_contains((string) $l->detail, 'MauvaisMotDePasse123'));

        $this->assertFalse($fuite);
        $this->assertStringContainsString($u->email, DB::table('journal_activites')->where('action', 'connexion_echouee')->value('detail'));
    }

    public function test_une_deconnexion_est_journalisee(): void
    {
        $u = $this->user();

        $this->actingAs($u)->post('/logout');

        $this->assertDatabaseHas('journal_activites', ['action' => 'deconnexion', 'user_id' => $u->id]);
    }

    public function test_les_filtres_du_journal(): void
    {
        $admin = $this->user('admin');
        $autre = $this->user();

        $this->ligne($admin->id, 'article_cree', 'article', 'CIM-50 - Ciment');
        $this->ligne($autre->id, 'mouvement_entree', 'mouvement', '200 x CIM-50');
        $this->ligne($autre->id, 'mouvement_sortie', 'mouvement', '-50 x CIM-50');
        $this->ligne($autre->id, 'client_cree', 'client', 'ETS Bâtir Plus', now()->subDays(10));

        $total = fn (string $query) => $this->actingAs($admin)->get("/journal{$query}");

        $total('')->assertInertia(fn (Assert $p) => $p->where('journal.total', 4));
        $total("?user_id={$admin->id}")->assertInertia(fn (Assert $p) => $p->where('journal.total', 1));
        $total('?action=mouvement_entree')->assertInertia(fn (Assert $p) => $p->where('journal.total', 1));
        $total('?entite=mouvement')->assertInertia(fn (Assert $p) => $p->where('journal.total', 2));
        $total('?q=Bâtir')->assertInertia(fn (Assert $p) => $p->where('journal.total', 1));
        $total('?date_debut=' . now()->subDays(2)->toDateString())->assertInertia(fn (Assert $p) => $p->where('journal.total', 3));
        $total('?date_fin=' . now()->subDays(5)->toDateString())->assertInertia(fn (Assert $p) => $p->where('journal.total', 1));
    }

    public function test_le_journal_est_pagine_du_plus_recent_au_plus_ancien(): void
    {
        $admin = $this->user('admin');

        foreach (range(1, 30) as $i) {
            $this->ligne($admin->id, 'article_cree', 'article', "Article {$i}");
        }

        $this->actingAs($admin)->get('/journal')->assertInertia(fn (Assert $p) => $p
            ->has('journal.data', 25)
            ->where('journal.total', 30)
            ->where('journal.data.0.detail', 'Article 30'));
    }

    public function test_les_codes_techniques_sont_traduits_en_libelles(): void
    {
        $admin = $this->user('admin');
        $this->ligne($admin->id, 'mouvement_entree', 'mouvement', 'x');
        $this->ligne($admin->id, 'action_future_inconnue', null, 'y');

        $this->actingAs($admin)->get('/journal')->assertInertia(fn (Assert $p) => $p
            ->where('journal.data.1.action_label', 'Entrée de stock')
            ->where('journal.data.1.badge', 'success')
            ->where('journal.data.0.action_label', 'Action future inconnue')
            ->where('journal.data.0.badge', 'gray'));
    }

    public function test_le_resume_compte_les_echecs_de_connexion_des_24_dernieres_heures(): void
    {
        $admin = $this->user('admin');

        $this->ligne(null, 'connexion_echouee', 'utilisateur', 'Email saisi : a@x.test');
        $this->ligne(null, 'connexion_echouee', 'utilisateur', 'Email saisi : b@x.test');
        $this->ligne(null, 'connexion_echouee', 'utilisateur', 'ancien', now()->subDays(3));

        $this->actingAs($admin)->get('/journal')->assertInertia(fn (Assert $p) => $p->where('resume.echecs', 2));
    }

    public function test_le_journal_est_en_lecture_seule(): void
    {
        $this->ligne(null, 'article_cree', 'article', 'x');
        $entree = JournalActivite::firstOrFail();

        try {
            $entree->update(['detail' => 'falsifié']);
            $this->fail('La modification du journal aurait dû être refusée.');
        } catch (\LogicException) {
            // attendu
        }

        try {
            $entree->delete();
            $this->fail('La suppression du journal aurait dû être refusée.');
        } catch (\LogicException) {
            // attendu
        }

        $this->assertSame('x', $entree->fresh()->detail);
    }
}