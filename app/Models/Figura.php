<?php

namespace App\Models;

use App\Models\Scopes\ZonaScope;
use App\Support\Texto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Figura extends Model
{
    protected $table = 'figuras';

    protected $guarded = [];

    public const DIAS = ['lunes' => 'Lunes', 'martes' => 'Martes', 'miercoles' => 'Miércoles', 'jueves' => 'Jueves', 'viernes' => 'Viernes', 'sabado' => 'Sábado', 'domingo' => 'Domingo'];

    public const NIVEL_DIGITAL = ['inicial' => 'Inicial', 'basico' => 'Básico', 'intermedio' => 'Intermedio', 'avanzado' => 'Avanzado'];

    public const ESTATUS = ['sin' => 'Sin formación', 'parcial' => 'En proceso', 'completo' => 'Completo'];

    protected $casts = [
        'coordinacion_zona_id' => 'integer', 'formador_id' => 'integer',
        'fecha_nacimiento' => 'date', 'fecha_registro' => 'date', 'fecha_rol' => 'date', 'fecha_situacion' => 'date',
        'activa' => 'boolean', 'interes_replicar' => 'boolean', 'perfil_actualizado_at' => 'datetime',
        'niveles_atiende' => 'array', 'equipamiento' => 'array', 'modalidad_preferida' => 'array',
        'dias_disponibles' => 'array', 'certificaciones' => 'array', 'datos_sasa' => 'encrypted:array',
    ];

    protected $hidden = ['datos_sasa'];

    protected static function booted(): void
    {
        static::addGlobalScope(new ZonaScope);
        static::saving(function (self $f): void {
            $f->rfc = Texto::rfc($f->rfc);
            $partes = trim(implode(' ', array_filter([$f->paterno, $f->materno, $f->nombre])));
            if ($partes !== '' && $f->nombre) {
                $f->nombre_completo = $partes;
            }
        });
    }

    public function zona(): BelongsTo
    {
        return $this->belongsTo(CoordinacionZona::class, 'coordinacion_zona_id');
    }

    public function rolOperativo(): BelongsTo
    {
        return $this->belongsTo(RolOperativo::class);
    }

    public function formador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'formador_id');
    }

    public function participaciones(): HasMany
    {
        return $this->hasMany(RafRegistro::class, 'rfc_participante', 'rfc')->acreditados();
    }

    public function eventos(): BelongsToMany
    {
        return $this->belongsToMany(Evento::class, 'evento_figura')->withPivot(['asistio', 'aprobado'])->withTimestamps();
    }

    public function seguimientos(): HasMany
    {
        return $this->hasMany(Seguimiento::class);
    }

    public function temasDominio(): BelongsToMany
    {
        return $this->belongsToMany(TemaPaef::class, 'figura_tema')->withPivotValue('tipo', 'dominio')->withTimestamps();
    }

    public function anotaciones(): HasMany
    {
        return $this->hasMany(Anotacion::class);
    }

    public function constancias(): HasMany
    {
        return $this->hasMany(Constancia::class);
    }

    /** Participaciones acreditadas del ejercicio por tipo de acción: curso, reunión, visita y presencial. */
    public function scopeConEstatus(Builder $q, ?int $ejercicio = null): void
    {
        $ejercicio ??= (int) now()->year;
        $de = fn (string $accion) => fn ($p) => $p->whereHas('evento', fn ($e) => $e->where('ejercicio', $ejercicio)->whereHas('tema', fn ($t) => $t->where('accion', $accion)));
        $q->withCount([
            'participaciones as cursos' => $de('curso'),
            'participaciones as reuniones' => $de('reunion'),
            'participaciones as visitas' => $de('visita'),
            'participaciones as presenciales' => fn ($p) => $p->where('raf_registros.modalidad', 'like', '%resencial%')
                ->whereHas('evento', fn ($e) => $e->where('ejercicio', $ejercicio)->whereHas('tema', fn ($t) => $t->where('accion', 'curso'))),
        ]);
    }

    /** @return array<string, bool> acción => cumplida, solo las que exige su rol */
    public function getRequisitosAttribute(): array
    {
        $r = $this->rolOperativo?->figuraPaef;
        $req = [];
        foreach (['curso' => 'cursos', 'reunion' => 'reuniones', 'visita' => 'visitas', 'presencial' => 'presenciales'] as $accion => $campo) {
            if ($r?->{'requiere_'.$accion} ?? $accion === 'curso') {
                $req[$accion] = (int) $this->{$campo} > 0;
            }
        }

        return $req;
    }

    public function getEstatusFormacionAttribute(): string
    {
        $req = $this->requisitos;

        return match (true) {
            ! in_array(false, $req, true) => 'completo',
            ! ($req['curso'] ?? true) => 'sin',
            default => 'parcial',
        };
    }

    /**
     * Temas que conviene ofrecerle: lo marcado como objetivo, lo que necesita y lo que pidió, si aún no lo toma.
     *
     * @return list<array{tema: string, motivo: string}>
     */
    public function sugerencias(?int $ejercicio = null): array
    {
        $ejercicio ??= (int) now()->year;
        $tomados = $this->participaciones()->join('raf_eventos as e', 'e.id', '=', 'raf_registros.raf_evento_id')->where('e.ejercicio', $ejercicio)
            ->toBase()->get(['e.tema_paef_id as tema', 'e.curso_id as curso']);
        $orden = ['objetivo' => 0, 'necesidad' => 1, 'interes' => 2];
        $salida = [];
        foreach ($this->anotaciones()->with('tema', 'curso')->where('atendida', false)->whereIn('tipo', array_keys($orden))->get()->sortBy(fn ($a) => $orden[$a->tipo]) as $a) {
            $hecho = $a->curso_id ? $tomados->contains('curso', $a->curso_id) : ($a->tema_paef_id && $a->tipo !== 'objetivo' && $tomados->contains('tema', $a->tema_paef_id));
            $nombre = $a->curso?->nombre ?? $a->tema?->nombre_corto;
            if ($nombre && ! $hecho && ! isset($salida[$nombre])) {
                $salida[$nombre] = ['tema' => $nombre, 'motivo' => ['objetivo' => 'Marcado como objetivo', 'necesidad' => 'Necesidad detectada', 'interes' => 'Lo pidió'][$a->tipo]];
            }
        }

        return array_values($salida);
    }
}
