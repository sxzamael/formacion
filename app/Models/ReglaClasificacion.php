<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Regla de clasificación: texto o expresión que se busca en el nombre del evento para asignarle un tema del PAEF. */
class ReglaClasificacion extends Model
{
    use RegistraBitacora;

    protected $table = 'reglas_clasificacion';

    protected $guarded = [];

    protected $casts = ['activa' => 'boolean'];

    /** @return BelongsTo<TemaPaef, $this> */
    public function tema(): BelongsTo
    {
        return $this->belongsTo(TemaPaef::class, 'tema_paef_id');
    }
}
