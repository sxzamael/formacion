<?php

namespace App\Services;

use App\Enums\RolUsuario;
use App\Models\CoordinacionZona;
use App\Models\Figura;
use App\Models\FiguraPaef;
use App\Models\Paef;
use App\Models\RafEvento;
use App\Models\TemaPaef;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Todas las cifras de avance salen de aquí, para que tablero, comparativo y reportes digan lo mismo. */
class Avance
{
    /** Zona que organizó el evento: es como se presenta el balance mensual, con columna de oficinas estatales. */
    public const ORGANIZA = 'organiza';

    /** Zona a la que pertenece la figura, sin importar quién la formó. */
    public const FIGURA = 'figura';

    /** Participaciones acreditadas: vigente + evento cerrado + aprobado. */
    private function base(int $ejercicio, ?int $zona, array $trimestres, string $criterio = self::ORGANIZA): Builder
    {
        return DB::table('raf_registros as r')->join('raf_eventos as e', 'e.id', '=', 'r.raf_evento_id')
            ->where('e.ejercicio', $ejercicio)->where('r.vigente', true)->where('r.status', 2)->where('r.aprobado', 1)->where('r.rfc_participante', '<>', '')
            ->when($zona !== null, fn ($q) => $q->where($criterio === self::FIGURA ? 'r.icvecz_participante' : 'r.icvecz', $zona))
            ->when($trimestres, fn ($q) => $q->whereIn('e.trimestre', $trimestres));
    }

    /** @return array<int, array<int, int>> [tema][figura] => participaciones */
    public function participaciones(int $ejercicio, ?int $zona = null, array $trimestres = [], string $criterio = self::ORGANIZA): array
    {
        $salida = [];
        foreach ($this->base($ejercicio, $zona, $trimestres, $criterio)->whereNotNull('e.tema_paef_id')->whereNotNull('r.figura_paef_id')
            ->groupBy('e.tema_paef_id', 'r.figura_paef_id')
            ->get(['e.tema_paef_id as tema', 'r.figura_paef_id as figura', DB::raw('count(*) as n')]) as $f) {
            $salida[$f->tema][$f->figura] = (int) $f->n;
        }

        return $salida;
    }

    /** @return array<int, array<int, int>> [tema][figura] => meta. Con zona, usa las metas distribuidas. */
    public function metas(Paef $paef, ?int $zona = null, array $trimestres = []): array
    {
        $salida = [];
        $q = DB::table($zona === null ? 'paef_metas' : 'metas_zona')->where('paef_id', $paef->id)
            ->when($zona !== null, fn ($q) => $q->where('coordinacion_zona_id', $zona))
            // las metas anuales sin calendarizar (trimestre 0) solo entran al ver el año completo
            ->when($trimestres && count($trimestres) < 4, fn ($q) => $q->whereIn('trimestre', $trimestres));
        foreach ($q->groupBy('tema_paef_id', 'figura_paef_id')->get(['tema_paef_id as tema', 'figura_paef_id as figura', DB::raw('sum(meta) as n')]) as $f) {
            $salida[$f->tema][$f->figura] = (int) $f->n;
        }

        return $salida;
    }

    /**
     * Matriz del comparativo.
     *
     * @return array{temas: Collection, figuras: Collection, celdas: array, totales: array}
     */
    public function comparativo(Paef $paef, ?int $zona = null, array $trimestres = [], ?string $apartado = null, string $criterio = self::ORGANIZA): array
    {
        $metas = $this->metas($paef, $zona, $trimestres);
        $reales = $this->participaciones($paef->ejercicio, $zona, $trimestres, $criterio);
        $temas = TemaPaef::when($apartado, fn ($q) => $q->where('apartado', $apartado))->orderBy('orden')->get()
            ->filter(fn ($t) => $t->con_meta && (isset($metas[$t->id]) || isset($reales[$t->id])))->values();
        $figuras = FiguraPaef::orderBy('orden')->get();
        $celdas = [];
        $tot = ['meta' => 0, 'real' => 0, 'topado' => 0, 'metas_celda' => 0, 'cumplidas' => 0];
        foreach ($temas as $t) {
            foreach ($figuras as $f) {
                $m = $metas[$t->id][$f->id] ?? 0;
                $r = $reales[$t->id][$f->id] ?? 0;
                $celdas[$t->id][$f->id] = ['meta' => $m, 'real' => $r, 'falta' => max(0, $m - $r)];
                $tot['meta'] += $m;
                $tot['real'] += $r;
                $tot['topado'] += min($m, $r);
                if ($m > 0) {
                    $tot['metas_celda']++;
                    $tot['cumplidas'] += $r >= $m ? 1 : 0;
                }
            }
        }

        return ['temas' => $temas, 'figuras' => $figuras, 'celdas' => $celdas, 'totales' => $tot];
    }

    public static function porcentaje(int|float $parte, int|float|null $total): ?float
    {
        return $total ? round($parte / $total * 100, 1) : null;
    }

    /** Indicadores de la sección 7 de los criterios de integración del PAEF. */
    public function indicadores(Paef $paef, ?int $zona = null, array $trimestres = []): array
    {
        $asesoria = FiguraPaef::where('es_asesoria', true)->pluck('id');
        $padron = Figura::withoutGlobalScopes()->where('activa', true)->when($zona !== null, fn ($q) => $q->where('coordinacion_zona_id', $zona))
            ->whereHas('rolOperativo', fn ($q) => $q->whereIn('figura_paef_id', $asesoria))->pluck('rfc');
        // Personas (RFC sin repetir) con al menos un curso o taller; reuniones y visitas no cuentan como formación
        $formadas = $this->base($paef->ejercicio, $zona, $trimestres, self::FIGURA)->join('temas_paef as t', 't.id', '=', 'e.tema_paef_id')
            ->where('t.accion', 'curso')->distinct()->pluck('r.rfc_participante')->flip();
        $distancia = $this->base($paef->ejercicio, $zona, $trimestres, self::FIGURA)->join('temas_paef as t', 't.id', '=', 'e.tema_paef_id')
            ->where('t.accion', 'curso')->whereIn('r.figura_paef_id', $asesoria)->where('r.modalidad', '<>', 'Presencial')
            ->distinct()->count('r.rfc_participante');
        $c = $this->comparativo($paef, $zona, $trimestres)['totales'];
        $activas = Figura::withoutGlobalScopes()->where('activa', true)->when($zona !== null, fn ($q) => $q->where('coordinacion_zona_id', $zona))->pluck('rfc');

        return [
            'asesoria_total' => $padron->count(),
            'asesoria_formada' => $n = $padron->filter(fn ($rfc) => $formadas->has($rfc))->count(),
            'asesoria_pct' => self::porcentaje($n, $padron->count()),
            'distancia' => $distancia,
            'distancia_meta' => $paef->meta_distancia_asesoria,
            'distancia_pct' => $zona === null ? self::porcentaje($distancia, $paef->meta_distancia_asesoria) : null,
            'activas' => $activas->count(),
            'sin_formacion' => $activas->reject(fn ($rfc) => $formadas->has($rfc))->count(),
            'meta' => $c['meta'], 'real' => $c['real'],
            'paef_pct' => self::porcentaje($c['real'], $c['meta']),
            'efectivo_pct' => self::porcentaje($c['topado'], $c['meta']),
            'metas_celda' => $c['metas_celda'], 'cumplidas' => $c['cumplidas'],
        ];
    }

    /** @return list<array{zona: CoordinacionZona, ind: array}> */
    public function porZona(Paef $paef, array $trimestres = [], ?int $solo = null): array
    {
        return CoordinacionZona::operativas()->when($solo !== null, fn ($c) => $c->where('id', $solo))
            ->map(fn ($z) => ['zona' => $z, 'ind' => $this->indicadores($paef, $z->id, $trimestres)])->values()->all();
    }

    /** @return array{meta: list<int>, real: list<int>} por trimestre */
    public function porTrimestre(Paef $paef, ?int $zona = null): array
    {
        $salida = ['meta' => [], 'real' => []];
        foreach ([1, 2, 3, 4] as $t) {
            $c = $this->comparativo($paef, $zona, [$t])['totales'];
            $salida['meta'][] = $c['meta'];
            $salida['real'][] = $c['real'];
        }

        return $salida;
    }

    /**
     * Criterio 5: quien apoya la formación debe tener en el RAF al menos un evento impartido cada mes.
     *
     * @return Collection<int, array{nombre: string, zona: ?string, meses: array<int,int>, total: int, usuario: ?User}>
     */
    public function formadores(int $ejercicio, ?int $zona = null): Collection
    {
        $eventos = RafEvento::where('ejercicio', $ejercicio)->where('status', 2)->whereNotNull('rfc_formador')->get(['rfc_formador', 'nombre_formador', 'mes']);
        $padron = Figura::withoutGlobalScopes()->with('zona', 'rolOperativo.figuraPaef')->where(fn ($q) => $q->whereIn('rfc', $eventos->pluck('rfc_formador')->unique())
            ->orWhereHas('rolOperativo.figuraPaef', fn ($f) => $f->whereIn('clave', ['formacion_hh', 'formacion_bil'])))->get()->keyBy('rfc');
        $usuarios = User::whereHas('roles', fn ($q) => $q->where('name', RolUsuario::Formador->value))->with('figura')->get()->keyBy(fn ($u) => $u->figura?->rfc);

        return $padron->keys()->merge($eventos->pluck('rfc_formador'))->unique()->map(function (string $rfc) use ($eventos, $padron, $usuarios): array {
            $suyos = $eventos->where('rfc_formador', $rfc);
            $f = $padron->get($rfc);

            return [
                'rfc' => $rfc, 'nombre' => $f?->nombre_completo ?? $suyos->first()?->nombre_formador ?? $rfc, 'zona_id' => $f?->coordinacion_zona_id,
                'zona' => $f?->zona?->nombre, 'es_formador' => in_array($f?->rolOperativo?->figuraPaef?->clave, ['formacion_hh', 'formacion_bil'], true),
                'meses' => $suyos->countBy('mes')->all(), 'total' => $suyos->count(), 'usuario' => $usuarios->get($rfc),
            ];
        })->when($zona !== null, fn ($c) => $c->where('zona_id', $zona))
            ->sortBy([['zona_id', 'asc'], ['nombre', 'asc']])->values();
    }

    /**
     * Balance del trimestre por tema y zona: meta, logro del mes y acumulado.
     *
     * @return array{temas: Collection, zonas: array<int, string>, celdas: array, totales: array}
     */
    public function balance(Paef $paef, int $mes, string $criterio = self::ORGANIZA): array
    {
        $trimestre = (int) ceil($mes / 3);
        $zonas = CoordinacionZona::where('id', '>', 0)->orderBy('id')->pluck('nombre', 'id')->all() + CoordinacionZona::where('id', 0)->pluck('nombre', 'id')->all();
        $col = $criterio === self::FIGURA ? 'r.icvecz_participante' : 'r.icvecz';
        $logros = $this->base($paef->ejercicio, null, [$trimestre])->where('e.mes', '<=', $mes)->whereNotNull('e.tema_paef_id')
            ->groupBy('e.tema_paef_id', $col, 'e.mes')->get(['e.tema_paef_id as tema', $col.' as zona', 'e.mes', DB::raw('count(*) as n')]);
        $metas = DB::table('metas_zona')->where('paef_id', $paef->id)->where('trimestre', $trimestre)->groupBy('tema_paef_id', 'coordinacion_zona_id')
            ->get(['tema_paef_id as tema', 'coordinacion_zona_id as zona', DB::raw('sum(meta) as n')]);
        $estatal = DB::table('paef_metas')->where('paef_id', $paef->id)->where('trimestre', $trimestre)->groupBy('tema_paef_id')->pluck(DB::raw('sum(meta) as n'), 'tema_paef_id');
        $vacia = ['meta' => 0, 'mes' => 0, 'acum' => 0, 'falta' => 0];
        $celdas = [];
        foreach ($logros as $l) {
            $c = &$celdas[$l->tema][$l->zona ?? 0];
            $c ??= $vacia;
            $c['acum'] += (int) $l->n;
            $c['mes'] += (int) $l->mes === $mes ? (int) $l->n : 0;
            unset($c);
        }
        foreach ($metas as $m) {
            $celdas[$m->tema][$m->zona] = ['meta' => (int) $m->n] + ($celdas[$m->tema][$m->zona] ?? $vacia);
        }
        $temas = TemaPaef::where('con_meta', true)->orderBy('orden')->get()->filter(fn ($t) => isset($celdas[$t->id]) || isset($estatal[$t->id]))->values();
        $totales = [];
        foreach ($temas as $t) {
            foreach (array_keys($zonas) as $z) {
                $c = $celdas[$t->id][$z] ?? $vacia;
                $c['falta'] = max(0, $c['meta'] - $c['acum']);
                $celdas[$t->id][$z] = $c;
            }
            $suma = fn (string $k) => array_sum(array_column(array_intersect_key($celdas[$t->id], $zonas), $k));
            $meta = (int) ($estatal[$t->id] ?? 0);
            $celdas[$t->id]['total'] = ['meta' => $meta, 'mes' => $suma('mes'), 'acum' => $suma('acum'), 'falta' => max(0, $meta - $suma('acum'))];
            foreach ([...array_keys($zonas), 'total'] as $z) {
                foreach ($vacia as $k => $_) {
                    $totales[$t->apartado][$z][$k] = ($totales[$t->apartado][$z][$k] ?? 0) + $celdas[$t->id][$z][$k];
                }
            }
        }

        return ['temas' => $temas, 'zonas' => $zonas, 'celdas' => $celdas, 'totales' => $totales, 'trimestre' => $trimestre];
    }

    /** Último mes con eventos cerrados: marca hasta dónde llega la información cargada. */
    public function corte(int $ejercicio): ?RafEvento
    {
        return RafEvento::where('ejercicio', $ejercicio)->where('status', 2)->orderByDesc('fecha_fin')->first();
    }
}
