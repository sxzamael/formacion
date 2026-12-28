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
use Filament\Forms\Components\DatePicker;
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

/** Eventos importados del RAF con su tema del PAEF. Fuera de la Dirección: los de su zona, los de Oficinas Estatales y aquellos a los que asistieron sus figuras. */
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

        $zona = $u->coordinacion_zona_id ?? -1;

        // Fuera de la Dirección: lo que organizó su zona u Oficinas Estatales, y los eventos de otras zonas a los que asistieron sus figuras
        // (en la lista de participantes solo ve a las de su zona)
        return parent::getEloquentQuery()->when(! $u->esDireccion(), fn ($q) => $q->where(fn ($w) => $w->whereIn('raf_eventos.coordinacion_zona_id', [0, $zona])
            ->orWhereHas('registros', fn ($r) => $r->where('icvecz_participante', $zona)->where('vigente', true))));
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
                TextColumn::make('fecha_inicio')->label('Inicio')->date('d/m/Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('etapa')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('clasificacion')->label('Clasificación')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('asistentes')->label('Participantes')->alignEnd()->sortable(),
                TextColumn::make('status')->label('Estatus')->badge()->formatStateUsing(fn (int $state) => RafEvento::STATUS[$state] ?? $state)->color(fn (int $state) => [1 => 'warning', 2 => 'success'][$state] ?? 'gray'),
            ])
            ->filters([
                Filter::make('periodo')->label('Periodo')->columns(2)->columnSpan(2)
                    ->schema([DatePicker::make('desde')->label('Del'), DatePicker::make('hasta')->label('Al')])
                    ->query(fn (Builder $query, array $data) => static::enPeriodo($query, $data['desde'] ?? null, $data['hasta'] ?? null))
                    ->indicateUsing(fn (array $data) => self::indicadorPeriodo($data['desde'] ?? null, $data['hasta'] ?? null)),
                SelectFilter::make('rfc_formador')->label('Impartió')->searchable()->options(fn () => self::opcionesDe('rfc_formador', 'nombre_formador'))
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn (Builder $q, string $v) => $v === self::AUTOFORMACION ? $q->whereNull('rfc_formador') : $q->where('rfc_formador', $v))),
                SelectFilter::make('etapa')->options(fn () => self::opcionesDe('etapa')),
                SelectFilter::make('clasificacion')->label('Clasificación')->options(fn () => self::opcionesDe('clasificacion')),
                SelectFilter::make('tema_paef_id')->label('Tema')->options(fn () => TemaPaef::opciones())->searchable(), SelectFilter::make('status')->label('Estatus')->options(RafEvento::STATUS),
                SelectFilter::make('mes')->options(array_map('ucfirst', Periodo::MESES)), SelectFilter::make('coordinacion_zona_id')->label('Organizó')->options(fn () => CoordinacionZona::opciones())->visible(fn () => auth()->user()->esDireccion()),
                Filter::make('sin_tema')->label('Sin tema asignado')->toggle()->query(fn (Builder $query) => $query->scopes('sinTema')),
                Filter::make('sin_cerrar')->label('Ya pasaron y siguen sin cerrar')->toggle()->query(fn (Builder $query) => $query->scopes('sinCerrar')),
                Filter::make('sin_lista')->label('Cerrados sin participantes')->toggle()->query(fn (Builder $query) => $query->scopes('cerradosSinLista')),
                Filter::make('otro_anio')->label('Fecha de inicio de otro año')->toggle()->query(fn (Builder $query) => $query->scopes('fechaDeOtroAnio')),
            ])->filtersFormColumns(2)
            ->recordActions([
                Action::make('participantes')->icon(Heroicon::OutlinedUsers)->modalHeading(fn (RafEvento $record) => $record->clave)->modalSubmitAction(false)->modalCancelActionLabel('Cerrar')
                    ->modalContent(fn (RafEvento $record) => view('filament.partes.participantes-raf', ['e' => $record, 'zona' => $zona, 'filas' => $record->registros()->where('rfc_participante', '<>', '')->where('vigente', true)
                        ->when($zona !== null, fn ($q) => $q->where('icvecz_participante', $zona))->orderBy('paterno_participante')->get()])),
                Action::make('tema')->label('Cambiar tema')->icon(Heroicon::OutlinedTag)->visible(fn () => auth()->user()->esDireccion())->fillForm(fn (RafEvento $record) => ['tema_paef_id' => $record->tema_paef_id])
                    ->schema([Select::make('tema_paef_id')->label('Este evento cuenta como')->options(fn () => TemaPaef::opciones())->searchable()->required()])
                    ->action(fn (RafEvento $record, array $data) => $record->update(['tema_paef_id' => $data['tema_paef_id'], 'tema_manual' => true])),
            ]);
    }

    /** Valor del filtro «Impartió» para los eventos sin formador (autoformación). */
    private const AUTOFORMACION = '-';

    /**
     * Eventos que se cruzan con el periodo: terminan después del inicio y empiezan antes del fin.
     * Sin fecha de inicio se toma la de término.
     *
     * @param  Builder<RafEvento>  $query
     */
    public static function enPeriodo(Builder $query, ?string $desde, ?string $hasta): void
    {
        $query->when($desde, fn (Builder $q, string $d) => $q->whereDate('raf_eventos.fecha_fin', '>=', $d))
            ->when($hasta, fn (Builder $q, string $h) => $q->where(fn (Builder $w) => $w->whereDate('raf_eventos.fecha_inicio', '<=', $h)
                ->orWhere(fn (Builder $x) => $x->whereNull('raf_eventos.fecha_inicio')->whereDate('raf_eventos.fecha_fin', '<=', $h))));
    }

    private static function indicadorPeriodo(?string $desde, ?string $hasta): ?string
    {
        $f = fn (?string $d): ?string => $d ? date('d/m/Y', (int) strtotime($d)) : null;

        return match (true) {
            $desde && $hasta => "Del {$f($desde)} al {$f($hasta)}",
            (bool) $desde => "Desde el {$f($desde)}",
            (bool) $hasta => "Hasta el {$f($hasta)}",
            default => null,
        };
    }

    /**
     * Opciones de un filtro tomadas solo de los eventos que el usuario puede ver, para no mostrar nombres de otras zonas.
     *
     * @return array<string, string>
     */
    private static function opcionesDe(string $columna, ?string $etiqueta = null): array
    {
        $opciones = static::getEloquentQuery()->whereNotNull("raf_eventos.{$columna}")->where("raf_eventos.{$columna}", '<>', '')
            ->distinct()->orderBy('raf_eventos.'.($etiqueta ?? $columna))->pluck('raf_eventos.'.($etiqueta ?? $columna), "raf_eventos.{$columna}")
            ->mapWithKeys(fn (mixed $nombre, int|string $valor): array => [(string) $valor => mb_strtoupper((string) ($nombre ?: $valor))])->all();

        return $etiqueta ? $opciones + [self::AUTOFORMACION => 'Autoformación (sin formador)'] : $opciones;
    }

    public static function getPages(): array
    {
        return ['index' => ListRafEventos::route('/')];
    }
}
