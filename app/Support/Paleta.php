<?php

namespace App\Support;

use Filament\Support\Colors\Color;

/**
 * Tonos 50–950 a partir de un color, para Filament.
 * Color::hex() fija la saturación de cada tono, lo que vuelve chillón un verde olivo; aquí se conserva la del color dado.
 */
class Paleta
{
    /** tono => [luminosidad OKLCH, proporción de la saturación original] */
    private const TONOS = [
        50 => [0.975, 0.15], 100 => [0.945, 0.3], 200 => [0.89, 0.5], 300 => [0.815, 0.75], 400 => [0.72, 0.9], 500 => [0.635, 1.0],
        600 => [0.56, 1.0], 700 => [0.49, 0.95], 800 => [0.42, 0.85], 900 => [0.36, 0.75], 950 => [0.26, 0.6],
    ];

    /** @return array<int, string> */
    public static function desde(string $hex): array
    {
        sscanf(Color::convertToOklch($hex), 'oklch(%f %f %f)', $luz, $croma, $tono);

        return array_map(fn (array $t): string => sprintf('oklch(%.3f %.4f %.2f)', $t[0], (float) $croma * $t[1], (float) $tono), self::TONOS);
    }
}
