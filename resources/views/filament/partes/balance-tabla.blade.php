@php($columnas = [...array_keys($b['zonas']), ...(($b['con_total'] ?? true) ? ['total'] : [])])
<div class="sf-scroll"><table class="sf-tabla sf-matriz sf-balance">
    <thead><tr><th>Acción</th>@foreach ($b['zonas'] as $id => $z)<th class="sf-num {{ ($miZona ?? null) === $id ? 'sf-mia' : '' }}">{{ $z }}</th>@endforeach @if ($b['con_total'] ?? true)<th class="sf-num">Total</th>@endif</tr></thead>
    @foreach ($b['temas']->groupBy('apartado') as $ap => $temas)
        @continue(! in_array($ap, $grupos, true))
        <tbody>
            <tr class="sf-grupo"><th colspan="{{ count($columnas) + 1 }}">{{ $apartados[$ap] }}</th></tr>
            @foreach ($temas as $t)
                <tr><th scope="row"><span class="sf-cod">{{ $t->codigo }}</span> {{ $t->nombre_corto }}</th>
                    @foreach ($columnas as $z)@include('filament.partes.balance-celda', ['c' => $b['celdas'][$t->id][$z], 'total' => $z === 'total'])@endforeach
                </tr>
            @endforeach
            <tr class="sf-suma"><th scope="row">Suma</th>
                @foreach ($columnas as $z)@include('filament.partes.balance-celda', ['c' => $b['totales'][$ap][$z], 'total' => $z === 'total', 'suma' => true])@endforeach
            </tr>
        </tbody>
    @endforeach
</table></div>
