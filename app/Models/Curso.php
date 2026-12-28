<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use App\Support\Texto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/** Curso en línea; su patrón lo reconoce en los nombres de eventos del RAF y en las constancias. */
class Curso extends Model
{
    use RegistraBitacora;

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

    /** @return BelongsTo<TemaPaef, $this> */
    public function tema(): BelongsTo
    {
        return $this->belongsTo(TemaPaef::class, 'tema_paef_id');
    }

    public static function olvidar(): void
    {
        self::$todos = null;
    }
}
