<?php

namespace Tests\Feature\Formacion;

use App\Filament\Resources\FiguraResource\Pages\ListFiguras;
use App\Filament\Resources\JornadaResource\Pages\EditJornada;
use App\Filament\Resources\JornadaResource\RelationManagers\InscripcionesRelationManager;
use App\Mail\MensajeFigura;
use App\Models\Apariencia;
use App\Models\Constancia;
use App\Models\CoordinacionZona;
use App\Models\Curso;
use App\Models\Figura;
use App\Models\Jornada;
use App\Models\JornadaInscripcion;
use App\Models\RolOperativo;
use App\Models\User;
use App\Services\InscripcionJornada;
use App\Services\SolicitudJornada;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

class JornadaTest extends FormacionTestCase
{
    private const CURP = 'AAAA800101MMSLRN09';

    private Jornada $jornada;

    private Figura $ana;

    /** @var list<int> */
    private array $cursos;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-07-10');
        $this->cursos = Curso::orderBy('orden')->limit(3)->pluck('id')->all();
        $this->jornada = Jornada::create(['ejercicio' => 2026, 'numero' => 3, 'nombre' => '3.ª Jornada 2026', 'inscripcion_inicio' => '2026-07-01', 'inscripcion_fin' => '2026-07-15']);
        $this->jornada->cursos()->attach($this->cursos);
        $this->ana = $this->figura('AAAA800101AA1', self::CURP, 'ANA');
    }

    private function figura(string $rfc, ?string $curp, string $nombre, bool $activa = true): Figura
    {
        return Figura::create(['rfc' => $rfc, 'curp' => $curp, 'nombre' => $nombre, 'paterno' => 'ALFA', 'coordinacion_zona_id' => 1, 'activa' => $activa,
            'rol_operativo_id' => RolOperativo::where('id_rol', 155)->value('id')]);
    }

    private function reglas(): InscripcionJornada
    {
        return app(InscripcionJornada::class);
    }

    /** @param  list<int>  $cursos */
    private function rechaza(array $cursos, string $origen = 'figura', ?Figura $figura = null): void
    {
        try {
            $this->reglas()->inscribir($this->jornada, $figura ?? $this->ana, $cursos, null, $origen);
            $this->fail('Se esperaba que la inscripción se rechazara.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cursos', $e->errors());
        }
    }

    public function test_solo_se_identifica_una_figura_activa_con_su_rfc_y_su_curp(): void
    {
        $this->figura('BBBB800101BB2', 'BBBB800101HMSLRN01', 'BETO', activa: false);

        $this->assertSame($this->ana->id, $this->reglas()->identificar(' aaaa800101aa1 ', strtolower(self::CURP))?->id);
        $this->assertNull($this->reglas()->identificar('AAAA800101AA1', 'AAAA800101MMSLRN08'));
        $this->assertNull($this->reglas()->identificar('AAAA800101AA1', ''));
        $this->assertNull($this->reglas()->identificar('BBBB800101BB2', 'BBBB800101HMSLRN01'));
    }

    public function test_no_se_ofrece_lo_acreditado_ni_mas_cursos_que_el_maximo(): void
    {
        Constancia::create(['figura_id' => $this->ana->id, 'curso_id' => $this->cursos[0], 'ejercicio' => 2025]);

        $this->assertSame([$this->cursos[1], $this->cursos[2]], $this->reglas()->disponibles($this->jornada, $this->ana)->modelKeys());
        $this->rechaza([$this->cursos[0]]);
        $this->reglas()->inscribir($this->jornada, $this->ana, [$this->cursos[2]], 'ana@example.com');
        $this->rechaza([$this->cursos[2]]);
        $this->rechaza([$this->cursos[1], $this->cursos[1] + 1000]);

        $this->reglas()->inscribir($this->jornada, $this->ana, [$this->cursos[1]], null);
        $this->assertSame([1 => $this->cursos[2], 2 => $this->cursos[1]], JornadaInscripcion::orderBy('orden')->pluck('curso_id', 'orden')->all());
    }

    public function test_con_la_inscripcion_cerrada_solo_dse_inscribe(): void
    {
        $this->travelTo('2026-07-16');

        $this->rechaza([$this->cursos[0]]);
        $this->reglas()->inscribir($this->jornada, $this->ana, [$this->cursos[0]], null, 'panel');

        $this->assertSame('panel', JornadaInscripcion::sole()->origen);
    }

    public function test_quitar_recorre_el_orden_y_no_aplica_a_lo_ya_solicitado(): void
    {
        [$primero, $segundo] = $this->reglas()->inscribir($this->jornada, $this->ana, [$this->cursos[0], $this->cursos[1]], null)->all();

        $this->reglas()->quitar($primero);
        $this->assertSame(1, $segundo->fresh()->orden);

        app(SolicitudJornada::class)->generar($this->jornada, 1);
        $this->expectException(ValidationException::class);
        $this->reglas()->quitar($segundo->fresh());
    }

    public function test_lo_pendiente_se_puede_corregir_con_las_mismas_reglas(): void
    {
        Constancia::create(['figura_id' => $this->ana->id, 'curso_id' => $this->cursos[2], 'ejercicio' => 2025]);
        [$primero, $segundo] = $this->reglas()->inscribir($this->jornada, $this->ana, [$this->cursos[0], $this->cursos[1]], null)->all();

        $this->reglas()->cambiar($primero, $this->cursos[0], 'ana@example.com');
        $this->assertSame('ana@example.com', $primero->fresh()->correo);
        foreach ([$this->cursos[1], $this->cursos[2]] as $ocupadoOAcreditado) {
            try {
                $this->reglas()->cambiar($primero, $ocupadoOAcreditado, null);
                $this->fail('Se esperaba que el cambio se rechazara.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('cursos', $e->errors());
            }
        }

        app(SolicitudJornada::class)->generar($this->jornada, 1);
        $this->expectException(ValidationException::class);
        $this->reglas()->cambiar($primero->fresh(), $this->cursos[0], 'otro@example.com');
    }

    public function test_dse_edita_una_inscripcion_pendiente_desde_el_panel(): void
    {
        $this->actingAs(User::factory()->direccion()->create());
        $inscripcion = $this->reglas()->inscribir($this->jornada, $this->ana, [$this->cursos[0]], 'mal@example', 'panel')->sole();

        Livewire::test(InscripcionesRelationManager::class, ['ownerRecord' => $this->jornada, 'pageClass' => EditJornada::class])
            ->callAction(TestAction::make('editar')->table($inscripcion), ['curso_id' => $this->cursos[1], 'correo' => 'ana@example.com'])
            ->assertHasNoFormErrors();

        $this->assertSame([$this->cursos[1], 'ana@example.com'], [$inscripcion->fresh()->curso_id, $inscripcion->fresh()->correo]);
    }

    public function test_la_solicitud_lleva_lo_pendiente_y_el_segundo_curso_hasta_que_se_solicito_el_primero(): void
    {
        $beto = $this->figura('BBBB800101BB2', null, 'BETO');
        $this->reglas()->inscribir($this->jornada, $this->ana, [$this->cursos[0], $this->cursos[1]], 'ana@example.com');
        $this->reglas()->inscribir($this->jornada, $beto, [$this->cursos[2]], null, 'panel');
        $solicitudes = app(SolicitudJornada::class);

        $this->assertNull($solicitudes->generar($this->jornada, 2));
        $primera = $solicitudes->generar($this->jornada, 1);
        $this->assertNull($solicitudes->generar($this->jornada, 1));
        $segunda = $solicitudes->generar($this->jornada, 2);

        $this->assertSame([2, 1], [$primera?->registros, $segunda?->registros]);
        $hoja = $solicitudes->libro($primera)->getActiveSheet()->toArray();
        $this->assertSame(SolicitudJornada::COLUMNAS, $hoja[0]);
        $this->assertSame(['MORELOS', 'AAAA800101AA1', 'ANA', 'ALFA', Curso::find($this->cursos[0])->nombre, 'ana@example.com'], [$hoja[1][0], $hoja[1][1], $hoja[1][2], $hoja[1][3], $hoja[1][5], $hoja[1][6]]);
        $this->assertSame('BBBB800101BB2', $hoja[2][1]);
    }

    public function test_la_figura_se_inscribe_en_linea(): void
    {
        $pagina = Livewire::test('pages::jornada')
            ->set('rfc', 'AAAA800101AA1')->set('curp', 'AAAA800101MMSLRN08')->call('identificar')
            ->assertHasErrors('rfc')->assertSet('figuraId', null)
            ->set('curp', self::CURP)->call('identificar')
            ->assertHasNoErrors()->assertSee($this->ana->nombre_completo)
            ->set('seleccion', [(string) $this->cursos[1]])->set('correo', 'ana@example.com')->call('inscribir')
            ->assertHasNoErrors();

        $inscripcion = JornadaInscripcion::sole();
        $this->assertSame([$this->cursos[1], 1, 'figura', 'ana@example.com'], [$inscripcion->curso_id, $inscripcion->orden, $inscripcion->origen, $inscripcion->correo]);

        $pagina->call('quitar', $inscripcion->id);
        $this->assertSame(0, JornadaInscripcion::count());
    }

    public function test_sin_jornada_abierta_no_se_pide_rfc(): void
    {
        $this->travelTo('2026-08-01');

        Livewire::test('pages::jornada')->assertSee('no hay una jornada con inscripción abierta')->assertDontSee('CURP');
        $this->get('/jornada')->assertOk();
    }

    public function test_demasiados_intentos_fallidos_bloquean_la_identificacion(): void
    {
        $pagina = Livewire::test('pages::jornada')->set('rfc', 'AAAA800101AA1')->set('curp', 'AAAA800101MMSLRN08');
        foreach (range(1, 10) as $intento) {
            $pagina->call('identificar');
        }

        $pagina->set('curp', self::CURP)->call('identificar')->assertHasErrors('rfc')->assertSet('figuraId', null);
    }

    public function test_dse_inscribe_desde_el_panel_y_descarga_la_solicitud(): void
    {
        $this->actingAs(User::factory()->direccion()->create());

        Livewire::test(InscripcionesRelationManager::class, ['ownerRecord' => $this->jornada, 'pageClass' => EditJornada::class])
            ->callAction(TestAction::make('inscribir')->table(), ['figura_id' => $this->ana->id, 'cursos' => [$this->cursos[0]]])
            ->assertHasNoFormErrors();
        $this->assertSame('panel', JornadaInscripcion::sole()->origen);

        Livewire::test(EditJornada::class, ['record' => $this->jornada->id])
            ->callAction('solicitud', ['orden' => 1])
            ->assertFileDownloaded();
        $this->assertNotNull(JornadaInscripcion::sole()->jornada_solicitud_id);
    }

    public function test_la_invitacion_llega_a_cada_figura_con_el_texto_de_su_coordinacion(): void
    {
        Mail::fake();
        $this->ana->update(['email' => 'ana@example.com']);
        $bea = $this->figura('BBBB800101BB2', null, 'BEA');
        $bea->update(['coordinacion_zona_id' => 2, 'email' => 'bea@example.com']);
        $inscrita = $this->figura('CCCC800101CC3', null, 'CAMI');
        $inscrita->update(['email' => 'cami@example.com']);
        $this->reglas()->inscribir($this->jornada, $inscrita, [$this->cursos[0]], null, 'dse');
        $this->figura('DDDD800101DD4', null, 'DORA', false)->update(['email' => 'dora@example.com']);
        $this->figura('EEEE800101EE5', null, 'EMA')->update(['coordinacion_zona_id' => 3, 'email' => 'ema@example.com']);
        $this->jornada->update(['mensajes_zona' => ['1' => 'Dudas con tu formadora de Cuernavaca.', '2' => 'Dudas en la oficina de la zona 2.']]);
        $this->actingAs(User::factory()->direccion()->create());

        Livewire::test(EditJornada::class, ['record' => $this->jornada->id])
            ->callAction('invitar', ['zonas' => [1, 2], 'sin_inscripcion' => true, 'asunto' => '{nombre}, inscríbete a la {jornada}',
                'mensaje' => "Hola, {nombre}, de {zona}.\n\nInscríbete en {enlace} antes del {fecha_limite}.\n\n{mensaje_zona}", 'guardar' => true])
            ->assertHasNoFormErrors();

        Mail::assertQueuedCount(2);
        Mail::assertQueued(MensajeFigura::class, fn (MensajeFigura $m) => $m->hasTo('ana@example.com') && $m->asunto === 'Ana, inscríbete a la 3.ª Jornada 2026'
            && str_contains($m->mensaje, 'de '.CoordinacionZona::find(1)?->nombre) && str_contains($m->mensaje, route('jornada.inscripcion')) && str_contains($m->mensaje, 'antes del 15/07/2026')
            && str_contains($m->mensaje, 'formadora de Cuernavaca') && $m->enlace === route('jornada.inscripcion'));
        Mail::assertQueued(MensajeFigura::class, fn (MensajeFigura $m) => $m->hasTo('bea@example.com') && str_contains($m->mensaje, 'oficina de la zona 2') && ! str_contains($m->mensaje, 'Cuernavaca'));
        $this->assertSame('{nombre}, inscríbete a la {jornada}', $this->jornada->fresh()->invitacion_asunto);
    }

    public function test_se_puede_invitar_solo_a_las_figuras_elegidas_de_las_zonas_marcadas(): void
    {
        Mail::fake();
        $this->ana->update(['email' => 'ana@example.com']);
        $this->figura('BBBB800101BB2', null, 'BEA')->update(['email' => 'bea@example.com']);
        $ema = $this->figura('EEEE800101EE5', null, 'EMA');
        $ema->update(['coordinacion_zona_id' => 3, 'email' => 'ema@example.com']);
        $this->actingAs(User::factory()->direccion()->create());

        Livewire::test(EditJornada::class, ['record' => $this->jornada->id])
            ->mountAction('invitar')->fillForm(['zonas' => [1]])->assertMountedActionModalSee('Se enviará a 2 figuras.')
            ->fillForm(['destino' => 'elegidas'])->assertMountedActionModalSee('Se enviará a 0 figuras.')
            ->fillForm(['figuras' => [$this->ana->id, $ema->id], 'asunto' => 'Inscríbete', 'mensaje' => 'Hola, {nombre}.'])
            ->callMountedAction()->assertHasFormErrors(['figuras.1'])
            ->fillForm(['figuras' => [$this->ana->id]])->assertMountedActionModalSee('Se enviará a 1 figura.')
            ->callMountedAction()->assertHasNoFormErrors();

        Mail::assertQueuedCount(1);
        Mail::assertQueued(MensajeFigura::class, fn (MensajeFigura $m) => $m->hasTo('ana@example.com'));
    }

    public function test_desde_figuras_la_zona_invita_a_la_jornada_abierta_solo_a_las_que_elige(): void
    {
        Mail::fake();
        $this->ana->update(['email' => 'ana@example.com']);
        $bea = $this->figura('BBBB800101BB2', null, 'BEA');
        $bea->update(['email' => 'bea@example.com']);
        $this->jornada->update(['invitacion_asunto' => 'Te esperamos en la {jornada}', 'mensajes_zona' => ['1' => 'Dudas con tu formadora de Cuernavaca.']]);
        $this->actingAs(User::factory()->coordinador(1)->create());

        Livewire::test(ListFiguras::class)->selectTableRecords([$this->ana->id])
            ->callAction(TestAction::make('invitarJornada')->table()->bulk(), ['mensaje' => 'Hola, {nombre}. {mensaje_zona}'])
            ->assertHasNoFormErrors();

        Mail::assertQueuedCount(1);
        Mail::assertQueued(MensajeFigura::class, fn (MensajeFigura $m) => $m->hasTo('ana@example.com') && $m->asunto === 'Te esperamos en la 3.ª Jornada 2026'
            && str_contains($m->mensaje, 'Cuernavaca') && $m->enlace === route('jornada.inscripcion'));

        $this->travelTo('2026-08-01');
        Livewire::test(ListFiguras::class)->assertActionHidden(TestAction::make('invitarJornada')->table()->bulk());
    }

    public function test_la_bienvenida_es_una_plantilla_con_el_plazo_los_pasos_y_los_cursos(): void
    {
        $this->get('/jornada')->assertOk()
            ->assertSee('Del miércoles 1 al miércoles 15 de julio de 2026')->assertSee('Cierra en 5 días')
            ->assertSee('elegir hasta 2 cursos en línea')->assertSee('Tienes hasta el miércoles 15 de julio para inscribirte.')
            ->assertSeeInOrder(['Escribe tu RFC y tu CURP', 'Elige hasta 2 cursos', 'Recibe tu acceso por correo'])
            ->assertSee('Ver los 3 cursos que se ofrecen')->assertSee(Curso::find($this->cursos[0])?->nombre);

        $this->jornada->update(['bienvenida' => '{total_cursos} cursos te esperan en la {jornada}, hasta el {fecha_limite}.']);
        $this->travelTo('2026-07-15');

        $this->get('/jornada')->assertSee('3 cursos te esperan en la 3.ª Jornada 2026, hasta el miércoles 15 de julio.')->assertSee('¡Hoy es el último día!');
    }

    public function test_la_pagina_de_inscripcion_lleva_el_logo_los_colores_y_la_bienvenida_de_la_jornada(): void
    {
        $this->jornada->update(['logo' => 'jornadas/logo.png', 'imagen' => 'jornadas/portada.jpg', 'color' => '#FFD100', 'color_fondo' => '#13322B', 'bienvenida' => '¡Sigue aprendiendo con nosotros!']);

        $this->get('/jornada')->assertOk()
            ->assertSee(Storage::disk('public')->url('jornadas/logo.png'))
            ->assertSee(Storage::disk('public')->url('jornadas/portada.jpg'))
            ->assertSee('--color-accent: #FFD100;', false)
            ->assertSee('--color-accent-foreground: #18181B;', false)
            ->assertSee('background: #13322B;', false)
            ->assertSee('¡Sigue aprendiendo con nosotros!');
    }

    public function test_sin_personalizar_la_pagina_lleva_el_logo_y_los_colores_oficiales(): void
    {
        $oficial = Apariencia::colores();

        $this->get('/jornada')->assertOk()
            ->assertSee(asset('images/logo_horizontal.png'))
            ->assertSee("--color-accent: {$oficial['boton']};", false)
            ->assertSee($oficial['menu'], false);
    }

    public function test_la_pagina_siempre_se_ve_en_modo_claro_aunque_el_equipo_use_el_oscuro(): void
    {
        $this->get('/jornada')->assertOk()
            ->assertSee('<meta name="color-scheme" content="light">', false)
            ->assertDontSee('prefers-color-scheme', false);
    }

    public function test_la_direccion_revisa_como_se_ve_una_jornada_antes_de_abrirla(): void
    {
        $proxima = Jornada::create(['ejercicio' => 2026, 'numero' => 4, 'nombre' => '4.ª Jornada 2026', 'inscripcion_inicio' => '2026-09-01', 'inscripcion_fin' => '2026-09-15',
            'color' => '#13322B', 'bienvenida' => 'Pronto abrimos']);

        $this->get('/jornada?vista='.$proxima->id)->assertOk()->assertSee('3.ª Jornada 2026')->assertDontSee('Pronto abrimos');

        $this->actingAs(User::factory()->direccion()->create());
        $this->get('/jornada?vista='.$proxima->id)->assertOk()
            ->assertSee('4.ª Jornada 2026')->assertSee('Pronto abrimos')->assertSee('Vista previa')->assertSee('--color-accent: #13322B;', false);
        Livewire::test(EditJornada::class, ['record' => $proxima->id])->assertActionHasUrl('pagina', route('jornada.inscripcion', ['vista' => $proxima->id]));
    }
}
