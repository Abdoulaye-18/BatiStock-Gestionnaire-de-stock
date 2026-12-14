<?php

// Paramètres du moteur de recommandation d'approvisionnement (modifiables dans le fichier .env)
return [
    // Délai estimé entre la commande au fournisseur et la réception (en jours)
    'delai_appro_jours' => (int) env('RECO_DELAI_APPRO', 7),

    // Durée de consommation que l'on veut couvrir après la réception (en jours)
    'horizon_jours' => (int) env('RECO_HORIZON', 30),

    // Marge de sécurité, en jours de consommation
    'securite_jours' => (int) env('RECO_SECURITE', 3),
];
