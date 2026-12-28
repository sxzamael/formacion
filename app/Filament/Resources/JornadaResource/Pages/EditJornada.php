<?php

namespace App\Filament\Resources\JornadaResource\Pages;

use App\Filament\Resources\FiguraResource;
use App\Filament\Resources\JornadaResource;
use App\Models\CoordinacionZona;
use App\Models\Figura;
use App\Models\FiguraPaef;
use App\Models\Jornada;
use App\Models\JornadaSolicitud;
use App\Models\RolOperativo;
use App\Services\SolicitudJornada;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @property Jornada $record
 */
class EditJornada extends EditRecord
{
    protected static string $resource = JornadaResource::class;

    public function getTitle(): string
    {
        return $this->record->nombre;
    }

    public function getSubheading(): string
    {
        return 'Liga de inscripción para las figuras: '.route('jornada.inscripcion');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pagina')->label('Ver página de inscripción')->icon(Heroicon::OutlinedEye)->color('gray')
                ->url(fn () => route('jornada.inscripcion', ['vista' => $this->record->id]), shouldOpenInNewTab: true)
                ->tooltip('Muestra el logo, la portada y los colores guardados. Guarda los cambios antes de verla.'),
            Action::make('invitar')->label('Invitar por correo')->icon(Heroicon::OutlinedEnvelope)
                ->modalHeading('Invitar a las figuras por correo')
                ->modalDescription('Cada figura recibe el mensaje con sus datos y el texto de su coordinación de zona. Solo se envía a figuras activas con correo válido.')
                ->fillForm(fn () => ['destino' => 'filtro', 'zonas' => array_keys(CoordinacionZona::opciones()), 'sin_inscripcion' => true,
                    'asunto' => $this->record->invitacion_asunto ?: Jornada::ASUNTO, 'mensaje' => $this->record->invitacion_mensaje ?: Jornada::MENSAJE])
                ->schema([
                    Radio::make('destino')->label('¿A quién?')->inline()->live()->required()->options([
                        'filtro' => 'A todas las que cumplan los filtros', 'elegidas' => 'Solo a las figuras que elija',
                    ]),
                    CheckboxList::make('zonas')->label('Coordinaciones de zona')->options(fn () => CoordinacionZona::opciones())->required()->columns(3)->bulkToggleable()->live(),
                    Select::make('roles')->label('Roles')->multiple()->options(fn () => FiguraPaef::orderBy('orden')->pluck('nombre', 'id'))->placeholder('Todos')->live(),
                    Toggle::make('sin_inscripcion')->label('Solo a quienes aún no se inscriben')->live(),
                    Select::make('figuras')->label('Figuras')->multiple()->searchable()->live()
                        ->visible(fn (Get $get) => $get('destino') === 'elegidas')->required(fn (Get $get) => $get('destino') === 'elegidas')
                        ->options(fn (Get $get) => $this->candidatas($get('zonas'), $get('roles'), (bool) $get('sin_inscripcion'))->get()
                            ->mapWithKeys(fn (Figura $f) => [$f->id => self::etiqueta($f)])->all())
                        ->helperText('Escribe parte del nombre. Solo aparecen figuras activas con correo de las coordinaciones y roles elegidos arriba; por ejemplo, las que pidió la persona formadora.'),
                    Text::make(function (Get $get): string {
                        $total = $this->destinatarias($get('destino'), $get('zonas'), $get('roles'), (bool) $get('sin_inscripcion'), $get('figuras'))->count();

                        return 'Se enviará a '.number_format($total).($total === 1 ? ' figura.' : ' figuras.');
                    })
                        ->weight(FontWeight::SemiBold),
                    ...FiguraResource::camposCorreo(Jornada::CAMPOS_INVITACION),
                    Toggle::make('guardar')->label('Guardar este asunto y mensaje como el de la jornada'),
                ])->modalSubmitActionLabel('Enviar invitaciones')->modalWidth(Width::FourExtraLarge)
                ->action(function (array $data): void {
                    $jornada = $this->record->load('cursos');
                    if ($data['guardar'] ?? false) {
                        $jornada->update(['invitacion_asunto' => $data['asunto'], 'invitacion_mensaje' => $data['mensaje']]);
                    }
                    $figuras = $this->destinatarias($data['destino'] ?? 'filtro', $data['zonas'] ?? [], $data['roles'] ?? [], (bool) ($data['sin_inscripcion'] ?? false), $data['figuras'] ?? [])
                        ->with('zona', 'rolOperativo.figuraPaef', 'formador')->get();
                    FiguraResource::enviarCorreo($figuras, $data, fn (Figura $f) => $jornada->camposInvitacion($f), $jornada->opcionesCorreo(), "Invitación a {$jornada->nombre}");
                }),
            Action::make('solicitud')->label('Generar solicitud')->icon(Heroicon::OutlinedDocumentArrowDown)
                ->modalDescription('Arma el archivo para la Dirección Nacional con las inscripciones que aún no se envían y las marca como enviadas. El 2.º curso solo incluye a quien ya tiene solicitado el 1.º.')
                ->schema([
                    Select::make('orden')->label('Curso')->required()->default(1)->selectablePlaceholder(false)->options(fn (SolicitudJornada $solicitudes) => collect(range(1, $this->record->max_cursos))
                        ->mapWithKeys(fn (int $orden) => [$orden => "{$orden}.º curso — ".$solicitudes->pendientes($this->record, $orden)->count().' pendientes'])->all()),
                ])->modalSubmitActionLabel('Generar y descargar')
                ->action(function (array $data, SolicitudJornada $solicitudes): ?StreamedResponse {
                    $solicitud = $solicitudes->generar($this->record, (int) $data['orden'], auth()->user());
                    if (! $solicitud) {
                        Notification::make()->warning()->title('No hay inscripciones pendientes de ese curso')->send();

                        return null;
                    }
                    Notification::make()->success()->title("Solicitud con {$solicitud->registros} registros")->send();

                    return $solicitudes->descargar($solicitud);
                }),
            Action::make('anteriores')->label('Solicitudes enviadas')->icon(Heroicon::OutlinedArchiveBox)->color('gray')
                ->visible(fn () => $this->record->solicitudes()->exists())
                ->schema([
                    Select::make('solicitud')->label('Solicitud')->required()->options(fn () => $this->record->solicitudes()->latest('id')->get()
                        ->mapWithKeys(fn (JornadaSolicitud $s) => [$s->id => "{$s->orden}.º curso — {$s->created_at?->format('d/m/Y H:i')} — {$s->registros} registros"])->all()),
                ])->modalSubmitActionLabel('Descargar')
                ->action(fn (array $data, SolicitudJornada $solicitudes) => $solicitudes->descargar($this->record->solicitudes()->whereKey($data['solicitud'])->firstOrFail())),
        ];
    }

    /**
     * Figuras que se pueden invitar: activas, con correo, de esas zonas y roles y, si se pide, aún sin inscribirse.
     *
     * @param  mixed  $zonas  ids de coordinación de zona, tal como llegan del formulario
     * @param  mixed  $roles  ids de renglón del PAEF; vacío, todos
     * @return Builder<Figura>
     */
    private function candidatas(mixed $zonas, mixed $roles, bool $sinInscripcion): Builder
    {
        return Figura::query()->disponibles()->whereNotNull('email')->where('email', '<>', '')->whereIn('coordinacion_zona_id', is_array($zonas) ? $zonas : [])
            ->when(is_array($roles) ? $roles : [], fn (Builder $q, array $r) => $q->whereHas('rolOperativo', fn (Builder $o) => $o->whereIn('figura_paef_id', $r)))
            ->when($sinInscripcion, fn (Builder $q) => $q->whereDoesntHave('inscripcionesJornada', fn (Builder $i) => $i->where('jornada_id', $this->record->id)))
            ->with('zona', 'rolOperativo.figuraPaef')->orderBy('nombre_completo');
    }

    /**
     * A quién se envía: las candidatas o, con «Solo a las figuras que elija», las elegidas que sigan siendo candidatas
     * (así no se cuela una figura de otra zona ni una inactiva).
     *
     * @param  mixed  $figuras  ids elegidos
     * @return Builder<Figura>
     */
    private function destinatarias(mixed $destino, mixed $zonas, mixed $roles, bool $sinInscripcion, mixed $figuras): Builder
    {
        return $this->candidatas($zonas, $roles, $sinInscripcion)
            ->when($destino === 'elegidas', fn (Builder $q) => $q->whereKey(is_array($figuras) ? $figuras : []));
    }

    /** Cómo se ve una figura en la lista: nombre, rol corto y coordinación. */
    private static function etiqueta(Figura $figura): string
    {
        $rol = $figura->rolOperativo;
        $paef = $rol instanceof RolOperativo ? $rol->figuraPaef : null;
        $zona = $figura->zona;
        $partes = [$figura->nombre_completo, $paef instanceof FiguraPaef ? $paef->abreviatura() : ($rol instanceof RolOperativo ? $rol->nombre : null), $zona instanceof CoordinacionZona ? $zona->nombre : null];

        return implode(' · ', array_filter($partes, fn (?string $parte): bool => filled($parte)));
    }
}
