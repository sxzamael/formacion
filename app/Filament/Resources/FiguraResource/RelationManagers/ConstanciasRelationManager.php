<?php

namespace App\Filament\Resources\FiguraResource\RelationManagers;

use App\Models\Figura;
use App\Services\HistorialFigura;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Cursos en línea de la figura: constancias importadas y cursos en línea que reportó el RAF, en un renglón por curso y año. */
class ConstanciasRelationManager extends RelationManager
{
    protected static string $relationship = 'constancias';

    protected static ?string $title = 'Cursos en línea';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table->records(fn (): array => $this->getOwnerRecord() instanceof Figura ? HistorialFigura::cursosEnLinea($this->getOwnerRecord()) : [])->columns([
            TextColumn::make('curso')->label('Curso')->wrap()->description(fn (array $record) => $record['clave']),
            TextColumn::make('ejercicio')->label('Año'),
            TextColumn::make('fecha')->date('d/m/Y')->placeholder('—'),
            TextColumn::make('constancia')->label('Constancia')->placeholder('Sin constancia'),
            TextColumn::make('raf')->label('En el RAF')->badge()->placeholder('Falta registrar')
                ->color(fn (?string $state) => match ($state) {
                    'Acreditado' => 'success',
                    'No aprobado' => 'danger',
                    default => 'warning',
                }),
            TextColumn::make('origen')->label('Fuente')->badge()->color('gray'),
        ])->paginated(false)->recordAction(null)->recordUrl(fn (): ?string => null)->emptyStateHeading('Sin cursos en línea')
            ->emptyStateDescription('Aquí aparecen las constancias importadas y los cursos en línea que el RAF reporta para esta figura.');
    }
}
