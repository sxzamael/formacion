<?php

namespace Tests\Feature\Formacion;

use App\Enums\EstatusEvento;
use App\Enums\RolUsuario;
use App\Filament\Pages\Agenda;
use App\Filament\Pages\Balance;
use App\Filament\Pages\Comparativo;
use App\Filament\Pages\Control;
use App\Filament\Pages\GuiaProgramacion;
use App\Filament\Pages\MetasPorZona;
use App\Filament\Resources\EventoResource\Pages\CreateEvento;
use App\Filament\Resources\EventoResource\Pages\EditEvento;
use App\Filament\Resources\EventoResource\Pages\ViewEvento;
use App\Filament\Resources\EventoResource\RelationManagers\ParticipantesRelationManager;
use App\Filament\Resources\FiguraResource\Pages\CreateFigura;
use App\Filament\Resources\FiguraResource\Pages\EditFigura;
use App\Filament\Resources\FiguraResource\Pages\ListFiguras;
use App\Filament\Resources\FiguraResource\Pages\ViewFigura;
use App\Filament\Resources\FiguraResource\RelationManagers\AnotacionesRelationManager;
use App\Filament\Resources\PaefResource\Pages\ListPaefs;
use App\Filament\Resources\RafEventoResource\Pages\ListRafEventos;
use App\Filament\Resources\RafImportacionResource\Pages\ListImportaciones;
use App\Filament\Resources\SeguimientoResource\Pages\CreateSeguimiento;
use App\Filament\Resources\UserResource\Pages\AdministrarUser;
use App\Models\Anotacion;
use App\Models\CatalogoRaf;
use App\Models\Evento;
use App\Models\Figura;
use App\Models\FiguraPaef;
use App\Models\MetaZona;
use App\Models\Paef;
use App\Models\RafEvento;
use App\Models\RafRegistro;
use App\Models\RolOperativo;
use App\Models\Seguimiento;
use App\Models\TemaPaef;
use App\Models\User;
use App\Services\DistribuidorMetas;
use App\Services\ImportadorRaf;
use App\Services\ReporteExcel;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

class AccesoTest extends FormacionTestCase
{
    private User $direccion;

    private User $coordinador;

    private User $formador;

    private Figura $mia;

    private Figura $ajena;

    private int $tema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->direccion = User::factory()->direccion()->create();
        $this->coordinador = User::factory()->coordinador(1)->create();
        $this->formador = User::factory()->formador()->create();
        $rol = RolOperativo::where('id_rol', 155)->value('id');
        [$this->mia, $this->ajena] = array_map(fn ($d) => Figura::create($d + ['rol_operativo_id' => $rol, 'paterno' => 'P', 'activa' => true]), [
            ['rfc' => 'AAAA800101AA1', 'nombre' => 'ANA', 'coordinacion_zona_id' => 1], ['rfc' => 'CCCC800101CC3', 'nombre' => 'CARLA', 'coordinacion_zona_id' => 2]]);
        $this->tema = TemaPaef::where('codigo', 'E07')->value('id');
        $paef = Paef::create(['ejercicio' => 2026, 'estatus' => 'vigente']);
        foreach ([1, 4] as $t) {
            $paef->metas()->create(['tema_paef_id' => $this->tema, 'figura_paef_id' => FiguraPaef::where('clave', 'asesoria_hh')->value('id'), 'trimestre' => $t, 'meta' => 10]);
        }
        app(DistribuidorMetas::class)->distribuir($paef);
        app(ImportadorRaf::class)->importar($this->reporteRaf([[], ['ClaveEvento' => 'CZ-17-02-001-26', 'icvecz' => 2, 'icveczParticipante' => 2, 'RfcParticipante' => 'CCCC800101CC3']]));
    }

    private function evento(array $d = []): Evento
    {
        return Evento::create($d + ['coordinacion_zona_id' => 1, 'formador_id' => $this->formador->id, 'tema_paef_id' => $this->tema, 'nombre' => 'E07', 'etapa' => 'Continua', 'tipo_evento' => 'Curso',
            'modalidad' => 'A distancia', 'fecha_inicio' => '2026-11-10', 'fecha_fin' => '2026-11-10']);
    }

    public function test_todas_las_pantallas_abren_segun_el_rol(): void
    {
        $e = $this->evento();
        $s = Seguimiento::create(['tipo' => 'visita', 'coordinacion_zona_id' => 1, 'formador_id' => $this->formador->id, 'figura_id' => $this->mia->id, 'fecha' => '2026-02-01', 'observacion' => ['espacio' => 'parcial'], 'dificultades' => 'x']);
        $comunes = ['/', '/balance', '/balance/presentar', '/metas-y-avance', '/que-programar', '/agenda', '/control', '/formadores', '/figuras', '/figuras/nueva', "/figuras/{$this->mia->id}", "/figuras/{$this->mia->id}/perfil", '/eventos', '/eventos/nuevo',
            "/eventos/{$e->id}", "/eventos/{$e->id}/editar", "/eventos/{$e->id}/lista-asistencia", '/seguimiento', '/seguimiento/nuevo', "/seguimiento/{$s->id}", "/seguimiento/{$s->id}/editar", '/eventos-raf', '/figuras-con-formacion', '/figuras-sin-participacion', '/visitas-por-atender'];
        $solo = ['/metas-por-zona', '/paef', '/paef/'.Paef::first()->id, '/reportes-raf', '/usuarios', '/roles', '/temas', '/reglas', '/catalogo-raf', '/fechas-clave', '/zonas', '/renglones-paef', '/cursos', '/jornadas', '/jornadas/nueva', '/apariencia', '/bitacora', '/reporte-de-avances'];
        foreach ([$this->direccion, $this->coordinador, $this->formador] as $u) {
            $this->flushSession();
            $this->actingAs($u);
            foreach ($comunes as $url) {
                $this->get('/admin'.$url)->assertOk();
            }
            foreach ($solo as $url) {
                $u->esDireccion() ? $this->get('/admin'.$url)->assertOk() : $this->get('/admin'.$url)->assertForbidden();
            }
        }
        auth()->logout();
        $this->get('/admin/figuras')->assertRedirect('/admin/login');
        $this->get('/admin/balance/presentar')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->formador()->create(['activo' => false]))->get('/admin')->assertForbidden();
        $this->flushSession();
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden(); // registrarse no da acceso
    }

    public function test_coordinacion_ve_solo_su_zona_en_balance_presentacion_y_eventos_raf(): void
    {
        $propio = RafEvento::where('clave', 'CZ-17-01-001-26')->firstOrFail();
        $ajeno = RafEvento::where('clave', 'CZ-17-02-001-26')->firstOrFail();

        $this->actingAs($this->coordinador);
        Livewire::test(Balance::class)->assertViewHas('b', fn (array $b) => array_keys($b['zonas']) === [1] && $b['con_total'] === false);
        $this->get('/admin/balance/presentar')->assertOk()->assertViewHas('b', fn (array $b) => array_keys($b['zonas']) === [1]);
        Livewire::test(ListRafEventos::class)->assertCanSeeTableRecords([$propio])->assertCanNotSeeTableRecords([$ajeno]);

        $this->flushSession();
        $this->actingAs($this->direccion);
        Livewire::test(Balance::class)->assertViewHas('b', fn (array $b) => count($b['zonas']) > 1 && ($b['con_total'] ?? true));
        Livewire::test(ListRafEventos::class)->assertCanSeeTableRecords([$propio, $ajeno]);
    }

    public function test_nadie_ve_figuras_de_otra_zona(): void
    {
        $this->actingAs($this->formador);
        $this->get("/admin/figuras/{$this->ajena->id}")->assertNotFound();
        Livewire::test(ListFiguras::class)->assertCanSeeTableRecords([$this->mia])->assertCanNotSeeTableRecords([$this->ajena]);
        // Aunque manipule el filtro desde el navegador, su zona manda
        Livewire::test(Control::class)->set('zona', '2')->assertSee('ANA')->assertDontSee('CARLA');
        $ajeno = Evento::withoutGlobalScopes()->find($this->evento(['coordinacion_zona_id' => 2, 'formador_id' => null])->id);
        $this->get("/admin/eventos/{$ajeno->id}")->assertNotFound();
        $this->get("/admin/eventos/{$ajeno->id}/lista-asistencia")->assertNotFound();
        $this->actingAs($this->direccion);
        Livewire::test(ListFiguras::class)->assertCanSeeTableRecords([$this->mia, $this->ajena]);
    }

    public function test_formador_programa_en_su_zona_aunque_mande_otra(): void
    {
        $this->actingAs($this->formador);
        Livewire::withQueryParams(['tema' => $this->tema])->test(CreateEvento::class)->assertFormSet(['tema_paef_id' => $this->tema])
            ->fillForm(['nombre' => 'Uso de las TICCAD', 'fecha_inicio' => '2026-11-10', 'fecha_fin' => '2026-11-11', 'modalidad' => 'A distancia', 'cupo' => 12])
            ->set('data.coordinacion_zona_id', 3)->call('create')->assertHasNoFormErrors();
        $e = Evento::latest('id')->first();
        $this->assertSame([1, $this->formador->id, 'USO DE LAS TICCAD'], [$e->coordinacion_zona_id, $e->formador_id, $e->nombre]);
        $otro = $this->evento(['formador_id' => User::factory()->formador()->create()->id]);
        $this->get("/admin/eventos/{$otro->id}/editar")->assertForbidden();
        $this->flushSession();
        $this->actingAs($this->coordinador)->get("/admin/eventos/{$otro->id}/editar")->assertOk();
    }

    public function test_catalogo_llena_los_datos_oficiales(): void
    {
        $this->actingAs($this->formador);
        $c = CatalogoRaf::where('nombre', 'like', 'CURSO EN LINEA EDUCADORES%')->first();
        Livewire::test(CreateEvento::class)->fillForm(['tema_paef_id' => $c->tema_paef_id])->fillForm(['catalogo_raf_id' => $c->id])->assertFormSet(['nombre' => $c->nombre, 'duracion' => 10, 'sesiones' => 5, 'modalidad' => 'A distancia']);
    }

    public function test_participantes_sugeridos_asistencia_y_cierre(): void
    {
        $this->actingAs($this->formador);
        $otra = Figura::create(['rfc' => 'DDDD800101DD4', 'nombre' => 'DORA', 'paterno' => 'Z', 'coordinacion_zona_id' => 1, 'rol_operativo_id' => $this->mia->rol_operativo_id]);
        $otra->anotaciones()->create(['tipo' => 'objetivo', 'tema_paef_id' => $this->tema]);
        $e = $this->evento();
        $rm = Livewire::test(ParticipantesRelationManager::class, ['ownerRecord' => $e, 'pageClass' => ViewEvento::class]);
        $rm->callAction(TestAction::make('sugerir')->table(), ['roles' => [], 'sin_tema' => true, 'maximo' => 10])->assertHasNoActionErrors();
        $this->assertSame([$otra->id], $e->figuras()->pluck('figuras.id')->all()); // ANA ya tomó TICCAD en el RAF
        $rm->call('updateTableColumnState', 'asistio', (string) $otra->id, true);
        $this->assertTrue((bool) $e->figuras()->first()->pivot->asistio);
        Livewire::test(ViewEvento::class, ['record' => $e->id])->callAction('realizado');
        $this->assertSame(EstatusEvento::Realizado, $e->fresh()->estatus);
        Livewire::test(ViewEvento::class, ['record' => $e->id])->mountAction('ficha')->assertMountedActionModalSee('DDDD800101DD4');
        Livewire::test(EditEvento::class, ['record' => $e->id])->fillForm(['clave_raf' => 'CZ-17-01-001-26', 'evidencias' => ['asistencia']])->call('save')->assertHasNoFormErrors();
        $this->assertSame(EstatusEvento::Conciliado, $e->fresh()->estatus);
    }

    public function test_otro_formador_no_modifica_participantes(): void
    {
        $e = $this->evento();
        $e->figuras()->attach($this->mia);
        $this->actingAs(User::factory()->formador()->create());
        $rm = Livewire::test(ParticipantesRelationManager::class, ['ownerRecord' => $e, 'pageClass' => ViewEvento::class])->assertActionHidden(TestAction::make('sugerir')->table());
        $rm->call('updateTableColumnState', 'asistio', (string) $this->mia->id, true);
        $this->assertFalse((bool) $e->figuras()->first()->pivot->asistio);
    }

    public function test_anotaciones_y_perfil(): void
    {
        $this->actingAs($this->formador);
        Livewire::test(ListFiguras::class)->callAction(TestAction::make('anotar')->table($this->mia), ['tipo' => 'no_participo', 'motivo' => 'horario', 'texto' => 'Solo puede sábados'])->assertHasNoActionErrors();
        Livewire::test(AnotacionesRelationManager::class, ['ownerRecord' => $this->mia, 'pageClass' => ViewFigura::class])
            ->callAction(TestAction::make('create')->table(), ['tipo' => 'interes', 'tema_paef_id' => TemaPaef::where('codigo', 'E01')->value('id')])->assertHasNoActionErrors();
        $this->assertSame([2, $this->formador->id], [Anotacion::count(), Anotacion::first()->user_id]);
        $this->get("/admin/figuras/{$this->mia->id}")->assertSee('Pensamiento matemático')->assertSee('lo pidió');
        Livewire::test(EditFigura::class, ['record' => $this->mia->id])->fillForm(['area_estudios' => 'Derecho', 'dias_disponibles' => ['sabado'], 'temasDominio' => [$this->tema]])->call('save')->assertHasNoFormErrors();
        $this->assertSame(['sabado'], $this->mia->fresh()->dias_disponibles);
        $this->assertDatabaseHas('figura_tema', ['figura_id' => $this->mia->id, 'tema_paef_id' => $this->tema, 'tipo' => 'dominio']);
        Livewire::test(CreateFigura::class)->fillForm(['rfc' => 'EEEE800101EE5', 'nombre' => 'EVA', 'paterno' => 'E', 'rol_operativo_id' => $this->mia->rol_operativo_id])->call('create')->assertHasNoFormErrors();
        $this->assertSame(1, Figura::where('rfc', 'EEEE800101EE5')->value('coordinacion_zona_id'));
    }

    public function test_visita_anota_la_necesidad_en_la_figura(): void
    {
        $this->actingAs($this->formador);
        $e01 = TemaPaef::where('codigo', 'E01')->value('id');
        Repeater::fake();
        Livewire::test(CreateSeguimiento::class)->fillForm(['tipo' => 'visita', 'fecha' => now()->format('Y-m-d'), 'figura_id' => $this->mia->id, 'municipio' => 'TEMIXCO', 'horario' => 'Lunes y miércoles 17 a 19 h',
            'educandos' => 6, 'educandos_primaria' => 4, 'dificultades' => 'Fracciones', 'observacion' => ['items' => ['plan_sesion' => 'no'], 'notas' => ['plan_sesion' => 'Sin plan escrito'], 'valoracion' => ['individual' => 2]],
            'necesidades' => [['tema_paef_id' => $e01, 'descripcion' => 'Operaciones con fracciones', 'justificacion' => 'Dudas de los educandos de primaria']]])
            ->call('create')->assertHasNoFormErrors();
        $visita = Seguimiento::sole();
        $this->assertSame([1, 'TEMIXCO', 4, 'no', 2, [$e01]], [$visita->coordinacion_zona_id, $visita->municipio, $visita->educandos_primaria, $visita->observacion['items']['plan_sesion'], (int) $visita->observacion['valoracion']['individual'], $visita->temas()->pluck('temas_paef.id')->all()]);
        $this->assertDatabaseHas('anotaciones', ['figura_id' => $this->mia->id, 'tipo' => 'necesidad', 'tema_paef_id' => $e01]);
        $this->get(route('filament.admin.guia-observacion', $visita))->assertOk()->assertSeeInOrder(['Guía de observación', 'TEMIXCO', 'Sin plan escrito', 'Orienta de manera general', 'Operaciones con fracciones', 'Persona formadora/Técnica Docente']);
        $this->get(route('filament.admin.guia-observacion'))->assertOk()->assertSee('Espacio suficientemente amplio');
        $this->get("/admin/seguimiento/{$visita->id}")->assertOk()->assertSee('Dudas de los educandos de primaria');
    }

    public function test_la_visita_registra_quienes_mas_participaron_y_sale_en_el_formato_para_pdf_y_word(): void
    {
        $this->actingAs($this->formador);
        Repeater::fake();
        Livewire::test(CreateSeguimiento::class)->fillForm(['tipo' => 'visita', 'fecha' => now()->format('Y-m-d'), 'figura_id' => $this->mia->id, 'acuerdos' => 'Planear la sesión por escrito',
            'participantes' => [['tipo' => 'coordinador_zona', 'nombre' => 'LUISA PÉREZ', 'cargo' => ''], ['tipo' => 'dse', 'nombre' => 'JORGE RÍOS', 'cargo' => 'Jefatura de Departamento']]])
            ->call('create')->assertHasNoFormErrors();
        $visita = Seguimiento::sole();

        $this->get("/admin/seguimiento/{$visita->id}")->assertOk()->assertSee('JORGE RÍOS — Personal de la DSE, Jefatura de Departamento');
        $this->get(route('filament.admin.seguimiento-documento', $visita))->assertOk()->assertSee('Imprimir o guardar PDF')
            ->assertSeeInOrder(['Guía de observación', 'Planear la sesión por escrito', 'Personas que participaron', 'LUISA PÉREZ', 'Coordinador(a) de zona',
                'Persona Asesora', 'Persona formadora/Técnica Docente', 'Coordinador(a) de zona', 'Personal de la DSE · Jefatura de Departamento', 'JORGE RÍOS']);

        $word = $this->get(route('filament.admin.seguimiento-documento', ['seguimiento' => $visita, 'word' => 1]));
        $word->assertDownload('Visita de seguimiento '.now()->format('Y-m-d').' '.$this->mia->fresh()?->nombre_completo.'.doc');
        $this->assertStringContainsString('JORGE RÍOS', $word->streamedContent());
        $this->assertStringNotContainsString('Imprimir o guardar PDF', $word->streamedContent());
    }

    public function test_la_reunion_sale_con_su_registro_y_otra_zona_no_puede_abrirlo(): void
    {
        $reunion = Seguimiento::create(['tipo' => 'balance', 'fecha' => '2026-11-20', 'coordinacion_zona_id' => 1, 'formador_id' => $this->formador->id, 'lugar' => 'Plaza Centro',
            'asistentes' => 14, 'acuerdos' => 'Cerrar los eventos pendientes en el RAF', 'estatus' => 'pendiente',
            'participantes' => [['tipo' => 'tecnico_docente', 'nombre' => 'MARTA LUNA', 'cargo' => '']]]);

        $this->actingAs($this->coordinador)->get(route('filament.admin.seguimiento-documento', $reunion))->assertOk()
            ->assertSeeInOrder(['Reunión de balance educativo', 'Plaza Centro', '14', 'Cerrar los eventos pendientes en el RAF', 'Pendientes', 'MARTA LUNA', 'Realizó', $this->formador->name, 'Técnico(a) docente']);
        $this->actingAs(User::factory()->coordinador(2)->create())->get(route('filament.admin.seguimiento-documento', $reunion))->assertNotFound();
    }

    public function test_direccion_importa_desde_la_pantalla(): void
    {
        Storage::fake('local');
        $this->actingAs($this->direccion);
        $archivo = fn () => UploadedFile::fake()->createWithContent('raf.xlsx', file_get_contents($this->reporteRaf([['RfcParticipante' => 'FFFF800101FF6', 'ClaveEvento' => 'CZ-17-05-001-26']])));
        Livewire::test(ListImportaciones::class)->callAction('importar', ['archivo' => $archivo()])->assertHasNoActionErrors()->assertNotified('Reporte importado');
        $this->assertSame(3, RafRegistro::count());
        Livewire::test(ListPaefs::class)->callAction('importar', ['archivo' => $archivo()])->assertNotified('No se importó el archivo');
        $this->assertSame(1, Paef::count());
    }

    public function test_metas_por_zona_y_usuarios(): void
    {
        $this->actingAs($this->direccion);
        $k = FiguraPaef::where('clave', 'asesoria_hh')->value('id').'-1';
        Livewire::test(MetasPorZona::class)->set("valores.{$k}.1", 7)->set("valores.{$k}.2", 3)->call('guardar')->assertHasNoErrors();
        $this->assertSame(7, (int) MetaZona::where('coordinacion_zona_id', 1)->where('trimestre', 1)->value('meta'));
        Livewire::test(AdministrarUser::class)->callAction('create', ['name' => 'Nueva', 'email' => 'nueva@example.com', 'rol' => RolUsuario::Formador->value, 'coordinacion_zona_id' => 2, 'password' => 'una-clave-larga', 'activo' => true])->assertHasNoActionErrors();
        $nueva = User::where('email', 'nueva@example.com')->first();
        $this->assertSame([2, RolUsuario::Formador], [$nueva->coordinacion_zona_id, $nueva->rol]);
        Livewire::test(AdministrarUser::class)->callAction(TestAction::make('edit')->table($nueva), ['rol' => RolUsuario::Coordinador->value])->assertHasNoActionErrors();
        $this->assertSame(['coordinador'], $nueva->fresh()->getRoleNames()->all());
        Livewire::test(ViewFigura::class, ['record' => $this->mia->id])->callAction('acceso', ['email' => 'ana@example.com', 'rol' => 'formador', 'password' => 'otra-clave-larga'])->assertHasNoActionErrors();
        $this->assertSame($this->mia->id, User::where('email', 'ana@example.com')->value('figura_id'));
    }

    public function test_que_programar_propone_solo_figuras_vigentes_con_su_rol_abreviado(): void
    {
        $asesoria = RolOperativo::where('id_rol', 155)->value('id');
        $base = ['paterno' => 'P', 'coordinacion_zona_id' => 1, 'activa' => true, 'rol_operativo_id' => $asesoria];
        Figura::create($base + ['rfc' => 'BBBB800101BB2', 'nombre' => 'BEA', 'origen' => 'sasa']);
        Figura::create($base + ['rfc' => 'DDDD800101DD4', 'nombre' => 'DORA', 'origen' => 'raf']);
        Figura::create(['rfc' => 'EEEE800101EE5', 'nombre' => 'EVA', 'origen' => 'sasa', 'activa' => false] + $base);
        $otroRol = RolOperativo::where('id_rol', '<>', 155)->value('id');
        $soloRaf = Figura::create(['rfc' => 'FFFF800101FF6', 'nombre' => 'FER', 'paterno' => 'P', 'coordinacion_zona_id' => 1, 'activa' => true, 'origen' => 'raf', 'rol_operativo_id' => $otroRol]);
        $this->actingAs($this->formador);

        Livewire::withQueryParams(['trimestre' => '4'])->test(GuiaProgramacion::class)
            ->assertSee('1 figuras por invitar')->assertSeeInOrder(['P BEA', 'Asesoría HH'])
            ->assertDontSee('P DORA')->assertDontSee('P EVA')
            ->assertSeeHtml('sf-ap-estatal');
        $this->assertTrue(Figura::withoutGlobalScopes()->vigentes()->whereKey($soloRaf->id)->exists(), 'Un rol que SASA no reporta sigue saliendo aunque la figura solo venga del RAF.');
    }

    public function test_balance_guia_agenda_y_reporte(): void
    {
        $this->evento(['cupo' => 4]);
        $this->actingAs($this->formador);
        Livewire::withQueryParams(['trimestre' => '4'])->test(GuiaProgramacion::class)->assertSee('Falta 1 participación')->assertSee('4 lugares ya agendados');
        Livewire::test(Balance::class)->assertOk()->assertSee('TICCAD');
        Livewire::withQueryParams(['mes' => '2026-11'])->test(Agenda::class)->assertSee('E07')->call('mover', 1)->assertSet('mes', '2026-12');
        Livewire::test(Comparativo::class)->set('soloFaltantes', true)->callAction('reporte')->assertFileDownloaded();
        $libro = app(ReporteExcel::class)->generar(Paef::first(), 1, 'a4');
        $this->assertSame(['Resumen', 'Metas y avance', 'Figuras', 'Sin formación', 'Control mensual', 'Formadores', 'Agenda'], $libro->getSheetNames());
        $control = $libro->getSheetByName('Control mensual')->toArray();
        $this->assertSame(['Cursos en línea', 'Formaciones'], [$control[0][3], $control[0][4]]);
        $this->assertSame(['ANA', '0', '1', '0 / 1'], [mb_substr((string) $control[1][1], -3), $control[1][3], $control[1][4], $control[1][array_search('Feb (en línea / form.)', $control[0], true)]]);
        $this->assertStringNotContainsString('CARLA', json_encode($libro->getSheetByName('Figuras')->toArray()));
    }
}
