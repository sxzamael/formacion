<?php

namespace App\Support;

use App\Models\CoordinacionZona;
use App\Models\RolOperativo;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Qué debe traer cada archivo que se importa. Es la misma fuente para la ayuda de cada pantalla de importación,
 * la plantilla descargable y docs/manual/importaciones.md: si cambia un importador, se actualiza aquí.
 *
 * Los encabezados se comparan sin importar mayúsculas, acentos, espacios ni guiones.
 */
final class FormatosImportacion
{
    /**
     * @var array<string, array{titulo: string, origen: string, columnas: list<array{0: string, 1: bool, 2: string}>, notas: list<string>, plantilla: bool}>
     */
    public const FORMATOS = [
        'figuras' => [
            'titulo' => 'Padrón de figuras',
            'origen' => 'Exportación de figuras operativas de SASA (Power BI o base de Acreditación), la relación de PVS de una convocatoria o el libro BD FORMACIÓN. Para altas propias usa la plantilla.',
            'columnas' => [
                ['RFC', true, 'Llave de la figura. 10 a 13 caracteres. También se acepta CRFC.'],
                ['CURP', false, 'Necesaria para que la figura se inscriba sola a las jornadas en línea.'],
                ['PATERNO', false, 'Apellido paterno. Si no hay columnas de apellidos se usa NOMBRE como nombre completo.'],
                ['MATERNO', false, 'Apellido materno.'],
                ['NOMBRE', false, 'Nombre(s). En la relación de PVS, el nombre completo. Sin nombre se muestra el RFC.'],
                ['SEXO', false, 'H o M.'],
                ['TELEFONO', false, 'Teléfono o celular de contacto.'],
                ['EMAIL', false, 'Correo de contacto. También se acepta CORREO o EMAILPERSONAL.'],
                ['MUNICIPIO', false, 'Nombre del municipio.'],
                ['LOCALIDAD', false, 'Nombre de la localidad.'],
                ['CZ', true, 'Coordinación de zona: número (1 a 5, 0 = Oficinas Estatales) o nombre, como en el catálogo.'],
                ['IDROL', false, 'Clave numérica del rol en el RAF (155, 1, 3…). Ver la hoja «Roles» de la plantilla. Define en qué renglón del PAEF cuenta la figura.'],
                ['DESCROL', false, 'Nombre del rol; se usa si no viene IDROL.'],
                ['FREGISTRO', false, 'Fecha de alta como figura (dd/mm/aaaa).'],
                ['DESCSITUACION', false, 'Situación en SASA. Si dice baja, inactiva, suspendida o cancelada, la figura queda inactiva.'],
                ['DOMICILIO', false, 'Calle y número. En SASA llega como CALLE + NEXTERIOR o cDomicilio + cNumExt.'],
                ['COLONIA', false, 'Colonia o asentamiento.'],
                ['CP', false, 'Código postal.'],
                ['MICROREGION', false, 'Microrregión donde trabaja (cDesMRegion en SASA).'],
                ['UNIDAD OPERATIVA', false, 'Unidad operativa (cDesUO en SASA).'],
                ['CIRCULO', false, 'Clave del círculo de estudio que atiende (iCveCE en SASA), con su situación y número de educandos si vienen.'],
                ['MOTIVOSITUACION', false, 'Motivo de la situación (cDesMSituacion en SASA).'],
            ],
            'notas' => [
                'El renglón de encabezados debe tener al menos RFC y CZ, y puede estar en cualquiera de los primeros 10 renglones: las exportaciones de SASA traen título arriba.',
                'Si la figura ya existe (mismo RFC) se actualiza; si viene de SASA, sus datos tienen preferencia sobre los de una relación en Excel.',
                'Del libro BD FORMACIÓN también se toman las constancias de las jornadas (hoja JORNADAS) y la encuesta de cursos de interés.',
                'Si el archivo no trae DESCSITUACION, la figura conserva su estatus: una relación vieja no reactiva a quien ya es baja.',
                'Si un RFC viene repetido gana el renglón activo y, entre iguales, el del rol más reciente; lo que le falte se completa con los otros renglones.',
                'El volcado completo de SASA (hojas «SASA PowerBI» y «DB Acreditación») se lee entero: de cada hoja se toma lo que traiga y se combina por RFC. Las columnas que son solo claves numéricas se ignoran si existe su descripción.',
                'También se reconocen sin cambiarles el nombre: fNacimiento, iNumHijos, cDesSubProyecto, cIdenDepen, cDesVincula, fRol y fSituacion.',
            ],
            'plantilla' => true,
        ],
        'raf' => [
            'titulo' => 'Reporte del RAF',
            'origen' => 'Reporte de eventos y participantes descargado del RAF (Registro y Acreditación de la Formación), del mes o acumulado del año, sin modificar.',
            'columnas' => [
                ['ClaveEvento', true, 'Clave única del evento (CZ-17-01-001-26). Con ella se evita duplicar.'],
                ['Nombre del evento', true, 'Con este nombre se clasifica en un tema del PAEF (Reglas de clasificación). También llega como «Column1».'],
                ['TipoEvento', true, 'Curso, Taller, Reunión… Algunas reglas lo usan.'],
                ['FechaInicio', false, 'dd/mm/aaaa.'],
                ['FechaFin', true, 'dd/mm/aaaa. Define el mes y el trimestre en que cuenta.'],
                ['Status', true, '1 = abierto, 2 = cerrado. Solo cuentan los eventos cerrados.'],
                ['icvecz', false, 'Zona que organizó el evento.'],
                ['crfc', false, 'RFC de quien impartió; alimenta «Actividad de formadores».'],
                ['RfcParticipante', true, 'RFC de la figura que participó.'],
                ['nombreParticipante, paternoParticipante, maternoParticipante', false, 'Nombre de la figura; se usa para darla de alta si no está en el padrón.'],
                ['icveczParticipante', false, 'Zona de la figura. Las metas se cuentan en esta zona, no en la que organizó.'],
                ['idTipoRolParticipante', false, '1 = figura solidaria/PVS, 2 = personal administrativo.'],
                ['idRolParticipante', true, 'Rol de la figura: define el renglón del PAEF en que cuenta (Administración → Roles del RAF).'],
                ['rolParticipante', false, 'Nombre del rol; con él se dan de alta roles nuevos.'],
                ['aprobado', true, '1 = acreditó. Solo cuenta para las metas quien aprobó.'],
                ['fmodifica', false, 'Fecha de última modificación en el RAF; un archivo más viejo no sobreescribe datos más nuevos.'],
            ],
            'notas' => [
                'Se puede importar el reporte del mes o el acumulado: lo que ya está cargado no se repite y los cambios quedan en el historial.',
                'Quien deja de aparecer en un evento ya importado deja de contar, pero no se borra.',
                'Después de importar, revisa «Pendientes del RAF»: roles sin renglón, eventos sin tema, eventos sin cerrar y cerrados sin lista.',
                'No hace falta plantilla: el archivo se sube tal como lo entrega el RAF.',
            ],
            'plantilla' => false,
        ],
        'paef' => [
            'titulo' => 'Anexo 1 del PAEF',
            'origen' => 'Anexo 1 «Formato PAEF» que la Dirección Nacional envía cada año, con las metas por trimestre.',
            'columnas' => [
                ['Hoja NACIONAL', true, 'Metas de los temas nacionales.'],
                ['Hoja ESTATAL', true, 'Metas de los temas estatales.'],
                ['Hoja ACOMP…', true, 'Acciones de acompañamiento: reuniones de balance y visitas de seguimiento.'],
                ['Hoja ECE', false, 'Certificación en estándares de competencia (meta anual).'],
                ['Renglón «1ER TRIMESTRE … 4TO TRIMESTRE»', true, 'Debajo del nombre de cada tema; así se ubican sus columnas.'],
                ['Renglones de figuras', true, 'Uno por renglón del PAEF (PVS que apoya en asesoría…, Técnicos docentes…) hasta el renglón TOTAL.'],
            ],
            'notas' => [
                'El ejercicio se toma del archivo; si no lo encuentra, escríbelo al importar.',
                'Si el año ya existe se reemplazan sus metas estatales. Las metas ya repartidas por zona se conservan.',
                'Al terminar compara contra la hoja de resumen y avisa si algún total no coincide.',
                'No hay plantilla: se usa el formato oficial sin modificar su estructura.',
            ],
            'plantilla' => false,
        ],
    ];

    /** Plantilla del padrón con instrucciones y los catálogos de zonas y roles para copiar las claves. */
    public static function plantillaFiguras(): StreamedResponse
    {
        $formato = self::FORMATOS['figuras'];
        $libro = new Spreadsheet;
        $hoja = $libro->getActiveSheet()->setTitle('Figuras');
        $hoja->fromArray([array_column($formato['columnas'], 0)]);
        $hoja->getStyle([1, 1, count($formato['columnas']), 1])->getFont()->setBold(true);
        foreach (array_keys($formato['columnas']) as $i) {
            $hoja->getColumnDimensionByColumn($i + 1)->setAutoSize(true);
        }
        $hoja->freezePane('A2');

        $ayuda = $libro->createSheet()->setTitle('Instrucciones');
        $ayuda->fromArray([['Columna', 'Obligatoria', 'Qué poner'], ...array_map(fn (array $c) => [$c[0], $c[1] ? 'Sí' : 'No', $c[2]], $formato['columnas']), [], ...array_map(fn (string $n) => [$n], $formato['notas'])]);
        $ayuda->getStyle('A1:C1')->getFont()->setBold(true);
        $ayuda->getColumnDimension('A')->setWidth(18);
        $ayuda->getColumnDimension('C')->setWidth(100);

        $zonas = $libro->createSheet()->setTitle('Zonas');
        $zonas->fromArray([['CZ', 'Nombre'], ...collect(CoordinacionZona::opciones())->map(fn ($nombre, $id) => [$id, $nombre])->values()->all()]);
        $roles = $libro->createSheet()->setTitle('Roles');
        $roles->fromArray([['IDROL', 'Rol'], ...RolOperativo::where('id_tipo_rol', 1)->orderBy('id_rol')->get(['id_rol', 'nombre'])->map(fn (RolOperativo $r) => [$r->id_rol, $r->nombre])->all()]);
        foreach ([$zonas, $roles] as $catalogo) {
            $catalogo->getStyle('A1:B1')->getFont()->setBold(true);
            $catalogo->getColumnDimension('B')->setAutoSize(true);
        }
        $libro->setActiveSheetIndex(0);

        return response()->streamDownload(fn () => (new Xlsx($libro))->save('php://output'), 'Plantilla padrón de figuras.xlsx');
    }
}
