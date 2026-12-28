<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Evento del RAF con su tema del PAEF (por reglas o asignado a mano) y su curso en línea, si lo es. */
class RafEvento extends Model
{
    use RegistraBitacora;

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

    /**
     * No cuenta para ninguna acción del PAEF hasta que se le asigne tema.
     *
     * @param  Builder<RafEvento>  $q
     */
    public function scopeSinTema(Builder $q): void
    {
        $q->whereNull('raf_eventos.tema_paef_id');
    }

    /**
     * Ya terminó y sigue programado en el RAF: sus participaciones no cuentan hasta que se cierre allá.
     *
     * @param  Builder<RafEvento>  $q
     */
    public function scopeSinCerrar(Builder $q): void
    {
        $q->where('raf_eventos.status', 1)->where('raf_eventos.fecha_fin', '<', now()->format('Y-m-d'));
    }

    /**
     * Cerrado en el RAF pero sin nadie en la lista; la inducción no lleva lista.
     *
     * @param  Builder<RafEvento>  $q
     */
    public function scopeCerradosSinLista(Builder $q): void
    {
        $q->where('raf_eventos.status', 2)
            ->where(fn (Builder $q) => $q->whereNull('raf_eventos.etapa')->orWhere('raf_eventos.etapa', '<>', 'Inducción'))
            ->whereDoesntHave('registros', fn (Builder $q) => $q->where('vigente', true)->where('rfc_participante', '<>', ''));
    }

    /**
     * La fecha de inicio cae en un año distinto al del ejercicio: suele ser un error de captura en el RAF.
     * Se compara por rangos de fecha de cada ejercicio para que funcione igual en cualquier base de datos.
     *
     * @param  Builder<RafEvento>  $q
     */
    public function scopeFechaDeOtroAnio(Builder $q): void
    {
        $ejercicios = static::query()->distinct()->pluck('ejercicio')->map(fn (mixed $anio): int => (int) $anio);

        $q->whereNotNull('raf_eventos.fecha_inicio')->where(function (Builder $q) use ($ejercicios): void {
            $q->whereRaw('1 = 0');
            foreach ($ejercicios as $anio) {
                $q->orWhere(fn (Builder $q) => $q->where('raf_eventos.ejercicio', $anio)
                    ->where(fn (Builder $q) => $q->where('raf_eventos.fecha_inicio', '<', "{$anio}-01-01")->orWhere('raf_eventos.fecha_inicio', '>', "{$anio}-12-31")));
            }
        });
    }
}
