<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Programa Anual Estatal de Formación de un ejercicio. Solo uno está vigente a la vez. */
class Paef extends Model
{
    use RegistraBitacora;

    protected $table = 'paefs';

    protected $guarded = [];

    protected $casts = ['observaciones_importacion' => 'array'];

    public function metas(): HasMany
    {
        return $this->hasMany(PaefMeta::class);
    }

    public function metasZona(): HasMany
    {
        return $this->hasMany(MetaZona::class);
    }

    public static function vigente(): ?self
    {
        return static::query()->orderByRaw("case when estatus = 'vigente' then 0 else 1 end")->orderByDesc('ejercicio')->first();
    }
}
