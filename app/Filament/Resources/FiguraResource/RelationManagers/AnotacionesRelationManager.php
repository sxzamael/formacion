<?php

namespace App\Filament\Resources\FiguraResource\RelationManagers;

use App\Filament\Resources\FiguraResource;
use App\Models\Anotacion;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AnotacionesRelationManager extends RelationManager
{
    protected static string $relationship = 'anotaciones';

    protected static ?string $title = 'Anotaciones';

    public function isReadOnly(): bool
    {
        return ! auth()->user()->can('update', $this->getOwnerRecord());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components(FiguraResource::camposAnotacion());
    }

    public function table(Table $table): Table
    {
        // Cada quien corrige lo que escribió; Dirección puede corregir cualquiera
        $propia = fn (Anotacion $record) => auth()->user()->esDireccion() || $record->user_id === auth()->id();

        return $table->modelLabel('anotación')->pluralModelLabel('anotaciones')->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('tema', 'curso', 'autor'))
            ->columns([
                TextColumn::make('created_at')->label('Fecha')->date('d/m/Y')->sortable(),
                TextColumn::make('tipo')->badge()->formatStateUsing(fn (string $state) => Anotacion::TIPOS[$state])->color(fn (string $state) => ['no_participo' => 'warning', 'objetivo' => 'primary', 'necesidad' => 'danger', 'interes' => 'success'][$state] ?? 'gray'),
                TextColumn::make('asunto')->label('Tema o motivo')->state(fn (Anotacion $record) => collect([Anotacion::MOTIVOS[$record->motivo] ?? null, $record->curso?->nombre ?? $record->tema?->nombre_corto])->filter()->implode(' · '))->wrap(),
                TextColumn::make('texto')->label('Comentario')->wrap(),
                TextColumn::make('para_fecha')->label('Para')->date('d/m/Y')->placeholder('—'),
                TextColumn::make('autor.name')->label('Anotó')->placeholder('Importación'),
                TextColumn::make('atendida')->label('Estado')->badge()->formatStateUsing(fn ($state) => $state ? 'Atendida' : 'Pendiente')->color(fn ($state) => $state ? 'success' : 'gray'),
            ])
            ->headerActions([CreateAction::make()->label('Agregar anotación')->modalHeading('Agregar anotación')->createAnother(false)])
            ->recordActions([
                Action::make('atender')->label(fn (Anotacion $record) => $record->atendida ? 'Reabrir' : 'Atendida')->icon(Heroicon::OutlinedCheck)
                    ->visible(fn (Anotacion $record) => $record->tipo !== 'nota' && ! $this->isReadOnly())->action(fn (Anotacion $record) => $record->update(['atendida' => ! $record->atendida])),
                EditAction::make()->visible($propia), DeleteAction::make()->visible($propia),
            ])->emptyStateHeading('Sin anotaciones')->emptyStateDescription('Registra por qué no ha participado, qué necesita o qué le gustaría recibir.');
    }
}
