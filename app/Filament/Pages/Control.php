<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\FiltraAvance;
use App\Filament\Resources\FiguraResource;
use App\Models\Figura;
use App\Models\FiguraPaef;
use App\Services\ControlFiguras;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use UnitEnum;

/** Control por figura: persona × curso en línea y mes, con R (registrado en el RAF) o C (constancia sin registrar). Reemplaza los BUSCARV del libro BD FORMACIÓN. */
class Control extends Page
{
    use FiltraAvance;
    use WithPagination;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static string|UnitEnum|null $navigationGroup = 'Operación';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Control por figura';

    protected static ?string $slug = 'control';

    protected string $view = 'filament.pages.control';

    #[Url]
    public string $buscar = '';

    #[Url]
    public string $rol = '';

    #[Url]
    public string $situacion = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    protected function getViewData(): array
    {
        $ejercicio = $this->paef()?->ejercicio ?? (int) now()->year;
        $en = fn (?array $trimestres, ?int $mes = null) => fn (Builder $p) => $p->whereHas('evento', fn ($e) => $e->where('ejercicio', $ejercicio)
            ->when($trimestres, fn ($q) => $q->whereIn('trimestre', $trimestres))->when($mes, fn ($q) => $q->where('mes', $mes)));
        $mes = preg_match('/^[mc](\d{1,2})$/', $this->situacion, $m) && (int) $m[1] >= 1 && (int) $m[1] <= 12 ? (int) $m[1] : null;
        $zona = $this->zonaId();
        $figuras = Figura::with('zona', 'rolOperativo.figuraPaef')->conEstatus($ejercicio)->where('activa', true)
            ->when($zona !== null, fn ($q) => $q->where('coordinacion_zona_id', $zona))
            ->when($this->rol !== '', fn ($q) => $q->whereHas('rolOperativo', fn ($r) => $r->where('figura_paef_id', (int) $this->rol)))
            ->when(trim($this->buscar) !== '', fn ($q) => $q->where(fn ($q) => $q->where('nombre_completo', 'like', '%'.mb_strtoupper(trim($this->buscar)).'%')->orWhere('rfc', 'like', '%'.mb_strtoupper(trim($this->buscar)).'%')))
            ->when($this->situacion === 'nada', fn ($q) => $q->whereDoesntHave('participaciones', $en(null)))
            ->when(in_array($this->situacion, ['1', '2', '3', '4'], true), fn ($q) => $q->whereDoesntHave('participaciones', $en([(int) $this->situacion])))
            ->when($mes !== null && $this->situacion[0] === 'm', fn ($q) => $q->whereDoesntHave('participaciones', $en(null, $mes)))
            ->when($mes !== null && $this->situacion[0] === 'c', fn ($q) => $q->whereHas('participaciones', $en(null, $mes)))
            ->orderBy('coordinacion_zona_id')->orderBy('nombre_completo');
        $control = app(ControlFiguras::class);
        $totales = $control->totalesPorMes($ejercicio, (clone $figuras)->reorder()->select('figuras.rfc')->toBase());
        $figuras = $figuras->paginate(50);

        return $this->filtros() + ['figuras' => $figuras, 'matriz' => $control->matriz($figuras->getCollection(), $ejercicio), 'totales' => $totales,
            'acciones' => ['curso' => 'curso o taller', 'reunion' => 'reunión de balance', 'visita' => 'visita', 'presencial' => 'sesión presencial'],
            'cursos' => $control->cursos(), 'roles' => FiguraPaef::orderBy('orden')->pluck('nombre', 'id'),
            'url' => fn (Figura $f) => FiguraResource::getUrl('view', ['record' => $f]), 'ejercicio' => $ejercicio];
    }
}
