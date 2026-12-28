{{-- Ayuda de una pantalla de importación: $f es una entrada de App\Support\FormatosImportacion::FORMATOS --}}
<details class="sf-ayuda sf-formato">
    <summary>¿Qué debe traer el archivo? <span>{{ $f['titulo'] }}</span></summary>
    <p>{{ $f['origen'] }}</p>
    <table class="sf-tabla">
        <thead><tr><th>Columna u hoja</th><th>Obligatoria</th><th>Qué contiene</th></tr></thead>
        <tbody>
            @foreach ($f['columnas'] as [$columna, $obligatoria, $descripcion])
                <tr><td><code>{{ $columna }}</code></td><td>{{ $obligatoria ? 'Sí' : '—' }}</td><td>{{ $descripcion }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <p>Los encabezados se reconocen sin importar mayúsculas, acentos ni espacios.</p>
    <ul>
        @foreach ($f['notas'] as $nota)
            <li>{{ $nota }}</li>
        @endforeach
    </ul>
</details>
