<?php

namespace App\Filament\Resources\FiguraResource\Pages;

use App\Filament\Resources\FiguraResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFigura extends CreateRecord
{
    protected static string $resource = FiguraResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! auth()->user()->esDireccion()) {
            $data['coordinacion_zona_id'] = auth()->user()->coordinacion_zona_id;
        }

        return $data + ['origen' => 'manual', 'perfil_actualizado_at' => now()];
    }
}
