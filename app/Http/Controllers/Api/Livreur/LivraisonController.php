<?php

namespace App\Http\Controllers\Api\Livreur;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\MotifLivraisonRequest;
use App\Http\Requests\Api\PreuveLivraisonRequest;
use App\Http\Requests\Api\TerminerLivraisonRequest;
use App\Models\Livraison;
use App\Models\Livreur;
use App\Services\LivraisonService;
use App\Support\Journal;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class LivraisonController extends Controller
{
    private const RELATIONS = [
        'commande.client:id,nom,telephone', 'demande.chantier:id,nom,localisation', 'vehicule:id,immatriculation,type',
        'lignes.article.unite',
    ];

    public function __construct(private LivraisonService $service) {}

    /** scope=actives (à faire : planifiées, en cours, reportées) ou terminees (50 dernières). */
    public function index(Request $request): JsonResponse
    {
        $livreur = $this->livreur($request);

        $requete = Livraison::with(self::RELATIONS)->where('livreur_id', $livreur->id);

        if ($request->query('scope') === 'terminees') {
            $requete->whereIn('statut', ['livree', 'partiellement_livree', 'echouee'])
                ->orderByDesc('terminee_le')->orderByDesc('id')->limit(50);
        } else {
            $requete->whereIn('statut', ['planifiee', 'en_cours', 'reportee'])
                ->orderBy('date_prevue')->orderBy('id');
        }

        return response()->json([
            'data' => $requete->get()->map(fn (Livraison $l) => $this->formater($l))->values(),
            'synchro_le' => now()->toIso8601String(),
        ]);
    }

    public function show(Request $request, Livraison $livraison): JsonResponse
    {
        $this->verifierPropriete($request, $livraison);

        return response()->json(['data' => $this->formater($livraison->load(self::RELATIONS))]);
    }

    public function demarrer(Request $request, Livraison $livraison): JsonResponse
    {
        $livreur = $this->livreur($request);

        return $this->executer($request, $livraison, 'demarrer',
            fn () => $this->service->demarrerParLivreur($livraison, $livreur));
    }

    public function terminer(TerminerLivraisonRequest $request, Livraison $livraison): JsonResponse
    {
        $livreur = $this->livreur($request);

        return $this->executer($request, $livraison, 'terminer',
            fn () => $this->service->terminerParLivreur($livraison, $livreur, $request->validated()));
    }

    public function echec(MotifLivraisonRequest $request, Livraison $livraison): JsonResponse
    {
        $livreur = $this->livreur($request);

        return $this->executer($request, $livraison, 'echec',
            fn () => $this->service->signalerEchec($livraison, $livreur, $request->validated('motif'), $request->validated('observation')));
    }

    public function reporter(MotifLivraisonRequest $request, Livraison $livraison): JsonResponse
    {
        $livreur = $this->livreur($request);

        return $this->executer($request, $livraison, 'reporter',
            fn () => $this->service->reporter($livraison, $livreur, $request->validated('motif')));
    }

    /** Photo de preuve (remise ou échec). Possible dès que la livraison est démarrée ou terminée. */
    public function preuve(PreuveLivraisonRequest $request, Livraison $livraison): JsonResponse
    {
        $this->verifierPropriete($request, $livraison);

        if (! in_array($livraison->statut, ['en_cours', 'livree', 'partiellement_livree', 'echouee'], true)) {
            abort(422, 'La photo se joint une fois la livraison démarrée.');
        }

        $disque = Storage::disk('public');
        $ancienne = $livraison->preuve_photo;
        $chemin = $disque->putFile('preuves/livraisons', $request->file('photo'));

        $livraison->update(['preuve_photo' => $chemin]);

        if ($ancienne) {
            $disque->delete($ancienne);
        }

        Journal::log('livraison_preuve', 'livraison', $livraison->id, $livraison->numero);

        return response()->json(['data' => $this->formater($livraison->load(self::RELATIONS))]);
    }

    /**
     * Exécute une action une seule fois. L'application envoie un identifiant d'opération (X-Operation-Id) :
     * si la même opération revient (réseau coupé puis rétabli), on renvoie l'état actuel sans rien refaire.
     */
    private function executer(Request $request, Livraison $livraison, string $action, Closure $operation): JsonResponse
    {
        $this->verifierPropriete($request, $livraison);

        $uuid = $request->header('X-Operation-Id');

        if ($uuid !== null && ! preg_match('/^[0-9a-fA-F-]{36}$/', $uuid)) {
            abort(422, 'Identifiant d\'opération invalide.');
        }

        if ($uuid !== null && DB::table('operations_livreur')->where('uuid', $uuid)->exists()) {
            return $this->reponse($livraison, true);
        }

        try {
            DB::transaction(function () use ($uuid, $livraison, $request, $action, $operation) {
                if ($uuid !== null) {
                    DB::table('operations_livreur')->insert([
                        'uuid' => $uuid, 'livraison_id' => $livraison->id, 'user_id' => $request->user()->id,
                        'action' => $action, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }

                $operation();
            });
        } catch (UniqueConstraintViolationException) {
            return $this->reponse($livraison, true);
        }

        return $this->reponse($livraison);
    }

    private function reponse(Livraison $livraison, bool $rejeu = false): JsonResponse
    {
        return response()->json(
            ['data' => $this->formater($livraison->fresh(self::RELATIONS)), 'rejeu' => $rejeu]
        );
    }

    private function livreur(Request $request): Livreur
    {
        return $request->user()->livreur ?? abort(403, 'Compte livreur non rattaché.');
    }

    /** Un livreur ne voit que ses livraisons : 404 pour les autres, sans révéler leur existence. */
    private function verifierPropriete(Request $request, Livraison $livraison): void
    {
        abort_unless((int) $livraison->livreur_id === (int) $this->livreur($request)->id, 404);
    }

    private function formater(Livraison $l): array
    {
        $statut = $l->statut;

        return [
            'id' => $l->id,
            'numero' => $l->numero,
            'statut' => $statut,
            'statut_label' => Livraison::STATUTS[$statut] ?? $statut,
            'type' => $l->commande_id ? 'Commande client' : 'Chantier interne',
            'origine' => $l->commande?->numero ?? $l->demande?->numero,
            'destinataire' => $l->commande?->client->nom ?? $l->demande?->chantier->nom,
            'telephone_destinataire' => $l->commande?->client->telephone,
            'adresse_destination' => $l->adresse_destination,
            'itineraire_url' => 'https://www.google.com/maps/dir/?api=1&destination='.urlencode($l->adresse_destination),
            'date_prevue' => $l->date_prevue->toDateString(),
            'date_effective' => $l->date_effective?->toDateString(),
            'observation' => $l->observation,
            'vehicule' => $l->vehicule ? ['immatriculation' => $l->vehicule->immatriculation, 'type' => $l->vehicule->type] : null,
            'chargee' => $l->chargee_le !== null,
            'chargee_le' => $l->chargee_le?->toIso8601String(),
            'demarree_le' => $l->demarree_le?->toIso8601String(),
            'terminee_le' => $l->terminee_le?->toIso8601String(),
            'receptionnaire' => $l->receptionnaire,
            'preuve_url' => $l->preuve_photo ? '/storage/' . $l->preuve_photo : null,            'retour_en_attente' => $l->retourEnAttente(),
            'peut_demarrer' => $statut === 'planifiee' && $l->chargee_le !== null && $l->date_prevue->lte(today()),
            'peut_terminer' => $statut === 'en_cours',
            'peut_reporter' => in_array($statut, ['planifiee', 'en_cours'], true) && $l->chargee_le !== null,
            'lignes' => $l->lignes->map(fn ($x) => [
                'id' => $x->id,
                'article' => $x->article->nom,
                'reference' => $x->article->reference,
                'unite' => $x->article->unite->code,
                'qte_prevue' => $x->qte_prevue,
                'qte_livree' => $x->qte_livree,
                'motif_ecart' => $x->motif_ecart,
            ])->values(),
            'mis_a_jour_le' => $l->updated_at->toIso8601String(),
        ];
    }

    private function urlPreuve(?string $chemin): ?string
    {
        if ($chemin === null) {
            return null;
        }

        /** @var FilesystemAdapter $disque */
        $disque = Storage::disk('public');

        return $disque->url($chemin);
    }
}
