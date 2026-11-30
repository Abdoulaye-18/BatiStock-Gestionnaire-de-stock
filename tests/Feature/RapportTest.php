<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Chantier;
use App\Models\Client;
use App\Models\CommandeClient;
use App\Models\DemandeChantier;
use App\Models\LigneCommande;
use App\Models\LigneLivraison;
use App\Models\Livraison;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ReferentielSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RapportTest extends TestCase
{
    use RefreshDatabase;

    private User $gest;
    private Article $a;
    private Article $b;
    private Article $c;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        $this->seed(ReferentielSeeder::class);

        $this->gest = $this->user('gestionnaire');
        $this->a = $this->article('A', 'Article A', 20, 6000);
        $this->b = $this->article('B', 'Article B', 30, 4300);
        $this->c = $this->article('C', 'Article C', 5, 100);
    }

    private function user(string $role): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role_id' => Role::where('code', $role)->value('id'), 'actif' => true])->save();

        return $u;
    }

    private function article(string $ref, string $nom, int $seuil, int $prix): Article
    {
        return Article::create([
            'reference' => $ref, 'nom' => $nom, 'categorie_id' => 1, 'unite_id' => 1,
            'seuil_alerte' => $seuil, 'prix_vente' => $prix, 'actif' => true,
        ]);
    }

    private function mouvement(string $type, Article $a, int $depot, int $qte, string $motif = 'Test')
    {
        return $this->actingAs($this->gest)->post("/mouvements/{$type}", [
            'article_id' => $a->id, 'entrepot_id' => $depot, 'quantite' => $qte, 'motif' => $motif,
        ]);
    }

    /** A : +200 (dépôt 1), -50, -10 => 140. B : +20 (dépôt 2). C : aucun stock. */
    private function donnees(): void
    {
        $this->mouvement('entree', $this->a, 1, 200);
        $this->mouvement('sortie', $this->a, 1, 50, 'Vente comptoir');
        $this->mouvement('sortie', $this->a, 1, 10, 'Vente comptoir');
        $this->mouvement('entree', $this->b, 2, 20);
    }

    private function rapport(string $query)
    {
        return $this->actingAs($this->gest)->get("/rapports{$query}");
    }

    private function livraison(string $numero, array $attrs, array $ligne): Livraison
    {
        $l = Livraison::create($attrs + [
            'numero' => $numero, 'adresse_destination' => 'X', 'date_prevue' => today(),
            'date_effective' => today(), 'statut' => 'livree',
        ]);

        LigneLivraison::create($ligne + [
            'livraison_id' => $l->id, 'entrepot_id' => 1, 'qte_prevue' => $ligne['qte_livree'],
        ]);

        return $l;
    }

    public function test_droits_d_acces_aux_rapports(): void
    {
        $this->actingAs($this->user('chantier'))->get('/rapports')->assertForbidden();
        $this->actingAs($this->user('chantier'))->get('/rapports/export')->assertForbidden();

        $this->actingAs($this->user('controle'))->get('/rapports')->assertOk();
        $this->actingAs($this->user('admin'))->get('/rapports')->assertOk();
        $this->actingAs($this->user('admin'))->get('/rapports/export')->assertOk();
    }

    public function test_etat_des_stocks(): void
    {
        $this->donnees();

        $this->rapport('')->assertInertia(fn (Assert $p) => $p
            ->component('Rapports/Index')
            ->where('type', 'stock')
            ->has('lignes.data', 3)
            ->where('lignes.data.0.reference', 'A')
            ->where('lignes.data.0.total', 140)
            ->where('lignes.data.0.depot_1', 140)
            ->where('lignes.data.0.depot_2', 0)
            ->where('lignes.data.0.statut', 'Normal')
            ->where('lignes.data.1.total', 20)
            ->where('lignes.data.1.statut', 'Faible')
            ->where('lignes.data.2.total', 0)
            ->where('lignes.data.2.statut', 'Rupture')
            ->where('totaux.1.valeur', 160)
            ->where('totaux.2.valeur', 2));
    }

    public function test_etat_des_stocks_filtre_par_statut_article_et_depot(): void
    {
        $this->donnees();

        $this->rapport('?type=stock&statut=faible')->assertInertia(fn (Assert $p) => $p
            ->has('lignes.data', 1)->where('lignes.data.0.reference', 'B'));

        $this->rapport('?type=stock&statut=rupture')->assertInertia(fn (Assert $p) => $p
            ->has('lignes.data', 1)->where('lignes.data.0.reference', 'C'));

        $this->rapport("?type=stock&article_id={$this->a->id}")->assertInertia(fn (Assert $p) => $p
            ->has('lignes.data', 1)->where('lignes.data.0.total', 140));

        // Dépôt 2 : seules les quantités de ce dépôt, et une seule colonne de dépôt
        $this->rapport('?type=stock&entrepot_id=2')->assertInertia(fn (Assert $p) => $p
            ->where('lignes.data.0.total', 0)
            ->where('lignes.data.1.total', 20)
            ->where('lignes.data.1.depot_2', 20)
            ->missing('lignes.data.1.depot_1'));
    }

    public function test_rapport_des_mouvements_filtres_et_totaux(): void
    {
        $this->donnees();

        $this->rapport('?type=mouvements')->assertInertia(fn (Assert $p) => $p
            ->where('lignes.total', 4)
            ->where('lignes.data.0.reference', 'B')   // le plus récent d'abord
            ->where('lignes.data.0.type', 'Entrée')
            ->where('lignes.data.0.quantite', 20)
            ->where('totaux.0.valeur', 4)
            ->where('totaux.1.valeur', 220)
            ->where('totaux.2.valeur', 60));

        $this->rapport('?type=mouvements&type_mouvement=sortie')->assertInertia(fn (Assert $p) => $p
            ->where('lignes.total', 2));

        $this->rapport("?type=mouvements&article_id={$this->b->id}")->assertInertia(fn (Assert $p) => $p
            ->where('lignes.total', 1));

        $this->rapport('?type=mouvements&entrepot_id=2')->assertInertia(fn (Assert $p) => $p
            ->where('lignes.total', 1));

        $hier = now()->subDay()->toDateString();
        $aujourdhui = now()->toDateString();
        $demain = now()->addDay()->toDateString();

        $this->rapport("?type=mouvements&date_debut={$hier}&date_fin={$aujourdhui}")->assertInertia(fn (Assert $p) => $p
            ->where('lignes.total', 4));

        $this->rapport("?type=mouvements&date_debut={$demain}")->assertInertia(fn (Assert $p) => $p
            ->where('lignes.total', 0)->where('totaux.0.valeur', 0));
    }

    public function test_consommation_par_article(): void
    {
        $this->donnees();

        $this->rapport('?type=consommation')->assertInertia(fn (Assert $p) => $p
            ->has('lignes.data', 1)               // seules les sorties comptent
            ->where('lignes.data.0.reference', 'A')
            ->where('lignes.data.0.nb_sorties', 2)
            ->where('lignes.data.0.quantite_sortie', 60)
            ->where('totaux.0.valeur', 1)
            ->where('totaux.1.valeur', 2));
    }

    public function test_livraisons_par_client(): void
    {
        $client = Client::create(['nom' => 'ETS Bâtir Plus']);
        $autre = Client::create(['nom' => 'Client sans livraison']);
        $commande = CommandeClient::create([
            'numero' => 'CMD-T1', 'client_id' => $client->id, 'user_id' => $this->gest->id,
            'date_commande' => today(), 'statut' => 'livree', 'adresse_destination' => 'X',
        ]);
        LigneCommande::create([
            'commande_id' => $commande->id, 'article_id' => $this->a->id,
            'quantite' => 50, 'quantite_livree' => 50, 'prix_unitaire' => 6000,
        ]);

        $this->livraison('LIV-T1', ['commande_id' => $commande->id], ['article_id' => $this->a->id, 'qte_livree' => 50]);
        // Une livraison échouée ne doit jamais être comptée
        $this->livraison('LIV-T2', ['commande_id' => $commande->id, 'statut' => 'echouee'],
            ['article_id' => $this->a->id, 'qte_livree' => 0, 'qte_prevue' => 50]);

        $this->rapport('?type=clients')->assertInertia(fn (Assert $p) => $p
            ->has('lignes.data', 1)
            ->where('lignes.data.0.client', 'ETS Bâtir Plus')
            ->where('lignes.data.0.nb_commandes', 1)
            ->where('lignes.data.0.nb_livraisons', 1)
            ->where('lignes.data.0.quantite_livree', 50)
            ->where('lignes.data.0.montant', fn ($v) => (float) $v === 300000.0)
            ->where('totaux.2.valeur', fn ($v) => (float) $v === 300000.0));

        $this->rapport("?type=clients&client_id={$autre->id}")->assertInertia(fn (Assert $p) => $p->has('lignes.data', 0));
        $this->rapport('?type=clients&date_debut=' . now()->addDay()->toDateString())
            ->assertInertia(fn (Assert $p) => $p->has('lignes.data', 0));
    }

    public function test_materiaux_servis_par_chantier(): void
    {
        $resp = $this->user('chantier');
        $chantier = Chantier::create(['nom' => 'Villa Diop', 'etat' => 'actif', 'responsable_id' => $resp->id, 'localisation' => 'Keur Massar']);
        $demande = DemandeChantier::create([
            'numero' => 'DEM-T1', 'chantier_id' => $chantier->id, 'demandeur_id' => $resp->id,
            'statut' => 'satisfaite', 'motif' => 'Fondations',
        ]);

        $this->livraison('LIV-T1', ['demande_id' => $demande->id], ['article_id' => $this->b->id, 'qte_livree' => 30]);

        $this->rapport('?type=chantiers')->assertInertia(fn (Assert $p) => $p
            ->has('lignes.data', 1)
            ->where('lignes.data.0.chantier', 'Villa Diop')
            ->where('lignes.data.0.responsable', $resp->name)
            ->where('lignes.data.0.nb_demandes', 1)
            ->where('lignes.data.0.nb_livraisons', 1)
            ->where('lignes.data.0.quantite_servie', 30)
            ->where('lignes.data.0.derniere_livraison', now()->format('d/m/Y')));

        $this->rapport("?type=chantiers&article_id={$this->a->id}")->assertInertia(fn (Assert $p) => $p->has('lignes.data', 0));
    }

    public function test_les_filtres_invalides_sont_refuses(): void
    {
        $this->rapport('?date_debut=2026-12-10&date_fin=2026-12-01')->assertSessionHasErrors('date_fin');
        $this->rapport('?type=inconnu')->assertSessionHasErrors('type');
        $this->rapport('?article_id=9999')->assertSessionHasErrors('article_id');
        $this->rapport('?type=stock&statut=nimporte')->assertSessionHasErrors('statut');
    }

    public function test_export_csv_avec_totaux_et_trace(): void
    {
        $this->donnees();

        $reponse = $this->actingAs($this->gest)->get('/rapports/export?type=mouvements');

        $reponse->assertOk();
        $this->assertStringContainsString('text/csv', $reponse->headers->get('Content-Type'));
        $this->assertStringContainsString('rapport-mouvements-', $reponse->headers->get('Content-Disposition'));

        $csv = $reponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);   // accents corrects dans Excel

        $lignes = explode("\n", substr($csv, 3));
        $this->assertSame('Date;Type;Référence;Article;Dépôt;Quantité;Motif;Utilisateur;Origine', $lignes[0]);

        $premiere = str_getcsv($lignes[1], ';', '"', '');
        $this->assertSame(['Entrée', 'B', 'Article B', 'Dépôt Secondaire', '20'], array_slice($premiere, 1, 5));

        $this->assertStringContainsString('Totaux', $csv);
        $this->assertStringContainsString('Mouvements;4', $csv);

        $this->assertDatabaseHas('journal_activites', [
            'action' => 'export_csv', 'entite' => 'rapport', 'user_id' => $this->gest->id,
        ]);
    }

    public function test_l_export_csv_respecte_les_filtres_et_neutralise_les_formules(): void
    {
        $this->mouvement('entree', $this->a, 1, 5, '=1+1');
        $this->mouvement('entree', $this->b, 1, 7, 'Réception normale');

        $csv = $this->actingAs($this->gest)->get('/rapports/export?type=mouvements')->streamedContent();

        $this->assertStringContainsString("'=1+1", $csv);          // formule neutralisée
        $this->assertStringNotContainsString(';=1+1', $csv);

        $filtre = $this->actingAs($this->gest)
            ->get("/rapports/export?type=mouvements&article_id={$this->b->id}")->streamedContent();

        $this->assertStringContainsString('Réception normale', $filtre);
        $this->assertStringNotContainsString('=1+1', $filtre);
    }

    public function test_export_csv_du_journal_reserve_a_l_admin(): void
    {
        $admin = $this->user('admin');

        DB::table('journal_activites')->insert([
            'user_id' => $admin->id, 'action' => 'mouvement_entree', 'entite' => 'mouvement',
            'entite_id' => 3, 'detail' => '=SOMME(A1)', 'ip' => '127.0.0.1', 'created_at' => now(),
        ]);

        $csv = $this->actingAs($admin)->get('/journal/export')->assertOk()->streamedContent();

        $this->assertStringContainsString('Date;Utilisateur;Action;Objet;Détail;IP', $csv);
        $this->assertStringContainsString('Entrée de stock', $csv);
        $this->assertStringContainsString("'=SOMME(A1)", $csv);
        $this->assertDatabaseHas('journal_activites', ['action' => 'export_csv', 'user_id' => $admin->id]);

        foreach (['gestionnaire', 'controle', 'chantier'] as $role) {
            $this->actingAs($this->user($role))->get('/journal/export')->assertForbidden();
        }
    }
}