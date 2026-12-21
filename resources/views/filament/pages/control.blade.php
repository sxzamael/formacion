<x-filament-panels::page>
    <x-filament::section compact>
        <div class="sf-barra">
            @include('filament.partes.filtros', ['periodo' => null])
            <div class="sf-filtros">
                <label>Buscar<x-filament::input.wrapper><x-filament::input type="search" wire:model.live.debounce.400ms="buscar" placeholder="Nombre o RFC" /></x-filament::input.wrapper></label>
                <label>Rol<x-filament::input.wrapper><x-filament::input.select wire:model.live="rol"><option value="">Todos</option>@foreach ($roles as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</x-filament::input.select></x-filament::input.wrapper></label>
                <label>Mostrar<x-filament::input.wrapper><x-filament::input.select wire:model.live="situacion">
                    <option value="">Todas las figuras</option><option value="nada">Sin participar en el año</option>
                    @foreach ([1, 2, 3, 4] as $t)<option value="{{ $t }}">Sin participar en el {{ $t }}.º trimestre</option>@endforeach
                </x-filament::input.select></x-filament::input.wrapper></label>
            </div>
        </div>
    </x-filament::section>
    <x-filament::section :heading="$zonaNombre.' · '.$ejercicio" :description="number_format($figuras->total()).' figuras activas. En cursos: R, registrado en el RAF; C, tiene constancia pero falta registrarla en el RAF. En meses: participaciones acreditadas.'">
        <div class="sf-scroll"><table class="sf-tabla sf-matriz sf-control">
            <thead><tr><th>Figura</th><th>Estatus</th>@foreach ($cursos as $c)<th class="sf-centro" title="{{ $c->nombre }}">{{ $c->nombre_corto }}</th>@endforeach
                @foreach (range(1, 12) as $m)<th class="sf-centro">{{ mb_substr(\App\Support\Periodo::MESES[$m], 0, 3) }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse ($figuras as $f)
                @php($x = $matriz[$f->rfc])
                <tr>
                    <th scope="row"><a href="{{ $url($f) }}">{{ $f->nombre_completo }}</a><br><span class="sf-cod">{{ $f->rolOperativo?->figuraPaef?->nombre ?? $f->rolOperativo?->nombre }} · {{ $f->zona?->nombre }}</span></th>
                    <td><span class="sf-est sf-est-{{ $f->estatus_formacion }}">{{ \App\Models\Figura::ESTATUS[$f->estatus_formacion] }}</span></td>
                    @foreach ($cursos as $c)<td class="sf-centro">@switch($x['cursos'][$c->id] ?? null)@case('raf')<span class="sf-mes sf-mes-si" title="Registrado en el RAF">R</span>@break @case('constancia')<span class="sf-mes sf-mes-ojo" title="Con constancia, falta en el RAF">C</span>@break @default<span class="sf-de">·</span>@endswitch</td>@endforeach
                    @foreach (range(1, 12) as $m)<td class="sf-centro">@if ($n = $x['meses'][$m] ?? 0)<strong>{{ $n }}</strong>@else<span class="sf-de">·</span>@endif</td>@endforeach
                </tr>
            @empty
                <tr><td colspan="{{ $cursos->count() + 14 }}">Ninguna figura coincide con los filtros.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div style="margin-top:1rem"><x-filament::pagination :paginator="$figuras" /></div>
    </x-filament::section>
</x-filament-panels::page>
