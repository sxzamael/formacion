<?php

namespace App\Filament\Pages;

use App\Enums\EstatusEvento;
use App\Filament\Resources\EventoResource;
use App\Models\CoordinacionZona;
use App\Models\Evento;
use App\Models\RafEvento;
use App\Models\User;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/** Calendario del mes: eventos programados en el sistema y, en su día de término, lo reportado en el RAF que no se programó aquí. */
class Agenda extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Operación';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Agenda';

    protected string $view = 'filament.pages.agenda';

    #[Url]
    public string $mes = '';

    #[Url]
    public string $zona = '';

    #[Url]
    public string $formador = '';

    public bool $verRaf = true;

    public function mount(): void
    {
        $this->mes = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->mes) ? $this->mes : now()->format('Y-m');
    }

    private function inicio(): CarbonImmutable
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->mes) ? CarbonImmutable::parse($this->mes.'-01') : CarbonImmutable::now()->startOfMonth();
    }

    public function mover(int $meses): void
    {
        $this->mes = $this->inicio()->addMonthsNoOverflow(max(-12, min(12, $meses)))->format('Y-m');
    }

    public function hoy(): void
    {
        $this->mes = now()->format('Y-m');
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('nuevo')->label('Programar evento')->icon(Heroicon::OutlinedPlus)->url(fn () => EventoResource::getUrl('create'))
            ->visible(fn () => EventoResource::canCreate())];
    }

    protected function getViewData(): array
    {
        $yo = auth()->user();
        $inicio = $this->inicio();
        $desde = $inicio->startOfWeek(CarbonImmutable::MONDAY);
        $hasta = $inicio->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);
        $zona = $yo->esDireccion() ? ($this->zona === '' ? null : (int) $this->zona) : $yo->coordinacion_zona_id;
        $dias = [];

        $eventos = Evento::with('zona', 'formador', 'tema')->whereDate('fecha_inicio', '<=', $hasta)->whereDate('fecha_fin', '>=', $desde)
            ->when($yo->esDireccion() && $zona !== null, fn ($q) => $q->where('coordinacion_zona_id', $zona))
            ->when($this->formador !== '', fn ($q) => $q->where('formador_id', (int) $this->formador))->orderBy('hora_inicio')->get();
        foreach ($eventos as $e) {
            for ($d = CarbonImmutable::parse($e->fecha_inicio)->max($desde); $d <= $e->fecha_fin && $d <= $hasta; $d = $d->addDay()) {
                $dias[$d->format('Y-m-d')][] = ['titulo' => $e->nombre, 'hora' => $e->hora_inicio ? substr($e->hora_inicio, 0, 5) : null, 'detalle' => $e->zona?->nombre.' · '.($e->formador?->name ?? 'sin formador'),
                    'clase' => 'sf-ev-'.$e->estatus->value, 'url' => EventoResource::getUrl('view', ['record' => $e])];
            }
        }

        if ($this->verRaf) {
            // Lo ya reportado en el RAF que no se programó aquí, en su día de término
            $rfc = $this->formador !== '' ? User::find((int) $this->formador)?->figura?->rfc : null;
            $propios = Evento::withoutGlobalScopes()->whereNotNull('clave_raf')->pluck('clave_raf')->all();
            foreach (RafEvento::whereBetween('fecha_fin', [$desde->format('Y-m-d'), $hasta->format('Y-m-d 23:59:59')])->whereNotIn('clave', $propios)->where('status', '<>', 9)
                ->when(! $yo->esDireccion(), fn ($q) => $q->whereIn('coordinacion_zona_id', [0, $zona ?? -1]))
                ->when($yo->esDireccion() && $zona !== null, fn ($q) => $q->where('coordinacion_zona_id', $zona))
                ->when($this->formador !== '', fn ($q) => $q->where('rfc_formador', $rfc ?? '-'))->with('zona')->get() as $e) {
                $dias[$e->fecha_fin->format('Y-m-d')][] = ['titulo' => mb_strtoupper($e->nombre), 'hora' => null, 'detalle' => ($e->zona?->nombre ?? '').' · '.$e->clave, 'clase' => '', 'url' => null];
            }
        }

        return ['inicio' => $inicio, 'desde' => $desde, 'hasta' => $hasta, 'dias' => $dias, 'estatus' => EstatusEvento::cases(),
            'zonas' => $yo->esDireccion() ? CoordinacionZona::opciones() : [], 'formadores' => User::opcionesFormador($zona)];
    }
}
