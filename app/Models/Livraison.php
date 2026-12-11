<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Livraison extends Model
{
    protected $table = 'livraisons';

    public const STATUTS = [
        'planifiee' => 'Planifiée',
        'en_cours' => 'En cours',
        'livree' => 'Livrée',
        'partiellement_livree' => 'Partiellement livrée',
        'echouee' => 'Échouée',
        'reportee' => 'Reportée',
    ];

    protected $fillable = [
        'numero', 'commande_id', 'demande_id', 'livreur_id', 'vehicule_id', 'adresse_destination',
        'date_prevue', 'date_effective', 'statut', 'observation',
        'chargee_le', 'chargee_par', 'demarree_le', 'terminee_le', 'retour_stock_le',
        'receptionnaire', 'preuve_photo',
    ];

    protected $casts = [
        'date_prevue' => 'date',
        'date_effective' => 'date',
        'chargee_le' => 'datetime',
        'demarree_le' => 'datetime',
        'terminee_le' => 'datetime',
        'retour_stock_le' => 'datetime',
    ];

    public function commande(): BelongsTo
    {
        return $this->belongsTo(CommandeClient::class, 'commande_id');
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(DemandeChantier::class, 'demande_id');
    }

    public function livreur(): BelongsTo
    {
        return $this->belongsTo(Livreur::class);
    }

    public function vehicule(): BelongsTo
    {
        return $this->belongsTo(Vehicule::class);
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(LigneLivraison::class, 'livraison_id');
    }

    /** Matériaux chargés dans le véhicule mais non livrés, pas encore remis en stock. */
    public function retourEnAttente(): bool
    {
        return $this->chargee_le !== null
            && $this->retour_stock_le === null
            && in_array($this->statut, ['partiellement_livree', 'echouee'], true)
            && $this->lignes->contains(fn ($x) => $x->qte_prevue > $x->qte_livree);
    }
}