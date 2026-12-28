<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\SoloDireccion;
use App\Filament\Concerns\SoloMayusculaInicial;
use App\Filament\Resources\FechaClaveResource\Pages\AdministrarFechaClave;
use App\Models\FechaClave;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Fechas clave del año (cierres del RAF, jornadas, reuniones) que se muestran en la presentación del balance. Solo Dirección. */
class FechaClaveResource extends Resource
{
    use SoloDireccion;
    use SoloMayusculaInicial;

    protected static ?string $model = FechaClave::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static string|UnitEnum|null $navigationGroup = 'Programa anual';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'fecha clave';

    protected static ?string $pluralModelLabel = 'fechas clave';

    protected static ?string $slug = 'fechas-clave';

    public static function canDelete(Model $record): bool
    {
        return (bool) auth()->user()?->esDireccion();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('titulo')->label('Actividad')->required()->maxLength(160)->columnSpanFull(),
            DatePicker::make('inicio')->required(),
            DatePicker::make('fin')->label('Término')->afterOrEqual('inicio'),
            TextInput::make('detalle')->maxLength(400)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('inicio')->date('d/m/Y')->sortable(),
            TextColumn::make('fin')->label('Término')->date('d/m/Y')->placeholder('—'),
            TextColumn::make('titulo')->label('Actividad')->searchable()->wrap(),
            TextColumn::make('detalle')->wrap()->placeholder('—'),
        ])->defaultSort('inicio', 'desc')->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => AdministrarFechaClave::route('/')];
    }
}
