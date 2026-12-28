{{-- Formato para modificar metas / reporte de avances. Se usa para imprimir y, con $word, para descargar en Word. --}}
@php($n = fn (int $v): string => number_format($v))
@php($pct = fn (?float $v): string => $v === null ? '—' : number_format($v, 0).'%')
@php($inc = fn (?float $v): string => $v === null ? '—' : number_format($v, 1).' %')
@php($word = $word ?? false)
@php($mesNombre = $meses[$r->mes] ?? '')
<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>Reporte de avances PAEF {{ $paef->ejercicio }} · {{ $mesNombre }}</title>
<style>
body{font-family:"Montserrat","Noto Sans",Arial,sans-serif;font-size:10.5pt;color:#1c1917;margin:0}
.hoja{max-width:21cm;margin:0 auto;padding:1.6cm 1.8cm}
h1{font-size:13pt;text-align:center;margin:0 0 4pt}h2{font-size:11pt;margin:16pt 0 6pt}
.encabezado{text-align:center;font-weight:bold;margin:0 0 2pt}.datos{display:flex;justify-content:space-between;font-weight:bold;margin:10pt 0}
table{width:100%;border-collapse:collapse;margin:0 0 6pt}th,td{border:1px solid #8a8577;padding:3pt 5pt;vertical-align:top}
thead th{background:#e9e6dc;font-size:9pt}td.n,th.n{text-align:right;white-space:nowrap}tr.total td{font-weight:bold;background:#f4f2ed}
.texto{white-space:pre-line;text-align:justify;line-height:1.45}
.firmas{display:flex;justify-content:space-around;gap:2cm;margin-top:1.2cm;text-align:center}.firmas div{flex:1}.firmas i{display:block;border-top:1px solid #1c1917;margin:1.6cm 0 4pt}.firmas b{display:block}
.acciones{position:fixed;top:1rem;right:1rem}.acciones button{font:inherit;padding:.5rem 1rem;border:1px solid #8a8577;background:#fff;border-radius:.4rem;cursor:pointer}
@media print{.acciones{display:none}.hoja{padding:0}@page{size:letter;margin:1.5cm}}
</style></head><body>
@unless ($word)<div class="acciones"><button type="button" onclick="window.print()">Imprimir o guardar PDF</button></div>@endunless
<div class="hoja">
    <h1>FORMATO PARA MODIFICAR METAS</h1>
    <p class="encabezado">PROGRAMA ANUAL ESTATAL DE FORMACIÓN {{ $paef->ejercicio }}</p>
    @if ($word)
        <p><b>ENTIDAD:</b> {{ $estado }} &nbsp;&nbsp;&nbsp; <b>FECHA:</b> {{ mb_strtoupper($r->fecha->translatedFormat('j \d\e F \d\e Y')) }}</p>
    @else
        <div class="datos"><span>ENTIDAD: {{ $estado }}</span><span>FECHA: {{ mb_strtoupper($r->fecha->translatedFormat('j \d\e F \d\e Y')) }}</span></div>
    @endif

    @foreach ($d['secciones'] as $s)
        <h2>{{ mb_strtoupper($s['titulo']) }}</h2>
        <table>
            <thead><tr>
                <th>{{ $s['clave'] === 'acompanamiento' ? 'Acciones de acompañamiento' : 'Formación' }}</th><th class="n">Meta anual</th>
                @if ($r->por_mes)@foreach (range(1, $r->mes) as $m)<th class="n">{{ mb_substr($meses[$m], 0, 3) }}</th>@endforeach @endif
                <th class="n">Logro al mes de {{ $mesNombre }}</th><th class="n">% Logro</th><th class="n">Meta modificada</th>
            </tr></thead>
            <tbody>
            @foreach ($s['filas'] as $f)
                <tr><td>{{ $f['nombre'] }}</td><td class="n">{{ $n($f['meta']) }}</td>
                    @if ($r->por_mes)@foreach (range(1, $r->mes) as $m)<td class="n">{{ $n($f['meses'][$m] ?? 0) }}</td>@endforeach @endif
                    <td class="n">{{ $n($f['logro']) }}</td><td class="n">{{ $pct($f['pct']) }}</td><td class="n">{{ $n($f['modificada']) }}</td></tr>
            @endforeach
            <tr class="total"><td>Total</td><td class="n">{{ $n($s['meta']) }}</td>@if ($r->por_mes)<td colspan="{{ $r->mes }}"></td>@endif<td class="n">{{ $n($s['logro']) }}</td><td></td><td class="n">{{ $n($s['modificada']) }}</td></tr>
            </tbody>
        </table>
    @endforeach

    <h2>JUSTIFICACIÓN DE LA MODIFICACIÓN DE METAS</h2>
    <table>
        <thead><tr><th>Concepto</th><th class="n">Meta original</th><th class="n">Meta modificada</th><th class="n">Incremento</th></tr></thead>
        <tbody>
        @foreach ($d['secciones'] as $s)
            <tr><td>{{ $s['titulo'] }}</td><td class="n">{{ $n($s['meta']) }}</td><td class="n">{{ $n($s['modificada']) }}</td><td class="n">{{ $inc($s['incremento']) }}</td></tr>
        @endforeach
        <tr class="total"><td>Total general</td><td class="n">{{ $n($d['meta']) }}</td><td class="n">{{ $n($d['modificada']) }}</td><td class="n">{{ $inc($d['incremento']) }}</td></tr>
        </tbody>
    </table>
    @if (filled($r->justificacion))<div class="texto">{{ $r->justificacion }}</div>@endif

    @if ($word)
        <table style="margin-top:2cm;border:0"><tr>
            <td style="border:0;text-align:center;width:50%">ELABORÓ<br><br><br>______________________________<br><b>{{ $r->elaboro_nombre }}</b><br>{{ $r->elaboro_cargo }}</td>
            <td style="border:0;text-align:center;width:50%">AUTORIZÓ<br><br><br>______________________________<br><b>{{ $r->autorizo_nombre }}</b><br>{{ $r->autorizo_cargo }}</td>
        </tr></table>
    @else
        <div class="firmas">
            <div>ELABORÓ<i></i><b>{{ $r->elaboro_nombre }}</b>{{ $r->elaboro_cargo }}</div>
            <div>AUTORIZÓ<i></i><b>{{ $r->autorizo_nombre }}</b>{{ $r->autorizo_cargo }}</div>
        </div>
    @endif
</div>
</body></html>
