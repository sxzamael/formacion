<div class="sf-scroll"><table class="sf-tabla sf-matriz sf-balance">
    <thead><tr><th>Acción</th>@foreach ($b['zonas'] as $id => $z)<th class="sf-num {{ ($miZona ?? null) === $id ? 'sf-mia' : '' }}">{{ $z }}</th>@endforeach<th class="sf-num">Total</th></tr></thead>
    @foreach ($b['temas']->groupBy('apartado') as $ap => $temas)
        @continue(! in_array($ap, $grupos, true))
        <tbody>
            <tr class="sf-grupo"><th colspan="{{ count($b['zonas']) + 2 }}">{{ $apartados[$ap] }}</th></tr>
            @foreach ($temas as $t)
                <tr><th scope="row"><span class="sf-cod">{{ $t->codigo }}</span> {{ $t->nombre_corto }}</th>
                    @foreach ([...array_keys($b['zonas']), 'total'] as $z)@include('filament.partes.balance-celda', ['c' => $b['celdas'][$t->id][$z], 'total' => $z === 'total'])@endforeach
                </tr>
            @endforeach
            <tr class="sf-suma"><th scope="row">Suma</th>
                @foreach ([...array_keys($b['zonas']), 'total'] as $z)
                    @php($c = $b['totales'][$ap][$z])
                    <td class="sf-num {{ $z === 'total' ? 'sf-total' : '' }}"><strong>{{ number_format($c['acum']) }}</strong><span class="sf-de"> / {{ number_format($c['meta']) }}</span><small>{{ $c['mes'] ? '+'.number_format($c['mes']).' en el mes' : 'nada en el mes' }}</small></td>
                @endforeach
            </tr>
        </tbody>
    @endforeach
</table></div>
