<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Rédige l'analyse d'approvisionnement en langage naturel.
 * Les chiffres viennent uniquement du moteur de calcul : l'IA les reformule, elle n'en invente aucun.
 * Sans clé API (ou en cas de panne), un texte automatique prend le relais : la fonctionnalité ne tombe jamais.
 */
class AnalyseIAService
{
    private const CONSIGNE = <<<'TXT'
Tu es l'assistant d'approvisionnement de BatiStock, une entreprise de négoce de matériaux de construction à Dakar.
On te donne une analyse chiffrée de la consommation et des stocks (JSON). Rédige un court avis pour le gestionnaire de stock.

Règles strictes :
- Écris en français, en 6 à 9 lignes de texte simple. Pas de Markdown, pas de titre, pas de gras.
- Utilise UNIQUEMENT les chiffres fournis. N'invente aucun prix, délai, fournisseur ni date.
- Commence par une phrase sur la situation générale.
- Cite ensuite au maximum 4 articles prioritaires, avec leur raison chiffrée (jours de couverture, date de rupture, quantité à commander).
- Si la confiance d'un article est « faible », dis-le simplement (peu d'historique).
- Termine par un conseil d'action concret et court.
TXT;

    /** @return array{texte: string, source: string, modele: ?string, genere_le: string} */
    public function generer(array $analyse): array
    {
        $donnees = $this->preparer($analyse);
        $cle = config('services.anthropic.key');

        if (filled($cle)) {
            try {
                $texte = Cache::remember('reco_ia_' . md5(json_encode($donnees)), now()->addMinutes(30), fn () => $this->appeler($donnees));

                return [
                    'texte' => $texte,
                    'source' => 'ia',
                    'modele' => config('services.anthropic.model'),
                    'genere_le' => now()->toIso8601String(),
                ];
            } catch (Throwable $e) {
                Log::warning('Analyse IA indisponible : ' . $e->getMessage());
            }
        }

        return [
            'texte' => $this->texteAutomatique($analyse),
            'source' => 'auto',
            'modele' => null,
            'genere_le' => now()->toIso8601String(),
        ];
    }

    private function preparer(array $analyse): array
    {
        return [
            'date' => now()->format('d/m/Y'),
            'parametres' => $analyse['parametres'],
            'resume' => $analyse['resume'],
            'articles_prioritaires' => collect($analyse['lignes'])
                ->whereIn('urgence', ['critique', 'haute', 'moyenne'])
                ->take(10)
                ->map(fn ($l) => [
                    'article' => $l['nom'],
                    'reference' => $l['reference'],
                    'urgence' => $l['urgence_label'],
                    'stock_disponible' => $l['disponible'],
                    'deja_reserve' => $l['engage'],
                    'consommation_par_jour' => $l['conso_jour'],
                    'tendance_14j_pct' => $l['tendance_pct'],
                    'jours_de_couverture' => $l['couverture_jours'],
                    'rupture_estimee' => $l['rupture_estimee_label'] ?? null,
                    'quantite_recommandee' => $l['quantite_recommandee'],
                    'unite' => $l['unite'],
                    'dernier_fournisseur' => $l['fournisseur'],
                    'confiance' => $l['confiance'],
                ])->values()->all(),
        ];
    }

    private function appeler(array $donnees): string
    {
        $reponse = Http::withHeaders([
            'x-api-key' => config('services.anthropic.key'),
            'anthropic-version' => '2023-06-01',
        ])->acceptJson()->timeout(30)->post(config('services.anthropic.url'), [
            'model' => config('services.anthropic.model'),
            'max_tokens' => 700,
            'system' => self::CONSIGNE,
            'messages' => [[
                'role' => 'user',
                'content' => "Analyse chiffrée :\n" . json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            ]],
        ])->throw();

        $texte = trim(collect($reponse->json('content', []))->where('type', 'text')->pluck('text')->implode("\n"));

        if ($texte === '') {
            throw new RuntimeException('Réponse vide.');
        }

        return $texte;
    }

    private function texteAutomatique(array $analyse): string
    {
        $r = $analyse['resume'];
        $p = $analyse['parametres'];

        if ($r['critiques'] + $r['a_commander'] + $r['a_surveiller'] === 0) {
            return "Aucun risque de rupture détecté sur les {$r['articles_analyses']} articles analysés : tous les stocks couvrent plus de "
                . ($p['delai_appro_jours'] + intdiv($p['horizon_jours'], 2)) . ' jours de consommation.';
        }

        $lignes = [
            "Sur {$r['articles_analyses']} articles analysés, {$r['critiques']} sont critiques, {$r['a_commander']} sont à commander et {$r['a_surveiller']} sont à surveiller.",
        ];

        foreach (collect($analyse['lignes'])->whereIn('urgence', ['critique', 'haute'])->take(4) as $l) {
            $lignes[] = "- {$l['nom']} : {$l['raison']}";
        }

        $lignes[] = "Quantité totale recommandée : {$r['quantite_totale']} unités. Passez les commandes fournisseurs en commençant par les articles critiques (délai estimé : {$p['delai_appro_jours']} jours).";

        return implode("\n", $lignes);
    }
}