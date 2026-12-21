<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaefMeta extends Model
{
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
