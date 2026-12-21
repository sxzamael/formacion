<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FiguraPaef extends Model
{
    protected $table = 'figuras_paef';

    protected $guarded = [];

    protected $casts = [
        'requiere_curso' => 'boolean', 'requiere_reunion' => 'boolean', 'requiere_visita' => 'boolean',
        'requiere_presencial' => 'boolean', 'es_asesoria' => 'boolean',
    ];

    public function roles(): HasMany
    {
        return $this->hasMany(RolOperativo::class);
    }
}
