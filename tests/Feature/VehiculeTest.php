<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Client;
use App\Models\CommandeClient;
use App\Models\Livraison;
use App\Models\Livreur;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicule;
use Database\Seeders\ReferentielSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Services\LivraisonService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VehiculeTest extends TestCase
{
    use RefreshDatabase;

    private User $gest;
    private Article $article;
    private Client $client;
    private Livreur $livreur;
    private Vehicule $vehicule;
    private int $compteur = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        $this->seed(ReferentielSeeder::class);

        $this->gest = $this->user('gestionnaire');
        $this->article = Article::create([
            'reference' => 'CIM-50', 'nom' => 'Ciment 50kg', 'categorie_id' => 1,
            'unite_id' => 1, 'seuil_alerte' => 20, 'prix_vente' => 6000, 'actif' => true,
        ]);
        $this->client = Client::create(['nom' => 'ETS Bâtir Plus', 'adresse_livraison' => 'Rufisque']);
        $this->livreur = Livreur::create(['nom' => 'Ibou Sarr', 'disponible' => true]);
        $this->vehicule = Vehicule::create(['immatriculation' => 'DK-1234-AB', 'type' => 'Camion', 'capacite_kg' => 10000, 'disponible' => true]);
    }

    private function user(string $role): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role_id' => Role::where('code', $role)->value('id'), 'actif' => true])->save();

        return $u;
    }

    private function livraison(array $attrs = []): Livraison
    {
        return Livraison::create($attrs + [
            'numero' => 'LIV-T' . (++$this->compteur),
            'adresse_destination' => 'X',
            'date_prevue' => today(),
            'statut' => 'planifiee',
            'livreur_id' => $this->livreur->id,
            'vehicule_id' => $this->vehicule->id,
        ]);
    }

    private function commandePreparee(): CommandeClient
    {
        $this->actingAs($this->gest)->post('/commandes', [
            'client_id' => $this->client->id,
            'adresse_destination' => 'Rufisque',
            'lignes' => [['article_id' => $this->article->id, 'quantite' => 10]],
        ]);
        $c = CommandeClient::firstOrFail();
        $this->actingAs($this->gest)->patch("/commandes/{$c->id}/confirmer");
        $this->actingAs($this->gest)->patch("/commandes/{$c->id}/preparer");

        return $c->fresh();
    }

    private function planifier(CommandeClient $c, array $extra = [])
    {
        return $this->actingAs($this->gest)->post('/livraisons', $extra + [
            'source_type' => 'commande', 'source_id' => $c->id,
            'livreur_id' => $this->livreur->id, 'vehicule_id' => $this->vehicule->id,
            'adresse_destination' => 'Rufisque', 'date_prevue' => now()->toDateString(),
            'lignes' => [['article_id' => $this->article->id, 'entrepot_id' => 1, 'qte_prevue' => 10]],
        ]);
    }

    public function test_le_gestionnaire_gere_les_vehicules(): void
    {
        $this->actingAs($this->gest)->post('/vehicules', [
            'immatriculation' => 'dk  5678 cd', 'type' => 'Camionnette', 'capacite_kg' => 3500, 'disponible' => 1,
        ])->assertRedirect();

        $v = Vehicule::where('immatriculation', 'DK 5678 CD')->firstOrFail();   // normalisée
        $this->assertSame(3500, $v->capacite_kg);
        $this->assertDatabaseHas('journal_activites', ['action' => 'vehicule_cree']);

        $this->actingAs($this->gest)->put("/vehicules/{$v->id}", [
            'immatriculation' => 'DK 5678 CD', 'type' => 'Pick-up', 'capacite_kg' => 1200, 'disponible' => 0,
        ])->assertRedirect();

        $v->refresh();
        $this->assertSame('Pick-up', $v->type);
        $this->assertFalse($v->disponible);

        $this->actingAs($this->gest)->delete("/vehicules/{$v->id}")->assertRedirect();
        $this->assertDatabaseMissing('vehicules', ['id' => $v->id]);
    }

    public function test_droits_d_acces_aux_vehicules(): void
    {
        $this->actingAs($this->user('controle'))->get('/vehicules')->assertOk();
        $this->actingAs($this->user('controle'))->post('/vehicules', [
            'immatriculation' => 'DK-0000-ZZ', 'type' => 'Camion', 'disponible' => 1,
        ])->assertForbidden();

        $this->actingAs($this->user('chantier'))->get('/vehicules')->assertForbidden();
        $this->assertDatabaseMissing('vehicules', ['immatriculation' => 'DK-0000-ZZ']);
    }

    public function test_validation_des_vehicules(): void
    {
        $base = ['type' => 'Camion', 'disponible' => 1];

        $this->actingAs($this->gest)->post('/vehicules', $base + ['immatriculation' => 'dk-1234-ab'])
            ->assertSessionHasErrors('immatriculation');                          // doublon (casse ignorée)
        $this->actingAs($this->gest)->post('/vehicules', $base + ['immatriculation' => 'DK<1>'])
            ->assertSessionHasErrors('immatriculation');                          // caractères interdits
        $this->actingAs($this->gest)->post('/vehicules', ['immatriculation' => 'DK-1-AA', 'type' => 'Fusée', 'disponible' => 1])
            ->assertSessionHasErrors('type');
        $this->actingAs($this->gest)->post('/vehicules', $base + ['immatriculation' => 'DK-1-AA', 'capacite_kg' => 0])
            ->assertSessionHasErrors('capacite_kg');
    }

    public function test_un_vehicule_avec_des_livraisons_ne_peut_pas_etre_supprime(): void
    {
        $this->livraison();

        $this->actingAs($this->gest)->delete("/vehicules/{$this->vehicule->id}")->assertSessionHasErrors('suppression');

        $this->assertDatabaseHas('vehicules', ['id' => $this->vehicule->id]);
    }

    public function test_la_planification_exige_un_vehicule_disponible(): void
    {
        $commande = $this->commandePreparee();

        $this->planifier($commande, ['vehicule_id' => null])->assertSessionHasErrors('vehicule_id');

        $panne = Vehicule::create(['immatriculation' => 'TH-3456-GH', 'type' => 'Camion', 'disponible' => false]);
        $this->planifier($commande, ['vehicule_id' => $panne->id])->assertSessionHasErrors('vehicule_id');
        $this->assertSame(0, Livraison::count());

        $this->planifier($commande)->assertRedirect();
        $this->assertDatabaseHas('livraisons', [
            'vehicule_id' => $this->vehicule->id, 'livreur_id' => $this->livreur->id, 'statut' => 'planifiee',
        ]);
    }

    /** Départ par le livreur (le gestionnaire ne démarre plus) : true si accepté, false si refusé. */
    private function demarrer(Livraison $l): bool
    {
        $l->update(['chargee_le' => now()]);

        try {
            app(LivraisonService::class)->demarrerParLivreur($l->fresh(), $l->livreur);

            return true;
        } catch (ValidationException) {
            return false;
        }
    }

    public function test_un_vehicule_ou_un_livreur_ne_peut_pas_etre_sur_deux_livraisons_en_cours(): void
    {
        $autreLivreur = Livreur::create(['nom' => 'Cheikh Diallo', 'disponible' => true]);
        $autreVehicule = Vehicule::create(['immatriculation' => 'DK-5678-CD', 'type' => 'Camionnette', 'disponible' => true]);

        $premiere = $this->livraison(['statut' => 'en_cours']);

        // Même véhicule, autre livreur
        $memeVehicule = $this->livraison(['livreur_id' => $autreLivreur->id]);
        $this->assertFalse($this->demarrer($memeVehicule));
        $this->assertSame('planifiee', $memeVehicule->fresh()->statut);

        // Même livreur, autre véhicule
        $memeLivreur = $this->livraison(['vehicule_id' => $autreVehicule->id]);
        $this->assertFalse($this->demarrer($memeLivreur));

        // Ressources entièrement libres : le départ est autorisé
        $libre = $this->livraison(['livreur_id' => $autreLivreur->id, 'vehicule_id' => $autreVehicule->id]);
        $this->assertTrue($this->demarrer($libre));
        $this->assertSame('en_cours', $libre->fresh()->statut);

        // Dès que la première livraison est terminée, le véhicule est libéré
        $premiere->update(['statut' => 'livree']);
        $this->assertFalse($this->demarrer($memeVehicule)); // l'autre livreur est en cours sur « libre »
        $libre->update(['statut' => 'livree']);
        $this->assertTrue($this->demarrer($memeVehicule));
    }

    public function test_reaffectation_d_une_livraison_planifiee(): void
    {
        $nouveauLivreur = Livreur::create(['nom' => 'Cheikh Diallo', 'disponible' => true]);
        $nouveauVehicule = Vehicule::create(['immatriculation' => 'DK-5678-CD', 'type' => 'Camionnette', 'disponible' => true]);
        $l = $this->livraison();

        $this->actingAs($this->gest)->patch("/livraisons/{$l->id}/affectation", [
            'livreur_id' => $nouveauLivreur->id, 'vehicule_id' => $nouveauVehicule->id,
        ])->assertRedirect();

        $l->refresh();
        $this->assertSame($nouveauLivreur->id, $l->livreur_id);
        $this->assertSame($nouveauVehicule->id, $l->vehicule_id);
        $this->assertDatabaseHas('journal_activites', ['action' => 'livraison_reaffectee', 'entite_id' => $l->id]);

        $detail = DB::table('journal_activites')->where('action', 'livraison_reaffectee')->value('detail');
        $this->assertStringContainsString('Ibou Sarr', $detail);
        $this->assertStringContainsString('DK-5678-CD', $detail);
    }

    public function test_la_reaffectation_refuse_un_vehicule_ou_un_livreur_indisponible(): void
    {
        $l = $this->livraison();
        $enPanne = Vehicule::create(['immatriculation' => 'TH-3456-GH', 'type' => 'Camion', 'disponible' => false]);
        $absent = Livreur::create(['nom' => 'Modou Faye', 'disponible' => false]);

        $this->actingAs($this->gest)->patch("/livraisons/{$l->id}/affectation", [
            'livreur_id' => $this->livreur->id, 'vehicule_id' => $enPanne->id,
        ])->assertSessionHasErrors('vehicule_id');

        $this->actingAs($this->gest)->patch("/livraisons/{$l->id}/affectation", [
            'livreur_id' => $absent->id, 'vehicule_id' => $this->vehicule->id,
        ])->assertSessionHasErrors('livreur_id');

        $this->assertSame($this->vehicule->id, $l->fresh()->vehicule_id);
    }

    public function test_on_peut_garder_le_vehicule_actuel_meme_devenu_indisponible(): void
    {
        $l = $this->livraison();
        $nouveauLivreur = Livreur::create(['nom' => 'Cheikh Diallo', 'disponible' => true]);
        $this->vehicule->update(['disponible' => false]);

        $this->actingAs($this->gest)->patch("/livraisons/{$l->id}/affectation", [
            'livreur_id' => $nouveauLivreur->id, 'vehicule_id' => $this->vehicule->id,
        ])->assertRedirect();

        $this->assertSame($nouveauLivreur->id, $l->fresh()->livreur_id);
    }

    public function test_la_reaffectation_n_est_possible_que_sur_une_livraison_planifiee_et_reservee_au_gestionnaire(): void
    {
        $autre = Livreur::create(['nom' => 'Cheikh Diallo', 'disponible' => true]);
        $enCours = $this->livraison(['statut' => 'en_cours']);

        $this->actingAs($this->gest)->patch("/livraisons/{$enCours->id}/affectation", [
            'livreur_id' => $autre->id, 'vehicule_id' => $this->vehicule->id,
        ])->assertSessionHasErrors('statut');

        $planifiee = $this->livraison(['livreur_id' => $autre->id]);
        $this->actingAs($this->user('controle'))->patch("/livraisons/{$planifiee->id}/affectation", [
            'livreur_id' => $this->livreur->id, 'vehicule_id' => $this->vehicule->id,
        ])->assertForbidden();
        $this->assertSame($autre->id, $planifiee->fresh()->livreur_id);
    }

    public function test_l_ecran_des_livraisons_expose_les_vehicules_disponibles_et_les_occupations(): void
    {
        Vehicule::create(['immatriculation' => 'TH-3456-GH', 'type' => 'Camion', 'disponible' => false]);
        $this->livraison();

        $this->actingAs($this->gest)->get('/livraisons')->assertInertia(fn (Assert $p) => $p
            ->has('vehicules', 1)                                   // seuls les véhicules disponibles
            ->where('vehicules.0.immatriculation', 'DK-1234-AB')
            ->has('occupations', 1)
            ->where('occupations.0.vehicule_id', $this->vehicule->id)
            ->where('livraisons.data.0.vehicule', 'DK-1234-AB (Camion)'));
    }
}