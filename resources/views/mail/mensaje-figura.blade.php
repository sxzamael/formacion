@php
    $color = $color ?: '#9D2449';
    $parrafos = array_filter(array_map('trim', preg_split('/\R\s*\R/', trim($mensaje))), fn ($p) => $p !== '');
    $enlazar = fn (string $texto) => preg_replace('~(https?://[^\s<]+)~', '<a href="$1" style="color:'.$color.'">$1</a>', nl2br(e($texto)));
@endphp
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $asunto }}</title></head>
<body style="margin:0;padding:24px;background:#f4f4f5;font-family:Arial,Helvetica,sans-serif;color:#18181b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:8px;overflow:hidden;">
        @if ($imagen)
            <tr><td><img src="{{ $imagen }}" alt="" width="600" style="display:block;width:100%;height:auto;"></td></tr>
        @else
            <tr><td style="height:8px;background:{{ $color }};"></td></tr>
        @endif
        <tr><td style="padding:28px 32px;font-size:15px;line-height:1.55;">
            @foreach ($parrafos as $parrafo)
                <p style="margin:0 0 14px;">{!! $enlazar($parrafo) !!}</p>
            @endforeach
            @if ($enlace)
                <p style="margin:24px 0 8px;text-align:center;">
                    <a href="{{ $enlace }}" style="display:inline-block;padding:12px 24px;background:{{ $color }};color:#ffffff;text-decoration:none;border-radius:6px;font-weight:bold;">{{ $textoEnlace ?: 'Abrir' }}</a>
                </p>
            @endif
        </td></tr>
        <tr><td style="padding:16px 32px;border-top:1px solid #e4e4e7;font-size:12px;color:#71717a;">
            {{ config('app.name') }} · Dirección de Servicios Educativos.@if ($responderA) Si tienes dudas, responde a este correo.@endif
        </td></tr>
    </table>
</body>
</html>
