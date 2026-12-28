<?php

namespace App\Filament\Pages;

use App\Filament\Resources\FiguraResource;
use App\Models\Apariencia;
use App\Models\CoordinacionZona;
use App\Models\Figura;
use App\Models\FiguraPaef;
use App\Services\FigurasSinParticipacion as Servicio;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use UnitEnum;

/**
 * Cada coordinación ve las figuras de su zona que no han participado desde una fecha (por omisión, el 1 de enero),
 * con teléfono y correo para contactarlas, la última vez que se formaron en cualquier año y los cursos que ya acreditaron.
 * La zona la fija ZonaScope en el modelo Figura; solo la Dirección puede elegir otra.
 */
class FigurasSinParticipacion extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static string|UnitEnum|null $navigationGroup = 'Operación';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Figuras sin participación';

    protected static ?string $slug = 'figuras-sin-participacion';

    protected string $view = 'filament.pages.figuras-sin-participacion';

    public function table(Table $table): Table
    {
        $direccion = fn (): bool => auth()->user()->esDireccion();
        $historial = fn (Figura $f): array => Servicio::historial($f);

        return $table->query(fn () => app(Servicio::class)->consulta())
            ->columns([
                TextColumn::make('nombre_completo')->label('Nombre')->searchable(['nombre_completo', 'rfc'])->sortable()->wrap()->description(fn (Figura $f) => $f->rfc),
                TextColumn::make('rolOperativo.figuraPaef.nombre')->label('Rol PAEF')->wrap()->placeholder('Sin rol')->toggleable(),
                TextColumn::make('zona.nombre')->label('Zona')->visible($direccion)->placeholder('—'),
                TextColumn::make('telefono')->label('Teléfono')->placeholder('Sin dato')->url(fn (Figura $f) => $f->telefono ? 'tel:'.preg_replace('/[^0-9+]/', '', $f->telefono) : null)->copyable(),
                TextColumn::make('email')->label('Correo')->placeholder('Sin dato')->url(fn (Figura $f) => $f->email ? 'mailto:'.$f->email : null)->copyable()->wrap(),
                TextColumn::make('ultima')->label('Última formación')->state(fn (Figura $f) => $historial($f)['ultima'])->date('d/m/Y')->placeholder('Nunca')
                    ->sortable(query: fn (Builder $query, string $direction) => $query->orderBy('ultima_raf', $direction === 'desc' ? 'desc' : 'asc')),
                TextColumn::make('anios')->label('Años con formación')->state(fn (Figura $f) => $historial($f)['anios'] ? implode(', ', $historial($f)['anios']) : null)->placeholder('—'),
                TextColumn::make('cursos')->label('Cursos ya acreditados')->state(fn (Figura $f) => $historial($f)['cursos'])->badge()->color('gray')
                    ->listWithLineBreaks()->limitList(3)->expandableLimitedList()->placeholder('Ninguno'),
                TextColumn::make('motivo')->label('Motivo anotado')->state(fn (Figura $f) => $historial($f)['motivo'])->placeholder('—')->wrap()->toggleable(),
                TextColumn::make('formador.name')->label('Formador')->placeholder('Sin asignar')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('nombre_completo')
            ->filters([
                Filter::make('desde')->schema([DatePicker::make('sin_desde')->label('Sin participación desde')->default(now()->startOfYear()->format('Y-m-d'))->required()])
                    ->query(function (Builder $query, array $data): void {
                        try {
                            Servicio::sinParticipacionDesde($query, CarbonImmutable::parse($data['sin_desde'] ?? now()->startOfYear()));
                        } catch (Throwable) {
                            Servicio::sinParticipacionDesde($query, CarbonImmutable::now()->startOfYear());
                        }
                    })
                    ->indicateUsing(fn (array $data) => filled($data['sin_desde'] ?? null) ? 'Sin participación desde '.CarbonImmutable::parse($data['sin_desde'])->format('d/m/Y') : null),
                SelectFilter::make('historial')->label('Historial')->options(Servicio::HISTORIAL)
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn (Builder $q, string $v) => Servicio::conHistorial($q, $v))),
                SelectFilter::make('grupo')->label('Grupo')->options(FiguraPaef::GRUPOS)
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn (Builder $q, string $v) => $q->whereHas('rolOperativo.figuraPaef', fn ($r) => $r->where('grupo', $v)))),
                SelectFilter::make('figura_paef')->label('Rol PAEF')->options(fn () => FiguraPaef::orderBy('orden')->pluck('nombre', 'id'))
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn (Builder $q, string $v) => $q->whereHas('rolOperativo', fn ($r) => $r->where('figura_paef_id', $v)))),
                SelectFilter::make('coordinacion_zona_id')->label('Zona')->options(fn () => CoordinacionZona::opciones())->visible($direccion),
                TernaryFilter::make('activa')->label('Activa')->default(true),
                Filter::make('mias')->label('Solo mis figuras asignadas')->toggle()->query(fn (Builder $query) => $query->where('formador_id', auth()->id())),
            ])
            ->recordActions([
                Action::make('anotar')->label('Anotar')->icon(Heroicon::OutlinedPencilSquare)->modalHeading(fn (Figura $record) => 'Seguimiento a '.$record->nombre_completo)
                    ->authorize(fn (Figura $record) => auth()->user()->can('update', $record))->schema(FiguraResource::camposAnotacion())->modalSubmitActionLabel('Guardar')
                    ->action(function (Figura $record, array $data): void {
                        $record->anotaciones()->create($data);
                        Notification::make()->success()->title('Anotación guardada')->send();
                    }),
            ])
            ->recordUrl(fn (Figura $record) => FiguraResource::getUrl('view', ['record' => $record]))
            ->toolbarActions([BulkActionGroup::make([FiguraResource::accionCorreo(), FiguraResource::accionContactos()])])
            ->emptyStateHeading('Todas las figuras han participado')->emptyStateDescription('No hay figuras activas sin formación desde la fecha elegida.')
            ->paginated([25, 50, 100]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('excel')->label('Descargar Excel')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->action(fn (Servicio $servicio): StreamedResponse => $servicio->descargar($this->getFilteredSortedTableQuery()?->get()->whereInstanceOf(Figura::class) ?? [], $this->titulo())),
        ];
    }

    private function titulo(): string
    {
        $u = auth()->user();
        $zona = $u->esDireccion() ? ($this->tableFilters['coordinacion_zona_id']['value'] ?? null) : $u->coordinacion_zona_id;
        $desde = $this->tableFilters['desde']['sin_desde'] ?? now()->startOfYear()->format('Y-m-d');
        $nombre = filled($zona) ? (CoordinacionZona::find((int) $zona)->nombre ?? 'Zona') : Apariencia::ambitoEstatal();

        return 'Figuras sin participación desde el '.CarbonImmutable::parse($desde)->format('d/m/Y')." · {$nombre}";
    }
}
