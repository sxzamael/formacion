<?php

namespace App\Filament\Pages;

use App\Models\Apariencia;
use App\Models\Paef;
use App\Models\ReporteAvance;
use App\Services\Avance;
use App\Services\ReporteAvances as Servicio;
use App\Support\Periodo;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Reporte mensual de avances con el «Formato para modificar metas» de la Dirección Nacional.
 * Temas y metas salen del PAEF vigente y el logro del RAF; la Dirección escribe la meta modificada, la justificación y las firmas.
 * Se guarda un reporte por mes; de ahí se imprime o se descarga en Word.
 */
class ReporteAvances extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Programa anual';

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'Reporte de avances';

    protected static ?string $slug = 'reporte-de-avances';

    protected string $view = 'filament.pages.reporte-avances';

    public int $mes = 1;

    public string $fecha = '';

    public bool $porMes = false;

    /** @var array<int|string, int|string|null> [tema_id] => meta modificada */
    public array $modificadas = [];

    public string $justificacion = '';

    public string $elaboroNombre = '';

    public string $elaboroCargo = '';

    public string $autorizoNombre = '';

    public string $autorizoCargo = '';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->esDireccion();
    }

    public function mount(Avance $avance): void
    {
        $paef = Paef::vigente();
        $corte = $paef ? $avance->corte($paef->ejercicio)?->fecha_fin : null;
        $this->mes = $paef && $corte && $corte->year === $paef->ejercicio ? $corte->month : (int) now()->month;
        $this->cargar();
    }

    public function updatedMes(): void
    {
        $this->mes = max(1, min(12, $this->mes));
        $this->cargar();
    }

    /** Lo guardado de ese mes o, si no hay, valores sugeridos, los nombres del último reporte y los cargos de Apariencia. */
    private function cargar(): void
    {
        $paef = Paef::vigente();
        if (! $paef) {
            return;
        }
        $guardado = ReporteAvance::where('paef_id', $paef->id)->where('mes', $this->mes)->first();
        $anterior = $guardado ?? ReporteAvance::where('paef_id', $paef->id)->latest('mes')->first();
        $this->fecha = ($guardado->fecha ?? now()->setDate($paef->ejercicio, $this->mes, 1)->endOfMonth()->min(now()))->format('Y-m-d');
        $this->porMes = $guardado->por_mes ?? false;
        $this->elaboroNombre = $anterior->elaboro_nombre ?? '';
        $cargos = Apariencia::identidad();
        $this->elaboroCargo = $guardado->elaboro_cargo ?? $cargos['cargo_elabora'];
        $this->autorizoNombre = $anterior->autorizo_nombre ?? '';
        $this->autorizoCargo = $guardado->autorizo_cargo ?? $cargos['cargo_autoriza'];
        $datos = app(Servicio::class)->datos($paef, $this->mes, $guardado->metas_modificadas ?? []);
        $this->modificadas = [];
        foreach ($datos['secciones'] as $s) {
            foreach ($s['filas'] as $f) {
                $this->modificadas[$f['tema']] = $f['modificada'];
            }
        }
        $this->justificacion = $guardado->justificacion ?? Servicio::justificacionSugerida($datos, $paef->ejercicio);
    }

    public function guardar(): ?ReporteAvance
    {
        abort_unless(static::canAccess(), 403);
        $paef = Paef::vigente();
        if (! $paef) {
            return null;
        }
        $texto = ['nullable', 'string', 'max:160'];
        $this->validate([
            'mes' => ['required', 'integer', 'between:1,12'], 'fecha' => ['required', 'date'], 'modificadas.*' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'justificacion' => ['nullable', 'string', 'max:8000'], 'elaboroNombre' => $texto, 'elaboroCargo' => $texto, 'autorizoNombre' => $texto, 'autorizoCargo' => $texto,
        ], ['modificadas.*' => 'Escribe un número entero.']);
        $temas = array_column(array_merge(...array_column(app(Servicio::class)->datos($paef, $this->mes)['secciones'], 'filas')), 'tema');
        $metas = [];
        foreach ($temas as $tema) {
            if (is_numeric($this->modificadas[$tema] ?? null)) {
                $metas[$tema] = (int) $this->modificadas[$tema];
            }
        }
        $reporte = ReporteAvance::updateOrCreate(['paef_id' => $paef->id, 'mes' => $this->mes], [
            'fecha' => $this->fecha, 'por_mes' => $this->porMes, 'metas_modificadas' => $metas, 'justificacion' => trim($this->justificacion) ?: null,
            'elaboro_nombre' => trim($this->elaboroNombre) ?: null, 'elaboro_cargo' => trim($this->elaboroCargo) ?: null,
            'autorizo_nombre' => trim($this->autorizoNombre) ?: null, 'autorizo_cargo' => trim($this->autorizoCargo) ?: null, 'user_id' => auth()->id(),
        ]);
        Notification::make()->success()->title('Reporte guardado')->send();

        return $reporte;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('imprimir')->label('Guardar e imprimir')->icon(Heroicon::OutlinedPrinter)->color('gray')->visible(fn () => Paef::vigente() !== null)
                ->action(function (): void {
                    if ($reporte = $this->guardar()) {
                        $this->js('window.open('.json_encode(route('filament.admin.imprimir-reporte-avances', ['reporte' => $reporte])).', "_blank")');
                    }
                }),
            Action::make('word')->label('Guardar y descargar Word')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')->visible(fn () => Paef::vigente() !== null)
                ->action(fn (Servicio $servicio): ?StreamedResponse => ($reporte = $this->guardar()) ? $servicio->word($reporte) : null),
        ];
    }

    protected function getViewData(): array
    {
        $paef = Paef::vigente();
        $datos = $paef ? app(Servicio::class)->datos($paef, $this->mes, $this->modificadas) : null;

        return ['paef' => $paef, 'd' => $datos, 'meses' => Periodo::MESES, 'guardado' => $paef ? ReporteAvance::where('paef_id', $paef->id)->where('mes', $this->mes)->first() : null];
    }
}
