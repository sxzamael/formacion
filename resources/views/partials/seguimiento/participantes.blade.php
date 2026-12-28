{{-- Quiénes más estuvieron presentes y el espacio para que firme cada quien. $s: la visita o reunión; $firmas: [rol => nombre] de quienes firman siempre. --}}
@php($participantes = $s?->participantesListos() ?? [])
@if ($participantes !== [])
    <h2>Personas que participaron</h2>
    <table>
        <thead><tr><th style="width:40%">Nombre</th><th>Participó como</th><th>Cargo o adscripción</th></tr></thead>
        <tbody>
        @foreach ($participantes as $p)
            <tr><td>{{ $p['nombre'] }}</td><td>{{ $p['tipo'] }}</td><td>{{ $p['cargo'] }}</td></tr>
        @endforeach
        </tbody>
    </table>
@endif

@php($todas = collect($firmas)->map(fn (?string $nombre, string $rol) => ['rol' => $rol, 'nombre' => (string) $nombre])->values()
    ->merge(collect($participantes)->map(fn (array $p) => ['rol' => $p['cargo'] !== '' ? $p['tipo'].' · '.$p['cargo'] : $p['tipo'], 'nombre' => $p['nombre']])))
<table class="firmas">
    @foreach ($todas->chunk(2) as $par)
        <tr>
            @foreach ($par as $f)
                <td><div class="linea"></div>{{ $f['rol'] }}<br><b>{{ $f['nombre'] }}</b></td>
            @endforeach
            @if ($par->count() === 1)<td></td>@endif
        </tr>
    @endforeach
</table>
