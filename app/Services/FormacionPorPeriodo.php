<?php

namespace App\Services;

use App\Models\Bitacora;
use App\Models\CoordinacionZona;
use App\Models\Figura;
use App\Models\FiguraPaef;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Figuras educativas que recibieron formación en un periodo, agrupadas en PVS, personas voluntarias, técnicos docentes y personal.
 * Cuenta lo mismo que el avance: participación vigente, aprobada y en evento cerrado del RAF, en la zona de la figura.
 * El periodo se toma por la fecha en que concluyó el evento.
 */
class FormacionPorPeriodo
{
    public const ACCIONES = ['curso' => 'Cursos y talleres', 'reunion' => 'Reuniones de balance', 'visita' => 'Visitas de seguimiento'];

    public const SIN_RENGLON = 'sin';

    /**
     * Una fila por persona (RFC), con el renglón del PAEF de su participación más reciente.
     *
     * @return Collection<int, array{rfc: string, nombre: string, zona: string|null, renglon: int|null, grupo: string, participaciones: int, temas: string, ultima: string}>
     */
    public function figuras(CarbonInterface $desde, CarbonInterface $hasta, ?int $zona = null, ?string $accion = null): Collection
    {
        $zonas = CoordinacionZona::pluck('nombre', 'id')->map(fn (mixed $nombre): string => (string) $nombre);
        $grupos = FiguraPaef::pluck('grupo', 'id');
        $filas = DB::table('raf_registros as r')->join('raf_eventos as e', 'e.id', '=', 'r.raf_evento_id')->leftJoin('temas_paef as t', 't.id', '=', 'e.tema_paef_id')
            ->where('r.vigente', true)->where('r.status', 2)->where('r.aprobado', 1)->where('r.rfc_participante', '<>', '')
            ->whereBetween('e.fecha_fin', [$desde->format('Y-m-d'), $hasta->format('Y-m-d')])
            ->when($zona !== null, fn ($q) => $q->where('r.icvecz_participante', $zona))
            ->when($accion, fn ($q) => $q->where('t.accion', $accion))
            ->orderBy('e.fecha_fin')
            ->get(['r.rfc_participante as rfc', 'r.nombre_participante as nombre', 'r.paterno_participante as paterno', 'r.materno_participante as materno',
                'r.icvecz_participante as zona', 'r.figura_paef_id as renglon', 'e.fecha_fin as fecha', 't.codigo as tema']);

        return $filas->groupBy('rfc')->map(function (Collection $suyas, string $rfc) use ($zonas, $grupos): array {
            $ultima = $suyas->last();
            $renglon = $ultima->renglon === null ? null : (int) $ultima->renglon;

            return [
                'rfc' => $rfc,
                'nombre' => trim(implode(' ', array_filter([$ultima->paterno, $ultima->materno, $ultima->nombre]))) ?: $rfc,
                'zona' => $ultima->zona === null ? null : $zonas->get($ultima->zona),
                'renglon' => $renglon,
                'grupo' => $renglon === null ? self::SIN_RENGLON : (string) $grupos->get($renglon, self::SIN_RENGLON),
                'participaciones' => $suyas->count(),
                'temas' => $suyas->pluck('tema')->filter()->unique()->sort()->implode(', '),
                'ultima' => (string) $ultima->fecha,
            ];
        })->sortBy([['grupo', 'asc'], ['nombre', 'asc']])->values();
    }

    /**
     * Por grupo y renglón: cuántas personas tuvieron formación y qué parte del padrón activo representan.
     *
     * @param  Collection<int, array{rfc: string, nombre: string, zona: string|null, renglon: int|null, grupo: string, participaciones: int, temas: string, ultima: string}>  $figuras
     * @return list<array{grupo: string, nombre: string, renglones: list<array{nombre: string, padron: int, formadas: int, formadas_padron: int, participaciones: int, pct: float|null}>, padron: int, formadas: int, formadas_padron: int, participaciones: int, pct: float|null}>
     */
    public function resumen(Collection $figuras, ?int $zona = null): array
    {
        $padron = Figura::withoutGlobalScopes()->where('figuras.activa', true)->join('roles_operativos as ro', 'ro.id', '=', 'figuras.rol_operativo_id')
            ->when($zona !== null, fn ($q) => $q->where('figuras.coordinacion_zona_id', $zona))
            ->get(['figuras.rfc', 'ro.figura_paef_id'])->groupBy('figura_paef_id')->map(fn (Collection $c) => $c->pluck('rfc')->flip());
        $renglones = FiguraPaef::orderBy('orden')->get()->groupBy('grupo');
        $salida = [];
        foreach ([...array_keys(FiguraPaef::GRUPOS), self::SIN_RENGLON] as $grupo) {
            $filas = [];
            $lista = $grupo === self::SIN_RENGLON ? [null] : ($renglones->get($grupo)?->all() ?? []);
            foreach ($lista as $renglon) {
                $id = $renglon?->id;
                $suyas = $figuras->where('renglon', $id);
                $rfcsPadron = $id === null ? collect() : $padron->get($id, collect());
                if ($id === null && $suyas->isEmpty()) {
                    continue;
                }
                $enPadron = $suyas->filter(fn (array $f) => $rfcsPadron->has($f['rfc']))->count();
                $filas[] = ['nombre' => $renglon->nombre ?? 'Rol sin renglón del PAEF', 'padron' => $rfcsPadron->count(), 'formadas' => $suyas->count(),
                    'formadas_padron' => $enPadron, 'participaciones' => (int) $suyas->sum('participaciones'), 'pct' => Avance::porcentaje($enPadron, $rfcsPadron->count())];
            }
            if ($filas === []) {
                continue;
            }
            $total = fn (string $k): int => (int) array_sum(array_column($filas, $k));
            $salida[] = ['grupo' => $grupo, 'nombre' => FiguraPaef::GRUPOS[$grupo] ?? 'Sin clasificar', 'renglones' => $filas,
                'padron' => $total('padron'), 'formadas' => $total('formadas'), 'formadas_padron' => $total('formadas_padron'), 'participaciones' => $total('participaciones'),
                'pct' => Avance::porcentaje($total('formadas_padron'), $total('padron'))];
        }

        return $salida;
    }

    public function descargar(CarbonInterface $desde, CarbonInterface $hasta, ?int $zona, ?string $accion, string $zonaNombre): StreamedResponse
    {
        $figuras = $this->figuras($desde, $hasta, $zona, $accion);
        $libro = new Spreadsheet;
        $periodo = $desde->format('d/m/Y').' al '.$hasta->format('d/m/Y');

        $hoja = $libro->getActiveSheet()->setTitle('Resumen');
        $filas = [["Figuras educativas con formación · {$zonaNombre} · {$periodo}".($accion ? ' · '.self::ACCIONES[$accion] : '')], [],
            ['Grupo', 'Renglón del PAEF', 'Personas con formación', 'De ellas en el padrón', 'Padrón activo', '% del padrón', 'Participaciones']];
        foreach ($this->resumen($figuras, $zona) as $g) {
            foreach ($g['renglones'] as $r) {
                $filas[] = [$g['nombre'], $r['nombre'], $r['formadas'], $r['formadas_padron'], $r['padron'], $r['pct'], $r['participaciones']];
            }
            $filas[] = ["Total {$g['nombre']}", '', $g['formadas'], $g['formadas_padron'], $g['padron'], $g['pct'], $g['participaciones']];
        }
        $this->llenar($hoja, $filas, 3);

        $hoja = $libro->createSheet()->setTitle('Figuras');
        $renglones = FiguraPaef::pluck('nombre', 'id');
        $this->llenar($hoja, [['Grupo', 'RFC', 'Nombre', 'Zona', 'Renglón del PAEF', 'Participaciones', 'Temas', 'Última formación'],
            ...$figuras->map(fn (array $f) => [FiguraPaef::GRUPOS[$f['grupo']] ?? 'Sin clasificar', $f['rfc'], $f['nombre'], $f['zona'],
                $renglones->get($f['renglon'] ?? 0), $f['participaciones'], $f['temas'], $f['ultima']])->all()], 1);
        $libro->setActiveSheetIndex(0);

        $nombre = 'Figuras con formación '.$desde->format('Y-m-d').' a '.$hasta->format('Y-m-d').'.xlsx';

        Bitacora::registrar('descargo', "Descargó «{$nombre}»");

        return response()->streamDownload(fn () => (new Xlsx($libro))->save('php://output'), $nombre);
    }

    /** @param  list<list<mixed>>  $filas */
    private function llenar(Worksheet $hoja, array $filas, int $encabezado): void
    {
        $hoja->fromArray($filas, null, 'A1', true);
        $hoja->getStyle("A{$encabezado}:H{$encabezado}")->getFont()->setBold(true);
        $hoja->getStyle('A1')->getFont()->setBold(true);
        foreach (range('A', 'H') as $col) {
            $hoja->getColumnDimension($col)->setAutoSize(true);
        }
    }
}
