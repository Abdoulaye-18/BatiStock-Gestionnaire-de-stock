<?php

namespace App\Notifications;

use App\Models\Livraison;
use Illuminate\Notifications\Notification;

class NotificationLivraison extends Notification
{
    /**
     * $evenement : affectee | chargee | reprogrammee (livreur)
     *              livree | partiellement_livree | echouee | reportee (gestionnaires)
     */
    public function __construct(
        private Livraison $livraison,
        private string $evenement,
        private ?string $livreurNom = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $l = $this->livraison;
        $date = $l->date_prevue->format('d/m/Y');
        $qui = $this->livreurNom ?? 'Le livreur';

        [$titre, $message] = match ($this->evenement) {
            'affectee' => ['Nouvelle livraison', "La livraison {$l->numero} vous est affectée pour le {$date}."],
            'chargee' => ['Chargement prêt', "Le chargement de {$l->numero} est validé. Vous pouvez démarrer."],
            'reprogrammee' => ['Livraison reprogrammée', "La livraison {$l->numero} est reprogrammée au {$date}."],
            'livree' => ['Livraison terminée', "{$qui} a livré {$l->numero} en totalité."],
            'partiellement_livree' => ['Livraison partielle', "{$qui} a livré {$l->numero} partiellement. Enregistrez le retour en stock du reste."],
            'echouee' => ['Livraison échouée', "{$l->numero} n'a pas pu être livrée. Enregistrez le retour en stock."],
            'reportee' => ['Livraison reportée', "{$qui} a reporté {$l->numero}. Reprogrammez-la ou enregistrez le retour."],
        };

        return [
            'evenement' => $this->evenement,
            'titre' => $titre,
            'message' => $message,
            'livraison_id' => $l->id,
            'numero' => $l->numero,
            // chemin interne uniquement (pas de nom de domaine enregistré)
            'lien' => route('livraisons.index', ['q' => $l->numero], false),
        ];
    }
}