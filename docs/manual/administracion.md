# Administración · Dirección

## Catálogos

| Catálogo | Para qué sirve | Cuidado |
|---|---|---|
| **Usuarios** | Cuentas, rol y coordinación de zona. | Una cuenta inactiva o sin rol no entra. Quien no es de la Dirección necesita zona. |
| **Roles operativos** | Roles del RAF (idRolParticipante) y el renglón del PAEF en que cuenta cada uno. | Un rol sin renglón no cuenta para ninguna meta. Al asignarlo se recalcula lo ya importado. |
| **Temas del PAEF** | Temas nacionales, estatales, de acompañamiento y de certificación, con su acción (curso, reunión, visita). | La acción decide qué cuenta como formación: las reuniones y visitas no cuentan como curso. |
| **Reglas de clasificación** | Asignan el tema del PAEF a cada evento del RAF por su nombre. | Ver [RAF](raf.md#clasificación-por-tema-administración--reglas-de-clasificación--dirección). |
| **Catálogo RAF** | Eventos del catálogo del RAF para programar con sus datos (etapa, tipo, modalidad, horas). | — |
| **Coordinaciones de zona** | Nombre y si está activa. | La clave (0 = Oficinas Estatales) es la del RAF y SASA y no cambia. |
| **Renglones del PAEF** | Tipos de figura, su grupo (PVS, voluntarias, técnicos, personal) y lo que exigen (curso, reunión, visita, presencial). | El grupo agrupa los reportes y lo exigido decide el estatus de formación. |
| **Cursos en línea** | Cursos de las jornadas y el patrón que los reconoce en el RAF y en las constancias. | — |

## Apariencia

Permite ajustar los colores del sistema:

- color principal y de acento;
- menú y su texto;
- fondo y texto;
- botones y su texto;
- **títulos de sección** (por ejemplo «Botones y textos» o «Datos generales»). Debe tener contraste de 4.5 a 1 sobre el blanco de las tarjetas.

La página pública de inscripción a jornadas (`/jornada`) también toma estos colores oficiales cuando la jornada no trae los suyos. Esa página siempre se ve en modo claro, aunque el equipo de quien la abre use el modo oscuro.

### Logotipos e institución

Sirve si cambia la imagen institucional o si el sistema se usa en otro estado. Lo que se deje vacío usa lo del INEEA Morelos.

| Campo | Dónde se ve |
|---|---|
| **Logotipo horizontal** (PNG, JPG o WebP, hasta 2 MB) | Menú, inicio de sesión y página de la jornada (si la jornada no trae su propio logo). Con letra clara en el menú se muestra en blanco. |
| **Ícono de la pestaña** (cuadrado, hasta 512 KB; también ICO) | Pestaña del navegador y acceso directo en el celular. |
| **Nombre de la institución** | Listas de asistencia, portada de la presentación del balance y texto alternativo del logo. |
| **Estado** | «Estado de …» en reportes, filtros y descargas de Excel. |
| **Cargos del reporte de avances** (elabora y autoriza) | Bajo las firmas «Elaboró» y «Autorizó» de cada reporte nuevo. En cada reporte se pueden cambiar. |

Al reemplazar o quitar una imagen, la anterior se borra del servidor. Los botones «Institucional» y «Alto contraste» cambian solo los colores, no los logotipos. No se aceptan SVG porque pueden llevar código.

También ofrece:

- **Juegos de colores**: Institucional o Alto contraste.
- **Alto contraste**: textos secundarios más oscuros.
- **Daltonismo**: los colores de estado cambian a azul, amarillo y naranja.

Antes de guardar se **valida el contraste** (WCAG): 4.5 : 1 para texto y 3 : 1 para el acento sobre el menú. La vista previa se actualiza mientras se elige.

## Bitácora de movimientos (Administración → Bitácora)

Registra quién hizo qué y cuándo:

| Acción | Cuándo se anota |
|---|---|
| Entró, Salió, Intento fallido | Al entrar y salir del sistema, y en cada contraseña equivocada (con el correo que se intentó). |
| Creó, Editó, Borró | Cambios a figuras, eventos, visitas, usuarios, catálogos, PAEF, metas, jornadas, inscripciones, anotaciones, apariencia y reportes de avance, con el **valor anterior y el nuevo** de cada campo. |
| Cambió permisos | Cambio de rol de un usuario. |
| Importó | Una sola entrada por archivo (padrón, RAF, PAEF o SASA) con el resumen, en lugar de una por registro. |
| Descargó | Descargas de Excel y Word con datos del sistema. |
| Envió correos | Una entrada por envío (correo a figuras o invitación a jornada) con el asunto y cuántos se enviaron. |
| Ocultó o mostró avisos | Cuando Dirección oculta o vuelve a mostrar un aviso de «Pendientes del RAF», con cuántos eventos o roles. |

**Reglas**

- **Nunca** se guardan contraseñas, tokens, códigos de doble factor ni los datos cifrados de SASA.
- Las ediciones sin cambios reales no se anotan.
- Los procesos sin usuario (comandos y seeders en el servidor) no se anotan.
- La bitácora es de solo lectura: nadie la edita ni la borra desde el sistema.
- Se conservan **730 días**. El valor se cambia con `SEFE_BITACORA_DIAS` en el archivo `.env`. Cada día a las 03:15 se depura lo más viejo con `php artisan model:prune`, que requiere el programador de tareas de Laravel en el servidor.
- Se filtra por usuario, acción, tipo de registro y fechas. «Ver cambios» muestra el detalle campo por campo.

## Correo

Los correos a figuras y las invitaciones a jornadas salen del servidor de correo configurado en `.env`:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.ejemplo.gob.mx
MAIL_PORT=587
MAIL_USERNAME=usuario
MAIL_PASSWORD=contraseña
MAIL_FROM_ADDRESS="formacion@ejemplo.gob.mx"
MAIL_FROM_NAME="Formación DSE"
```

- Con `MAIL_MAILER=log` (el valor de desarrollo) los correos **no se envían**: se escriben en `storage/logs/laravel.log`.
- Se envían en cola (`QUEUE_CONNECTION=database`). Si el servidor no corre `php artisan queue:work` de forma permanente, el programador de tareas los despacha cada minuto (`SEFE_COLA_POR_CRON=true`, el valor por omisión). Si ya hay un worker con supervisor, pon `SEFE_COLA_POR_CRON=false`.
- Los envíos que fallan se reintentan 3 veces; los que siguen fallando quedan en `failed_jobs` (`php artisan queue:failed`).
