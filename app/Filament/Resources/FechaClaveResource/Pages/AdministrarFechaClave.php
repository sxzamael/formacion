<?php

namespace App\Filament\Resources\FechaClaveResource\Pages;

use App\Filament\Resources\FechaClaveResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class AdministrarFechaClave extends ManageRecords
{
    protected static string $resource = FechaClaveResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Agregar')];
    }
}
