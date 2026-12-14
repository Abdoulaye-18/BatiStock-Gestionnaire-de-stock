<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Client;
use App\Models\CommandeClient;
use App\Models\Livraison;
use App\Models\Livreur;
use App\Models\MouvementStock;
use App\Models\Role;
use App\Models\StockArticle;
use App\Models\User;
use App\Models\Vehicule;
use Database\Seeders\ReferentielSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LivraisonMobileTest extends TestCase
{
    use RefreshDatabase;

    private Article $article;
    private Client $client;
    private Livreur $livreur;
    private User $compteLivreur;
    private User $gestionnaire;
    private Vehicule $vehicule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        $this->seed(ReferentielSeeder::class);

        $this->article = Article::create([
            'reference' => 'CIM-50', 'nom' => 'Ciment 50kg', 'categorie_id' => 1,
            'unite_id' => 1, 'seuil_alerte' => 20, 'prix_vente' => 6000, 'actif' => true,
        ]);
        $this->client = Client::create(['nom' => 'ETS Bâtir Plus', 'adresse_livraison' => 'Rufisque']);
        $this->vehicule = Vehicule::create(['immatriculation' => 'DK-1234-AB', 'type' => 'Camion', 'disponible' => true]);
        $this->gestionnaire = $this->user();
        $this->compteLivreur = $this->user('livreur');
        $this->livreur = Livreur::create(['nom' => 'Ibou', 'disponible' => true, 'user_id' => $this->compteLivreur->id]);

        StockArticle::create(['article_id' => $this->article->id, 'entrepot_id' => 1, 'quantite' => 200]);
    }

    private function user(string $role = 'gestionnaire'): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role_id' => Role::where('code', $role)->value('id'), 'actif' => true])->save();

        return $u;
    }

    private function stock(): int
    {
        return (int) StockArticle::where('article_id', $this->article->id)->where('entrepot_id', 1)->value('quantite');
    }

    /** Commande préparée et livraison planifiée, affectée au livreur. */
    private function livraisonPlanifiee(int $qte = 50, ?string $date = null): Livraison    {
        $this->actingAs($this->gestionnaire)->post('/commandes', [
            'client_id' => $this->client->id,
            'adresse_destination' => 'Rufisque',
            'lignes' => [['article_id' => $this->article->id, 'quantite' => $qte]],
        ]);
        $c = CommandeClient::latest('id')->firstOrFail();        $this->actingAs($this->gestionnaire)->patch("/commandes/{$c->id}/confirmer");
        $this->actingAs($this->gestionnaire)->patch("/commandes/{$c->id}/preparer");

        $this->actingAs($this->gestionnaire)->post('/livraisons', [
            'source_type' => 'commande', 'source_id' => $c->id, 'livreur_id' => $this->livreur->id,
            'vehicule_id' => $this->vehicule->id, 'adresse_destination' => 'Rufisque',
            'date_prevue' => $date ?? now()->toDateString(),            'lignes' => [['article_id' => $this->article->id, 'entrepot_id' => 1, 'qte_prevue' => $qte]],
        ]);

        return Livraison::latest('id')->firstOrFail();
    }

    private function charger(Livraison $l)
    {
        return $this->actingAs($this->gestionnaire)->patch("/livraisons/{$l->id}/charger");
    }

    private function enLivreur(): void
    {
        Sanctum::actingAs($this->compteLivreur, ['livreur']);
    }

    private function terminer(Livraison $l, int $livre, ?string $motif = null)
    {
        $this->enLivreur();

        return $this->postJson("/api/livreur/livraisons/{$l->id}/terminer", [
            'receptionnaire' => 'M. Fall',
            'lignes' => [['id' => $l->lignes()->firstOrFail()->id, 'qte_livree' => $livre, 'motif_ecart' => $motif]],
        ]);
    }

    public function test_le_chargement_sort_le_stock_une_seule_fois(): void
    {
        $l = $this->livraisonPlanifiee(50);
        $this->assertSame(200, $this->stock());

        $this->charger($l)->assertSessionHasNoErrors();

        $this->assertSame(150, $this->stock());
        $this->assertNotNull($l->fresh()->chargee_le);
        $this->assertSame(1, MouvementStock::where('type', 'sortie')->count());

        $this->charger($l)->assertSessionHasErrors('statut');
        $this->assertSame(150, $this->stock());
    }

    public function test_le_chargement_est_refuse_si_le_stock_est_insuffisant(): void
    {
        $l = $this->livraisonPlanifiee(50);
        StockArticle::where('article_id', $this->article->id)->update(['quantite' => 10]);

        $this->charger($l)->assertSessionHasErrors('statut');

        $this->assertSame(10, $this->stock());
        $this->assertNull($l->fresh()->chargee_le);
        $this->assertSame(0, MouvementStock::count());
    }

    public function test_le_livreur_ne_peut_pas_demarrer_avant_le_chargement(): void
    {
        $l = $this->livraisonPlanifiee();
        $this->enLivreur();

        $this->postJson("/api/livreur/livraisons/{$l->id}/demarrer")->assertStatus(422);

        $this->assertSame('planifiee', $l->fresh()->statut);
    }

    public function test_livraison_complete_ne_touche_plus_au_stock(): void
    {
        $l = $this->livraisonPlanifiee(50);
        $this->charger($l);

        $this->enLivreur();
        $this->postJson("/api/livreur/livraisons/{$l->id}/demarrer")->assertOk();
        $this->terminer($l, 50)->assertOk()->assertJsonPath('data.statut', 'livree');

        $this->assertSame(150, $this->stock());
        $this->assertSame('M. Fall', $l->fresh()->receptionnaire);
        $this->assertSame('livree', CommandeClient::firstOrFail()->statut);
        $this->assertSame(1, MouvementStock::count());
    }

    public function test_livraison_partielle_puis_retour_en_stock_du_reste(): void
    {
        $l = $this->livraisonPlanifiee(50);
        $this->charger($l);
        $this->enLivreur();
        $this->postJson("/api/livreur/livraisons/{$l->id}/demarrer")->assertOk();

        $this->terminer($l, 30, 'Camion trop chargé')
            ->assertOk()
            ->assertJsonPath('data.statut', 'partiellement_livree')
            ->assertJsonPath('data.retour_en_attente', true);

        $this->assertSame(150, $this->stock());
        $this->assertSame('partiellement_livree', CommandeClient::firstOrFail()->statut);

        $this->actingAs($this->gestionnaire)->patch("/livraisons/{$l->id}/retour-stock")->assertSessionHasNoErrors();

        $this->assertSame(170, $this->stock());
        $this->assertNotNull($l->fresh()->retour_stock_le);

        $this->actingAs($this->gestionnaire)->patch("/livraisons/{$l->id}/retour-stock")->assertSessionHasErrors('statut');
        $this->assertSame(170, $this->stock());
    }

    public function test_un_ecart_sans_motif_est_refuse(): void
    {
        $l = $this->livraisonPlanifiee(50);
        $this->charger($l);
        $this->enLivreur();
        $this->postJson("/api/livreur/livraisons/{$l->id}/demarrer")->assertOk();

        $this->terminer($l, 20)->assertStatus(422);

        $this->assertSame('en_cours', $l->fresh()->statut);
    }

    public function test_un_echec_exige_un_motif_et_laisse_le_retour_en_attente(): void
    {
        $l = $this->livraisonPlanifiee(50);
        $this->charger($l);
        $this->enLivreur();
        $this->postJson("/api/livreur/livraisons/{$l->id}/demarrer")->assertOk();

        $this->postJson("/api/livreur/livraisons/{$l->id}/echec", [])->assertStatus(422);

        $this->postJson("/api/livreur/livraisons/{$l->id}/echec", ['motif' => 'Client absent'])
            ->assertOk()
            ->assertJsonPath('data.statut', 'echouee')
            ->assertJsonPath('data.retour_en_attente', true);

        $this->assertSame(150, $this->stock());

        $this->actingAs($this->gestionnaire)->patch("/livraisons/{$l->id}/retour-stock")->assertSessionHasNoErrors();
        $this->assertSame(200, $this->stock());
    }

    public function test_un_report_puis_une_reprogrammation_gardent_le_meme_chargement(): void
    {
        $l = $this->livraisonPlanifiee(50);
        $this->charger($l);
        $this->enLivreur();

        $this->postJson("/api/livreur/livraisons/{$l->id}/reporter", ['motif' => 'Pluie'])
            ->assertOk()->assertJsonPath('data.statut', 'reportee');

        $this->actingAs($this->gestionnaire)->patch("/livraisons/{$l->id}/reprogrammer", [
            'date_prevue' => now()->addDay()->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame('planifiee', $l->fresh()->statut);
        $this->assertNotNull($l->fresh()->chargee_le);
        $this->assertSame(150, $this->stock());
        $this->assertSame(1, MouvementStock::count());
    }

    public function test_un_livreur_ne_voit_pas_les_livraisons_des_autres(): void
    {
        $l = $this->livraisonPlanifiee();

        $autre = $this->user('livreur');
        Livreur::create(['nom' => 'Autre', 'disponible' => true, 'user_id' => $autre->id]);
        Sanctum::actingAs($autre, ['livreur']);

        $this->getJson("/api/livreur/livraisons/{$l->id}")->assertNotFound();
        $this->postJson("/api/livreur/livraisons/{$l->id}/demarrer")->assertNotFound();
        $this->getJson('/api/livreur/livraisons')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_une_operation_rejouee_est_ignoree(): void
    {
        $l = $this->livraisonPlanifiee(50);
        $this->charger($l);
        $this->enLivreur();
        $uuid = (string) Str::uuid();

        $this->postJson("/api/livreur/livraisons/{$l->id}/demarrer", [], ['X-Operation-Id' => $uuid])
            ->assertOk()->assertJsonPath('rejeu', false);

        $this->postJson("/api/livreur/livraisons/{$l->id}/demarrer", [], ['X-Operation-Id' => $uuid])
            ->assertOk()->assertJsonPath('rejeu', true);

        $this->assertSame('en_cours', $l->fresh()->statut);
    }

    public function test_le_livreur_ne_peut_pas_agir_sur_le_stock_ni_l_interface_web(): void
    {
        $this->enLivreur();

        $this->get('/livraisons')->assertForbidden();
        $this->getJson('/api/livreur/livraisons')->assertOk();
        $this->assertSame(200, $this->stock());
    }

    public function test_connexion_mobile(): void
    {
        $this->postJson('/api/livreur/connexion', ['email' => $this->compteLivreur->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['token', 'doit_changer_mot_de_passe', 'utilisateur' => ['id', 'nom', 'disponible']]);

        $this->postJson('/api/livreur/connexion', ['email' => $this->gestionnaire->email, 'password' => 'password'])
            ->assertStatus(422);

        $this->postJson('/api/livreur/connexion', ['email' => $this->compteLivreur->email, 'password' => 'faux'])
            ->assertStatus(422);
    }

        public function test_le_chargement_est_refuse_avant_le_jour_prevu(): void
    {
        $l = $this->livraisonPlanifiee(50, now()->addDays(2)->toDateString());

        $this->charger($l)->assertSessionHasErrors('statut');

        $this->assertNull($l->fresh()->chargee_le);
        $this->assertSame(200, $this->stock());
    }

    public function test_le_livreur_ne_peut_pas_demarrer_avant_le_jour_prevu(): void
    {
        $l = $this->livraisonPlanifiee(50);
        $this->charger($l);
        $l->update(['date_prevue' => now()->addDay()->toDateString()]); // la date est repoussée après le chargement

        $this->enLivreur();

        $this->getJson("/api/livreur/livraisons/{$l->id}")->assertOk()->assertJsonPath('data.peut_demarrer', false);
        $this->postJson("/api/livreur/livraisons/{$l->id}/demarrer")->assertStatus(422);
        $this->assertSame('planifiee', $l->fresh()->statut);

        $l->update(['date_prevue' => now()->toDateString()]);
        $this->postJson("/api/livreur/livraisons/{$l->id}/demarrer")->assertOk();
    }

    public function test_un_livreur_ne_demarre_pas_deux_livraisons_en_meme_temps(): void
    {
        $a = $this->livraisonPlanifiee(50);
        $b = $this->livraisonPlanifiee(50);
        $this->charger($a);
        $this->charger($b);
        $this->enLivreur();

        $this->postJson("/api/livreur/livraisons/{$a->id}/demarrer")->assertOk();
        $this->postJson("/api/livreur/livraisons/{$b->id}/demarrer")->assertStatus(422);
        $this->assertSame('planifiee', $b->fresh()->statut);

        // une fois la première terminée, la seconde peut partir
        $this->terminer($a, 50)->assertOk();
        $this->postJson("/api/livreur/livraisons/{$b->id}/demarrer")->assertOk();
    }
}