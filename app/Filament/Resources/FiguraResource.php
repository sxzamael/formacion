<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\SoloMayusculaInicial;
use App\Filament\Resources\FiguraResource\Pages;
use App\Filament\Resources\FiguraResource\RelationManagers;
use App\Models\Anotacion;
use App\Models\CoordinacionZona;
use App\Models\Curso;
use App\Models\Figura;
use App\Models\FiguraPaef;
use App\Models\Paef;
use App\Models\RolOperativo;
use App\Models\TemaPaef;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class FiguraResource extends Resource
{
    use SoloMayusculaInicial;

    protected static ?string $model = Figura::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Operación';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'figura educativa';

    protected static ?string $pluralModelLabel = 'figuras educativas';

    protected static ?string $recordTitleAttribute = 'nombre_completo';

    protected static ?string $slug = 'figuras';

    public static function ejercicio(): int
    {
        return Paef::vigente()?->ejercicio ?? (int) now()->year;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('zona', 'rolOperativo.figuraPaef', 'formador')->conEstatus(static::ejercicio());
    }

    /** Lo que llega de SASA no se edita aquí: se corrige en SASA y se vuelve a sincronizar. */
    protected static function deSasa(): \Closure
    {
        return fn (?Figura $record): bool => $record?->origen === 'sasa';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos generales')->columns(3)->columnSpanFull()
                ->description(fn (?Figura $record) => $record?->origen === 'sasa' ? 'Estos datos vienen de SASA y se actualizan solos.' : null)->schema([
                    TextInput::make('rfc')->label('RFC')->required()->length(13)->regex('/^[A-Za-zÑñ&]{4}\d{6}[A-Za-z0-9]{3}$/u')
                        ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule) => $rule)->disabledOn('edit')->dehydrated(fn (string $operation) => $operation === 'create'),
                    TextInput::make('curp')->label('CURP')->length(18)->disabled(static::deSasa()),
                    Toggle::make('activa')->label('Activa')->default(true)->inline(false)->disabled(static::deSasa()),
                    TextInput::make('nombre')->label('Nombre(s)')->required()->maxLength(120)->disabled(static::deSasa()),
                    TextInput::make('paterno')->label('Apellido paterno')->required()->maxLength(80)->disabled(static::deSasa()),
                    TextInput::make('materno')->label('Apellido materno')->maxLength(80)->disabled(static::deSasa()),
                    Select::make('coordinacion_zona_id')->label('Coordinación de zona')->options(fn () => CoordinacionZona::opciones())->required()
                        ->default(fn () => auth()->user()->coordinacion_zona_id)->visible(fn () => auth()->user()->esDireccion())->disabled(static::deSasa()),
                    Select::make('rol_operativo_id')->label('Rol')->options(fn () => RolOperativo::orderBy('nombre')->pluck('nombre', 'id'))->searchable()->required()->disabled(static::deSasa()),
                    Select::make('formador_id')->label('Formador asignado')->options(fn (Get $get) => User::opcionesFormador($get('coordinacion_zona_id')))->searchable(),
                    TextInput::make('telefono')->label('Teléfono')->tel()->maxLength(60),
                    TextInput::make('email')->label('Correo electrónico')->email()->maxLength(160),
                    TextInput::make('escolaridad')->maxLength(120)->disabled(static::deSasa()),
                ]),
            Section::make('Perfil formativo')->columns(3)->columnSpanFull()->description('Sirve para decidir qué ofrecerle, cuándo y con quién contar para compartir temas.')->schema([
                TextInput::make('area_estudios')->label('Área de estudios o profesión')->maxLength(160),
                TextInput::make('anios_experiencia')->label('Años en educación de adultos')->integer()->minValue(0)->maxValue(70),
                Select::make('nivel_digital')->label('Manejo de tecnología')->options(Figura::NIVEL_DIGITAL),
                Select::make('temasDominio')->label('Temas que domina')->relationship('temasDominio', 'nombre_corto', fn (Builder $query) => $query->where('accion', 'curso')->orderBy('orden'))->multiple()->preload(),
                Toggle::make('interes_replicar')->label('Dispuesta a compartir sus temas con otras figuras')->inline(false),
                TextInput::make('lengua_indigena')->label('Lengua indígena que habla')->maxLength(80),
                CheckboxList::make('niveles_atiende')->label('Niveles que atiende')->options(['alfabetizacion' => 'Alfabetización', 'primaria' => 'Primaria', 'secundaria' => 'Secundaria']),
                CheckboxList::make('modalidad_preferida')->label('Modalidad que prefiere')->options(['presencial' => 'Presencial', 'distancia' => 'A distancia', 'autoformacion' => 'Autoformación']),
                CheckboxList::make('equipamiento')->label('Con qué cuenta')->options(['computadora' => 'Computadora', 'celular' => 'Celular con datos', 'internet' => 'Internet en casa']),
                CheckboxList::make('dias_disponibles')->label('Días disponibles')->options(Figura::DIAS)->columns(2),
                Select::make('horario_preferido')->label('Horario')->options(['matutino' => 'Matutino', 'vespertino' => 'Vespertino', 'nocturno' => 'Nocturno', 'indistinto' => 'Indistinto']),
                CheckboxList::make('certificaciones')->label('Certificaciones CONOCER')->options(['EC0076' => 'EC0076', 'EC0217.01' => 'EC0217.01', 'EC0120.01' => 'EC0120.01', 'EC1454' => 'EC1454', 'EC1455' => 'EC1455'])->columns(2),
                Textarea::make('experiencia')->label('Experiencia relevante')->rows(3)->maxLength(4000)->columnSpanFull(),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $accion = ['curso' => 'Curso o taller', 'reunion' => 'Reunión de balance', 'visita' => 'Visita de seguimiento', 'presencial' => 'Sesión presencial'];
        $lista = fn (array $opciones) => fn ($state) => $opciones[$state] ?? $state;

        return $schema->components([
            Section::make('Situación en '.static::ejercicio())->columns(4)->columnSpanFull()->schema([
                TextEntry::make('estatus_formacion')->label('Formación')->badge()->formatStateUsing(fn (string $state) => Figura::ESTATUS[$state])
                    ->color(fn (string $state) => ['sin' => 'danger', 'parcial' => 'warning', 'completo' => 'success'][$state]),
                TextEntry::make('cumplidos')->label('Ya tiene')->state(fn (Figura $record) => collect($record->requisitos)->filter()->keys()->map(fn ($k) => $accion[$k])->all())->badge()->color('success')->placeholder('Nada todavía'),
                TextEntry::make('pendientes')->label('Le falta')->state(fn (Figura $record) => collect($record->requisitos)->reject(fn ($v) => $v)->keys()->map(fn ($k) => $accion[$k])->all())->badge()->color('danger')->placeholder('Nada pendiente'),
                TextEntry::make('conteo')->label('Participaciones')->state(fn (Figura $record) => "{$record->cursos} cursos, {$record->reuniones} reuniones, {$record->visitas} visitas"),
                TextEntry::make('sugerencias')->label('Qué conviene ofrecerle')->columnSpanFull()->listWithLineBreaks()
                    ->state(fn (Figura $record) => collect($record->sugerencias(static::ejercicio()))->map(fn ($s) => $s['tema'].' ('.mb_strtolower($s['motivo']).')')->all())
                    ->placeholder('Sin objetivos, necesidades ni intereses anotados. Agrégalos abajo, en Anotaciones.'),
            ]),
            Section::make('Datos generales')->columns(4)->columnSpanFull()->schema([
                TextEntry::make('rfc')->label('RFC')->copyable(),
                TextEntry::make('rolOperativo.nombre')->label('Rol')->placeholder('Sin rol'),
                TextEntry::make('zona.nombre')->label('Zona')->placeholder('Sin zona'),
                TextEntry::make('formador.name')->label('Formador asignado')->placeholder('Sin asignar'),
                IconEntry::make('activa')->boolean(),
                TextEntry::make('situacion')->label('Estatus en SASA')->placeholder('Sin dato'),
                TextEntry::make('telefono')->label('Teléfono')->placeholder('Sin dato'),
                TextEntry::make('email')->label('Correo')->placeholder('Sin dato'),
            ]),
            Section::make('Perfil formativo')->columns(4)->columnSpanFull()->collapsible()->schema([
                TextEntry::make('area_estudios')->label('Área de estudios')->placeholder('Sin capturar'),
                TextEntry::make('anios_experiencia')->label('Años de experiencia')->placeholder('Sin capturar'),
                TextEntry::make('nivel_digital')->label('Manejo de tecnología')->formatStateUsing($lista(Figura::NIVEL_DIGITAL))->placeholder('Sin capturar'),
                TextEntry::make('temasDominio.nombre_corto')->label('Temas que domina')->badge()->placeholder('Sin capturar'),
                TextEntry::make('modalidad_preferida')->label('Modalidad que prefiere')->badge()->formatStateUsing($lista(['presencial' => 'Presencial', 'distancia' => 'A distancia', 'autoformacion' => 'Autoformación']))->placeholder('Sin capturar'),
                TextEntry::make('dias_disponibles')->label('Días disponibles')->badge()->formatStateUsing($lista(Figura::DIAS))->placeholder('Sin capturar'),
                TextEntry::make('horario_preferido')->label('Horario')->placeholder('Sin capturar'),
                TextEntry::make('certificaciones')->label('Certificaciones')->badge()->placeholder('Ninguna'),
                TextEntry::make('experiencia')->columnSpanFull()->placeholder('Sin capturar'),
            ]),
            Section::make('Registro completo de SASA')->columnSpanFull()->collapsed()->visible(fn (Figura $record) => auth()->user()->esDireccion() && $record->datos_sasa)
                ->schema([KeyValueEntry::make('datos_sasa')->hiddenLabel()->keyLabel('Campo')->valueLabel('Valor')]),
        ]);
    }

    /** Campos de una anotación; los comparten la lista, la ficha y las acciones masivas. */
    public static function camposAnotacion(): array
    {
        return [
            Select::make('tipo')->options(Anotacion::TIPOS)->required()->live()->default('no_participo'),
            Select::make('motivo')->options(Anotacion::MOTIVOS)->visible(fn (Get $get) => $get('tipo') === 'no_participo')->required(fn (Get $get) => $get('tipo') === 'no_participo'),
            Select::make('tema_paef_id')->label('Tema')->options(fn () => TemaPaef::opciones())->searchable()
                ->visible(fn (Get $get) => $get('tipo') !== 'nota')->required(fn (Get $get) => in_array($get('tipo'), ['objetivo', 'necesidad', 'interes'], true) && blank($get('curso_id')))->live(),
            Select::make('curso_id')->label('Curso en línea (si aplica)')->options(fn () => Curso::orderBy('orden')->pluck('nombre', 'id'))->live()
                ->visible(fn (Get $get) => in_array($get('tipo'), ['objetivo', 'necesidad', 'interes'], true)),
            DatePicker::make('para_fecha')->label('Para cuándo')->visible(fn (Get $get) => $get('tipo') === 'objetivo'),
            Textarea::make('texto')->label('Comentario')->rows(3)->maxLength(2000)->required(fn (Get $get) => $get('tipo') === 'nota' || $get('motivo') === 'otro'),
        ];
    }

    public static function table(Table $table): Table
    {
        $zona = fn () => auth()->user()->esDireccion();

        return $table
            ->columns([
                TextColumn::make('nombre_completo')->label('Nombre')->searchable()->sortable()->wrap()->description(fn (Figura $r) => $r->rfc),
                TextColumn::make('rfc')->label('RFC')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('rolOperativo.figuraPaef.nombre')->label('Rol PAEF')->wrap()->toggleable()->placeholder('Sin rol'),
                TextColumn::make('zona.nombre')->label('Zona')->sortable(query: fn (Builder $query, string $direction) => $query->orderBy('coordinacion_zona_id', $direction))->visible($zona)->placeholder('—'),
                TextColumn::make('formador.name')->label('Formador')->placeholder('Sin asignar')->toggleable(),
                TextColumn::make('estatus_formacion')->label('Formación')->badge()->formatStateUsing(fn (string $state) => Figura::ESTATUS[$state])
                    ->color(fn (string $state) => ['sin' => 'danger', 'parcial' => 'warning', 'completo' => 'success'][$state]),
                TextColumn::make('cursos')->label('Cursos')->sortable()->alignEnd(),
                TextColumn::make('reuniones')->label('Reuniones')->sortable()->alignEnd(),
                TextColumn::make('visitas')->label('Visitas')->sortable()->alignEnd(),
                TextColumn::make('presenciales')->label('Presenciales')->sortable()->alignEnd()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('situacion')->label('Estatus SASA')->toggleable(isToggledHiddenByDefault: true)->placeholder('—'),
            ])
            ->defaultSort('nombre_completo')
            ->filters([
                TernaryFilter::make('activa')->label('Activa')->default(true),
                SelectFilter::make('coordinacion_zona_id')->label('Zona')->options(fn () => CoordinacionZona::opciones())->visible($zona),
                SelectFilter::make('figura_paef')->label('Rol PAEF')->options(fn () => FiguraPaef::orderBy('orden')->pluck('nombre', 'id'))
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'], fn ($q, $v) => $q->whereHas('rolOperativo', fn ($r) => $r->where('figura_paef_id', $v)))),
                SelectFilter::make('falta')->label('Le falta')->options(['curso' => 'Curso o taller', 'reunion' => 'Reunión de balance', 'visita' => 'Visita de seguimiento', 'nada' => 'Cualquier participación'])
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'], fn ($q, $v) => $q->whereDoesntHave('participaciones', fn ($p) => $p->whereHas('evento',
                        fn ($e) => $e->where('ejercicio', static::ejercicio())->when($v !== 'nada', fn ($x) => $x->whereHas('tema', fn ($t) => $t->where('accion', $v))))))),
                SelectFilter::make('sin_tema')->label('No ha tomado el tema')->options(fn () => TemaPaef::opciones())->searchable()
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'], fn ($q, $v) => $q->whereDoesntHave('participaciones', fn ($p) => $p->whereHas('evento', fn ($e) => $e->where('ejercicio', static::ejercicio())->where('tema_paef_id', $v))))),
                SelectFilter::make('anotada')->label('Tiene anotado')->options(Anotacion::TIPOS)
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'], fn ($q, $v) => $q->whereHas('anotaciones', fn ($a) => $a->where('tipo', $v)->where('atendida', false)))),
                Filter::make('mias')->label('Solo mis figuras asignadas')->toggle()->query(fn (Builder $query) => $query->where('formador_id', auth()->id())),
            ])
            ->recordActions([
                Action::make('anotar')->label('Anotar')->icon(Heroicon::OutlinedPencilSquare)->modalHeading(fn (Figura $record) => 'Anotar sobre '.$record->nombre_completo)
                    ->authorize('update')->schema(static::camposAnotacion())->modalSubmitActionLabel('Guardar')
                    ->action(function (Figura $record, array $data): void {
                        $record->anotaciones()->create($data);
                        Notification::make()->success()->title('Anotación guardada')->send();
                    }),
                EditAction::make()->label('Perfil'),
            ])
            ->recordUrl(fn (Figura $record) => static::getUrl('view', ['record' => $record]))
            ->toolbarActions([BulkActionGroup::make([
                BulkAction::make('asignar')->label('Asignar formador')->icon(Heroicon::OutlinedAcademicCap)
                    ->schema([Select::make('formador_id')->label('Formador')->options(fn () => User::opcionesFormador())->required()])
                    ->action(function (Collection $records, array $data): void {
                        Figura::whereKey($records->modelKeys())->update(['formador_id' => $data['formador_id']]);
                        Notification::make()->success()->title($records->count().' figuras asignadas')->send();
                    })->deselectRecordsAfterCompletion(),
                BulkAction::make('objetivo')->label('Marcar como objetivo')->icon(Heroicon::OutlinedFlag)
                    ->schema([Select::make('tema_paef_id')->label('Tema por ofrecer')->options(fn () => TemaPaef::opciones())->searchable()->required(), DatePicker::make('para_fecha')->label('Para cuándo'),
                        Textarea::make('texto')->label('Comentario')->rows(2)->maxLength(2000)])
                    ->action(function (Collection $records, array $data): void {
                        foreach ($records as $f) {
                            $f->anotaciones()->updateOrCreate(['tipo' => 'objetivo', 'tema_paef_id' => $data['tema_paef_id'], 'atendida' => false], ['para_fecha' => $data['para_fecha'], 'texto' => $data['texto']]);
                        }
                        Notification::make()->success()->title($records->count().' figuras marcadas como objetivo')->send();
                    })->deselectRecordsAfterCompletion(),
                BulkAction::make('baja')->label('Marcar como inactivas')->icon(Heroicon::OutlinedUserMinus)->color('danger')->requiresConfirmation()
                    ->modalDescription('Dejan de contar en el padrón. Su historial se conserva.')->visible(fn () => ! auth()->user()->esFormador())
                    ->action(fn (Collection $records) => Figura::whereKey($records->modelKeys())->where('origen', '<>', 'sasa')->update(['activa' => false]))->deselectRecordsAfterCompletion(),
            ])]);
    }

    public static function getRelations(): array
    {
        return [RelationManagers\AnotacionesRelationManager::class, RelationManagers\HistorialRelationManager::class, RelationManagers\ConstanciasRelationManager::class, RelationManagers\SeguimientosRelationManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListFiguras::route('/'), 'create' => Pages\CreateFigura::route('/nueva'), 'view' => Pages\ViewFigura::route('/{record}'), 'edit' => Pages\EditFigura::route('/{record}/perfil')];
    }
}
