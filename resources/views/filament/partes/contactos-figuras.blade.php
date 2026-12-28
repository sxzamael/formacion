{{-- Contactos de las figuras seleccionadas: $figuras es una colección de App\Models\Figura --}}
@php
    $correos = $figuras->filter(fn ($f) => \App\Services\CorreoFiguras::tieneCorreo($f))->pluck('email')->unique()->implode('; ');
    $telefonos = $figuras->pluck('telefono')->filter()->unique()->implode(', ');
@endphp
<div class="sf-ayuda" x-data="{ copiado: null, copiar(texto, cual) { navigator.clipboard.writeText(texto); this.copiado = cual; setTimeout(() => this.copiado = null, 2000) } }">
    <p>
        <x-filament::button size="sm" color="gray" icon="heroicon-o-clipboard" x-on:click="copiar(@js($correos), 'correos')" :disabled="$correos === ''">
            <span x-text="copiado === 'correos' ? 'Copiados' : 'Copiar correos'">Copiar correos</span>
        </x-filament::button>
        <x-filament::button size="sm" color="gray" icon="heroicon-o-clipboard" x-on:click="copiar(@js($telefonos), 'telefonos')" :disabled="$telefonos === ''">
            <span x-text="copiado === 'telefonos' ? 'Copiados' : 'Copiar teléfonos'">Copiar teléfonos</span>
        </x-filament::button>
    </p>
    <p>Los correos se copian separados por «;» para pegarlos en Para o CCO de tu correo. Usa CCO para no mostrar los correos de unas a otras.</p>
    <table class="sf-tabla">
        <thead><tr><th>Figura</th><th>Zona</th><th>Teléfono</th><th>Correo</th></tr></thead>
        <tbody>
            @foreach ($figuras as $f)
                <tr @class(['sf-baja' => ! $f->activa])>
                    <td>{{ $f->nombre_completo }}@unless ($f->activa) <span class="sf-etiqueta-baja">Inactiva</span>@endunless</td>
                    <td>{{ $f->zona?->nombre ?? '—' }}</td>
                    <td>@if ($f->telefono)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $f->telefono) }}">{{ $f->telefono }}</a>@else — @endif</td>
                    <td>@if ($f->email)<a href="mailto:{{ $f->email }}">{{ $f->email }}</a>@else — @endif</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
