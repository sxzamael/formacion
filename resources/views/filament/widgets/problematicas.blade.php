<x-filament-widgets::widget>
    <x-filament::section heading="Problemáticas" description="Lo que pide atención con el periodo y la zona elegidos, de lo más grave a lo menos.">
        @forelse ($alertas as $a)
            <a href="{{ $a['url'] }}" class="sf-alerta sf-alerta-{{ $a['nivel'] }}">
                <x-filament::icon :icon="match ($a['nivel']) { 'mal' => \Filament\Support\Icons\Heroicon::ExclamationCircle, 'alerta' => \Filament\Support\Icons\Heroicon::ExclamationTriangle, default => \Filament\Support\Icons\Heroicon::InformationCircle }" class="sf-alerta-icono" />
                <span><strong>{{ $a['titulo'] }}</strong><span>{{ $a['detalle'] }}</span></span>
            </a>
        @empty
            <p class="sf-nota">Sin problemáticas: todo va al ritmo esperado.</p>
        @endforelse
    </x-filament::section>
</x-filament-widgets::widget>
