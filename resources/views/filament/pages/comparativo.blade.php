<x-filament-panels::page>
    @if (! $paef)
        <x-filament::section heading="Falta cargar el PAEF"><p class="sf-nota">La Dirección de Servicios Educativos debe importar el Anexo 1 para ver metas.</p></x-filament::section>
    @else
        <x-filament::section compact>
            <div class="sf-barra">
                @include('filament.partes.filtros')
                <div class="sf-filtros">
                    <label>Apartado
                        <x-filament::input.wrapper><x-filament::input.select wire:model.live="apartado">
                            <option value="">Todos</option>
                            @foreach ($apartados as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                        </x-filament::input.select></x-filament::input.wrapper>
                    </label>
                    <label>Contar por zona
                        <x-filament::input.wrapper><x-filament::input.select wire:model.live="criterio">
                            <option value="organiza">Que organizó el evento</option><option value="figura">De la figura formada</option>
                        </x-filament::input.select></x-filament::input.wrapper>
                    </label>
                    <label class="sf-check"><x-filament::input.checkbox wire:model.live="soloFaltantes" /> Solo temas con faltantes</label>
                </div>
            </div>
        </x-filament::section>
        @if ($sinDistribuir)
            <x-filament::section compact><p class="sf-nota">Las metas aún no se reparten entre las coordinaciones de zona; por eso aquí aparecen en cero.</p></x-filament::section>
        @endif
        <x-filament::section :heading="$zonaNombre.' · PAEF '.$paef->ejercicio" description="Cada celda muestra lo realizado y la meta. Cuentan los eventos cerrados en el RAF con participante aprobado.">
            <div class="sf-scroll">
                <table class="sf-tabla sf-matriz">
                    <thead><tr><th>Tema</th>
                        @foreach ($datos['figuras'] as $f)<th class="sf-num">{{ $f->nombre }}</th>@endforeach
                        <th class="sf-num">Total</th></tr></thead>
                    @foreach ($datos['temas']->groupBy('apartado') as $ap => $temas)
                        <tbody>
                            <tr class="sf-grupo"><th colspan="{{ $datos['figuras']->count() + 2 }}">{{ $apartados[$ap] }}</th></tr>
                            @foreach ($temas as $t)
                                @php($fila = collect($datos['celdas'][$t->id]))
                                <tr>
                                    <th scope="row"><span class="sf-cod">{{ $t->codigo }}</span> {{ $t->nombre_corto }}</th>
                                    @foreach ($datos['figuras'] as $f)
                                        @include('filament.partes.celda', ['c' => $fila[$f->id]])
                                    @endforeach
                                    @include('filament.partes.celda', ['c' => ['meta' => $fila->sum('meta'), 'real' => $fila->sum('real'), 'falta' => $fila->sum('falta')], 'total' => true])
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                </table>
            </div>
            <p class="sf-nota">En la columna Total, «faltan» suma los faltantes de cada rol: el excedente de un rol no cubre a otro.</p>
        </x-filament::section>
    @endif
</x-filament-panels::page>
