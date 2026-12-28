<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Balance de {{ $meses[$mes] }} {{ $paef->ejercicio }}</title>
<style>
:root{--g:{{ \App\Models\Apariencia::colores()['primario'] }};--a:{{ \App\Models\Apariencia::colores()['acento'] }};--t:#292524;--s:#6b665e;--l:#e7e3da}
*{box-sizing:border-box}html{scroll-snap-type:y mandatory;scroll-behavior:smooth}body{margin:0;font-family:"Noto Sans","Segoe UI",system-ui,sans-serif;color:var(--t);background:#fff}
section{min-height:100vh;scroll-snap-align:start;padding:4vh 4vw 5rem;display:flex;flex-direction:column;border-bottom:1px solid var(--l)}
h1{font-size:clamp(2rem,5vw,4rem);line-height:1.1;margin:0;font-weight:700;text-wrap:balance}h2{font-size:clamp(1.4rem,2.6vw,2.2rem);margin:0 0 .3em;color:var(--g);text-wrap:balance}
.sub{color:var(--s);font-size:clamp(.95rem,1.4vw,1.2rem);margin:0 0 2.5vh;max-width:70ch}
.portada{background:var(--g);color:#fff;justify-content:center}.portada p{font-size:clamp(1.1rem,2vw,1.6rem);margin:1rem 0 0;color:var(--a)}
table{width:100%;border-collapse:collapse;font-size:clamp(.85rem,1.4vw,1.35rem);font-variant-numeric:tabular-nums}th,td{padding:.42em .6em;border-bottom:1px solid var(--l);text-align:left}
table.densa{font-size:clamp(.75rem,1.15vw,1.05rem)}table.densa td{padding-block:.32em}thead th{font-size:.8em;color:var(--s);vertical-align:bottom}.sf-num{text-align:right}td.sf-num{white-space:nowrap}.sf-de{color:var(--s)}small{display:none}.sf-cod{color:var(--s);font-size:.85em}.sf-grupo{display:none}
.sf-ok{color:#047857}.sf-cerca{background:#fff6df}.sf-falta{background:#fde8e8}.sf-falta strong{color:#b91c1c}.sf-suma th,.sf-suma td{border-top:2px solid var(--t);font-weight:600}
.cifras{display:grid;grid-template-columns:repeat(auto-fit,minmax(17rem,1fr));gap:3vh 4vw;margin-block:2vh 5vh}.cifras b{display:block;white-space:nowrap;font-size:clamp(2.2rem,4.4vw,3.8rem);line-height:1.1;font-weight:700}.cifras span{color:var(--s);font-size:clamp(.95rem,1.3vw,1.15rem)}
ol.guia{margin:0;padding:0;list-style:none;font-size:clamp(1rem,1.5vw,1.35rem)}ol.guia li{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:1rem 2rem;padding:1.2vh 0;border-bottom:1px solid var(--l)}ol.guia li p{margin:.2em 0 0;color:var(--s);font-size:.82em}
ol.guia .n{text-align:right;white-space:nowrap}ol.guia .n strong{font-size:1.25em}.dos{display:grid;grid-template-columns:repeat(auto-fit,minmax(20rem,1fr));gap:4vw}ul{padding-left:1.1em;font-size:clamp(1rem,1.4vw,1.25rem);line-height:1.5}
.mal{color:#b91c1c;font-weight:600}.nav{position:fixed;right:1.2rem;bottom:1.2rem;display:flex;gap:.4rem;opacity:.85}.nav button{font:inherit;font-size:.9rem;padding:.5rem .8rem;border:1px solid var(--l);background:#fff;border-radius:.4rem;cursor:pointer}
@media print{@page{size:landscape;margin:0}html{scroll-snap-type:none}section{min-height:auto;height:100vh;break-after:page;border:0;overflow:hidden}.nav{display:none}*{print-color-adjust:exact;-webkit-print-color-adjust:exact}}
@media(max-width:700px){.tabla{overflow-x:auto}ol.guia li{grid-template-columns:1fr}ol.guia .n{text-align:left}}
</style></head><body>
@php($pct = fn ($v) => $v === null ? '—' : rtrim(rtrim(number_format($v, 1), '0'), '.').' %')
<section class="portada"><h1>Reunión de balance de {{ $siguiente->translatedFormat('F \d\e Y') }}</h1><p>Resultados de {{ $meses[$mes] }} y programación del mes</p><p>{{ \App\Models\Apariencia::identidad()['institucion'] }}<br>Dirección de Servicios Educativos</p></section>
<section><h2>Panorama del estado</h2><p class="sub">Acumulado de enero a {{ $meses[$mes] }} de {{ $paef->ejercicio }}, contra las metas del PAEF.</p>
    <div class="cifras">
        <div><b>{{ $ind['cumplidas'] }} de {{ $ind['metas_celda'] }}</b><span>casillas del PAEF cumplidas (tema × renglón)</span></div>
        <div><b>{{ number_format($ind['real']) }}</b><span>participaciones, de {{ number_format($ind['meta']) }} programadas</span></div>
        <div><b>{{ $pct($ind['asesoria_pct']) }}</b><span>de las PVS de asesoría tiene formación ({{ $ind['asesoria_formada'] }} de {{ $ind['asesoria_total'] }})</span></div>
        <div><b>{{ $ind['sin_formacion'] }}</b><span>figuras activas aún sin ningún curso o taller</span></div>
    </div>
</section>
@foreach (['nacional', 'estatal', 'acompanamiento'] as $ap)
    @if ($b['temas']->where('apartado', $ap)->isNotEmpty())
        <section><h2>{{ $apartados[$ap] }}: {{ $b['trimestre'] }}.º trimestre</h2><p class="sub">Logrado hasta {{ $meses[$mes] }} / meta del trimestre con el rezago acumulado. En rojo, menos de 70 % de la meta.</p>
            <div class="tabla">@include('filament.partes.balance-tabla', ['grupos' => [$ap], 'miZona' => null])</div></section>
    @endif
@endforeach
@foreach ($guias as $g)
    <section><h2>{{ $g['zona']->nombre }}: qué programar en {{ $siguiente->translatedFormat('F') }}</h2><p class="sub">Lo que falta para la meta del {{ $trimSig }}.º trimestre, descontando lo agendado.</p>
        <ol class="guia">
        @forelse ($g['filas'] as $f)
            <li><div><strong>{{ $f['tema']->codigo }} {{ $f['tema']->nombre_corto }}</strong><p>{{ $f['roles'] }}. {{ $f['candidatos']->isEmpty() ? 'Nadie del padrón queda por invitar: hay que sumar personas o repetir el tema' : $f['candidatos']->count().' figuras por invitar'.($f['prioritarios'] ? ', '.$f['prioritarios'].' con prioridad' : '') }}.</p></div>
                <div class="n"><strong>{{ $f['pendiente'] }}</strong> por formar<br><span class="sf-de">{{ $f['eventos'] }} {{ $f['eventos'] === 1 ? 'evento' : 'eventos' }}</span></div></li>
        @empty<li><div>Metas del trimestre cubiertas o ya agendadas.</div></li>@endforelse
        </ol></section>
@endforeach
@if ($formadores->isNotEmpty())
<section><h2>Actividad de formadores</h2><p class="sub">Eventos impartidos en {{ $meses[$mes] }} y en el año. La meta es al menos uno por mes.</p><div class="tabla"><table class="densa"><thead><tr><th>Zona</th><th>Formador</th><th class="sf-num">{{ ucfirst($meses[$mes]) }}</th><th class="sf-num">En el año</th></tr></thead><tbody>
    @foreach ($formadores as $f)<tr><td>{{ $f['zona'] }}</td><td>{{ $f['nombre'] }}</td><td class="sf-num {{ ($f['meses'][$mes] ?? 0) ? '' : 'mal' }}">{{ $f['meses'][$mes] ?? 0 }}</td><td class="sf-num">{{ $f['total'] }}</td></tr>@endforeach
</tbody></table></div></section>
@endif
@if ($hallazgos->isNotEmpty() || $necesidades->isNotEmpty())
<section><h2>Lo que encontramos en visitas y reuniones</h2><div class="dos" style="margin-top:3vh"><div><strong>Temas que más se necesitan</strong><ul>@foreach ($necesidades as $t => $n)<li>{{ $t }} ({{ $n }})</li>@endforeach</ul></div><div><strong>Dificultades observadas</strong><ul>@foreach ($hallazgos as $h)<li>{{ \Illuminate\Support\Str::limit($h->dificultades, 160) }} <span class="sf-de">{{ $h->zona?->nombre }}</span></li>@endforeach</ul></div></div></section>
@endif
<section><h2>Actividades de {{ $siguiente->translatedFormat('F') }}</h2>
    @if ($fechas->isEmpty())<p class="sub">Aún no se registran las fechas del mes (Programa anual → Fechas clave).</p>
    @else<div class="tabla"><table><thead><tr><th>Actividad</th><th>Fecha</th><th>Detalle</th></tr></thead><tbody>@foreach ($fechas as $f)<tr><td><strong>{{ $f->titulo }}</strong></td><td>{{ $f->rango }}</td><td>{{ $f->detalle }}</td></tr>@endforeach</tbody></table></div>@endif
</section>
<div class="nav"><button type="button" data-d="-1">Anterior</button><button type="button" data-d="1">Siguiente</button><button type="button" onclick="print()">Guardar PDF</button></div>
<script>
const s=[...document.querySelectorAll('section')],ir=d=>{const i=s.reduce((m,e,k)=>Math.abs(e.getBoundingClientRect().top)<Math.abs(s[m].getBoundingClientRect().top)?k:m,0);s[Math.max(0,Math.min(s.length-1,i+d))].scrollIntoView()};
document.querySelectorAll('[data-d]').forEach(b=>b.onclick=()=>ir(+b.dataset.d));
addEventListener('keydown',e=>{const d={ArrowRight:1,ArrowDown:1,PageDown:1,' ':1,ArrowLeft:-1,ArrowUp:-1,PageUp:-1}[e.key];if(d){e.preventDefault();ir(d)}});
</script></body></html>
