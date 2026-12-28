# Figuras educativas

## Padrón (Operación → Figuras educativas)

Cada figura se identifica por su **RFC**. Su **zona** decide dónde cuentan sus participaciones y su **rol** decide en qué renglón del PAEF cuenta.

**De dónde llegan las figuras**

- **Importar padrón** (Dirección). Acepta la tabla de figuras de SASA, la relación de PVS de una convocatoria o el libro BD FORMACIÓN. Del libro BD FORMACIÓN también se toman las constancias de las jornadas y la encuesta de cursos de interés. Las columnas y la plantilla están en [Importaciones](importaciones.md#padrón-de-figuras).
- **Actualizar desde SASA** (Dirección), si el servidor tiene la conexión configurada. Actualiza los datos y el estatus, pero no toca el perfil ni las anotaciones.
- **Registrar figura**, para altas propias.
- **RAF.** Quien aparece en el RAF y no está en el padrón se da de alta con los datos del reporte.

**Reglas de la importación**

- Si un RFC ya existe, se actualiza. Los datos de SASA tienen preferencia sobre los de una relación en Excel.
- La columna de situación (DESCSITUACION) decide si la figura está activa. Si dice baja, inactiva, suspendida o cancelada, la figura queda inactiva. Si el archivo no trae esa columna, la figura conserva su estatus: una relación vieja no reactiva a quien ya es baja.
- Si un RFC viene repetido en el archivo, gana el renglón activo y, entre iguales, el del rol más reciente. Lo que le falte se completa con los otros renglones de esa persona.
- El **volcado completo de SASA** (`listado de Figuras SASA PowerBI.xlsx`) se importa tal cual: se leen sus dos hojas, «SASA PowerBI» y «DB Acreditación», y se combinan por RFC. Además de los datos generales se guardan domicilio, colonia, código postal, microrregión, unidad operativa, círculo de estudio (clave, situación y educandos), motivo del estatus y número de hijos. Las columnas que en una hoja son solo claves numéricas (escolaridad o municipio en «DB Acreditación») se toman de la hoja que trae la descripción.
- El renglón completo de SASA se guarda cifrado y solo la Dirección lo ve en la ficha («Registro completo de SASA»).
- Los RFC inválidos se omiten y se informan al terminar.

**Estatus de formación del año**

Se calcula con lo que exige el renglón del PAEF (Administración → Renglones del PAEF): curso, reunión de balance, visita, presencial.

| Estatus | Cuándo |
|---|---|
| Completo | Cumplió todo lo que exige su renglón. |
| En proceso | Tiene curso, pero le falta otra acción. |
| Sin formación | No tiene ningún curso o taller. |

**En la ficha de la figura**

- Datos generales (RFC, CURP, sexo, nacimiento y edad, alta, contacto) y **Domicilio y adscripción** (lo que llega de SASA, con la fecha de su última actualización).
- **Editar perfil** permite capturar todos esos datos en las figuras propias. En las que vienen de SASA, los datos de SASA quedan bloqueados (se corrigen en SASA y se actualizan al importar); teléfono, correo, formador asignado y el perfil formativo sí se editan.
- Perfil (disponibilidad, nivel digital, equipamiento).
- Anotaciones: por qué no ha participado, objetivo, necesidades, intereses.
- Historial del RAF de todos los años.
- **Cursos en línea**: un renglón por curso y año que junta la constancia importada con lo que reporta el RAF. «En el RAF» dice si está *Acreditado*, *No aprobado*, *Evento sin cerrar* o si *Falta registrar* (tiene constancia pero no está en el RAF).
- **Visitas**: las capturadas en SEFE (abren la guía de observación) y las que reporta el RAF en eventos del tema de visitas, tanto las que la figura **recibió** como las que **realizó** como responsable.
- **Enviar correo**: mensaje personalizado a esa figura (ver abajo).

**Acciones en grupo**

- **Enviar correo** personalizado.
- **Invitar a la jornada**: la invitación de la jornada con inscripción abierta, solo a las figuras marcadas. Ver [jornadas.md](jornadas.md#desde-figuras-educativas--formadores-y-coordinaciones).
- **Ver contactos**: teléfono y correo de las figuras elegidas, con botones para copiar todos los correos (separados por «;», para pegarlos en CCO) o todos los teléfonos.
- Asignar formador.
- Marcar como objetivo.
- Marcar como inactivas.

**Estatus operativo** (lo pone el formador, la coordinación de zona o la DSE)

SASA a veces dice ACTIVO aunque la figura ya no colabore y su baja no se haya tramitado. Por eso, además del estatus de SASA, cada figura puede llevar un **estatus operativo**, desde su ficha, el botón del renglón o la acción en grupo:

| Estatus operativo | Qué significa | ¿Se le programa e invita? |
|---|---|---|
| Sin revisar | Se toma lo que dice SASA. | Sí, si SASA la tiene activa. |
| Activa, confirmada | Quien la conoce confirma que sigue colaborando. | Sí. |
| Solo asiste a reuniones | Sigue en contacto, pero no atiende círculo. | Sí. |
| Sin actividad o no localizable | No se le encuentra o dejó de asistir. | No. |
| Baja por tramitar en SASA | Ya no colabora; falta registrar la baja en SASA. | No. |

- Con *Sin actividad* o *Baja por tramitar* hay que escribir un comentario, sale de los eventos programados que aún no ocurren y ya no aparece en Qué programar, Sugerir participantes, invitaciones, correos ni en la inscripción a jornadas. Su historial se conserva.
- Queda anotado quién lo puso y cuándo (también en la bitácora).
- El estatus de SASA no se modifica. Cada mes, al importar el volcado de SASA, si SASA ya registró la baja de una figura con *Baja por tramitar*, el pendiente se cierra solo y el resumen de la importación lo cuenta.
- En la lista de figuras se filtra por estatus operativo, para que la DSE vea qué bajas faltan por tramitar.

**Figuras inactivas**

Una figura inactiva (baja en SASA o marcada a mano) se conserva para consultar su historial, pero:

- sale en automático de los **eventos programados que aún no ocurren**; en los eventos pasados se queda;
- ya no aparece para agregarla a eventos («Sugerir participantes» y «Agregar uno por uno»), visitas ni jornadas;
- no sale en la lista de asistencia de un evento por realizar;
- si ya estaba en un evento, aparece en rojo con la leyenda «Inactiva».

La lista de figuras muestra solo las activas; quita el filtro «Activa» para ver también las inactivas.

**Correo personalizado**

Se escribe el asunto y el mensaje con campos que se cambian por los datos de cada figura: `{nombre}`, `{nombre_completo}`, `{zona}`, `{rol}` y `{formador}`. Deja una línea en blanco entre párrafos.

- Solo llega a figuras **activas con correo válido**. Antes de enviar se ve a cuántas de las elegidas les llegará.
- Cada quien solo puede elegir figuras de su coordinación de zona.
- Si la figura responde, la respuesta llega al correo de quien lo envió.
- **Solo enviarme una prueba a mí** manda el mensaje a tu propio correo con los datos de la primera figura, para revisarlo antes del envío real.
- Los correos se envían en segundo plano y cada envío queda en la bitácora. La configuración del servidor de correo está en [Administración](administracion.md#correo).

Solo la Dirección borra figuras, y solo las que no tienen participaciones.

## Control por figura (Operación → Control por figura)

Matriz persona × curso en línea y mes. El filtro **Mostrar** permite ver a quien no ha participado en el año, en un trimestre o en un **mes**, o a quien **sí participó** en un mes.

Se distinguen dos tipos de participación, cada uno con su color:

- **Cursos en línea** (azul): cursos del catálogo «Cursos en línea». La columna junto al nombre cuenta los cursos distintos que tiene en el año, acreditados en el RAF o solo con constancia.
- **Formaciones** (verde): todo lo demás acreditado en el RAF: talleres, cursos presenciales, reuniones de balance y visitas.

En la columna de cada curso: **R**, está registrado en el RAF; **C**, tiene constancia pero falta registrarlo en el RAF. En cada mes se ven los dos números, y el último renglón, **Total del mes**, suma las participaciones en el RAF de todas las figuras que pasan el filtro (no solo de la página). El nombre de la figura es un enlace a su ficha.

**Estatus**: sale de lo que pide el renglón del PAEF de cada figura (Administración → Renglones del PAEF). *Completo*: ya tiene todo. *En proceso*: tiene curso pero le falta otra acción. *Sin formación*: no tiene ningún curso o taller. Debajo del estatus dice qué le falta, por ejemplo «Le falta: reunión de balance, visita».

El Excel del reporte (hoja «Control mensual») trae las mismas columnas; cada mes va como «en línea / formaciones». Reemplaza los BUSCARV del libro BD FORMACIÓN.

## Figuras con formación (Operación → Figuras con formación)

Figuras que recibieron formación en un periodo que elige el usuario. Por omisión es el mes actual. Se puede filtrar por tipo de acción (cursos, reuniones, visitas).

- Se cuenta con la misma regla del avance y por la fecha en que concluyó el evento.
- Se agrupa en **PVS**, **personas voluntarias**, **técnicos docentes** y **personal**, según el grupo de cada renglón del PAEF.
- El resumen compara, por renglón, cuántas personas tuvieron formación contra el padrón activo.
- La descarga en Excel incluye el resumen y la lista de personas.

## Figuras sin participación (Operación → Figuras sin participación)

Sirve para que cada coordinación **contacte y dé seguimiento** a sus figuras que no han participado, sin ofrecerles cursos que ya tomaron.

**Qué cuenta como participación**

- Un registro acreditado del RAF: vigente, evento cerrado y aprobado.
- Una constancia de una jornada en línea. Las constancias sin fecha cuentan en su ejercicio.

**Filtros**

- **Sin participación desde**: por omisión, el 1 de enero del año en curso. Quita a quien tuvo cualquier participación desde esa fecha.
- **Historial**: «Nunca ha participado» o «Ya participó en otros años».
- Grupo y rol del PAEF.
- Activa: por omisión, solo las activas.
- Solo mis figuras asignadas.
- Zona, solo para la Dirección. Coordinadores y formadores ven únicamente su zona.

**Columnas**

- Nombre y RFC.
- Rol del PAEF.
- **Teléfono** y **correo**, con enlace para llamar o escribir y botón para copiar.
- **Última formación**: de cualquier año, en el RAF o en constancias.
- **Años con formación**.
- **Cursos ya acreditados**: del RAF y de constancias, para no repetirlos.
- **Motivo anotado**: el último «por qué no ha participado».
- Formador asignado.

**Acciones**

- **Anotar** registra el motivo (horario, trabajo, conectividad, no se logró contactar…), un objetivo o una necesidad. Queda en la ficha de la figura.
- **Descargar Excel** baja la lista filtrada con los datos de contacto, el municipio y la localidad, para el seguimiento telefónico o en campo. La descarga queda en la bitácora.
