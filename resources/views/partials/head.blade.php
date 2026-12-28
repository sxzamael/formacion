<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

{{-- Ícono configurable en Administración → Apariencia --}}
@php($icono = \App\Models\Apariencia::identidad()['icono'])
<link rel="icon" href="{{ $icono }}">
<link rel="apple-touch-icon" href="{{ $icono }}">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
@if ($soloClaro ?? false)
    {{-- Página con fondo y colores propios: siempre en modo claro, aunque el equipo use el oscuro --}}
    <meta name="color-scheme" content="light">
    <script>window.Flux = { applyAppearance () { document.documentElement.classList.remove('dark') } }</script>
@else
    @fluxAppearance
@endif
