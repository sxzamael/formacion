@if ($zonas || isset($periodo))
<div class="sf-filtros">
    @if ($zonas)
        <label>Coordinación de zona
            <x-filament::input.wrapper><x-filament::input.select wire:model.live="zona">
                <option value="">Todo el estado</option>
                @foreach ($zonas as $id => $nombre)<option value="{{ $id }}">{{ $nombre }}</option>@endforeach
            </x-filament::input.select></x-filament::input.wrapper>
        </label>
    @endif
    @isset($periodo)
        <label>Periodo
            <x-filament::input.wrapper><x-filament::input.select wire:model.live="periodo">
                @foreach ($periodos as $id => $nombre)<option value="{{ $id }}">{{ $nombre }}</option>@endforeach
            </x-filament::input.select></x-filament::input.wrapper>
        </label>
    @endisset
    {{ $slot ?? '' }}
</div>
@endif
