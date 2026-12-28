<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\WidgetDeAvance;
use App\Services\Avance;
use Filament\Widgets\Widget;

/** Casillas tema × renglón del PAEF con más participaciones pendientes en el periodo elegido. */
class Rezagos extends Widget
{
    use WidgetDeAvance;

    protected static ?int $sort = 5;

    protected string $view = 'filament.widgets.rezagos';

    protected function getViewData(): array
    {
        $filas = [];
        if ($paef = $this->paef()) {
            $c = app(Avance::class)->comparativo($paef, $this->zonaId(), $this->trimestres());
            foreach ($c['temas'] as $t) {
                foreach ($c['figuras'] as $f) {
                    if (($x = $c['celdas'][$t->id][$f->id])['falta'] > 0) {
                        $filas[] = ['tema' => $t->etiqueta, 'figura' => $f->nombre] + $x;
                    }
                }
            }
            usort($filas, fn ($a, $b) => $b['falta'] <=> $a['falta']);
        }

        return ['filas' => array_slice($filas, 0, 7), 'total' => count($filas)];
    }
}
