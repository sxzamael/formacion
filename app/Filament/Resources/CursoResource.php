<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\SoloDireccion;
use App\Filament\Concerns\SoloMayusculaInicial;
use App\Filament\Resources\CursoResource\Pages\AdministrarCurso;
use App\Models\Curso;
use App\Models\TemaPaef;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Cursos en línea de las jornadas. El patrón reconoce el curso en el nombre del evento del RAF y en las constancias. Solo Dirección. */
class CursoResource extends Resource
{
    use SoloDireccion;
    use SoloMayusculaInicial;

    protected static ?string $model = Curso::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedComputerDesktop;

    protected static string|UnitEnum|null $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 8;

    protected static ?string $modelLabel = 'curso en línea';

    protected static ?string $pluralModelLabel = 'cursos en línea';

    protected static ?string $slug = 'cursos';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nombre')->required()->maxLength(160)->unique(ignoreRecord: true)->columnSpanFull(),
            TextInput::make('nombre_corto')->required()->maxLength(40),
            TextInput::make('orden')->integer()->minValue(0)->required()->default(99),
            Select::make('tema_paef_id')->label('Cuenta en el tema')->options(fn () => TemaPaef::opciones(['nacional']))->searchable()->required()->columnSpanFull(),
            TextInput::make('patron')->label('Texto o expresión con que se reconoce')->required()->maxLength(255)->columnSpanFull()
                ->helperText('Se busca en el nombre del evento RAF, de la constancia y de la encuesta, en mayúsculas y sin acentos. Separa alternativas con |. Para aplicarlo a lo ya importado usa «Volver a clasificar» en Reglas de clasificación.')
                ->rule(fn () => function (string $attribute, mixed $value, Closure $fail): void {
                    // Igual que Curso::reconocer(), que no escapa la diagonal
                    if (@preg_match('/'.$value.'/', '') === false) {
                        $fail('La expresión no es válida.');
                    }
                }),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('orden')->modifyQueryUsing(fn ($query) => $query->with('tema'))->columns([
            TextColumn::make('orden')->sortable(),
            TextColumn::make('nombre')->searchable()->wrap()->description(fn (Curso $record) => $record->nombre_corto),
            TextColumn::make('tema.etiqueta')->label('Cuenta en')->badge(),
            TextColumn::make('patron')->label('Se reconoce por')->wrap()->toggleable(isToggledHiddenByDefault: true),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => AdministrarCurso::route('/')];
    }
}
