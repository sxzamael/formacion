<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Ciclo de un evento de la agenda: se programa, se realiza, se captura en el RAF y se confirma al importar el reporte (o se cancela). */
enum EstatusEvento: string implements HasColor, HasLabel
{
    case Programado = 'programado';
    case Realizado = 'realizado';
    case Capturado = 'capturado';
    case Conciliado = 'conciliado';
    case Cancelado = 'cancelado';

    public function getLabel(): string
    {
        return match ($this) {
            self::Programado => 'Programado',
            self::Realizado => 'Realizado, falta capturar en RAF',
            self::Capturado => 'Capturado en RAF',
            self::Conciliado => 'Confirmado con reporte RAF',
            self::Cancelado => 'Cancelado',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Programado => 'info',
            self::Realizado => 'warning',
            self::Capturado => 'primary',
            self::Conciliado => 'success',
            self::Cancelado => 'gray',
        };
    }
}
