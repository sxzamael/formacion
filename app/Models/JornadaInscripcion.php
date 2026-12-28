<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un curso de una figura en una jornada. orden 1 es el primer curso; el 2 se solicita al concluir el 1.
 *
 * @property int $id
 * @property int $jornada_id
 * @property int $figura_id
 * @property int $curso_id
 * @property int $orden
 * @property string|null $correo
 * @property string $origen figura (se inscribió en línea) o panel (la inscribió DSE)
 * @property int|null $user_id
 * @property int|null $jornada_solicitud_id
 */
class JornadaInscripcion extends Model
{
    use RegistraBitacora;

    public const ORIGENES = ['figura' => 'En línea', 'panel' => 'DSE'];

    protected $table = 'jornada_inscripciones';

    protected $guarded = [];

    protected $casts = ['orden' => 'integer'];

    /** @return BelongsTo<Jornada, $this> */
    public function jornada(): BelongsTo
    {
        return $this->belongsTo(Jornada::class);
    }

    /** @return BelongsTo<Figura, $this> */
    public function figura(): BelongsTo
    {
        return $this->belongsTo(Figura::class)->withoutGlobalScopes();
    }

    /** @return BelongsTo<Curso, $this> */
    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    /** @return BelongsTo<JornadaSolicitud, $this> */
    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(JornadaSolicitud::class, 'jornada_solicitud_id');
    }

    public function yaSolicitada(): bool
    {
        return $this->jornada_solicitud_id !== null;
    }
}
