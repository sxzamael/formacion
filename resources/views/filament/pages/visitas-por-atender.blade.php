<x-filament-panels::page>
    <x-filament::section compact>
        <div class="sf-barra">
            @include('filament.partes.filtros', ['periodo' => $this->periodo])
            <div class="sf-filtros">
                <label>Agrupar por
                    <x-filament::input.wrapper><x-filament::input.select wire:model.live="agrupar">
                        @foreach ($opcionesAgrupar as $clave => $nombre)<option value="{{ $clave }}">{{ $nombre }}</option>@endforeach
                    </x-filament::input.select></x-filament::input.wrapper>
                </label>
                <label class="sf-check"><input type="checkbox" wire:model.live="todas"> Incluir roles que no requieren visita</label>
            </div>
        </div>
    </x-filament::section>

    <x-filament::section :heading="$zonaNombre.' · '.$ejercicio"
        :description="number_format($totales['figuras']).' figuras disponibles'.($todas ? '' : ' cuyo rol requiere visita').': '.number_format($totales['visitadas']).' ya visitadas en el periodo y '.number_format($totales['pendientes']).' por visitar. Cuenta la visita acreditada en el RAF o capturada en SEFE.'">
        @if ($sinDato)
            <p class="sf-nota">{{ number_format($sinDato) }} figuras no tienen {{ mb_strtolower($opcionesAgrupar[$agrupar]) }} en el padrón. Se completa al importar el volcado de SASA (Figuras educativas → Importar padrón) o en el perfil de cada figura.</p>
        @endif
        <div class="sf-scroll"><table class="sf-tabla sf-visitas">
            <thead><tr><th>{{ $opcionesAgrupar[$agrupar] }}</th>@if ($agrupar !== 'coordinacion_zona_id')<th>Zona</th>@endif<th class="sf-centro">Figuras</th><th class="sf-centro">Visitadas</th><th class="sf-centro">Por visitar</th><th>Cobertura</th><th>Última visita</th></tr></thead>
            <tbody>
            @forelse ($grupos as $i => $g)
                <tr wire:key="g-{{ $agrupar }}-{{ $i }}" @class(['sf-sin-dato' => $g['sin_dato']])>
                    <th scope="row">
                        @if ($g['por_visitar'])
                            <details><summary>{{ $g['grupo'] }}</summary>
                                <ul class="sf-lista">@foreach ($g['por_visitar'] as $f)<li><a href="{{ $url($f['id']) }}">{{ $f['nombre'] }}</a> <span class="sf-rol">{{ $f['rol'] }}</span>@if ($f['circulo'] && $agrupar !== 'circulo_estudio') <span class="sf-cod">CE {{ $f['circulo'] }}</span>@endif</li>@endforeach</ul>
                            </details>
                        @else
                            {{ $g['grupo'] }}
                        @endif
                    </th>
                    @if ($agrupar !== 'coordinacion_zona_id')<td>{{ $g['zona'] ?? '—' }}</td>@endif
                    <td class="sf-centro">{{ $g['figuras'] }}</td>
                    <td class="sf-centro">{{ $g['visitadas'] }}</td>
                    <td class="sf-centro">@if ($g['pendientes'])<span class="sf-mes sf-mes-no">{{ $g['pendientes'] }}</span>@else<span class="sf-mes sf-mes-si">0</span>@endif</td>
                    <td><div class="sf-barra-avance" title="{{ $g['cobertura'] }} %"><span style="width: {{ $g['cobertura'] }}%"></span></div> {{ $g['cobertura'] }} %</td>
                    <td>{{ $g['ultima'] ? \Illuminate\Support\Carbon::parse($g['ultima'])->format('d/m/Y') : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">No hay figuras disponibles con esos filtros.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <p class="sf-nota" style="margin-top:.75rem">Abre un renglón para ver a quién falta visitar. Las figuras con baja por tramitar o sin actividad no se cuentan.</p>
    </x-filament::section>
</x-filament-panels::page>
