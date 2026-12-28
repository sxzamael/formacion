<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\WidgetDeAvance;
use App\Services\Avance;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Indicadores principales del tablero con su semáforo contra el avance esperado a la fecha del corte del RAF. */
class Indicadores extends StatsOverviewWidget
{
    use WidgetDeAvance;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected int|array|null $columns = ['md' => 2, 'xl' => 5];

    protected function getDescription(): ?string
    {
        $corte = $this->paef() ? app(Avance::class)->corte($this->paef()->ejercicio) : null;

        return $corte ? 'Con información del RAF hasta el '.$corte->fecha_fin->translatedFormat('j \d\e F \d\e Y').'.' : 'Todavía no hay reportes RAF cargados.';
    }

    protected function getStats(): array
    {
        if (! $paef = $this->paef()) {
            return [Stat::make('PAEF', 'Sin cargar')->description('Importa el Anexo 1 en Programa anual → PAEF')];
        }
        $avance = app(Avance::class);
        $i = $avance->indicadores($paef, $this->zonaId(), $this->trimestres());
        $pct = fn ($v) => $v === null ? '—' : rtrim(rtrim(number_format($v, 1), '0'), '.').' %';
        $esperado = $avance->esperado($paef->ejercicio, $this->trimestres());
        $color = fn (?float $v): string => match (Avance::semaforo($v, $esperado)) {
            'ok' => 'success', 'alerta' => 'warning', 'mal' => 'danger', default => 'gray',
        };
        $mensual = array_map('floatval', $avance->porMes($paef, $this->zonaId())['real']);

        return [
            Stat::make('Cumplimiento del PAEF', $pct($i['paef_pct']))
                ->description(number_format($i['real']).' de '.number_format($i['meta']).' programadas · esperado a la fecha '.$pct($esperado))
                ->chart($mensual)->color($color($i['paef_pct'])),
            Stat::make('Avance efectivo', $pct($i['efectivo_pct']))
                ->description('Sin contar excedentes: lo que sobra con un rol no cubre a otro')->color($color($i['efectivo_pct'])),
            Stat::make('Casillas del PAEF cumplidas', $i['cumplidas'].' de '.$i['metas_celda'])
                ->description('Cada tema × renglón con meta es una casilla; lo que sobra en una no compensa a otra')
                ->extraAttributes(['title' => 'En el comparativo, cada cruce de un tema (E07, A01…) con un renglón del PAEF (PVS de asesoría, técnicos docentes…) que tiene meta es una casilla. Se cuenta cumplida cuando sus participaciones alcanzan la meta de esa casilla.'])
                ->color($i['cumplidas'] < $i['metas_celda'] ? 'warning' : 'success'),
            Stat::make('PVS de asesoría con formación', $pct($i['asesoria_pct']))
                ->description($i['asesoria_formada'].' de '.$i['asesoria_total'].' activas en el padrón'),
            Stat::make('Figuras activas sin formación', number_format($i['sin_formacion']))
                ->description('De '.number_format($i['activas']).' en el padrón')->color($i['sin_formacion'] ? 'danger' : 'success'),
        ];
    }
}
