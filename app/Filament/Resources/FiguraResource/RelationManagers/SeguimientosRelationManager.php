<?php

namespace App\Filament\Resources\FiguraResource\RelationManagers;

use App\Filament\Resources\SeguimientoResource;
use App\Models\Figura;
use App\Services\HistorialFigura;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Visitas de la figura: las capturadas en SEFE y las que reportó el RAF, tanto las que recibió como las que realizó. */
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
        return $table->records(fn (): array => $this->getOwnerRecord() instanceof Figura ? HistorialFigura::visitas($this->getOwnerRecord()) : [])->columns([
            TextColumn::make('fecha')->date('d/m/Y')->placeholder('—'),
            TextColumn::make('tipo')->badge()->color(fn (string $state) => $state === 'Realizó la visita' ? 'info' : 'success'),
            TextColumn::make('detalle')->wrap()->description(fn (array $record) => $record['clave']),
            TextColumn::make('quien')->label('Quién visitó')->placeholder('—')->wrap(),
            TextColumn::make('origen')->label('Fuente')->badge()->color('gray'),
        ])->paginated(false)->recordAction(null)
            ->recordUrl(fn (array $record) => $record['seguimiento_id'] ? SeguimientoResource::getUrl('view', ['record' => $record['seguimiento_id']]) : null)
            ->emptyStateHeading('Sin visitas')->emptyStateDescription('Aquí aparecen las visitas capturadas en SEFE y las que el RAF reporta: las que recibió y las que realizó.');
    }
}
