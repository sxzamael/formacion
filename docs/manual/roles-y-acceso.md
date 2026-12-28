# Roles y acceso

## Roles

| Rol | Alcance | Qué hace |
|---|---|---|
| **Administrador (super_admin)** | Todo el estado | Lo mismo que la Dirección. También administra los roles y permisos de Shield. |
| **Dirección (DSE)** | Todo el estado | Carga el PAEF, el RAF y el padrón. Reparte las metas, administra catálogos y usuarios, elabora el reporte de avances, consulta la bitácora. |
| **Coordinación de zona** | Solo su coordinación de zona | Da seguimiento a su avance, programa eventos, registra visitas y reuniones, da seguimiento a sus figuras. Modifica todo lo de su zona. |
| **Formador** | Solo su coordinación de zona | Programa sus eventos y registra sus visitas. Solo modifica lo que él registró. |

Una cuenta **inactiva** o **sin rol** no entra al panel. Registrarse no da acceso: la Dirección asigna el rol y la zona en Administración → Usuarios.

## Cómo se aplica la restricción por zona

La zona no depende de lo que se elija en pantalla. Se aplica en el servidor:

- **Figuras, eventos de la agenda y visitas.** El modelo filtra por la zona del usuario (`ZonaScope`). Esto cubre listas, buscadores, listas desplegables y descargas. Abrir por URL un registro de otra zona responde «no encontrado».
- **Avance, balance, presentación, comparativo, formadores y reportes.** Para quien no es de la Dirección, la zona siempre es la suya, aunque el navegador envíe otra. En el balance y la presentación solo se envía la columna de su zona y no se muestra el total estatal.
- **Eventos del RAF.** Cada zona ve:
  - los eventos que organizó;
  - los de Oficinas Estatales;
  - los de otras zonas a los que asistieron sus figuras. En la lista de participantes de esos eventos solo aparecen sus figuras.
- **Pantallas exclusivas de la Dirección**: Metas por zona, PAEF, Fechas clave, Reporte de avances, Reportes RAF, Jornadas, todos los catálogos de Administración, Usuarios, Apariencia y Bitácora. Si otra persona entra por URL, el sistema responde 403.

## Qué puede modificar cada quien

| Registro | Dirección | Coordinación | Formador |
|---|---|---|---|
| Figuras de su zona | Todas | Sí | Sí (perfil y anotaciones) |
| Borrar una figura | Solo si no tiene participaciones en el RAF | No | No |
| Eventos de la agenda | Todos | Los de su zona | Solo los suyos |
| Visitas y reuniones | Todas | Las de su zona | Solo las suyas |
| Responder a una visita | Sí | Sí | No |

## Cuentas de prueba

Fuera de producción, `php artisan db:seed` crea una cuenta por rol con la contraseña `password`:

- `admin@sefe.test` (super_admin)
- `direccion@sefe.test`
- `coordinador.cz1@sefe.test` y `coordinador.cz3@sefe.test`
- `formador.cz1@sefe.test` y `formador.cz3@sefe.test`
- `inactivo@sefe.test`, que no entra
- `sinrol@sefe.test`, que no entra

En producción el seeder no crea estas cuentas.
