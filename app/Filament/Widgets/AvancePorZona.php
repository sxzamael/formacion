<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\WidgetDeAvance;
use App\Services\Avance;
use Filament\Widgets\Widget;

/** Avance por coordinación de zona, incluidas las Oficinas Estatales. Solo para la Dirección. */
class AvancePorZona extends Widget
{
    use WidgetDeAvance;

    protected static ?int $sort = 6;

    protected string $view = 'filament.widgets.por-zona';

    public static function canView(): bool
    {
        return auth()->user()->esDireccion();
    }

    protected function getViewData(): array
    {
        return ['zonas' => $this->paef() ? app(Avance::class)->porZona($this->paef(), $this->trimestres(), $this->zonaId()) : [],
            'distribuidas' => (bool) $this->paef()?->metasZona()->exists()];
    }
}
