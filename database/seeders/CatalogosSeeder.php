<?php

namespace Database\Seeders;

use App\Enums\RolUsuario;
use App\Models\CatalogoRaf;
use App\Models\CoordinacionZona;
use App\Models\Curso;
use App\Models\FiguraPaef;
use App\Models\ReglaClasificacion;
use App\Models\RolOperativo;
use App\Models\TemaPaef;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/** Catálogos tomados del PAEF 2026, los criterios de integración y el catálogo de criterios RAF 2026. */
class CatalogosSeeder extends Seeder
{
    public function run(): void
    {
        foreach (RolUsuario::cases() as $rol) {
            Role::findOrCreate($rol->value);
        }

        foreach ([0 => 'OFICINAS ESTATALES', 1 => 'CUERNAVACA', 2 => 'YAUTEPEC', 3 => 'CUAUTLA', 4 => 'JOJUTLA', 5 => 'EMILIANO ZAPATA'] as $id => $nombre) {
            CoordinacionZona::firstOrCreate(['id' => $id], ['nombre' => $nombre]);
        }

        // clave => [nombre, curso, reunión, visita, presencial, asesoría]  (tabla de la pág. 10 de los criterios de integración)
        $figuras = [
            'asesoria_hh' => ['PVS que apoya en asesoría educativa hispanohablante', 1, 1, 1, 1, 1],
            'asesoria_bil' => ['PVS que apoya en asesoría bilingüe', 1, 1, 1, 1, 1],
            'formacion_hh' => ['PVS que apoya en la formación hispanohablante', 1, 1, 1, 1, 0],
            'formacion_bil' => ['PVS que apoya en la formación bilingüe', 1, 1, 1, 1, 0],
            'otras_pvs' => ['Otras figuras PVS', 1, 0, 0, 0, 0],
            'aliadas' => ['Personas voluntarias de Instituciones Aliadas', 1, 0, 0, 0, 0],
            'personal_cz' => ['Personal en Coordinación de zona', 1, 1, 0, 0, 0],
            'personal_ie' => ['Personal en Instituto Estatal', 1, 1, 1, 0, 0],
            'tecnico' => ['Personas Técnicas docentes', 1, 1, 1, 0, 0],
        ];
        $grupos = ['aliadas' => 'voluntarias', 'tecnico' => 'tecnicos', 'personal_cz' => 'personal', 'personal_ie' => 'personal'];
        $orden = 0;
        $idFigura = [];
        foreach ($figuras as $clave => $f) {
            $idFigura[$clave] = FiguraPaef::firstOrCreate(['clave' => $clave], [
                'nombre' => $f[0], 'grupo' => $grupos[$clave] ?? 'pvs', 'requiere_curso' => $f[1], 'requiere_reunion' => $f[2], 'requiere_visita' => $f[3],
                'requiere_presencial' => $f[4], 'es_asesoria' => $f[5], 'orden' => ++$orden,
            ])->id;
        }

        // [tipo de rol, id de rol RAF, nombre, renglón del PAEF]
        foreach ([
            [1, 1, 'TECNICO DOCENTE', 'tecnico'],
            [1, 3, 'ASESOR EDUCATIVO', 'aliadas'],
            [1, 34, 'COORDINADOR DE ZONA', 'personal_cz'],
            [1, 35, 'RESPONSABLE DE INFORMÁTICA EN COORDINACIÓN DE ZONA', 'personal_cz'],
            [1, 36, 'RESPONSABLE DE ACREDITACIÓN EN COORDINACIÓN DE ZONA', 'personal_cz'],
            [1, 40, 'PERSONAL EN INST ESTATAL / DELEG', 'personal_ie'],
            [1, 41, 'PERSONAL EN COORDINACIÓN DE ZONA', 'personal_cz'],
            [1, 46, 'RESPONSABLE DE SERVICIOS EDUCATIVOS EN INST ESTATAL / DELEG', 'personal_ie'],
            [1, 108, 'ALFA - ASESOR EDUCATIVO', 'aliadas'],
            [1, 153, 'PVS QUE APOYA EN LOS SERVICIOS EDUCATIVOS EN PLAZA COMUNITARIA', 'otras_pvs'],
            [1, 155, 'PVS QUE APOYA EN ASESORIA EDUCATIVA HISPANOHABLANTE', 'asesoria_hh'],
            [1, 157, 'PVS QUE APOYA EN LA APLICACION DE EXAMENES', 'otras_pvs'],
            [1, 158, 'PVS QUE APOYA EN LA FORMACION', 'formacion_hh'],
            [1, 160, 'PVS QUE APOYA EN LOS PROCESOS DE CONTROL ESCOLAR', 'otras_pvs'],
            [1, 161, 'PVS QUE APOYA COMO OPERATIVO TERRITORIAL', 'otras_pvs'],
            [1, 162, 'PVS QUE APOYA LOS SERV EDUCA EN PLAZA COMUNITARIA', 'otras_pvs'],
            [1, 166, 'PVS QUE APOYA EN EL MONITOREO Y ATENCION A DISTANCIA', 'otras_pvs'],
            [2, 1, 'ADMINISTRATIVO', 'personal_ie'],
        ] as [$tipo, $rol, $nombre, $clave]) {
            $rolOperativo = RolOperativo::firstOrCreate(['id_tipo_rol' => $tipo, 'id_rol' => $rol], ['nombre' => $nombre, 'figura_paef_id' => $idFigura[$clave]]);

            // El padrón crea los roles que no conoce sin renglón del PAEF; aquí se completa sin pisar lo que ya se ajustó.
            if ($rolOperativo->figura_paef_id === null) {
                $rolOperativo->update(['figura_paef_id' => $idFigura[$clave]]);
            }
        }

        // [código, nombre, corto, apartado, acción, con meta, patrón del encabezado en el Anexo 1]
        $orden = 0;
        $tema = [];
        foreach ([
            ['N00', 'Inducción (sin columna en el PAEF)', 'Inducción', 'nacional', 'curso', false, null],
            ['N01', 'Formación Inicial Convocatoria de ingreso de PVS (cuadernillo de autoformación)', 'Inicial convocatoria PVS', 'nacional', 'curso', true, 'CONVOCATORIA'],
            ['N02', 'Formación Inicial Alfabetización para el Bienestar para personal institucional y voluntario del INEA', 'Alfabetización personal INEA', 'nacional', 'curso', true, 'ALFABETIZACION.*PERSONAL INSTITUCIONAL'],
            ['N03', 'Formación Inicial Alfabetización para el Bienestar para Instituciones Aliadas', 'Alfabetización Inst. Aliadas', 'nacional', 'curso', true, 'INSTITUCIONES ALIADAS'],
            ['N04', 'Curso en línea Nombrando y contando al mundo', 'Nombrando y contando', 'nacional', 'curso', true, 'NOMBRANDO'],
            ['N05', 'Cursos en línea ofertados por la Dirección Académica', 'Cursos en línea', 'nacional', 'curso', true, 'CURSOS EN LINEA'],
            ['N06', 'Formación Inicial y Continua para la Alfabetización Indígena Bilingüe', 'Alfabetización indígena', 'nacional', 'curso', true, 'INDIGENA'],
            ['E01', 'Campos formativos: Pensamiento matemático', 'Pensamiento matemático', 'estatal', 'curso', true, 'PENSAMIENTO MATEMATICO'],
            ['E02', 'Campos formativos: Lengua y Comunicación', 'Lengua y Comunicación', 'estatal', 'curso', true, 'LENGUA Y COMUNICACION'],
            ['E03', 'Campos formativos: Vida y Comunidad', 'Vida y Comunidad', 'estatal', 'curso', true, 'VIDA Y COMUNIDAD'],
            ['E04', 'Campos formativos: Ejes diversificados', 'Ejes diversificados', 'estatal', 'curso', true, 'DIVERSIFICADOS'],
            ['E05', 'Fortalecimiento del modelo educativo MEV AprendeINEA', 'MEV AprendeINEA', 'estatal', 'curso', true, 'MEV'],
            ['E06', 'Reforzamiento de la Alfabetización', 'Reforzamiento alfabetización', 'estatal', 'curso', true, 'REFORZAMIENTO'],
            ['E07', 'Uso de las TICCAD', 'TICCAD', 'estatal', 'curso', true, 'TICCAD'],
            ['E08', 'Formación en las actividades específicas de cada rol', 'Actividades de cada rol', 'estatal', 'curso', true, 'ACTIVIDADES ESPECIFICAS'],
            ['E09', 'Grupos prioritarios y discapacidad', 'Grupos prioritarios', 'estatal', 'curso', true, 'GRUPOS PRIORITARIOS'],
            ['A01', 'Reuniones de balance y análisis', 'Balance y análisis', 'acompanamiento', 'reunion', true, 'BALANCE'],
            ['A02', 'Visitas de seguimiento a círculos de estudio', 'Visitas de seguimiento', 'acompanamiento', 'visita', true, 'VISITAS'],
            ['C01', 'EC0076 Evaluación de la competencia de candidatos con base en Estándares de Competencia', 'EC0076', 'certificacion', 'curso', true, 'EC0076'],
            ['C02', 'EC0217.01 Impartición de cursos de formación del capital humano de manera presencial grupal', 'EC0217.01', 'certificacion', 'curso', true, 'EC0217'],
            ['C03', 'EC0120.01 Promoción de la lectura', 'EC0120.01', 'certificacion', 'curso', true, 'EC0120'],
            ['C04', 'EC1454 Asesoría para facilitar procesos educativos dirigidos a personas jóvenes y adultas', 'EC1454', 'certificacion', 'curso', true, 'EC1454'],
            ['C05', 'EC1455 Promoción y seguimiento de los servicios educativos dirigidos a personas jóvenes y adultas', 'EC1455', 'certificacion', 'curso', true, 'EC1455'],
        ] as [$codigo, $nombre, $corto, $apartado, $accion, $conMeta, $patron]) {
            $tema[$codigo] = TemaPaef::firstOrCreate(['codigo' => $codigo], [
                'nombre' => $nombre, 'nombre_corto' => $corto, 'apartado' => $apartado, 'accion' => $accion,
                'con_meta' => $conMeta, 'patron_excel' => $patron, 'orden' => ++$orden,
            ])->id;
        }

        foreach ([
            ['Nombrando y contando al mundo', 'Nombrando', 'NOMBRANDO Y CONTANDO', 'N04'],
            ['El INEA y su modelo educativo', 'INEA y modelo', 'SU MODELO EDUCATIVO', 'N05'],
            ['Promoción de los servicios educativos', 'Promoción', 'PROMOCION DE LOS SERV', 'N05'],
            ['Habilidades pedagógicas y acompañamiento educativo', 'Habilidades ped.', 'HABILIDADES PEDAG', 'N05'],
            ['Intervención educativa y social', 'Intervención', 'INTERVENCION EDUCATIVA', 'N05'],
            ['Pensamiento matemático 1', 'Pens. matemático', 'PENSAMIENTO MATEMATICO', 'N05'],
            ['Formándome para formar', 'Formándome', 'FORMANDOME', 'N05'],
            ['La educación como un derecho humano', 'Derecho humano', 'DERECHO HUMANO|COMO UN DH', 'N05'],
            ['Educadores para la paz', 'Paz', 'EDUCADORES PARA LA PAZ', 'N05'],
            ['Construyéndonos en igualdad', 'Igualdad', 'CONSTRUYENDONOS EN IGUALDAD', 'N05'],
            ['Personas tutoras de cursos en línea', 'Tutoras', 'PERSONAS TUTORAS', 'N05'],
        ] as $k => [$nombre, $corto, $patron, $cod]) {
            Curso::firstOrCreate(['nombre' => $nombre], ['nombre_corto' => $corto, 'patron' => $patron, 'tema_paef_id' => $tema[$cod], 'orden' => $k + 1]);
        }
        Curso::olvidar();

        // Se evalúan en orden sobre el nombre normalizado; gana la primera que coincida.
        if (ReglaClasificacion::count() === 0) {
            $prioridad = 0;
            foreach ([
                ['EC ?0076', 'C01'], ['EC ?0217', 'C02'], ['EC ?0120', 'C03'], ['EC ?1454', 'C04'], ['EC ?1455', 'C05'],
                ['VISITA', 'A02', null, 'Va antes que el prefijo: hay visitas capturadas como A1'],
                ['REUNION.*(BA?LANCE|ANALISIS)', 'A01'],
                ['GRUPOS PRIORI?T|DISCAPACIDAD|LENGUA DE SENAS|LENGU ADE SENAS', 'E09', null, 'Va antes que el prefijo: hay eventos capturados como E08'],
                ['^E ?0?1\b', 'E01'], ['^E ?0?2\b', 'E02'], ['^E ?0?3\b', 'E03'], ['^E ?0?4\b', 'E04'], ['^E ?0?5\b', 'E05'],
                ['^E ?0?6\b', 'E06'], ['^E ?0?7\b', 'E07'], ['^E ?0?8\b', 'E08'], ['^E ?0?9\b', 'E09'],
                ['^A ?0?1\b', 'A01'], ['^A ?0?2\b', 'A02'],
                ['^INDUCCION (PARA|AL)', 'N00'],
                ['INSTITUCIONES ALIADAS|USICAM', 'N03'],
                ['PERSONAS VOLUNTARIAS CON SUBSIDIO|PVS PARA LA CONVOCATORIA|^N ?0?1\b', 'N01'],
                ['^REFUERZO|REFORZAMIENTO', 'E06'],
                ['NOMBRANDO Y CONTANDO', 'N04'],
                ['^N ?0?2\b', 'N02'], ['^N ?0?3\b', 'N03'],
                ['HABILIDADES PEDAGOGICAS|INE+A Y SU MODELO|CURSO EN LINEA|PERSONAS TUTORAS|EDUCADORES PARA LA PAZ|DERECHO HUMANO|INTERVENCION EDUCATIVA|PROMOCION DE LOS SERVICIOS|FORMANDOME PARA|CONSTRUYENDONOS EN IGUALDAD|VIOLENCIA Y EQUIDAD|INMUJERES', 'N05'],
                ['PENSAMIENTO MATEMATICO', 'N05', 'Autoformación', 'La autoformación de este tema es el curso en línea nacional'],
                ['^N ?0?[4-7]\b', 'N05'],
                ['LENGUA INDIGENA|\bAIB\b|FORMACION NIVEL [1-4]', 'N06'],
                ['FORMACION INICIAL|ACCIONES DE ALFABETIZACION|PVS DE NUEVO INGRESO', 'N02'],
                ['\bMEV\b|MODELO EDUCA|APRENDE ?INEA', 'E05'],
                ['TICCAD|CODIGO QR|INTELIGENCIA ARTIFICIAL', 'E07'],
                ['ACTIVIDADES ESPECIFICAS', 'E08'],
                ['PENSAMIENTO MATEMATICO|ALGEBRA|BINOMIOS|ARITMETICA|LOS NUMEROS EN', 'E01'],
                ['LENGUA(JE)? Y COMUNICACION|COMPRENSION (LECTORA|DE TEXTOS)|CLUBES DE LECTURA', 'E02'],
                ['VIDA Y COMUNIDAD', 'E03'],
                ['DIVERSIFICAD|AGUAS CON LAS ADICCIONES', 'E04'],
            ] as $r) {
                ReglaClasificacion::create([
                    'prioridad' => $prioridad += 10, 'patron' => $r[0], 'tema_paef_id' => $tema[$r[1]],
                    'tipo_evento' => $r[2] ?? null, 'nota' => $r[3] ?? null,
                ]);
            }
        }

        $mod = 'Modelos, habilidades pedagógicas y sujetos educativos';
        $alfa = 'Alfabetización en español';
        $ciu = 'Ciudadanía y temas de la vida y el trabajo';
        $len = 'Lengua y comunicación(español)';
        $ind = 'Lengua indígena y español como segunda lengua';
        $mix = 'Mixta (Presencial-a distancia)';
        $bal = 'Reunión de balance en CZ';
        $auto = 'Autoformación';
        $dis = 'A distancia';
        $pre = 'Presencial';
        // [nombre oficial, etapa, tipo, temática, horas, sesiones, modalidad, tema PAEF, requiere formador]
        foreach ([
            ['INDUCCION PARA PERSONAS VOLUNTARIAS Y PERSONAL INSTITUCIONAL', 'Inducción', 'Curso', $mod, 3, 1, $pre, 'N00', 1],
            ['INDUCCION PARA PERSONAS VOLUNTARIAS DE INSTITUCIONES ALIADAS', 'Inducción', 'Curso', $mod, 3, 1, $pre, 'N00', 1],
            ['FORMACION INICIAL PARA PERSONAS VOLUNTARIAS CON SUBSIDIO PVS PARA LA CONVOCATORIA', 'Inicial', $auto, $mod, 6, 1, $auto, 'N01', 0],
            ['PROMOTORIA Y ASESORIA PARA VOLUNTARIOS DE INSTITUCIONES ALIADAS', 'Inicial', 'Curso', $mod, 6, 1, $pre, 'N03', 1],
            ['CURSO EN LINEA NOMBRANDO Y CONTANDO 2025 AL MUNDO PARA PVS Y PERSONAL INSTITUCIONAL', 'Inicial', $auto, $alfa, 16, 8, $dis, 'N04', 0],
            ['CURSO EN LINEA NOMBRANDO Y CONTANDO AL MUNDO 2025 PARA PERSONAS VOLUNTARIAS DE INSTITUCIONES ALIADAS', 'Inicial', $auto, $alfa, 16, 8, $dis, 'N03', 0],
            ['TALLER NOMBRANDO Y CONTANDO AL MUNDO 2025 PARA PVS Y PERSONAL INSTITUCIONAL', 'Inicial', 'Taller', $alfa, 16, 3, $pre, 'N02', 1],
            ['TALLER NOMBRANDO Y CONTANDO AL MUNDO 2025 PARA VOLUNTARIOS DE INSTITUCIONES ALIADAS', 'Inicial', 'Taller', $alfa, 16, 3, $pre, 'N03', 1],
            ['REFORZAMIENTO DE LA ALFABETIZACION', 'Continua', 'Taller', $mod, null, null, $pre, 'E06', 1],
            ['MEV APRENDEINEA PARA LAS PVS Y PERSONAL INSTITUCIONAL', 'Continua', 'Taller', $mod, null, null, $pre, 'E05', 1],
            ['CURSO EN LINEA HABILIDADES PEDAGOGICAS Y ACOMPANAMIENTO EDUCATIVO', 'Continua', 'Curso', $mod, 10, 5, $dis, 'N05', 0],
            ['CURSO EN LINEA EL INEA Y SU MODELO EDUCATIVO', 'Continua', 'Curso', $mod, 10, 5, $dis, 'N05', 0],
            ['CURSO EN LINEA PERSONAS TUTORAS DE CURSOS EN LINEA', 'Continua', 'Curso', "Uso de las TIC's en enseñanza aprendizaje", 6, 3, $dis, 'N05', 0],
            ['CURSO EN LINEA EDUCADORES PARA LA PAZ', 'Continua', 'Curso', $ciu, 10, 5, $dis, 'N05', 0],
            ['CURSO EN LINEA LA EDUCACION COMO UN DERECHO HUMANO', 'Continua', 'Curso', $ciu, 10, 5, $dis, 'N05', 0],
            ['CURSO EN LINEA INTERVENCION EDUCATIVA Y SOCIAL', 'Continua', 'Curso', $mod, 12, 6, $dis, 'N05', 0],
            ['CURSO EN LINEA PROMOCION DE LOS SERVICIOS EDUCATIVOS', 'Continua', 'Curso', 'Proyectos estratégicos', 10, 5, $dis, 'N05', 0],
            ['CURSO EN LINEA PENSAMIENTO MATEMATICO 1', 'Continua', 'Curso', 'Matemáticas', 20, 10, $dis, 'N05', 0],
            ['CURSO EN LINEA FORMANDOME PARA FORMAR', 'Continua', 'Curso', $mod, 12, 6, $dis, 'N05', 0],
            ['FORMACION NIVEL 1 LECTURA Y ESCRITURA EN LENGUA INDIGENA MEJORANDO MIS COMPETENCIAS', 'Continua', 'Taller', $ind, 24, 3, $pre, 'N06', 1],
            ['FORMACION NIVEL 2 APRENDIZAJE DE LA LECTURA Y ESCRITURA EN LENGUA INDIGENA Y DEL ESPANOL ORAL COMO SEGUNDA LENGUA', 'Continua', 'Taller', $ind, 24, 3, $pre, 'N06', 1],
            ['FORMACION NIVEL 3 FORTALECIMIENTO DEL ESPANOL ORAL Y LA LENGUA INDIGENA ESCRITA', 'Continua', 'Taller', $ind, 24, 3, $pre, 'N06', 1],
            ['FORMACION NIVEL 4 AMPLIANDO NUESTRA COMUNICACION ESCRITA', 'Continua', 'Taller', $ind, 24, 3, $pre, 'N06', 1],
            ['ESCRIBO CON LA COMPUTADORA', 'Continua', 'Taller', 'Alfabetización tecnológica', 16, 2, $pre, 'N06', 1],
            ['PARA SER ALFABETIZADOR DEL AIB', 'Continua', 'Taller', $ind, 24, 2, $pre, 'N06', 1],
            ['LECTURA Y ESCRITURA DE LA LENGUA INDIGENA', 'Continua', 'Taller', $ind, 24, 2, $pre, 'N06', 1],
            ['EL AIB EN EL NIVEL INTERMEDIO Y AVANZADO', 'Continua', 'Taller', $ind, 24, 2, $pre, 'N06', 1],
            ['ESTANDAR CONOCER EC0076 EVALUACION DE LA COMPETENCIA DE CANDIDATOS CON BASE EN ESTANDARES DE COMPETENCIA', 'Continua', 'Taller', $mod, 12, 3, $mix, 'C01', 1],
            ['ESTANDAR CONOCER EC0217 01 IMPARTICION DE CURSOS DE FORMACION DEL CAPITAL HUMANO DE MANERA PRESENCIAL GRUPAL', 'Continua', 'Taller', $mod, 12, 3, $mix, 'C02', 1],
            ['ESTANDAR CONOCER EC0120 01 PROMOCION DE LA LECTURA', 'Continua', 'Taller', $mod, 12, 3, $mix, 'C03', 1],
            ['ESTANDAR CONOCER EC1454 ASESORIA PARA FACILITAR PROCESOS EDUCATIVOS DIRIGIDOS A PERSONAS JOVENES Y ADULTAS', 'Continua', 'Taller', $mod, 12, 3, $mix, 'C04', 1],
            ['CONOCER ESTANDAR EC1455 PROMOCION Y SEGUIMIENTO DE LOS SERVICIOS EDUCATIVOS DIRIGIDOS A PERSONAS JOVENES Y ADULTAS', 'Continua', 'Taller', $mod, 12, 3, $mix, 'C05', 1],
            ['COMO MEJORAR MI ASESORIA', 'Continua', 'Taller', $mod, 16, 2, $pre, null, 1],
            ['MIS COMPETENCIAS BASICAS', 'Continua', 'Taller', $mod, 16, 2, $pre, null, 1],
            ['APOYO A LA COMPRENSION LECTORA CON ENFASIS EN TEXTOS NARRATIVOS', 'Continua', 'Taller', $len, 16, 2, $pre, 'E02', 1],
            ['ESTRATEGIAS DIDACTICAS PARA LA COMPRENSION DE TEXTOS DESCRIPTIVOS', 'Continua', 'Taller', $len, 16, 2, $pre, 'E02', 1],
            ['LOS NUMEROS EN LA VIDA COTIDIANA', 'Continua', 'Taller', 'Matemáticas', null, 2, $pre, 'E01', 1],
            ['LAS OPERACIONES ARITMETICAS BASICAS Y SUS IMPLICACIONES DIDACTICAS', 'Continua', 'Taller', 'Matemáticas', 16, 2, $pre, 'E01', 1],
            ['CUERPO HUMANO SALUD Y NATURALEZA', 'Continua', 'Taller', 'Ciencias', 16, 2, $pre, 'E03', 1],
            ['CIENCIAS SOCIALES', 'Continua', 'Taller', 'Ciencias', 16, 2, $pre, 'E03', 1],
            ['LA FAMILIA TIPOS Y FUNCIONES', 'Continua', 'Taller', $ciu, 16, 2, $pre, 'E04', 1],
            ['LOS JOVENES', 'Continua', 'Taller', $ciu, 16, 2, $pre, 'E04', 1],
            ['LENGUA DE SENAS MEXICANAS NIVEL BASICO', 'Continua', 'Curso', $len, 44, 44, $pre, 'E09', 1],
            ['LENGUA DE SENAS MEXICANAS INTERMEDIO', 'Continua', 'Curso', $len, 44, 44, $pre, 'E09', 1],
            ['CAPACITACION PARA EL USO DEL REGISTRO AUTOMATIZADO DE FORMACION RAF', 'Continua', 'Taller', 'Informática', 3, 1, $dis, 'E08', 1],
            ['CLUBES DE LECTURA ETAPA 1 CAPACITACION INICIAL', 'Continua', 'Taller', $len, 6, 3, $dis, 'E02', 1],
            ['CLUBES DE LECTURA ETAPA 2 CAPACITACION CONTINUA', 'Continua', 'Taller', $len, 6, 3, $dis, 'E02', 1],
            ['CLUBES DE LECTURA ETAPA 3 DIPLOMADO EN MEDIACION LECTORA', 'Continua', 'Taller', $len, 80, 48, $dis, 'E02', 1],
            ['INMUJERES INDUCCION ENTRE MUJERES Y HOMBRES', 'Continua', 'Curso', $ciu, 4, 1, $auto, 'N05', 0],
            ['INMUJERES COMUNICACION INCLUYENTE Y SIN SEXISMO', 'Continua', 'Curso', $ciu, 20, 5, $auto, 'N05', 0],
            ['INMUJERES MASCULINIDADES MODELOS PARA TRANSFORMAR', 'Continua', 'Curso', $ciu, 20, 5, $auto, 'N05', 0],
            ['INMUJERES FAMILIAS Y SEXUALIDADES PREVENCION DEL EMBARAZO EN ADOLESCENTES', 'Continua', 'Curso', $ciu, 20, 5, $auto, 'N05', 0],
            ['REUNION DE BALANCE EDUCATIVO', 'Continua', $bal, $mod, 2, 1, $dis, 'A01', 1],
            ['REUNION DE ANALISIS EN COORDINACION DE ZONA', 'Continua', $bal, $mod, 4, 1, $pre, 'A01', 1],
            ['VISITA DE SEGUIMIENTO A CIRCULOS DE ESTUDIO', 'Continua', $bal, $mod, 2, 1, $pre, 'A02', 1],
        ] as [$nombre, $etapa, $tipo, $tematica, $horas, $sesiones, $modalidad, $cod, $formador]) {
            CatalogoRaf::firstOrCreate(['nombre' => $nombre], [
                'etapa' => $etapa, 'tipo_evento' => $tipo, 'tematica' => $tematica, 'horas' => $horas, 'sesiones' => $sesiones,
                'modalidad' => $modalidad, 'tema_paef_id' => $cod ? $tema[$cod] : null, 'requiere_formador' => $formador, 'origen' => 'nacional',
            ]);
        }

        // Temas estatales del PAEF que no tienen ficha en el catálogo nacional
        foreach ([
            ['E01 PENSAMIENTO MATEMATICO', 'Matemáticas', 'E01'], ['E02 LENGUA Y COMUNICACION', $len, 'E02'],
            ['E03 VIDA Y COMUNIDAD', 'Ciencias', 'E03'], ['E04 EJES DIVERSIFICADOS', $ciu, 'E04'],
            ['E07 USO DE LAS TICCAD', "Uso de las TIC's en enseñanza aprendizaje", 'E07'],
            ['E08 FORMACION EN LAS ACTIVIDADES ESPECIFICAS DE CADA ROL', $mod, 'E08'],
            ['E09 GRUPOS PRIORITARIOS Y DISCAPACIDAD', $mod, 'E09'],
        ] as [$nombre, $tematica, $cod]) {
            CatalogoRaf::firstOrCreate(['nombre' => $nombre], [
                'etapa' => 'Continua', 'tipo_evento' => 'Curso', 'tematica' => $tematica, 'modalidad' => $dis,
                'tema_paef_id' => $tema[$cod], 'origen' => 'estatal',
            ]);
        }
    }
}
