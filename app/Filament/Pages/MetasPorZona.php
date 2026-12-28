<?php

namespace App\Filament\Pages;

use App\Models\CoordinacionZona;
use App\Models\FiguraPaef;
use App\Models\MetaZona;
use App\Models\Paef;
use App\Models\PaefMeta;
use App\Models\TemaPaef;
use App\Services\DistribuidorMetas;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/** Reparto de las metas estatales del PAEF entre coordinaciones. Se reparte en automático por figuras activas de cada rol y se ajusta a mano. Solo Dirección. */
class MetasPorZona extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = 'Programa anual';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Metas por zona';

    protected static ?string $slug = 'metas-por-zona';

    protected string $view = 'filament.pages.metas-por-zona';

    public ?string $tema = null;

    /** @var array<string, array<int, int|string|null>> "figura-trimestre" => [zona => meta] */
    public array $valores = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->esDireccion();
    }

    public function mount(): void
    {
        $this->tema = (string) PaefMeta::where('paef_id', Paef::vigente()?->id)->join('temas_paef as t', 't.id', '=', 'tema_paef_id')->orderBy('t.orden')->value('tema_paef_id');
        $this->cargar();
    }

    public function updatedTema(): void
    {
        $this->cargar();
    }

    private function cargar(): void
    {
        $this->valores = [];
        $paef = Paef::vigente();
        foreach (PaefMeta::where('paef_id', $paef?->id)->where('tema_paef_id', (int) $this->tema)->get() as $m) {
            $this->valores[$m->figura_paef_id.'-'.$m->trimestre] = array_fill_keys(array_keys(CoordinacionZona::opciones()), 0);
        }
        foreach (MetaZona::where('paef_id', $paef?->id)->where('tema_paef_id', (int) $this->tema)->get() as $m) {
            $this->valores[$m->figura_paef_id.'-'.$m->trimestre][$m->coordinacion_zona_id] = $m->meta;
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('distribuir')->label('Repartir todas las metas')->icon(Heroicon::OutlinedSparkles)
                ->visible(fn () => Paef::vigente() !== null)->requiresConfirmation()
                ->modalDescription('Reparte las metas de todos los temas según cuántas figuras activas de cada rol tiene cada zona. Reemplaza los ajustes hechos a mano.')
                ->modalSubmitActionLabel('Repartir')
                ->action(function (DistribuidorMetas $d): void {
                    $d->distribuir(Paef::vigente());
                    $this->cargar();
                    Notification::make()->success()->title('Metas repartidas entre las zonas')->send();
                }),
        ];
    }

    public function guardar(): void
    {
        abort_unless(static::canAccess(), 403);
        $paef = Paef::vigente();
        $permitidas = PaefMeta::where('paef_id', $paef->id)->where('tema_paef_id', (int) $this->tema)->get()->map(fn ($m) => $m->figura_paef_id.'-'.$m->trimestre)->all();
        $zonas = array_keys(CoordinacionZona::opciones());
        $this->validate(['valores.*.*' => 'nullable|integer|min:0|max:100000'], ['valores.*.*' => 'Escribe un número entero.']);

        DB::transaction(function () use ($paef, $permitidas, $zonas): void {
            foreach (array_intersect_key($this->valores, array_flip($permitidas)) as $clave => $porZona) {
                [$figura, $trimestre] = array_map('intval', explode('-', $clave));
                foreach ($zonas as $z) {
                    MetaZona::updateOrCreate(
                        ['paef_id' => $paef->id, 'coordinacion_zona_id' => $z, 'tema_paef_id' => (int) $this->tema, 'figura_paef_id' => $figura, 'trimestre' => $trimestre],
                        ['meta' => (int) ($porZona[$z] ?? 0)],
                    );
                }
            }
        });
        Notification::make()->success()->title('Metas guardadas')->send();
    }

    protected function getViewData(): array
    {
        $paef = Paef::vigente();
        $estatal = PaefMeta::where('paef_id', $paef?->id)->where('tema_paef_id', (int) $this->tema)->get()
            ->sortBy(fn ($m) => $m->figura_paef_id * 10 + $m->trimestre);

        return [
            'paef' => $paef, 'estatal' => $estatal, 'zonas' => CoordinacionZona::opciones(), 'figuras' => FiguraPaef::pluck('nombre', 'id'),
            'temas' => TemaPaef::whereIn('id', PaefMeta::where('paef_id', $paef?->id)->select('tema_paef_id'))->orderBy('orden')->get(),
        ];
    }
}
