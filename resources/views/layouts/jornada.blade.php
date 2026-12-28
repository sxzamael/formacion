{{-- Página pública de inscripción a la jornada. Por omisión lleva los colores oficiales y el logotipo de Apariencia;
     si la jornada trae logo, portada o colores propios, esos mandan. Siempre en modo claro: la tarjeta es blanca. --}}
@php
    $jornada = \App\Models\Jornada::paraPagina(request()->integer('vista') ?: null);
    $oficial = \App\Models\Apariencia::colores();
    $propio = $jornada?->color && \App\Models\Apariencia::esColor($jornada->color);
    $acento = $propio ? $jornada->color : $oficial['boton'];
    $textoAcento = $propio ? $jornada->textoSobreColor() : $oficial['boton_texto'];
    $fondo = $jornada?->color_fondo && \App\Models\Apariencia::esColor($jornada->color_fondo)
        ? $jornada->color_fondo
        : "linear-gradient(180deg, {$oficial['menu']} 0 16rem, {$oficial['fondo']} 16rem)";
    $identidad = \App\Models\Apariencia::identidad();
    $logo = $jornada?->logo ? $jornada->urlArchivo($jornada->logo) : $identidad['logo'];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['soloClaro' => true])
    </head>
    <body class="min-h-screen bg-white text-zinc-900 antialiased" style="background: {{ $fondo }};">
        <div class="flex min-h-svh flex-col items-center justify-center gap-6 p-6 md:p-10">
            <div class="w-full max-w-lg overflow-hidden rounded-2xl bg-white text-zinc-900 shadow-xl" style="--color-accent: {{ $acento }}; --color-accent-content: {{ $acento }}; --color-accent-foreground: {{ $textoAcento }};">
                @if ($jornada?->imagen)
                    <img src="{{ $jornada->urlArchivo($jornada->imagen) }}" alt="" class="sf-jornada-portada block h-auto max-h-56 w-full object-cover">
                @else
                    <div class="h-2 w-full" style="background: {{ $acento }};"></div>
                @endif
                <div class="flex flex-col gap-2 p-6 md:p-8">
                    <div class="flex flex-col items-center gap-2 font-medium">
                        <img src="{{ $logo }}" alt="{{ $jornada?->logo ? 'Logo de la jornada' : $identidad['institucion'] }}" class="sf-jornada-logo mb-2 max-h-20 w-auto max-w-full">
                        <span class="sr-only">{{ config('app.name', 'Laravel') }}</span>
                    </div>
                    <div class="flex flex-col gap-6">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
