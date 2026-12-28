<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\WidgetDeAvance;
use App\Models\Apariencia;
use App\Services\Avance;
use Filament\Widgets\ChartWidget;

/** Tendencia del año: lo realizado cada mes y el acumulado contra la meta acumulada. */
class AvanceMensual extends ChartWidget
{
    use WidgetDeAvance;

    protected static ?int $sort = 2;

    protected ?string $heading = 'Ritmo del año: acumulado contra meta';

    protected ?string $description = 'Barras: participaciones de cada mes. Líneas: lo acumulado y lo que debería llevarse según el PAEF.';

    protected ?string $maxHeight = '280px';

    protected ?string $pollingInterval = null;

    protected function getData(): array
    {
        if (! $paef = $this->paef()) {
            return ['labels' => [], 'datasets' => []];
        }
        $avance = app(Avance::class);
        $d = $avance->porMes($paef, $this->zonaId());
        $corte = $avance->corte($paef->ejercicio)?->fecha_fin;
        $hasta = $corte === null ? 0 : ($corte->year > $paef->ejercicio ? 12 : $corte->month);
        $acumular = function (array $valores, int $hasta): array {
            $suma = 0;

            return array_map(function (int $v, int $i) use (&$suma, $hasta): ?int {
                $suma += $v;

                return $i < $hasta ? $suma : null;
            }, $valores, array_keys($valores));
        };
        $c = Apariencia::colores();

        return [
            'labels' => ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'],
            'datasets' => [
                ['type' => 'line', 'label' => 'Meta acumulada', 'data' => $acumular($d['meta'], 12), 'borderColor' => $c['acento'], 'backgroundColor' => $c['acento'],
                    'borderDash' => [6, 4], 'pointRadius' => 0, 'tension' => 0.25, 'order' => 1],
                ['type' => 'line', 'label' => 'Realizado acumulado', 'data' => $acumular($d['real'], $hasta), 'borderColor' => $c['primario'], 'backgroundColor' => $c['primario'],
                    'pointRadius' => 3, 'tension' => 0.25, 'order' => 0],
                ['type' => 'bar', 'label' => 'Realizado en el mes', 'data' => array_slice($d['real'], 0, max($hasta, 1)), 'backgroundColor' => $c['primario'].'40',
                    'borderRadius' => 4, 'order' => 2],
            ],
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['position' => 'bottom']], 'scales' => ['y' => ['beginAtZero' => true]]];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
