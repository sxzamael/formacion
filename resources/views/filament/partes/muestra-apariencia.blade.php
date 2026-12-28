@php
    use App\Models\Apariencia;
    $estados = ['ok' => 'Cumplido', 'alerta' => 'En riesgo', 'mal' => 'Con rezago'];
    $secundario = $c['alto_contraste'] ? '#44403c' : '#78716c';
    $c += ['tarjeta' => Apariencia::TARJETA];
@endphp
<div class="sf-muestra-ap" style="background:{{ $c['fondo'] }};color:{{ $c['texto'] }}">
    <div class="sf-muestra-menu" style="background:{{ $c['menu'] }};color:{{ $c['menu_texto'] }}">
        <span style="color:{{ $c['acento'] }}">OPERACIÓN</span>
        <span class="sf-muestra-activo" style="box-shadow:inset 3px 0 0 {{ $c['acento'] }};background:color-mix(in oklab,{{ $c['acento'] }} 24%,transparent)">Tablero</span>
        <span style="opacity:.85">Agenda</span>
    </div>
    <div class="sf-muestra-cuerpo">
        <strong style="color:{{ $c['encabezado'] }}">Avance del trimestre</strong>
        <span style="color:{{ $secundario }}">Texto secundario de ejemplo</span>
        <a style="color:{{ $c['primario'] }};text-decoration:underline">Ver detalle</a>
        <span class="sf-muestra-boton" style="background:{{ $c['boton'] }};color:{{ $c['boton_texto'] }}">Guardar</span>
        <span>
            @foreach ($estados as $estado => $nombre)
                <span class="sf-muestra-estado" style="background:{{ Apariencia::ESTADOS[$estado][$c['daltonismo'] ? 1 : 0] }}">{{ $nombre }}</span>
            @endforeach
        </span>
    </div>
</div>
<ul class="sf-muestra-contrastes">
    @foreach (Apariencia::CONTRASTES as [$fondo, $encima, $minimo, $campo, $que])
        @php($r = Apariencia::contraste($c[$fondo], $c[$encima]))
        <li><span>{{ $que }}</span><strong class="{{ $r >= $minimo ? 'sf-bien' : 'sf-mal' }}">{{ number_format($r, 1) }} : 1 {{ $r >= $minimo ? '✓' : '✗ mín. '.$minimo }}</strong></li>
    @endforeach
</ul>
<p class="sf-nota">Contraste recomendado para texto: 4.5 a 1 o más; 7 a 1 se lee aún mejor.</p>
