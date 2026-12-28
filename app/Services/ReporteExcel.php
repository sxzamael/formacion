<?php

namespace App\Services;

use App\Models\Apariencia;
use App\Models\Bitacora;
use App\Models\CoordinacionZona;
use App\Models\Evento;
use App\Models\Figura;
use App\Models\Paef;
use App\Models\RafRegistro;
use App\Models\TemaPaef;
use App\Support\Periodo;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Reporte para el coordinador de zona: metas, figuras, pendientes, actividad de formadores y agenda. */
class ReporteExcel
{
    public function __construct(private readonly Avance $avance, private readonly ControlFiguras $control) {}

    public function descargar(Paef $paef, ?int $zona, string $periodo): StreamedResponse
    {
        $libro = $this->generar($paef, $zona, $periodo);
        $nombre = 'Seguimiento '.($zona === null ? 'estatal' : Str::title(Str::ascii(CoordinacionZona::find($zona)?->nombre ?? 'zona'))).' '.now()->format('Y-m-d').'.xlsx';

        Bitacora::registrar('descargo', "Descargó «{$nombre}»");

        return response()->streamDownload(fn () => (new Xlsx($libro))->save('php://output'), $nombre);
    }

    public function generar(Paef $paef, ?int $zona, string $periodo): Spreadsheet
    {
        $trimestres = Periodo::trimestres($periodo);
        $i = $this->avance->indicadores($paef, $zona, $trimestres);
        $c = $this->avance->comparativo($paef, $zona, $trimestres);
        $corte = $this->avance->corte($paef->ejercicio);
        $libro = new Spreadsheet;
        $libro->removeSheetByIndex(0);

        $this->hoja($libro, 'Resumen', ['Concepto', 'Valor', 'Detalle'], [
            ['Ámbito', $zona === null ? Apariencia::ambitoEstatal() : CoordinacionZona::find($zona)?->nombre, ''],
            ['Ejercicio', $paef->ejercicio, Periodo::OPCIONES[$periodo] ?? 'Año completo'],
            ['Último evento cerrado en el RAF', $corte?->fecha_fin?->format('d/m/Y') ?? 'Sin reportes', ''],
            ['Cumplimiento del PAEF', $this->pct($i['paef_pct']), "{$i['real']} participaciones de {$i['meta']} programadas"],
            ['Casillas del PAEF cumplidas (tema × renglón con meta)', $i['cumplidas'], "de {$i['metas_celda']}; el excedente de una casilla no compensa a otra"],
            ['PVS de asesoría con formación', $this->pct($i['asesoria_pct']), "{$i['asesoria_formada']} de {$i['asesoria_total']} activas en el padrón"],
            ['Figuras activas sin formación', $i['sin_formacion'], "de {$i['activas']} en el padrón"],
        ], [36, 24, 62]);

        $filas = [];
        foreach ($c['temas'] as $t) {
            foreach ($c['figuras'] as $f) {
                $x = $c['celdas'][$t->id][$f->id];
                if ($x['meta'] + $x['real'] > 0) {
                    $filas[] = [TemaPaef::APARTADOS[$t->apartado], $t->codigo, $t->nombre_corto, $f->nombre, $x['meta'], $x['real'], $x['falta'], $this->pct(Avance::porcentaje($x['real'], $x['meta']))];
                }
            }
        }
        $this->hoja($libro, 'Metas y avance', ['Apartado', 'Código', 'Tema', 'Rol', 'Meta', 'Realizado', 'Faltan', 'Avance'], $filas, [22, 9, 32, 50, 10, 11, 10, 10]);

        $temas = RafRegistro::acreditados()->join('raf_eventos as e', 'e.id', '=', 'raf_registros.raf_evento_id')->join('temas_paef as t', 't.id', '=', 'e.tema_paef_id')
            ->where('e.ejercicio', $paef->ejercicio)->where('t.accion', 'curso')->toBase()->get(['raf_registros.rfc_participante as rfc', 't.codigo'])
            ->groupBy('rfc')->map(fn ($g) => $g->pluck('codigo')->unique()->sort()->implode(', '));
        $figuras = Figura::with('zona', 'rolOperativo.figuraPaef', 'formador')->conEstatus($paef->ejercicio)->where('activa', true)
            ->when($zona !== null, fn ($q) => $q->where('coordinacion_zona_id', $zona))->orderBy('coordinacion_zona_id')->orderBy('nombre_completo')->get();
        $fila = fn (Figura $f) => [$f->zona?->nombre, $f->nombre_completo, $f->rfc, $f->rolOperativo?->nombre, $f->formador?->name, Figura::ESTATUS[$f->estatus_formacion],
            $f->cursos, $f->reuniones, $f->visitas, $f->presenciales, $temas[$f->rfc] ?? '',
            collect($f->requisitos)->filter(fn ($ok) => ! $ok)->keys()->map(fn ($k) => ['curso' => 'curso o taller', 'reunion' => 'reunión de balance', 'visita' => 'visita de seguimiento', 'presencial' => 'sesión presencial'][$k])->implode(', ')];
        $enc = ['Zona', 'Nombre', 'RFC', 'Rol', 'Formador asignado', 'Estatus', 'Cursos', 'Reuniones', 'Visitas', 'Presenciales', 'Temas tomados', 'Le falta'];
        $anchos = [18, 38, 16, 50, 26, 15, 9, 11, 9, 13, 34, 52];
        $this->hoja($libro, 'Figuras', $enc, $figuras->map($fila)->all(), $anchos);
        $this->hoja($libro, 'Sin formación', $enc, $figuras->where('cursos', 0)->map($fila)->values()->all(), $anchos);

        $matriz = $this->control->matriz($figuras, $paef->ejercicio);
        $cursos = $this->control->cursos();
        // Cada mes: «cursos en línea / formaciones» acreditados en el RAF
        $mesTexto = fn (array $mes): string => $mes['linea'] || $mes['formacion'] ? "{$mes['linea']} / {$mes['formacion']}" : '';
        $this->hoja($libro, 'Control mensual', ['Zona', 'Nombre', 'RFC', 'Cursos en línea', 'Formaciones', ...$cursos->pluck('nombre_corto'), ...array_map(fn ($m) => ucfirst(mb_substr($m, 0, 3)).' (en línea / form.)', Periodo::MESES)],
            $figuras->map(fn (Figura $f) => [$f->zona?->nombre, $f->nombre_completo, $f->rfc, $matriz[$f->rfc]['total_linea'], $matriz[$f->rfc]['total_formacion'],
                ...$cursos->map(fn ($c) => ['raf' => 'RAF', 'constancia' => 'Falta en RAF'][$matriz[$f->rfc]['cursos'][$c->id] ?? ''] ?? ''),
                ...array_map(fn ($m) => $mesTexto($matriz[$f->rfc]['meses'][$m] ?? ['linea' => 0, 'formacion' => 0]), range(1, 12))])->all(),
            [18, 38, 16, 10, 12, ...array_fill(0, $cursos->count(), 12), ...array_fill(0, 12, 10)]);

        $this->hoja($libro, 'Formadores', ['Zona', 'Nombre', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic', 'Total'],
            $this->avance->formadores($paef->ejercicio, $zona)->map(fn ($f) => [$f['zona'], $f['nombre'], ...array_map(fn ($m) => $f['meses'][$m] ?? 0, range(1, 12)), $f['total']])->all(),
            [18, 38, ...array_fill(0, 12, 6), 8]);

        $this->hoja($libro, 'Agenda', ['Inicio', 'Término', 'Hora', 'Zona', 'Evento', 'Tema', 'Formador', 'Modalidad', 'Sede', 'Estatus', 'Clave RAF'],
            Evento::with('zona', 'tema', 'formador')->whereYear('fecha_inicio', $paef->ejercicio)->when($zona !== null, fn ($q) => $q->where('coordinacion_zona_id', $zona))
                ->orderBy('fecha_inicio')->get()->map(fn ($e) => [$e->fecha_inicio->format('d/m/Y'), $e->fecha_fin->format('d/m/Y'), $e->hora_inicio, $e->zona?->nombre, $e->nombre,
                    $e->tema?->etiqueta, $e->formador?->name, $e->modalidad, $e->sede, $e->estatus->getLabel(), $e->clave_raf])->all(),
            [12, 12, 9, 18, 55, 32, 28, 26, 28, 30, 20]);
        $libro->setActiveSheetIndex(0);

        return $libro;
    }

    private function pct(?float $v): string
    {
        return $v === null ? '—' : $v.' %';
    }

    private function hoja(Spreadsheet $libro, string $titulo, array $encabezados, array $filas, array $anchos): void
    {
        $h = $libro->createSheet();
        $h->setTitle($titulo);
        $h->fromArray($encabezados);
        foreach (array_values($filas) as $r => $fila) {
            foreach (array_values($fila) as $k => $v) {
                // El texto se escribe como texto: un nombre que empiece con "=" nunca se ejecuta como fórmula
                is_int($v) ? $h->setCellValue([$k + 1, $r + 2], $v) : $h->setCellValueExplicit([$k + 1, $r + 2], (string) $v, DataType::TYPE_STRING);
            }
        }
        $ultima = Coordinate::stringFromColumnIndex(count($encabezados));
        $h->getStyle("A1:{$ultima}1")->applyFromArray(['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '8A1F44']], 'alignment' => ['wrapText' => true, 'vertical' => 'center']]);
        foreach ($anchos as $k => $a) {
            $h->getColumnDimensionByColumn($k + 1)->setWidth($a);
        }
        $h->freezePane('A2');
        if ($filas) {
            $h->setAutoFilter("A1:{$ultima}".(count($filas) + 1));
            $h->getStyle("A2:{$ultima}".(count($filas) + 1))->getAlignment()->setVertical('top')->setWrapText(true);
        }
        $h->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setFitToWidth(1)->setFitToHeight(0);
        $h->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, 1);
    }
}
