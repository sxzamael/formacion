<?php

namespace App\Filament\Resources\RolOperativoResource\Pages;

use App\Filament\Resources\RolOperativoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class AdministrarRolOperativo extends ManageRecords
{
    protected static string $resource = RolOperativoResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Agregar')];
    }
}
