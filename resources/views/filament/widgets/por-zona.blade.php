<x-filament-widgets::widget>
    <x-filament::section heading="Avance por coordinación de zona">
        @unless ($distribuidas)
            <p class="sf-nota">Aún no se reparten las metas del PAEF entre las zonas. Hazlo en Programa anual → Metas por zona.</p>
        @endunless
        <div class="sf-scroll">
            <table class="sf-tabla">
                <thead><tr><th>Zona</th><th class="sf-num">Participaciones</th><th class="sf-num">Meta</th><th class="sf-num" title="Cruces de tema y renglón del PAEF con meta que ya la alcanzaron">Casillas cumplidas</th><th class="sf-num">Sin formación</th></tr></thead>
                <tbody>
                @foreach ($zonas as $z)
                    <tr>
                        <td>{{ $z['zona']->nombre }}</td>
                        <td class="sf-num">{{ number_format($z['ind']['real']) }}</td>
                        <td class="sf-num">{{ number_format($z['ind']['meta']) }}</td>
                        <td class="sf-num">{{ $z['ind']['cumplidas'] }} de {{ $z['ind']['metas_celda'] }}</td>
                        <td class="sf-num">{{ $z['ind']['sin_formacion'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
