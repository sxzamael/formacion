<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Evento del catálogo del RAF. */
class CatalogoRaf extends Model
{
    use RegistraBitacora;

    protected $table = 'catalogo_raf';

    protected $guarded = [];

    protected $casts = ['requiere_formador' => 'boolean', 'activo' => 'boolean'];

    public function tema(): BelongsTo
    {
        return $this->belongsTo(TemaPaef::class, 'tema_paef_id');
    }
}
