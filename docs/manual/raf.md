# RAF

## Importar el reporte (RAF → Reportes RAF) · Dirección

Se sube el reporte de Excel **tal como lo descarga el RAF**: el del mes o el acumulado del año. Las columnas están en [Importaciones](importaciones.md#reporte-del-raf).

**Reglas de la carga incremental.** La llave de cada registro es **ClaveEvento + RfcParticipante**.

- Lo que no existe se agrega y lo que ya existe no se duplica. Se puede subir el acumulado cada mes sin miedo.
- Si el RAF cambió un dato relevante, el registro se actualiza y el cambio queda en el historial con su valor anterior y el nuevo. Son datos relevantes, por ejemplo, el status, si aprobó, las fechas, el rol o la zona.
- Un archivo **más viejo** no regresa datos ya actualizados: manda la columna `fmodifica`.
- Quien deja de aparecer en un evento ya importado **deja de contar**, pero su registro no se borra (queda como no vigente).
- Las personas que no estaban en el padrón se dan de alta con los datos del RAF.
- Cada importación guarda el archivo, quién lo subió, los conteos (nuevas, actualizadas, ya estaban, retiradas) y los avisos.

## Pendientes del RAF

Después de importar, el panel muestra lo que impide contar participaciones:

| Pendiente | Qué hacer |
|---|---|
| **Roles sin renglón del PAEF** | Asignar el renglón en Administración → Roles operativos. Al hacerlo se recalcula todo lo ya importado. |
| **Eventos sin tema del PAEF** | Asignarlo con «Cambiar tema» o agregar una regla de clasificación. |
| **Eventos que ya pasaron y siguen sin cerrar** | La zona debe cerrarlos en el RAF. Cuentan al volver a importar. |
| **Eventos cerrados sin participantes** | Capturar la lista en el RAF. |
| **Fecha de inicio de otro año** | Suele ser un error de captura y se corrige en el RAF. Mientras tanto, el evento cuenta por su fecha de término. |

### Ocultar lo heredado

Hay eventos que ya vienen así del RAF y no se van a corregir. Para que no se sigan pidiendo:

- **Ocultar** (en cada aviso) da por vistos los eventos o roles que marca hoy. El aviso desaparece aquí y en el Tablero.
- Si después llegan otros eventos en la misma situación, el aviso vuelve a aparecer **solo con los nuevos**. Debajo se indica cuántos hay ocultos.
- Abajo del panel, en **Ocultos**, está «Volver a mostrar» para cada aviso.
- Ocultar no cambia ningún dato ni conteo: un evento sin cerrar sigue sin contar hasta que se cierre en el RAF. Los filtros de *Eventos del RAF* siguen mostrando todos.
- Solo Dirección puede ocultar. Cada vez queda anotado en la bitácora.

## Clasificación por tema (Administración → Reglas de clasificación) · Dirección

Al importar, cada evento recibe un tema del PAEF a partir de su nombre:

1. El nombre se pasa a **mayúsculas sin acentos**, con los signos de puntuación cambiados por espacios.
2. Se revisan las reglas **activas** en orden de prioridad, de la más baja a la más alta. **Gana la primera que coincide.**
3. Si la regla tiene «Solo si el tipo de evento es», también debe coincidir el tipo del RAF (Curso, Taller, Reunión…).
4. Si ninguna coincide, el evento queda **sin tema** y no cuenta.

El texto de la regla puede ser una palabra (`TICCAD`) o una expresión: `|` significa «una u otra», `.*` «cualquier texto en medio» y `^` «al inicio». La pantalla trae la ayuda completa, una vista previa con cuántos eventos reconoce la regla y la opción «Probar un nombre».

**Buenas prácticas**

- Numerar las prioridades de 10 en 10.
- Poner las reglas específicas antes que las generales.
- Después de cambiar reglas, usar «Volver a clasificar todos los eventos», que aplica las reglas a todo lo ya importado y respeta los temas asignados a mano.

Un tema asignado a mano con «Cambiar tema» queda **fijo**: las reglas ya no lo cambian. El curso en línea de un evento se reconoce con el patrón de cada curso (Administración → Cursos en línea).

## Eventos del RAF (RAF → Eventos del RAF)

Lista de los eventos importados, con su tema, zona, asistentes y la ficha de participantes.

**Filtros:** periodo de fechas (desde, hasta: entra todo evento que ocurre al menos un día dentro del periodo), **Impartió** (persona responsable o autoformación), **Etapa**, **Clasificación** (Coordinación de Zona, Microrregión, Estatal…), además de tema, zona, estatus y tipo. Las listas de Impartió, Etapa y Clasificación se arman con los eventos que cada quien puede ver.

- La Dirección ve todos los eventos.
- Cada zona ve los que organizó, los de Oficinas Estatales y los de otras zonas a los que asistieron sus figuras. En la ficha de participantes solo aparecen sus figuras.
