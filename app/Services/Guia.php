<?php

namespace App\Services;

use App\Enums\EstatusEvento;
use App\Models\Anotacion;
use App\Models\CoordinacionZona;
use App\Models\Evento;
use App\Models\Figura;
use App\Models\FiguraPaef;
use App\Models\Paef;
use App\Models\RafEvento;
use App\Models\RolOperativo;
use App\Models\TemaPaef;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Responde a la pregunta del formador: ¿qué programo, para cuántas personas y a quién invito? */
class Guia
{
    private const ASISTENCIA_SUPUESTA = 10;

    public function __construct(private readonly Avance $avance) {}

    /**
     * @return list<array{tema: TemaPaef, por_rol: array<string, int>, meta: int, real: int, programado: int, pendiente: int, promedio: int, eventos: int, candidatos: Collection, prioritarios: int, nacional: bool, roles: string}>
     */
    public function paraZona(Paef $paef, int $zona, int $trimestre): array
    {
        $c = $this->avance->comparativo($paef, $zona, [$trimestre]);
        $figuras = Figura::withoutGlobalScopes()->with('rolOperativo:id,figura_paef_id,nombre', 'rolOperativo.figuraPaef:id,clave,nombre')->vigentes()
            ->when($zona > 0, fn ($q) => $q->where('coordinacion_zona_id', $zona))->get(['id', 'rfc', 'nombre_completo', 'rol_operativo_id', 'coordinacion_zona_id', 'formador_id']);

        // [rfc][tema] => trimestres en que participó
        $tomados = [];
        foreach (DB::table('raf_registros as r')->join('raf_eventos as e', 'e.id', '=', 'r.raf_evento_id')->where('e.ejercicio', $paef->ejercicio)
            ->where('r.vigente', true)->where('r.status', 2)->where('r.aprobado', 1)->where('r.rfc_participante', '<>', '')->whereNotNull('e.tema_paef_id')
            ->when($zona > 0, fn ($q) => $q->where('r.icvecz_participante', $zona))
            ->distinct()->get(['r.rfc_participante as rfc', 'e.tema_paef_id as tema', 'e.trimestre']) as $p) {
            $tomados[$p->rfc][$p->tema][] = (int) $p->trimestre;
        }
        $peso = ['objetivo' => 4, 'necesidad' => 3, 'interes' => 2];
        $marcas = Anotacion::where('atendida', false)->whereIn('tipo', array_keys($peso))->whereNotNull('tema_paef_id')->get(['figura_id', 'tema_paef_id', 'tipo'])->groupBy('tema_paef_id');

        $inicio = now()->setDate($paef->ejercicio, $trimestre * 3 - 2, 1)->startOfDay();
        $agenda = Evento::withoutGlobalScopes()->withCount('figuras')->where('coordinacion_zona_id', $zona)
            ->whereIn('estatus', [EstatusEvento::Programado, EstatusEvento::Realizado, EstatusEvento::Capturado])
            ->whereBetween('fecha_fin', [$inicio->format('Y-m-d'), $inicio->copy()->addMonths(3)->subDay()->format('Y-m-d 23:59:59')])->get()->groupBy('tema_paef_id');
        $promedios = RafEvento::where('raf_eventos.ejercicio', $paef->ejercicio)->where('raf_eventos.status', 2)->where('raf_eventos.coordinacion_zona_id', $zona)->whereNotNull('tema_paef_id')
            ->withCount(['registros as asistentes' => fn ($q) => $q->acreditados()])->get()->groupBy('tema_paef_id')->map(fn ($g) => (int) round($g->avg('asistentes')));

        $salida = [];
        foreach ($c['temas'] as $t) {
            $celdas = collect($c['celdas'][$t->id]);
            $falta = $celdas->sum('falta');
            if ($celdas->sum('meta') === 0) {
                continue;
            }
            $promedio = max(1, $promedios[$t->id] ?? 0 ?: ($t->accion === 'visita' ? 1 : self::ASISTENCIA_SUPUESTA));
            $programado = (int) ($agenda[$t->id] ?? collect())->sum(fn ($e) => max($e->figuras_count, $e->cupo ?? 0) ?: $promedio);
            $pendiente = max(0, $falta - $programado);
            $roles = $celdas->filter(fn ($x) => $x['falta'] > 0)->keys();
            $porFigura = ($marcas[$t->id] ?? collect())->groupBy('figura_id');
            $candidatos = $pendiente === 0 ? collect() : $figuras->whereIn('rolOperativo.figura_paef_id', $roles)
                // Cursos: quien no lo ha tomado en el año. Reuniones y visitas se repiten: quien no ha tenido en el trimestre.
                ->reject(fn ($f) => $t->accion === 'curso' ? isset($tomados[$f->rfc][$t->id]) : in_array($trimestre, $tomados[$f->rfc][$t->id] ?? [], true))
                ->map(fn ($f) => ['id' => $f->id, 'nombre' => $f->nombre_completo, 'rol' => self::rolCorto($f), 'marca' => ($m = ($porFigura[$f->id] ?? collect())->sortByDesc(fn ($a) => $peso[$a->tipo])->first()?->tipo),
                    'orden' => ($peso[$m] ?? 0) * 10 + (isset($tomados[$f->rfc]) ? 0 : 5)])
                ->sortBy([['orden', 'desc'], ['nombre', 'asc']])->values();
            $salida[] = [
                'tema' => $t, 'por_rol' => $candidatos->countBy('rol')->sortDesc()->all(), 'meta' => $celdas->sum('meta'), 'real' => $celdas->sum('real'), 'programado' => $programado, 'pendiente' => $pendiente,
                'promedio' => $promedio, 'eventos' => (int) ceil($pendiente / $promedio), 'candidatos' => $candidatos, 'prioritarios' => $candidatos->whereNotNull('marca')->count(),
                'nacional' => $t->apartado === 'nacional',
                'roles' => $c['figuras']->whereIn('id', $roles)->map(fn ($f) => $f->abreviatura().' ('.$celdas[$f->id]['falta'].')')->implode(', '),
            ];
        }
        usort($salida, fn ($a, $b) => $b['pendiente'] <=> $a['pendiente'] ?: $a['tema']->orden <=> $b['tema']->orden);

        return $salida;
    }

    /** Candidatos para un evento concreto, los prioritarios primero. */
    public function candidatos(Paef $paef, Evento $evento, array $figurasPaef, bool $soloSinTema): Collection
    {
        $tema = $evento->tema_paef_id;
        $peso = ['objetivo' => 4, 'necesidad' => 3, 'interes' => 2];

        return Figura::with(['anotaciones' => fn ($q) => $q->where('tema_paef_id', $tema)->where('atendida', false)])->withCount('participaciones')->vigentes()
            ->when($evento->coordinacion_zona_id > 0, fn ($q) => $q->where('coordinacion_zona_id', $evento->coordinacion_zona_id))
            ->when($figurasPaef, fn ($q) => $q->whereHas('rolOperativo', fn ($r) => $r->whereIn('figura_paef_id', $figurasPaef)))
            ->whereDoesntHave('eventos', fn ($q) => $q->withoutGlobalScopes()->where('eventos.id', $evento->id))
            ->when($soloSinTema, fn ($q) => $q->whereDoesntHave('participaciones', fn ($p) => $p->whereHas('evento', fn ($e) => $e->where('ejercicio', $paef->ejercicio)->where('tema_paef_id', $tema))))
            ->get()->sortBy([fn ($a, $b) => ($b->anotaciones->max(fn ($x) => $peso[$x->tipo] ?? 0) ?? 0) <=> ($a->anotaciones->max(fn ($x) => $peso[$x->tipo] ?? 0) ?? 0),
                ['participaciones_count', 'asc'], ['nombre_completo', 'asc']])->values();
    }

    private static function rolCorto(Figura $figura): string
    {
        $rol = $figura->rolOperativo;
        $paef = $rol instanceof RolOperativo ? $rol->figuraPaef : null;

        return $paef instanceof FiguraPaef ? $paef->abreviatura() : ($rol instanceof RolOperativo ? $rol->nombre : 'Sin rol');
    }

    public static function zonaPorDefecto(): int
    {
        return auth()->user()->coordinacion_zona_id ?? (int) CoordinacionZona::operativas()->first()?->id;
    }
}
