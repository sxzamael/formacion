<?php

namespace Tests\Feature\Formacion;

use App\Filament\Pages\Control;
use App\Filament\Pages\Formadores;
use App\Filament\Resources\RafEventoResource\Pages\ListRafEventos;
use App\Models\Constancia;
use App\Models\Curso;
use App\Models\Figura;
use App\Models\FiguraPaef;
use App\Models\RafEvento;
use App\Models\RolOperativo;
use App\Models\User;
use App\Services\ImportadorRaf;
use Livewire\Livewire;

class FiltrosTest extends FormacionTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-22 10:00:00');
    }

    public function test_eventos_del_raf_se_filtran_por_periodo_impartio_etapa_y_clasificacion(): void
    {
        app(ImportadorRaf::class)->importar($this->reporteRaf([
            ['ClaveEvento' => 'CZ-17-01-001-26', 'FechaInicio' => '09/02/2026', 'FechaFin' => '10/02/2026'],
            ['ClaveEvento' => 'CZ-17-01-002-26', 'FechaInicio' => '05/05/2026', 'FechaFin' => '06/05/2026', 'Etapa' => 'Inicial', 'crfc' => 'GOGO800101BB2', 'nombreFigura' => 'OTRA FORMADORA'],
            ['ClaveEvento' => 'CZ-17-01-003-26', 'FechaInicio' => '01/09/2026', 'FechaFin' => '02/09/2026', 'Clasificacion' => 'Microrregión'],
        ]));
        [$febrero, $mayo, $septiembre] = RafEvento::orderBy('clave')->get()->all();
        $this->actingAs(User::factory()->direccion()->create());

        Livewire::test(ListRafEventos::class)
            ->assertCanSeeTableRecords([$febrero, $mayo, $septiembre])
            ->filterTable('periodo', ['desde' => '2026-04-01', 'hasta' => '2026-06-30'])
            ->assertCanSeeTableRecords([$mayo])->assertCanNotSeeTableRecords([$febrero, $septiembre])
            ->resetTableFilters()
            ->filterTable('rfc_formador', 'GOGO800101BB2')
            ->assertCanSeeTableRecords([$mayo])->assertCanNotSeeTableRecords([$febrero, $septiembre])
            ->resetTableFilters()
            ->filterTable('etapa', 'Inicial')
            ->assertCanSeeTableRecords([$mayo])->assertCanNotSeeTableRecords([$febrero, $septiembre])
            ->resetTableFilters()
            ->filterTable('clasificacion', 'Microrregión')
            ->assertCanSeeTableRecords([$septiembre])->assertCanNotSeeTableRecords([$febrero, $mayo]);
    }

    public function test_control_por_figura_muestra_por_mes_quien_participo_y_quien_no(): void
    {
        $rol = RolOperativo::where('id_rol', 155)->value('id');
        Figura::create(['rfc' => 'AAAA800101AA1', 'nombre_completo' => 'ALFA BETA ANA', 'coordinacion_zona_id' => 1, 'rol_operativo_id' => $rol, 'activa' => true]);
        Figura::create(['rfc' => 'BBBB800101BB2', 'nombre_completo' => 'BETA BEA', 'coordinacion_zona_id' => 1, 'rol_operativo_id' => $rol, 'activa' => true]);
        app(ImportadorRaf::class)->importar($this->reporteRaf([['FechaInicio' => '09/02/2026', 'FechaFin' => '10/02/2026', 'RfcParticipante' => 'AAAA800101AA1']]));
        $this->actingAs(User::factory()->coordinador(1)->create());

        Livewire::test(Control::class)
            ->set('situacion', 'c2')->assertSee('ALFA BETA ANA')->assertDontSee('BETA BEA')
            ->set('situacion', 'm2')->assertSee('BETA BEA')->assertDontSee('ALFA BETA ANA')
            ->set('situacion', 'm3')->assertSee('ALFA BETA ANA')->assertSee('BETA BEA');
    }

    public function test_actividad_de_formadores_marca_en_rojo_a_quien_esta_de_baja(): void
    {
        Figura::create(['rfc' => 'FOFO800101AA1', 'nombre_completo' => 'FORMADORA DE BAJA', 'coordinacion_zona_id' => 1, 'activa' => false]);
        Figura::create(['rfc' => 'GOGO800101BB2', 'nombre_completo' => 'FORMADORA ACTIVA', 'coordinacion_zona_id' => 1, 'activa' => true]);
        app(ImportadorRaf::class)->importar($this->reporteRaf([
            ['ClaveEvento' => 'CZ-17-01-001-26'],
            ['ClaveEvento' => 'CZ-17-01-002-26', 'crfc' => 'GOGO800101BB2'],
        ]));
        $this->actingAs(User::factory()->direccion()->create());

        Livewire::test(Formadores::class)
            ->assertSeeInOrder(['FORMADORA ACTIVA', 'FORMADORA DE BAJA', 'Baja'])
            ->assertSeeHtml('<tr class="sf-baja">');
    }

    public function test_control_por_figura_separa_cursos_en_linea_de_formaciones_con_totales_por_mes(): void
    {
        $rol = RolOperativo::where('id_rol', 155)->value('id');
        $ana = Figura::create(['rfc' => 'AAAA800101AA1', 'nombre_completo' => 'ALFA BETA ANA', 'coordinacion_zona_id' => 1, 'rol_operativo_id' => $rol, 'activa' => true]);
        $bea = Figura::create(['rfc' => 'BBBB800101BB2', 'nombre_completo' => 'BETA BEA', 'coordinacion_zona_id' => 1, 'rol_operativo_id' => $rol, 'activa' => true]);
        [$enLinea, $soloConstancia] = Curso::orderBy('orden')->limit(2)->get()->all();
        Constancia::create(['figura_id' => $ana->id, 'curso_id' => $soloConstancia->id, 'ejercicio' => 2026, 'fecha' => '2026-03-01', 'situacion' => 'APROBADO']);
        app(ImportadorRaf::class)->importar($this->reporteRaf([
            ['ClaveEvento' => 'CZ-17-01-001-26'],
            ['ClaveEvento' => 'CZ-17-01-002-26'],
            ['ClaveEvento' => 'CZ-17-01-002-26', 'RfcParticipante' => 'BBBB800101BB2'],
        ]));
        RafEvento::where('clave', 'CZ-17-01-001-26')->update(['curso_id' => $enLinea->id]);
        RafEvento::where('clave', 'CZ-17-01-002-26')->update(['curso_id' => null]);
        $this->actingAs(User::factory()->coordinador(1)->create());

        Livewire::test(Control::class)
            ->assertViewHas('matriz', fn (array $m) => [$m['AAAA800101AA1']['total_linea'], $m['AAAA800101AA1']['total_formacion'], $m['AAAA800101AA1']['meses'][2]] === [2, 1, ['linea' => 1, 'formacion' => 1]]
                && [$m['BBBB800101BB2']['total_linea'], $m['BBBB800101BB2']['total_formacion']] === [0, 1])
            ->assertViewHas('totales', fn (array $t) => $t[2] === ['linea' => 1, 'formacion' => 2] && $t[3] === ['linea' => 0, 'formacion' => 0])
            ->assertSee('Le falta')
            ->assertSeeHtml('class="sf-enlace-ficha"')
            ->set('rol', (string) FiguraPaef::where('clave', 'tecnico')->value('id'))
            ->assertViewHas('totales', fn (array $t) => $t[2] === ['linea' => 0, 'formacion' => 0]);
    }
}
