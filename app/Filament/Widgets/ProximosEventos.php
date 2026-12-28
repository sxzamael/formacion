<?php

namespace App\Filament\Widgets;

use App\Enums\EstatusEvento;
use App\Filament\Resources\EventoResource;
use App\Models\Evento;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Próximos eventos de la agenda de la zona. */
class ProximosEventos extends TableWidget
{
    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table->heading('Próximos eventos y pendientes de capturar en el RAF')
            ->query(fn () => Evento::query()->with('zona', 'tema', 'formador')
                ->where(fn ($q) => $q->where('estatus', EstatusEvento::Realizado)->orWhere('estatus', EstatusEvento::Programado)))
            ->defaultSort('fecha_inicio')->paginated([5, 10])
            ->columns([
                TextColumn::make('fecha_inicio')->label('Fecha')->date('d/m/Y')->sortable(),
                TextColumn::make('nombre')->label('Evento')->wrap(),
                TextColumn::make('zona.nombre')->label('Zona'),
                TextColumn::make('formador.name')->label('Formador')->placeholder('Sin asignar'),
                TextColumn::make('estatus')->label('Estatus')->badge(),
            ])
            ->recordUrl(fn (Evento $r) => EventoResource::getUrl('view', ['record' => $r]))
            ->emptyStateHeading('Sin eventos programados')->emptyStateDescription('Programa el siguiente desde Agenda.');
    }
}
