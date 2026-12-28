<?php

namespace App\Filament\Pages;

use App\Models\CoordinacionZona;
use App\Models\Paef;
use App\Support\Periodo;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Tablero ejecutivo: indicadores, gráficas de avance y problemáticas. Los filtros de zona y periodo aplican a todos los widgets. */
class Tablero extends Dashboard
{
    use HasFiltersForm;

    protected static ?string $title = 'Tablero';

    protected static ?string $navigationLabel = 'Tablero';

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([Section::make()->columns(2)->columnSpanFull()->compact()->schema([
            Select::make('zona')->label('Coordinación de zona')->options(CoordinacionZona::opciones())->placeholder('Todo el estado')
                ->visible(auth()->user()->esDireccion()),
            Select::make('periodo')->label('Periodo')->options(Periodo::OPCIONES)->selectablePlaceholder(false)->default(Periodo::porDefecto(Paef::vigente())),
        ])]);
    }

    public function getColumns(): int|array
    {
        return ['default' => 1, 'lg' => 2];
    }
}
