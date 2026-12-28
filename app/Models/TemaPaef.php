<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;

/** Tema del PAEF: apartado (nacional, estatal, acompañamiento, certificación) y acción con que se cuenta. */
class TemaPaef extends Model
{
    use RegistraBitacora;

    protected $table = 'temas_paef';

    protected $guarded = [];

    public const APARTADOS = [
        'nacional' => 'Formación nacional',
        'estatal' => 'Formación estatal',
        'acompanamiento' => 'Acompañamiento',
        'certificacion' => 'Certificación ECE',
    ];

    protected $casts = ['con_meta' => 'boolean'];

    public function getEtiquetaAttribute(): string
    {
        return $this->codigo.' · '.$this->nombre_corto;
    }

    public static function opciones(?array $apartados = null): array
    {
        return static::query()->when($apartados, fn ($q) => $q->whereIn('apartado', $apartados))
            ->orderBy('orden')->get()->mapWithKeys(fn (self $t) => [$t->id => $t->etiqueta])->all();
    }
}
