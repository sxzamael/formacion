<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Reporte de avances del PAEF al cierre de un mes, con el formato de la Dirección Nacional («Formato para modificar metas»).
 * Las metas y los logros se calculan al momento; aquí solo se guarda lo que escribe la Dirección:
 * la meta modificada que propone por tema, la justificación y quién elabora y autoriza.
 *
 * @property int $id
 * @property int $paef_id
 * @property int $mes
 * @property CarbonImmutable $fecha
 * @property bool $por_mes
 * @property array<int|string, int>|null $metas_modificadas
 * @property string|null $justificacion
 * @property string|null $elaboro_nombre
 * @property string|null $elaboro_cargo
 * @property string|null $autorizo_nombre
 * @property string|null $autorizo_cargo
 * @property int|null $user_id
 */
class ReporteAvance extends Model
{
    use RegistraBitacora;

    protected $table = 'reportes_avance';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'por_mes' => 'boolean', 'metas_modificadas' => 'array', 'mes' => 'integer', 'paef_id' => 'integer'];
    }

    /** @return BelongsTo<Paef, $this> */
    public function paef(): BelongsTo
    {
        return $this->belongsTo(Paef::class);
    }
}
