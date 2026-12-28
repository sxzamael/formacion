# Importaciones: qué debe traer cada archivo

Esta referencia repite la ayuda «¿Qué debe traer el archivo?» de cada pantalla de importación. Ambas salen de `app/Support/FormatosImportacion.php`: si cambia un importador, se actualiza ahí y luego este documento.

Los encabezados se reconocen sin importar mayúsculas, acentos, espacios ni guiones. Los archivos se guardan en el disco privado del servidor porque traen datos personales. Cada importación deja un solo renglón en la bitácora.

## Padrón de figuras

**Dónde:** Figuras educativas → Importar padrón (y Plantilla del padrón).

**Origen:** Exportación de figuras operativas de SASA (Power BI o base de Acreditación), la relación de PVS de una convocatoria o el libro BD FORMACIÓN. Para altas propias usa la plantilla.

| Columna u hoja | Obligatoria | Qué contiene |
|---|---|---|
| `RFC` | Sí | Llave de la figura. 10 a 13 caracteres. También se acepta CRFC. |
| `CURP` | — | Necesaria para que la figura se inscriba sola a las jornadas en línea. |
| `PATERNO` | — | Apellido paterno. Si no hay columnas de apellidos se usa NOMBRE como nombre completo. |
| `MATERNO` | — | Apellido materno. |
| `NOMBRE` | — | Nombre(s). En la relación de PVS, el nombre completo. Sin nombre se muestra el RFC. |
| `SEXO` | — | H o M. |
| `TELEFONO` | — | Teléfono o celular de contacto. |
| `EMAIL` | — | Correo de contacto. También se acepta CORREO o EMAILPERSONAL. |
| `MUNICIPIO` | — | Nombre del municipio. |
| `LOCALIDAD` | — | Nombre de la localidad. |
| `CZ` | Sí | Coordinación de zona: número (1 a 5, 0 = Oficinas Estatales) o nombre, como en el catálogo. |
| `IDROL` | — | Clave numérica del rol en el RAF (155, 1, 3…). Ver la hoja «Roles» de la plantilla. Define en qué renglón del PAEF cuenta la figura. |
| `DESCROL` | — | Nombre del rol; se usa si no viene IDROL. |
| `FREGISTRO` | — | Fecha de alta como figura (dd/mm/aaaa). |
| `DESCSITUACION` | — | Situación en SASA. Si dice baja, inactiva, suspendida o cancelada, la figura queda inactiva. |
| `DOMICILIO` | — | Calle y número. En SASA llega como CALLE + NEXTERIOR o cDomicilio + cNumExt. |
| `COLONIA` | — | Colonia o asentamiento. |
| `CP` | — | Código postal. |
| `MICROREGION` | — | Microrregión donde trabaja (cDesMRegion en SASA). |
| `UNIDAD OPERATIVA` | — | Unidad operativa (cDesUO en SASA). |
| `CIRCULO` | — | Clave del círculo de estudio que atiende (iCveCE en SASA), con su situación y número de educandos si vienen. |
| `MOTIVOSITUACION` | — | Motivo de la situación (cDesMSituacion en SASA). |

- El renglón de encabezados debe tener al menos RFC y CZ, y puede estar en cualquiera de los primeros 10 renglones: las exportaciones de SASA traen título arriba.
- Si la figura ya existe (mismo RFC) se actualiza; si viene de SASA, sus datos tienen preferencia sobre los de una relación en Excel.
- Del libro BD FORMACIÓN también se toman las constancias de las jornadas (hoja JORNADAS) y la encuesta de cursos de interés.
- Si el archivo no trae DESCSITUACION, la figura conserva su estatus: una relación vieja no reactiva a quien ya es baja.
- Si un RFC viene repetido gana el renglón activo y, entre iguales, el del rol más reciente; lo que le falte se completa con los otros renglones.
- El volcado completo de SASA (hojas «SASA PowerBI» y «DB Acreditación») se lee entero: de cada hoja se toma lo que traiga y se combina por RFC. Las columnas que son solo claves numéricas se ignoran si existe su descripción.
- También se reconocen sin cambiarles el nombre: fNacimiento, iNumHijos, cDesSubProyecto, cIdenDepen, cDesVincula, fRol y fSituacion.

**Plantilla:** el botón «Plantilla del padrón» descarga un Excel con la hoja *Figuras* (encabezados), *Instrucciones*, y los catálogos *Zonas* y *Roles* para copiar las claves de CZ e IDROL.

## Reporte del RAF

**Dónde:** RAF → Reportes RAF → Importar reporte RAF.

**Origen:** Reporte de eventos y participantes descargado del RAF (Registro y Acreditación de la Formación), del mes o acumulado del año, sin modificar.

| Columna u hoja | Obligatoria | Qué contiene |
|---|---|---|
| `ClaveEvento` | Sí | Clave única del evento (CZ-17-01-001-26). Con ella se evita duplicar. |
| `Nombre del evento` | Sí | Con este nombre se clasifica en un tema del PAEF (Reglas de clasificación). También llega como «Column1». |
| `TipoEvento` | Sí | Curso, Taller, Reunión… Algunas reglas lo usan. |
| `FechaInicio` | — | dd/mm/aaaa. |
| `FechaFin` | Sí | dd/mm/aaaa. Define el mes y el trimestre en que cuenta. |
| `Status` | Sí | 1 = abierto, 2 = cerrado. Solo cuentan los eventos cerrados. |
| `icvecz` | — | Zona que organizó el evento. |
| `crfc` | — | RFC de quien impartió; alimenta «Actividad de formadores». |
| `RfcParticipante` | Sí | RFC de la figura que participó. |
| `nombreParticipante, paternoParticipante, maternoParticipante` | — | Nombre de la figura; se usa para darla de alta si no está en el padrón. |
| `icveczParticipante` | — | Zona de la figura. Las metas se cuentan en esta zona, no en la que organizó. |
| `idTipoRolParticipante` | — | 1 = figura solidaria/PVS, 2 = personal administrativo. |
| `idRolParticipante` | Sí | Rol de la figura: define el renglón del PAEF en que cuenta (Administración → Roles del RAF). |
| `rolParticipante` | — | Nombre del rol; con él se dan de alta roles nuevos. |
| `aprobado` | Sí | 1 = acreditó. Solo cuenta para las metas quien aprobó. |
| `fmodifica` | — | Fecha de última modificación en el RAF; un archivo más viejo no sobreescribe datos más nuevos. |

- Se puede importar el reporte del mes o el acumulado: lo que ya está cargado no se repite y los cambios quedan en el historial.
- Quien deja de aparecer en un evento ya importado deja de contar, pero no se borra.
- Después de importar, revisa «Pendientes del RAF»: roles sin renglón, eventos sin tema, eventos sin cerrar y cerrados sin lista.
- No hace falta plantilla: el archivo se sube tal como lo entrega el RAF.

## Anexo 1 del PAEF

**Dónde:** Programa anual → PAEF → Importar Anexo 1.

**Origen:** Anexo 1 «Formato PAEF» que la Dirección Nacional envía cada año, con las metas por trimestre.

| Columna u hoja | Obligatoria | Qué contiene |
|---|---|---|
| `Hoja NACIONAL` | Sí | Metas de los temas nacionales. |
| `Hoja ESTATAL` | Sí | Metas de los temas estatales. |
| `Hoja ACOMP…` | Sí | Acciones de acompañamiento: reuniones de balance y visitas de seguimiento. |
| `Hoja ECE` | — | Certificación en estándares de competencia (meta anual). |
| `Renglón «1ER TRIMESTRE … 4TO TRIMESTRE»` | Sí | Debajo del nombre de cada tema; así se ubican sus columnas. |
| `Renglones de figuras` | Sí | Uno por renglón del PAEF (PVS que apoya en asesoría…, Técnicos docentes…) hasta el renglón TOTAL. |

- El ejercicio se toma del archivo; si no lo encuentra, escríbelo al importar.
- Si el año ya existe se reemplazan sus metas estatales. Las metas ya repartidas por zona se conservan.
- Al terminar compara contra la hoja de resumen y avisa si algún total no coincide.
- No hay plantilla: se usa el formato oficial sin modificar su estructura.

## Otras cargas

- **Desde la consola** (servidor): `php artisan figuras:importar archivo.xlsx`, `php artisan raf:importar archivo.xlsx`, `php artisan paef:importar archivo.xlsx --ejercicio=2026`. Hacen lo mismo que las pantallas, pero no dejan renglón en la bitácora porque no hay usuario.
- **SASA en línea:** si el servidor tiene configurada la conexión `SASA_*` del archivo `.env`, «Actualizar desde SASA» (o `php artisan figuras:sincronizar`, programado a diario a las 05:40) lee directo la tabla de figuras.
