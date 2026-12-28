<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\FiltraAvance;
use App\Models\FiguraPaef;
use App\Services\FormacionPorPeriodo as Reporte;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use UnitEnum;

class FormacionPorPeriodo extends Page
{
    use FiltraAvance;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Operación';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Figuras con formación';

    protected static ?string $slug = 'figuras-con-formacion';

    protected string $view = 'filament.pages.formacion-por-periodo';

    public string $desde = '';

    public string $hasta = '';

    public string $accion = '';

    public function mount(): void
    {
        $this->desde = now()->startOfMonth()->format('Y-m-d');
        $this->hasta = now()->endOfMonth()->format('Y-m-d');
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} Fechas válidas y en orden, aunque lleguen al revés o vacías. */
    private function periodo(): array
    {
        $leer = function (string $fecha, CarbonImmutable $siNo): CarbonImmutable {
            try {
                return $fecha === '' ? $siNo : CarbonImmutable::createFromFormat('Y-m-d', $fecha)->startOfDay();
            } catch (Throwable) {
                return $siNo;
            }
        };
        $desde = $leer($this->desde, CarbonImmutable::now()->startOfMonth());
        $hasta = $leer($this->hasta, CarbonImmutable::now()->endOfMonth()->startOfDay());

        return $desde->lessThanOrEqualTo($hasta) ? [$desde, $hasta] : [$hasta, $desde];
    }

    private function accionElegida(): ?string
    {
        return array_key_exists($this->accion, Reporte::ACCIONES) ? $this->accion : null;
    }

    public function esteMes(): void
    {
        $this->mount();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('excel')->label('Descargar Excel')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->action(function (Reporte $reporte): StreamedResponse {
                    [$desde, $hasta] = $this->periodo();

                    return $reporte->descargar($desde, $hasta, $this->zonaId(), $this->accionElegida(), $this->zonaNombre());
                }),
        ];
    }

    protected function getViewData(): array
    {
        $reporte = app(Reporte::class);
        [$desde, $hasta] = $this->periodo();
        $figuras = $reporte->figuras($desde, $hasta, $this->zonaId(), $this->accionElegida());

        return $this->filtros() + [
            'figuras' => $figuras->groupBy('grupo'),
            'resumen' => $reporte->resumen($figuras, $this->zonaId()),
            'renglones' => FiguraPaef::pluck('nombre', 'id'),
            'acciones' => Reporte::ACCIONES,
            'rango' => $desde->translatedFormat('j \d\e F Y').' al '.$hasta->translatedFormat('j \d\e F Y'),
        ];
    }
}
