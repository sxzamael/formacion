<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\SoloMayusculaInicial;
use App\Filament\Resources\SeguimientoResource\Pages;
use App\Models\CoordinacionZona;
use App\Models\Evento;
use App\Models\Figura;
use App\Models\Seguimiento;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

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
        $niveles = ['si' => 'Adecuado', 'parcial' => 'Por mejorar', 'no' => 'No se observa'];

        return $schema->components([
            Section::make('Datos')->columns(3)->columnSpanFull()->schema([
                Select::make('tipo')->options(Seguimiento::TIPOS)->required()->live()->default('visita')->columnSpan(2),
                DatePicker::make('fecha')->required()->default(now())->maxDate(now()->endOfDay()),
                Select::make('coordinacion_zona_id')->label('Zona')->options(fn () => CoordinacionZona::opciones())->required()->live()->visible(fn () => auth()->user()->esDireccion()),
                Select::make('formador_id')->label('Quién la realizó')->options(fn (Get $get) => User::opcionesFormador($get('coordinacion_zona_id')))->searchable()->default(fn () => auth()->user()->esCoordinador() ? null : auth()->id())->visible(fn () => ! auth()->user()->esFormador()),
                Select::make('evento_id')->label('Evento de la agenda')->relationship('evento', 'nombre', fn (Builder $query) => $query->whereHas('tema', fn ($t) => $t->where('apartado', 'acompanamiento'))->latest('fecha_inicio'))
                    ->getOptionLabelFromRecordUsing(fn (Evento $record) => $record->fecha_inicio->format('d/m/Y').' '.$record->nombre)->searchable()->preload(),
                Select::make('figura_id')->label('Persona asesora visitada')->relationship('figura', 'nombre_completo', fn (Builder $query) => $query->where('activa', true))->searchable(['nombre_completo', 'rfc'])->visible($visita)->required($visita),
                TextInput::make('lugar')->label('Círculo de estudio, plaza o sede')->maxLength(200),
                TextInput::make('educandos')->label('Educandos presentes')->integer()->minValue(0)->maxValue(1000)->visible($visita),
                TextInput::make('asistentes')->integer()->minValue(0)->maxValue(1000)->visible(fn (Get $get) => $get('tipo') !== 'visita'),
            ]),
            Section::make('Guía de observación')->columns(3)->columnSpanFull()->visible($visita)
                ->schema(collect(Seguimiento::OBSERVACION)->map(fn ($txt, $k) => Select::make("observacion.{$k}")->label($txt)->options($niveles))->values()->all()),
            Section::make('Retroalimentación')->columns(2)->columnSpanFull()->schema([
                Textarea::make('fortalezas')->label('Fortalezas y buenas prácticas')->rows(4)->maxLength(5000),
                Textarea::make('dificultades')->label('Dificultades observadas')->rows(4)->maxLength(5000),
                Select::make('temas')->label('Temas en que se necesita formación')->relationship('temas', 'nombre_corto', fn (Builder $query) => $query->where('accion', 'curso')->orderBy('orden'))->multiple()->preload()->columnSpanFull()
                    ->helperText('En una visita se anotan también en la ficha de la persona, y pesan al sugerir participantes.'),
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
            Section::make('Guía de observación')->columns(3)->columnSpanFull()->visible(fn (Seguimiento $record) => $record->tipo === 'visita' && array_filter($record->observacion ?? []))
                ->schema(collect(Seguimiento::OBSERVACION)->map(fn ($txt, $k) => TextEntry::make("observacion.{$k}")->label($txt)->badge()->formatStateUsing(fn (string $state) => ['si' => 'Adecuado', 'parcial' => 'Por mejorar', 'no' => 'No se observa'][$state] ?? $state)
                    ->color(fn (string $state) => ['si' => 'success', 'parcial' => 'warning', 'no' => 'danger'][$state] ?? 'gray')->placeholder('Sin registrar'))->values()->all()),
            Section::make('Retroalimentación')->columns(2)->columnSpanFull()->schema([
                TextEntry::make('fortalezas')->placeholder('—'), TextEntry::make('dificultades')->placeholder('—'), TextEntry::make('temas.nombre_corto')->label('Necesita formación en')->badge()->placeholder('—'),
                TextEntry::make('fecha_compromiso')->label('Fecha compromiso')->date('d/m/Y')->placeholder('—'), TextEntry::make('acuerdos')->columnSpanFull()->placeholder('—'),
                TextEntry::make('respuesta')->label('Respuesta de la coordinación o la Dirección')->columnSpanFull()->placeholder('Sin respuesta'),
            ]),
        ]);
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
            ->recordActions([static::accionResponder(), EditAction::make()])->recordUrl(fn (Seguimiento $record) => static::getUrl('view', ['record' => $record]));
    }

    /** Lleva a la ficha de la persona visitada los temas que necesita. */
    public static function anotarNecesidades(Seguimiento $s): void
    {
        if ($s->tipo !== 'visita' || ! $s->figura_id) {
            return;
        }
        $figura = Figura::withoutGlobalScopes()->find($s->figura_id);
        foreach ($s->temas()->pluck('temas_paef.id') as $tema) {
            $figura?->anotaciones()->firstOrCreate(['tipo' => 'necesidad', 'tema_paef_id' => $tema, 'atendida' => false], ['texto' => 'Detectada en la visita del '.$s->fecha->format('d/m/Y')]);
        }
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListSeguimientos::route('/'), 'create' => Pages\CreateSeguimiento::route('/nuevo'), 'view' => Pages\ViewSeguimiento::route('/{record}'), 'edit' => Pages\EditSeguimiento::route('/{record}/editar')];
    }
}
