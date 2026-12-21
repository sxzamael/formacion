<?php

namespace App\Filament\Resources\FiguraResource\Pages;

use App\Filament\Resources\FiguraResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditFigura extends EditRecord
{
    protected static string $resource = FiguraResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()->label('Ver historial')];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $data + ['perfil_actualizado_at' => now()];
    }

    public function getRelationManagers(): array
    {
        return [];
    }
}
