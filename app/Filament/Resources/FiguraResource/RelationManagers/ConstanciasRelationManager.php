<?php

namespace App\Filament\Resources\FiguraResource\RelationManagers;

use App\Models\Constancia;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ConstanciasRelationManager extends RelationManager
{
    protected static string $relationship = 'constancias';

    protected static ?string $title = 'Constancias en línea';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => $query->with('curso'))->columns([
            TextColumn::make('curso.nombre')->label('Curso')->wrap(),
            TextColumn::make('situacion')->label('Situación')->placeholder('—'),
            TextColumn::make('fecha')->date('d/m/Y')->placeholder('—'),
            TextColumn::make('en_raf')->label('En el RAF')->badge()
                ->state(fn (Constancia $record) => $this->getOwnerRecord()->participaciones()->whereHas('evento', fn ($e) => $e->where('curso_id', $record->curso_id)->where('ejercicio', $record->ejercicio))->exists() ? 'Registrado' : 'Falta registrar')
                ->color(fn (string $state) => $state === 'Registrado' ? 'success' : 'warning'),
        ])->paginated(false)->emptyStateHeading('Sin constancias importadas');
    }
}
