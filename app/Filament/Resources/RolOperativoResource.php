<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\SoloDireccion;
use App\Filament\Concerns\SoloMayusculaInicial;
use App\Filament\Resources\RolOperativoResource\Pages\AdministrarRolOperativo;
use App\Models\FiguraPaef;
use App\Models\RolOperativo;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class RolOperativoResource extends Resource
{
    use SoloDireccion;
    use SoloMayusculaInicial;

    protected static ?string $model = RolOperativo::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'rol';

    protected static ?string $pluralModelLabel = 'roles operativos';

    protected static ?string $slug = 'roles';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nombre')->required()->maxLength(160),
            TextInput::make('id_tipo_rol')->label('Tipo de rol en el RAF')->integer()->required()->default(1),
            TextInput::make('id_rol')->label('Clave de rol en el RAF')->integer()->required(),
            Select::make('figura_paef_id')->label('Renglón del PAEF')->options(fn () => FiguraPaef::orderBy('orden')->pluck('nombre', 'id')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('id_rol')->label('Clave')->sortable(),
            TextColumn::make('nombre')->searchable()->wrap(),
            TextColumn::make('figuraPaef.nombre')->label('Cuenta en el PAEF como')->placeholder('No cuenta: falta asignar')->wrap(),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => AdministrarRolOperativo::route('/')];
    }
}
