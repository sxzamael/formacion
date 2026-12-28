# Documentación técnica

Este documento es para quien mantiene el sistema. La instalación, la primera carga y la conexión a SASA están en [seguimiento-formacion.md](seguimiento-formacion.md). El uso por módulo está en [manual/](manual/README.md).

## Stack

| Componente | Versión |
|---|---|
| PHP | 8.3 |
| Laravel | 13 (estructura de Laravel 11 o posterior: middleware y rutas en `bootstrap/app.php`) |
| Filament | 5 (panel `/admin`) |
| Livewire | 4 (página pública de la jornada: `resources/views/pages/⚡jornada.blade.php`) |
| Autenticación | Fortify (con doble factor y passkeys) |
| Roles | Spatie Permission con Filament Shield |
| Excel | PhpSpreadsheet |
| Pruebas | Pest 4 / PHPUnit |
| Análisis estático | Larastan nivel 7, con `phpstan-baseline.neon` |

## Dónde está cada cosa

| Carpeta | Contenido |
|---|---|
| `app/Services` | **Reglas de negocio.** `Avance` concentra todas las cifras de avance; `ImportadorRaf`, `ImportadorPaef` e `ImportadorFiguras` cargan los archivos; `Clasificador` asigna temas; `DistribuidorMetas` reparte metas; `Guia` arma «Qué programar»; `FormacionPorPeriodo`, `FigurasSinParticipacion` y `ReporteAvances` generan los reportes; `InscripcionJornada` y `SolicitudJornada` manejan las jornadas; `CoberturaVisitas` arma «Visitas por atender»; `HistorialFigura` junta los cursos en línea y las visitas de SEFE y del RAF; `CorreoFiguras` personaliza y encola los correos a figuras (`App\Mail\MensajeFigura`). |
| `app/Models` | Modelos. `Scopes/ZonaScope` restringe por zona; `Concerns/RegistraBitacora` anota los cambios; `Bitacora` es el registro de movimientos. |
| `app/Policies` | Quién ve y modifica figuras, eventos y visitas. |
| `app/Filament/Pages` | Pantallas a la medida: tablero, balance, comparativo, reporte de avances, etc. |
| `app/Filament/Resources` | Listados y formularios. |
| `app/Filament/Widgets` | Widgets del tablero. |
| `app/Filament/Concerns` | `SoloDireccion` (pantallas exclusivas), `FiltraAvance` y `WidgetDeAvance` (zona forzada fuera de la Dirección). |
| `app/Support` | `FormatosImportacion` (columnas y plantillas), `Carga` (subida y manejo de errores de importación), `Texto` (limpieza), `Periodo`, `Paleta` (colores). |
| `app/Http/Controllers` | Vistas imprimibles: presentación del balance, lista de asistencia, reporte de avances, guía de observación. |
| `resources/views` | Vistas imprimibles en la raíz; `filament/pages` y `filament/partes` para el panel. |
| `routes/console.php` | Comandos `paef:importar`, `raf:importar`, `raf:reclasificar`, `figuras:importar`, `figuras:sincronizar`, `sefe:direccion` y las tareas programadas. |
| `config/sefe.php` | Tabla de SASA, nombre de la entidad y días que se conserva la bitácora. |

## Decisiones de diseño

- **Una sola fuente de cifras.** Tablero, comparativo, balance, presentación, reportes y Excel llaman a `App\Services\Avance`. Para cambiar qué cuenta, se cambia `Avance::base()` y todo queda igual en todas partes.
- **La zona se aplica en el servidor.**
  - `ZonaScope` filtra `Figura`, `Evento` y `Seguimiento` en cualquier consulta Eloquent hecha con un usuario que no es de la Dirección.
  - Las consultas con `DB::table` (avance) reciben la zona desde `FiltraAvance::zonaId()` o `WidgetDeAvance`, que ignoran lo que envía el navegador.
  - `Avance::balanceDeZona()` quita del balance las demás zonas antes de enviarlo a la vista.
- **Importaciones idempotentes.** El RAF se puede volver a subir sin duplicar. Los cambios se guardan en `raf_cambios`.
- **Formatos en un solo lugar.** `FormatosImportacion::FORMATOS` alimenta la ayuda de cada pantalla de importación, la plantilla del padrón y [manual/importaciones.md](manual/importaciones.md).
- **Bitácora sin dependencias externas.**
  - El trait `RegistraBitacora` escucha `created`, `updated` y `deleted`. Guarda los campos cambiados con su valor anterior y quita los sensibles y los `$hidden`.
  - `Bitacora::sinRegistro()` pausa la anotación durante procesos masivos (`Carga::procesar`, `Clasificador::reclasificar`, sincronización con SASA) y quien llama anota un resumen.
  - Las entradas, salidas e intentos fallidos se escuchan en `AppServiceProvider::configureBitacora()`.
  - Los cambios de rol se anotan en `User::asignarRol()`.
- **Disponibles y vigentes.** `Figura::disponibles()` = activa en SASA y sin estatus operativo en `Figura::NO_DISPONIBLE`; es la condición para programar, invitar, enviar correos e inscribirse a jornadas. `Figura::vigentes()` agrega que, en los roles que trae SASA, la figura esté en el padrón (no solo en el RAF); la usa Qué programar. El estatus operativo nunca lo toca la importación, salvo para cerrar una «baja por tramitar» cuando SASA ya registró la baja.
- **Figuras inactivas.** `Figura::retirarDeEventosFuturos()` las quita de los eventos `Programado` con fecha de hoy en adelante. Se llama desde el evento `updated` del modelo (ediciones y la importación) y desde la acción masiva «Marcar como inactivas», que actualiza por consulta. Los eventos pasados y el RAF no se tocan.
- **Tablas con datos combinados.** «Cursos en línea» y «Visitas» de la ficha usan `Table::records()`, así que Filament no aplica alcances ni políticas. Solo leen datos de la figura dueña, que la página ya autorizó; por eso desactivan `recordAction` (el relation manager espera modelos).
- **Avisos ocultos.** `avisos_ocultos` guarda, por aviso de «Pendientes del RAF», el id de cada evento (o rol) que Dirección dio por visto. `PendientesRaf::vigentes($aviso)` aplica `AvisoOculto::sinOcultos()` y es lo que cuentan el panel y la alerta del Tablero (`Problematicas`). Se oculta por id y no por fecha: lo que entra después sigue avisándose. No afecta `Avance` ni las metas.
- **Identidad configurable.** `Apariencia::identidad()` devuelve logotipo, ícono, institución, estado y los cargos que firman el reporte de avances (caché `sefe.identidad.v2`; las URL se arman en cada petición). Sin registro usa `Apariencia::IDENTIDAD` (`public/images/…`). El panel la toma en `brandLogo()` y `favicon()` como closures; `partials/head` y `layouts/jornada` también. «Estado de …» sale de `Apariencia::ambitoEstatal()`.
- **`/jornada` siempre en claro.** `partials/head` recibe `soloClaro` y, en lugar de `@fluxAppearance`, define `window.Flux.applyAppearance` para quitar `dark`. Así la tarjeta blanca no hereda el texto claro del modo oscuro.
- **Correo en cola.** `MensajeFigura` implementa `ShouldQueue` (3 intentos). Si no hay worker permanente, `queue:work --stop-when-empty` corre cada minuto desde el programador (`sefe.cola_por_cron`).
- **Formato de visitas y reuniones.** `SeguimientoDocumentoController` (ruta `filament.admin.seguimiento-documento`) usa `guia-observacion` para visitas y `registro-reunion` para reuniones; con `?word=1` sirve el mismo HTML como `.doc`. Quiénes más participaron se guardan en `seguimientos.participantes` (JSON `[{tipo, nombre, cargo}]`, tipos en `Seguimiento::PARTICIPANTES`) y se pintan con `partials/seguimiento/participantes`.
- **Documentos sin dependencias.** El reporte de avances en Word es HTML servido como `.doc`. Las vistas imprimibles usan CSS de impresión, para que el navegador las guarde como PDF.

## Tareas programadas

Requieren `* * * * * cd /ruta && php artisan schedule:run` en el cron del servidor.

| Hora | Tarea |
|---|---|
| 03:15 | `model:prune` de la bitácora (borra lo que pasa de `sefe.bitacora_dias`). |
| 05:40 | `figuras:sincronizar`, solo si `SASA_HOST` está configurado. |
| Cada minuto | `queue:work --stop-when-empty` para despachar los correos, si `SEFE_COLA_POR_CRON` no es `false`. |

## Pruebas y calidad

```bash
php artisan test --compact                   # suite completa
php artisan test --compact --filter=Bitacora # una parte
vendor/bin/pint --dirty --format agent       # formato
vendor/bin/phpstan analyse                   # análisis estático
```

**Pruebas**

- Están en `tests/Feature/Formacion` y heredan de `FormacionTestCase`, que siembra los catálogos.
- `reporteRaf()` genera un reporte RAF mínimo con personas ficticias y `excel()` arma libros de prueba.
- Las pruebas corren en SQLite en memoria.

**Análisis estático**

- No se agregan ignores ni entradas nuevas al baseline.
- Si una corrección deja entradas sin uso, se regenera con `--generate-baseline` y se revisa que el diff solo quite líneas.

## Datos personales

- El sistema guarda RFC, CURP, teléfonos y correos.
- Los archivos importados van al disco `local`, que es privado.
- `datos_sasa` se guarda cifrado con `APP_KEY`.
- La bitácora excluye contraseñas, tokens, doble factor y `datos_sasa`.
- La página pública de la jornada no revela si un RFC existe y limita los intentos.
