@php($clase = $c['meta'] === 0 ? ($c['acum'] ? 'sf-extra' : 'sf-vacia') : ($c['falta'] === 0 ? 'sf-ok' : ($c['acum'] >= $c['meta'] * 0.7 ? 'sf-cerca' : 'sf-falta')))
<td class="sf-num {{ $clase }} {{ $total ? 'sf-total' : '' }}">
    @if ($c['meta'] + $c['acum'] === 0)<span aria-label="Sin meta">·</span>
    @else<strong>{{ number_format($c['acum']) }}</strong><span class="sf-de"> / {{ number_format($c['meta']) }}</span><small>{{ $c['mes'] ? '+'.number_format($c['mes']).' en el mes' : 'nada en el mes' }}</small>@endif
</td>
