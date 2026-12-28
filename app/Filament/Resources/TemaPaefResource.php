<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\SoloDireccion;
use App\Filament\Concerns\SoloMayusculaInicial;
use App\Filament\Resources\TemaPaefResource\Pages\AdministrarTemaPaef;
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

/** Temas del PAEF (nacional, estatal, acompañamiento, certificación) y la acción con que se cuentan (curso, reunión, visita). Solo Dirección. */
class TemaPaefResource extends Resource
{
    use SoloDireccion;
    use SoloMayusculaInicial;

    protected static ?string $model = TemaPaef::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'tema del PAEF';

    protected static ?string $pluralModelLabel = 'temas del PAEF';

    protected static ?string $slug = 'temas';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('codigo')->label('Código')->required()->maxLength(10)->unique(ignoreRecord: true),
            TextInput::make('nombre_corto')->required()->maxLength(80),
            TextInput::make('nombre')->required()->maxLength(200)->columnSpanFull(),
            Select::make('apartado')->options(TemaPaef::APARTADOS)->required(),
            Select::make('accion')->label('Tipo de acción')->options(['curso' => 'Curso o taller', 'reunion' => 'Reunión', 'visita' => 'Visita'])->required()->default('curso'),
            TextInput::make('orden')->integer()->default(99)->required(),
            Toggle::make('con_meta')->label('Tiene columna en el PAEF')->default(true),
            TextInput::make('patron_excel')->label('Texto con que se reconoce en el Anexo 1')->maxLength(255)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('codigo')->label('Código')->sortable(),
            TextColumn::make('nombre')->searchable()->wrap(),
            TextColumn::make('apartado')->formatStateUsing(fn (string $state) => TemaPaef::APARTADOS[$state])->badge(),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => AdministrarTemaPaef::route('/')];
    }
}
