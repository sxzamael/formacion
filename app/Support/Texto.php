<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Shared\Date as FechaExcel;
use Throwable;

/** Limpieza de datos de Excel y del RAF: mayúsculas sin acentos, RFC, enteros y fechas en los formatos que llegan. */
final class Texto
{
    /** MAYÚSCULAS, sin acentos ni signos y con espacios simples. */
    public static function normalizar(?string $valor): string
    {
        $valor = Str::upper(Str::ascii((string) $valor));

        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Z0-9 ]+/', ' ', $valor)));
    }

    public static function limpiar(mixed $valor): ?string
    {
        if ($valor === null || $valor instanceof DateTimeInterface) {
            return $valor?->format('Y-m-d H:i:s');
        }
        if (is_float($valor) && floor($valor) === $valor) {
            $valor = (int) $valor;
        }
        $valor = trim(preg_replace('/[\s\x{00A0}]+/u', ' ', (string) $valor));

        return $valor === '' ? null : $valor;
    }

    public static function rfc(mixed $valor): string
    {
        return Str::upper(preg_replace('/[^A-Za-z0-9ÑñÜ&]+/u', '', (string) self::limpiar($valor)));
    }

    public static function rfcValido(string $rfc): bool
    {
        return (bool) preg_match('/^[A-ZÑ&]{4}\d{6}[A-Z0-9]{0,3}$/u', $rfc);
    }

    public static function entero(mixed $valor): ?int
    {
        $valor = self::limpiar($valor);

        return is_numeric($valor) ? (int) round((float) $valor) : null;
    }

    /** Acepta número de serie de Excel, "19/02/2026", "28/02/2026 01:55:37 a. m." e ISO. */
    public static function fecha(mixed $valor): ?Carbon
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        if ($valor instanceof DateTimeInterface) {
            return Carbon::instance($valor);
        }
        if (is_numeric($valor)) {
            return (float) $valor > 1000 ? Carbon::instance(FechaExcel::excelToDateTimeObject((float) $valor))->shiftTimezone(config('app.timezone'))->startOfSecond() : null;
        }
        $texto = Str::lower(trim((string) $valor));
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})(?:\s+(\d{1,2}):(\d{2})(?::(\d{2}))?\s*([ap])?)?#u', $texto, $m)) {
            if (! checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                return null;
            }
            $hora = (int) ($m[4] ?? 0);
            if (isset($m[7])) {
                $hora = $hora % 12 + ($m[7] === 'p' ? 12 : 0);
            }

            return Carbon::create((int) $m[3], (int) $m[2], (int) $m[1], $hora, (int) ($m[5] ?? 0), (int) ($m[6] ?? 0));
        }
        try {
            return Carbon::parse($texto);
        } catch (Throwable) {
            return null;
        }
    }
}
