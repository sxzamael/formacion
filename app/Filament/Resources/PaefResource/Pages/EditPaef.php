<?php

namespace App\Filament\Resources\PaefResource\Pages;

use App\Filament\Resources\PaefResource;
use Filament\Resources\Pages\EditRecord;

class EditPaef extends EditRecord
{
    protected static string $resource = PaefResource::class;

    public function getTitle(): string
    {
        return 'PAEF '.$this->getRecord()->ejercicio;
    }
}
