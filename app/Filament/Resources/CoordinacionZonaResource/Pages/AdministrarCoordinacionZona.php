<?php

namespace App\Filament\Resources\CoordinacionZonaResource\Pages;

use App\Filament\Resources\CoordinacionZonaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class AdministrarCoordinacionZona extends ManageRecords
{
    protected static string $resource = CoordinacionZonaResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Agregar')];
    }
}
