<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReglaClasificacion extends Model
{
    protected $table = 'reglas_clasificacion';

    protected $guarded = [];

    protected $casts = ['activa' => 'boolean'];

    public function tema(): BelongsTo
    {
        return $this->belongsTo(TemaPaef::class, 'tema_paef_id');
    }
}
