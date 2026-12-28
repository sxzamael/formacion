<?php

namespace App\Filament\Concerns;

use App\Models\Paef;
use App\Support\Periodo;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/** Zona y periodo de los widgets del tablero, tomados de los filtros de la página. Fuera de la Dirección, la zona siempre es la del usuario. */
trait WidgetDeAvance
{
    use InteractsWithPageFilters;

    protected function paef(): ?Paef
    {
        return Paef::vigente();
    }

    protected function zonaId(): ?int
    {
        $u = auth()->user();
        if (! $u->esDireccion()) {
            return $u->coordinacion_zona_id ?? -1;
        }

        return filled($this->pageFilters['zona'] ?? null) ? (int) $this->pageFilters['zona'] : null;
    }

    /** @return list<int> */
    protected function trimestres(): array
    {
        return Periodo::trimestres($this->pageFilters['periodo'] ?? Periodo::porDefecto($this->paef()));
    }
}
