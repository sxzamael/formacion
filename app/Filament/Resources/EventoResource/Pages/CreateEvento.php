<?php

namespace App\Filament\Resources\EventoResource\Pages;

use App\Enums\EstatusEvento;
use App\Filament\Resources\EventoResource;
use App\Models\Evento;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateEvento extends CreateRecord
{
    protected static string $resource = EventoResource::class;

    protected static ?string $title = 'Programar evento';

    protected static bool $canCreateAnother = false;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return EventoResource::asegurar($data);
    }

    protected function afterCreate(): void
    {
        $e = $this->getRecord();
        $choque = $e->formador_id ? Evento::where('formador_id', $e->formador_id)->whereKeyNot($e->id)->where('estatus', '<>', EstatusEvento::Cancelado)
            ->whereDate('fecha_inicio', '<=', $e->fecha_fin)->whereDate('fecha_fin', '>=', $e->fecha_inicio)->first() : null;
        if ($choque) {
            Notification::make()->warning()->title('Revisa la agenda')->body("Quien imparte ya tiene «{$choque->nombre}» en esas fechas.")->persistent()->send();
        }
    }

    protected function getRedirectUrl(): string
    {
        return EventoResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
