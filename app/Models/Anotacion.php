<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Lo que el formador sabe de la figura y ningún sistema registra. */
class Anotacion extends Model
{
    use RegistraBitacora;

    protected $table = 'anotaciones';

    public const TIPOS = [
        'no_participo' => 'Por qué no ha participado', 'objetivo' => 'Objetivo para próxima formación',
        'necesidad' => 'Necesita formación en', 'interes' => 'Le gustaría recibir', 'nota' => 'Nota general',
    ];

    public const MOTIVOS = [
        'horario' => 'No le acomoda el horario', 'trabajo' => 'Trabajo u otras ocupaciones', 'conectividad' => 'Sin internet o equipo',
        'digital' => 'Dificultad con la plataforma', 'traslado' => 'Distancia o traslado', 'aviso' => 'No se enteró o no se le convocó',
        'contacto' => 'No se logró contactar', 'interes' => 'No le interesa por ahora', 'baja' => 'Dejó de colaborar', 'otro' => 'Otro',
    ];

    protected $guarded = [];

    protected $casts = ['para_fecha' => 'date', 'atendida' => 'boolean', 'tema_paef_id' => 'integer', 'curso_id' => 'integer'];

    protected static function booted(): void
    {
        static::creating(fn (self $a) => $a->user_id ??= auth()->id());
        static::saving(function (self $a): void {
            if ($a->curso_id && ! $a->tema_paef_id) {
                $a->tema_paef_id = Curso::find($a->curso_id)?->tema_paef_id;
            }
        });
    }

    public function figura(): BelongsTo
    {
        return $this->belongsTo(Figura::class);
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tema(): BelongsTo
    {
        return $this->belongsTo(TemaPaef::class, 'tema_paef_id');
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }
}
