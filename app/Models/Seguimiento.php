<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use App\Models\Scopes\ZonaScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Visita de seguimiento a un círculo de estudio o reunión de balance o análisis. La visita sigue la «Guía de observación» oficial. */
class Seguimiento extends Model
{
    use RegistraBitacora;

    protected $table = 'seguimientos';

    protected $guarded = [];

    public const TIPOS = [
        'visita' => 'Visita de seguimiento a círculo de estudio',
        'balance' => 'Reunión de balance educativo',
        'analisis' => 'Reunión de análisis en coordinación de zona',
    ];

    /** Quiénes más pueden estar presentes, además de quien la realizó. Van en participantes: [{tipo, nombre, cargo}]. */
    public const PARTICIPANTES = [
        'coordinador_zona' => 'Coordinador(a) de zona', 'tecnico_docente' => 'Técnico(a) docente', 'formador' => 'Persona formadora',
        'dse' => 'Personal de la DSE', 'institucional' => 'Personal institucional', 'otro' => 'Otra persona',
    ];

    /**
     * Conceptos de la «Guía de observación para la visita al círculo de estudio» (formato oficial), por apartado.
     * Cada uno se marca Sí o No y puede llevar una observación: observacion.items.{clave} y observacion.notas.{clave}.
     */
    public const GUIA = [
        'Espacio de la sesión y materiales' => [
            'espacio' => 'Espacio suficientemente amplio, con luz, mobiliario adecuado, pizarrón.',
            'plan_sesion' => 'La persona asesora cuenta con el plan de sesión, con tiempos y actividades, y lo utiliza para el desarrollo de la asesoría.',
            'modulo' => 'Las personas educandas cuentan con su módulo y trabajan con sus materiales.',
            'cuadernos' => 'Cuentan con cuadernos, hojas u otros materiales para escribir.',
            'letrado' => 'Se observa un ambiente letrado que apoya los procesos de alfabetización y aprendizaje de las personas educandas.',
        ],
        'Actividades de la sesión' => [
            'bienvenida' => 'Saluda, da la bienvenida a las personas educandas y realiza una dinámica de presentación, si es necesario.',
            'objetivos' => 'Comenta con las personas educandas los objetivos de la sesión, incluyendo las actividades de asesoría individual y las actividades colectivas.',
        ],
        'Asesoría individual' => [
            'revisa_tema' => 'Invita a las personas educandas a revisar el contenido del tema de su módulo educativo, a revisar si tiene relación con alguna problemática de su vida cotidiana, y obtener mayor información con los asistentes al círculo de estudio.',
            'autoevaluacion' => 'Logra que las personas se apropien y tomen conciencia de sus propios procesos de aprendizaje, establezcan metas, avances y se autoevalúen.',
            'significativos' => 'Asesora para que las personas construyan aprendizajes significativos nuevos, a partir de los conocimientos que ya tienen y de la aplicación práctica en proyectos de su módulo.',
        ],
        'Actividades colaborativas' => [
            'prepara_colaborativas' => 'Prepara actividades en su plan de sesión para que los integrantes del círculo de estudio participen colaborativamente, señalando temas, dinámicas y resultados.',
            'ambiente' => 'Promueve un ambiente de respeto y cordialidad, así como de participación constante, en el que las personas educandas pueden dialogar para compartir información y resolver problemas.',
            'conduce' => 'Conduce las actividades colaborativas, planteando los problemas de aprendizaje y fomentando la colaboración para su resolución.',
            'exposicion' => 'Promueve la exposición de resultados del aprendizaje en equipo, apoyándose en las actividades de los módulos, los proyectos y dinámicas pertinentes.',
        ],
    ];

    /**
     * Valoración de la persona asesora (coevaluación): un criterio por aspecto, del 1 (por fortalecer) al 3 (logrado),
     * en observacion.valoracion.{aspecto}, con sus recomendaciones en observacion.recomendaciones.{aspecto}.
     */
    public const VALORACION = [
        'espacio' => ['Espacio y materiales', [
            1 => 'El espacio no tiene la capacidad para el círculo de estudio, no presenta un ambiente propicio para el aprendizaje y hacen falta materiales didácticos.',
            2 => 'Se cuenta con algunos de los elementos necesarios para las sesiones del círculo de estudio, pero hace falta mejorar algunos.',
            3 => 'Cuenta con suficiente espacio, ambiente para el aprendizaje y materiales educativos.',
        ]],
        'individual' => ['Asesoría individual', [
            1 => 'Solo proporciona respuestas, sin brindar explicaciones, no promueve la toma de conciencia y el análisis y reflexión de los temas.',
            2 => 'Orienta de manera general al educando, no fomenta su propia construcción de aprendizajes y la reflexión sobre su propio proceso de aprendizaje.',
            3 => 'Proporciona asesoría para que la persona educanda resuelva la problemática de estudio y promueve la reflexión sobre sus propios aprendizajes.',
        ]],
        'colectiva' => ['Asesoría colectiva', [
            1 => 'No realiza actividades de aprendizaje colaborativo, se limita a brindar acciones de asesoría individual.',
            2 => 'Efectúa algunas actividades y dinámicas para ciertos momentos en la sesión, sobre todo bienvenida o cierre.',
            3 => 'Planea, realiza y evalúa actividades y dinámicas de aprendizaje colaborativo, fomentando la participación de las personas de todos los niveles en su círculo de estudio.',
        ]],
    ];

    /** Etiquetas de los aspectos de la versión anterior del formulario, para mostrar visitas ya capturadas. */
    public const OBSERVACION_ANTERIOR = [
        'espacio' => 'Condiciones físicas del espacio', 'materiales' => 'Materiales disponibles', 'letrado' => 'Ambiente letrado',
        'planeacion' => 'Planeación de la sesión', 'actividades' => 'Actividades individuales y colaborativas', 'metodologia' => 'Aplicación metodológica',
        'avances' => 'Registro de avances', 'participacion' => 'Participación de educandos', 'aprendizajes' => 'Aprendizajes significativos',
    ];

    protected $casts = [
        'coordinacion_zona_id' => 'integer', 'formador_id' => 'integer', 'fecha' => 'date', 'fecha_compromiso' => 'date', 'archivos' => 'array', 'observacion' => 'array', 'necesidades' => 'array', 'participantes' => 'array',
        'educandos' => 'integer', 'educandos_alfabetizacion' => 'integer', 'educandos_primaria' => 'integer', 'educandos_secundaria' => 'integer'];

    protected static function booted(): void
    {
        static::addGlobalScope(new ZonaScope);
        // En una visita, los temas de «Necesidades de formación identificadas» alimentan la relación temas (reportes y sugerencias)
        static::saved(function (self $s): void {
            if ($s->tipo === 'visita' && ($s->wasRecentlyCreated || $s->wasChanged('necesidades'))) {
                $s->temas()->sync(collect($s->necesidades ?? [])->pluck('tema_paef_id')->filter()->map(fn (mixed $id): int => (int) $id)->unique()->values()->all());
            }
        });
    }

    /** Observación de la versión anterior del formulario (aspecto => si|parcial|no), sin el formato de la guía oficial. */
    public function esObservacionAnterior(): bool
    {
        return array_intersect_key($this->observacion ?? [], self::OBSERVACION_ANTERIOR) !== [] && ! isset($this->observacion['items']);
    }

    /**
     * Quienes acompañaron, ya listos para mostrar y firmar (sin renglones vacíos).
     *
     * @return list<array{nombre: string, tipo: string, cargo: string}>
     */
    public function participantesListos(): array
    {
        $lista = [];
        foreach ($this->participantes ?? [] as $p) {
            $nombre = trim((string) ($p['nombre'] ?? ''));
            if ($nombre !== '') {
                $lista[] = ['nombre' => $nombre, 'tipo' => self::PARTICIPANTES[$p['tipo'] ?? ''] ?? self::PARTICIPANTES['otro'], 'cargo' => trim((string) ($p['cargo'] ?? ''))];
            }
        }

        return $lista;
    }

    /** Nombre del archivo de Word: tipo, fecha y persona visitada o zona. */
    public function nombreDocumento(): string
    {
        $tipo = ['visita' => 'Visita de seguimiento', 'balance' => 'Reunión de balance', 'analisis' => 'Reunión de análisis'][$this->tipo] ?? 'Seguimiento';
        $quien = $this->tipo === 'visita' ? $this->figura?->nombre_completo : $this->zona?->nombre;

        return str_replace(['/', '\\', ':', '"'], '-', trim("{$tipo} {$this->fecha->format('Y-m-d')} ".($quien ?? ''))).'.doc';
    }

    /** @return BelongsTo<CoordinacionZona, $this> */
    public function zona(): BelongsTo
    {
        return $this->belongsTo(CoordinacionZona::class, 'coordinacion_zona_id');
    }

    /** @return BelongsTo<User, $this> */
    public function formador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'formador_id');
    }

    /** @return BelongsTo<Figura, $this> */
    public function figura(): BelongsTo
    {
        return $this->belongsTo(Figura::class);
    }

    /** @return BelongsTo<Evento, $this> */
    public function evento(): BelongsTo
    {
        return $this->belongsTo(Evento::class);
    }

    /** @return BelongsToMany<TemaPaef, $this> */
    public function temas(): BelongsToMany
    {
        return $this->belongsToMany(TemaPaef::class, 'seguimiento_tema');
    }
}
