<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum RolUsuario: string implements HasColor, HasLabel
{
    case Direccion = 'direccion';
    case Coordinador = 'coordinador';
    case Formador = 'formador';

    public function getLabel(): string
    {
        return match ($this) {
            self::Direccion => 'Dirección de Servicios Educativos',
            self::Coordinador => 'Coordinador(a) de zona',
            self::Formador => 'Formador(a)',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Direccion => 'primary',
            self::Coordinador => 'info',
            self::Formador => 'success',
        };
    }
}
