<?php

namespace App\Filament\Concerns;

use App\Models\Apariencia;
use App\Models\CoordinacionZona;
use App\Models\Paef;
use App\Support\Periodo;

/** Zona y periodo de consulta. La zona de coordinadores y formadores siempre es la suya, venga lo que venga del navegador. */
trait FiltraAvance
{
    public ?string $zona = null;

    public ?string $periodo = null;

    public function mountFiltraAvance(): void
    {
        $this->periodo ??= Periodo::porDefecto($this->paef());
    }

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

        return $this->zona === null || $this->zona === '' ? null : (int) $this->zona;
    }

    protected function zonaNombre(): string
    {
        return $this->zonaId() === null ? Apariencia::ambitoEstatal() : (CoordinacionZona::find($this->zonaId())?->nombre ?? 'Sin zona asignada');
    }

    /** @return array<string, mixed> */
    protected function filtros(): array
    {
        return ['zonas' => auth()->user()->esDireccion() ? CoordinacionZona::opciones() : [], 'periodos' => Periodo::OPCIONES, 'zonaNombre' => $this->zonaNombre()];
    }
}
