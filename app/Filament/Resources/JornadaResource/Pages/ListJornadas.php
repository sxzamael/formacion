<?php

namespace App\Filament\Resources\JornadaResource\Pages;

use App\Filament\Resources\JornadaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListJornadas extends ListRecords
{
    protected static string $resource = JornadaResource::class;

    public function getSubheading(): string
    {
        return 'Las figuras se inscriben en '.route('jornada.inscripcion').' con su RFC y su CURP mientras la inscripción esté abierta.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nueva jornada')];
    }
}
