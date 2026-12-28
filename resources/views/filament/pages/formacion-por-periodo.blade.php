<x-filament-panels::page>
    <x-filament::section :heading="$zonaNombre.' · '.$rango" description="Personas con al menos una participación acreditada en un evento del RAF que concluyó en el periodo, contadas en la zona de la figura. El renglón del PAEF es el de su participación más reciente.">
        <div class="sf-filtros" style="margin-bottom:1.25rem">
            <label>Desde
                <x-filament::input.wrapper><x-filament::input type="date" wire:model.live="desde" /></x-filament::input.wrapper>
            </label>
            <label>Hasta
                <x-filament::input.wrapper><x-filament::input type="date" wire:model.live="hasta" /></x-filament::input.wrapper>
            </label>
            <label>Tipo de formación
                <x-filament::input.wrapper><x-filament::input.select wire:model.live="accion">
                    <option value="">Toda la formación</option>
                    @foreach ($acciones as $id => $nombre)<option value="{{ $id }}">{{ $nombre }}</option>@endforeach
                </x-filament::input.select></x-filament::input.wrapper>
            </label>
            @if ($zonas)
                <label>Coordinación de zona
                    <x-filament::input.wrapper><x-filament::input.select wire:model.live="zona">
                        <option value="">Todo el estado</option>
                        @foreach ($zonas as $id => $nombre)<option value="{{ $id }}">{{ $nombre }}</option>@endforeach
                    </x-filament::input.select></x-filament::input.wrapper>
                </label>
            @endif
            <x-filament::button color="gray" wire:click="esteMes">Mes actual</x-filament::button>
        </div>

        <div class="sf-scroll"><table class="sf-tabla">
            <thead><tr><th>Grupo y renglón del PAEF</th><th class="sf-num">Personas con formación</th><th class="sf-num">En el padrón activo</th><th class="sf-num">Padrón activo</th><th class="sf-num">% del padrón</th><th class="sf-num">Participaciones</th></tr></thead>
            <tbody>
            @forelse ($resumen as $g)
                <tr class="sf-grupo"><th scope="rowgroup">{{ $g['nombre'] }}</th><td class="sf-num">{{ $g['formadas'] }}</td><td class="sf-num">{{ $g['formadas_padron'] }}</td><td class="sf-num">{{ $g['padron'] }}</td><td class="sf-num">{{ $g['pct'] === null ? '—' : $g['pct'].' %' }}</td><td class="sf-num">{{ $g['participaciones'] }}</td></tr>
                @foreach ($g['renglones'] as $r)
                    <tr><th scope="row" style="padding-inline-start:1.5rem">{{ $r['nombre'] }}</th><td class="sf-num">{{ $r['formadas'] }}</td><td class="sf-num">{{ $r['formadas_padron'] }}</td><td class="sf-num">{{ $r['padron'] }}</td><td class="sf-num">{{ $r['pct'] === null ? '—' : $r['pct'].' %' }}</td><td class="sf-num">{{ $r['participaciones'] }}</td></tr>
                @endforeach
            @empty
                <tr><td colspan="6">No hay formación acreditada en este periodo. Si ya se impartió, revisa que el RAF más reciente esté importado.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <p class="sf-nota">«En el padrón activo» son quienes, además de formarse, están activos en el padrón con un rol de ese renglón; el porcentaje se calcula sobre ellos. Los grupos se ajustan en Administración → Renglones del PAEF.</p>
    </x-filament::section>

    @foreach ($resumen as $g)
        @php($lista = $figuras->get($g['grupo'], collect()))
        <x-filament::section :heading="$g['nombre'].' · '.$lista->count().' personas'" collapsible :collapsed="$lista->count() > 25">
            <div class="sf-scroll"><table class="sf-tabla">
                <thead><tr><th>Nombre</th><th>Zona</th><th>Renglón del PAEF</th><th class="sf-num">Participaciones</th><th>Temas</th><th>Última</th></tr></thead>
                <tbody>
                @foreach ($lista as $f)
                    <tr wire:key="f-{{ $f['rfc'] }}"><th scope="row">{{ $f['nombre'] }}<br><span class="sf-cod">{{ $f['rfc'] }}</span></th><td>{{ $f['zona'] ?? '—' }}</td><td>{{ $f['renglon'] ? $renglones->get($f['renglon']) : '—' }}</td><td class="sf-num">{{ $f['participaciones'] }}</td><td>{{ $f['temas'] ?: '—' }}</td><td style="white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($f['ultima'])->format('d/m/Y') }}</td></tr>
                @endforeach
                </tbody>
            </table></div>
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
