@php($clase = $c['meta'] === 0 ? ($c['real'] ? 'sf-extra' : 'sf-vacia') : ($c['falta'] === 0 ? 'sf-ok' : ($c['real'] >= $c['meta'] * 0.7 ? 'sf-cerca' : 'sf-falta')))
<td class="sf-num {{ $clase }} {{ ($total ?? false) ? 'sf-total' : '' }}">
    @if ($c['meta'] === 0 && $c['real'] === 0)
        <span aria-label="Sin meta">·</span>
    @else
        <strong>{{ number_format($c['real']) }}</strong><span class="sf-de"> / {{ number_format($c['meta']) }}</span>
        <small>@if ($c['meta'] === 0) sin meta @elseif ($c['falta'] > 0) faltan {{ number_format($c['falta']) }} @else cumplida @endif</small>
    @endif
</td>
