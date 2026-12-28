# Manual del Sistema de Seguimiento a la Formación (SEFE)

Instituto Estatal de Educación para Adultos de Morelos · Dirección de Servicios Educativos (DSE).

El SEFE reúne en un solo lugar el Programa Anual Estatal de Formación (PAEF), lo que reporta el RAF, el padrón de figuras educativas y el trabajo de campo: la agenda, las visitas y las reuniones. Con eso calcula el avance de cada coordinación de zona.

## Contenido

| Documento | Para qué sirve |
|---|---|
| [Roles y acceso](roles-y-acceso.md) | Quién ve qué y quién puede modificar qué |
| [Programa anual](programa-anual.md) | PAEF, metas por zona, balance mensual, metas y avance, reporte de avances, tablero |
| [RAF](raf.md) | Importar el reporte, clasificar eventos por tema y revisar los pendientes |
| [Figuras educativas](figuras.md) | Padrón, perfil, control por figura, figuras con formación y sin participación |
| [Operación](operacion.md) | Qué programar, agenda, visitas con la guía de observación, visitas por atender, reuniones y actividad de formadores |
| [Jornadas en línea](jornadas.md) | Inscripción de las figuras y solicitudes a la Dirección Nacional |
| [Administración](administracion.md) | Catálogos, usuarios, apariencia y bitácora de movimientos |
| [Importaciones](importaciones.md) | Columnas que debe traer cada archivo y plantillas |
| [Documentación técnica](../tecnico.md) | Instalación, estructura del código, comandos y pruebas |

## Reglas que aplican en todo el sistema

1. **Qué cuenta como participación.** Se cuenta un registro del RAF que esté vigente, en un evento cerrado (Status 2), con la persona aprobada (aprobado = 1) y con RFC. Los eventos abiertos, las personas no aprobadas y quien salió del evento no cuentan.
2. **En qué zona cuenta.** Cuenta en la zona de la figura formada, no en la que organizó el evento. Si una figura de Cuautla toma un curso que organizó Cuernavaca, el avance es de Cuautla.
3. **En qué renglón y tema cuenta.**
   - El renglón del PAEF sale del rol de la persona en el RAF (Administración → Roles operativos).
   - El tema sale del nombre del evento, según las reglas de clasificación.
   - Un evento sin tema, o una persona con un rol sin renglón, no cuenta hasta que se corrija.
4. **En qué periodo cuenta.** Por la fecha en que concluyó el evento (FechaFin): de ahí salen el mes y el trimestre.
5. **Avance efectivo.** Por cada casilla tema × renglón se toma lo menor entre lo realizado y la meta. Formar de más a un rol no cubre lo que le falta a otro.
6. **Semáforo.** Compara el avance con lo esperado a la fecha del último evento cerrado del RAF (meses transcurridos del periodo ÷ meses del periodo):
   - verde: va al ritmo o mejor;
   - amarillo: está por debajo, pero a menos de una quinta parte;
   - rojo: va más atrás.

   Con daltonismo activado en Apariencia, los colores cambian a azul, amarillo y naranja.

## Glosario

- **PAEF**: Programa Anual Estatal de Formación. Su Anexo 1 trae las metas por tema, renglón y trimestre.
- **Renglón del PAEF**: tipo de figura en las metas, por ejemplo «PVS que apoya en asesoría educativa hispanohablante» o «Personas técnicas docentes».
- **Tema**: acción formativa del PAEF, que puede ser nacional, estatal, de acompañamiento (reuniones de balance y visitas) o de certificación (ECE).
- **RAF**: Registro y Acreditación de la Formación. El sistema nacional donde se capturan los eventos y sus participantes.
- **SASA**: sistema de donde sale el padrón de figuras operativas.
- **CZ**: coordinación de zona. La 0 son las Oficinas Estatales.
