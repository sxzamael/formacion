<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\FiltraAvance;
use App\Services\Avance;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Formadores extends Page
{
    use FiltraAvance;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Operación';

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'Actividad de formadores';

    protected static ?string $slug = 'formadores';

    protected string $view = 'filament.pages.formadores';

    protected function getViewData(): array
    {
        $avance = app(Avance::class);
        $ejercicio = $this->paef()?->ejercicio ?? (int) now()->year;

        return $this->filtros() + ['filas' => $avance->formadores($ejercicio, $this->zonaId()), 'corte' => $avance->corte($ejercicio), 'ejercicio' => $ejercicio];
    }
}
