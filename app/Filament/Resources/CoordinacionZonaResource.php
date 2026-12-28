<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\SoloDireccion;
use App\Filament\Concerns\SoloMayusculaInicial;
use App\Filament\Resources\CoordinacionZonaResource\Pages\AdministrarCoordinacionZona;
use App\Models\CoordinacionZona;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Catálogo de coordinaciones de zona. La clave (0 = Oficinas Estatales) es la del RAF y SASA y no cambia. Solo Dirección. */
class CoordinacionZonaResource extends Resource
{
    use SoloDireccion;
    use SoloMayusculaInicial;

    protected static ?string $model = CoordinacionZona::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 6;

    protected static ?string $modelLabel = 'coordinación de zona';

    protected static ?string $pluralModelLabel = 'coordinaciones de zona';

    protected static ?string $slug = 'zonas';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            // Es la icvecz del RAF y de SASA: cambiarla rompería el vínculo con todo lo importado
            TextInput::make('id')->label('Clave en el RAF y SASA')->integer()->minValue(0)->required()->unique(ignoreRecord: true)->disabledOn('edit')
                ->helperText('La 0 es Oficinas Estatales. No se puede cambiar después de crearla.'),
            TextInput::make('nombre')->required()->maxLength(80),
            Toggle::make('activa')->default(true)->helperText('Una zona inactiva deja de aparecer en metas, tableros y repartos.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id')->columns([
            TextColumn::make('id')->label('Clave')->sortable(),
            TextColumn::make('nombre')->searchable(),
            TextColumn::make('activa')->label('Estado')->badge()->formatStateUsing(fn (bool $state) => $state ? 'Activa' : 'Inactiva')->color(fn (bool $state) => $state ? 'success' : 'gray'),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => AdministrarCoordinacionZona::route('/')];
    }
}
