<?php

namespace App\Services;

use App\Models\FiguraPaef;
use App\Models\Paef;
use App\Models\TemaPaef;
use App\Support\Texto;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

/**
 * Lee el "Anexo 1 Formato PAEF". Toma las celdas de meta por trimestre, nunca los totales:
 * los totales del formato se usan solo para avisar si no cuadran.
 */
class ImportadorPaef
{
    private array $avisos = [];

    public function importar(string $ruta, ?int $ejercicio = null): Paef
    {
        $libro = LectorExcel::abrir($ruta);
        $ejercicio ??= $this->detectarEjercicio($libro);
        $figuras = FiguraPaef::pluck('id', 'clave');
        $metas = [];

        foreach (['nacional' => 'NACIONAL', 'estatal' => 'ESTATAL', 'acompanamiento' => 'ACOMP', 'certificacion' => 'ECE'] as $apartado => $clave) {
            $hoja = $this->hoja($libro, $clave);
            if (! $hoja) {
                $this->avisos[] = "No se encontró la hoja de {$apartado}.";

                continue;
            }
            $metas[$apartado] = $apartado === 'certificacion' ? $this->leerEce($hoja) : $this->leerTrimestral($hoja, $apartado);
        }
        if (collect($metas)->flatten()->sum() === 0) {
            throw new RuntimeException('El archivo no contiene metas. ¿Es el Anexo 1 del PAEF?');
        }
        $this->compararConResumen($libro, $metas);
        $textos = $this->textos($libro);

        return DB::transaction(function () use ($ejercicio, $metas, $figuras, $textos): Paef {
            $paef = Paef::firstOrNew(['ejercicio' => $ejercicio]);
            $paef->fill($textos + ['observaciones_importacion' => $this->avisos]);
            $paef->estatus = $paef->exists ? $paef->estatus : 'vigente';
            $paef->save();
            $paef->metas()->delete();

            $filas = [];
            foreach ($metas as $temas) {
                foreach ($temas as $tema => $porFigura) {
                    foreach ($porFigura as $figura => $trimestres) {
                        foreach ($trimestres as $trimestre => $meta) {
                            if ($meta > 0) {
                                $filas[] = ['paef_id' => $paef->id, 'tema_paef_id' => $tema, 'figura_paef_id' => $figuras[$figura],
                                    'trimestre' => $trimestre, 'meta' => $meta, 'created_at' => now(), 'updated_at' => now()];
                            }
                        }
                    }
                }
            }
            foreach (array_chunk($filas, 100) as $bloque) {
                DB::table('paef_metas')->insert($bloque);
            }

            return $paef;
        });
    }

    private function detectarEjercicio(Spreadsheet $libro): int
    {
        foreach ($libro->getAllSheets() as $hoja) {
            foreach ($hoja->rangeToArray('A1:H4', null, false, false) as $fila) {
                foreach ($fila as $celda) {
                    if (preg_match('/PROGRAMA ANUAL ESTATAL DE FORMACION (20\d{2})/', Texto::normalizar((string) $celda), $m)) {
                        return (int) $m[1];
                    }
                }
            }
        }

        return (int) now()->year;
    }

    private function hoja(Spreadsheet $libro, string $clave): ?Worksheet
    {
        foreach ($libro->getAllSheets() as $hoja) {
            if (preg_match('/\b'.$clave.'/', Texto::normalizar($hoja->getTitle()))) {
                return $hoja;
            }
        }

        return null;
    }

    public static function claveFigura(?string $texto): ?string
    {
        $t = Texto::normalizar($texto);
        $bilingue = str_contains($t, 'BILINGUE');

        return match (true) {
            $t === '' || str_starts_with($t, 'TOTAL') => null,
            str_contains($t, 'ALIADAS') => 'aliadas',
            str_contains($t, 'ASESORIA') => $bilingue ? 'asesoria_bil' : 'asesoria_hh',
            str_contains($t, 'APOYA') && str_contains($t, 'FORMACION') => $bilingue ? 'formacion_bil' : 'formacion_hh',
            str_contains($t, 'OTRAS') => 'otras_pvs',
            str_contains($t, 'TECNIC') => 'tecnico',
            str_contains($t, 'COORDINACION DE ZONA') => 'personal_cz',
            str_contains($t, 'INSTITUTO ESTATAL') => 'personal_ie',
            default => null,
        };
    }

    /** @return array<int, array<string, array<int, int>>> tema => figura => trimestre => meta */
    private function leerTrimestral(Worksheet $hoja, string $apartado): array
    {
        $datos = $hoja->toArray(null, true, false, false);
        $filaTrim = null;
        foreach ($datos as $i => $fila) {
            if (in_array('1ER TRIMESTRE', array_map(fn ($c) => Texto::normalizar((string) $c), $fila), true)) {
                $filaTrim = $i;
                break;
            }
        }
        if ($filaTrim === null) {
            $this->avisos[] = "La hoja «{$hoja->getTitle()}» no tiene columnas por trimestre.";

            return [];
        }

        $columnas = [];
        foreach ($datos[$filaTrim] as $c => $celda) {
            if (Texto::normalizar((string) $celda) !== '1ER TRIMESTRE') {
                continue;
            }
            $titulo = '';
            for ($k = $c; $k >= 0 && $titulo === ''; $k--) {
                $titulo = Texto::normalizar((string) ($datos[$filaTrim - 1][$k] ?? ''));
            }
            if ($titulo === 'TOTAL') {
                continue;
            }
            $columnas[$c] = $this->tema($titulo, $apartado, (string) ($datos[$filaTrim - 1][$c] ?? $titulo));
        }

        $primera = min(array_keys($columnas) ?: [1]);
        $salida = [];
        for ($i = $filaTrim + 1; $i < count($datos); $i++) {
            $etiqueta = Texto::limpiar(collect(array_slice($datos[$i], 0, $primera))->filter()->last());
            if (str_starts_with(Texto::normalizar($etiqueta), 'TOTAL')) {
                break;
            }
            $figura = self::claveFigura($etiqueta);
            foreach ($columnas as $c => $tema) {
                for ($t = 1; $t <= 4; $t++) {
                    $meta = Texto::entero($datos[$i][$c + $t - 1] ?? null) ?? 0;
                    if ($meta <= 0) {
                        continue;
                    }
                    if (! $figura) {
                        $this->avisos[] = "«{$hoja->getTitle()}» celda ".Coordinate::stringFromColumnIndex($c + $t).($i + 1).": hay una meta de {$meta} en un renglón sin figura reconocida; no se importó.";

                        continue;
                    }
                    $salida[$tema][$figura][$t] = ($salida[$tema][$figura][$t] ?? 0) + $meta;
                }
            }
        }

        return $salida;
    }

    private function leerEce(Worksheet $hoja): array
    {
        $datos = $hoja->toArray(null, true, false, false);
        $columnas = [];
        $salida = [];
        foreach ($datos as $fila) {
            if (! $columnas) {
                foreach ($fila as $c => $celda) {
                    if (preg_match('/^EC ?\d{4}/', $n = Texto::normalizar((string) $celda))) {
                        $columnas[$c] = $this->tema($n, 'certificacion', (string) $celda);
                    }
                }

                continue;
            }
            $etiqueta = collect(array_slice($fila, 0, min(array_keys($columnas))))->filter()->last();
            if (str_starts_with(Texto::normalizar((string) $etiqueta), 'TOTAL')) {
                break;
            }
            if ($figura = self::claveFigura((string) $etiqueta)) {
                foreach ($columnas as $c => $tema) {
                    if (($meta = Texto::entero($fila[$c] ?? null) ?? 0) > 0) {
                        $salida[$tema][$figura][0] = $meta;
                    }
                }
            }
        }

        return $salida;
    }

    /** Reconoce la columna por su encabezado; si el año trae un tema nuevo, lo da de alta. */
    private function tema(string $titulo, string $apartado, string $original): int
    {
        foreach (TemaPaef::where('apartado', $apartado)->whereNotNull('patron_excel')->orderBy('orden')->get() as $tema) {
            if (preg_match('/'.$tema->patron_excel.'/', $titulo)) {
                return $tema->id;
            }
        }
        $letra = ['nacional' => 'N', 'estatal' => 'E', 'acompanamiento' => 'A', 'certificacion' => 'C'][$apartado];
        $ultimo = TemaPaef::where('codigo', 'like', $letra.'%')->pluck('codigo')->map(fn ($c) => (int) substr($c, 1))->max() ?? 0;
        $nombre = Texto::limpiar($original) ?? $titulo;
        $this->avisos[] = "Tema nuevo en el PAEF: «{$nombre}». Se dio de alta; revisa sus reglas de clasificación.";

        return TemaPaef::create([
            'codigo' => $letra.str_pad((string) ($ultimo + 1), 2, '0', STR_PAD_LEFT), 'nombre' => mb_substr($nombre, 0, 200),
            'nombre_corto' => mb_substr($nombre, 0, 40), 'apartado' => $apartado, 'patron_excel' => mb_substr(preg_quote($titulo, '/'), 0, 255),
            'orden' => (int) TemaPaef::max('orden') + 1,
        ])->id;
    }

    private function compararConResumen(Spreadsheet $libro, array $metas): void
    {
        if (! $hoja = $this->hoja($libro, 'RESUMEN')) {
            return;
        }
        $nombres = ['nacional' => 'Formación nacional', 'estatal' => 'Formación estatal', 'acompanamiento' => 'Acompañamiento', 'certificacion' => 'Certificación'];
        foreach ($hoja->toArray(null, true, false, false) as $fila) {
            $fila = array_values($fila);
            $inicio = collect($fila)->search(fn ($c) => Texto::normalizar((string) $c) === 'TOTAL');
            if ($inicio === false) {
                continue;
            }
            foreach (array_keys($nombres) as $k => $apartado) {
                $excel = Texto::entero($fila[$inicio + 1 + $k] ?? null) ?? 0;
                $real = (int) collect($metas[$apartado] ?? [])->flatten()->sum();
                if ($excel !== $real) {
                    $this->avisos[] = sprintf('%s: el resumen del Excel dice %s, pero las metas capturadas por tema y trimestre suman %s (diferencia %s). El sistema usa las metas capturadas.',
                        $nombres[$apartado], number_format($excel), number_format($real), number_format($real - $excel));
                }
            }
        }
    }

    private function textos(Spreadsheet $libro): array
    {
        $salida = [];
        $actual = null;
        $titulos = ['ESTRATEGIAS A IMPLEMENTAR' => 'estrategias', 'A PARTIR DE LA OBSERVACION' => 'tematicas', 'FORTALEZAS' => 'fortalezas', 'DEBILIDADES' => 'debilidades', 'ELABORO' => 'elaboro', 'VISTO BUENO' => 'visto_bueno'];
        foreach (($this->hoja($libro, 'ESTRATEGIAS') ?? $libro->getSheet(0))->toArray(null, true, false, false) as $fila) {
            foreach (array_filter($fila, fn ($c) => trim((string) $c) !== '') as $celda) {
                $n = Texto::normalizar((string) $celda);
                foreach ($titulos as $inicio => $campo) {
                    if (preg_match('/^(\d+ )?'.$inicio.'/', $n) && mb_strlen((string) $celda) < 400 && ! isset($salida[$campo])) {
                        $actual = $campo;

                        continue 2;
                    }
                }
                if ($actual && ! preg_match('/^(\d+ CUALES SON|NOMBRE FIRMA|DIRECTOR A GENERAL)/', $n)) {
                    $salida[$actual] = trim(($salida[$actual] ?? '')."\n".trim((string) $celda));
                }
            }
        }

        return array_map(fn ($v) => mb_substr($v, 0, 20000), array_merge($salida, array_map(
            fn ($v) => mb_substr(strtok($v, "\n"), 0, 160), array_intersect_key($salida, ['elaboro' => 1, 'visto_bueno' => 1]))));
    }
}
