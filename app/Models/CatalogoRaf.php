<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatalogoRaf extends Model
{
    protected $table = 'catalogo_raf';

    protected $guarded = [];

    protected $casts = ['requiere_formador' => 'boolean', 'activo' => 'boolean'];

    public function tema(): BelongsTo
    {
        return $this->belongsTo(TemaPaef::class, 'tema_paef_id');
    }
}
