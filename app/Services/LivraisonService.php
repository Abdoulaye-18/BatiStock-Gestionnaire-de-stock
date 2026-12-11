<?php

namespace App\Services;

use App\Models\Article;
use App\Models\CommandeClient;
use App\Models\DemandeChantier;
use App\Models\LigneCommande;
use App\Models\LigneDemande;
use App\Models\Livraison;
use App\Models\Livreur;
use App\Models\User;
use App\Notifications\NotificationLivraison;
use App\Support\Journal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LivraisonService
{
    private const STATUTS_COMMANDE = ['en_preparation', 'partiellement_livree'];
    private const STATUTS_DEMANDE = ['en_preparation', 'partiellement_satisfaite'];

    public function __construct(
        private MouvementService $mouvements,
        private CommandeService $commandes,
        private DemandeService $demandes,
    ) {}

    /** Commandes et demandes pour lesquelles il reste des quantités à livrer. */
    public function sourcesEligibles(): array
    {
        $sources = [];

        CommandeClient::with(['client:id,nom', 'lignes.article.unite'])
            ->whereIn('statut', self::STATUTS_COMMANDE)->orderBy('id')->get()
            ->each(function (CommandeClient $c) use (&$sources) {
                $lignes = $this->lignesRestantes('commande', $c);
                if ($lignes) {
                    $sources[] = [
                        'type' => 'commande', 'id' => $c->id,
                        'label' => "{$c->numero} - {$c->client->nom}",
                        'adresse' => $c->adresse_destination,
                        'lignes' => $lignes,
                    ];
                }
            });

        DemandeChantier::with(['chantier:id,nom,localisation', 'lignes.article.unite'])
            ->whereIn('statut', self::STATUTS_DEMANDE)->orderBy('id')->get()
            ->each(function (DemandeChantier $d) use (&$sources) {
                $lignes = $this->lignesRestantes('demande', $d);
                if ($lignes) {
                    $sources[] = [
                        'type' => 'demande', 'id' => $d->id,
                        'label' => "{$d->numero} - {$d->chantier->nom}",
                        'adresse' => $d->chantier->localisation ?? '',
                        'lignes' => $lignes,
                    ];
                }
            });

        return $sources;
    }

    public function planifier(array $data): Livraison
    {
        return DB::transaction(function () use ($data) {
            $type = $data['source_type'];
            $source = $this->verrouillerSource($type, (int) $data['source_id']);
            $restants = $this->restants($type, $source);

            foreach ($data['lignes'] as $l) {
                $restant = $restants[(int) $l['article_id']] ?? 0;

                if ((int) $l['qte_prevue'] > $restant) {
                    $ref = Article::whereKey($l['article_id'])->value('reference');

                    throw ValidationException::withMessages([
                        'statut' => "{$ref} : {$restant} restant(s) à planifier, {$l['qte_prevue']} demandé(s).",
                    ]);
                }
            }

            $livraison = Livraison::create([
                'numero' => 'TMP-' . Str::uuid(),
                'commande_id' => $type === 'commande' ? $source->id : null,
                'demande_id' => $type === 'demande' ? $source->id : null,
                'livreur_id' => $data['livreur_id'],
                'vehicule_id' => $data['vehicule_id'] ?? null,
                'adresse_destination' => $data['adresse_destination'],
                'date_prevue' => $data['date_prevue'],
                'statut' => 'planifiee',
                'observation' => $data['observation'] ?? null,
            ]);

            $livraison->update(['numero' => sprintf('LIV-%s-%04d', now()->format('Y'), $livraison->id)]);

            foreach ($data['lignes'] as $l) {
                $livraison->lignes()->create([
                    'article_id' => $l['article_id'],
                    'entrepot_id' => $l['entrepot_id'],
                    'qte_prevue' => (int) $l['qte_prevue'],
                ]);
            }

            Journal::log('livraison_planifiee', 'livraison', $livraison->id, "{$livraison->numero} ({$type} #{$source->id})");
            $this->notifierLivreur($livraison, 'affectee');

            return $livraison;
        });
    }

    public function demarrer(Livraison $livraison): void
{
    DB::transaction(function () use ($livraison) {
        $l = $this->verrouiller($livraison, ['planifiee']);
        $this->verifierRessourcesLibres($l);

        $l->update(['statut' => 'en_cours', 'demarree_le' => now()]);        Journal::log('livraison_en_cours', 'livraison', $l->id, $l->numero);
    });
}

        /**
     * Confirme la remise (saisie par le gestionnaire) : enregistre les quantités réellement livrées.
     * Livraison déjà chargée : le stock est déjà sorti, on ne le touche pas.
     * Livraison non chargée (remise directe) : le stock sort ici, pour les quantités livrées. Tout ou rien.
     */
    public function confirmer(Livraison $livraison, array $data): void
    {
        DB::transaction(function () use ($livraison, $data) {
            $l = $this->verrouiller($livraison, ['planifiee', 'en_cours']);

            $this->enregistrerResultat($l, $data['lignes'], $data['observation'] ?? null);
        });
    }

    /** Le gestionnaire remet les matériaux au livreur : le stock sort du dépôt pour les quantités prévues. */
    public function charger(Livraison $livraison): void
    {
        DB::transaction(function () use ($livraison) {
            $l = $this->verrouiller($livraison, ['planifiee']);

            if ($l->chargee_le) {
                throw ValidationException::withMessages(['statut' => "La livraison {$l->numero} est déjà chargée."]);
            }

            if (! $l->livreur_id || ! $l->vehicule_id) {
                throw ValidationException::withMessages(['statut' => 'Affectez un livreur et un véhicule avant le chargement.']);
            }

            foreach ($l->lignes()->with('article:id,reference')->get() as $ligne) {
                try {
                    $this->mouvements->sortie([
                        'article_id' => $ligne->article_id,
                        'entrepot_id' => $ligne->entrepot_id,
                        'quantite' => $ligne->qte_prevue,
                        'motif' => "Chargement {$l->numero}",
                    ], 'livraison', $l->id);
                } catch (ValidationException $e) {
                    $message = collect($e->errors())->flatten()->first();

                    throw ValidationException::withMessages(['statut' => "{$ligne->article->reference} : {$message}"]);
                }
            }

            $l->update(['chargee_le' => now(), 'chargee_par' => Auth::id()]);

            Journal::log('livraison_chargee', 'livraison', $l->id, $l->numero);
            $this->notifierLivreur($l, 'chargee');
        });
    }

    /** Remet en stock les quantités chargées mais non livrées (livraison partielle, échouée ou report abandonné). */
    public function retournerEnStock(Livraison $livraison): void
    {
        DB::transaction(function () use ($livraison) {
            $l = $this->verrouiller($livraison, ['partiellement_livree', 'echouee', 'reportee']);

            if (! $l->chargee_le) {
                throw ValidationException::withMessages(['statut' => "Aucun retour à enregistrer : {$l->numero} n'a pas été chargée."]);
            }

            if ($l->retour_stock_le) {
                throw ValidationException::withMessages(['statut' => "Le retour en stock de {$l->numero} est déjà enregistré."]);
            }

            $total = 0;

            foreach ($l->lignes()->get() as $ligne) {
                $reste = (int) $ligne->qte_prevue - (int) $ligne->qte_livree;

                if ($reste <= 0) {
                    continue;
                }

                $this->mouvements->ajustement([
                    'article_id' => $ligne->article_id,
                    'entrepot_id' => $ligne->entrepot_id,
                    'quantite' => $reste,
                    'motif' => "Retour livraison {$l->numero} (non livré)",
                ]);

                $total += $reste;
            }

            if ($total === 0) {
                throw ValidationException::withMessages(['statut' => "Rien à remettre en stock pour {$l->numero}."]);
            }

            $l->update([
                'retour_stock_le' => now(),
                'terminee_le' => $l->terminee_le ?? now(),
                // Un report abandonné devient un échec : le matériel est revenu au dépôt
                'statut' => $l->statut === 'reportee' ? 'echouee' : $l->statut,
            ]);

            Journal::log('livraison_retour_stock', 'livraison', $l->id, "{$l->numero} : {$total} unité(s) remise(s) en stock");
        });
    }

    /** Une livraison reportée repart (même chargement) avec une nouvelle date. */
    public function reprogrammer(Livraison $livraison, array $data): void
    {
        DB::transaction(function () use ($livraison, $data) {
            $l = $this->verrouiller($livraison, ['reportee']);

            if (! $l->chargee_le || $l->retour_stock_le) {
                throw ValidationException::withMessages(['statut' => "{$l->numero} ne peut plus être reprogrammée."]);
            }

            $l->update(['statut' => 'planifiee', 'date_prevue' => $data['date_prevue']]);

            Journal::log('livraison_reprogrammee', 'livraison', $l->id, "{$l->numero} : {$l->date_prevue->format('d/m/Y')}");
            $this->notifierLivreur($l, 'reprogrammee');
        });
    }

        // ---------- Actions du livreur (application mobile) ----------

    public function demarrerParLivreur(Livraison $livraison, Livreur $livreur): void
    {
        DB::transaction(function () use ($livraison, $livreur) {
            $l = $this->verrouiller($livraison, ['planifiee']);
            $this->verifierProprietaire($l, $livreur);

            if (! $l->chargee_le) {
                throw ValidationException::withMessages([
                    'statut' => "Le chargement de {$l->numero} n'est pas encore validé par le gestionnaire.",
                ]);
            }

            $this->verifierRessourcesLibres($l);

            $l->update(['statut' => 'en_cours', 'demarree_le' => now()]);
            Journal::log('livraison_en_cours', 'livraison', $l->id, "{$l->numero} (livreur)");
        });
    }

    public function terminerParLivreur(Livraison $livraison, Livreur $livreur, array $data): void
    {
        DB::transaction(function () use ($livraison, $livreur, $data) {
            $l = $this->verrouiller($livraison, ['en_cours']);
            $this->verifierProprietaire($l, $livreur);

            $this->enregistrerResultat($l, $data['lignes'], $data['observation'] ?? null, [
                'receptionnaire' => $data['receptionnaire'],
            ], $livreur);
        });
    }

    public function signalerEchec(Livraison $livraison, Livreur $livreur, string $motif, ?string $observation = null): void
    {
        DB::transaction(function () use ($livraison, $livreur, $motif, $observation) {
            $l = $this->verrouiller($livraison, ['en_cours']);
            $this->verifierProprietaire($l, $livreur);

            $lignes = $l->lignes()->get()->map(fn ($x) => [
                'id' => $x->id, 'qte_livree' => 0, 'motif_ecart' => $motif,
            ])->all();

            $this->enregistrerResultat($l, $lignes, $observation ?? $motif, [], $livreur);
        });
    }

    public function reporter(Livraison $livraison, Livreur $livreur, string $motif): void
    {
        DB::transaction(function () use ($livraison, $livreur, $motif) {
            $l = $this->verrouiller($livraison, ['planifiee', 'en_cours']);
            $this->verifierProprietaire($l, $livreur);

            if (! $l->chargee_le) {
                throw ValidationException::withMessages(['statut' => "{$l->numero} n'est pas encore chargée : rien à reporter."]);
            }

            $l->update(['statut' => 'reportee', 'terminee_le' => now(), 'observation' => "Reportée : {$motif}"]);

            Journal::log('livraison_reportee', 'livraison', $l->id, "{$l->numero} : {$motif}");
            $this->notifierGestionnaires($l, 'reportee', $livreur);
        });
    }

        /**
     * Enregistre les quantités livrées, met à jour la commande ou la demande et calcule le statut.
     * À appeler dans une transaction, sur une livraison verrouillée.
     */
    private function enregistrerResultat(Livraison $l, array $lignesSaisies, ?string $observation, array $extra = [], ?Livreur $livreur = null): void
    {
        $saisies = collect($lignesSaisies)->keyBy(fn ($x) => (int) $x['id']);
        $lignes = $l->lignes()->with('article:id,reference,nom')->get();

        if ($saisies->count() !== $lignes->count() || $lignes->contains(fn ($x) => ! $saisies->has($x->id))) {
            throw ValidationException::withMessages(['statut' => 'Toutes les lignes de la livraison doivent être renseignées.']);
        }

        $source = $l->commande_id
            ? CommandeClient::whereKey($l->commande_id)->lockForUpdate()->firstOrFail()
            : DemandeChantier::whereKey($l->demande_id)->lockForUpdate()->firstOrFail();

        if ($source->statut === 'annulee') {
            throw ValidationException::withMessages(['statut' => "La commande {$source->numero} est annulée."]);
        }

        // Chargement déjà validé : le stock est sorti, il ne bouge plus à la livraison
        $dejaCharge = $l->chargee_le !== null;
        $totalPrevu = 0;
        $totalLivre = 0;

        foreach ($lignes as $ligne) {
            $saisie = $saisies[$ligne->id];
            $livre = (int) $saisie['qte_livree'];
            $motif = trim((string) ($saisie['motif_ecart'] ?? ''));
            $ref = $ligne->article->reference;

            if ($livre > $ligne->qte_prevue) {
                throw ValidationException::withMessages(['statut' => "{$ref} : impossible de livrer plus que le prévu ({$ligne->qte_prevue})."]);
            }

            if ($livre < $ligne->qte_prevue && $motif === '') {
                throw ValidationException::withMessages(['statut' => "{$ref} : un motif est obligatoire pour l'écart de livraison."]);
            }

            $ligne->update(['qte_livree' => $livre, 'motif_ecart' => $motif ?: null]);
            $totalPrevu += $ligne->qte_prevue;
            $totalLivre += $livre;

            if ($livre === 0) {
                continue; // rien n'a été remis : ni sortie, ni crédit
            }

            if (! $dejaCharge) {
                try {
                    $this->mouvements->sortie([
                        'article_id' => $ligne->article_id,
                        'entrepot_id' => $ligne->entrepot_id,
                        'quantite' => $livre,
                        'motif' => "Livraison {$l->numero}",
                    ], 'livraison', $l->id);
                } catch (ValidationException $e) {
                    $message = collect($e->errors())->flatten()->first();

                    throw ValidationException::withMessages(['statut' => "{$ref} : {$message}"]);
                }
            }

            $this->crediterSource($l, $ligne->article_id, $livre);
        }

        $statut = $totalLivre === 0 ? 'echouee' : ($totalLivre >= $totalPrevu ? 'livree' : 'partiellement_livree');

        $l->update([
            'statut' => $statut,
            'date_effective' => now()->toDateString(),
            'terminee_le' => now(),
            'observation' => $observation ?? $l->observation,
            ...$extra,
        ]);

        $l->commande_id
            ? $this->commandes->recalculerStatut(CommandeClient::findOrFail($l->commande_id))
            : $this->demandes->recalculerStatut(DemandeChantier::findOrFail($l->demande_id));

        Journal::log("livraison_{$statut}", 'livraison', $l->id, "{$l->numero} : {$totalLivre}/{$totalPrevu} livré(s)");

        if ($livreur) {
            $this->notifierGestionnaires($l, $statut, $livreur);
        }
    }

    /** La livraison a pu être réaffectée entre-temps : seul le livreur actuellement affecté peut agir. */
    private function verifierProprietaire(Livraison $l, Livreur $livreur): void
    {
        if ((int) $l->livreur_id !== (int) $livreur->id) {
            throw ValidationException::withMessages(['statut' => "La livraison {$l->numero} ne vous est plus affectée."]);
        }
    }

    private function notifierLivreur(Livraison $l, string $evenement): void
    {
        $l->loadMissing('livreur.user');

        $l->livreur?->user?->notify(new NotificationLivraison($l, $evenement));
    }

    private function notifierGestionnaires(Livraison $l, string $evenement, Livreur $livreur): void
    {
        User::query()
            ->where('actif', true)
            ->whereHas('role', fn ($q) => $q->whereIn('code', ['admin', 'gestionnaire']))
            ->get()
            ->each(fn (User $u) => $u->notify(new NotificationLivraison($l, $evenement, $livreur->nom)));
    }

    /** Reste à planifier par article = commandé - déjà livré - déjà planifié (livraisons non terminées). */
    public function restants(string $type, Model $source): array
    {
        $champ = $type === 'commande' ? 'quantite_livree' : 'quantite_servie';
        $cle = $type === 'commande' ? 'commande_id' : 'demande_id';

        $planifie = DB::table('lignes_livraison')
            ->join('livraisons', 'livraisons.id', '=', 'lignes_livraison.livraison_id')
            ->where("livraisons.{$cle}", $source->id)
            ->whereIn('livraisons.statut', ['planifiee', 'en_cours', 'reportee'])            ->selectRaw('lignes_livraison.article_id, SUM(lignes_livraison.qte_prevue) as total')
            ->groupBy('lignes_livraison.article_id')
            ->pluck('total', 'article_id');

        return $source->lignes->mapWithKeys(fn ($l) => [
            $l->article_id => max(0, (int) $l->quantite - (int) $l->{$champ} - (int) ($planifie[$l->article_id] ?? 0)),
        ])->all();
    }

    private function lignesRestantes(string $type, Model $source): array
    {
        $restants = $this->restants($type, $source);

        return $source->lignes
            ->filter(fn ($l) => ($restants[$l->article_id] ?? 0) > 0)
            ->map(fn ($l) => [
                'article_id' => $l->article_id,
                'article' => $l->article->nom,
                'reference' => $l->article->reference,
                'unite' => $l->article->unite->code,
                'restant' => $restants[$l->article_id],
            ])->values()->all();
    }

    private function crediterSource(Livraison $l, int $articleId, int $quantite): void
    {
        if ($l->commande_id) {
            LigneCommande::where('commande_id', $l->commande_id)->where('article_id', $articleId)
                ->increment('quantite_livree', $quantite);
        } else {
            LigneDemande::where('demande_id', $l->demande_id)->where('article_id', $articleId)
                ->increment('quantite_servie', $quantite);
        }
    }

    private function verrouillerSource(string $type, int $id): Model
    {
        if ($type === 'commande') {
            $s = CommandeClient::whereKey($id)->lockForUpdate()->firstOrFail();
            $ok = in_array($s->statut, self::STATUTS_COMMANDE, true);
        } else {
            $s = DemandeChantier::whereKey($id)->lockForUpdate()->firstOrFail();
            $ok = in_array($s->statut, self::STATUTS_DEMANDE, true);
        }

        if (! $ok) {
            throw ValidationException::withMessages([
                'statut' => "Planification impossible : {$s->numero} doit être « En préparation » (ou partiellement traitée).",
            ]);
        }

        return $s;
    }

    private function verrouiller(Livraison $livraison, array $attendus): Livraison
    {
        $l = Livraison::whereKey($livraison->id)->lockForUpdate()->firstOrFail();

        if (! in_array($l->statut, $attendus, true)) {
            $actuel = Livraison::STATUTS[$l->statut] ?? $l->statut;

            throw ValidationException::withMessages([
                'statut' => "Action impossible : la livraison {$l->numero} est « {$actuel} ».",
            ]);
        }

        return $l;
    }

    /** Tant qu'une livraison est « planifiée », on peut changer de livreur et de véhicule (panne, absence). */
public function reaffecter(Livraison $livraison, array $data): void
{
    DB::transaction(function () use ($livraison, $data) {
        $l = $this->verrouiller($livraison, ['planifiee']);

        $avant = ($l->livreur?->nom ?? '-') . ' / ' . ($l->vehicule?->immatriculation ?? '-');

        $l->update(['livreur_id' => $data['livreur_id'], 'vehicule_id' => $data['vehicule_id']]);
        $l->load('livreur', 'vehicule');

        $apres = ($l->livreur?->nom ?? '-') . ' / ' . ($l->vehicule?->immatriculation ?? '-');

        Journal::log('livraison_reaffectee', 'livraison', $l->id, "{$l->numero} : {$avant} => {$apres}");
    });
}

/** Un livreur ou un véhicule ne peut pas être sur deux livraisons « en cours » en même temps. */
private function verifierRessourcesLibres(Livraison $l): void
{
    if (! $l->livreur_id && ! $l->vehicule_id) {
        return;
    }

    $conflit = Livraison::with(['livreur:id,nom', 'vehicule:id,immatriculation'])
        ->where('statut', 'en_cours')
        ->where('id', '<>', $l->id)
        ->where(function ($q) use ($l) {
            if ($l->livreur_id) {
                $q->orWhere('livreur_id', $l->livreur_id);
            }

            if ($l->vehicule_id) {
                $q->orWhere('vehicule_id', $l->vehicule_id);
            }
        })
        ->first();

    if ($conflit) {
        $qui = $l->livreur_id && (int) $conflit->livreur_id === (int) $l->livreur_id
            ? "Le livreur {$conflit->livreur->nom}"
            : "Le véhicule {$conflit->vehicule->immatriculation}";

        throw ValidationException::withMessages([
            'statut' => "{$qui} est déjà en livraison ({$conflit->numero}). Terminez-la avant de démarrer celle-ci.",
        ]);
    }
}
}