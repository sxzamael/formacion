<div class="sf-ayuda">
    <h3>Cómo se aplican</h3>
    <ol>
        <li>Al importar el RAF, el nombre de cada evento se pasa a <b>mayúsculas, sin acentos</b> y con los signos de puntuación cambiados por espacios. «Reunión de Balance (Ene.)» queda como <code>REUNION DE BALANCE ENE</code>.</li>
        <li>Se revisan las reglas <b>activas</b> de la prioridad más baja a la más alta. <b>Gana la primera que coincide</b> y el evento cuenta en ese tema del PAEF.</li>
        <li>Si la regla dice «Solo si el tipo de evento es», además debe coincidir el tipo del RAF (Curso, Taller, Reunión…).</li>
        <li>Si ninguna coincide, el evento queda <b>sin tema</b>, no cuenta para las metas y aparece en «Pendientes del RAF».</li>
    </ol>

    <h3>Cómo escribir el texto que se busca</h3>
    <p>Basta con escribir una palabra o frase que aparezca en el nombre, en mayúsculas y sin acentos: <code>TICCAD</code> reconoce «Uso de las TICCAD en la asesoría». Para casos más finos se usan estos signos:</p>
    <table class="sf-tabla">
        <thead><tr><th>Escribe</th><th>Significa</th><th>Ejemplo</th></tr></thead>
        <tbody>
            <tr><td><code>|</code></td><td>Una u otra</td><td><code>TICCAD|CODIGO QR</code> → cualquiera de las dos</td></tr>
            <tr><td><code>.*</code></td><td>Cualquier texto en medio</td><td><code>REUNION.*BALANCE</code> → «Reunión mensual de balance»</td></tr>
            <tr><td><code>?</code></td><td>La letra o espacio anterior puede faltar</td><td><code>EC ?0217</code> → «EC0217» y «EC 0217»</td></tr>
            <tr><td><code>( )</code></td><td>Agrupa alternativas</td><td><code>REUNION.*(BALANCE|ANALISIS)</code></td></tr>
            <tr><td><code>^</code></td><td>Al inicio del nombre</td><td><code>^E07</code> → solo si empieza con E07</td></tr>
            <tr><td><code>\b</code></td><td>Palabra completa</td><td><code>\bTIC\b</code> → «TIC» pero no «TICCAD»</td></tr>
            <tr><td><code>[0-9]</code></td><td>Un dígito</td><td><code>A0[1-3]</code> → A01, A02 o A03</td></tr>
        </tbody>
    </table>
    <p>No escribas puntos, guiones ni paréntesis del nombre original: ya se cambiaron por espacios. «E07. Uso…» se busca como <code>E07 USO</code> o solo <code>^E07</code>.</p>

    <h3>Buenas prácticas</h3>
    <ul>
        <li>Numera la prioridad de 10 en 10 para poder intercalar reglas después.</li>
        <li>Las reglas específicas van <b>antes</b> que las generales. Por ejemplo, «VISITA» va antes que el prefijo de su tema porque hay visitas capturadas con otro prefijo; anótalo en «Nota».</li>
        <li>Mientras escribes la regla, la vista previa muestra cuántos eventos ya importados reconocería. Usa «Probar un nombre» para saber qué regla gana con un nombre concreto.</li>
        <li>Después de crear o cambiar reglas, usa «Volver a clasificar todos los eventos». Los temas que alguien asignó a mano en Eventos del RAF no se tocan.</li>
        <li>Para dejar de usar una regla sin perderla, apágala con «Activa».</li>
    </ul>
</div>
