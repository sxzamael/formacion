<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;
use Throwable;

/** Abre libros de Excel grandes con un límite de renglones y solo las hojas necesarias, para no agotar la memoria. */
class LectorExcel
{
    /** @param  int|null  $maxFilas  ignora renglones posteriores (hay libros con un millón de renglones vacíos) */
    public static function abrir(string $ruta, ?int $maxFilas = null, ?array $hojas = null): Spreadsheet
    {
        // Un reporte RAF anual en .xls ocupa ~200 MB al leerse.
        if (self::bytes((string) ini_get('memory_limit')) < 1024 ** 3) {
            @ini_set('memory_limit', '1024M');
        }
        @set_time_limit(0);

        try {
            $lector = IOFactory::createReaderForFile($ruta);
            $lector->setReadDataOnly(true);
            $lector->setReadEmptyCells(false);
            // La relación de PVS trae más de un millón de renglones vacíos con formato (42 MB de XML)
            if (method_exists($lector, 'setMaxLength')) {
                $lector->setMaxLength(200 * 1024 ** 2);
            }
            if ($hojas) {
                $presentes = array_values(array_intersect($hojas, $lector->listWorksheetNames($ruta)));
                $presentes && $lector->setLoadSheetsOnly($presentes);
            }
            if ($maxFilas) {
                $lector->setReadFilter(new class($maxFilas) implements IReadFilter
                {
                    public function __construct(private readonly int $max) {}

                    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                    {
                        return $row <= $this->max;
                    }
                });
            }

            return $lector->load($ruta);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo leer el archivo. Verifica que sea .xls, .xlsx o .csv sin contraseña.', previous: $e);
        }
    }

    /**
     * Valores de la hoja usando el último resultado guardado de cada fórmula, sin recalcular (hay libros con vínculos rotos).
     *
     * @return list<array<int, mixed>> un renglón por fila, con una celda por columna desde la 0
     */
    public static function matriz(Worksheet $hoja): array
    {
        $ancho = Coordinate::columnIndexFromString($hoja->getHighestDataColumn());
        $salida = [];
        foreach ($hoja->getRowIterator(1, $hoja->getHighestDataRow()) as $renglon) {
            $fila = array_fill(0, $ancho, null);
            $celdas = $renglon->getCellIterator();
            $celdas->setIterateOnlyExistingCells(true);
            foreach ($celdas as $col => $celda) {
                $fila[Coordinate::columnIndexFromString($col) - 1] = $celda->isFormula() ? $celda->getOldCalculatedValue() : $celda->getValue();
            }
            $salida[] = $fila;
        }

        return $salida;
    }

    private static function bytes(string $limite): int
    {
        if ($limite === '-1') {
            return PHP_INT_MAX;
        }

        return (int) $limite * match (strtoupper(substr($limite, -1))) {
            'G' => 1024 ** 3, 'M' => 1024 ** 2, 'K' => 1024, default => 1,
        };
    }
}
