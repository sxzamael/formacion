<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\SoloMayusculaInicial;
use App\Filament\Resources\RafEventoResource\Pages\ListRafEventos;
use App\Models\CoordinacionZona;
use App\Models\RafEvento;
use App\Models\TemaPaef;
use App\Support\Periodo;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class RafEventoResource extends Resource
{
    use SoloMayusculaInicial;

    protected static ?string $model = RafEvento::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static string|UnitEnum|null $navigationGroup = 'RAF';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'evento del RAF';

    protected static ?string $pluralModelLabel = 'eventos del RAF';

    protected static ?string $slug = 'eventos-raf';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $u = auth()->user();

        return parent::getEloquentQuery()->when(! $u->esDireccion(), fn ($q) => $q->whereIn('raf_eventos.coordinacion_zona_id', [0, $u->coordinacion_zona_id ?? -1]));
    }

    public static function table(Table $table): Table
    {
        $zona = auth()->user()->esDireccion() ? null : (auth()->user()->coordinacion_zona_id ?? -1);

        return $table->defaultSort('fecha_fin', 'desc')->modifyQueryUsing(fn (Builder $query) => $query->with('tema', 'zona')->withCount(['registros as asistentes' => fn ($q) => $q->where('vigente', true)->where('rfc_participante', '<>', '')]))
            ->columns([
                TextColumn::make('fecha_fin')->label('Fecha')->date('d/m/Y')->sortable(),
                TextColumn::make('nombre')->label('Evento')->formatStateUsing(fn (string $state) => mb_strtoupper($state))->wrap()->searchable()->description(fn (RafEvento $record) => $record->clave),
                TextColumn::make('clave')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('tema.etiqueta')->label('Cuenta como')->badge()->placeholder('Sin tema'),
                TextColumn::make('zona.nombre')->label('Organizó'),
                TextColumn::make('nombre_formador')->label('Impartió')->placeholder('Autoformación')->wrap()->searchable(),
                TextColumn::make('asistentes')->label('Participantes')->alignEnd()->sortable(),
                TextColumn::make('status')->label('Estatus')->badge()->formatStateUsing(fn (int $state) => RafEvento::STATUS[$state] ?? $state)->color(fn (int $state) => [1 => 'warning', 2 => 'success'][$state] ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('tema_paef_id')->label('Tema')->options(fn () => TemaPaef::opciones())->searchable(), SelectFilter::make('status')->label('Estatus')->options(RafEvento::STATUS),
                SelectFilter::make('mes')->options(array_map('ucfirst', Periodo::MESES)), SelectFilter::make('coordinacion_zona_id')->label('Organizó')->options(fn () => CoordinacionZona::opciones())->visible(fn () => auth()->user()->esDireccion()),
                Filter::make('sin_tema')->label('Sin tema asignado')->toggle()->query(fn (Builder $query) => $query->whereNull('tema_paef_id')),
                Filter::make('sin_cerrar')->label('Ya pasaron y siguen sin cerrar')->toggle()->query(fn (Builder $query) => $query->where('raf_eventos.status', 1)->where('fecha_fin', '<', now()->format('Y-m-d'))),
            ])
            ->recordActions([
                Action::make('participantes')->icon(Heroicon::OutlinedUsers)->modalHeading(fn (RafEvento $record) => $record->clave)->modalSubmitAction(false)->modalCancelActionLabel('Cerrar')
                    ->modalContent(fn (RafEvento $record) => view('filament.partes.participantes-raf', ['e' => $record, 'zona' => $zona, 'filas' => $record->registros()->where('rfc_participante', '<>', '')->where('vigente', true)
                        ->when($zona !== null, fn ($q) => $q->where('icvecz_participante', $zona))->orderBy('paterno_participante')->get()])),
                Action::make('tema')->label('Cambiar tema')->icon(Heroicon::OutlinedTag)->visible(fn () => auth()->user()->esDireccion())->fillForm(fn (RafEvento $record) => ['tema_paef_id' => $record->tema_paef_id])
                    ->schema([Select::make('tema_paef_id')->label('Este evento cuenta como')->options(fn () => TemaPaef::opciones())->searchable()->required()])
                    ->action(fn (RafEvento $record, array $data) => $record->update(['tema_paef_id' => $data['tema_paef_id'], 'tema_manual' => true])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListRafEventos::route('/')];
    }
}
