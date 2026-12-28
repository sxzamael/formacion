<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Coordinación de zona. La 0 son las Oficinas Estatales. */
class CoordinacionZona extends Model
{
    use RegistraBitacora;

    protected $table = 'coordinaciones_zona';

    protected $guarded = [];

    public $incrementing = false;

    public function figuras(): HasMany
    {
        return $this->hasMany(Figura::class);
    }

    /** Las cinco zonas operativas, sin contar oficinas estatales (0). */
    public static function operativas()
    {
        return static::query()->where('id', '>', 0)->where('activa', true)->orderBy('id')->get();
    }

    public static function opciones(bool $conEstatal = true): array
    {
        return static::query()->when(! $conEstatal, fn ($q) => $q->where('id', '>', 0))->orderBy('id')->pluck('nombre', 'id')->all();
    }
}
