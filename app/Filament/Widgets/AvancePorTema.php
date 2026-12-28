<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\WidgetDeAvance;
use App\Models\Apariencia;
use App\Services\Avance;
use Filament\Widgets\ChartWidget;

/** Semáforo por tema contra lo que ya debería llevarse a la fecha de corte. */
class AvancePorTema extends ChartWidget
{
    use WidgetDeAvance;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Avance por tema del PAEF';

    protected ?string $pollingInterval = null;

    public function getDescription(): ?string
    {
        if (! $paef = $this->paef()) {
            return null;
        }
        $esperado = app(Avance::class)->esperado($paef->ejercicio, $this->trimestres());

        return "Porcentaje efectivo de la meta (el excedente con un rol no cubre lo que falta con otro). A la fecha de corte debería llevarse {$esperado} %. "
            .'Al ritmo o adelante · menos de una quinta parte atrás · más atrás.';
    }

    protected function getData(): array
    {
        if (! $paef = $this->paef()) {
            return ['labels' => [], 'datasets' => []];
        }
        $avance = app(Avance::class);
        $esperado = $avance->esperado($paef->ejercicio, $this->trimestres());
        $temas = $avance->porTema($paef, $this->zonaId(), $this->trimestres());

        return [
            'labels' => array_map(fn (array $t): string => $t['tema']->codigo.' '.$t['tema']->nombre_corto, $temas),
            'datasets' => [[
                'label' => '% de la meta',
                'data' => array_map(fn (array $t) => $t['pct'], $temas),
                'backgroundColor' => array_map(fn (array $t): string => Apariencia::estado(match (Avance::semaforo($t['pct'], $esperado)) {
                    'ok' => 'ok', 'alerta' => 'alerta', default => 'mal',
                }), $temas),
                'borderRadius' => 4,
            ]],
        ];
    }

    protected function getOptions(): array
    {
        return ['indexAxis' => 'y', 'plugins' => ['legend' => ['display' => false]], 'scales' => ['x' => ['beginAtZero' => true, 'suggestedMax' => 100]]];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
