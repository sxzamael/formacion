<x-filament-panels::page>
    <x-filament::section>
        <div class="sf-cal-cab">
            <h2>{{ $inicio->translatedFormat('F \d\e Y') }}</h2>
            <div class="sf-cal-nav">
                <x-filament::button color="gray" size="sm" wire:click="mover(-1)">Anterior</x-filament::button>
                <x-filament::button color="gray" size="sm" wire:click="hoy">Hoy</x-filament::button>
                <x-filament::button color="gray" size="sm" wire:click="mover(1)">Siguiente</x-filament::button>
            </div>
        </div>
        <div class="sf-barra" style="margin-bottom:1rem">
            @include('filament.partes.filtros')
            <div class="sf-filtros">
                <label>Formador
                    <x-filament::input.wrapper><x-filament::input.select wire:model.live="formador">
                        <option value="">Todos</option>
                        @foreach ($formadores as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach
                    </x-filament::input.select></x-filament::input.wrapper>
                </label>
                <label class="sf-check"><x-filament::input.checkbox wire:model.live="verRaf" /> Incluir eventos ya reportados en el RAF</label>
            </div>
        </div>
        <div class="sf-cal">
            @foreach (['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'] as $d)<div class="sf-cal-tit">{{ $d }}</div>@endforeach
            @for ($d = $desde; $d <= $hasta; $d = $d->addDay())
                @php($lista = $dias[$d->format('Y-m-d')] ?? [])
                <div class="sf-cal-dia {{ $d->month !== $inicio->month ? 'sf-cal-fuera' : '' }} {{ $d->isToday() ? 'sf-cal-hoy' : '' }} {{ $lista ? '' : 'sf-cal-vacio' }}">
                    <span class="sf-cal-n"><b>{{ $d->translatedFormat('l') }}</b> {{ $d->day }}</span>
                    @foreach (array_slice($lista, 0, 5) as $e)
                        <{{ $e['url'] ? 'a href='.$e['url'] : 'div' }} class="sf-ev {{ $e['clase'] }}" title="{{ $e['titulo'] }} — {{ $e['detalle'] }}">
                            <span>@if ($e['hora'])<strong>{{ $e['hora'] }}</strong> @endif{{ $e['titulo'] }}</span><span>{{ $e['detalle'] }}</span>
                        </{{ $e['url'] ? 'a' : 'div' }}>
                    @endforeach
                    @if (count($lista) > 5)<span class="sf-cal-n">y {{ count($lista) - 5 }} más</span>@endif
                </div>
            @endfor
        </div>
        <div class="sf-ley">
            @foreach ($estatus as $s)<span class="sf-ev sf-ev-{{ $s->value }}">{{ $s->getLabel() }}</span>@endforeach
            <span class="sf-ev">Solo en el RAF</span>
        </div>
    </x-filament::section>
</x-filament-panels::page>
