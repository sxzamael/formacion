<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * Jornada Nacional de Formación en Línea.
 *
 * @property int $id
 * @property int $ejercicio
 * @property int $numero
 * @property string $nombre
 * @property CarbonInterface $inscripcion_inicio
 * @property CarbonInterface $inscripcion_fin
 * @property CarbonInterface|null $inicio
 * @property CarbonInterface|null $fin
 * @property int $max_cursos
 * @property string|null $logo
 * @property string|null $imagen
 * @property string|null $color
 * @property string|null $color_fondo
 * @property string|null $bienvenida
 * @property string|null $invitacion_asunto
 * @property string|null $invitacion_mensaje
 * @property array<int|string, string|null>|null $mensajes_zona
 */
class Jornada extends Model
{
    use RegistraBitacora;

    protected $table = 'jornadas';

    protected $guarded = [];

    protected $attributes = ['max_cursos' => 2];

    protected $casts = ['inscripcion_inicio' => 'date', 'inscripcion_fin' => 'date', 'inicio' => 'date', 'fin' => 'date', 'ejercicio' => 'integer', 'numero' => 'integer', 'max_cursos' => 'integer', 'mensajes_zona' => 'array'];

    public const ASUNTO = 'Inscríbete a la {jornada}';

    public const MENSAJE = "Hola, {nombre}:\n\nDesde {zona} te invitamos a la {jornada}. La inscripción está abierta del {fecha_inicio} al {fecha_limite}.\n\nPuedes elegir entre estos cursos:\n{cursos}\n\nPara inscribirte entra a {enlace} con tu RFC y tu CURP.\n\n{mensaje_zona}\n\nSaludos,\n{formador}";

    /** Campos propios de la invitación, además de los de cualquier correo a figuras. */
    public const CAMPOS_INVITACION = [
        '{jornada}' => 'Nombre de la jornada', '{enlace}' => 'Página de inscripción', '{fecha_inicio}' => 'Inicio de la inscripción',
        '{fecha_limite}' => 'Último día para inscribirse', '{cursos}' => 'Lista de cursos', '{mensaje_zona}' => 'Texto de la coordinación de la figura',
    ];

    /** Texto de bienvenida de la página cuando la jornada no trae el suyo. */
    public const BIENVENIDA = '¡Sigue aprendiendo! En la {jornada} puedes elegir hasta {max_cursos} cursos en línea para fortalecer tu labor como figura educativa. Tienes hasta el {fecha_limite} para inscribirte.';

    /** Campos que se pueden usar en el texto de bienvenida. */
    public const CAMPOS_PAGINA = [
        '{jornada}' => 'Nombre de la jornada', '{fecha_inicio}' => 'Inicio de la inscripción', '{fecha_limite}' => 'Último día para inscribirse',
        '{max_cursos}' => 'Cursos por figura', '{total_cursos}' => 'Cursos que se ofrecen',
    ];

    /** @return BelongsToMany<Curso, $this> */
    public function cursos(): BelongsToMany
    {
        return $this->belongsToMany(Curso::class, 'curso_jornada')->orderBy('cursos.orden');
    }

    /** @return HasMany<JornadaInscripcion, $this> */
    public function inscripciones(): HasMany
    {
        return $this->hasMany(JornadaInscripcion::class);
    }

    /** @return HasMany<JornadaSolicitud, $this> */
    public function solicitudes(): HasMany
    {
        return $this->hasMany(JornadaSolicitud::class);
    }

    /** Dirección pública de un archivo de la jornada (logo o imagen), o null si no tiene. */
    public function urlArchivo(?string $ruta): ?string
    {
        return $ruta ? Storage::disk('public')->url($ruta) : null;
    }

    /** Color de texto legible sobre el color principal: blanco o casi negro, el de mayor contraste. */
    public function textoSobreColor(): string
    {
        return $this->color && Apariencia::esColor($this->color) && Apariencia::contraste($this->color, '#FFFFFF') < Apariencia::contraste($this->color, '#18181B') ? '#18181B' : '#FFFFFF';
    }

    /**
     * Campos de la invitación para una figura, con el texto que escribió su coordinación de zona.
     *
     * @return array<string, string>
     */
    public function camposInvitacion(Figura $figura): array
    {
        return [
            '{jornada}' => $this->nombre, '{enlace}' => route('jornada.inscripcion'),
            '{fecha_inicio}' => $this->inscripcion_inicio->format('d/m/Y'), '{fecha_limite}' => $this->inscripcion_fin->format('d/m/Y'),
            '{cursos}' => $this->cursos->map(fn (Curso $c) => '• '.$c->nombre)->implode("\n"),
            '{mensaje_zona}' => trim((string) ($this->mensajes_zona[(string) $figura->coordinacion_zona_id] ?? '')),
        ];
    }

    /** El texto de bienvenida (el propio o el sugerido) con sus campos ya cambiados. */
    public function bienvenidaPagina(): string
    {
        return strtr(trim((string) $this->bienvenida) ?: self::BIENVENIDA, [
            '{jornada}' => $this->nombre, '{fecha_inicio}' => $this->inscripcion_inicio->translatedFormat('j \d\e F'),
            '{fecha_limite}' => $this->inscripcion_fin->translatedFormat('l j \d\e F'), '{max_cursos}' => (string) $this->max_cursos,
            '{total_cursos}' => (string) $this->cursos()->count(),
        ]);
    }

    /** Periodo de inscripción en palabras: «del martes 22 al sábado 26 de diciembre de 2026». */
    public function periodoInscripcion(): string
    {
        [$inicio, $fin] = [$this->inscripcion_inicio, $this->inscripcion_fin];
        $desde = match (true) {
            $inicio->year !== $fin->year => $inicio->translatedFormat('l j \d\e F \d\e Y'),
            $inicio->month !== $fin->month => $inicio->translatedFormat('l j \d\e F'),
            default => $inicio->translatedFormat('l j'),
        };

        return "del {$desde} al ".$fin->translatedFormat('l j \d\e F \d\e Y');
    }

    /** Aviso corto del plazo: cuántos días quedan, si es el último o cuándo abre. */
    public function plazo(): string
    {
        $hoy = now()->startOfDay();
        if ($hoy->lt($this->inscripcion_inicio)) {
            return 'Abre el '.$this->inscripcion_inicio->translatedFormat('j \d\e F');
        }
        if ($hoy->gt($this->inscripcion_fin)) {
            return 'Inscripción cerrada';
        }
        $dias = (int) $hoy->diffInDays($this->inscripcion_fin->copy()->startOfDay());

        return match ($dias) {
            0 => '¡Hoy es el último día!',
            1 => 'Cierra mañana',
            default => "Cierra en {$dias} días",
        };
    }

    /**
     * Portada, color y botón «Inscribirme» de los correos de invitación.
     *
     * @return array{imagen: string|null, color: string|null, enlace: string, texto_enlace: string}
     */
    public function opcionesCorreo(): array
    {
        return ['imagen' => $this->urlArchivo($this->imagen), 'color' => $this->color, 'enlace' => route('jornada.inscripcion'), 'texto_enlace' => 'Inscribirme'];
    }

    public function inscripcionAbierta(): bool
    {
        return now()->startOfDay()->betweenIncluded($this->inscripcion_inicio, $this->inscripcion_fin);
    }

    /**
     * La jornada que muestra la página pública: la abierta hoy o, para la Dirección, la que pide revisar con ?vista={id}
     * (así se ve cómo queda el logo y los colores antes de abrir la inscripción).
     */
    public static function paraPagina(?int $vista = null): ?self
    {
        $usuario = auth()->user();

        return $vista && $usuario instanceof User && $usuario->esDireccion() ? static::find($vista) : static::abierta();
    }

    /** La jornada con inscripción abierta hoy; si coinciden dos, la más reciente. */
    public static function abierta(): ?self
    {
        $hoy = now()->format('Y-m-d');

        return static::query()->whereDate('inscripcion_inicio', '<=', $hoy)->whereDate('inscripcion_fin', '>=', $hoy)->orderByDesc('inscripcion_inicio')->first();
    }
}
