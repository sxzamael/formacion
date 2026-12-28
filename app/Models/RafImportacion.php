<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Un reporte del RAF importado: archivo, quién lo cargó y cuántos registros agregó o cambió. */
class RafImportacion extends Model
{
    protected $table = 'raf_importaciones';

    protected $guarded = [];

    protected $casts = ['avisos' => 'array'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cambios(): HasMany
    {
        return $this->hasMany(RafCambio::class);
    }
}
