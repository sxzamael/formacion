<?php

namespace App\Filament\Resources\ReglaClasificacionResource\Pages;

use App\Filament\Resources\ReglaClasificacionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class AdministrarReglaClasificacion extends ManageRecords
{
    protected static string $resource = ReglaClasificacionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Agregar')];
    }
}
