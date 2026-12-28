<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\SoloMayusculaInicial;
use App\Filament\Resources\SeguimientoResource\Pages;
use App\Models\CoordinacionZona;
use App\Models\Evento;
use App\Models\Figura;
use App\Models\Seguimiento;
use App\Models\TemaPaef;
use App\Models\User;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Visitas de seguimiento a círculos de estudio (con la guía de observación oficial) y reuniones de balance o análisis. Cada quien ve su zona. */
class SeguimientoResource extends Resource
{
    use SoloMayusculaInicial;

    protected static ?string $model = Seguimiento::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Operación';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'visita o reunión';

    protected static ?string $pluralModelLabel = 'visitas y reuniones';

    protected static ?string $slug = 'seguimiento';

    public static function form(Schema $schema): Schema
    {
        $visita = fn (Get $get) => $get('tipo') === 'visita';

        return $schema->components([
            Section::make('Datos')->columns(3)->columnSpanFull()->schema([
                Select::make('tipo')->options(Seguimiento::TIPOS)->required()->live()->default('visita')->columnSpan(2),
                DatePicker::make('fecha')->required()->default(now())->maxDate(now()->endOfDay()),
                Select::make('coordinacion_zona_id')->label('Zona')->options(fn () => CoordinacionZona::opciones())->required()->live()->visible(fn () => auth()->user()->esDireccion()),
                Select::make('formador_id')->label('Quién la realizó')->options(fn (Get $get) => User::opcionesFormador($get('coordinacion_zona_id')))->searchable()->default(fn () => auth()->user()->esCoordinador() ? null : auth()->id())->visible(fn () => ! auth()->user()->esFormador()),
                Select::make('evento_id')->label('Evento de la agenda')->relationship('evento', 'nombre', fn (Builder $query) => $query->whereHas('tema', fn ($t) => $t->where('apartado', 'acompanamiento'))->latest('fecha_inicio'))
                    ->getOptionLabelFromRecordUsing(fn (Evento $record) => $record->fecha_inicio->format('d/m/Y').' '.$record->nombre)->searchable()->preload(),
                Select::make('figura_id')->label('Persona asesora visitada')->relationship('figura', 'nombre_completo', fn (Builder $query) => $query->where('activa', true))->searchable(['nombre_completo', 'rfc'])->visible($visita)->required($visita),
                TextInput::make('lugar')->label(fn (Get $get) => $get('tipo') === 'visita' ? 'Círculo de estudio' : 'Plaza o sede')->maxLength(200),
                TextInput::make('municipio')->label('Municipio')->maxLength(120)->visible($visita),
                TextInput::make('horario')->label('Horario y días de la sesión')->maxLength(160)->visible($visita),
                TextInput::make('asistentes')->integer()->minValue(0)->maxValue(1000)->visible(fn (Get $get) => $get('tipo') !== 'visita'),
            ]),
            Section::make('Quiénes más participaron')->columnSpanFull()->collapsible()
                ->description('Además de quien la realizó: coordinación de zona, técnico docente, personal de la DSE u otro personal institucional. Aparecen en el formato con su espacio para firmar.')
                ->schema([
                    Repeater::make('participantes')->hiddenLabel()->addActionLabel('Agregar persona')->defaultItems(0)->columns(3)->schema([
                        Select::make('tipo')->label('Participó como')->options(Seguimiento::PARTICIPANTES)->required()->default('coordinador_zona'),
                        TextInput::make('nombre')->label('Nombre completo')->required()->maxLength(160)->datalist(fn () => static::nombresSugeridos()),
                        TextInput::make('cargo')->label('Cargo o adscripción')->maxLength(160)->placeholder('Por ejemplo: Jefatura de Departamento, DSE'),
                    ]),
                ]),
            Section::make('Personas educandas')->description('Datos de identificación de la guía de observación.')->columns(4)->columnSpanFull()->visible($visita)->schema([
                TextInput::make('educandos')->label('Presentes al momento de la visita')->integer()->minValue(0)->maxValue(1000),
                TextInput::make('educandos_alfabetizacion')->label('En alfabetización')->integer()->minValue(0)->maxValue(1000),
                TextInput::make('educandos_primaria')->label('En primaria')->integer()->minValue(0)->maxValue(1000),
                TextInput::make('educandos_secundaria')->label('En secundaria')->integer()->minValue(0)->maxValue(1000),
            ]),
            ...static::seccionesGuia($visita),
            Section::make('Retroalimentación')->columns(2)->columnSpanFull()->schema([
                Textarea::make('fortalezas')->label('Fortalezas y buenas prácticas')->rows(4)->maxLength(5000),
                Textarea::make('dificultades')->label('Dificultades observadas')->rows(4)->maxLength(5000),
                Select::make('temas')->label('Temas en que se necesita formación')->relationship('temas', 'nombre_corto', fn (Builder $query) => $query->where('accion', 'curso')->orderBy('orden'))->multiple()->preload()->columnSpanFull()
                    ->visible(fn (Get $get) => $get('tipo') !== 'visita'),
                Textarea::make('acuerdos')->label('Acuerdos y acciones')->rows(3)->maxLength(5000)->columnSpanFull(),
                DatePicker::make('fecha_compromiso')->label('Fecha compromiso'),
                Select::make('estatus')->label('Acuerdos')->options(['pendiente' => 'Pendientes', 'atendido' => 'Atendidos'])->default('pendiente')->required(),
                FileUpload::make('archivos')->label('Evidencia')->multiple()->disk('local')->directory('seguimientos')->visibility('private')->downloadable()->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])->maxSize(10240)->maxFiles(8)->columnSpanFull(),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(4)->columnSpanFull()->schema([
                TextEntry::make('tipo')->formatStateUsing(fn (string $state) => Seguimiento::TIPOS[$state])->columnSpan(2), TextEntry::make('fecha')->date('d/m/Y'), TextEntry::make('zona.nombre')->label('Zona'),
                TextEntry::make('formador.name')->label('Realizó')->placeholder('—'), TextEntry::make('figura.nombre_completo')->label('Persona visitada')->placeholder('—'), TextEntry::make('lugar')->placeholder('—'),
                TextEntry::make('estatus')->label('Acuerdos')->badge()->formatStateUsing(fn (string $state) => ucfirst($state).'s')->color(fn (string $state) => $state === 'atendido' ? 'success' : 'warning'),
            ]),
            Section::make('Quiénes más participaron')->columnSpanFull()->visible(fn (Seguimiento $record) => $record->participantesListos() !== [])->schema([
                TextEntry::make('participantes')->hiddenLabel()->listWithLineBreaks()->bulleted()
                    ->state(fn (Seguimiento $record) => array_map(fn (array $p) => $p['nombre'].' — '.$p['tipo'].($p['cargo'] !== '' ? ', '.$p['cargo'] : ''), $record->participantesListos())),
            ]),
            Section::make('Datos de la visita')->columns(4)->columnSpanFull()->visible(fn (Seguimiento $record) => $record->tipo === 'visita')->schema([
                TextEntry::make('municipio')->placeholder('—'), TextEntry::make('horario')->label('Horario y días')->placeholder('—'),
                TextEntry::make('educandos')->label('Educandos presentes')->placeholder('—'),
                TextEntry::make('niveles')->label('Alfabetización · primaria · secundaria')->state(fn (Seguimiento $record) => implode(' · ', array_map(fn (?int $n) => $n ?? '—', [$record->educandos_alfabetizacion, $record->educandos_primaria, $record->educandos_secundaria]))),
            ]),
            Section::make('Guía de observación')->columnSpanFull()->visible(fn (Seguimiento $record) => $record->tipo === 'visita' && (filled($record->observacion) || filled($record->necesidades)))
                ->schema([View::make('filament.partes.guia-observacion')->viewData(fn (Seguimiento $record) => ['s' => $record])]),
            Section::make('Retroalimentación')->columns(2)->columnSpanFull()->schema([
                TextEntry::make('fortalezas')->placeholder('—'), TextEntry::make('dificultades')->placeholder('—'), TextEntry::make('temas.nombre_corto')->label('Necesita formación en')->badge()->placeholder('—')
                    ->visible(fn (Seguimiento $record) => $record->tipo !== 'visita'),
                TextEntry::make('fecha_compromiso')->label('Fecha compromiso')->date('d/m/Y')->placeholder('—'), TextEntry::make('acuerdos')->columnSpanFull()->placeholder('—'),
                TextEntry::make('respuesta')->label('Respuesta de la coordinación o la Dirección')->columnSpanFull()->placeholder('Sin respuesta'),
            ]),
        ]);
    }

    /**
     * Apartados de la guía oficial: conceptos Sí/No con observación, valoración (coevaluación) y necesidades de formación.
     *
     * @return list<Section>
     */
    protected static function seccionesGuia(Closure $visita): array
    {
        $secciones = [];
        foreach (Seguimiento::GUIA as $apartado => $conceptos) {
            $campos = [];
            foreach ($conceptos as $clave => $texto) {
                $campos[] = Grid::make(['default' => 1, 'md' => 5])->schema([
                    ToggleButtons::make("observacion.items.{$clave}")->label($texto)->options(['si' => 'Sí', 'no' => 'No'])->colors(['si' => 'success', 'no' => 'danger'])->inline()->columnSpan(['md' => 3]),
                    TextInput::make("observacion.notas.{$clave}")->label('Observación')->maxLength(500)->columnSpan(['md' => 2]),
                ]);
            }
            $secciones[] = Section::make($apartado)->columnSpanFull()->visible($visita)->collapsible()->schema($campos);
        }
        $valoracion = [];
        foreach (Seguimiento::VALORACION as $clave => [$aspecto, $criterios]) {
            $valoracion[] = Grid::make(['default' => 1, 'md' => 5])->schema([
                Radio::make("observacion.valoracion.{$clave}")->label($aspecto)->options($criterios)->columnSpan(['md' => 3]),
                Textarea::make("observacion.recomendaciones.{$clave}")->label('Recomendaciones')->rows(3)->maxLength(1000)->columnSpan(['md' => 2]),
            ]);
        }
        $secciones[] = Section::make('Valoración de la persona asesora')->description('Ejercicio de coevaluación con la persona asesora: elige el criterio que describe lo observado.')
            ->columnSpanFull()->visible($visita)->collapsible()->schema($valoracion);
        $secciones[] = Section::make('Necesidades de formación identificadas')->columnSpanFull()->visible($visita)->schema([
            Repeater::make('necesidades')->hiddenLabel()->addActionLabel('Agregar necesidad')->defaultItems(0)->columns(3)->schema([
                Select::make('tema_paef_id')->label('Taller o tema')->options(fn () => TemaPaef::opciones(['nacional', 'estatal']))->searchable()->required(),
                Textarea::make('descripcion')->label('Descripción')->rows(2)->maxLength(1000),
                Textarea::make('justificacion')->label('Justificación')->rows(2)->maxLength(1000),
            ])->helperText('Se anotan también en la ficha de la persona y pesan al sugerir participantes.'),
        ]);

        return $secciones;
    }

    /**
     * Nombres que se sugieren al escribir quién participó: usuarios activos de la propia zona y de la Dirección (sin zona).
     *
     * @return list<string>
     */
    public static function nombresSugeridos(): array
    {
        $usuario = auth()->user();

        return array_values(User::query()->where('activo', true)
            ->when(! $usuario?->esDireccion(), fn (Builder $q) => $q->where(fn (Builder $w) => $w->whereNull('coordinacion_zona_id')->orWhere('coordinacion_zona_id', $usuario?->coordinacion_zona_id)))
            ->orderBy('name')->get(['name'])->map(fn (User $u): string => $u->name)->all());
    }

    /**
     * Formato lleno para imprimir o guardar como PDF, y su descarga en Word. La visita sale con la guía de observación oficial.
     *
     * @return list<Action>
     */
    public static function accionesFormato(): array
    {
        return [
            Action::make('pdf')->label('Imprimir o guardar PDF')->icon(Heroicon::OutlinedPrinter)->color('gray')
                ->url(fn (Seguimiento $record) => route('filament.admin.seguimiento-documento', ['seguimiento' => $record]))->openUrlInNewTab(),
            Action::make('word')->label('Descargar Word')->icon(Heroicon::OutlinedDocumentArrowDown)->color('gray')
                ->url(fn (Seguimiento $record) => route('filament.admin.seguimiento-documento', ['seguimiento' => $record, 'word' => 1])),
        ];
    }

    public static function accionResponder(): Action
    {
        return Action::make('responder')->label('Responder')->icon(Heroicon::OutlinedChatBubbleLeft)->visible(fn () => ! auth()->user()->esFormador())->authorize('update')
            ->fillForm(fn (Seguimiento $record) => ['respuesta' => $record->respuesta, 'estatus' => $record->estatus])
            ->schema([Textarea::make('respuesta')->rows(4)->required()->maxLength(5000), Select::make('estatus')->label('Acuerdos')->options(['pendiente' => 'Pendientes', 'atendido' => 'Atendidos'])->required()])
            ->action(fn (Seguimiento $record, array $data) => $record->update($data));
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn (Builder $query) => $query->with('zona', 'formador', 'figura', 'temas'))->defaultSort('fecha', 'desc')
            ->columns([
                TextColumn::make('fecha')->date('d/m/Y')->sortable(),
                TextColumn::make('tipo')->formatStateUsing(fn (string $state) => ['visita' => 'Visita', 'balance' => 'Balance', 'analisis' => 'Análisis'][$state])->badge()->color('gray'),
                TextColumn::make('figura.nombre_completo')->label('Persona visitada')->placeholder('—')->searchable()->wrap(),
                TextColumn::make('zona.nombre')->label('Zona')->visible(fn () => auth()->user()->esDireccion()),
                TextColumn::make('formador.name')->label('Realizó')->placeholder('—'),
                TextColumn::make('temas.nombre_corto')->label('Necesita formación en')->badge()->limitList(3),
                TextColumn::make('fecha_compromiso')->label('Compromiso')->date('d/m/Y')->placeholder('—')->color(fn (Seguimiento $record) => $record->estatus === 'pendiente' && $record->fecha_compromiso?->isPast() ? 'danger' : null),
                TextColumn::make('estatus')->label('Acuerdos')->badge()->formatStateUsing(fn (string $state) => ucfirst($state).'s')->color(fn (string $state) => $state === 'atendido' ? 'success' : 'warning'),
            ])
            ->filters([
                SelectFilter::make('tipo')->options(Seguimiento::TIPOS), SelectFilter::make('estatus')->label('Acuerdos')->options(['pendiente' => 'Pendientes', 'atendido' => 'Atendidos']),
                SelectFilter::make('coordinacion_zona_id')->label('Zona')->options(fn () => CoordinacionZona::opciones())->visible(fn () => auth()->user()->esDireccion()),
            ])
            ->recordActions([ActionGroup::make(static::accionesFormato())->label('Formato')->icon(Heroicon::OutlinedPrinter)->color('gray')->tooltip('Imprimir, PDF o Word'),
                static::accionResponder(), EditAction::make()])->recordUrl(fn (Seguimiento $record) => static::getUrl('view', ['record' => $record]));
    }

    /** Lleva a la ficha de la persona visitada los temas que necesita. */
    public static function anotarNecesidades(Seguimiento $s): void
    {
        if ($s->tipo !== 'visita' || ! $s->figura_id) {
            return;
        }
        $figura = Figura::withoutGlobalScopes()->find($s->figura_id);
        $descripciones = collect($s->necesidades ?? [])->pluck('descripcion', 'tema_paef_id');
        foreach ($s->temas()->pluck('temas_paef.id') as $tema) {
            $texto = trim('Detectada en la visita del '.$s->fecha->format('d/m/Y').'. '.($descripciones[$tema] ?? ''));
            $figura?->anotaciones()->firstOrCreate(['tipo' => 'necesidad', 'tema_paef_id' => $tema, 'atendida' => false], ['texto' => mb_substr($texto, 0, 2000)]);
        }
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListSeguimientos::route('/'), 'create' => Pages\CreateSeguimiento::route('/nuevo'), 'view' => Pages\ViewSeguimiento::route('/{record}'), 'edit' => Pages\EditSeguimiento::route('/{record}/editar')];
    }
}
