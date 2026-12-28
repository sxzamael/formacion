<x-filament-panels::page>
    <x-filament::section compact>
        <div class="sf-filtros">
            @if ($zonas)
                <label>Coordinación de zona
                    <x-filament::input.wrapper><x-filament::input.select wire:model.live="zona">
                        @foreach ($zonas as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach
                    </x-filament::input.select></x-filament::input.wrapper>
                </label>
            @endif
            <label>Trimestre
                <x-filament::input.wrapper><x-filament::input.select wire:model.live="trimestre">
                    @foreach ([1 => 'Enero – marzo', 'Abril – junio', 'Julio – septiembre', 'Octubre – diciembre'] as $n => $txt)<option value="{{ $n }}">{{ $txt }}</option>@endforeach
                </x-filament::input.select></x-filament::input.wrapper>
            </label>
        </div>
    </x-filament::section>
    @if ($corte && $corte->trimestre < $nTrim)
        <x-filament::section compact><p class="sf-nota" style="margin:0">El RAF cargado llega al {{ $corte->fecha_fin->translatedFormat('j \d\e F') }}. Lo que ya se hizo en este trimestre no aparece hasta importar el siguiente reporte.</p></x-filament::section>
    @endif
    <x-filament::section :heading="$zonaNombre" description="Temas ordenados por las participaciones que faltan, ya descontado lo que está en la agenda. Solo se proponen figuras activas a hoy en el padrón.">
        <div class="sf-leyenda">@foreach (\App\Models\TemaPaef::APARTADOS as $clave => $apartado)<span><span class="sf-tema-cod sf-ap-{{ $clave }}">{{ $apartado }}</span></span>@endforeach</div>
        @forelse (array_filter($filas, fn ($f) => $f['pendiente'] > 0) as $f)
            @php([$prefijo, $titulo] = str_contains($f['tema']->nombre, ':') ? array_map('trim', explode(':', $f['tema']->nombre, 2)) : [null, $f['tema']->nombre])
            <article class="sf-guia sf-ap-{{ $f['tema']->apartado }}" wire:key="g-{{ $f['tema']->id }}">
                <div class="sf-guia-cab">
                    <h3><span class="sf-tema-cod sf-ap-{{ $f['tema']->apartado }}" title="{{ \App\Models\TemaPaef::APARTADOS[$f['tema']->apartado] ?? '' }}">{{ $f['tema']->codigo }}</span>
                        @if ($prefijo)<span class="sf-tema-prefijo">{{ $prefijo }}:</span>@endif <span class="sf-tema-nombre">{{ $titulo }}</span></h3>
                    <x-filament::button tag="a" size="sm" :href="$urlEvento($f['tema']->id)">Programar</x-filament::button>
                </div>
                <p><strong>{{ $f['pendiente'] === 1 ? 'Falta 1 participación' : 'Faltan '.$f['pendiente'].' participaciones' }}.</strong> Van {{ $f['real'] }} de {{ $f['meta'] }}{{ $f['programado'] ? ', y hay '.$f['programado'].' lugares ya agendados' : '' }}.
                    Con {{ $f['promedio'] }} {{ $f['promedio'] === 1 ? 'persona' : 'personas' }} por evento, {{ $f['eventos'] === 1 ? 'basta un evento' : 'se necesitan '.$f['eventos'].' eventos' }}.</p>
                <p class="sf-nota">Roles por cubrir: {{ $f['roles'] }}.{{ $f['nacional'] ? ' Cuenta a tu personal formado en eventos de cualquier zona.' : '' }}</p>
                @if ($f['candidatos']->isNotEmpty())
                    <details><summary>{{ $f['candidatos']->count() }} figuras por invitar{{ $f['prioritarios'] ? ', '.$f['prioritarios'].' con objetivo, necesidad o interés anotado' : '' }}</summary>
                        <p class="sf-por-rol">@foreach ($f['por_rol'] as $rol => $n)<span class="sf-rol">{{ $rol }} <strong>{{ $n }}</strong></span>@endforeach</p>
                        <ul class="sf-lista">@foreach ($f['candidatos']->take(40) as $c)<li>{{ $c['nombre'] }} <span class="sf-rol">{{ $c['rol'] }}</span>@if ($c['marca']) <span class="sf-marca">{{ ['objetivo' => 'objetivo', 'necesidad' => 'lo necesita', 'interes' => 'lo pidió'][$c['marca']] }}</span>@endif</li>@endforeach</ul>
                        @if ($f['candidatos']->count() > 40)<p class="sf-nota">Se muestran 40. Al crear el evento podrás sugerir participantes de la lista completa.</p>@endif
                    </details>
                @else
                    <p class="sf-nota">Todas las figuras de esos roles ya lo tomaron este año; la meta requiere repetir el tema o ampliar a otros roles.</p>
                @endif
            </article>
        @empty
            <p class="sf-nota">{{ $filas ? 'Las metas de este trimestre están cubiertas o ya agendadas.' : 'No hay metas asignadas a esta zona en el trimestre.' }}</p>
        @endforelse
    </x-filament::section>
</x-filament-panels::page>
