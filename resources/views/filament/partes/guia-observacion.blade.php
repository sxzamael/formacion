{{-- Guía de observación capturada en una visita: $s es App\Models\Seguimiento --}}
@php($o = $s->observacion ?? [])
<div class="sf-ayuda">
    @if ($s->esObservacionAnterior())
        <p class="sf-nota">Visita capturada con el formulario anterior.</p>
        <table class="sf-tabla">
            <tbody>
            @foreach (\App\Models\Seguimiento::OBSERVACION_ANTERIOR as $clave => $aspecto)
                @if (isset($o[$clave]))<tr><td>{{ $aspecto }}</td><td>{{ ['si' => 'Adecuado', 'parcial' => 'Por mejorar', 'no' => 'No se observa'][$o[$clave]] ?? $o[$clave] }}</td></tr>@endif
            @endforeach
            </tbody>
        </table>
    @else
        @foreach (\App\Models\Seguimiento::GUIA as $apartado => $conceptos)
            <h3>{{ $apartado }}</h3>
            <table class="sf-tabla">
                <thead><tr><th>Concepto</th><th>Sí / No</th><th>Observación</th></tr></thead>
                <tbody>
                @foreach ($conceptos as $clave => $texto)
                    @php($valor = $o['items'][$clave] ?? null)
                    <tr>
                        <td>{{ $texto }}</td>
                        <td class="{{ $valor === 'no' ? 'sf-mal' : '' }}">{{ ['si' => 'Sí', 'no' => 'No'][$valor] ?? '—' }}</td>
                        <td>{{ $o['notas'][$clave] ?? '' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endforeach
        <h3>Valoración de la persona asesora</h3>
        <table class="sf-tabla">
            <thead><tr><th>Aspecto</th><th>Criterio</th><th>Recomendaciones</th></tr></thead>
            <tbody>
            @foreach (\App\Models\Seguimiento::VALORACION as $clave => [$aspecto, $criterios])
                @php($nivel = (int) ($o['valoracion'][$clave] ?? 0))
                <tr><td>{{ $aspecto }}</td><td>{{ $criterios[$nivel] ?? 'Sin valorar' }}</td><td>{{ $o['recomendaciones'][$clave] ?? '' }}</td></tr>
            @endforeach
            </tbody>
        </table>
    @endif
    @if ($s->necesidades)
        <h3>Necesidades de formación identificadas</h3>
        @php($temas = \App\Models\TemaPaef::whereIn('id', collect($s->necesidades)->pluck('tema_paef_id'))->get()->keyBy('id'))
        <table class="sf-tabla">
            <thead><tr><th>Taller o tema</th><th>Descripción</th><th>Justificación</th></tr></thead>
            <tbody>
            @foreach ($s->necesidades as $n)
                <tr><td>{{ $temas->get($n['tema_paef_id'] ?? 0)?->etiqueta ?? '—' }}</td><td>{{ $n['descripcion'] ?? '' }}</td><td>{{ $n['justificacion'] ?? '' }}</td></tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
