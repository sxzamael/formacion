<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\FiltraAvance;
use App\Filament\Resources\FiguraResource;
use App\Services\CoberturaVisitas;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Visitas por atender: por microrregión, unidad operativa (plaza comunitaria), círculo de estudio o zona,
 * cuántas figuras ya recibieron visita en el periodo y a quién falta visitar. Cada zona ve solo lo suyo.
 */
class VisitasPorAtender extends Page
{
    use FiltraAvance;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Operación';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Visitas por atender';

    protected static ?string $slug = 'visitas-por-atender';

    protected string $view = 'filament.pages.visitas-por-atender';

    #[Url]
    public string $agrupar = 'microregion';

    /** También los roles cuyo renglón del PAEF no pide visita (personal, técnicos…). */
    #[Url]
    public bool $todas = false;

    protected function getViewData(): array
    {
        $paef = $this->paef();
        $ejercicio = $paef !== null ? $paef->ejercicio : (int) now()->year;
        $grupos = app(CoberturaVisitas::class)->porGrupo($ejercicio, $this->zonaId(), $this->agrupar, $this->periodo, ! $this->todas);

        return $this->filtros() + [
            'grupos' => $grupos, 'ejercicio' => $ejercicio, 'opcionesAgrupar' => CoberturaVisitas::AGRUPAR,
            'totales' => ['figuras' => array_sum(array_column($grupos, 'figuras')), 'visitadas' => array_sum(array_column($grupos, 'visitadas')), 'pendientes' => array_sum(array_column($grupos, 'pendientes'))],
            'sinDato' => collect($grupos)->firstWhere('sin_dato', true)['figuras'] ?? 0,
            'url' => fn (int $id) => FiguraResource::getUrl('view', ['record' => $id]),
        ];
    }
}
