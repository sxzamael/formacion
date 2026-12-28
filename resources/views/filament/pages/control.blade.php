<x-filament-panels::page>
    <x-filament::section compact>
        <div class="sf-barra">
            @include('filament.partes.filtros', ['periodo' => null])
            <div class="sf-filtros">
                <label>Buscar<x-filament::input.wrapper><x-filament::input type="search" wire:model.live.debounce.400ms="buscar" placeholder="Nombre o RFC" /></x-filament::input.wrapper></label>
                <label>Rol<x-filament::input.wrapper><x-filament::input.select wire:model.live="rol"><option value="">Todos</option>@foreach ($roles as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</x-filament::input.select></x-filament::input.wrapper></label>
                <label>Mostrar<x-filament::input.wrapper><x-filament::input.select wire:model.live="situacion">
                    <option value="">Todas las figuras</option><option value="nada">Sin participar en el año</option>
                    <optgroup label="Por trimestre">@foreach ([1, 2, 3, 4] as $t)<option value="{{ $t }}">Sin participar en el {{ $t }}.º trimestre</option>@endforeach</optgroup>
                    <optgroup label="Por mes">@foreach (\App\Support\Periodo::MESES as $m => $nombreMes)<option value="m{{ $m }}">Sin participar en {{ $nombreMes }}</option>@endforeach</optgroup>
                    <optgroup label="Con participación">@foreach (\App\Support\Periodo::MESES as $m => $nombreMes)<option value="c{{ $m }}">Participaron en {{ $nombreMes }}</option>@endforeach</optgroup>
                </x-filament::input.select></x-filament::input.wrapper></label>
            </div>
        </div>
    </x-filament::section>
    <x-filament::section :heading="$zonaNombre.' · '.$ejercicio" :description="number_format($figuras->total()).' figuras activas.'">
        <div class="sf-leyenda">
            <span><span class="sf-tipo sf-tipo-linea">2</span> Cursos en línea: cursos del catálogo «Cursos en línea» acreditados en el RAF o con constancia.</span>
            <span><span class="sf-tipo sf-tipo-formacion">3</span> Formaciones: el resto de lo acreditado en el RAF (talleres, cursos presenciales, reuniones y visitas).</span>
            <span>En cada curso: <span class="sf-mes sf-mes-si">R</span> registrado en el RAF · <span class="sf-mes sf-mes-ojo">C</span> tiene constancia, falta registrarla.</span>
            <span><strong>Estatus</strong>, según lo que pide el renglón del PAEF de cada figura: <span class="sf-est sf-est-completo">Completo</span> ya tiene todo · <span class="sf-est sf-est-parcial">En proceso</span> tiene curso pero le falta otra acción · <span class="sf-est sf-est-sin">Sin formación</span> no tiene ningún curso o taller. Debajo dice qué le falta.</span>
        </div>
        <div class="sf-scroll"><table class="sf-tabla sf-matriz sf-control">
            <thead><tr><th>Figura</th><th class="sf-centro" title="Total de cursos en línea en el año">En línea</th><th class="sf-centro" title="Total de formaciones en el año">Formaciones</th><th>Estatus</th>@foreach ($cursos as $c)<th class="sf-centro" title="{{ $c->nombre }}">{{ $c->nombre_corto }}</th>@endforeach
                @foreach (range(1, 12) as $m)<th class="sf-centro">{{ mb_substr(\App\Support\Periodo::MESES[$m], 0, 3) }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse ($figuras as $f)
                @php($x = $matriz[$f->rfc])
                @php($falta = collect($f->requisitos)->reject(fn ($v) => $v)->keys()->map(fn ($k) => $acciones[$k])->implode(', '))
                <tr wire:key="fila-{{ $f->id }}">
                    <th scope="row"><a href="{{ $url($f) }}" class="sf-enlace-ficha" title="Ver la ficha de {{ $f->nombre_completo }}">{{ $f->nombre_completo }}</a><br><span class="sf-cod">{{ $f->rolOperativo?->figuraPaef?->nombre ?? $f->rolOperativo?->nombre }} · {{ $f->zona?->nombre }}</span>@if ($f->estatus_operativo && $f->estatus_operativo !== 'activa')<br><span @class(['sf-etiqueta-baja' => ! $f->estaDisponible(), 'sf-marca' => $f->estaDisponible()]) title="{{ $f->estatus_operativo_nota }}">{{ \App\Models\Figura::ESTATUS_OPERATIVO[$f->estatus_operativo] ?? $f->estatus_operativo }}</span>@endif</th>
                    <td class="sf-centro"><span @class(['sf-tipo sf-tipo-linea' => $x['total_linea'], 'sf-de' => ! $x['total_linea']])>{{ $x['total_linea'] ?: '0' }}</span></td>
                    <td class="sf-centro"><span @class(['sf-tipo sf-tipo-formacion' => $x['total_formacion'], 'sf-de' => ! $x['total_formacion']])>{{ $x['total_formacion'] ?: '0' }}</span></td>
                    <td><span class="sf-est sf-est-{{ $f->estatus_formacion }}">{{ \App\Models\Figura::ESTATUS[$f->estatus_formacion] }}</span>@if ($falta !== '')<br><span class="sf-cod">Le falta: {{ $falta }}</span>@endif</td>
                    @foreach ($cursos as $c)<td class="sf-centro">@switch($x['cursos'][$c->id] ?? null)@case('raf')<span class="sf-mes sf-mes-si" title="Registrado en el RAF">R</span>@break @case('constancia')<span class="sf-mes sf-mes-ojo" title="Con constancia, falta en el RAF">C</span>@break @default<span class="sf-de">·</span>@endswitch</td>@endforeach
                    @foreach (range(1, 12) as $m)
                        @php($mes = $x['meses'][$m] ?? ['linea' => 0, 'formacion' => 0])
                        <td class="sf-centro" title="{{ $mes['linea'] }} en línea, {{ $mes['formacion'] }} formaciones">@if ($mes['linea'] || $mes['formacion'])@if ($mes['linea'])<span class="sf-tipo sf-tipo-linea">{{ $mes['linea'] }}</span>@endif @if ($mes['formacion'])<span class="sf-tipo sf-tipo-formacion">{{ $mes['formacion'] }}</span>@endif @else<span class="sf-de">·</span>@endif</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ $cursos->count() + 16 }}">Ninguna figura coincide con los filtros.</td></tr>
            @endforelse
            </tbody>
            @if ($figuras->total())
                <tfoot><tr class="sf-fila-total">
                    <th scope="row">Total del mes<br><span class="sf-cod">Participaciones en el RAF de las {{ number_format($figuras->total()) }} figuras del filtro</span></th>
                    <td class="sf-centro"><span class="sf-tipo sf-tipo-linea">{{ number_format(collect($totales)->sum('linea')) }}</span></td>
                    <td class="sf-centro"><span class="sf-tipo sf-tipo-formacion">{{ number_format(collect($totales)->sum('formacion')) }}</span></td>
                    <td colspan="{{ $cursos->count() + 1 }}"></td>
                    @foreach ($totales as $m => $t)
                        <td class="sf-centro" title="{{ $t['linea'] }} en línea, {{ $t['formacion'] }} formaciones">@if ($t['linea'] || $t['formacion'])<span class="sf-tipo sf-tipo-linea">{{ $t['linea'] }}</span> <span class="sf-tipo sf-tipo-formacion">{{ $t['formacion'] }}</span>@else<span class="sf-de">·</span>@endif</td>
                    @endforeach
                </tr></tfoot>
            @endif
        </table></div>
        <div style="margin-top:1rem"><x-filament::pagination :paginator="$figuras" /></div>
    </x-filament::section>
</x-filament-panels::page>
