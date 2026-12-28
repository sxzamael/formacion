<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\SoloDireccion;
use App\Filament\Concerns\SoloMayusculaInicial;
use App\Filament\Resources\RafImportacionResource\Pages\ListImportaciones;
use App\Filament\Resources\RafImportacionResource\Widgets\PendientesRaf;
use App\Models\RafImportacion;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Historial de reportes del RAF importados, con sus cambios y avisos, y el panel «Pendientes del RAF». Solo Dirección. */
class RafImportacionResource extends Resource
{
    use SoloDireccion;
    use SoloMayusculaInicial;

    protected static ?string $model = RafImportacion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static string|UnitEnum|null $navigationGroup = 'RAF';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'reporte RAF';

    protected static ?string $pluralModelLabel = 'reportes RAF';

    protected static ?string $slug = 'reportes-raf';

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->modifyQueryUsing(fn ($query) => $query->with('usuario'))->columns([
            TextColumn::make('created_at')->label('Cargado')->dateTime('d/m/Y H:i'), TextColumn::make('archivo')->wrap(), TextColumn::make('usuario.name')->label('Quién')->placeholder('Consola'),
            TextColumn::make('filas')->label('Renglones')->numeric()->alignEnd(), TextColumn::make('nuevas')->numeric()->alignEnd(), TextColumn::make('actualizadas')->numeric()->alignEnd(), TextColumn::make('sin_cambio')->label('Ya estaban')->numeric()->alignEnd(),
            TextColumn::make('retiradas')->numeric()->alignEnd(), TextColumn::make('avisos')->state(fn (RafImportacion $record) => count($record->avisos ?? []) ?: null)->placeholder('0')->alignEnd(),
        ])->recordActions([Action::make('detalle')->label('Ver detalle')->icon(Heroicon::OutlinedEye)->modalHeading('Detalle de la importación')->modalSubmitAction(false)->modalCancelActionLabel('Cerrar')
            ->modalContent(fn (RafImportacion $record) => view('filament.partes.importacion', ['i' => $record, 'cambios' => $record->cambios()->with('registro')->limit(200)->get()]))])
            ->emptyStateHeading('Aún no hay reportes')->emptyStateDescription('Descarga el reporte de Excel del RAF e impórtalo aquí cada mes.');
    }

    public static function getWidgets(): array
    {
        return [PendientesRaf::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListImportaciones::route('/')];
    }
}
