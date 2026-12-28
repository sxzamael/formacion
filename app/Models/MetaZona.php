<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Meta de una coordinación de zona por tema, renglón y trimestre (reparto de la meta estatal). */
class MetaZona extends Model
{
    use RegistraBitacora;

    protected $table = 'metas_zona';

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
