# Seguimiento a la Formación

Sistema de la Dirección de Servicios Educativos del IEEA Morelos para comparar el PAEF con el RAF, guiar la programación de cada coordinación de zona y llevar el historial de las figuras educativas.

Laravel 13 · Filament 5 · PHP 8.3 o superior.

Manual de uso por módulo y reglas de negocio: [docs/manual](manual/README.md). Estructura del código: [docs/tecnico.md](tecnico.md).

## Integrar en este proyecto

```bash
composer require phpoffice/phpspreadsheet:^5.0
php artisan migrate
php artisan db:seed --class=CatalogosSeeder
php artisan sefe:direccion tu.correo@ejemplo.gob.mx   # da el rol; si la cuenta existe, conserva su contraseña
```

En tu `.env`: `APP_LOCALE=es` y `APP_TIMEZONE=America/Mexico_City`.

El sistema vive en `/admin`. Entra quien tenga acceso activo y uno de los roles `direccion`, `coordinador`, `formador` o `super_admin`; registrarse en el sitio no da acceso al panel. Los roles son los de Shield, pero los permisos de estas pantallas los deciden las políticas en `app/Policies` y la zona de cada usuario, por eso están excluidas en `config/filament-shield.php`.

`phpstan-baseline.neon` agrupa los avisos de tipado del módulo para que el nivel 7 siga vigilando el código nuevo.

En `php.ini`, para poder subir los Excel desde el navegador:

```ini
upload_max_filesize = 40M
post_max_size = 42M
memory_limit = 1024M
max_execution_time = 180
```

### Base de datos

Probado con SQLite y PostgreSQL 16. MySQL 8 y SQL Server los soporta Laravel, pero no se probaron con este proyecto: corre `php artisan migrate --seed` en un ambiente de prueba antes de usarlos.

### En producción

`APP_ENV=production`, `APP_DEBUG=false`, HTTPS y la carpeta pública del servidor apuntando a `public/`. **Respalda `APP_KEY`**: con ella se cifra el registro completo que llega de SASA. El sistema guarda RFC, CURP y datos de contacto: limita quién tiene cuenta y respáldalo como corresponde.

## Primera carga

Desde el sistema, con la cuenta de Dirección, en este orden:

1. **Programa anual → PAEF → Importar Anexo 1.** Reparte las metas entre zonas la primera vez.
2. **RAF → Reportes RAF → Importar.** El acumulado del año.
3. **Operación → Figuras educativas → Importar padrón**, o SASA directo. El libro BD FORMACIÓN trae además constancias y encuesta de cursos.
4. **Programa anual → Metas por zona.** Pulsa «Repartir todas las metas» para que tome en cuenta el padrón ya cargado y ajusta lo necesario.
5. En la ficha de cada formador, **Dar acceso al sistema**.

O por consola: `paef:importar`, `raf:importar`, `figuras:importar` seguidos de la ruta del archivo.

## Conectar SASA

Llena `SASA_*` en `.env` con un usuario de **solo lectura**. Requiere la extensión `pdo_sqlsrv`.

```bash
php artisan figuras:sincronizar --revisar   # muestra qué columnas reconoce, sin guardar
php artisan figuras:sincronizar
```

Si alguna columna aparece como «no encontrada», agrega su nombre en `ALIAS`, en `app/Services/ImportadorFiguras.php`. Para la actualización diaria (5:40) y la depuración de la bitácora (3:15), agrega al cron: `* * * * * cd /ruta && php artisan schedule:run`.

## Reglas que aplica

| Tema | Regla |
|---|---|
| No repetir RAF | Llave `ClaveEvento` + `RfcParticipante`. Lo nuevo se agrega; lo que cambió en el RAF se actualiza y queda en el historial; un archivo más viejo no regresa datos (manda `fmodifica`). |
| Qué cuenta | Evento cerrado (`Status` 2) y participante aprobado, según los criterios de integración 2026. |
| Trimestre y mes | Fecha de término del evento. |
| Zona | La de la figura formada (`icveczParticipante`), no la que organizó el evento. Oficinas Estatales (zona 0) aparte. |
| Tema | Por el nombre del evento, con reglas editables en Administración → Reglas de clasificación. |
| Metas del PAEF | Celdas de cada tema y trimestre. Los totales del Excel solo se usan para avisar si no cuadran. |
| Instituciones Aliadas | Roles 108 (ALFA - ASESOR EDUCATIVO) y 3 (ASESOR EDUCATIVO). Editable en Administración → Roles operativos. |
| Requisitos por figura | Tabla de la página 10 de los criterios de integración. |

## Quién ve qué

- **Dirección:** todo el estado, importaciones y catálogos.
- **Coordinador:** su zona; puede editar su agenda y responder el seguimiento.
- **Formador:** su zona; modifica solo sus eventos y visitas, y los perfiles y anotaciones de las figuras de su zona.

## Pruebas

```bash
php artisan test
```
