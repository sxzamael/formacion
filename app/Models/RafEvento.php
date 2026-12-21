<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RafEvento extends Model
{
    protected $table = 'raf_eventos';

    protected $guarded = [];

    public const STATUS = [1 => 'Programado', 2 => 'Cerrado', 9 => 'Cancelado'];

    protected $casts = ['fecha_inicio' => 'date', 'fecha_fin' => 'date', 'tema_manual' => 'boolean'];

    public function tema(): BelongsTo
    {
        return $this->belongsTo(TemaPaef::class, 'tema_paef_id');
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    public function zona(): BelongsTo
    {
        return $this->belongsTo(CoordinacionZona::class, 'coordinacion_zona_id');
    }

    public function registros(): HasMany
    {
        return $this->hasMany(RafRegistro::class);
    }
}
