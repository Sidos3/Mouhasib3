<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Prépare les données des graphiques des tableaux de bord. */
class Graphique
{
    /**
     * Garde les 4 plus grandes parts et regroupe le reste dans « Autres ».
     *
     * @param  iterable<string, int>  $valeurs  libellé => valeur
     */
    public static function parts(iterable $valeurs): array
    {
        $valeurs = collect($valeurs)->filter(fn ($v) => $v > 0)->sortDesc();
        $parts = $valeurs->take(4)->map(fn ($v, $nom) => ['label' => (string) $nom, 'valeur' => $v])->values();
        if ($reste = $valeurs->slice(4)->sum()) {
            $parts->push(['label' => __('Autres'), 'valeur' => $reste, 'couleur' => 'autres']);
        }

        return $parts->all();
    }

    /** Les 12 derniers mois (au plus) de la période, sous la forme « AAAA-MM » => date. */
    public static function mois(string $du, string $au): Collection
    {
        $fin = Carbon::parse($au)->startOfMonth();
        $debut = Carbon::parse($du)->startOfMonth()->max($fin->copy()->subMonths(11));

        return collect(range(0, 11))
            ->map(fn ($i) => $debut->copy()->addMonths($i))
            ->filter(fn ($m) => $m <= $fin)
            ->keyBy(fn ($m) => $m->format('Y-m'));
    }

    /** Plafond « rond » de l'axe : 1, 2 ou 5 fois une puissance de 10, divisible en deux. */
    public static function plafond(int|float $max): int
    {
        if ($max <= 2) {
            return 2;
        }
        $base = 10 ** floor(log10($max));
        foreach ([1, 2, 4, 6, 8, 10] as $pas) {
            if ($max <= $pas * $base) {
                return (int) max(2, $pas * $base);
            }
        }

        return (int) (10 * $base);
    }

    /** Nombre court pour le centre d'un cercle ou un axe. */
    public static function court(int|float $n): string
    {
        return abs($n) >= 1000000
            ? number_format($n / 1000000, 1, ',', ' ').' M'
            : number_format($n, 0, ',', ' ');
    }
}
