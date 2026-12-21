<?php

namespace App\Filament\Resources\FiguraResource\RelationManagers;

use App\Models\RafRegistro;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class HistorialRelationManager extends RelationManager
{
    protected static string $relationship = 'participaciones';

    protected static ?string $title = 'Historial en el RAF';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => $query->with('evento.tema'))->defaultSort('fecha_fin', 'desc')
            ->columns([
                TextColumn::make('fecha_fin')->label('Fecha')->date('d/m/Y')->sortable(),
                TextColumn::make('nombre_evento')->label('Evento')->formatStateUsing(fn (string $state) => mb_strtoupper($state))->wrap()->searchable()->description(fn (RafRegistro $record) => $record->clave_evento),
                TextColumn::make('evento.tema.nombre_corto')->label('Tema')->badge()->placeholder('Sin tema'),
                TextColumn::make('modalidad'),
                TextColumn::make('duracion')->label('Horas')->alignEnd(),
                TextColumn::make('evento.nombre_formador')->label('Impartió')->placeholder('Autoformación')->wrap(),
            ])->emptyStateHeading('Sin participaciones acreditadas');
    }
}
