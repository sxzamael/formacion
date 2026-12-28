# Programa anual

## PAEF (Programa anual → PAEF) · Dirección

Cada ejercicio se carga con el **Anexo 1 «Formato PAEF»** que envía la Dirección Nacional (las columnas están en [Importaciones](importaciones.md#anexo-1-del-paef)).

- El ejercicio se lee del archivo. Si no viene, se escribe al importar.
- Si el ejercicio ya existe, se reemplazan sus metas estatales y se conservan las metas por zona que ya estaban repartidas.
- Al terminar, el sistema compara las metas importadas con la hoja de resumen y avisa si algún total no cuadra.
- Si el PAEF no tenía metas por zona, se reparten en automático (ver abajo).
- Solo un PAEF está **vigente**. Todas las pantallas de avance usan ese.

Las metas se guardan por **tema × renglón × trimestre**. El trimestre 0 es una meta anual sin calendarizar, como la de ECE. Esa meta solo entra cuando se consulta el año completo.

## Metas por zona · Dirección

La meta estatal se reparte entre las coordinaciones:

1. **Reparto automático.** Por cada renglón, la meta se reparte en proporción a las figuras activas de ese rol en cada zona. Si un rol no tiene figuras en ninguna zona, se reparte parejo. Los decimales se arrastran de un trimestre al siguiente para que el redondeo no favorezca siempre a la misma zona.
2. **Personal del Instituto Estatal.** El renglón `personal_ie` no pertenece a una zona y va completo a Oficinas Estatales (zona 0).
3. **Ajuste a mano.** Por tema se editan las cifras de cada zona. La columna «Suma» se marca en rojo si no iguala la meta estatal.
4. **Repartir todas las metas** vuelve a hacer el reparto automático y **borra los ajustes hechos a mano**. Pide confirmación.

## Balance mensual (Programa anual → Balance mensual)

Responde cuánto le toca lograr a cada zona en el mes, sin perder lo que faltó antes.

Se calcula por renglón del PAEF y por zona:

| Dato | Cálculo |
|---|---|
| **Plan** | Meta original del trimestre. |
| **Ajuste** | Lo que faltó en los trimestres anteriores (+) o lo que se adelantó (−). |
| **Meta** | Plan + ajuste. Es lo que hay que alcanzar en el trimestre. |
| **Acumulado** | Lo logrado en el trimestre hasta el mes. |
| **Falta** | Meta − acumulado. |
| **Meta del mes** | Lo que falta, repartido parejo entre los meses que le quedan al trimestre. |

Cada renglón se calcula aparte: formar de más a un rol no cubre lo que le falta a otro. Coordinadores y formadores ven solo la columna de su zona, sin el total estatal.

**Presentar** abre las láminas para la reunión de balance: panorama, avance por tema, guía de lo que hay que programar en el mes siguiente, fechas clave y necesidades detectadas en las visitas. Se pueden proyectar o guardar como PDF desde el navegador.

## Metas y avance (comparativo)

Matriz **tema × renglón del PAEF** con lo realizado contra la meta, filtrable por zona, periodo y apartado. Muestra:

- el total realizado;
- el **avance efectivo**, que toma por casilla lo menor entre lo realizado y la meta;
- las **casillas del PAEF cumplidas**, es decir, cuántas casillas tema × renglón con meta ya llegaron a su meta.

## Reporte de avances (Programa anual → Reporte de avances) · Dirección

Reproduce el **«Formato para modificar metas»** de la Dirección Nacional. Sirve para reportar el avance del mes y, cuando hace falta, para solicitar que se modifique la meta anual.

**Cálculo de las cifras**

- **Secciones**: Metas nacionales, Metas estatales, Acciones de acompañamiento y Certificación (si tiene metas). Los temas y sus nombres salen del catálogo de temas del PAEF.
- **Meta anual**: la suma de las metas del Anexo 1 de cada tema, con todos sus renglones y trimestres.
- **Logro al mes de…**: las participaciones acreditadas de enero al mes elegido, con la misma regla del avance. Con «Mostrar el logro de cada mes» se agrega una columna por mes.
- **% Logro**: logro ÷ meta anual.
- **Meta modificada**: la escribe la Dirección. Si no se escribe, se propone la mayor entre la meta y el logro.
- **Justificación**: tabla de meta original, meta modificada e incremento por sección y en total. El incremento es (modificada − original) ÷ original. Debajo va el texto de la justificación. La primera vez se propone un texto con las cifras, que se completa con las causas.

**Guardado y descarga**

- Se guarda **un reporte por mes**, con la fecha, las metas modificadas, la justificación y quién elabora y autoriza.
- Los nombres de las firmas se copian del último reporte. Los cargos salen de Administración → Apariencia; en cada reporte se pueden cambiar, y el reporte ya guardado conserva los suyos.
- **Guardar e imprimir** abre el documento con el formato oficial, listo para imprimir o guardar como PDF.
- **Guardar y descargar Word** descarga un `.doc` que se puede editar en Word.

## Fechas clave · Dirección

Calendario de cierres del RAF, jornadas y reuniones. Las del mes siguiente aparecen en la presentación del balance.

## Tablero

Es la portada del sistema. Arriba están los filtros de zona (solo para la Dirección) y de periodo.

**Indicadores**

- **Cumplimiento del PAEF**: realizado ÷ meta.
- **Avance efectivo**: la suma de lo menor entre lo realizado y la meta en cada casilla, entre la meta.
- **Casillas del PAEF cumplidas**.
- **PVS de asesoría con formación**: personas de los renglones de asesoría con al menos un curso o taller. Las reuniones y visitas no cuentan como formación.
- **Figuras activas sin formación**.

**Gráficas**

- Avance por mes contra la meta mensual. La meta mensual es la del trimestre dividida en sus tres meses.
- Avance por tema con semáforo.
- Avance por zona contra lo esperado (solo Dirección).
- Programado contra realizado por trimestre.

**Problemáticas**

- Temas en rojo o amarillo.
- Zonas muy por debajo de lo esperado.
- Figuras sin formación.
- Formadores sin eventos en el mes del corte.
- Solo para la Dirección: eventos del RAF que no cuentan todavía e inscripciones a la jornada sin enviar.

Las listas de cierre son las casillas con más pendiente, el avance por coordinación (con Oficinas Estatales al final) y los próximos eventos.
