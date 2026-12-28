{{-- meta = plan del trimestre + ajuste (rezago de trimestres anteriores, o menos lo adelantado) --}}
@php($suma ??= false)
@php($clase = $suma ? '' : ($c['meta'] === 0 ? ($c['plan'] ? 'sf-ok' : ($c['acum'] ? 'sf-extra' : 'sf-vacia')) : ($c['falta'] === 0 ? 'sf-ok' : ($c['acum'] >= $c['meta'] * 0.7 ? 'sf-cerca' : 'sf-falta'))))
<td class="sf-num {{ $clase }} {{ $total ? 'sf-total' : '' }}" @if ($c['ajuste']) title="Meta del trimestre {{ number_format($c['plan']) }}, {{ $c['ajuste'] > 0 ? 'más '.number_format($c['ajuste']).' que faltaron' : 'menos '.number_format(-$c['ajuste']).' logradas antes' }} en trimestres anteriores" @endif>
    @if (! $suma && $c['plan'] + $c['meta'] + $c['acum'] === 0)<span aria-label="Sin meta">·</span>
    @else
        <strong>{{ number_format($c['acum']) }}</strong><span class="sf-de"> / {{ number_format($c['meta']) }}</span>
        <small>{{ $c['mes'] ? '+'.number_format($c['mes']).' en el mes' : 'nada en el mes' }}@if ($c['meta_mes']) · meta del mes {{ number_format($c['meta_mes']) }}@endif</small>
        @if ($c['ajuste'] > 0)<small class="sf-mal">incluye {{ number_format($c['ajuste']) }} de rezago</small>
        @elseif ($c['ajuste'] < 0)<small>{{ number_format(-$c['ajuste']) }} adelantadas</small>@endif
    @endif
</td>
