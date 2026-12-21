<?php

namespace App\Filament\Resources\SeguimientoResource\Pages;

use App\Filament\Resources\EventoResource;
use App\Filament\Resources\SeguimientoResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSeguimiento extends CreateRecord
{
    protected static string $resource = SeguimientoResource::class;

    protected static ?string $title = 'Registrar visita o reunión';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return EventoResource::asegurar($data);
    }

    protected function afterCreate(): void
    {
        SeguimientoResource::anotarNecesidades($this->getRecord());
    }
}
