<?php

namespace App\Filament\Resources\SeguimientoResource\Pages;

use App\Filament\Resources\EventoResource;
use App\Filament\Resources\SeguimientoResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSeguimiento extends EditRecord
{
    protected static string $resource = SeguimientoResource::class;

    protected function getHeaderActions(): array
    {
        return [...SeguimientoResource::accionesFormato(), DeleteAction::make()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return EventoResource::asegurar($data);
    }

    protected function afterSave(): void
    {
        SeguimientoResource::anotarNecesidades($this->getRecord());
    }
}
