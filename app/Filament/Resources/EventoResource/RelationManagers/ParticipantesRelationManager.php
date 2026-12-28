<?php

namespace App\Filament\Resources\EventoResource\RelationManagers;

use App\Models\Figura;
use App\Models\FiguraPaef;
use App\Models\Paef;
use App\Services\Guia;
use Filament\Actions\Action;
use Filament\Actions\AttachAction;
use Filament\Actions\BulkAction;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ParticipantesRelationManager extends RelationManager
{
    protected static string $relationship = 'figuras';

    protected static ?string $title = 'Participantes';

    public function isReadOnly(): bool
    {
        return ! auth()->user()->can('update', $this->getOwnerRecord());
    }

    public function table(Table $table): Table
    {
        return $table->recordTitleAttribute('nombre_completo')->modelLabel('participante')->pluralModelLabel('participantes')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('rolOperativo.figuraPaef', 'zona'))
            ->columns([
                TextColumn::make('nombre_completo')->label('Nombre')->searchable()->sortable()
                    ->description(fn (Figura $record) => $record->rfc.($record->activa ? '' : ' · Inactiva: ya no se programa, se conserva como historial'))
                    ->color(fn (Figura $record) => $record->activa ? null : 'danger'),
                TextColumn::make('rolOperativo.figuraPaef.nombre')->label('Rol')->wrap(),
                TextColumn::make('zona.nombre')->label('Zona'),
                TextColumn::make('telefono')->label('Teléfono')->placeholder('—'),
                ToggleColumn::make('asistio')->label('Asistió')->disabled(fn () => $this->isReadOnly()),
                ToggleColumn::make('aprobado')->label('Aprobó')->disabled(fn () => $this->isReadOnly()),
            ])->defaultSort('nombre_completo')
            ->headerActions([
                Action::make('sugerir')->label('Sugerir participantes')->icon(Heroicon::OutlinedSparkles)->visible(fn () => ! $this->isReadOnly() && Paef::vigente() !== null)
                    ->modalDescription('Agrega primero a quien tiene este tema como objetivo, necesidad o interés, y luego a quien menos formación ha tenido.')
                    ->schema([
                        Select::make('roles')->label('Roles')->multiple()->options(fn () => FiguraPaef::orderBy('orden')->pluck('nombre', 'id'))->placeholder('Todos'),
                        Toggle::make('sin_tema')->label('Solo quienes no lo han tomado este año')->default(true),
                        TextInput::make('maximo')->label('Cuántas agregar')->integer()->required()->minValue(1)->maxValue(500)->default(fn () => max(1, ($this->getOwnerRecord()->cupo ?? 20) - $this->getOwnerRecord()->figuras()->count())),
                    ])->modalSubmitActionLabel('Agregar')
                    ->action(function (array $data, Guia $guia): void {
                        $ids = $guia->candidatos(Paef::vigente(), $this->getOwnerRecord(), $data['roles'] ?? [], (bool) $data['sin_tema'])->take((int) $data['maximo'])->modelKeys();
                        $this->getOwnerRecord()->figuras()->syncWithoutDetaching($ids);
                        Notification::make()->{$ids ? 'success' : 'warning'}()->title($ids ? count($ids).' participantes agregados' : 'No hay figuras que cumplan esas condiciones')->send();
                    }),
                AttachAction::make()->label('Agregar uno por uno')->color('gray')->multiple()->recordSelectSearchColumns(['nombre_completo', 'rfc'])->recordSelectOptionsQuery(fn (Builder $query) => Figura::soloDisponibles($query)),
            ])
            ->recordActions([DetachAction::make()->label('Quitar')])
            ->toolbarActions([
                BulkAction::make('asistieron')->label('Asistieron y aprobaron')->icon(Heroicon::OutlinedCheck)->visible(fn () => ! $this->isReadOnly())->deselectRecordsAfterCompletion()
                    ->action(fn (Collection $records) => $this->getOwnerRecord()->figuras()->newPivotStatement()->where('evento_id', $this->getOwnerRecord()->id)->whereIn('figura_id', $records->modelKeys())->update(['asistio' => true, 'aprobado' => true])),
                DetachBulkAction::make()->label('Quitar'),
            ])->emptyStateHeading('Aún no hay participantes')->emptyStateDescription('Usa «Sugerir participantes» para partir de quienes más lo necesitan.');
    }
}
