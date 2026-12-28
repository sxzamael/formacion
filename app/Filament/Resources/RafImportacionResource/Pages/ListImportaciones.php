<?php

namespace App\Filament\Resources\RafImportacionResource\Pages;

use App\Filament\Resources\RafImportacionResource;
use App\Filament\Resources\RafImportacionResource\Widgets\PendientesRaf;
use App\Services\ImportadorRaf;
use App\Support\Carga;
use App\Support\FormatosImportacion;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListImportaciones extends ListRecords
{
    protected static string $resource = RafImportacionResource::class;

    protected function getHeaderActions(): array
    {
        return [Action::make('importar')->label('Importar reporte RAF')->icon(Heroicon::OutlinedArrowUpTray)
            ->modalDescription('Puede ser del mes o acumulado: lo que ya está cargado no se repite.')
            ->modalContent(view('filament.partes.formato-importacion', ['f' => FormatosImportacion::FORMATOS['raf']]))->schema([Carga::archivo('Reporte descargado del RAF')])->modalSubmitActionLabel('Importar')
            ->action(function (array $data, ImportadorRaf $s): void {
                $i = Carga::procesar($data, fn (string $ruta, string $nombre, string $guardada) => $s->importar($ruta, $nombre, auth()->id(), $guardada), conservar: true);
                if ($i) {
                    $n = fn (?int $v) => number_format($v ?? 0);
                    Notification::make()->success()->title('Reporte importado')->body("{$n($i->nuevas)} registros nuevos, {$n($i->actualizadas)} actualizados y {$n($i->sin_cambio)} que ya estaban.".($i->avisos ? ' Hay '.count($i->avisos).' avisos por revisar en el detalle.' : ''))->persistent()->send();
                }
            })];
    }

    protected function getHeaderWidgets(): array
    {
        return [PendientesRaf::class];
    }
}
