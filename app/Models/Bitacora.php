<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;

/**
 * Bitácora de movimientos: quién entró, qué registro cambió (con el valor anterior y el nuevo),
 * qué archivos importó y qué reportes descargó. Solo se escribe; nadie la edita desde el sistema.
 *
 * Los cambios de los modelos con {@see Concerns\RegistraBitacora} se anotan solos. Durante una importación
 * se pausa ({@see self::sinRegistro()}) para dejar un solo renglón con el resumen en lugar de miles.
 * Los renglones con más de `sefe.bitacora_dias` días se borran con `php artisan model:prune`.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $accion
 * @property string|null $modelo
 * @property int|null $modelo_id
 * @property string $descripcion
 * @property array<string, mixed>|null $cambios
 * @property string|null $ip
 * @property CarbonImmutable|null $created_at
 * @property-read User|null $usuario
 */
class Bitacora extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    protected $table = 'bitacora';

    protected $guarded = [];

    public const ACCIONES = [
        'entro' => 'Entró', 'salio' => 'Salió', 'fallo' => 'Intento fallido', 'creo' => 'Creó', 'edito' => 'Editó', 'borro' => 'Borró',
        'importo' => 'Importó', 'descargo' => 'Descargó', 'permiso' => 'Cambió permisos', 'envio' => 'Envió correos', 'aviso' => 'Ocultó o mostró avisos',
    ];

    /** Nombre que se muestra para cada modelo registrado. */
    public const MODELOS = [
        Anotacion::class => 'Anotación', Apariencia::class => 'Apariencia', CatalogoRaf::class => 'Catálogo RAF', CoordinacionZona::class => 'Coordinación de zona',
        Curso::class => 'Curso', Evento::class => 'Evento de la agenda', FechaClave::class => 'Fecha clave', Figura::class => 'Figura',
        FiguraPaef::class => 'Renglón del PAEF', Jornada::class => 'Jornada', JornadaInscripcion::class => 'Inscripción a jornada', JornadaSolicitud::class => 'Solicitud de jornada',
        MetaZona::class => 'Meta por zona', Paef::class => 'PAEF', PaefMeta::class => 'Meta del PAEF', RafEvento::class => 'Evento del RAF',
        ReglaClasificacion::class => 'Regla de clasificación', ReporteAvance::class => 'Reporte de avances', RolOperativo::class => 'Rol del RAF', Seguimiento::class => 'Visita o reunión', TemaPaef::class => 'Tema del PAEF',
        User::class => 'Usuario',
    ];

    /** Campos que nunca se guardan, aunque cambien. */
    private const OCULTOS = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'datos_sasa', 'created_at', 'updated_at'];

    private static bool $pausada = false;

    protected function casts(): array
    {
        return ['cambios' => 'array', 'user_id' => 'integer', 'modelo_id' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return Builder<self> */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays((int) config('sefe.bitacora_dias', 730)));
    }

    /**
     * Anota un movimiento. Sin usuario y desde la consola (seeders, comandos programados) no se anota nada.
     *
     * @param  array<string, mixed>|null  $cambios
     */
    public static function registrar(string $accion, string $descripcion, ?Model $modelo = null, ?array $cambios = null, ?int $usuario = null): ?self
    {
        $usuario ??= auth()->id();
        if (self::$pausada || ($usuario === null && App::runningInConsole())) {
            return null;
        }

        return self::create([
            'user_id' => $usuario, 'accion' => $accion, 'modelo' => $modelo ? class_basename($modelo) : null, 'modelo_id' => $modelo?->getKey(),
            'descripcion' => Str::limit($descripcion, 297), 'cambios' => $cambios ?: null, 'ip' => App::runningInConsole() ? null : request()->ip(),
        ]);
    }

    /** Anota el alta, la edición o el borrado de un registro con los campos que cambiaron. */
    public static function deModelo(string $accion, Model $modelo): void
    {
        $ocultos = [...self::OCULTOS, ...$modelo->getHidden()];
        $limpiar = fn (array $valores): array => array_map(fn (mixed $v) => is_string($v) ? Str::limit($v, 500) : $v, array_diff_key($valores, array_flip($ocultos)));
        $cambios = match ($accion) {
            'edito' => collect($limpiar($modelo->getChanges()))->map(fn (mixed $nuevo, string $campo) => [$modelo->getRawOriginal($campo), $nuevo])->all(),
            'creo' => array_map(fn (mixed $v) => [null, $v], array_filter($limpiar($modelo->getAttributes()), fn (mixed $v) => $v !== null && $v !== '')),
            default => array_map(fn (mixed $v) => [$v, null], array_filter($limpiar($modelo->getRawOriginal()), fn (mixed $v) => $v !== null && $v !== '')),
        };
        if ($accion === 'edito' && $cambios === []) {
            return;
        }
        $tipo = self::MODELOS[$modelo::class] ?? class_basename($modelo);
        self::registrar($accion, "{$tipo} «".self::nombreDe($modelo).'»', $modelo, $cambios);
    }

    /**
     * Ejecuta un proceso masivo sin anotar cada renglón; quien lo llama anota el resumen.
     *
     * @template T
     *
     * @param  Closure(): T  $proceso
     * @return T
     */
    public static function sinRegistro(Closure $proceso): mixed
    {
        $antes = self::$pausada;
        self::$pausada = true;
        try {
            return $proceso();
        } finally {
            self::$pausada = $antes;
        }
    }

    private static function nombreDe(Model $modelo): string
    {
        $atributos = $modelo->getAttributes();
        foreach (['nombre_completo', 'nombre', 'name', 'titulo', 'clave_evento', 'clave', 'rfc', 'ejercicio'] as $campo) {
            if (filled($valor = $atributos[$campo] ?? null) && is_scalar($valor)) {
                return Str::limit((string) $valor, 120);
            }
        }

        return '#'.$modelo->getKey();
    }
}
