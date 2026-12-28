{{ trim(preg_replace('/(\R\s*){3,}/', "\n\n", $mensaje)) }}
@if ($enlace)

{{ $textoEnlace ?: 'Abrir' }}: {{ $enlace }}
@endif

--
{{ config('app.name') }} · Dirección de Servicios Educativos
