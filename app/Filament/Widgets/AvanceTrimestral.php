<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\WidgetDeAvance;
use App\Models\Apariencia;
use App\Services\Avance;
use Filament\Widgets\ChartWidget;

/** Gráfica de lo programado contra lo realizado por trimestre. */
class AvanceTrimestral extends ChartWidget
{
    use WidgetDeAvance;

    protected static ?int $sort = 2;

    protected ?string $heading = 'Programado y realizado por trimestre';

    protected ?string $maxHeight = '270px';

    protected ?string $pollingInterval = null;

    protected function getData(): array
    {
        $d = $this->paef() ? app(Avance::class)->porTrimestre($this->paef(), $this->zonaId()) : ['meta' => [], 'real' => []];

        return [
            'labels' => ['Ene–mar', 'Abr–jun', 'Jul–sep', 'Oct–dic'],
            'datasets' => [
                ['label' => 'Programado en el PAEF', 'data' => $d['meta'], 'backgroundColor' => Apariencia::colores()['acento'], 'borderWidth' => 0, 'borderRadius' => 3],
                ['label' => 'Realizado en el RAF', 'data' => $d['real'], 'backgroundColor' => Apariencia::colores()['primario'], 'borderWidth' => 0, 'borderRadius' => 3],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
