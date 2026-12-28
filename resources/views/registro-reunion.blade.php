{{-- Registro de una reunión de balance o de análisis, para imprimir, guardar como PDF o descargar en Word. $s: la reunión; $word: sin botón de imprimir. --}}
@php($dato = fn (mixed $v): string => filled($v) ? (string) $v : '—')
<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>{{ \App\Models\Seguimiento::TIPOS[$s->tipo] ?? 'Reunión' }} · {{ $s->fecha->format('d/m/Y') }}</title>
<style>
body{font-family:"Montserrat","Noto Sans",Arial,sans-serif;font-size:10pt;color:#1c1917;margin:0}.hoja{max-width:21cm;margin:0 auto;padding:1.4cm 1.6cm}
h1{font-size:13pt;text-align:center;margin:0 0 10pt}h2{font-size:10.5pt;margin:12pt 0 4pt;text-transform:uppercase}
.inst{text-align:center;font-size:9pt;margin:0 0 4pt;color:#57534e}
table{width:100%;border-collapse:collapse;margin:0 0 4pt}th,td{border:1px solid #8a8577;padding:3pt 5pt;vertical-align:top}thead th{background:#e9e6dc;font-size:9pt}
table.datos th{background:#f4f2ed;text-align:left;width:28%;font-weight:600}
.texto{border:1px solid #8a8577;padding:4pt 6pt;min-height:1cm;white-space:pre-line;margin:0 0 4pt}
table.firmas{margin-top:1.2cm;page-break-inside:avoid}table.firmas td{border:0;width:50%;text-align:center;padding:1.3cm .6cm 6pt;vertical-align:bottom}table.firmas .linea{border-top:1px solid #1c1917;margin:0 0 4pt}
.acciones{position:fixed;top:1rem;right:1rem}.acciones button{font:inherit;padding:.5rem 1rem;border:1px solid #8a8577;background:#fff;border-radius:.4rem;cursor:pointer}
@media print{.acciones{display:none}.hoja{padding:0}@page{size:letter;margin:1.3cm}}
</style></head><body>
@unless ($word)<div class="acciones"><button type="button" onclick="window.print()">Imprimir o guardar PDF</button></div>@endunless
<div class="hoja">
    <p class="inst">{{ $institucion }} · Dirección de Servicios Educativos</p>
    <h1>{{ \App\Models\Seguimiento::TIPOS[$s->tipo] ?? 'Reunión' }}</h1>

    <h2>Datos de la reunión</h2>
    <table class="datos">
        <tr><th>Fecha</th><td>{{ $s->fecha->translatedFormat('l j \d\e F \d\e Y') }}</td><th>Coordinación de zona</th><td>{{ $dato($s->zona?->nombre) }}</td></tr>
        <tr><th>Plaza o sede</th><td>{{ $dato($s->lugar) }}</td><th>Asistentes</th><td>{{ $dato($s->asistentes) }}</td></tr>
        <tr><th>Realizó</th><td>{{ $dato($s->formador?->name) }}</td><th>Evento de la agenda</th><td>{{ $s->evento ? $s->evento->fecha_inicio->format('d/m/Y').' '.$s->evento->nombre : '—' }}</td></tr>
    </table>

    <h2>Retroalimentación</h2>
    <p><b>Fortalezas y buenas prácticas</b></p><div class="texto">{{ $s->fortalezas }}</div>
    <p><b>Dificultades observadas</b></p><div class="texto">{{ $s->dificultades }}</div>
    @if ($s->temas->isNotEmpty())
        <p><b>Temas en que se necesita formación</b></p>
        <ul>@foreach ($s->temas as $tema)<li>{{ $tema->nombre_corto ?: $tema->nombre }}</li>@endforeach</ul>
    @endif

    <h2>Acuerdos</h2>
    <div class="texto">{{ $s->acuerdos }}</div>
    <p>Fecha compromiso: <b>{{ $s->fecha_compromiso?->format('d/m/Y') ?? '—' }}</b> · Estado de los acuerdos: <b>{{ $s->estatus === 'atendido' ? 'Atendidos' : 'Pendientes' }}</b></p>
    @if (filled($s->respuesta))
        <p><b>Respuesta de la coordinación o la Dirección</b></p><div class="texto">{{ $s->respuesta }}</div>
    @endif

    @include('partials.seguimiento.participantes', ['firmas' => ['Realizó' => $s->formador?->name]])
</div>
</body></html>
