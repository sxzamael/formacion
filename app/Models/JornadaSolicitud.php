<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un archivo de inscripciones enviado a la Dirección Nacional.
 *
 * @property int $id
 * @property int $jornada_id
 * @property int $orden curso que se solicita: 1 o 2
 * @property int|null $user_id
 * @property int $registros
 */
class JornadaSolicitud extends Model
{
    use RegistraBitacora;

    protected $table = 'jornada_solicitudes';

    protected $guarded = [];

    protected $casts = ['orden' => 'integer', 'registros' => 'integer'];

    /** @return BelongsTo<Jornada, $this> */
    public function jornada(): BelongsTo
    {
        return $this->belongsTo(Jornada::class);
    }

    /** @return HasMany<JornadaInscripcion, $this> */
    public function inscripciones(): HasMany
    {
        return $this->hasMany(JornadaInscripcion::class);
    }
}
