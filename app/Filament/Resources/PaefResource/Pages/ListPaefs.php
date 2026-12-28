<?php

namespace App\Filament\Resources\PaefResource\Pages;

use App\Filament\Resources\PaefResource;
use App\Services\DistribuidorMetas;
use App\Services\ImportadorPaef;
use App\Support\Carga;
use App\Support\FormatosImportacion;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListPaefs extends ListRecords
{
    protected static string $resource = PaefResource::class;

    protected function getHeaderActions(): array
    {
        return [Action::make('importar')->label('Importar Anexo 1')->icon(Heroicon::OutlinedArrowUpTray)->modalDescription('Si el año ya existe, reemplaza sus metas estatales. Las metas por zona se conservan.')
            ->modalContent(view('filament.partes.formato-importacion', ['f' => FormatosImportacion::FORMATOS['paef']]))
            ->schema([Carga::archivo('Anexo 1 Formato PAEF'), TextInput::make('ejercicio')->integer()->minValue(2020)->maxValue(2100)->helperText('Vacío: se toma del archivo.')])->modalSubmitActionLabel('Importar')
            ->action(function (array $data, ImportadorPaef $s, DistribuidorMetas $d): void {
                $paef = Carga::procesar($data, fn (string $ruta) => $s->importar($ruta, filled($data['ejercicio']) ? (int) $data['ejercicio'] : null));
                if (! $paef) {
                    return;
                }
                if (! $paef->metasZona()->exists()) {
                    $d->distribuir($paef);
                }
                $avisos = $paef->observaciones_importacion ?? [];
                Notification::make()->{$avisos ? 'warning' : 'success'}()->title("PAEF {$paef->ejercicio}: ".number_format($paef->metas()->sum('meta')).' acciones programadas')
                    ->body(implode(' ', $avisos))->persistent()->send();
            })];
    }
}
