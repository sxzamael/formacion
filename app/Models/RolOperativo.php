<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Rol del RAF (idRolParticipante) y el renglón del PAEF en que cuenta. */
class RolOperativo extends Model
{
    use RegistraBitacora;

    protected $table = 'roles_operativos';

    protected $guarded = [];

    protected static function booted(): void
    {
        // Si cambia el renglón del PAEF, se recalcula lo ya importado
        static::updated(function (self $r): void {
            if ($r->wasChanged('figura_paef_id')) {
                RafRegistro::where('id_tipo_rol_participante', $r->id_tipo_rol)->where('id_rol_participante', $r->id_rol)->update(['figura_paef_id' => $r->figura_paef_id]);
            }
        });
    }

    public function figuraPaef(): BelongsTo
    {
        return $this->belongsTo(FiguraPaef::class);
    }
}
