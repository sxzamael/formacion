<?php

namespace Tests\Feature\Formacion;

use App\Enums\EstatusEvento;
use App\Models\Anotacion;
use App\Models\Constancia;
use App\Models\Evento;
use App\Models\Figura;
use App\Models\Paef;
use App\Models\RafEvento;
use App\Models\RafRegistro;
use App\Models\TemaPaef;
use App\Services\Avance;
use App\Services\Clasificador;
use App\Services\DistribuidorMetas;
use App\Services\ImportadorFiguras;
use App\Services\ImportadorPaef;
use App\Services\ImportadorRaf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class ImportacionTest extends FormacionTestCase
{
    private function raf(array $filas)
    {
        return app(ImportadorRaf::class)->importar($this->reporteRaf($filas));
    }

    public function test_repetir_un_reporte_no_duplica_y_uno_mayor_solo_agrega(): void
    {
        $a = ['RfcParticipante' => 'AAAA800101AA1'];
        $b = ['RfcParticipante' => 'BBBB800101BB2', 'nombreParticipante' => 'BEA'];
        $this->assertSame(1, $this->raf([$a])->nuevas);
        $segunda = $this->raf([$a, $b]);
        $this->assertSame([1, 1], [$segunda->nuevas, $segunda->sin_cambio]);
        $this->assertSame(0, (int) $this->raf([$a, $b, $b])->nuevas);
        $this->assertSame(2, RafRegistro::count());
        $this->assertSame(2, RafRegistro::where('vigente', true)->count());
    }

    public function test_un_cambio_en_el_raf_se_actualiza_con_historial_y_un_archivo_viejo_no_lo_regresa(): void
    {
        $viejo = ['Status' => 1, 'fmodifica' => '10/02/2026 01:00:00 p. m.'];
        $nuevo = ['Status' => 2, 'fmodifica' => '12/02/2026 09:00:00 a. m.'];
        $this->raf([$viejo]);
        $this->assertSame(0, RafRegistro::acreditados()->count());
        $this->assertSame(1, $this->raf([$nuevo])->actualizadas);
        $this->assertSame(1, RafRegistro::acreditados()->count());
        $this->assertDatabaseHas('raf_cambios', ['campo' => 'status', 'anterior' => '1', 'nuevo' => '2']);
        $this->raf([$viejo]);
        $this->assertSame(2, RafRegistro::first()->status);
        $this->assertSame(2, RafEvento::first()->status);
    }

    public function test_quien_sale_del_evento_deja_de_contar_sin_borrarse(): void
    {
        $this->raf([[], ['RfcParticipante' => 'BBBB800101BB2']]);
        $this->assertSame(1, (int) $this->raf([['fmodifica' => '20/02/2026 09:00:00 a. m.']])->retiradas);
        $this->assertSame([2, 1], [RafRegistro::count(), RafRegistro::acreditados()->count()]);
    }

    public function test_un_archivo_ajeno_se_rechaza_sin_guardar_nada(): void
    {
        $this->expectException(RuntimeException::class);
        app(ImportadorRaf::class)->importar($this->excel(['x' => [['Producto', 'Precio'], ['Lápiz', 5]]]));
    }

    public function test_clasificacion_de_nombres_reales(): void
    {
        foreach ([
            ['a02. visita de seguimiento a c.e.', 'Reunión de balance en CZ', 'A02'], ['A1 VISITA DE SEGUIMIENTO A CÍRCULOS DE ESTUDIO', 'Reunión de balance en CZ', 'A02'], ['A1 Reunión de Blance Educativo', null, 'A01'],
            ['e08. grupos prioritarios y discapacidad', 'Curso', 'E09'], ['E08. EXAMEN DE PRACTICA PENS MAT V. FORMACION EN LAS ACTIVIDADES', 'Curso', 'E08'], ['E04. UN HOGAR SIN VIOLENCIA', 'Curso', 'E04'],
            ['N1 FORMACIÓN INCIAL PARA PERSONAS VOLUNTARIAS CON SUBSIDIO (PVS)', 'Autoformación', 'N01'], ['curso en linea nombrando y contando a mundo 2025 usicamm', 'Curso', 'N03'], ['REFUERZO NOMBRANDO Y CONTANDO AL MUNDO', 'Curso', 'E06'],
            ['pensamiento matemático 1', 'Autoformación', 'N05'], ['PENSAMIENTO MATEMATICO 1', 'Curso', 'E01'], ['LENGUAJE ALGEBRAICO', 'Curso', 'E01'], ['N7 CURSO EN LÍNEA NOMBRANDO Y CONTANDO AL MUNDO', 'Curso', 'N04'],
        ] as [$nombre, $tipo, $codigo]) {
            $this->assertSame($codigo, TemaPaef::find(app(Clasificador::class)->temaPara($nombre, $tipo))?->codigo, $nombre);
        }
        $this->assertNull(app(Clasificador::class)->temaPara('ALGO QUE NO EXISTE'));
    }

    public function test_paef_suma_las_celdas_y_avisa_si_el_resumen_no_cuadra(): void
    {
        $trim = ['1er trimestre', '2do trimestre', '3er trimestre', '4to trimestre', 'TOTAL'];
        $ruta = $this->excel([
            '1.Estrategias' => [[null, 'PROGRAMA ANUAL ESTATAL DE FORMACIÓN 2026']],
            '2.Resumen acciones form' => [['Acciones', 'x', 'x', 'x', 'x', 'x'], ['TOTAL', 0, 5, 0, 0, 5]],
            '4.Metas formación estatal' => [
                ['Formación Estatal', 'Uso de las TICCAD', null, null, null, null, 'Taller de robótica', null, null, null, null, 'Total', null, null, null, 'TOTAL'],
                [null, ...$trim, ...$trim, '1er trimestre', '2do trimestre', '3er trimestre', '4to trimestre'],
                ['PVS que apoya en asesoría educativa hispanohablante', 5, 3, null, 2, 10, 4, null, null, null, 4, 999, 999, 999, 999, 999],
                ['Personas Técnicas docentes', 1, null, null, null, 1, null, null, null, null, 0],
                ['TOTAL', 6, 3, 0, 2, 11],
            ],
        ]);
        $paef = app(ImportadorPaef::class)->importar($ruta);
        $this->assertSame(2026, $paef->ejercicio);
        $this->assertSame(15, (int) $paef->metas()->sum('meta'));
        $avisos = implode(' ', $paef->observaciones_importacion);
        $this->assertStringContainsString('el resumen del Excel dice 5', $avisos);
        $this->assertStringContainsString('Tema nuevo en el PAEF: «Taller de robótica»', $avisos);

        app(DistribuidorMetas::class)->distribuir($paef);
        foreach ($paef->metas as $m) {
            $this->assertSame($m->meta, (int) $paef->metasZona()->where($m->only('tema_paef_id', 'figura_paef_id', 'trimestre'))->sum('meta'));
        }
        app(ImportadorPaef::class)->importar($ruta);
        $this->assertSame([1, 15], [Paef::count(), (int) $paef->metas()->sum('meta')]);
    }

    public function test_avance_cuenta_por_zona_organizadora_o_por_zona_de_la_figura(): void
    {
        $this->raf([['icvecz' => 0, 'cz' => 'TODAS', 'ClaveEvento' => 'EST-17-00-001-26', 'icveczParticipante' => 3]]);
        $tema = TemaPaef::where('codigo', 'E07')->value('id');
        $a = app(Avance::class);
        $this->assertSame(1, array_sum($a->participaciones(2026, 0)[$tema]));
        $this->assertSame([], $a->participaciones(2026, 3));
        $this->assertSame(1, array_sum($a->participaciones(2026, 3, [], Avance::FIGURA)[$tema]));
    }

    public function test_la_agenda_se_confirma_con_la_clave_del_raf(): void
    {
        $e = Evento::create(['coordinacion_zona_id' => 1, 'tema_paef_id' => TemaPaef::where('codigo', 'E07')->value('id'), 'nombre' => 'Uso de las TICCAD: ¿qué es?', 'etapa' => 'Continua', 'tipo_evento' => 'Curso',
            'modalidad' => 'A distancia', 'fecha_inicio' => '2026-02-09', 'fecha_fin' => '2026-02-10', 'clave_raf' => 'cz-17-01-001-26']);
        $this->assertSame(['USO DE LAS TICCAD QUE ES', EstatusEvento::Capturado], [$e->nombre, $e->estatus]);
        $this->raf([[]]);
        $this->assertSame(EstatusEvento::Conciliado, $e->fresh()->estatus);
    }

    public function test_sasa_actualiza_estatus_y_respeta_el_perfil(): void
    {
        Schema::create('figurasOperativas_MOR', function ($t) {
            foreach (['IDFIGURA', 'RFC', 'CURP', 'PATERNO', 'MATERNO', 'NOMBRE', 'CZ', 'ROL', 'DESCROL', 'DESCSITUACION', 'FROL', 'FREGISTRO'] as $c) {
                $t->string($c)->nullable();
            }
        });
        $fila = ['IDFIGURA' => 7, 'RFC' => 'AAAA800101AA1 ', 'PATERNO' => 'ALFA', 'MATERNO' => 'BETA', 'NOMBRE' => 'ANA', 'CZ' => '2', 'ROL' => '155', 'DESCROL' => 'ASESORIA', 'DESCSITUACION' => 'ACTIVO', 'FROL' => '2026-01-05', 'FREGISTRO' => '2025-01-05'];
        DB::table('figurasOperativas_MOR')->insert($fila);
        $s = app(ImportadorFiguras::class);
        $this->assertSame(1, $s->sincronizar(config('database.default'), 'figurasOperativas_MOR')['nuevas']);
        $f = Figura::first();
        $f->update(['area_estudios' => 'Pedagogía']);
        $this->assertStringNotContainsString('ALFA', DB::table('figuras')->value('datos_sasa'));
        $this->assertSame(0, $s->sincronizar(config('database.default'), 'figurasOperativas_MOR')['actualizadas']);
        DB::table('figurasOperativas_MOR')->update(['DESCSITUACION' => 'INACTIVO', 'CZ' => '3']);
        $this->assertSame(1, $s->sincronizar(config('database.default'), 'figurasOperativas_MOR')['bajas']);
        $f->refresh();
        $this->assertSame([false, 3, 'Pedagogía'], [$f->activa, $f->coordinacion_zona_id, $f->area_estudios]);
        DB::table('figurasOperativas_MOR')->update(['CZ' => 'Oficinas Estatales']);
        $s->sincronizar(config('database.default'), 'figurasOperativas_MOR');
        $this->assertSame(0, $f->fresh()->coordinacion_zona_id);
        $this->assertSame('CZ', $s->revisarColumnas(config('database.default'), 'figurasOperativas_MOR')['zona']);
    }

    public function test_libro_bd_formacion_trae_padron_constancias_y_encuesta(): void
    {
        $ruta = $this->excel([
            'BD FORMACIÓN' => [['Status', 'Columna1', 'iCveCZ', 'Coordinación de Zona', 'iCveRolFO', 'Rol', 'Folio', 'RFC', 'Columna2', 'CURP', 'Nombre'],
                ['ACTIVO', 'CONTINUIDAD', '1', 'CUERNAVACA', '155', 'ASESORIA', '1', 'AAAA800101AA1', '', '', 'ALFA BETA ANA'], ['INACTIVO', null, '4', 'JOJUTLA', null, 'TÉCNICO DOCENTE', '', 'BBBB800101BB2', '', '', 'BETA BEA']],
            'JORNADAS' => [['Nombrando y contando al mundo', null, null, null, 'Educadores para la paz'], ['RFC', 'CURSO 1', 'SITUACIÓN DEL CURSO', 'FECHA DE EMISIÓN', 'RFC', 'CURSO 1', 'SITUACIÓN DEL CURSO', null, 'RFC'],
                ['AAAA800101AA1', 'NOMBRANDO', 'APROBADO CON CONSTANCIA', 'lunes, 6 de abril de 2026, 22:11', 'AAAA800101AA1', 'PAZ', 'Curso 1']],
            'Hoja2' => [['Marca temporal', 'RFC / RFE (Con este ID)', 'Homoclave', '¿Qué curso te gustaría tomar primero? CURSO 1'], ['2026-08-12', 'AAAA800101', 'AA1', 'Educadores para la paz']],
        ]);
        $r = app(ImportadorFiguras::class)->importar($ruta);
        $this->assertSame([2, 1, 1], [$r['nuevas'], $r['constancias'], $r['intereses']]);
        $this->assertSame('2026-04-06', Constancia::first()->fecha->format('Y-m-d'));
        $this->assertSame('tecnico', Figura::where('rfc', 'BBBB800101BB2')->first()->rolOperativo->figuraPaef->clave);
        $this->assertSame('Educadores para la paz', Figura::where('rfc', 'AAAA800101AA1')->first()->sugerencias(2026)[0]['tema']);
        app(ImportadorFiguras::class)->importar($ruta);
        $this->assertSame([1, 1], [Constancia::count(), Anotacion::count()]);
    }
}
