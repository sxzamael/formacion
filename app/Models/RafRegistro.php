<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Participación de una persona en un evento del RAF. Cuenta para las metas si está vigente, el evento cerró y la persona aprobó. */
class RafRegistro extends Model
{
    protected $table = 'raf_registros';

    protected $guarded = [];

    protected $casts = [
        'fecha_inicio' => 'date', 'fecha_fin' => 'date', 'fecha_situacion' => 'date', 'f_alta' => 'date',
        'fecha_registro' => 'datetime', 'fmodifica' => 'datetime', 'vigente' => 'boolean',
    ];

    public function evento(): BelongsTo
    {
        return $this->belongsTo(RafEvento::class, 'raf_evento_id');
    }

    public function figura(): BelongsTo
    {
        return $this->belongsTo(Figura::class, 'rfc_participante', 'rfc');
    }

    /** Regla oficial: cuenta solo el evento cerrado con participante aprobado. */
    public function scopeAcreditados(Builder $q): void
    {
        $q->where('raf_registros.vigente', true)->where('raf_registros.status', 2)
            ->where('raf_registros.aprobado', 1)->where('raf_registros.rfc_participante', '<>', '');
    }
}
