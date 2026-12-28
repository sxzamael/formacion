{{-- Guía de observación para la visita al círculo de estudio, con el formato oficial. $s: la visita (o null para imprimirla en blanco); $word: para descargar en Word. --}}
@php($o = $s?->observacion ?? [])
@php($word ??= false)
@php($institucion ??= \App\Models\Apariencia::identidad()['institucion'])
@php($dato = fn (mixed $v): string => filled($v) ? (string) $v : '')
<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>Guía de observación{{ $s ? ' · '.$s->figura?->nombre_completo : '' }}</title>
<style>
body{font-family:"Montserrat","Noto Sans",Arial,sans-serif;font-size:10pt;color:#1c1917;margin:0}.hoja{max-width:21cm;margin:0 auto;padding:1.4cm 1.6cm}
h1{font-size:13pt;text-align:center;margin:0 0 10pt}h2{font-size:10.5pt;margin:12pt 0 4pt;text-transform:uppercase}
.datos p{margin:3pt 0}.datos span{display:inline-block;min-width:4cm;border-bottom:1px solid #8a8577;padding:0 4pt}
table{width:100%;border-collapse:collapse;margin:0 0 4pt}th,td{border:1px solid #8a8577;padding:3pt 5pt;vertical-align:top}thead th{background:#e9e6dc;font-size:9pt}
td.marca{width:1.1cm;text-align:center;font-weight:bold}td.obs{width:5cm}tr.sub td{background:#f4f2ed;font-weight:bold}
.inst{text-align:center;font-size:9pt;margin:0 0 4pt;color:#57534e}.texto{border:1px solid #8a8577;padding:4pt 6pt;min-height:1cm;white-space:pre-line;margin:0 0 4pt}
table.firmas{margin-top:1.2cm;page-break-inside:avoid}table.firmas td{border:0;width:50%;text-align:center;padding:1.3cm .6cm 6pt;vertical-align:bottom}table.firmas .linea{border-top:1px solid #1c1917;margin:0 0 4pt}
.acciones{position:fixed;top:1rem;right:1rem}.acciones button{font:inherit;padding:.5rem 1rem;border:1px solid #8a8577;background:#fff;border-radius:.4rem;cursor:pointer}
@media print{.acciones{display:none}.hoja{padding:0}@page{size:letter;margin:1.3cm}}
</style></head><body>
@unless ($word)<div class="acciones"><button type="button" onclick="window.print()">Imprimir o guardar PDF</button></div>@endunless
<div class="hoja">
    <p class="inst">{{ $institucion }}</p>
    <h1>Guía de observación para la visita al círculo de estudio</h1>
    <h2>Datos de identificación</h2>
    <div class="datos">
        <p>Fecha de la visita <span>{{ $s?->fecha?->format('d/m/Y') }}</span> Entidad, municipio <span>{{ $estado }}{{ $s?->municipio ? ', '.$s->municipio : '' }}</span></p>
        <p>Nombre de la persona asesora <span style="min-width:11cm">{{ $s?->figura?->nombre_completo }}</span></p>
        <p>Círculo de estudio <span>{{ $dato($s?->lugar) }}</span> Horario y días de la sesión <span>{{ $dato($s?->horario) }}</span></p>
        <p>Total de personas educandas presentes al momento de la visita <span>{{ $dato($s?->educandos) }}</span></p>
        <p>Total de personas educandas en alfabetización <span style="min-width:2cm">{{ $dato($s?->educandos_alfabetizacion) }}</span> nivel primaria <span style="min-width:2cm">{{ $dato($s?->educandos_primaria) }}</span> nivel secundaria <span style="min-width:2cm">{{ $dato($s?->educandos_secundaria) }}</span></p>
    </div>

    @foreach (['Espacio de la sesión y materiales' => ['Espacio de la sesión y materiales'], 'Actividades de la sesión' => ['Actividades de la sesión', 'Asesoría individual', 'Actividades colaborativas']] as $titulo => $apartados)
        <h2>{{ $titulo }}</h2>
        <table>
            <thead><tr><th>Concepto</th><th>Sí</th><th>No</th><th>Observación</th></tr></thead>
            <tbody>
            @foreach ($apartados as $apartado)
                @if ($apartado !== $titulo)<tr class="sub"><td colspan="4">{{ $apartado }}</td></tr>@endif
                @foreach (\App\Models\Seguimiento::GUIA[$apartado] as $clave => $texto)
                    @php($valor = $o['items'][$clave] ?? null)
                    <tr><td>{{ $texto }}</td><td class="marca">{{ $valor === 'si' ? 'X' : '' }}</td><td class="marca">{{ $valor === 'no' ? 'X' : '' }}</td><td class="obs">{{ $o['notas'][$clave] ?? '' }}</td></tr>
                @endforeach
            @endforeach
            </tbody>
        </table>
    @endforeach

    <h2>Valoración de la persona asesora (ejercicio de coevaluación con la persona asesora)</h2>
    <table>
        <thead><tr><th>Aspecto</th><th></th><th>Criterios</th><th>Recomendaciones</th></tr></thead>
        <tbody>
        @foreach (\App\Models\Seguimiento::VALORACION as $clave => [$aspecto, $criterios])
            @foreach ($criterios as $nivel => $criterio)
                <tr>
                    @if ($loop->first)<td rowspan="3"><b>{{ $aspecto }}</b></td>@endif
                    <td class="marca">{{ (int) ($o['valoracion'][$clave] ?? 0) === $nivel ? 'X' : '' }}</td><td>{{ $criterio }}</td>
                    @if ($loop->first)<td rowspan="3" class="obs">{{ $o['recomendaciones'][$clave] ?? '' }}</td>@endif
                </tr>
            @endforeach
        @endforeach
        </tbody>
    </table>

    <h2>Necesidades de formación identificadas</h2>
    @php($necesidades = $s?->necesidades ?: array_fill(0, 4, []))
    @php($temas = \App\Models\TemaPaef::whereIn('id', collect($necesidades)->pluck('tema_paef_id')->filter())->get()->keyBy('id'))
    <table>
        <thead><tr><th>Taller/Tema</th><th>Descripción</th><th>Justificación</th></tr></thead>
        <tbody>
        @foreach ($necesidades as $n)
            <tr style="height:1.1cm"><td>{{ $temas->get($n['tema_paef_id'] ?? 0)?->nombre }}</td><td>{{ $n['descripcion'] ?? '' }}</td><td>{{ $n['justificacion'] ?? '' }}</td></tr>
        @endforeach
        </tbody>
    </table>

    @if ($s && (filled($s->fortalezas) || filled($s->dificultades) || filled($s->acuerdos)))
        <h2>Retroalimentación y acuerdos</h2>
        @foreach (['fortalezas' => 'Fortalezas y buenas prácticas', 'dificultades' => 'Dificultades observadas', 'acuerdos' => 'Acuerdos y acciones'] as $campo => $titulo)
            @if (filled($s->{$campo}))<p><b>{{ $titulo }}</b></p><div class="texto">{{ $s->{$campo} }}</div>@endif
        @endforeach
        @if ($s->fecha_compromiso)<p>Fecha compromiso: <b>{{ $s->fecha_compromiso->format('d/m/Y') }}</b></p>@endif
    @endif

    @include('partials.seguimiento.participantes', ['firmas' => ['Persona Asesora' => $s?->figura?->nombre_completo, 'Persona formadora/Técnica Docente' => $s?->formador?->name]])
</div>
</body></html>
