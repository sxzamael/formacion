<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\WidgetDeAvance;
use App\Filament\Pages\Comparativo;
use App\Filament\Pages\Control;
use App\Filament\Pages\Formadores;
use App\Filament\Resources\JornadaResource;
use App\Filament\Resources\RafEventoResource;
use App\Filament\Resources\RafImportacionResource\Widgets\PendientesRaf;
use App\Models\Jornada;
use App\Services\Avance;
use Filament\Widgets\Widget;

/** Lo que pide atención hoy, ordenado de lo más grave a lo menos, con liga a donde se resuelve. */
class Problematicas extends Widget
{
    use WidgetDeAvance;

    protected static ?int $sort = 4;

    protected string $view = 'filament.widgets.problematicas';

    /** @return array{alertas: list<array{nivel: string, titulo: string, detalle: string, url: string}>} */
    protected function getViewData(): array
    {
        $alertas = [];
        if ($paef = $this->paef()) {
            $avance = app(Avance::class);
            $esperado = $avance->esperado($paef->ejercicio, $this->trimestres());
            $temas = collect($avance->porTema($paef, $this->zonaId(), $this->trimestres()))
                ->map(fn (array $t) => $t + ['nivel' => Avance::semaforo($t['pct'], $esperado)])->sortBy('pct');
            foreach (['mal' => 'muy por debajo', 'alerta' => 'un poco por debajo'] as $nivel => $como) {
                $suyos = $temas->where('nivel', $nivel);
                if ($suyos->isNotEmpty()) {
                    $alertas[] = ['nivel' => $nivel, 'titulo' => $suyos->count().' '.($suyos->count() === 1 ? 'tema' : 'temas')." {$como} de lo esperado ({$esperado} %)",
                        'detalle' => $suyos->take(4)->map(fn (array $t) => "{$t['tema']->codigo} {$t['pct']} %")->implode(' · '), 'url' => Comparativo::getUrl()];
                }
            }

            if ($this->zonaId() === null) {
                $rezagadas = collect($avance->porZona($paef, $this->trimestres()))->filter(fn (array $z) => Avance::semaforo($z['ind']['efectivo_pct'], $esperado) === 'mal');
                if ($rezagadas->isNotEmpty()) {
                    $alertas[] = ['nivel' => 'mal', 'titulo' => $rezagadas->count().' coordinaciones muy por debajo de lo esperado',
                        'detalle' => $rezagadas->map(fn (array $z) => $z['zona']->nombre.' '.$z['ind']['efectivo_pct'].' %')->implode(' · '), 'url' => Comparativo::getUrl()];
                }
            }

            $i = $avance->indicadores($paef, $this->zonaId(), $this->trimestres());
            if ($i['sin_formacion'] > 0) {
                $alertas[] = ['nivel' => $i['sin_formacion'] > $i['activas'] / 2 ? 'mal' : 'alerta', 'titulo' => number_format($i['sin_formacion']).' figuras activas sin ninguna formación',
                    'detalle' => 'De '.number_format($i['activas']).' en el padrón; '.Avance::porcentaje($i['sin_formacion'], $i['activas']).' %', 'url' => Control::getUrl()];
            }

            $corte = $avance->corte($paef->ejercicio);
            if ($corte && $corte->fecha_fin->year === $paef->ejercicio) {
                $sinEventos = $avance->formadores($paef->ejercicio, $this->zonaId())->filter(fn (array $f) => $f['es_formador'] && ! $f['baja'] && ($f['meses'][$corte->fecha_fin->month] ?? 0) === 0);
                if ($sinEventos->isNotEmpty()) {
                    $alertas[] = ['nivel' => 'alerta', 'titulo' => $sinEventos->count().' formadores sin eventos en '.$corte->fecha_fin->translatedFormat('F'),
                        'detalle' => 'Deben impartir al menos un curso, reunión o visita cada mes.', 'url' => Formadores::getUrl()];
                }
            }
        }

        if (auth()->user()->esDireccion()) {
            // Lo que Dirección ya ocultó en «Pendientes del RAF» por venir heredado del RAF tampoco se avisa aquí
            $sinCerrar = PendientesRaf::vigentes('sin_cerrar')->count();
            $sinTema = PendientesRaf::vigentes('sin_tema')->count();
            if ($sinCerrar + $sinTema > 0) {
                $alertas[] = ['nivel' => 'alerta', 'titulo' => 'Eventos del RAF que no cuentan todavía',
                    'detalle' => "{$sinCerrar} sin cerrar · {$sinTema} sin tema del PAEF", 'url' => RafEventoResource::getUrl('index')];
            }
            $jornada = Jornada::abierta();
            $pendientes = $jornada?->inscripciones()->whereNull('jornada_solicitud_id')->count() ?? 0;
            if ($jornada && $pendientes > 0) {
                $alertas[] = ['nivel' => 'info', 'titulo' => "{$pendientes} inscripciones a la jornada sin enviar a la DN",
                    'detalle' => $jornada->nombre, 'url' => JornadaResource::getUrl('edit', ['record' => $jornada])];
            }
        }

        $orden = ['mal' => 0, 'alerta' => 1, 'info' => 2];
        usort($alertas, fn (array $a, array $b) => $orden[$a['nivel']] <=> $orden[$b['nivel']]);

        return ['alertas' => $alertas];
    }
}
