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
    /**
     * Participaciones acreditadas: vigente + evento cerrado + aprobado.
     * La zona es siempre la de la figura formada, no la que organizó el evento: así se reparten las metas.
     */
    private function base(int $ejercicio, ?int $zona, array $trimestres): Builder
    {
        return DB::table('raf_registros as r')->join('raf_eventos as e', 'e.id', '=', 'r.raf_evento_id')
            ->where('e.ejercicio', $ejercicio)->where('r.vigente', true)->where('r.status', 2)->where('r.aprobado', 1)->where('r.rfc_participante', '<>', '')
            ->when($zona !== null, fn ($q) => $q->where('r.icvecz_participante', $zona))
            ->when($trimestres, fn ($q) => $q->whereIn('e.trimestre', $trimestres));
    }

    /**
     * Participaciones acreditadas de enero al mes indicado, por tema y por mes en que concluyó el evento.
     *
     * @return array<int, array<int, int>> [tema][mes] => participaciones
     */
    public function porTemaYMes(int $ejercicio, int $hastaMes, ?int $zona = null): array
    {
        $salida = [];
        foreach ($this->base($ejercicio, $zona, [])->whereNotNull('e.tema_paef_id')->whereNotNull('r.figura_paef_id')->where('e.mes', '<=', $hastaMes)
            ->groupBy('e.tema_paef_id', 'e.mes')->get(['e.tema_paef_id as tema', 'e.mes as mes', DB::raw('count(*) as n')]) as $f) {
            $salida[(int) $f->tema][(int) $f->mes] = (int) $f->n;
        }

        return $salida;
    }

    /** @return array<int, array<int, int>> [tema][figura] => participaciones */
    public function participaciones(int $ejercicio, ?int $zona = null, array $trimestres = []): array
    {
        $salida = [];
        foreach ($this->base($ejercicio, $zona, $trimestres)->whereNotNull('e.tema_paef_id')->whereNotNull('r.figura_paef_id')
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
    public function comparativo(Paef $paef, ?int $zona = null, array $trimestres = [], ?string $apartado = null): array
    {
        $metas = $this->metas($paef, $zona, $trimestres);
        $reales = $this->participaciones($paef->ejercicio, $zona, $trimestres);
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
        $formadas = $this->base($paef->ejercicio, $zona, $trimestres)->join('temas_paef as t', 't.id', '=', 'e.tema_paef_id')
            ->where('t.accion', 'curso')->distinct()->pluck('r.rfc_participante')->flip();
        $distancia = $this->base($paef->ejercicio, $zona, $trimestres)->join('temas_paef as t', 't.id', '=', 'e.tema_paef_id')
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

    /**
     * Las coordinaciones de zona y, al final, Oficinas Estatales (zona 0), donde cuenta el personal del Instituto.
     *
     * @return list<array{zona: CoordinacionZona, ind: array}>
     */
    public function porZona(Paef $paef, array $trimestres = [], ?int $solo = null): array
    {
        return CoordinacionZona::operativas()->concat(CoordinacionZona::where('id', 0)->where('activa', true)->get())
            ->when($solo !== null, fn ($c) => $c->where('id', $solo))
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
     * «baja»: su figura está inactiva en el padrón o su cuenta del sistema está desactivada.
     *
     * @return Collection<int, array{rfc: string, nombre: string, zona_id: int|null, zona: string|null, es_formador: bool, baja: bool, meses: array<int>, total: int, usuario: User|null}>
     */
    public function formadores(int $ejercicio, ?int $zona = null): Collection
    {
        $eventos = RafEvento::where('ejercicio', $ejercicio)->where('status', 2)->whereNotNull('rfc_formador')->get(['rfc_formador', 'nombre_formador', 'mes']);
        $padron = Figura::withoutGlobalScopes()->with('rolOperativo.figuraPaef')->where(fn ($q) => $q->whereIn('rfc', $eventos->pluck('rfc_formador')->unique())
            ->orWhereHas('rolOperativo.figuraPaef', fn ($f) => $f->whereIn('clave', ['formacion_hh', 'formacion_bil'])))->get()->keyBy('rfc');
        $usuarios = User::whereHas('roles', fn ($q) => $q->where('name', RolUsuario::Formador->value))->with('figura')->get()->keyBy(fn ($u) => $u->figura?->rfc);
        $zonas = CoordinacionZona::pluck('nombre', 'id')->map(fn (mixed $nombre): string => (string) $nombre);

        return $padron->keys()->merge($eventos->pluck('rfc_formador'))->unique()->map(function (string $rfc) use ($eventos, $padron, $usuarios, $zonas): array {
            $suyos = $eventos->where('rfc_formador', $rfc);
            $f = $padron->get($rfc);

            return [
                'rfc' => $rfc, 'nombre' => $f?->nombre_completo ?? $suyos->first()?->nombre_formador ?? $rfc, 'zona_id' => $f?->coordinacion_zona_id,
                'zona' => $f?->coordinacion_zona_id === null ? null : $zonas->get($f->coordinacion_zona_id), 'es_formador' => in_array($f?->rolOperativo?->figuraPaef?->clave, ['formacion_hh', 'formacion_bil'], true),
                'baja' => ($f !== null && ! $f->estaDisponible()) || $usuarios->get($rfc)?->activo === false,
                'meses' => $suyos->countBy('mes')->all(), 'total' => $suyos->count(), 'usuario' => $usuarios->get($rfc),
            ];
        })->filter(fn (array $f): bool => $zona === null || $f['zona_id'] === $zona)
            ->sortBy([['zona_id', 'asc'], ['nombre', 'asc']])->values();
    }

    /**
     * Balance del trimestre por tema y zona, con el rezago de los trimestres anteriores.
     *
     * Por renglón del PAEF y zona: la meta del trimestre se ajusta con lo que faltó (o sobró) en los
     * anteriores, y la meta del mes reparte lo pendiente entre los meses que le quedan al trimestre.
     * Cada renglón se calcula aparte: formar de más a un rol no cubre lo que le falta a otro.
     *
     * Cada celda trae: plan (meta original del trimestre), ajuste (+rezago o −adelanto), meta (plan + ajuste,
     * lo que hay que alcanzar), acum (logrado en el trimestre hasta el mes), mes (logrado en el mes),
     * falta (meta − acum) y meta_mes (lo que toca lograr en el mes).
     *
     * @return array{temas: Collection<int, TemaPaef>, zonas: array<int, string>, celdas: array<int, array<int|string, array<string, int>>>, totales: array<string, array<int|string, array<string, int>>>, trimestre: int}
     */
    public function balance(Paef $paef, int $mes): array
    {
        $trimestre = (int) ceil($mes / 3);
        $primerMes = $trimestre * 3 - 2;
        $mesesRestantes = $trimestre * 3 - $mes + 1;
        $zonas = CoordinacionZona::where('id', '>', 0)->orderBy('id')->pluck('nombre', 'id')->all() + CoordinacionZona::where('id', 0)->pluck('nombre', 'id')->all();

        // [tema][zona|'total'][renglón] => metas y logros del año hasta este trimestre
        $base = ['previa' => 0, 'plan' => 0, 'logro_previo' => 0, 'logro_antes' => 0, 'logro_mes' => 0];
        $datos = [];
        $sumar = function (int $tema, int|string $zona, int $renglon, string $campo, int $n) use (&$datos, $base): void {
            $datos[$tema][$zona][$renglon] ??= $base;
            $datos[$tema][$zona][$renglon][$campo] += $n;
        };

        // Las metas anuales sin calendarizar (trimestre 0) no entran al balance mensual
        $porZona = DB::table('metas_zona')->where('paef_id', $paef->id)->whereBetween('trimestre', [1, $trimestre])
            ->groupBy('tema_paef_id', 'coordinacion_zona_id', 'figura_paef_id', 'trimestre')
            ->get(['tema_paef_id as tema', 'coordinacion_zona_id as zona', 'figura_paef_id as renglon', 'trimestre', DB::raw('sum(meta) as n')]);
        foreach ($porZona as $m) {
            $sumar((int) $m->tema, (int) $m->zona, (int) $m->renglon, (int) $m->trimestre === $trimestre ? 'plan' : 'previa', (int) $m->n);
        }
        $estatal = DB::table('paef_metas')->where('paef_id', $paef->id)->whereBetween('trimestre', [1, $trimestre])
            ->groupBy('tema_paef_id', 'figura_paef_id', 'trimestre')
            ->get(['tema_paef_id as tema', 'figura_paef_id as renglon', 'trimestre', DB::raw('sum(meta) as n')]);
        foreach ($estatal as $m) {
            $sumar((int) $m->tema, 'total', (int) $m->renglon, (int) $m->trimestre === $trimestre ? 'plan' : 'previa', (int) $m->n);
        }

        // Solo cuenta lo que tiene renglón del PAEF, igual que en el comparativo
        $logros = $this->base($paef->ejercicio, null, [])->where('e.mes', '<=', $mes)->whereNotNull('e.tema_paef_id')->whereNotNull('r.figura_paef_id')
            ->groupBy('e.tema_paef_id', 'r.icvecz_participante', 'r.figura_paef_id', 'e.mes')
            ->get(['e.tema_paef_id as tema', 'r.icvecz_participante as zona', 'r.figura_paef_id as renglon', 'e.mes', DB::raw('count(*) as n')]);
        foreach ($logros as $l) {
            $campo = match (true) {
                (int) $l->mes < $primerMes => 'logro_previo',
                (int) $l->mes < $mes => 'logro_antes',
                default => 'logro_mes',
            };
            $zona = isset($zonas[(int) $l->zona]) ? (int) $l->zona : 0;
            $sumar((int) $l->tema, $zona, (int) $l->renglon, $campo, (int) $l->n);
            $sumar((int) $l->tema, 'total', (int) $l->renglon, $campo, (int) $l->n);
        }

        $vacia = ['plan' => 0, 'ajuste' => 0, 'meta' => 0, 'mes' => 0, 'acum' => 0, 'falta' => 0, 'meta_mes' => 0];
        $celda = function (array $renglones) use ($vacia, $mesesRestantes): array {
            $c = $vacia;
            foreach ($renglones as $r) {
                $meta = max(0, $r['previa'] + $r['plan'] - $r['logro_previo']);
                $acum = $r['logro_antes'] + $r['logro_mes'];
                $c['plan'] += $r['plan'];
                $c['meta'] += $meta;
                $c['acum'] += $acum;
                $c['mes'] += $r['logro_mes'];
                $c['falta'] += max(0, $meta - $acum);
                $c['meta_mes'] += (int) ceil(max(0, $meta - $r['logro_antes']) / $mesesRestantes);
            }
            $c['ajuste'] = $c['meta'] - $c['plan'];

            return $c;
        };

        $temas = TemaPaef::where('con_meta', true)->orderBy('orden')->get()->filter(fn (TemaPaef $t) => isset($datos[$t->id]))->values();
        $celdas = [];
        $totales = [];
        foreach ($temas as $t) {
            foreach ([...array_keys($zonas), 'total'] as $z) {
                $celdas[$t->id][$z] = $celda($datos[$t->id][$z] ?? []);
                foreach ($vacia as $k => $_) {
                    $totales[$t->apartado][$z][$k] = ($totales[$t->apartado][$z][$k] ?? 0) + $celdas[$t->id][$z][$k];
                }
            }
        }

        return ['temas' => $temas, 'zonas' => $zonas, 'celdas' => $celdas, 'totales' => $totales, 'trimestre' => $trimestre];
    }

    /** Último mes con eventos cerrados: marca hasta dónde llega la información cargada. */
    /**
     * Deja en el balance solo la zona indicada, sin las demás ni el total estatal.
     * Coordinaciones y formadores solo deben recibir la información de su propia zona.
     *
     * @param  array{temas: Collection<int, TemaPaef>, zonas: array<int, string>, celdas: array<int, array<int|string, array<string, int>>>, totales: array<string, array<int|string, array<string, int>>>, trimestre: int}  $balance
     * @return array{temas: Collection<int, TemaPaef>, zonas: array<int, string>, celdas: array<int, array<int|string, array<string, int>>>, totales: array<string, array<int|string, array<string, int>>>, trimestre: int, con_total: bool}
     */
    public static function balanceDeZona(array $balance, int $zona): array
    {
        $solo = fn (array $porZona): array => array_intersect_key($porZona, [$zona => true]);

        return ['zonas' => $solo($balance['zonas']), 'celdas' => array_map($solo, $balance['celdas']), 'totales' => array_map($solo, $balance['totales']), 'con_total' => false] + $balance;
    }

    /**
     * Participaciones por mes y meta mensual (la del trimestre repartida en sus tres meses), de enero a diciembre.
     *
     * @return array{real: list<int>, meta: list<int>}
     */
    public function porMes(Paef $paef, ?int $zona = null): array
    {
        $reales = $this->base($paef->ejercicio, $zona, [])->whereNotNull('e.tema_paef_id')->whereNotNull('r.figura_paef_id')
            ->groupBy('e.mes')->pluck(DB::raw('count(*) as n'), 'e.mes');
        $metas = [];
        foreach ([1, 2, 3, 4] as $t) {
            $total = array_sum(array_map('array_sum', $this->metas($paef, $zona, [$t])));
            // El sobrante de dividir entre tres va a los primeros meses
            foreach ([0, 1, 2] as $i) {
                $metas[] = intdiv($total, 3) + ($i < $total % 3 ? 1 : 0);
            }
        }

        return ['real' => array_map(fn (int $m): int => (int) ($reales[$m] ?? 0), range(1, 12)), 'meta' => $metas];
    }

    /**
     * Qué parte de la meta del periodo ya debería estar cubierta: los meses del periodo transcurridos hasta el corte del RAF.
     * Sirve de referencia para el semáforo: ir al 50 % en junio es ir bien; en diciembre, no.
     *
     * @param  list<int>  $trimestres
     */
    public function esperado(int $ejercicio, array $trimestres = []): float
    {
        $meses = collect($trimestres ?: [1, 2, 3, 4])->flatMap(fn (int $t) => range($t * 3 - 2, $t * 3));
        $corte = $this->corte($ejercicio)?->fecha_fin;
        if ($corte === null || $meses->isEmpty()) {
            return 0.0;
        }
        $hasta = $corte->year > $ejercicio ? 12 : ($corte->year < $ejercicio ? 0 : $corte->month);

        return round($meses->filter(fn (int $m) => $m <= $hasta)->count() / $meses->count() * 100, 1);
    }

    /** ok: va al ritmo esperado; alerta: por debajo pero a menos de una quinta parte; mal: más atrás. */
    public static function semaforo(?float $porcentaje, float $esperado): string
    {
        return match (true) {
            $porcentaje === null => 'sin',
            $porcentaje >= $esperado => 'ok',
            $porcentaje >= $esperado * 0.8 => 'alerta',
            default => 'mal',
        };
    }

    /**
     * Avance efectivo por tema: lo que sobra con un rol no cubre lo que falta con otro.
     *
     * @param  list<int>  $trimestres
     * @return list<array{tema: TemaPaef, meta: int, real: int, efectivo: int, pct: float|null}>
     */
    public function porTema(Paef $paef, ?int $zona = null, array $trimestres = []): array
    {
        $c = $this->comparativo($paef, $zona, $trimestres);
        $salida = [];
        foreach ($c['temas'] as $t) {
            $meta = $real = $efectivo = 0;
            foreach ($c['celdas'][$t->id] as $celda) {
                $meta += $celda['meta'];
                $real += $celda['real'];
                $efectivo += min($celda['meta'], $celda['real']);
            }
            if ($meta > 0) {
                $salida[] = ['tema' => $t, 'meta' => $meta, 'real' => $real, 'efectivo' => $efectivo, 'pct' => self::porcentaje($efectivo, $meta)];
            }
        }

        return $salida;
    }

    public function corte(int $ejercicio): ?RafEvento
    {
        return RafEvento::where('ejercicio', $ejercicio)->where('status', 2)->orderByDesc('fecha_fin')->first();
    }
}
