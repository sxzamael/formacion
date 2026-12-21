<?php

namespace App\Filament\Resources\FiguraResource\RelationManagers;

use App\Filament\Resources\SeguimientoResource;
use App\Models\Seguimiento;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SeguimientosRelationManager extends RelationManager
{
    protected static string $relationship = 'seguimientos';

    protected static ?string $title = 'Visitas';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table->defaultSort('fecha', 'desc')->columns([
            TextColumn::make('fecha')->date('d/m/Y'),
            TextColumn::make('lugar')->placeholder('—'),
            TextColumn::make('dificultades')->wrap()->limit(200),
            TextColumn::make('acuerdos')->wrap()->limit(200),
        ])->recordUrl(fn (Seguimiento $record) => SeguimientoResource::getUrl('view', ['record' => $record]))->emptyStateHeading('Sin visitas registradas');
    }
}
