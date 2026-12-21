<?php

namespace App\Models;

use App\Models\Scopes\ZonaScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Seguimiento extends Model
{
    protected $table = 'seguimientos';

    protected $guarded = [];

    public const TIPOS = [
        'visita' => 'Visita de seguimiento a círculo de estudio',
        'balance' => 'Reunión de balance educativo',
        'analisis' => 'Reunión de análisis en coordinación de zona',
    ];

    /** Aspectos de la guía de observación al círculo de estudio. */
    public const OBSERVACION = [
        'espacio' => 'Condiciones físicas del espacio', 'materiales' => 'Materiales disponibles', 'letrado' => 'Ambiente letrado',
        'planeacion' => 'Planeación de la sesión', 'actividades' => 'Actividades individuales y colaborativas', 'metodologia' => 'Aplicación metodológica',
        'avances' => 'Registro de avances', 'participacion' => 'Participación de educandos', 'aprendizajes' => 'Aprendizajes significativos',
    ];

    protected $casts = [
        'coordinacion_zona_id' => 'integer', 'formador_id' => 'integer', 'fecha' => 'date', 'fecha_compromiso' => 'date', 'archivos' => 'array', 'observacion' => 'array'];

    protected static function booted(): void
    {
        static::addGlobalScope(new ZonaScope);
    }

    public function zona(): BelongsTo
    {
        return $this->belongsTo(CoordinacionZona::class, 'coordinacion_zona_id');
    }

    public function formador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'formador_id');
    }

    public function figura(): BelongsTo
    {
        return $this->belongsTo(Figura::class);
    }

    public function evento(): BelongsTo
    {
        return $this->belongsTo(Evento::class);
    }

    public function temas(): BelongsToMany
    {
        return $this->belongsToMany(TemaPaef::class, 'seguimiento_tema');
    }
}
