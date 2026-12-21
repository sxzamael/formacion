<x-filament-panels::page>
    @if (! $paef)
        <x-filament::section heading="Falta cargar el PAEF"><p class="sf-nota">Importa el Anexo 1 en Programa anual → PAEF.</p></x-filament::section>
    @else
        <x-filament::section :heading="'PAEF '.$paef->ejercicio" description="La suma de las zonas debe igualar la meta estatal de cada renglón.">
            <div class="sf-filtros" style="margin-bottom:1rem">
                <label style="min-width:min(100%,26rem)">Tema
                    <x-filament::input.wrapper><x-filament::input.select wire:model.live="tema">
                        @foreach ($temas as $t)<option value="{{ $t->id }}">{{ $t->codigo }} · {{ $t->nombre }}</option>@endforeach
                    </x-filament::input.select></x-filament::input.wrapper>
                </label>
            </div>
            <form wire:submit="guardar">
                <div class="sf-scroll">
                    <table class="sf-tabla sf-matriz">
                        <thead><tr><th>Rol</th><th>Trimestre</th>@foreach ($zonas as $z)<th class="sf-num">{{ $z }}</th>@endforeach<th class="sf-num">Suma</th><th class="sf-num">Meta estatal</th></tr></thead>
                        <tbody>
                        @foreach ($estatal as $m)
                            @php($k = $m->figura_paef_id.'-'.$m->trimestre)
                            @php($suma = array_sum(array_map('intval', $valores[$k] ?? [])))
                            <tr wire:key="{{ $tema }}-{{ $k }}">
                                <th scope="row">{{ $figuras[$m->figura_paef_id] }}</th>
                                <td>{{ $m->trimestre ? $m->trimestre.'.º' : 'Anual' }}</td>
                                @foreach ($zonas as $id => $z)
                                    <td class="sf-num"><input class="sf-entrada" type="number" min="0" inputmode="numeric" aria-label="{{ $z }}, {{ $figuras[$m->figura_paef_id] }}, trimestre {{ $m->trimestre }}" wire:model.blur="valores.{{ $k }}.{{ $id }}"></td>
                                @endforeach
                                <td class="sf-num {{ $suma === $m->meta ? '' : 'sf-mal' }}">{{ $suma }}</td>
                                <td class="sf-num">{{ $m->meta }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @error('valores.*.*')<p class="sf-nota sf-mal">{{ $message }}</p>@enderror
                <div style="margin-top:1rem"><x-filament::button type="submit">Guardar metas</x-filament::button></div>
            </form>
        </x-filament::section>
    @endif
</x-filament-panels::page>
