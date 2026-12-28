<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\SoloDireccion;
use App\Filament\Concerns\SoloMayusculaInicial;
use App\Filament\Resources\ReglaClasificacionResource\Pages\AdministrarReglaClasificacion;
use App\Models\ReglaClasificacion;
use App\Models\TemaPaef;
use App\Services\Clasificador;
use App\Support\Texto;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Reglas que asignan el tema del PAEF a cada evento del RAF según su nombre (y opcionalmente su tipo). Gana la primera que coincide. Solo Dirección. */
class ReglaClasificacionResource extends Resource
{
    use SoloDireccion;
    use SoloMayusculaInicial;

    protected static ?string $model = ReglaClasificacion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFunnel;

    protected static string|UnitEnum|null $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'regla';

    protected static ?string $pluralModelLabel = 'reglas de clasificación';

    protected static ?string $slug = 'reglas';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('patron')->label('Texto o expresión que debe aparecer en el nombre')->required()->maxLength(255)->columnSpanFull()->live(onBlur: true)
                ->helperText('En mayúsculas, sin acentos ni signos de puntuación. Separa alternativas con |. Ejemplo: TICCAD|CODIGO QR. La ayuda completa está en «¿Cómo funcionan?».')
                ->rule(fn () => function (string $attribute, mixed $value, Closure $fail): void {
                    if (@preg_match('/'.str_replace('/', '\\/', (string) $value).'/', '') === false) {
                        $fail('La expresión no es válida.');
                    }
                }),
            TextEntry::make('vista_previa')->label('Vista previa con los eventos ya importados')->columnSpanFull()
                ->state(function (Get $get, Clasificador $clasificador): string {
                    $patron = (string) $get('patron');
                    if (trim($patron) === '') {
                        return 'Escribe el texto para ver qué eventos reconocería.';
                    }
                    $c = $clasificador->coincidencias($patron, $get('tipo_evento') ?: null);

                    return $c['total'] === 0 ? 'No reconoce ningún evento importado.' : "Reconoce {$c['total']} nombres de evento, por ejemplo: ".implode(' · ', $c['ejemplos']);
                }),
            Select::make('tema_paef_id')->label('Tema del PAEF')->options(fn () => TemaPaef::opciones())->searchable()->required(),
            TextInput::make('tipo_evento')->label('Solo si el tipo de evento es')->maxLength(60)->live(onBlur: true)->helperText('Opcional. Tal como viene en el RAF: Curso, Taller, Reunión…'),
            TextInput::make('prioridad')->integer()->required()->default(1000)->helperText('Se aplican de menor a mayor; gana la primera que coincide.'),
            TextInput::make('nota')->maxLength(255),
            Toggle::make('activa')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('prioridad')->sortable(),
            TextColumn::make('patron')->label('Si el nombre contiene')->searchable()->wrap()->fontFamily('mono')->description(fn (ReglaClasificacion $record) => $record->nota),
            TextColumn::make('tipo_evento')->label('Y el tipo es')->placeholder('Cualquiera'),
            TextColumn::make('tema.etiqueta')->label('Cuenta como'),
            TextColumn::make('activa')->label('Estado')->badge()->formatStateUsing(fn ($state) => $state ? 'Activa' : 'Apagada')->color(fn ($state) => $state ? 'success' : 'gray'),
        ])->defaultSort('prioridad')->paginated([50, 100])->recordActions([EditAction::make()])->headerActions([
            Action::make('ayuda')->label('¿Cómo funcionan?')->icon(Heroicon::OutlinedQuestionMarkCircle)->color('gray')
                ->modalHeading('Reglas de clasificación')->modalDescription('Deciden en qué tema del PAEF cuenta cada evento del RAF, a partir de su nombre.')
                ->modalContent(view('filament.partes.ayuda-reglas'))->modalSubmitAction(false)->modalCancelActionLabel('Cerrar')->modalWidth(Width::ThreeExtraLarge),
            Action::make('probar')->label('Probar un nombre')->icon(Heroicon::OutlinedBeaker)->color('gray')
                ->schema([
                    TextInput::make('nombre')->label('Nombre del evento, como viene en el RAF')->required()->maxLength(255),
                    TextInput::make('tipo_evento')->label('Tipo de evento')->maxLength(60)->placeholder('Curso, Taller, Reunión…'),
                ])->modalSubmitActionLabel('Probar')
                ->action(function (array $data, Clasificador $clasificador): void {
                    $regla = $clasificador->reglaPara($data['nombre'], $data['tipo_evento'] ?? null);
                    $nota = Notification::make()->persistent();
                    $nota = $regla
                        ? $nota->success()->title('Cuenta como '.$regla->tema?->etiqueta)->body("Por la regla de prioridad {$regla->prioridad}: «{$regla->patron}». Se compara como: ".Texto::normalizar($data['nombre']))
                        : $nota->warning()->title('Ninguna regla lo reconoce')->body('Quedaría sin tema y no contaría para las metas. Se compara como: '.Texto::normalizar($data['nombre']));
                    $nota->send();
                }),
            Action::make('aplicar')->label('Volver a clasificar todos los eventos')->color('gray')->requiresConfirmation()->modalDescription('Respeta los temas asignados a mano.')
                ->action(fn (Clasificador $s) => Notification::make()->success()->title($s->reclasificar().' eventos cambiaron')->send()),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => AdministrarReglaClasificacion::route('/')];
    }
}
