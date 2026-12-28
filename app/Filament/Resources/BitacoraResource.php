<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\SoloDireccion;
use App\Filament\Concerns\SoloMayusculaInicial;
use App\Filament\Resources\BitacoraResource\Pages\ListBitacora;
use App\Models\Bitacora;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Consulta de la bitácora de movimientos. Solo la Dirección la ve y nadie puede editarla ni borrarla desde aquí:
 * los renglones viejos se depuran solos según sefe.bitacora_dias.
 */
class BitacoraResource extends Resource
{
    use SoloDireccion;
    use SoloMayusculaInicial;

    protected static ?string $model = Bitacora::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 21;

    protected static ?string $modelLabel = 'movimiento';

    protected static ?string $pluralModelLabel = 'bitácora de movimientos';

    protected static ?string $navigationLabel = 'Bitácora';

    protected static ?string $slug = 'bitacora';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        $modelos = collect(Bitacora::MODELOS)->mapWithKeys(fn (string $nombre, string $clase) => [class_basename($clase) => $nombre])->sort()->all();

        return $table->defaultSort('id', 'desc')->modifyQueryUsing(fn (Builder $query) => $query->with('usuario'))->columns([
            TextColumn::make('created_at')->label('Cuándo')->dateTime('d/m/Y H:i:s')->sortable(),
            TextColumn::make('usuario.name')->label('Quién')->placeholder('Sin sesión')->searchable(),
            TextColumn::make('accion')->label('Acción')->badge()->formatStateUsing(fn (string $state) => Bitacora::ACCIONES[$state] ?? $state)
                ->color(fn (string $state) => match ($state) {
                    'borro', 'fallo' => 'danger', 'creo', 'importo' => 'success', 'permiso' => 'warning', 'entro', 'salio' => 'gray', default => 'info',
                }),
            TextColumn::make('descripcion')->label('Qué')->wrap()->searchable(),
            TextColumn::make('cambios')->label('Campos')->state(fn (Bitacora $record) => $record->cambios ? implode(', ', array_keys($record->cambios)) : null)->limit(60)->placeholder('—')->toggleable(),
            TextColumn::make('ip')->label('IP')->toggleable(isToggledHiddenByDefault: true),
        ])->filters([
            SelectFilter::make('user_id')->label('Usuario')->options(fn () => User::orderBy('name')->pluck('name', 'id')->all())->searchable(),
            SelectFilter::make('accion')->label('Acción')->options(Bitacora::ACCIONES)->multiple(),
            SelectFilter::make('modelo')->label('Tipo de registro')->options($modelos),
            Filter::make('fechas')->schema([DatePicker::make('desde'), DatePicker::make('hasta')])->columns(2)
                ->query(fn (Builder $query, array $data) => $query
                    ->when($data['desde'] ?? null, fn (Builder $q, string $d) => $q->whereDate('created_at', '>=', $d))
                    ->when($data['hasta'] ?? null, fn (Builder $q, string $d) => $q->whereDate('created_at', '<=', $d))),
        ])->recordActions([
            Action::make('detalle')->label('Ver cambios')->icon(Heroicon::OutlinedEye)->visible(fn (Bitacora $record) => (bool) $record->cambios)
                ->modalHeading(fn (Bitacora $record) => $record->descripcion)->modalSubmitAction(false)->modalCancelActionLabel('Cerrar')
                ->modalContent(fn (Bitacora $record) => view('filament.partes.bitacora-cambios', ['b' => $record])),
        ])->emptyStateHeading('Sin movimientos')->emptyStateDescription('Aquí aparecen las entradas al sistema, los cambios a registros, las importaciones y las descargas.');
    }

    public static function getPages(): array
    {
        return ['index' => ListBitacora::route('/')];
    }
}
