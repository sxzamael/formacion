<?php

namespace App\Services;

use App\Models\CoordinacionZona;
use App\Models\Figura;
use App\Models\FiguraPaef;
use App\Models\RolOperativo;
use App\Support\Periodo;
use Illuminate\Support\Facades\DB;

/**
 * ¿Dónde hace falta visitar? Agrupa a las figuras disponibles por microrregión, unidad operativa (plaza comunitaria),
 * círculo de estudio o coordinación de zona, y cuenta cuántas ya recibieron visita en el periodo y cuántas faltan.
 *
 * Una figura cuenta como visitada si el RAF reporta una visita acreditada (evento del tema de visitas)
 * o si hay una visita capturada en SEFE dentro del periodo.
 */
class CoberturaVisitas
{
    public const AGRUPAR = [
        'microregion' => 'Microrregión',
        'unidad_operativa' => 'Unidad operativa / plaza comunitaria',
        'circulo_estudio' => 'Círculo de estudio',
        'coordinacion_zona_id' => 'Coordinación de zona',
    ];

    /**
     * @param  bool  $soloQuienRequiere  solo roles cuyo renglón del PAEF pide visita
     * @return list<array{grupo: string, sin_dato: bool, zona: string|null, figuras: int, visitadas: int, pendientes: int, cobertura: int, ultima: string|null, por_visitar: list<array{id: int, nombre: string, rol: string, circulo: string|null}>}>
     */
    public function porGrupo(int $ejercicio, ?int $zona, string $agrupar, ?string $periodo = null, bool $soloQuienRequiere = true): array
    {
        $agrupar = isset(self::AGRUPAR[$agrupar]) ? $agrupar : 'microregion';
        $trimestres = Periodo::trimestres($periodo);
        $figuras = Figura::query()->disponibles()->with('zona', 'rolOperativo.figuraPaef')
            ->when($zona !== null, fn ($q) => $q->where('coordinacion_zona_id', $zona))
            ->when($soloQuienRequiere, fn ($q) => $q->whereHas('rolOperativo.figuraPaef', fn ($f) => $f->where('requiere_visita', true)))
            ->orderBy('nombre_completo')->get();

        $ultimas = $this->ultimasVisitas($ejercicio, $trimestres, $figuras->pluck('rfc')->all(), $figuras->pluck('id')->all());

        /** @var array<string, array{grupo: string, sin_dato: bool, zonas: array<string, true>, figuras: int, visitadas: int, ultima: string|null, por_visitar: list<array{id: int, nombre: string, rol: string, circulo: string|null}>}> $grupos */
        $grupos = [];
        foreach ($figuras as $f) {
            $zonaNombre = $f->zona instanceof CoordinacionZona ? $f->zona->nombre : '';
            $valor = $agrupar === 'coordinacion_zona_id' ? $zonaNombre : (string) $f->{$agrupar};
            $llave = trim($valor);
            $g = $grupos[$llave] ?? ['grupo' => $llave === '' ? 'Sin dato en el padrón' : $llave, 'sin_dato' => $llave === '', 'zonas' => [], 'figuras' => 0, 'visitadas' => 0, 'ultima' => null, 'por_visitar' => []];
            $g['figuras']++;
            if ($zonaNombre !== '') {
                $g['zonas'][$zonaNombre] = true;
            }
            $fechas = array_filter([$ultimas['rfc'][$f->rfc] ?? null, $ultimas['id'][$f->id] ?? null]);
            if ($fechas !== []) {
                $g['visitadas']++;
                $g['ultima'] = max([$g['ultima'] ?? '', ...$fechas]);
            } else {
                $rol = $f->rolOperativo;
                $paef = $rol instanceof RolOperativo ? $rol->figuraPaef : null;
                $g['por_visitar'][] = ['id' => $f->id, 'nombre' => (string) $f->nombre_completo, 'rol' => $paef instanceof FiguraPaef ? $paef->abreviatura() : ($rol instanceof RolOperativo ? $rol->nombre : 'Sin rol'),
                    'circulo' => $f->circulo_estudio];
            }
            $grupos[$llave] = $g;
        }

        $salida = array_map(fn (array $g): array => [
            'grupo' => $g['grupo'], 'sin_dato' => $g['sin_dato'], 'zona' => $g['zonas'] === [] ? null : implode(', ', array_keys($g['zonas'])),
            'figuras' => $g['figuras'], 'visitadas' => $g['visitadas'], 'pendientes' => $g['figuras'] - $g['visitadas'],
            'cobertura' => (int) round($g['visitadas'] * 100 / max(1, $g['figuras'])), 'ultima' => $g['ultima'], 'por_visitar' => $g['por_visitar'],
        ], array_values($grupos));
        // Primero donde faltan más visitas; lo que no tiene dato en el padrón, al final
        usort($salida, fn (array $a, array $b) => [$a['sin_dato'], $b['pendientes'], $a['grupo']] <=> [$b['sin_dato'], $a['pendientes'], $b['grupo']]);

        return $salida;
    }

    /**
     * Última visita del periodo por RFC (RAF) y por figura (SEFE).
     *
     * @param  list<int>  $trimestres  vacío = todo el año
     * @param  array<int, string>  $rfcs
     * @param  array<int, int>  $ids
     * @return array{rfc: array<string, string>, id: array<int, string>}
     */
    private function ultimasVisitas(int $ejercicio, array $trimestres, array $rfcs, array $ids): array
    {
        $trimestres = $trimestres ?: [1, 2, 3, 4];
        // Los trimestres del periodo son consecutivos: van del primer día del primero al último día del último
        $rango = [sprintf('%d-%02d-01', $ejercicio, min($trimestres) * 3 - 2), date('Y-m-t', (int) strtotime(sprintf('%d-%02d-01', $ejercicio, max($trimestres) * 3)))];
        $raf = [];
        foreach (array_chunk($rfcs, 1000) as $bloque) {
            $raf += DB::table('raf_registros as r')->join('raf_eventos as e', 'e.id', '=', 'r.raf_evento_id')->join('temas_paef as t', 't.id', '=', 'e.tema_paef_id')
                ->where('t.accion', 'visita')->where('e.ejercicio', $ejercicio)->whereIn('e.trimestre', $trimestres)
                ->where('r.vigente', true)->where('r.status', 2)->where('r.aprobado', 1)->whereIn('r.rfc_participante', $bloque)
                ->groupBy('r.rfc_participante')->selectRaw('r.rfc_participante as rfc, max(e.fecha_fin) as ultima')->pluck('ultima', 'rfc')->map(fn ($f) => substr((string) $f, 0, 10))->all();
        }
        $sefe = [];
        foreach (array_chunk($ids, 1000) as $bloque) {
            $sefe += DB::table('seguimientos')->where('tipo', 'visita')->whereBetween('fecha', $rango)->whereIn('figura_id', $bloque)
                ->groupBy('figura_id')->selectRaw('figura_id, max(fecha) as ultima')->pluck('ultima', 'figura_id')->map(fn ($f) => substr((string) $f, 0, 10))->all();
        }

        return ['rfc' => $raf, 'id' => $sefe];
    }
}
