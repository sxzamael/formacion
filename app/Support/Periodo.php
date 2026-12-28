<?php

namespace App\Support;

use App\Models\Paef;
use App\Services\Avance;

/** Periodos de consulta (año, trimestres, acumulados) y nombres de los meses. */
final class Periodo
{
    public const OPCIONES = [
        'a1' => 'Enero – marzo', 'a2' => 'Acumulado a junio', 'a3' => 'Acumulado a septiembre', 'a4' => 'Año completo',
        't2' => 'Solo 2.º trimestre', 't3' => 'Solo 3.er trimestre', 't4' => 'Solo 4.º trimestre',
    ];

    public const MESES = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    /** @return list<int> */
    public static function trimestres(?string $clave): array
    {
        $n = (int) substr((string) $clave, 1);

        return match (true) {
            ! isset(self::OPCIONES[$clave]) => [1, 2, 3, 4],
            $clave[0] === 't' => [$n],
            default => range(1, $n),
        };
    }

    /** Hasta el último trimestre con información del RAF: comparar contra metas aún sin reporte engaña. */
    public static function porDefecto(?Paef $paef): string
    {
        $corte = $paef ? app(Avance::class)->corte($paef->ejercicio) : null;

        return 'a'.($corte?->trimestre ?? now()->quarter);
    }
}
