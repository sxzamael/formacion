<?php

namespace App\Filament\Resources;

use App\Enums\EstatusEvento;
use App\Filament\Concerns\SoloMayusculaInicial;
use App\Filament\Resources\EventoResource\Pages;
use App\Filament\Resources\EventoResource\RelationManagers\ParticipantesRelationManager;
use App\Models\CatalogoRaf;
use App\Models\CoordinacionZona;
use App\Models\Evento;
use App\Models\TemaPaef;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Agenda de eventos de formación: se programan aquí y se confirman al importar el RAF por su clave. Cada quien ve su zona y las Oficinas Estatales. */
class EventoResource extends Resource
{
    use SoloMayusculaInicial;

    protected static ?string $model = Evento::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Operación';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'evento';

    protected static ?string $navigationLabel = 'Eventos programados';

    protected static ?string $recordTitleAttribute = 'nombre';

    protected static ?string $slug = 'eventos';

    public static function form(Schema $schema): Schema
    {
        $dir = fn () => auth()->user()->esDireccion();

        return $schema->components([
            Section::make('Qué se va a impartir')->columns(3)->columnSpanFull()->schema([
                Select::make('tema_paef_id')->label('Meta del PAEF a la que suma')->options(fn () => TemaPaef::opciones())->searchable()->required()->live()
                    ->default(fn () => request()->integer('tema') ?: null)->afterStateUpdated(fn (Set $set) => $set('catalogo_raf_id', null)),
                Select::make('catalogo_raf_id')->label('Formación del catálogo RAF')->columnSpan(2)->live()->searchable()
                    ->options(fn (Get $get) => CatalogoRaf::where('activo', true)->when($get('tema_paef_id'), fn ($q, $t) => $q->where(fn ($q) => $q->where('tema_paef_id', $t)->orWhereNull('tema_paef_id')))->orderByRaw('case when tema_paef_id is null then 1 else 0 end')->orderBy('nombre')->pluck('nombre', 'id'))
                    ->helperText('Llena nombre oficial, etapa, temática y horas según los criterios de captura.')
                    ->afterStateUpdated(function (Set $set, $state): void {
                        if ($c = CatalogoRaf::find($state)) {
                            foreach (['nombre' => $c->nombre, 'etapa' => $c->etapa, 'tipo_evento' => $c->tipo_evento, 'tematica' => $c->tematica, 'modalidad' => $c->modalidad, 'duracion' => $c->horas, 'sesiones' => $c->sesiones] as $k => $v) {
                                $set($k, $v);
                            }
                        }
                    }),
                TextInput::make('nombre')->label('Nombre del evento en el RAF')->required()->maxLength(200)->columnSpanFull()->helperText('Se guarda en mayúsculas, sin acentos ni signos, como lo pide el RAF. Puedes agregar la unidad o secuencia al final.'),
                Select::make('etapa')->options(['Inducción' => 'Inducción', 'Inicial' => 'Inicial', 'Continua' => 'Continua'])->required()->default('Continua'),
                Select::make('tipo_evento')->label('Tipo')->options(array_combine(Evento::TIPOS, Evento::TIPOS))->required()->default('Curso'),
                Select::make('modalidad')->options(array_combine(Evento::MODALIDADES, Evento::MODALIDADES))->required()->default('Presencial'),
                TextInput::make('tematica')->label('Temática')->maxLength(120)->columnSpan(2),
                Textarea::make('objetivo')->rows(2)->maxLength(2000)->columnSpanFull(),
            ]),
            Section::make('Cuándo, dónde y quién')->columns(3)->columnSpanFull()->schema([
                Select::make('coordinacion_zona_id')->label('Zona que organiza')->options(fn () => CoordinacionZona::opciones())->required()->live()->visible($dir)->default(fn () => request()->has('zona') ? request()->integer('zona') : 0),
                Select::make('formador_id')->label('Quien imparte')->options(fn (Get $get) => User::opcionesFormador($get('coordinacion_zona_id')))->searchable()->default(fn () => auth()->user()->esCoordinador() ? null : auth()->id())->visible(fn () => ! auth()->user()->esFormador()),
                TextInput::make('cupo')->label('Asistentes esperados')->integer()->minValue(1)->maxValue(5000),
                DatePicker::make('fecha_inicio')->label('Inicio')->required()->live(onBlur: true)->afterStateUpdated(fn (Set $set, Get $get, $state) => blank($get('fecha_fin')) || $get('fecha_fin') < $state ? $set('fecha_fin', $state) : null),
                DatePicker::make('fecha_fin')->label('Término')->required()->afterOrEqual('fecha_inicio'),
                TimePicker::make('hora_inicio')->label('Hora')->seconds(false),
                TextInput::make('duracion')->label('Horas')->integer()->minValue(1)->maxValue(500),
                TextInput::make('sesiones')->integer()->minValue(1)->maxValue(100),
                Select::make('lugar')->label('Lugar (catálogo RAF)')->options(collect(['A Distancia', 'Coordinación de zona', 'Círculo de estudio', 'Oficinas del IEEA o Delegación', 'Plaza comunitaria', 'Planteles educativos', 'Instalaciones públicas', 'Punto de encuentro', 'Otros'])->mapWithKeys(fn ($v) => [$v => $v])),
                TextInput::make('sede')->maxLength(200)->columnSpan(2),
                TextInput::make('enlace')->label('Enlace de la sesión')->url()->maxLength(255),
            ]),
            Section::make('Cierre y evidencias')->columns(2)->columnSpanFull()->visibleOn('edit')->schema([
                Select::make('estatus')->options(fn (?Evento $record) => collect(EstatusEvento::cases())->reject(fn ($e) => $e === EstatusEvento::Conciliado && $record?->estatus !== $e)->mapWithKeys(fn ($e) => [$e->value => $e->getLabel()]))->required(),
                TextInput::make('clave_raf')->label('Clave del evento en el RAF')->placeholder('CZ-17-04-004-26')->regex('/^[A-Za-z]{2,3}-\d{2}-\d{2}-\d{3,4}-\d{2}$/')->maxLength(40)->unique(ignoreRecord: true)
                    ->helperText('Al importar el reporte RAF, el evento se confirma solo con esta clave.'),
                CheckboxList::make('evidencias')->label('Evidencias completas')->options(Evento::EVIDENCIAS),
                FileUpload::make('archivos')->label('Archivos')->multiple()->disk('local')->directory('evidencias')->visibility('private')->downloadable()
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])->maxSize(10240)->maxFiles(12)->helperText('PDF o fotografías, hasta 10 MB cada uno.'),
                Textarea::make('observaciones')->rows(3)->maxLength(4000)->columnSpanFull(),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([Section::make()->columns(4)->columnSpanFull()->schema([
            TextEntry::make('estatus')->badge(), TextEntry::make('tema.etiqueta')->label('Meta del PAEF'), TextEntry::make('zona.nombre')->label('Zona que organiza'), TextEntry::make('formador.name')->label('Imparte')->placeholder('Sin asignar'),
            TextEntry::make('fecha_inicio')->label('Inicio')->date('d/m/Y'), TextEntry::make('fecha_fin')->label('Término')->date('d/m/Y'), TextEntry::make('hora_inicio')->label('Hora')->placeholder('—'), TextEntry::make('duracion')->label('Horas')->placeholder('—'),
            TextEntry::make('modalidad'), TextEntry::make('lugar')->placeholder('—'), TextEntry::make('sede')->placeholder('—'), TextEntry::make('clave_raf')->label('Clave RAF')->placeholder('Sin capturar')->copyable(),
            TextEntry::make('enlace')->url(fn (?string $state) => $state, true)->placeholder('—'),
            TextEntry::make('evidencias')->badge()->formatStateUsing(fn (string $state) => Evento::EVIDENCIAS[$state] ?? $state)->placeholder('Ninguna')->columnSpan(3),
            TextEntry::make('objetivo')->columnSpanFull()->placeholder('—'), TextEntry::make('observaciones')->columnSpanFull()->placeholder('—'),
        ])]);
    }

    public static function accionFicha(): Action
    {
        return Action::make('ficha')->label('Datos para el RAF')->icon(Heroicon::OutlinedClipboardDocument)->color('gray')->modalHeading('Datos para capturar en el RAF')
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar')->modalContent(fn (Evento $record) => view('filament.partes.ficha-raf', ['e' => $record->loadMissing('zona', 'formador.figura', 'figuras', 'catalogo')]));
    }

    public static function accionRealizado(): Action
    {
        return Action::make('realizado')->label('Marcar realizado')->icon(Heroicon::OutlinedCheckCircle)->color('success')->authorize('update')
            ->visible(fn (Evento $record) => $record->estatus === EstatusEvento::Programado)->requiresConfirmation()->modalDescription('Pasa a pendientes de capturar en el RAF.')
            ->action(function (Evento $record): void {
                $record->update(['estatus' => EstatusEvento::Realizado]);
                Notification::make()->success()->title('Evento realizado')->body('Registra asistencia y captúralo en el RAF.')->send();
            });
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn (Builder $query) => $query->with('zona', 'tema', 'formador')->withCount('figuras'))
            ->columns([
                TextColumn::make('fecha_inicio')->label('Fecha')->date('d/m/Y')->sortable(),
                TextColumn::make('nombre')->label('Evento')->searchable()->wrap()->description(fn (Evento $record) => $record->tema?->etiqueta),
                TextColumn::make('zona.nombre')->label('Zona')->toggleable(),
                TextColumn::make('formador.name')->label('Imparte')->placeholder('Sin asignar')->searchable(),
                TextColumn::make('figuras_count')->label('Invitados')->alignEnd(),
                TextColumn::make('modalidad')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('estatus')->badge(),
                TextColumn::make('clave_raf')->label('Clave RAF')->placeholder('—')->toggleable(),
            ])->defaultSort('fecha_inicio', 'desc')
            ->filters([
                SelectFilter::make('estatus')->options(EstatusEvento::class)->multiple(),
                SelectFilter::make('coordinacion_zona_id')->label('Zona')->options(fn () => CoordinacionZona::opciones())->visible(fn () => auth()->user()->esDireccion()),
                SelectFilter::make('tema_paef_id')->label('Tema')->options(fn () => TemaPaef::opciones())->searchable(),
                SelectFilter::make('formador_id')->label('Imparte')->options(fn () => User::opcionesFormador()),
            ])
            ->recordActions([static::accionRealizado(), static::accionFicha(), EditAction::make()])
            ->recordUrl(fn (Evento $record) => static::getUrl('view', ['record' => $record]));
    }

    /** La zona y, para formadores, quien imparte se fijan en el servidor. */
    public static function asegurar(array $data): array
    {
        $u = auth()->user();
        if (! $u->esDireccion()) {
            $data['coordinacion_zona_id'] = $u->coordinacion_zona_id;
        }
        if ($u->esFormador()) {
            $data['formador_id'] = $u->id;
        }

        return $data;
    }

    public static function getRelations(): array
    {
        return [ParticipantesRelationManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListEventos::route('/'), 'create' => Pages\CreateEvento::route('/nuevo'), 'view' => Pages\ViewEvento::route('/{record}'), 'edit' => Pages\EditEvento::route('/{record}/editar')];
    }
}
