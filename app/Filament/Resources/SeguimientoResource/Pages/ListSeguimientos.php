<?php

namespace App\Filament\Resources\SeguimientoResource\Pages;

use App\Filament\Resources\SeguimientoResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListSeguimientos extends ListRecords
{
    protected static string $resource = SeguimientoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('guia')->label('Guía en blanco')->icon(Heroicon::OutlinedPrinter)->color('gray')->url(route('filament.admin.guia-observacion'))->openUrlInNewTab(),
            CreateAction::make()->label('Registrar visita o reunión'),
        ];
    }
}
