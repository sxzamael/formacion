<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\FiltraAvance;
use App\Models\TemaPaef;
use App\Services\Avance;
use App\Services\ReporteExcel;
use App\Support\Periodo;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Url;
use UnitEnum;

/** Matriz tema × renglón del PAEF con lo realizado contra la meta. Cuentan los eventos cerrados en el RAF con participante aprobado, en la zona de la figura. */
class Comparativo extends Page
{
    use FiltraAvance;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|UnitEnum|null $navigationGroup = 'Programa anual';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'metas-y-avance';

    protected string $view = 'filament.pages.comparativo';

    #[Url]
    public string $apartado = '';

    public bool $soloFaltantes = false;

    public static function getNavigationLabel(): string
    {
        return auth()->user()->esDireccion() ? 'Metas y avance' : 'Metas de mi zona';
    }

    public function getTitle(): string|Htmlable
    {
        return static::getNavigationLabel();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reporte')->label('Descargar reporte en Excel')->icon(Heroicon::OutlinedArrowDownTray)->visible(fn () => $this->paef() !== null)
                ->action(fn (ReporteExcel $r) => $r->descargar($this->paef(), $this->zonaId(), (string) $this->periodo)),
        ];
    }

    protected function getViewData(): array
    {
        $paef = $this->paef();
        $datos = $paef ? app(Avance::class)->comparativo($paef, $this->zonaId(), Periodo::trimestres($this->periodo), $this->apartado ?: null) : null;
        if ($datos) {
            // Solo columnas de roles con meta o participación en lo que se está viendo
            $datos['figuras'] = $datos['figuras']->filter(fn ($f) => collect($datos['celdas'])->contains(fn ($c) => $c[$f->id]['meta'] + $c[$f->id]['real'] > 0));
            if ($this->soloFaltantes) {
                $datos['temas'] = $datos['temas']->filter(fn ($t) => collect($datos['celdas'][$t->id])->sum('falta') > 0);
            }
        }

        return $this->filtros() + ['paef' => $paef, 'datos' => $datos, 'apartados' => TemaPaef::APARTADOS,
            'sinDistribuir' => $paef && $this->zonaId() !== null && ! $paef->metasZona()->exists()];
    }
}
