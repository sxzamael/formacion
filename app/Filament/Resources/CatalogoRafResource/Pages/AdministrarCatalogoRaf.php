<?php

namespace App\Filament\Resources\CatalogoRafResource\Pages;

use App\Filament\Resources\CatalogoRafResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class AdministrarCatalogoRaf extends ManageRecords
{
    protected static string $resource = CatalogoRafResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Agregar')];
    }
}
