<?php

namespace App\Models;

use App\Enums\EstatusEvento;
use App\Models\Concerns\RegistraBitacora;
use App\Models\Scopes\ZonaScope;
use App\Support\Texto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/** Evento programado en la agenda. Se confirma con el RAF por su clave de evento. */
class Evento extends Model
{
    use RegistraBitacora;

    protected $table = 'eventos';

    protected $guarded = [];

    public const TIPOS = ['Curso', 'Taller', 'Autoformación', 'Reunión de balance en CZ', 'Reunión Estatal'];

    public const MODALIDADES = ['Presencial', 'A distancia', 'Mixta (Presencial-a distancia)', 'Autoformación'];

    public const EVIDENCIAS = [
        'asistencia' => 'Lista de asistencia firmada', 'planeacion' => 'Planeación didáctica', 'agenda' => 'Agenda del evento',
        'evaluaciones' => 'Evaluaciones de participantes', 'informe' => 'Informe del formador', 'fotografias' => 'Fotografías',
    ];

    protected $casts = [
        'coordinacion_zona_id' => 'integer', 'formador_id' => 'integer',
        'fecha_inicio' => 'date', 'fecha_fin' => 'date', 'evidencias' => 'array', 'archivos' => 'array',
        'estatus' => EstatusEvento::class,
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new ZonaScope(incluirEstatales: true));
        static::creating(fn (self $e) => $e->creado_por ??= auth()->id());
        static::saving(function (self $e): void {
            $e->nombre = Texto::normalizar($e->nombre);
            $e->clave_raf = Str::upper(trim((string) $e->clave_raf)) ?: null;
            if ($e->clave_raf && ! in_array($e->estatus, [EstatusEvento::Conciliado, EstatusEvento::Cancelado], true)) {
                $e->estatus = EstatusEvento::Capturado;
            }
            if ($e->clave_raf && $e->estatus !== EstatusEvento::Cancelado && RafEvento::where('clave', $e->clave_raf)->exists()) {
                $e->estatus = EstatusEvento::Conciliado;
            }
        });
    }

    public function zona(): BelongsTo
    {
        return $this->belongsTo(CoordinacionZona::class, 'coordinacion_zona_id');
    }

    public function formador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'formador_id');
    }

    public function tema(): BelongsTo
    {
        return $this->belongsTo(TemaPaef::class, 'tema_paef_id');
    }

    public function catalogo(): BelongsTo
    {
        return $this->belongsTo(CatalogoRaf::class, 'catalogo_raf_id');
    }

    public function rafEvento(): BelongsTo
    {
        return $this->belongsTo(RafEvento::class, 'clave_raf', 'clave');
    }

    public function figuras(): BelongsToMany
    {
        return $this->belongsToMany(Figura::class, 'evento_figura')->withPivot(['asistio', 'aprobado'])->withTimestamps();
    }
}
