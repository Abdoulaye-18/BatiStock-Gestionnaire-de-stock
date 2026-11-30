<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalActivite extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'action', 'entite', 'entite_id', 'detail', 'ip'];

    protected $casts = ['created_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Le journal est une preuve : l'application ne le modifie ni ne le supprime jamais. */
    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Le journal d\'activité est en lecture seule.'));
        static::deleting(fn () => throw new \LogicException('Le journal d\'activité est en lecture seule.'));
    }
}