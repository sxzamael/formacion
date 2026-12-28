<?php

namespace Tests\Feature\Formacion;

use App\Enums\EstatusEvento;
use App\Filament\Resources\FiguraResource\Pages\EditFigura;
use App\Filament\Resources\FiguraResource\Pages\ListFiguras;
use App\Filament\Resources\FiguraResource\Pages\ViewFigura;
use App\Filament\Resources\FiguraResource\RelationManagers\ConstanciasRelationManager;
use App\Filament\Resources\FiguraResource\RelationManagers\SeguimientosRelationManager;
use App\Mail\MensajeFigura;
use App\Models\Bitacora;
use App\Models\Constancia;
use App\Models\CoordinacionZona;
use App\Models\Curso;
use App\Models\Evento;
use App\Models\Figura;
use App\Models\RafEvento;
use App\Models\RolOperativo;
use App\Models\Seguimiento;
use App\Models\TemaPaef;
use App\Models\User;
use App\Services\ImportadorFiguras;
use App\Services\ImportadorRaf;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

class FigurasContactoTest extends FormacionTestCase
{
    private Figura $ana;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-22 10:00:00');
        $this->ana = $this->figura('AAAA800101AA1', 'ANA', 1, 'ana@example.com');
    }

    private function figura(string $rfc, string $nombre, int $zona, ?string $email, bool $activa = true): Figura
    {
        return Figura::create(['rfc' => $rfc, 'nombre' => $nombre, 'paterno' => 'ALFA', 'coordinacion_zona_id' => $zona, 'activa' => $activa, 'email' => $email,
            'telefono' => '777 123 4567', 'rol_operativo_id' => RolOperativo::where('id_rol', 155)->value('id')]);
    }

    public function test_el_volcado_de_sasa_junta_sus_dos_hojas_y_guarda_domicilio_y_adscripcion(): void
    {
        $ruta = $this->excel([
            'SASA PowerBI' => [
                ['iCveCZ', 'cDesMRegion', 'cDesUO', 'iCveCE', 'cDesSituacionCE', 'iNumEduCE', 'cRFC', 'cPaterno', 'cNombre', 'cDesSituacion', 'cDesMSituacion', 'cDomicilio', 'cNumExt', 'cColonia', 'iCodPostal', 'iNumHijos', 'cEMail'],
                [2, 'MR NORTE', 'UO 12', '4455', 'ACTIVO', 9, 'BBBB800101BB2', 'BETA', 'BEA', 'ACTIVO', null, 'AV MORELOS', '12', 'CENTRO', '62000', 2, null],
            ],
            'DB Acreditación' => [
                ['RFC', 'CZ', 'PATERNO', 'NOMBRE', 'ESCOLARIDAD', 'EMAILPERSONAL', 'DESCSITUACION'],
                ['BBBB800101BB2', 2, 'BETA', 'BEA', 5, 'bea@example.com', 'ACTIVO'],
            ],
        ]);

        $cuenta = app(ImportadorFiguras::class)->importar($ruta);

        $this->assertSame([1, 0], [$cuenta['nuevas'], $cuenta['repetidas']]);
        $bea = Figura::withoutGlobalScopes()->where('rfc', 'BBBB800101BB2')->sole();
        $this->assertSame(
            ['AV MORELOS 12', 'CENTRO', '62000', 'MR NORTE', 'UO 12', '4455', 'ACTIVO', 9, 2, 'bea@example.com', null],
            [$bea->domicilio, $bea->colonia, $bea->codigo_postal, $bea->microregion, $bea->unidad_operativa, $bea->circulo_estudio, $bea->situacion_circulo,
                $bea->educandos_circulo, $bea->hijos, $bea->email, $bea->escolaridad],
        );
        $this->assertNotNull($bea->actualizado_sasa_at);
        $this->assertSame('bea@example.com', $bea->datos_sasa['EMAILPERSONAL'] ?? null);
        $this->assertSame('MR NORTE', $bea->datos_sasa['CDESMREGION'] ?? null);
    }

    public function test_cursos_en_linea_juntan_las_constancias_con_lo_que_reporta_el_raf(): void
    {
        [$conConstancia, $soloRaf] = Curso::orderBy('orden')->limit(2)->get()->all();
        Constancia::create(['figura_id' => $this->ana->id, 'curso_id' => $conConstancia->id, 'ejercicio' => 2026, 'fecha' => '2026-05-10', 'situacion' => 'APROBADO']);
        app(ImportadorRaf::class)->importar($this->reporteRaf([
            ['ClaveEvento' => 'CZ-17-01-001-26'],
            ['ClaveEvento' => 'CZ-17-01-002-26', 'aprobado' => 0],
        ]));
        RafEvento::where('clave', 'CZ-17-01-001-26')->update(['curso_id' => $conConstancia->id]);
        RafEvento::where('clave', 'CZ-17-01-002-26')->update(['curso_id' => $soloRaf->id]);
        $this->actingAs(User::factory()->coordinador(1)->create());

        Livewire::test(ConstanciasRelationManager::class, ['ownerRecord' => $this->ana, 'pageClass' => ViewFigura::class])
            ->assertOk()->assertSee('Cursos en línea')
            ->assertTableColumnStateSet('raf', 'Acreditado', "{$conConstancia->id}-2026")
            ->assertTableColumnStateSet('constancia', 'APROBADO', "{$conConstancia->id}-2026")
            ->assertTableColumnStateSet('origen', ['Constancia', 'RAF'], "{$conConstancia->id}-2026")
            ->assertTableColumnStateSet('raf', 'No aprobado', "{$soloRaf->id}-2026")
            ->assertTableColumnStateSet('constancia', null, "{$soloRaf->id}-2026");
    }

    public function test_visitas_juntan_las_de_sefe_con_las_que_el_raf_reporta_recibidas_y_realizadas(): void
    {
        $visita = TemaPaef::where('accion', 'visita')->value('id');
        app(ImportadorRaf::class)->importar($this->reporteRaf([
            ['ClaveEvento' => 'CZ-17-01-010-26', 'Nombre del evento' => 'VISITA A CIRCULO', 'crfc' => 'FOFO800101AA1', 'nombreFigura' => 'FORMADORA'],
            ['ClaveEvento' => 'CZ-17-01-011-26', 'Nombre del evento' => 'VISITA QUE HIZO ANA', 'crfc' => 'AAAA800101AA1', 'RfcParticipante' => 'BBBB800101BB2'],
        ]));
        RafEvento::query()->update(['tema_paef_id' => $visita]);
        $formadora = User::factory()->formador(1)->create();
        $sefe = Seguimiento::create(['tipo' => 'visita', 'coordinacion_zona_id' => 1, 'formador_id' => $formadora->id, 'figura_id' => $this->ana->id, 'fecha' => '2026-03-01', 'lugar' => 'Círculo Centro']);
        $this->actingAs(User::factory()->coordinador(1)->create());

        Livewire::test(SeguimientosRelationManager::class, ['ownerRecord' => $this->ana, 'pageClass' => ViewFigura::class])
            ->assertOk()
            ->assertTableColumnStateSet('origen', 'SEFE', "s{$sefe->id}")
            ->assertTableColumnStateSet('quien', $formadora->name, "s{$sefe->id}")
            ->assertSee('VISITA A CIRCULO · Acreditado')
            ->assertSee('Realizó la visita')
            ->assertSee('VISITA QUE HIZO ANA · 1 visitadas');
    }

    public function test_una_figura_que_causa_baja_sale_de_los_eventos_futuros_y_conserva_los_pasados(): void
    {
        $tema = TemaPaef::where('codigo', 'E07')->value('id');
        $evento = fn (string $fecha, EstatusEvento $estatus) => Evento::create(['coordinacion_zona_id' => 1, 'tema_paef_id' => $tema, 'nombre' => 'E07', 'etapa' => 'Continua', 'tipo_evento' => 'Curso',
            'modalidad' => 'A distancia', 'fecha_inicio' => $fecha, 'fecha_fin' => $fecha, 'estatus' => $estatus]);
        $futuro = $evento('2027-01-15', EstatusEvento::Programado);
        $pasado = $evento('2026-11-10', EstatusEvento::Realizado);
        $bea = $this->figura('BBBB800101BB2', 'BEA', 1, null);
        foreach ([$futuro, $pasado] as $e) {
            $e->figuras()->attach([$this->ana->id, $bea->id]);
        }

        $this->ana->update(['activa' => false]);
        $this->actingAs(User::factory()->coordinador(1)->create());
        Livewire::test(ListFiguras::class)->selectTableRecords([$bea])->callAction(TestAction::make('baja')->table()->bulk());

        $this->assertFalse($bea->fresh()->activa);
        $this->assertSame([], $futuro->figuras()->pluck('figuras.id')->all());
        $this->assertEqualsCanonicalizing([$this->ana->id, $bea->id], $pasado->figuras()->pluck('figuras.id')->all());
        $this->get(route('filament.admin.lista-asistencia', $futuro))->assertOk()->assertDontSee('ALFA ANA');
    }

    public function test_el_correo_se_personaliza_y_solo_llega_a_figuras_activas_con_correo_de_la_zona(): void
    {
        Mail::fake();
        $sinCorreo = $this->figura('BBBB800101BB2', 'BEA', 1, 'no-es-correo');
        $inactiva = $this->figura('CCCC800101CC3', 'CAMI', 1, 'cami@example.com', false);
        $this->figura('DDDD800101DD4', 'DORA', 2, 'dora@example.com');
        $this->actingAs(User::factory()->coordinador(1)->create(['email' => 'coordinacion@example.com']));

        Livewire::test(ListFiguras::class)
            ->filterTable('activa', null)
            ->selectTableRecords([$this->ana, $sinCorreo, $inactiva])
            ->callAction(TestAction::make('correo')->table()->bulk(), ['asunto' => 'Taller para {nombre}', 'mensaje' => "Hola, {nombre}:\n\nTe esperamos en {zona}."])
            ->assertHasNoFormErrors()->assertNotified('1 correos en cola de envío');

        Mail::assertQueuedCount(1);
        Mail::assertQueued(MensajeFigura::class, fn (MensajeFigura $m) => $m->hasTo('ana@example.com') && $m->asunto === 'Taller para Ana'
            && str_contains($m->mensaje, 'Te esperamos en '.CoordinacionZona::find(1)?->nombre) && $m->hasReplyTo('coordinacion@example.com'));
        $this->assertSame(1, Bitacora::where('accion', 'envio')->count());
    }

    public function test_la_prueba_de_correo_solo_llega_a_quien_la_envia(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->coordinador(1)->create(['email' => 'coordinacion@example.com']));

        Livewire::test(ViewFigura::class, ['record' => $this->ana->id])
            ->callAction('correo', ['asunto' => 'Aviso', 'mensaje' => 'Hola, {nombre}', 'prueba' => true])
            ->assertHasNoFormErrors();

        Mail::assertQueued(MensajeFigura::class, fn (MensajeFigura $m) => $m->hasTo('coordinacion@example.com') && ! $m->hasTo('ana@example.com')
            && $m->asunto === '[Prueba] Aviso' && $m->mensaje === 'Hola, Ana');
        Mail::assertQueuedCount(1);
    }

    public function test_ver_contactos_muestra_telefono_y_correo_de_las_figuras_elegidas(): void
    {
        $this->actingAs(User::factory()->coordinador(1)->create());

        Livewire::test(ListFiguras::class)
            ->selectTableRecords([$this->ana])
            ->mountAction(TestAction::make('contactos')->table()->bulk())
            ->assertMountedActionModalSee(['ana@example.com', '777 123 4567', 'Copiar correos']);
    }

    public function test_el_perfil_edita_domicilio_y_adscripcion_salvo_lo_que_viene_de_sasa(): void
    {
        $this->actingAs(User::factory()->coordinador(1)->create());

        Livewire::test(EditFigura::class, ['record' => $this->ana->id])
            ->fillForm(['sexo' => 'M', 'fecha_nacimiento' => '1980-01-01', 'domicilio' => 'AV MORELOS 12', 'colonia' => 'CENTRO', 'codigo_postal' => '62000', 'microregion' => 'MR NORTE', 'circulo_estudio' => '4455'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame(['M', 'AV MORELOS 12', 'CENTRO', '62000', 'MR NORTE', '4455'], array_values($this->ana->fresh()->only(['sexo', 'domicilio', 'colonia', 'codigo_postal', 'microregion', 'circulo_estudio'])));

        $this->ana->update(['origen' => 'sasa']);
        Livewire::test(EditFigura::class, ['record' => $this->ana->id])->assertFormFieldDisabled('domicilio')->assertFormFieldDisabled('sexo')->assertFormFieldEnabled('telefono');
        Livewire::test(ViewFigura::class, ['record' => $this->ana->id])->assertSee(['AV MORELOS 12', 'MR NORTE', '(46 años)']);
    }
}
