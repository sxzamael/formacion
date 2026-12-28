<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\WidgetDeAvance;
use App\Models\Apariencia;
use App\Services\Avance;
use Filament\Widgets\ChartWidget;

/** Comparación entre coordinaciones de zona y Oficinas Estatales, para la Dirección. */
class AvanceZonasGrafica extends ChartWidget
{
    use WidgetDeAvance;

    protected static ?int $sort = 4;

    protected ?string $heading = 'Avance efectivo por coordinación de zona';

    protected ?string $maxHeight = '280px';

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return auth()->user()->esDireccion();
    }

    protected function getData(): array
    {
        if (! $paef = $this->paef()) {
            return ['labels' => [], 'datasets' => []];
        }
        $avance = app(Avance::class);
        $esperado = $avance->esperado($paef->ejercicio, $this->trimestres());
        $zonas = $avance->porZona($paef, $this->trimestres(), $this->zonaId());

        return [
            'labels' => array_map(fn (array $z): string => $z['zona']->nombre, $zonas),
            'datasets' => [
                ['label' => '% efectivo de la meta', 'data' => array_map(fn (array $z) => $z['ind']['efectivo_pct'], $zonas), 'borderRadius' => 4,
                    'backgroundColor' => array_map(fn (array $z): string => Apariencia::estado(match (Avance::semaforo($z['ind']['efectivo_pct'], $esperado)) {
                        'ok' => 'ok', 'alerta' => 'alerta', default => 'mal',
                    }), $zonas)],
                ['type' => 'line', 'label' => "Esperado a la fecha ({$esperado} %)", 'data' => array_fill(0, count($zonas), $esperado),
                    'borderColor' => Apariencia::colores()['texto'], 'borderDash' => [6, 4], 'pointRadius' => 0, 'fill' => false],
            ],
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['position' => 'bottom']], 'scales' => ['y' => ['beginAtZero' => true, 'suggestedMax' => 100]]];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
