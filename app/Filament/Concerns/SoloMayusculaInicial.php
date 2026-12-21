<?php

namespace App\Filament\Concerns;

/** "Figuras educativas" en vez de "Figuras Educativas", que es la regla del inglés. */
trait SoloMayusculaInicial
{
    public static function getTitleCaseModelLabel(): string
    {
        return static::inicial(static::getModelLabel());
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return static::inicial(static::getPluralModelLabel());
    }

    protected static function inicial(string $t): string
    {
        return mb_strtoupper(mb_substr($t, 0, 1)).mb_substr($t, 1);
    }
}
