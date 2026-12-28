<x-filament-panels::page>
    <x-filament::section :heading="$zonaNombre.' · '.$ejercicio" description="Eventos impartidos y cerrados en el RAF por mes. Quien apoya la formación debe tener al menos un curso, taller, reunión de balance o visita cada mes. En rojo, quien está dado de baja en el padrón o en el sistema.">
        @if ($zonas)<div style="margin-bottom:1rem">@include('filament.partes.filtros', ['periodo' => null])</div>@endif
        <div class="sf-scroll"><table class="sf-tabla sf-matriz">
            <thead><tr><th>Persona</th><th>Zona</th>@foreach (range(1, 12) as $m)<th class="sf-num" style="min-width:2.75rem">{{ mb_substr(\Carbon\Carbon::create(null, $m)->translatedFormat('M'), 0, 3) }}</th>@endforeach<th class="sf-num">Total</th></tr></thead>
            <tbody>
            @forelse ($filas as $f)
                <tr @class(['sf-baja' => $f['baja']])>
                    <th scope="row">{{ $f['nombre'] }}@if ($f['baja'])<br><span class="sf-etiqueta-baja">Baja</span>@endif @unless ($f['es_formador'])<br><span class="sf-cod">Otro rol</span>@endunless</th>
                    <td>{{ $f['zona'] ?? '—' }}</td>
                    @foreach (range(1, 12) as $m)
                        @php($n = $f['meses'][$m] ?? 0)
                        <td class="sf-num">@if ($n)<span class="sf-mes sf-mes-si">{{ $n }}</span>@elseif ($f['es_formador'] && ! $f['baja'] && $corte && $m <= $corte->mes)<span class="sf-mes sf-mes-no" title="Sin eventos">0</span>@else<span class="sf-de">·</span>@endif</td>
                    @endforeach
                    <td class="sf-num"><strong>{{ $f['total'] }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="15">No hay formadores en esta zona.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <p class="sf-nota">En rojo, los meses sin ningún evento hasta el último corte cargado. Puede que la persona aún no estuviera vinculada en ese mes.</p>
    </x-filament::section>
</x-filament-panels::page>
