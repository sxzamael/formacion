<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Constancia de un curso en línea (libro BD FORMACIÓN, hoja JORNADAS). Cuenta como curso ya tomado aunque falte registrarlo en el RAF. */
class Constancia extends Model
{
    protected $guarded = [];

    protected $casts = ['fecha' => 'date'];

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    public function figura(): BelongsTo
    {
        return $this->belongsTo(Figura::class);
    }
}
