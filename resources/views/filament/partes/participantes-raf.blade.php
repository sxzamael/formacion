<p class="sf-nota" style="margin-top:0">{{ mb_strtoupper($e->nombre) }}@if ($zona !== null). Se muestran las figuras de tu zona.@endif</p>
<div class="sf-scroll"><table class="sf-tabla"><thead><tr><th>Nombre</th><th>RFC</th><th>Rol</th><th>Aprobó</th></tr></thead><tbody>
@forelse ($filas as $f)<tr><td>{{ trim($f->paterno_participante.' '.$f->materno_participante.' '.$f->nombre_participante) }}</td><td>{{ $f->rfc_participante }}</td><td>{{ $f->rol_participante }}</td><td>{{ $f->aprobado ? 'Sí' : 'No' }}</td></tr>
@empty<tr><td colspan="4">Sin participantes registrados.</td></tr>@endforelse</tbody></table></div>
