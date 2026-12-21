<?php

namespace App\Filament\Pages;

use App\Models\Paef;
use App\Models\TemaPaef;
use App\Services\Avance;
use App\Support\Periodo;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/** Lo que se presenta cada inicio de mes a formadores y coordinadores. */
class Balance extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Programa anual';

    protected static ?int $navigationSort = 0;

    protected static ?string $title = 'Balance mensual';

    protected static ?string $slug = 'balance';

    protected string $view = 'filament.pages.balance';

    #[Url]
    public string $mes = '';

    public string $criterio = Avance::ORGANIZA;

    public function mount(): void
    {
        if (! isset(Periodo::MESES[(int) $this->mes])) {
            $paef = Paef::vigente();
            $this->mes = (string) (($paef ? app(Avance::class)->corte($paef->ejercicio)?->mes : null) ?? now()->month);
        }
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('presentar')->label('Presentar')->icon(Heroicon::OutlinedPlay)->openUrlInNewTab()
            ->visible(fn () => Paef::vigente() !== null)->url(fn () => route('filament.admin.presentar-balance', ['mes' => $this->mes, 'criterio' => $this->criterio]))];
    }

    protected function getViewData(): array
    {
        $paef = Paef::vigente();
        $mes = isset(Periodo::MESES[(int) $this->mes]) ? (int) $this->mes : (int) now()->month;

        return ['paef' => $paef, 'meses' => Periodo::MESES, 'nMes' => $mes, 'apartados' => TemaPaef::APARTADOS, 'miZona' => auth()->user()->coordinacion_zona_id,
            'b' => $paef ? app(Avance::class)->balance($paef, $mes, $this->criterio === Avance::FIGURA ? Avance::FIGURA : Avance::ORGANIZA) : null];
    }
}
