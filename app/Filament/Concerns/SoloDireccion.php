<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;

/** Pantallas exclusivas de la Dirección de Servicios Educativos. */
trait SoloDireccion
{
    protected static function esDireccion(): bool
    {
        return (bool) auth()->user()?->esDireccion();
    }

    /** @param  array<string, mixed>  $parameters */
    public static function canAccess(array $parameters = []): bool
    {
        return self::esDireccion();
    }

    public static function canViewAny(): bool
    {
        return self::esDireccion();
    }

    public static function canCreate(): bool
    {
        return self::esDireccion();
    }

    public static function canEdit(Model $record): bool
    {
        return self::esDireccion();
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }
}
