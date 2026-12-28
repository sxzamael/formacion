<?php

namespace App\Filament\Resources\JornadaResource\RelationManagers;

use App\Models\CoordinacionZona;
use App\Models\Figura;
use App\Models\Jornada;
use App\Models\JornadaInscripcion;
use App\Services\InscripcionJornada;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class InscripcionesRelationManager extends RelationManager
{
    protected static string $relationship = 'inscripciones';

    protected static ?string $title = 'Inscripciones';

    private function jornada(): Jornada
    {
        /** @var Jornada */
        return $this->getOwnerRecord();
    }

    public function table(Table $table): Table
    {
        return $table->modelLabel('inscripción')->pluralModelLabel('inscripciones')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['figura.zona', 'figura.rolOperativo', 'curso', 'solicitud']))
            ->defaultSort('figura_id')
            ->columns([
                TextColumn::make('figura.nombre_completo')->label('Figura')->wrap()->description(fn (JornadaInscripcion $record) => $record->figura?->rfc)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('figura', fn (Builder $q) => $q->withoutGlobalScopes()
                        ->where(fn (Builder $w) => $w->where('nombre_completo', 'like', "%{$search}%")->orWhere('rfc', 'like', "%{$search}%")))),
                TextColumn::make('figura.zona.nombre')->label('Zona'),
                TextColumn::make('figura.rolOperativo.nombre')->label('Rol')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('orden')->label('Curso')->formatStateUsing(fn (int $state) => "{$state}.º")->sortable(),
                TextColumn::make('curso.nombre')->label('Nombre del curso')->wrap(),
                TextColumn::make('correo')->label('Correo')->placeholder('—')->toggleable(),
                TextColumn::make('origen')->formatStateUsing(fn (string $state) => JornadaInscripcion::ORIGENES[$state] ?? $state)->badge()->color('gray'),
                TextColumn::make('solicitud.created_at')->label('Solicitado')->date('d/m/Y')->placeholder('Pendiente'),
            ])
            ->filters([
                SelectFilter::make('orden')->label('Curso')->options(fn () => collect(range(1, $this->jornada()->max_cursos))->mapWithKeys(fn (int $o) => [$o => "{$o}.º curso"])->all()),
                SelectFilter::make('curso_id')->label('Nombre del curso')->relationship('curso', 'nombre'),
                SelectFilter::make('zona')->label('Zona')->options(fn () => CoordinacionZona::orderBy('id')->pluck('nombre', 'id')->all())
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn (Builder $q, $zona) => $q->whereHas('figura', fn (Builder $f) => $f->withoutGlobalScopes()->where('coordinacion_zona_id', $zona)))),
                TernaryFilter::make('solicitada')->label('Enviada a la DN')->nullable()->attribute('jornada_solicitud_id'),
            ])
            ->headerActions([
                Action::make('inscribir')->label('Inscribir figura')->icon(Heroicon::OutlinedUserPlus)
                    ->modalDescription('Para quien no pudo hacerlo en línea. Aplican las mismas reglas, aunque la inscripción ya haya cerrado.')
                    ->schema([
                        Select::make('figura_id')->label('Figura')->required()->searchable()->live()
                            ->getSearchResultsUsing(fn (string $search) => Figura::where('activa', true)
                                ->where(fn (Builder $q) => $q->where('nombre_completo', 'like', "%{$search}%")->orWhere('rfc', 'like', "%{$search}%"))
                                ->orderBy('nombre_completo')->limit(30)->get()->mapWithKeys(fn (Figura $f) => [$f->id => "{$f->nombre_completo} · {$f->rfc}"])->all())
                            ->getOptionLabelUsing(fn ($value) => Figura::whereKey($value)->first()?->nombre_completo),
                        Select::make('cursos')->label('Cursos, en el orden en que los tomará')->multiple()->required()
                            ->options(function (Get $get, InscripcionJornada $reglas): array {
                                $figura = Figura::whereKey($get('figura_id'))->first();

                                return $figura ? $reglas->disponibles($this->jornada(), $figura)->pluck('nombre', 'id')->all() : [];
                            }),
                        TextInput::make('correo')->label('Correo electrónico')->email()->maxLength(160),
                    ])->modalSubmitActionLabel('Inscribir')
                    ->action(function (array $data, InscripcionJornada $reglas, Action $action): void {
                        $figura = Figura::whereKey($data['figura_id'])->firstOrFail();
                        try {
                            $reglas->inscribir($this->jornada(), $figura, $data['cursos'], $data['correo'] ?? null, 'panel', auth()->user());
                        } catch (ValidationException $e) {
                            Notification::make()->danger()->title('No se inscribió')->body(collect($e->errors())->flatten()->implode(' '))->send();
                            $action->halt();
                        }
                        Notification::make()->success()->title('Figura inscrita')->send();
                    }),
            ])
            ->recordActions([
                Action::make('editar')->label('Editar')->icon(Heroicon::OutlinedPencilSquare)->color('gray')
                    ->visible(fn (JornadaInscripcion $record) => ! $record->yaSolicitada())
                    ->modalHeading(fn (JornadaInscripcion $record) => $record->figura->nombre_completo)
                    ->modalDescription('Se puede corregir mientras no se envíe a la Dirección Nacional.')
                    ->fillForm(fn (JornadaInscripcion $record) => ['curso_id' => $record->curso_id, 'correo' => $record->correo ?? $record->figura->email])
                    ->schema([
                        Select::make('curso_id')->label('Curso')->required()->selectablePlaceholder(false)
                            ->options(fn (JornadaInscripcion $record, InscripcionJornada $reglas) => collect([$record->curso])
                                ->merge($reglas->disponibles($this->jornada(), $record->figura))->pluck('nombre', 'id')->all()),
                        TextInput::make('correo')->label('Correo electrónico')->email()->maxLength(160),
                    ])->modalSubmitActionLabel('Guardar')
                    ->action(function (array $data, JornadaInscripcion $record, InscripcionJornada $reglas, Action $action): void {
                        try {
                            $reglas->cambiar($record, (int) $data['curso_id'], $data['correo'] ?? null);
                        } catch (ValidationException $e) {
                            Notification::make()->danger()->title('No se guardó')->body(collect($e->errors())->flatten()->implode(' '))->send();
                            $action->halt();
                        }
                        Notification::make()->success()->title('Inscripción actualizada')->send();
                    }),
                Action::make('quitar')->label('Quitar')->icon(Heroicon::OutlinedTrash)->color('danger')->requiresConfirmation()
                    ->visible(fn (JornadaInscripcion $record) => ! $record->yaSolicitada())
                    ->action(fn (JornadaInscripcion $record, InscripcionJornada $reglas) => $reglas->quitar($record)),
            ])
            ->emptyStateHeading('Aún no hay inscripciones')->emptyStateDescription('Comparte la liga de inscripción con las personas formadoras para que la hagan llegar a las figuras.');
    }
}
