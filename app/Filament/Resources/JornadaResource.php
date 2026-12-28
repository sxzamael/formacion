<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\SoloDireccion;
use App\Filament\Resources\JornadaResource\Pages;
use App\Filament\Resources\JornadaResource\RelationManagers\InscripcionesRelationManager;
use App\Models\CoordinacionZona;
use App\Models\Jornada;
use App\Services\CorreoFiguras;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Jornadas nacionales de formación en línea: cursos, periodo de inscripción, inscripciones y solicitudes de alta a la Dirección Nacional. Solo Dirección. */
class JornadaResource extends Resource
{
    use SoloDireccion;

    protected static ?string $model = Jornada::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string|UnitEnum|null $navigationGroup = 'Operación';

    protected static ?int $navigationSort = 6;

    protected static ?string $modelLabel = 'jornada en línea';

    protected static ?string $pluralModelLabel = 'jornadas en línea';

    protected static ?string $slug = 'jornadas';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Jornada')->columns(3)->columnSpanFull()->schema([
                TextInput::make('ejercicio')->integer()->required()->minValue(2020)->maxValue(2100)->default(fn () => now()->year),
                TextInput::make('numero')->label('Número de jornada')->integer()->required()->minValue(1)->maxValue(20)
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule, Get $get) => $rule->where('ejercicio', $get('ejercicio'))),
                TextInput::make('max_cursos')->label('Cursos por figura')->integer()->required()->minValue(1)->maxValue(5)->default(2),
                TextInput::make('nombre')->required()->maxLength(160)->columnSpanFull()->placeholder('3.ª Jornada Nacional de Formación en Línea 2026'),
                DatePicker::make('inscripcion_inicio')->label('Inscripción desde')->required(),
                DatePicker::make('inscripcion_fin')->label('Inscripción hasta')->required()->afterOrEqual('inscripcion_inicio')
                    ->helperText('Fuera de estas fechas la figura ya no puede inscribirse en línea; DSE sí desde aquí.'),
                DatePicker::make('inicio')->label('La jornada inicia'),
                DatePicker::make('fin')->label('La jornada termina')->afterOrEqual('inicio'),
            ]),
            Section::make('Cursos que se ofrecen')->columnSpanFull()->schema([
                CheckboxList::make('cursos')->hiddenLabel()->relationship('cursos', 'nombre', fn ($query) => $query->orderBy('cursos.orden'))
                    ->columns(2)->required()->bulkToggleable(),
            ]),
            Section::make('Página de inscripción')->columns(2)->columnSpanFull()->collapsible()
                ->description('Cómo se ve la página donde se inscriben las figuras. Sin nada aquí se usa el diseño del sistema.')->schema([
                    FileUpload::make('logo')->image()->disk('public')->directory('jornadas')->visibility('public')->maxSize(2048)
                        ->imageEditor()->helperText('PNG o JPG, hasta 2 MB. Se muestra arriba del formulario.'),
                    FileUpload::make('imagen')->label('Imagen de portada')->image()->disk('public')->directory('jornadas')->visibility('public')->maxSize(2048)
                        ->imageEditor()->helperText('Banner horizontal (por ejemplo 1200 × 400), hasta 2 MB. También encabeza los correos de invitación.'),
                    ColorPicker::make('color')->label('Color principal')->regex('/^#[0-9A-Fa-f]{6}$/')
                        ->helperText('Botones y detalles. El texto se pone blanco o negro, el que mejor se lea.'),
                    ColorPicker::make('color_fondo')->label('Color de fondo')->regex('/^#[0-9A-Fa-f]{6}$/')->helperText('Fondo de la página, alrededor del formulario.'),
                    Textarea::make('bienvenida')->label('Texto de bienvenida')->rows(3)->maxLength(1000)->columnSpanFull()->placeholder(Jornada::BIENVENIDA)
                        ->hintAction(Action::make('usarSugerido')->label('Usar el texto sugerido para editarlo')->icon(Heroicon::OutlinedSparkles)
                            ->action(fn (Set $set) => $set('bienvenida', Jornada::BIENVENIDA)))
                        ->helperText(fn () => 'Va debajo del plazo de inscripción, para motivar o dar indicaciones. Vacío, se usa el sugerido (el texto gris). Campos: '
                            .collect(Jornada::CAMPOS_PAGINA)->map(fn ($d, $c) => "{$c} {$d}")->implode(' · ').'.'),
                ]),
            Section::make('Invitación por correo')->columnSpanFull()->collapsible()->collapsed()
                ->description('Mensaje que se propone al usar «Invitar por correo». Cada coordinación puede agregar su propio texto, que se pone donde escribas {mensaje_zona}.')->schema([
                    TextInput::make('invitacion_asunto')->label('Asunto')->maxLength(200)->placeholder(Jornada::ASUNTO),
                    Textarea::make('invitacion_mensaje')->label('Mensaje')->rows(12)->maxLength(5000)->placeholder(Jornada::MENSAJE)
                        ->helperText(fn () => 'Campos: '.collect([...CorreoFiguras::CAMPOS, ...Jornada::CAMPOS_INVITACION])->map(fn ($d, $c) => "{$c} {$d}")->implode(' · ').'. Vacío, se usa el mensaje sugerido.'),
                    Fieldset::make('Texto de cada coordinación de zona')->columns(2)->schema(fn () => collect(CoordinacionZona::opciones())
                        ->map(fn (string $nombre, int|string $id) => Textarea::make("mensajes_zona.{$id}")->label($nombre)->rows(3)->maxLength(1000)
                            ->placeholder('Por ejemplo: dudas con tu formadora al 777 000 0000 o en la oficina de la coordinación.'))->values()->all()),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('inscripcion_inicio', 'desc')->modifyQueryUsing(fn ($query) => $query->withCount(['inscripciones', 'cursos']))->columns([
            TextColumn::make('nombre')->searchable()->wrap()->description(fn (Jornada $record) => "Ejercicio {$record->ejercicio}"),
            TextColumn::make('inscripcion_inicio')->label('Inscripción')->date('d/m/Y')->description(fn (Jornada $record) => 'al '.$record->inscripcion_fin->format('d/m/Y')),
            TextColumn::make('estado')->label('Estado')->badge()
                ->state(fn (Jornada $record) => $record->inscripcionAbierta() ? 'Inscripción abierta' : ($record->inscripcion_inicio->isFuture() ? 'Próxima' : 'Inscripción cerrada'))
                ->color(fn (string $state) => match ($state) {
                    'Inscripción abierta' => 'success',
                    'Próxima' => 'info',
                    default => 'gray',
                }),
            TextColumn::make('cursos_count')->label('Cursos'),
            TextColumn::make('inscripciones_count')->label('Inscripciones'),
        ])->recordActions([EditAction::make()->label('Abrir')]);
    }

    public static function getRelations(): array
    {
        return [InscripcionesRelationManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListJornadas::route('/'), 'create' => Pages\CreateJornada::route('/nueva'), 'edit' => Pages\EditJornada::route('/{record}')];
    }
}
