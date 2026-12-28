<?php

namespace App\Filament\Resources\FiguraResource\Pages;

use App\Filament\Resources\FiguraResource;
use App\Models\Bitacora;
use App\Services\ImportadorFiguras;
use App\Support\Carga;
use App\Support\FormatosImportacion;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Throwable;

class ListFiguras extends ListRecords
{
    protected static string $resource = FiguraResource::class;

    protected function getHeaderActions(): array
    {
        $direccion = fn () => auth()->user()->esDireccion();

        return [
            Action::make('sincronizar')->label('Actualizar desde SASA')->icon(Heroicon::OutlinedArrowPath)->color('gray')
                ->visible(fn () => $direccion() && config('sefe.sasa_habilitado'))->requiresConfirmation()
                ->modalDescription('Lee '.config('sefe.tabla_figuras').' y actualiza datos y estatus. No toca perfiles ni anotaciones.')
                ->action(function (ImportadorFiguras $s): void {
                    try {
                        $r = Bitacora::sinRegistro(fn () => $s->sincronizar());
                        Bitacora::registrar('importo', 'Actualizó el padrón desde SASA', cambios: $r);
                        $this->avisar($r);
                    } catch (Throwable $e) {
                        report($e);
                        Notification::make()->danger()->title('No hubo conexión con SASA')->body('Revisa los datos SASA_* del archivo .env y que el servidor responda.')->persistent()->send();
                    }
                }),
            Action::make('importar')->label('Importar padrón')->icon(Heroicon::OutlinedArrowUpTray)->color('gray')->visible($direccion)
                ->modalDescription('Acepta la tabla de figuras de SASA, la relación de PVS o el libro BD FORMACIÓN. De este último también toma constancias y encuesta de cursos.')
                ->modalContent(view('filament.partes.formato-importacion', ['f' => FormatosImportacion::FORMATOS['figuras']]))
                ->schema([Carga::archivo('Archivo')])->modalSubmitActionLabel('Importar')
                ->action(function (array $data, ImportadorFiguras $s): void {
                    if ($r = Carga::procesar($data, fn (string $ruta) => $s->importar($ruta))) {
                        $this->avisar($r);
                    }
                }),
            Action::make('plantilla')->label('Plantilla del padrón')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')->visible($direccion)
                ->action(fn () => FormatosImportacion::plantillaFiguras()),
            CreateAction::make()->label('Registrar figura'),
        ];
    }

    private function avisar(array $r): void
    {
        $n = ['nuevas' => 'nuevas', 'actualizadas' => 'actualizadas', 'bajas' => 'pasaron a inactivas', 'bajas_tramitadas' => 'bajas pendientes que SASA ya registró', 'repetidas' => 'renglones con RFC repetido', 'omitidas' => 'omitidas por RFC inválido',
            'constancias' => 'constancias nuevas', 'constancias_sin_figura' => 'constancias de personas fuera del padrón', 'intereses' => 'intereses de la encuesta', 'intereses_sin_figura' => 'respuestas de personas fuera del padrón'];
        $partes = collect($r)->filter()->map(fn ($v, $k) => number_format($v).' '.$n[$k])->values();
        Notification::make()->success()->title('Padrón actualizado')->body($partes->isEmpty() ? 'No había cambios.' : $partes->implode(', ').'.')->persistent()->send();
    }
}
