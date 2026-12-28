<x-filament-panels::page>
    @php($n = fn (int $v): string => number_format($v))
    @php($pct = fn (?float $v): string => $v === null ? '—' : number_format($v, 0).' %')
    @php($inc = fn (?float $v): string => $v === null ? '—' : number_format($v, 1).' %')
    @if (! $paef)
        <x-filament::section heading="Falta cargar el PAEF"><p class="sf-nota">Importa el Anexo 1 en Programa anual → PAEF.</p></x-filament::section>
    @else
        <form wire:submit="guardar" class="sf-reporte">
            <x-filament::section :heading="'Programa Anual Estatal de Formación '.$paef->ejercicio" description="Temas y metas anuales del Anexo 1; logro acumulado del RAF (participaciones acreditadas). Escribe la meta modificada solo si vas a solicitar el cambio.">
                <div class="sf-filtros">
                    <label>Logro al mes de
                        <x-filament::input.wrapper><x-filament::input.select wire:model.live="mes">
                            @foreach ($meses as $num => $nombre)<option value="{{ $num }}">{{ ucfirst($nombre) }}</option>@endforeach
                        </x-filament::input.select></x-filament::input.wrapper>
                    </label>
                    <label>Fecha del reporte
                        <x-filament::input.wrapper><x-filament::input type="date" wire:model="fecha" /></x-filament::input.wrapper>
                    </label>
                    <label class="sf-check"><input type="checkbox" wire:model.live="porMes"> Mostrar el logro de cada mes</label>
                    <span class="sf-nota">{{ $guardado ? 'Guardado el '.$guardado->updated_at?->format('d/m/Y H:i') : 'Este mes aún no se ha guardado.' }}</span>
                </div>
            </x-filament::section>

            @foreach ($d['secciones'] as $s)
                <x-filament::section :heading="$s['titulo']">
                    <div class="sf-scroll"><table class="sf-tabla">
                        <thead><tr>
                            <th>{{ $s['clave'] === 'acompanamiento' ? 'Acciones de acompañamiento' : 'Formación' }}</th><th class="sf-num">Meta anual</th>
                            @if ($porMes)@foreach (range(1, $mes) as $m)<th class="sf-num">{{ ucfirst(mb_substr($meses[$m], 0, 3)) }}</th>@endforeach @endif
                            <th class="sf-num">Logro a {{ $meses[$mes] }}</th><th class="sf-num">% Logro</th><th class="sf-num">Meta modificada</th>
                        </tr></thead>
                        <tbody>
                        @foreach ($s['filas'] as $f)
                            <tr wire:key="fila-{{ $mes }}-{{ $f['tema'] }}">
                                <td>{{ $f['nombre'] }}</td><td class="sf-num">{{ $n($f['meta']) }}</td>
                                @if ($porMes)@foreach (range(1, $mes) as $m)<td class="sf-num sf-de">{{ $n($f['meses'][$m] ?? 0) }}</td>@endforeach @endif
                                <td class="sf-num">{{ $n($f['logro']) }}</td>
                                <td class="sf-num {{ $f['pct'] !== null && $f['pct'] < 100 ? 'sf-mal' : '' }}">{{ $pct($f['pct']) }}</td>
                                <td class="sf-num"><input class="sf-entrada" type="number" min="0" inputmode="numeric" aria-label="Meta modificada de {{ $f['nombre'] }}" wire:model.blur="modificadas.{{ $f['tema'] }}"></td>
                            </tr>
                        @endforeach
                        <tr class="sf-suma"><th scope="row">Total</th><td class="sf-num">{{ $n($s['meta']) }}</td>@if ($porMes)<td colspan="{{ $mes }}"></td>@endif<td class="sf-num">{{ $n($s['logro']) }}</td><td></td><td class="sf-num">{{ $n($s['modificada']) }}</td></tr>
                        </tbody>
                    </table></div>
                </x-filament::section>
            @endforeach

            <x-filament::section heading="Justificación de la modificación de metas">
                <table class="sf-tabla" style="max-width:44rem">
                    <thead><tr><th>Concepto</th><th class="sf-num">Meta original</th><th class="sf-num">Meta modificada</th><th class="sf-num">Incremento</th></tr></thead>
                    <tbody>
                    @foreach ($d['secciones'] as $s)
                        <tr><td>{{ $s['titulo'] }}</td><td class="sf-num">{{ $n($s['meta']) }}</td><td class="sf-num">{{ $n($s['modificada']) }}</td><td class="sf-num">{{ $inc($s['incremento']) }}</td></tr>
                    @endforeach
                    <tr class="sf-suma"><th scope="row">Total general</th><td class="sf-num">{{ $n($d['meta']) }}</td><td class="sf-num">{{ $n($d['modificada']) }}</td><td class="sf-num">{{ $inc($d['incremento']) }}</td></tr>
                    </tbody>
                </table>
                <label class="sf-campo">Justificación
                    <textarea class="sf-entrada sf-texto" rows="8" wire:model="justificacion" maxlength="8000"></textarea>
                </label>
                <div class="sf-filtros" style="margin-top:1rem">
                    <label>Elaboró<x-filament::input.wrapper><x-filament::input type="text" wire:model="elaboroNombre" placeholder="Nombre" /></x-filament::input.wrapper></label>
                    <label>Cargo<x-filament::input.wrapper><x-filament::input type="text" wire:model="elaboroCargo" /></x-filament::input.wrapper></label>
                    <label>Autorizó<x-filament::input.wrapper><x-filament::input type="text" wire:model="autorizoNombre" placeholder="Nombre" /></x-filament::input.wrapper></label>
                    <label>Cargo<x-filament::input.wrapper><x-filament::input type="text" wire:model="autorizoCargo" /></x-filament::input.wrapper></label>
                </div>
                @if ($errors->any())<p class="sf-nota sf-mal">{{ $errors->first() }}</p>@endif
                <div style="margin-top:1rem"><x-filament::button type="submit">Guardar reporte</x-filament::button></div>
            </x-filament::section>
        </form>
    @endif
</x-filament-panels::page>
