<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FechaClave extends Model
{
    protected $table = 'fechas_clave';

    protected $guarded = [];

    protected $casts = ['inicio' => 'date', 'fin' => 'date'];

    public function getRangoAttribute(): string
    {
        return $this->fin && ! $this->fin->isSameDay($this->inicio)
            ? $this->inicio->translatedFormat('j \d\e M').' al '.$this->fin->translatedFormat('j \d\e M') : $this->inicio->translatedFormat('j \d\e F');
    }
}
