<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;

/** Fecha clave del calendario de formación. */
class FechaClave extends Model
{
    use RegistraBitacora;

    protected $table = 'fechas_clave';

    protected $guarded = [];

    protected $casts = ['inicio' => 'date', 'fin' => 'date'];

    public function getRangoAttribute(): string
    {
        return $this->fin && ! $this->fin->isSameDay($this->inicio)
            ? $this->inicio->translatedFormat('j \d\e M').' al '.$this->fin->translatedFormat('j \d\e M') : $this->inicio->translatedFormat('j \d\e F');
    }
}
