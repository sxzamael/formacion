<?php

namespace App\Services;

use App\Mail\MensajeFigura;
use App\Models\Apariencia;
use App\Models\Bitacora;
use App\Models\CoordinacionZona;
use App\Models\Figura;
use App\Models\FiguraPaef;
use App\Models\RolOperativo;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

/**
 * Correos personalizados a figuras: reemplaza los campos {nombre}, {zona}… con los datos de cada una y los deja en cola.
 * Quien llama decide a quién; aquí solo se descarta a quien no tiene un correo válido, está inactiva o tiene baja por tramitar.
 */
class CorreoFiguras
{
    /** Campos que se pueden escribir en el asunto o el mensaje. */
    public const CAMPOS = [
        '{nombre}' => 'Nombre(s) de la figura',
        '{nombre_completo}' => 'Nombre completo',
        '{zona}' => 'Coordinación de zona',
        '{rol}' => 'Rol (asesor, alfabetizador…)',
        '{formador}' => 'Persona formadora asignada',
    ];

    public const COLOR = '#9D2449';

    /**
     * Texto con los campos reemplazados por los datos de la figura.
     *
     * @param  array<string, string>  $extra  más campos, como {jornada} o {enlace}
     */
    public static function personalizar(string $texto, Figura $figura, array $extra = []): string
    {
        $zona = $figura->zona;
        $rol = $figura->rolOperativo;
        $paef = $rol instanceof RolOperativo ? $rol->figuraPaef : null;
        $formador = $figura->formador;

        return strtr($texto, [
            '{nombre}' => $figura->nombre ? mb_convert_case(mb_strtolower($figura->nombre), MB_CASE_TITLE) : $figura->nombre_completo,
            '{nombre_completo}' => (string) $figura->nombre_completo,
            '{zona}' => $zona instanceof CoordinacionZona ? $zona->nombre : 'tu coordinación de zona',
            '{rol}' => $paef instanceof FiguraPaef ? $paef->nombre : ($rol instanceof RolOperativo ? $rol->nombre : 'figura educativa'),
            '{formador}' => $formador instanceof User ? $formador->name : 'tu persona formadora',
            ...$extra,
        ]);
    }

    public static function tieneCorreo(Figura $figura): bool
    {
        return filled($figura->email) && Validator::make(['c' => $figura->email], ['c' => ['email']])->passes();
    }

    /**
     * Deja en cola un correo por figura activa con correo válido.
     *
     * @param  iterable<Figura>  $figuras
     * @param  callable(Figura): array<string, string>|null  $extra  campos propios de cada figura, como el texto de su zona
     * @param  array{imagen?: string|null, color?: string|null, enlace?: string|null, texto_enlace?: string|null}  $opciones
     * @return array{enviados: int, sin_correo: int}
     */
    public static function enviar(iterable $figuras, string $asunto, string $mensaje, ?callable $extra = null, array $opciones = [], string $motivo = 'Correo a figuras'): array
    {
        $usuario = auth()->user();
        $color = $opciones['color'] ?? null;
        $color = $color && Apariencia::esColor($color) && Apariencia::contraste($color, '#FFFFFF') >= 4.5 ? $color : self::COLOR;
        $cuenta = ['enviados' => 0, 'sin_correo' => 0];

        foreach ($figuras as $figura) {
            if (! $figura->estaDisponible() || ! self::tieneCorreo($figura)) {
                $cuenta['sin_correo']++;

                continue;
            }
            $campos = $extra ? $extra($figura) : [];
            Mail::to((string) $figura->email, $figura->nombre_completo)->queue(new MensajeFigura(
                asunto: self::personalizar($asunto, $figura, $campos),
                mensaje: self::personalizar($mensaje, $figura, $campos),
                responderA: $usuario instanceof User && self::correoValido($usuario->email) ? $usuario->email : null,
                responderNombre: $usuario instanceof User ? $usuario->name : null,
                imagen: $opciones['imagen'] ?? null,
                color: $color,
                enlace: $opciones['enlace'] ?? null,
                textoEnlace: $opciones['texto_enlace'] ?? null,
            ));
            $cuenta['enviados']++;
        }

        if ($cuenta['enviados'] > 0) {
            Bitacora::registrar('envio', "{$motivo}: «{$asunto}» a {$cuenta['enviados']} figuras", cambios: ['asunto' => $asunto, 'enviados' => $cuenta['enviados'], 'sin_correo' => $cuenta['sin_correo']]);
        }

        return $cuenta;
    }

    private static function correoValido(?string $correo): bool
    {
        return filled($correo) && Validator::make(['c' => $correo], ['c' => ['email']])->passes();
    }
}
