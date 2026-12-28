<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Filament\Support\Colors\Color;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Colores generales del sistema; un solo registro. Sin registro se usan los institucionales del INEEA Morelos.
 *
 * @property int $id
 * @property string $primario enlaces, elementos activos y gráficas
 * @property string $acento títulos de grupo del menú y marca del elemento activo
 * @property string $menu fondo de la barra superior y del menú lateral
 * @property string|null $menu_texto texto del menú
 * @property string $fondo fondo de las pantallas
 * @property string|null $boton fondo de los botones principales
 * @property string|null $boton_texto texto de los botones principales
 * @property string|null $texto texto general
 * @property string|null $encabezado texto de los títulos de sección
 * @property bool $alto_contraste textos secundarios más oscuros
 * @property bool $daltonismo estados en azul, amarillo y naranja en vez de verde y rojo
 * @property string|null $logo logotipo horizontal (menú, inicio de sesión, página de la jornada), en el disco público
 * @property string|null $icono ícono cuadrado de la pestaña del navegador, en el disco público
 * @property string|null $institucion nombre completo del instituto, para listas y presentaciones
 * @property string|null $entidad estado del país, como en «Estado de Morelos»
 * @property string|null $cargo_elabora cargo de quien elabora el reporte de avances
 * @property string|null $cargo_autoriza cargo de quien autoriza el reporte de avances
 * @property int|null $user_id
 */
class Apariencia extends Model
{
    use RegistraBitacora;

    /** Verde olivo y dorado del logotipo del INEEA Morelos. */
    public const INSTITUCIONAL = [
        'primario' => '#666D53', 'acento' => '#BE9C74', 'menu' => '#343B2B', 'menu_texto' => '#FFFFFF', 'fondo' => '#F4F2ED',
        'boton' => '#5C6449', 'boton_texto' => '#FFFFFF', 'texto' => '#1C1917', 'encabezado' => '#4A5139', 'alto_contraste' => false, 'daltonismo' => false,
    ];

    /** Los mismos tonos institucionales, más oscuros y con dorado brillante, para quien distingue mal los contrastes o los colores. */
    public const ALTO_CONTRASTE = [
        'primario' => '#4A5139', 'acento' => '#F2CF7E', 'menu' => '#1F2418', 'menu_texto' => '#FFFFFF', 'fondo' => '#FBFAF7',
        'boton' => '#3A4030', 'boton_texto' => '#FFFFFF', 'texto' => '#0C0A09', 'encabezado' => '#1F2418', 'alto_contraste' => true, 'daltonismo' => true,
    ];

    public const COLORES = [
        'primario' => 'Enlaces y elementos activos', 'acento' => 'Acento del menú', 'menu' => 'Barra superior y menú', 'menu_texto' => 'Texto del menú',
        'fondo' => 'Fondo de las pantallas', 'boton' => 'Botones', 'boton_texto' => 'Texto de los botones', 'texto' => 'Texto general', 'encabezado' => 'Títulos de sección',
    ];

    /** Colores de estado para gráficas: [normal, para daltonismo]. Siguen la paleta de GitHub para protanopia y deuteranopia. */
    public const ESTADOS = [
        'ok' => ['#059669', '#0969DA'], 'alerta' => ['#D97706', '#BF8700'], 'mal' => ['#DC2626', '#BC4C00'],
    ];

    /** Pares que deben distinguirse: [color de fondo, color encima, contraste mínimo, campo que se marca, qué se revisa]. 4.5 es el mínimo WCAG AA para texto. */
    public const CONTRASTES = [
        ['boton', 'boton_texto', 4.5, 'boton_texto', 'Texto sobre los botones'],
        ['menu', 'menu_texto', 4.5, 'menu_texto', 'Texto del menú'],
        ['menu', 'acento', 3.0, 'acento', 'Acento sobre el menú'],
        ['fondo', 'texto', 4.5, 'texto', 'Texto sobre el fondo'],
        ['fondo', 'primario', 4.5, 'primario', 'Enlaces sobre el fondo'],
        ['tarjeta', 'encabezado', 4.5, 'encabezado', 'Títulos de sección sobre las tarjetas'],
    ];

    /** Fondo de las tarjetas y secciones, sobre el que van los títulos de sección. */
    public const TARJETA = '#FFFFFF';

    private const CACHE = 'sefe.apariencia.v2'; // cambia cuando se agrega un color, para no leer uno guardado sin él

    /** Lo que se usa mientras no se suba otro logotipo o se escriba otra institución. */
    public const IDENTIDAD = [
        'logo' => 'images/logo_horizontal.png', 'icono' => 'images/logo.png',
        'institucion' => 'Instituto Estatal de Educación para Adultos de Morelos', 'entidad' => 'Morelos',
        'cargo_elabora' => 'Director de Servicios Educativos', 'cargo_autoriza' => 'Director General del INEEA',
    ];

    private const CACHE_IDENTIDAD = 'sefe.identidad.v2'; // cambia cuando se agrega un campo, igual que la de colores

    protected $table = 'apariencia';

    protected $guarded = [];

    protected $casts = ['alto_contraste' => 'boolean', 'daltonismo' => 'boolean'];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::deleteMultiple([self::CACHE, self::CACHE_IDENTIDAD]));
        static::deleted(fn () => Cache::deleteMultiple([self::CACHE, self::CACHE_IDENTIDAD]));
    }

    /** @return array{primario: string, acento: string, menu: string, menu_texto: string, fondo: string, boton: string, boton_texto: string, texto: string, encabezado: string, alto_contraste: bool, daltonismo: bool} */
    public static function colores(): array
    {
        /** @var array{primario: string, acento: string, menu: string, menu_texto: string, fondo: string, boton: string, boton_texto: string, texto: string, encabezado: string, alto_contraste: bool, daltonismo: bool} */
        return Cache::rememberForever(self::CACHE, function (): array {
            // Antes de migrar (instalación nueva) no hay tabla: se usan los institucionales
            $guardados = Schema::hasTable('apariencia') ? static::query()->first()?->only(array_keys(self::INSTITUCIONAL)) : null;

            return array_merge(self::INSTITUCIONAL, array_filter($guardados ?? [], fn (mixed $v): bool => $v !== null && $v !== ''));
        });
    }

    /**
     * Logotipos (ya como dirección pública), institución y cargos de firma: lo guardado o, si no hay, lo de {@see self::IDENTIDAD}.
     *
     * @return array{logo: string, icono: string, institucion: string, entidad: string, cargo_elabora: string, cargo_autoriza: string}
     */
    public static function identidad(): array
    {
        /** @var array{logo: string|null, icono: string|null, institucion: string|null, entidad: string|null, cargo_elabora: string|null, cargo_autoriza: string|null} $guardado */
        $guardado = Cache::rememberForever(self::CACHE_IDENTIDAD, function (): array {
            $registro = Schema::hasTable('apariencia') && Schema::hasColumn('apariencia', 'logo') ? static::query()->first() : null;

            return array_map(fn (mixed $v): ?string => filled($v) ? trim((string) $v) : null, $registro?->only(array_keys(self::IDENTIDAD)) ?? []) + array_fill_keys(array_keys(self::IDENTIDAD), null);
        });
        // Las direcciones se arman en cada petición: dependen del dominio con que se entra
        $archivo = fn (string $campo): string => $guardado[$campo] !== null ? Storage::disk('public')->url($guardado[$campo]) : asset(self::IDENTIDAD[$campo]);

        $texto = fn (string $campo): string => $guardado[$campo] ?? self::IDENTIDAD[$campo];

        return [
            'logo' => $archivo('logo'), 'icono' => $archivo('icono'), 'institucion' => $texto('institucion'), 'entidad' => $texto('entidad'),
            'cargo_elabora' => $texto('cargo_elabora'), 'cargo_autoriza' => $texto('cargo_autoriza'),
        ];
    }

    /**
     * Lo guardado tal cual (rutas en el disco público), para llenar el formulario de Apariencia.
     *
     * @return array{logo: string|null, icono: string|null, institucion: string|null, entidad: string|null, cargo_elabora: string|null, cargo_autoriza: string|null}
     */
    public static function identidadGuardada(): array
    {
        $registro = static::query()->first();

        return [
            'logo' => $registro?->logo, 'icono' => $registro?->icono, 'institucion' => $registro?->institucion, 'entidad' => $registro?->entidad,
            'cargo_elabora' => $registro?->cargo_elabora, 'cargo_autoriza' => $registro?->cargo_autoriza,
        ];
    }

    /** Cómo se nombra el ámbito estatal en reportes y filtros: «Estado de Morelos». */
    public static function ambitoEstatal(): string
    {
        return 'Estado de '.self::identidad()['entidad'];
    }

    /** Color de estado para gráficas, según el modo para daltonismo. */
    public static function estado(string $estado): string
    {
        return self::ESTADOS[$estado][self::colores()['daltonismo'] ? 1 : 0];
    }

    /** @return array{success: array<int, string>, warning: array<int, string>, danger: array<int, string>} */
    public static function paletasDeEstado(): array
    {
        return self::colores()['daltonismo']
            ? ['success' => Color::Blue, 'warning' => Color::Yellow, 'danger' => Color::Orange]
            : ['success' => Color::Emerald, 'warning' => Color::Amber, 'danger' => Color::Red];
    }

    /**
     * Qué pares no alcanzan el contraste mínimo, por campo.
     *
     * @param  array<string, mixed>  $colores
     * @return array<string, string>
     */
    public static function problemas(array $colores): array
    {
        $colores += ['tarjeta' => self::TARJETA];
        $errores = [];
        foreach (self::CONTRASTES as [$fondo, $encima, $minimo, $campo, $que]) {
            $a = $colores[$fondo] ?? null;
            $b = $colores[$encima] ?? null;
            if (is_string($a) && is_string($b) && self::esColor($a) && self::esColor($b) && ($r = self::contraste($a, $b)) < $minimo) {
                $errores[$campo] = sprintf('%s: contraste de %.1f a 1, se necesita al menos %.1f. Aclara u oscurece uno de los dos colores.', $que, $r, $minimo);
            }
        }
        $fondo = $colores['fondo'] ?? null;
        if (is_string($fondo) && self::esColor($fondo) && self::luminancia($fondo) < 0.6) {
            $errores['fondo'] = 'Es muy oscuro para el fondo de las pantallas: las tablas y tarjetas se verían mal. Elige un tono claro.';
        }

        return $errores;
    }

    public static function esColor(string $valor): bool
    {
        return preg_match('/^#[0-9A-Fa-f]{6}$/', $valor) === 1;
    }

    /** Luminancia relativa (WCAG) de un color #RRGGBB, de 0 (negro) a 1 (blanco). */
    public static function luminancia(string $hex): float
    {
        $canales = array_map(fn (string $c): float => hexdec($c) / 255, str_split(ltrim($hex, '#'), 2));
        [$r, $g, $b] = array_map(fn (float $c): float => $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4, $canales);

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    /** Contraste WCAG entre dos colores, de 1 a 21. */
    public static function contraste(string $uno, string $otro): float
    {
        $l = [self::luminancia($uno), self::luminancia($otro)];

        return (max($l) + 0.05) / (min($l) + 0.05);
    }
}
