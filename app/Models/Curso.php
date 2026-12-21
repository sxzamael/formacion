<?php

namespace App\Models;

use App\Support\Texto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Curso extends Model
{
    protected $guarded = [];

    private static ?Collection $todos = null;

    public static function reconocer(?string $texto): ?self
    {
        self::$todos ??= static::orderBy('orden')->get();
        $n = Texto::normalizar($texto);

        return $n === '' ? null : self::$todos->first(fn (self $c) => preg_match('/'.$c->patron.'/', $n) === 1);
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::$todos = null);
        static::deleted(fn () => self::$todos = null);
    }

    public static function olvidar(): void
    {
        self::$todos = null;
    }
}
