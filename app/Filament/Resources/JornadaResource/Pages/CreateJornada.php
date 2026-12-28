<?php

namespace App\Filament\Resources\JornadaResource\Pages;

use App\Filament\Resources\JornadaResource;
use Filament\Resources\Pages\CreateRecord;

class CreateJornada extends CreateRecord
{
    protected static string $resource = JornadaResource::class;

    protected static bool $canCreateAnother = false;
}
