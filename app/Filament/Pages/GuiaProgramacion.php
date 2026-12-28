<?php

namespace App\Filament\Pages;

use App\Filament\Resources\EventoResource;
use App\Models\CoordinacionZona;
use App\Models\Paef;
use App\Services\Avance;
use App\Services\Guia;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/** «Qué programar»: temas ordenados por las participaciones que faltan (ya descontado lo agendado), con las figuras que conviene invitar. */
class GuiaProgramacion extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|UnitEnum|null $navigationGroup = 'Operación';

    protected static ?int $navigationSort = 0;

    protected static ?string $title = 'Qué programar';

    protected static ?string $slug = 'que-programar';

    protected string $view = 'filament.pages.guia';

    #[Url]
    public string $zona = '';

    #[Url]
    public string $trimestre = '';

    public function mount(): void
    {
        $this->trimestre = in_array($this->trimestre, ['1', '2', '3', '4'], true) ? $this->trimestre : (string) now()->quarter;
        $this->zona = $this->zona !== '' ? $this->zona : (string) Guia::zonaPorDefecto();
    }

    protected function getViewData(): array
    {
        $yo = auth()->user();
        $zona = $yo->esDireccion() ? (int) $this->zona : ($yo->coordinacion_zona_id ?? -1);
        $t = in_array($this->trimestre, ['1', '2', '3', '4'], true) ? (int) $this->trimestre : now()->quarter;
        $paef = Paef::vigente();
        $corte = $paef ? app(Avance::class)->corte($paef->ejercicio) : null;

        return ['paef' => $paef, 'zonas' => $yo->esDireccion() ? CoordinacionZona::opciones() : [], 'zonaNombre' => CoordinacionZona::find($zona)?->nombre ?? 'Sin zona asignada',
            'filas' => $paef && $zona >= 0 ? app(Guia::class)->paraZona($paef, $zona, $t) : [], 'nTrim' => $t, 'corte' => $corte,
            'urlEvento' => fn (int $tema) => EventoResource::getUrl('create', ['tema' => $tema, 'zona' => $zona])];
    }
}
