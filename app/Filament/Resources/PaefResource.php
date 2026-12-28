<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\SoloDireccion;
use App\Filament\Concerns\SoloMayusculaInicial;
use App\Filament\Resources\PaefResource\Pages;
use App\Models\Paef;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Programa Anual Estatal de Formación por ejercicio: se carga del Anexo 1 y de ahí salen todas las metas. Solo Dirección. */
class PaefResource extends Resource
{
    use SoloDireccion;
    use SoloMayusculaInicial;

    protected static ?string $model = Paef::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Programa anual';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'PAEF';

    protected static ?string $modelLabel = 'PAEF';

    protected static ?string $pluralModelLabel = 'PAEF';

    protected static ?string $slug = 'paef';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Avisos de la última importación')->columnSpanFull()->visible(fn (?Paef $record) => (bool) $record?->observaciones_importacion)
                ->schema(fn (?Paef $record) => array_map(fn (string $a) => Text::make($a), $record?->observaciones_importacion ?? [])),
            Section::make('Programa')->columns(3)->columnSpanFull()->schema([
                TextInput::make('ejercicio')->integer()->disabled(),
                Select::make('estatus')->options(['borrador' => 'Borrador', 'vigente' => 'Vigente', 'cerrado' => 'Cerrado'])->required(),
                TextInput::make('meta_distancia_asesoria')->label('Meta de asesores con formación a distancia')->integer()->minValue(0)->helperText('La acuerda la Dirección Académica; se usa en el indicador 2 del MEI.'),
                TextInput::make('elaboro')->label('Elaboró')->maxLength(160), TextInput::make('visto_bueno')->label('Visto bueno')->maxLength(160),
            ]),
            Section::make('Estrategias y diagnóstico')->columnSpanFull()->collapsed()->schema([
                Textarea::make('estrategias')->rows(8), Textarea::make('tematicas')->label('Temáticas detectadas')->rows(8), Textarea::make('fortalezas')->rows(5), Textarea::make('debilidades')->rows(5),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => $query->withSum('metas', 'meta')->withSum('metasZona', 'meta'))->columns([
            TextColumn::make('ejercicio')->sortable(), TextColumn::make('estatus')->badge()->color(fn (string $state) => $state === 'vigente' ? 'success' : 'gray')->formatStateUsing(fn (string $state) => ucfirst($state)),
            TextColumn::make('metas_sum_meta')->label('Acciones programadas')->numeric()->alignEnd(),
            TextColumn::make('metas_zona_sum_meta')->label('Repartidas en zonas')->numeric()->alignEnd()->placeholder('Sin repartir'),
            TextColumn::make('observaciones_importacion')->label('Avisos')->state(fn (Paef $record) => count($record->observaciones_importacion ?? []) ?: null)->placeholder('Ninguno')->alignEnd(),
        ])->defaultSort('ejercicio', 'desc')->recordActions([EditAction::make()])->emptyStateHeading('Aún no hay un PAEF')->emptyStateDescription('Importa el Anexo 1 en Excel.');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListPaefs::route('/'), 'edit' => Pages\EditPaef::route('/{record}')];
    }
}
