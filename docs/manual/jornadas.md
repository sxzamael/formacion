# Jornadas de formación en línea

## Configurar la jornada (Operación → Jornadas en línea) · Dirección

Cada jornada lleva:

- ejercicio y número;
- nombre;
- **periodo de inscripción** y periodo de la jornada;
- los **cursos** que se ofrecen;
- el **máximo de cursos** por persona.

**Página de inscripción** (opcional): logo, imagen de portada, color principal (botones), color de fondo y un texto de bienvenida. El color del texto de los botones se pone blanco o negro según cuál se lea mejor. Sin estos datos la página usa los **colores oficiales** (Administración → Apariencia) y el **logotipo institucional**.

La página siempre muestra, en el color principal:

- el **plazo**, en palabras («Del martes 22 al sábado 26 de diciembre de 2026») y con un aviso de cuánto falta («Cierra en 3 días», «Cierra mañana», «¡Hoy es el último día!»);
- el **texto de bienvenida**;
- los **tres pasos** para inscribirse;
- la lista desplegable de **cursos que se ofrecen**.

El texto de bienvenida es una plantilla. Vacío, se usa el sugerido (aparece en gris); con **Usar el texto sugerido para editarlo** se copia al campo para ajustarlo. Campos que se cambian solos: `{jornada}`, `{fecha_inicio}`, `{fecha_limite}`, `{max_cursos}` y `{total_cursos}`.

Los cambios se ven en `/jornada` después de **Guardar cambios**. Con **Ver página de inscripción** (arriba, en la jornada) se abre la página de esa jornada en una pestaña nueva, aunque su inscripción todavía no esté abierta: solo la Dirección ve esa vista previa, con un aviso. Las figuras solo ven la jornada con inscripción abierta hoy.

**Invitación por correo** (opcional): asunto y mensaje propuestos, y un **texto por coordinación de zona** (por ejemplo, a quién llamar si hay dudas), que se coloca donde el mensaje dice `{mensaje_zona}`.

## Invitar a las figuras por correo

### Desde la jornada · Dirección

En la jornada, **Invitar por correo**:

1. Elige **¿A quién?**:
   - **A todas las que cumplan los filtros** (zonas, roles y sin inscripción).
   - **Solo a las figuras que elija**: aparece una lista para buscar por nombre. Solo muestra figuras activas con correo de las coordinaciones y roles marcados. Sirve, por ejemplo, para invitar solo a las que pidió la persona formadora.
2. Elige las **coordinaciones de zona** y, si se quiere, los roles.
3. Deja marcado **Solo a quienes aún no se inscriben** para no repetir la invitación.

Debajo se ve **a cuántas figuras se enviará**, y se actualiza al cambiar cualquier filtro.

Después:

1. Revisa el asunto y el mensaje. Además de `{nombre}`, `{zona}`, `{rol}` y `{formador}`, se pueden usar `{jornada}`, `{enlace}` (la página de inscripción), `{fecha_inicio}`, `{fecha_limite}`, `{cursos}` y `{mensaje_zona}`.
2. Envía primero una prueba a tu correo y luego el envío real. Con «Guardar este asunto y mensaje» queda como el mensaje de la jornada.

### Desde Figuras educativas · formadores y coordinaciones

Mientras haya una jornada con la inscripción abierta, en **Operación → Figuras educativas** se pueden marcar figuras y usar la acción en grupo **Invitar a la jornada**.

- Cada quien solo ve las figuras de su coordinación de zona, así que solo puede invitar a esas.
- Se propone el asunto y el mensaje guardados en la jornada; se pueden ajustar antes de enviar.
- También tiene la opción de enviarse primero una prueba.

### Qué recibe cada figura

Cada figura recibe el mensaje con sus datos y con el texto de **su** coordinación de zona, un botón «Inscribirme» y, si la jornada la tiene, la imagen de portada. Solo llega a figuras activas con correo válido.

## Inscripción de las figuras (página pública `/jornada`)

La figura se inscribe sola, sin cuenta:

1. Se identifica con su **RFC y CURP**. Debe estar en el padrón, activa y con la CURP registrada.
2. Ve solo los cursos que **no ha acreditado**, por constancia o por el RAF, y en los que no está inscrita.
3. Elige hasta el máximo de cursos y deja su correo.

**Protección de datos**

- Si el RFC o la CURP no coinciden, el mensaje es genérico. No dice cuál de los dos falló, para no confirmar si alguien está en el padrón.
- Hay un límite de 10 intentos; después hay que esperar unos minutos.
- La página solo funciona mientras la inscripción está abierta.

## Revisar inscripciones y enviar a la Dirección Nacional · Dirección

- En la jornada, la pestaña de inscripciones permite **inscribir** a alguien desde el panel, **cambiar** curso o correo, y **quitar** una inscripción. Todo esto solo mientras no se haya enviado.
- Una inscripción ya solicitada a la DN no se cambia ni se quita desde el sistema. Se avisa a DSE.
- **Generar solicitud** descarga el Excel para la DN con las columnas base: Estado, RFC, Nombre(s), Apellido(s), Rol, Curso, Correo electrónico, Coordinación de zona y Persona tutora. DSE las copia al formato vigente de la DN.
- Cada solicitud lleva solo lo que no se ha enviado. El **segundo curso** solo se solicita para quien ya tiene solicitado el primero.
- Las constancias de la jornada llegan después con el libro BD FORMACIÓN (Importar padrón) y quedan como cursos ya tomados.
