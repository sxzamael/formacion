<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Meta estatal del Anexo 1 por tema, renglón y trimestre (trimestre 0 = meta anual sin calendarizar). */
class PaefMeta extends Model
{
    use RegistraBitacora;

    protected $table = 'paef_metas';

    protected $guarded = [];

    public function paef(): BelongsTo
    {
        return $this->belongsTo(Paef::class);
    }

    public function tema(): BelongsTo
    {
        return $this->belongsTo(TemaPaef::class, 'tema_paef_id');
    }

    public function figuraPaef(): BelongsTo
    {
        return $this->belongsTo(FiguraPaef::class);
    }
}
