<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un evento (o rol) del RAF que Dirección dio por visto en un aviso de «Pendientes del RAF».
 * Se oculta lo que ya viene heredado del RAF; lo que aparezca después sigue avisándose.
 * Ocultar no cambia ningún conteo: solo deja de avisarse.
 *
 * @property int $id
 * @property string $aviso clave de {@see self::AVISOS}
 * @property int $modelo_id id del evento del RAF o, en «roles», del rol operativo
 * @property int|null $user_id quién lo ocultó
 */
class AvisoOculto extends Model
{
    protected $table = 'avisos_ocultos';

    protected $guarded = [];

    /** Avisos que se pueden ocultar. */
    public const AVISOS = [
        'roles' => 'Roles sin renglón del PAEF', 'sin_tema' => 'Eventos sin tema del PAEF', 'sin_cerrar' => 'Eventos que ya pasaron y siguen sin cerrar',
        'sin_lista' => 'Eventos cerrados sin participantes', 'otro_anio' => 'Fecha de inicio de otro año',
    ];

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Quita de la consulta lo que ya se ocultó en ese aviso.
     *
     * @param  Builder<covariant Model>  $consulta
     * @return Builder<covariant Model> la misma consulta, ya filtrada
     */
    public static function sinOcultos(Builder $consulta, string $aviso): Builder
    {
        return $consulta->whereNotIn($consulta->getModel()->getQualifiedKeyName(), static::query()->where('aviso', $aviso)->select('modelo_id'));
    }

    /**
     * Oculta todo lo que hoy marca el aviso.
     *
     * @param  Builder<covariant Model>  $consulta
     * @return int cuántos se ocultaron
     */
    public static function ocultar(string $aviso, Builder $consulta): int
    {
        $ids = static::sinOcultos($consulta->clone(), $aviso)->pluck($consulta->getModel()->getQualifiedKeyName());
        $ahora = now();
        foreach ($ids->chunk(500) as $parte) {
            static::query()->insertOrIgnore($parte->map(fn (mixed $id): array => [
                'aviso' => $aviso, 'modelo_id' => (int) $id, 'user_id' => auth()->id(), 'created_at' => $ahora, 'updated_at' => $ahora,
            ])->values()->all());
        }

        return $ids->count();
    }

    /** Vuelve a mostrar todo lo oculto de ese aviso. */
    public static function mostrar(string $aviso): int
    {
        return static::query()->where('aviso', $aviso)->delete();
    }
}
