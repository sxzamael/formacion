<?php

namespace App\Models\Concerns;

use App\Models\Bitacora;
use Illuminate\Database\Eloquent\Model;

/** Anota en la bitácora cada alta, edición y borrado del modelo, con los valores anteriores y nuevos. */
trait RegistraBitacora
{
    public static function bootRegistraBitacora(): void
    {
        static::created(fn (Model $modelo) => Bitacora::deModelo('creo', $modelo));
        static::updated(fn (Model $modelo) => Bitacora::deModelo('edito', $modelo));
        static::deleted(fn (Model $modelo) => Bitacora::deModelo('borro', $modelo));
    }
}
