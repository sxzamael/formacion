<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\SoloDireccion;
use App\Filament\Concerns\SoloMayusculaInicial;
use App\Filament\Resources\FiguraPaefResource\Pages\AdministrarFiguraPaef;
use App\Models\FiguraPaef;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Renglones del PAEF (tipos de figura) y lo que requiere cada uno: curso, reunión, visita, presencial. Solo Dirección. */
class FiguraPaefResource extends Resource
{
    use SoloDireccion;
    use SoloMayusculaInicial;

    protected static ?string $model = FiguraPaef::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static string|UnitEnum|null $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 7;

    protected static ?string $modelLabel = 'renglón del PAEF';

    protected static ?string $pluralModelLabel = 'renglones del PAEF';

    protected static ?string $slug = 'renglones-paef';

    /** Cada renglón lo reconoce por su clave el importador del Anexo 1: uno nuevo nunca recibiría metas. */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('clave')->disabled()->helperText('La usa el importador del Anexo 1; no se puede cambiar.'),
            TextInput::make('orden')->integer()->minValue(0)->required(),
            TextInput::make('nombre')->required()->maxLength(160)->columnSpanFull(),
            Select::make('grupo')->label('Grupo en los reportes')->options(FiguraPaef::GRUPOS)->required()->selectablePlaceholder(false)
                ->helperText('Para el reporte de figuras con formación: PVS, personas voluntarias, técnicos docentes o personal.'),
            Fieldset::make('Para tener la formación completa necesita')->columns(2)->schema([
                Toggle::make('requiere_curso')->label('Curso o taller'),
                Toggle::make('requiere_reunion')->label('Reunión de balance'),
                Toggle::make('requiere_visita')->label('Visita de seguimiento'),
                Toggle::make('requiere_presencial')->label('Al menos una formación presencial'),
            ]),
            Toggle::make('es_asesoria')->label('Brinda asesoría educativa')->helperText('Se usa en los indicadores de asesores formados.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        $requisitos = ['requiere_curso' => 'Curso', 'requiere_reunion' => 'Reunión', 'requiere_visita' => 'Visita', 'requiere_presencial' => 'Presencial'];

        return $table->defaultSort('orden')->modifyQueryUsing(fn ($query) => $query->withCount('roles'))->columns([
            TextColumn::make('orden')->sortable(),
            TextColumn::make('nombre')->searchable()->wrap()->description(fn (FiguraPaef $record) => $record->clave),
            TextColumn::make('grupo')->formatStateUsing(fn (string $state) => FiguraPaef::GRUPOS[$state] ?? $state)->badge()->color('acento'),
            TextColumn::make('requisitos')->label('Necesita')->badge()
                ->state(fn (FiguraPaef $record) => array_values(array_intersect_key($requisitos, array_filter($record->only(array_keys($requisitos)))))),
            TextColumn::make('roles_count')->label('Roles del RAF')->alignEnd(),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => AdministrarFiguraPaef::route('/')];
    }
}
