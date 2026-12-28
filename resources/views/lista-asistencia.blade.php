<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>Lista de asistencia</title><style>
@page{size:letter landscape;margin:12mm}body{font:11pt/1.35 "Noto Sans","Segoe UI",Arial,sans-serif;color:#111;margin:0 auto;max-width:250mm;padding:8mm}
h1{font-size:15pt;margin:0}p{margin:.15em 0}table{width:100%;border-collapse:collapse;margin-top:5mm}th,td{border:1px solid #777;padding:2mm;text-align:left;font-size:10pt}td{height:8mm}thead{display:table-header-group}tr{break-inside:avoid}th{background:#eee}
.firma{margin-top:18mm;display:flex;gap:20mm}.firma div{flex:1;border-top:1px solid #111;text-align:center;padding-top:2mm}button{font:inherit;padding:.4em 1em;margin-bottom:1em}@media print{button{display:none}body{padding:0}}
</style></head><body><button type="button" onclick="print()">Imprimir</button>
<h1>Lista de asistencia</h1><p>{{ \App\Models\Apariencia::identidad()['institucion'] }} · Dirección de Servicios Educativos</p>
<p><strong>{{ $evento->nombre }}</strong></p>
<p>{{ $evento->zona?->nombre }} · {{ $evento->fecha_inicio->format('d/m/Y') }}@if (! $evento->fecha_fin->isSameDay($evento->fecha_inicio)) al {{ $evento->fecha_fin->format('d/m/Y') }}@endif · {{ $evento->duracion ? $evento->duracion.' horas · ' : '' }}{{ $evento->modalidad }}{{ $evento->sede ? ' · '.$evento->sede : '' }}</p>
<table><thead><tr><th>No.</th><th>Nombre</th><th>RFC</th><th>Rol</th><th style="width:55mm">Firma</th></tr></thead><tbody>
@foreach ($evento->figuras->sortBy('nombre_completo')->values() as $i => $f)<tr><td>{{ $i + 1 }}</td><td>{{ $f->nombre_completo }}</td><td>{{ $f->rfc }}</td><td>{{ $f->rolOperativo?->nombre }}</td><td></td></tr>@endforeach
@for ($i = $evento->figuras->count(); $i < max($evento->figuras->count() + 3, 12); $i++)<tr><td>{{ $i + 1 }}</td><td></td><td></td><td></td><td></td></tr>@endfor
</tbody></table><div class="firma"><div>{{ $evento->formador?->name ?? 'Persona formadora' }}<br>Persona formadora</div><div>Coordinación de zona</div></div></body></html>
