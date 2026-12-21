<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\WidgetDeAvance;
use App\Services\Avance;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class Indicadores extends StatsOverviewWidget
{
    use WidgetDeAvance;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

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
        $i = app(Avance::class)->indicadores($paef, $this->zonaId(), $this->trimestres());
        $pct = fn ($v) => $v === null ? '—' : rtrim(rtrim(number_format($v, 1), '0'), '.').' %';

        return [
            Stat::make('Cumplimiento del PAEF', $pct($i['paef_pct']))
                ->description(number_format($i['real']).' participaciones de '.number_format($i['meta']).' programadas'),
            Stat::make('Metas por tema y rol cumplidas', $i['cumplidas'].' de '.$i['metas_celda'])
                ->description('Lo que sobra en un tema no compensa a otro')
                ->color($i['cumplidas'] < $i['metas_celda'] ? 'warning' : 'success'),
            Stat::make('PVS de asesoría con formación', $pct($i['asesoria_pct']))
                ->description($i['asesoria_formada'].' de '.$i['asesoria_total'].' activas en el padrón'),
            Stat::make('Figuras activas sin formación', number_format($i['sin_formacion']))
                ->description('De '.number_format($i['activas']).' en el padrón')->color($i['sin_formacion'] ? 'danger' : 'success'),
        ];
    }
}
