<?php

namespace App\Filament\Resources\TemaPaefResource\Pages;

use App\Filament\Resources\TemaPaefResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class AdministrarTemaPaef extends ManageRecords
{
    protected static string $resource = TemaPaefResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Agregar')];
    }
}
