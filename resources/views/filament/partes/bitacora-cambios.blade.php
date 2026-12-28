{{-- Detalle de un movimiento de la bitácora: $b es App\Models\Bitacora --}}
@php($valor = fn (mixed $v): string => match (true) { $v === null || $v === '' => '—', is_bool($v) => $v ? 'Sí' : 'No', is_array($v) => json_encode($v, JSON_UNESCAPED_UNICODE), default => (string) $v })
<div class="sf-ayuda">
    <p>{{ $b->created_at?->format('d/m/Y H:i:s') }} · {{ $b->usuario?->name ?? 'Sin sesión' }}@if ($b->ip) · {{ $b->ip }}@endif</p>
    <table class="sf-tabla">
        <thead><tr><th>Campo</th>@if (in_array($b->accion, ['creo', 'edito', 'borro', 'permiso'], true))<th>Antes</th><th>Después</th>@else<th>Valor</th>@endif</tr></thead>
        <tbody>
            @foreach ($b->cambios ?? [] as $campo => $cambio)
                <tr>
                    <td><code>{{ $campo }}</code></td>
                    @if (in_array($b->accion, ['creo', 'edito', 'borro', 'permiso'], true) && is_array($cambio) && array_is_list($cambio) && count($cambio) === 2)
                        <td>{{ $valor($cambio[0]) }}</td><td>{{ $valor($cambio[1]) }}</td>
                    @else
                        <td colspan="2">{{ $valor($cambio) }}</td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
