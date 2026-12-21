<x-filament-widgets::widget>
    <x-filament::section heading="Dónde falta formación" :description="$total ? $total.' combinaciones de tema y rol por debajo de su meta' : null">
        @forelse ($filas as $f)
            <div class="sf-rezago">
                <div>
                    <strong>{{ $f['tema'] }}</strong>
                    <span>{{ $f['figura'] }}</span>
                </div>
                <div class="sf-num"><strong>{{ $f['falta'] }}</strong><span>{{ $f['real'] }} de {{ $f['meta'] }}</span></div>
            </div>
        @empty
            <p class="sf-nota">Todas las metas del periodo están cubiertas.</p>
        @endforelse
    </x-filament::section>
</x-filament-widgets::widget>
