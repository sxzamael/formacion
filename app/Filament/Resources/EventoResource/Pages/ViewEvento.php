<?php

namespace App\Filament\Resources\EventoResource\Pages;

use App\Filament\Resources\EventoResource;
use App\Models\Evento;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewEvento extends ViewRecord
{
    protected static string $resource = EventoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EventoResource::accionRealizado(), EventoResource::accionFicha(),
            Action::make('lista')->label('Lista de asistencia')->icon(Heroicon::OutlinedPrinter)->color('gray')->url(fn (Evento $record) => route('filament.admin.lista-asistencia', $record))->openUrlInNewTab(),
            EditAction::make(),
        ];
    }

    public function getTitle(): string
    {
        return $this->getRecord()->nombre;
    }
}
