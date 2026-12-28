<?php

namespace App\Filament\Resources\FiguraResource\Pages;

use App\Enums\RolUsuario;
use App\Filament\Resources\FiguraResource;
use App\Filament\Resources\UserResource;
use App\Models\Figura;
use App\Models\User;
use App\Services\CorreoFiguras;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rules\Password;

class ViewFigura extends ViewRecord
{
    protected static string $resource = FiguraResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('acceso')->label('Dar acceso al sistema')->icon(Heroicon::OutlinedKey)->color('gray')
                ->visible(fn (Figura $record) => auth()->user()->esDireccion() && $record->coordinacion_zona_id !== null && ! User::where('figura_id', $record->id)->exists())
                ->fillForm(fn (Figura $record) => ['email' => $record->email, 'rol' => RolUsuario::Formador->value])
                ->schema([
                    TextInput::make('email')->label('Correo para iniciar sesión')->email()->required()->maxLength(255)->unique('users', 'email', ignoreRecord: false),
                    Select::make('rol')->options([RolUsuario::Formador->value => RolUsuario::Formador->getLabel(), RolUsuario::Coordinador->value => RolUsuario::Coordinador->getLabel()])->required(),
                    TextInput::make('password')->label('Contraseña temporal')->password()->revealable()->required()->rule(Password::default())->helperText('Podrá cambiarla en Configuración → Seguridad.'),
                ])
                ->action(function (Figura $record, array $data): void {
                    UserResource::guardar($data + ['name' => $record->nombre_completo, 'figura_id' => $record->id, 'coordinacion_zona_id' => $record->coordinacion_zona_id]);
                    Notification::make()->success()->title('Cuenta creada')->send();
                }),
            Action::make('correo')->label('Enviar correo')->icon(Heroicon::OutlinedEnvelope)->color('gray')
                ->visible(fn (Figura $record) => $record->estaDisponible() && CorreoFiguras::tieneCorreo($record))
                ->modalHeading(fn (Figura $record) => 'Correo a '.$record->nombre_completo)->modalDescription(fn (Figura $record) => "Se envía a {$record->email}. Si responde, la respuesta te llega a ti.")
                ->schema(FiguraResource::camposCorreo())->modalSubmitActionLabel('Enviar')
                ->action(fn (Figura $record, array $data) => FiguraResource::enviarCorreo([$record], $data)),
            FiguraResource::accionEstatusOperativo(),
            EditAction::make()->label('Editar perfil'),
        ];
    }

    public function getTitle(): string
    {
        return $this->getRecord()->nombre_completo;
    }
}
