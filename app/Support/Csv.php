<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

class Csv
{
    /**
     * @param  array<string, array{label: string, type: string}>  $colonnes  type : texte | nombre | montant
     * @param  iterable<array>  $lignes
     * @param  array<int, array{label: string, type: string, valeur: mixed}>  $totaux
     */
    public static function telecharger(string $fichier, array $colonnes, iterable $lignes, array $totaux = []): StreamedResponse
    {
        return response()->streamDownload(function () use ($colonnes, $lignes, $totaux) {
            $sortie = fopen('php://output', 'w');

            // BOM UTF-8 : Excel affiche correctement les accents
            fwrite($sortie, "\xEF\xBB\xBF");

            fputcsv($sortie, array_map(fn ($c) => self::texte($c['label']), array_values($colonnes)), ';', '"', '');

            foreach ($lignes as $ligne) {
                $cellules = [];

                foreach ($colonnes as $cle => $colonne) {
                    $cellules[] = self::cellule($ligne[$cle] ?? null, $colonne['type']);
                }

                fputcsv($sortie, $cellules, ';', '"', '');
            }

            if ($totaux) {
                fwrite($sortie, "\n");
                fputcsv($sortie, ['Totaux'], ';', '"', '');

                foreach ($totaux as $total) {
                    fputcsv($sortie, [self::texte($total['label']), self::cellule($total['valeur'], $total['type'])], ';', '"', '');
                }
            }

            fclose($sortie);
        }, $fichier, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private static function cellule(mixed $valeur, string $type): string
    {
        if ($valeur === null || $valeur === '') {
            return '';
        }

        return match ($type) {
            'nombre' => (string) (int) $valeur,
            'montant' => number_format((float) $valeur, 2, ',', ''), // virgule décimale : Excel français
            default => self::texte((string) $valeur),
        };
    }

    /** Neutralise l'injection de formules Excel : un texte ne doit jamais commencer par = + - @ */
    public static function texte(string $valeur): string
    {
        return preg_match('/^[=+\-@\t\r]/', $valeur) ? "'" . $valeur : $valeur;
    }
}