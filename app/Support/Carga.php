<?php

namespace App\Support;

use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class Carga
{
    public static function archivo(string $etiqueta): FileUpload
    {
        // Disco local (privado): estos archivos traen datos personales
        return FileUpload::make('archivo')->label($etiqueta)->required()->disk('local')->directory('importaciones')->storeFileNamesIn('nombre_archivo')
            ->acceptedFileTypes(['application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/x-ole-storage', 'application/CDFV2', 'text/csv', 'text/plain'])
            ->maxSize(40960)->helperText('Excel (.xls o .xlsx), hasta 40 MB.');
    }

    /** Ejecuta la importación y convierte los errores esperables en un aviso legible. */
    public static function procesar(array $datos, Closure $importar, bool $conservar = false): mixed
    {
        $ruta = $datos['archivo'];
        try {
            return $importar(Storage::disk('local')->path($ruta), $datos['nombre_archivo'] ?? basename($ruta), $ruta);
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title('No se importó el archivo')->body($e->getMessage())->persistent()->send();
            $conservar = false;
        } catch (Throwable $e) {
            report($e);
            Notification::make()->danger()->title('No se importó el archivo')->body('Ocurrió un error inesperado y no se guardó nada. El detalle quedó en storage/logs.')->persistent()->send();
            $conservar = false;
        } finally {
            $conservar || Storage::disk('local')->delete($ruta);
        }

        return null;
    }
}
