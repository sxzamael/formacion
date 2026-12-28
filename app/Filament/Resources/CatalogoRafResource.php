<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\SoloDireccion;
use App\Filament\Concerns\SoloMayusculaInicial;
use App\Filament\Resources\CatalogoRafResource\Pages\AdministrarCatalogoRaf;
use App\Models\CatalogoRaf;
use App\Models\Evento;
use App\Models\TemaPaef;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Catálogo de eventos del RAF (nombre, etapa, tipo, modalidad, horas) para programar con los datos que pide el RAF. Solo Dirección. */
class CatalogoRafResource extends Resource
{
    use SoloDireccion;
    use SoloMayusculaInicial;

    protected static ?string $model = CatalogoRaf::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'formación';

    protected static ?string $pluralModelLabel = 'catálogo RAF';

    protected static ?string $slug = 'catalogo-raf';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nombre')->label('Nombre oficial')->required()->maxLength(200)->unique(ignoreRecord: true)->columnSpanFull(),
            Select::make('tema_paef_id')->label('Tema del PAEF')->options(fn () => TemaPaef::opciones())->searchable(),
            Select::make('etapa')->options(['Inducción' => 'Inducción', 'Inicial' => 'Inicial', 'Continua' => 'Continua'])->required(),
            Select::make('tipo_evento')->label('Tipo')->options(array_combine(Evento::TIPOS, Evento::TIPOS))->required(),
            Select::make('modalidad')->options(array_combine(Evento::MODALIDADES, Evento::MODALIDADES))->required(),
            TextInput::make('tematica')->label('Temática')->required()->maxLength(120),
            TextInput::make('horas')->integer()->minValue(1),
            TextInput::make('sesiones')->integer()->minValue(1),
            Toggle::make('requiere_formador')->label('Lleva formador')->default(true),
            Toggle::make('activo')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('nombre')->searchable()->wrap(),
            TextColumn::make('tema.codigo')->label('Tema')->placeholder('Sin tema')->sortable(),
            TextColumn::make('etapa'),
            TextColumn::make('horas')->alignEnd()->placeholder('—'),
            TextColumn::make('origen')->badge()->color('gray'),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => AdministrarCatalogoRaf::route('/')];
    }
}
