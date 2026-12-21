<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\SoloDireccion;
use App\Filament\Concerns\SoloMayusculaInicial;
use App\Filament\Resources\ReglaClasificacionResource\Pages\AdministrarReglaClasificacion;
use App\Models\ReglaClasificacion;
use App\Models\TemaPaef;
use App\Services\Clasificador;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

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
            TextInput::make('patron')->label('Texto o expresión que debe aparecer en el nombre')->required()->maxLength(255)->columnSpanFull()
                ->helperText('En mayúsculas y sin acentos. Separa alternativas con |. Ejemplo: TICCAD|CODIGO QR')
                ->rule(fn () => function (string $attribute, mixed $value, Closure $fail): void {
                    if (@preg_match('/'.str_replace('/', '\\/', (string) $value).'/', '') === false) {
                        $fail('La expresión no es válida.');
                    }
                }),
            Select::make('tema_paef_id')->label('Tema del PAEF')->options(fn () => TemaPaef::opciones())->searchable()->required(),
            TextInput::make('tipo_evento')->label('Solo si el tipo de evento es')->maxLength(60),
            TextInput::make('prioridad')->integer()->required()->default(1000)->helperText('Se aplican de menor a mayor; gana la primera que coincide.'),
            TextInput::make('nota')->maxLength(255),
            Toggle::make('activa')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('prioridad')->sortable(),
            TextColumn::make('patron')->label('Si el nombre contiene')->searchable()->wrap(),
            TextColumn::make('tipo_evento')->label('Y el tipo es')->placeholder('Cualquiera'),
            TextColumn::make('tema.etiqueta')->label('Cuenta como'),
            TextColumn::make('activa')->label('Estado')->badge()->formatStateUsing(fn ($state) => $state ? 'Activa' : 'Apagada')->color(fn ($state) => $state ? 'success' : 'gray'),
        ])->defaultSort('prioridad')->paginated([50, 100])->recordActions([EditAction::make()])->headerActions([
            Action::make('aplicar')->label('Volver a clasificar todos los eventos')->color('gray')->requiresConfirmation()->modalDescription('Respeta los temas asignados a mano.')
                ->action(fn (Clasificador $s) => Notification::make()->success()->title($s->reclasificar().' eventos cambiaron')->send()),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => AdministrarReglaClasificacion::route('/')];
    }
}
