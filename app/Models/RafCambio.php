<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Cambio de un campo relevante de un registro del RAF entre dos importaciones. */
class RafCambio extends Model
{
    protected $table = 'raf_cambios';

    protected $guarded = [];

    public function registro(): BelongsTo
    {
        return $this->belongsTo(RafRegistro::class, 'raf_registro_id');
    }
}
