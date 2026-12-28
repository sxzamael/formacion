<x-filament-widgets::widget>
    <x-filament::section heading="Pendientes del RAF" description="Lo que hoy impide que el RAF cuente para las metas. Se actualiza solo al corregir o al importar. Lo heredado que ya no se va a corregir se puede ocultar: solo vuelve a avisarse si llegan eventos nuevos.">
        @forelse ($pendientes as $p)
            <div class="sf-rezago" wire:key="pendiente-{{ $p['aviso'] }}">
                <div>
                    <strong>{{ $p['titulo'] }}
                        <x-filament::badge :color="$p['aqui'] ? 'warning' : 'gray'" style="display:inline-flex;margin-inline-start:.35rem;vertical-align:middle">{{ $p['aqui'] ? 'Se corrige aquí' : 'Se corrige en el RAF' }}</x-filament::badge>
                    </strong>
                    <span>{{ $p['detalle'] }}</span>
                    <span style="overflow-wrap:anywhere">{{ $p['ejemplos'] }}</span>
                    @if ($p['ocultos'] > 0)
                        <span class="sf-nota">Además hay {{ number_format($p['ocultos']) }} ya ocultos.</span>
                    @endif
                </div>
                <div class="sf-num">
                    <strong>{{ number_format($p['cantidad']) }}</strong>
                    <x-filament::button tag="a" :href="$p['url']" size="sm" color="gray" style="margin-top:.35rem">{{ $p['boton'] }}</x-filament::button>
                    <x-filament::link tag="button" size="sm" color="gray" :icon="\Filament\Support\Icons\Heroicon::OutlinedEyeSlash" style="margin-top:.35rem"
                        wire:click="ocultar('{{ $p['aviso'] }}')"
                        wire:confirm="¿Ocultar estos {{ number_format($p['cantidad']) }}? Dejarán de avisarse aquí y en el Tablero; los conteos no cambian. Puedes volver a mostrarlos cuando quieras.">
                        Ocultar
                    </x-filament::link>
                </div>
            </div>
        @empty
            <p class="sf-nota">{{ $ocultos === [] ? 'No hay pendientes: todo lo importado del RAF está contando para las metas.' : 'No hay pendientes nuevos.' }}</p>
        @endforelse

        @if ($ocultos !== [])
            <div class="sf-avisos-ocultos">
                <strong>Ocultos</strong>
                @foreach ($ocultos as $o)
                    <span wire:key="oculto-{{ $o['aviso'] }}">
                        {{ $o['titulo'] }}: {{ number_format($o['cantidad']) }} ·
                        <x-filament::link tag="button" size="sm" wire:click="mostrar('{{ $o['aviso'] }}')">Volver a mostrar</x-filament::link>
                    </span>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
