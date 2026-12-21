@php($auto = $e->catalogo && ! $e->catalogo->requiere_formador)
<dl class="sf-ficha">
    @foreach ([
        'Registrar en' => 'OTRA FORMACIÓN',
        'RFC del formador' => $e->formador?->figura?->rfc ?? ($auto ? 'Sin datos de persona formadora' : 'Falta: vincula la cuenta de quien imparte con su figura'),
        'Etapa' => $e->etapa, 'Dirigido a' => 'No aplica', 'Subproyecto' => 'Programa Regular',
        'Nombre del evento' => $e->nombre, 'Tipo de evento' => $e->tipo_evento, 'Alcance' => $e->coordinacion_zona_id ? 'Coordinación de zona' : 'Estatal',
        'Coordinación de zona' => $e->coordinacion_zona_id ? $e->zona?->nombre : 'TODAS',
        'Fecha de inicio' => $e->fecha_inicio->format('d/m/Y'), 'Fecha de término' => $e->fecha_fin->format('d/m/Y'),
        'No. de participantes' => $e->etapa === 'Inducción' ? $e->figuras->where('pivot.asistio', true)->count() : 'Dejar en blanco; el RAF lo calcula',
        'Duración (horas)' => $e->duracion ?? 'Falta capturar', 'No. de sesiones' => $e->sesiones ?? 'Falta capturar',
        'Lugar' => $e->lugar ?? 'Falta capturar', 'Sede' => $e->sede ?: 'No aplica', 'Temática' => $e->tematica ?? 'Falta capturar', 'Modalidad' => $e->modalidad,
        'Registrado en STPS' => 'No', 'Situación' => 'Programado; ciérralo al terminar para que cuente',
    ] as $k => $v)<dt>{{ $k }}</dt><dd>{{ $v }}</dd>@endforeach
</dl>
@php($asis = $e->figuras->where('pivot.asistio', true))
<div style="margin-top:1rem"><p class="sf-nota">RFC de participantes con asistencia ({{ $asis->count() }})</p>
<textarea readonly rows="5" aria-label="RFC de participantes" class="sf-entrada" style="width:100%;text-align:start" onclick="this.select()">{{ $asis->pluck('rfc')->implode("\n") }}</textarea></div>
