<x-filament-panels::page>
    @if (! $paef)
        <x-filament::section heading="Falta cargar el PAEF"><p class="sf-nota">Importa el Anexo 1 en Programa anual → PAEF.</p></x-filament::section>
    @else
        <x-filament::section compact>
            <div class="sf-filtros">
                <label>Resultados de
                    <x-filament::input.wrapper><x-filament::input.select wire:model.live="mes">
                        @foreach ($meses as $n => $m)<option value="{{ $n }}">{{ ucfirst($m) }} {{ $paef->ejercicio }}</option>@endforeach
                    </x-filament::input.select></x-filament::input.wrapper>
                </label>
            </div>
        </x-filament::section>
        <x-filament::section :heading="'Metas del '.$b['trimestre'].'.º trimestre y resultados de '.$meses[$nMes]" description="Logrado en el trimestre contra su meta, que ya suma lo que faltó en trimestres anteriores (o resta lo que se adelantó). Debajo, lo logrado en el mes y lo que toca lograr en él para cerrar el trimestre.">
            @include('filament.partes.balance-tabla', ['grupos' => array_keys($apartados)])
        </x-filament::section>
    @endif
</x-filament-panels::page>
