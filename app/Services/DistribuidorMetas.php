<?php

namespace App\Services;

use App\Models\Bitacora;
use App\Models\CoordinacionZona;
use App\Models\Figura;
use App\Models\FiguraPaef;
use App\Models\Paef;
use Illuminate\Support\Facades\DB;

/** Reparte las metas estatales entre coordinaciones según cuántas figuras activas de cada rol tiene cada una. */
class DistribuidorMetas
{
    public function distribuir(Paef $paef): int
    {
        $zonas = CoordinacionZona::operativas()->pluck('id')->all();
        $conteo = Figura::withoutGlobalScopes()->join('roles_operativos as r', 'r.id', '=', 'figuras.rol_operativo_id')
            ->where('figuras.activa', true)->whereIn('figuras.coordinacion_zona_id', $zonas)
            ->groupBy('r.figura_paef_id', 'figuras.coordinacion_zona_id')
            ->get(['r.figura_paef_id as figura', 'figuras.coordinacion_zona_id as zona', DB::raw('count(*) as n')]);
        $estatal = FiguraPaef::where('clave', 'personal_ie')->value('id');
        $filas = [];

        foreach ($paef->metas()->orderBy('tema_paef_id')->orderBy('trimestre')->get()->groupBy('figura_paef_id') as $figura => $metas) {
            if ((int) $figura === $estatal) { // el personal del Instituto no pertenece a una zona
                foreach ($metas as $m) {
                    $filas[] = $this->fila($m, 0, $m->meta);
                }

                continue;
            }
            $pesos = [];
            foreach ($zonas as $z) {
                $pesos[$z] = (int) ($conteo->first(fn ($c) => (int) $c->figura === (int) $figura && (int) $c->zona === $z)?->n ?? 0);
            }
            if (array_sum($pesos) === 0) {
                $pesos = array_fill_keys($zonas, 1);
            }
            $suma = array_sum($pesos);
            $saldo = array_fill_keys($zonas, 0.0); // arrastra decimales para que el redondeo no favorezca siempre a la misma zona
            foreach ($metas as $m) {
                $cuota = $asignado = [];
                foreach ($zonas as $z) {
                    $cuota[$z] = $m->meta * $pesos[$z] / $suma + $saldo[$z];
                    $asignado[$z] = max(0, (int) floor($cuota[$z]));
                }
                while (($resto = $m->meta - array_sum($asignado)) !== 0) {
                    $dif = array_map(fn ($z) => $cuota[$z] - $asignado[$z], array_combine($zonas, $zonas));
                    if ($resto > 0) {
                        $asignado[array_search(max($dif), $dif, true)]++;
                    } else {
                        $dif = array_filter($dif, fn ($z) => $asignado[$z] > 0, ARRAY_FILTER_USE_KEY);
                        $asignado[array_search(min($dif), $dif, true)]--;
                    }
                }
                foreach ($zonas as $z) {
                    $saldo[$z] = $cuota[$z] - $asignado[$z];
                    if ($asignado[$z] > 0) {
                        $filas[] = $this->fila($m, $z, $asignado[$z]);
                    }
                }
            }
        }

        DB::transaction(function () use ($paef, $filas): void {
            $paef->metasZona()->delete();
            foreach (array_chunk($filas, 100) as $bloque) {
                DB::table('metas_zona')->insert($bloque);
            }
        });
        Bitacora::registrar('edito', "Repartió entre las zonas las metas del PAEF {$paef->ejercicio}", $paef, ['metas_zona' => count($filas)]);

        return count($filas);
    }

    private function fila($meta, int $zona, int $valor): array
    {
        return ['paef_id' => $meta->paef_id, 'coordinacion_zona_id' => $zona, 'tema_paef_id' => $meta->tema_paef_id, 'figura_paef_id' => $meta->figura_paef_id,
            'trimestre' => $meta->trimestre, 'meta' => $valor, 'created_at' => now(), 'updated_at' => now()];
    }
}
