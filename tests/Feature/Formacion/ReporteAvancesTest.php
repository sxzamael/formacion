<?php

namespace Tests\Feature\Formacion;

use App\Filament\Pages\ReporteAvances;
use App\Models\Apariencia;
use App\Models\FiguraPaef;
use App\Models\Paef;
use App\Models\ReporteAvance;
use App\Models\TemaPaef;
use App\Models\User;
use App\Services\ImportadorRaf;
use App\Services\ReporteAvances as Servicio;
use Livewire\Livewire;

class ReporteAvancesTest extends FormacionTestCase
{
    private Paef $paef;

    private int $ticcad;

    private int $balance;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-22 10:00:00');
        $this->paef = Paef::create(['ejercicio' => 2026, 'estatus' => 'vigente']);
        $renglon = FiguraPaef::where('clave', 'asesoria_hh')->value('id');
        $this->ticcad = TemaPaef::where('codigo', 'E07')->value('id');
        $this->balance = TemaPaef::where('apartado', 'acompanamiento')->where('accion', 'reunion')->value('id');
        foreach ([[$this->ticcad, 1, 4], [$this->ticcad, 2, 4], [$this->balance, 1, 10]] as [$tema, $trimestre, $meta]) {
            $this->paef->metas()->create(['tema_paef_id' => $tema, 'figura_paef_id' => $renglon, 'trimestre' => $trimestre, 'meta' => $meta]);
        }
        // TICCAD: 3 en febrero y 7 en mayo; uno más en noviembre que no entra al reporte de octubre.
        $filas = [];
        foreach (['02' => 3, '05' => 7, '11' => 1] as $mes => $n) {
            for ($i = 1; $i <= $n; $i++) {
                $filas[] = ['ClaveEvento' => "CZ-17-01-0{$mes}-26", 'FechaInicio' => "10/{$mes}/2026", 'FechaFin' => "10/{$mes}/2026", 'RfcParticipante' => sprintf('PART8001%02d%03d', (int) $mes, $i)];
            }
        }
        app(ImportadorRaf::class)->importar($this->reporteRaf($filas));
    }

    public function test_meta_anual_logro_al_mes_y_meta_modificada_por_tema(): void
    {
        $d = app(Servicio::class)->datos($this->paef, 10, [$this->balance => 8]);

        $estatal = collect($d['secciones'])->firstWhere('clave', 'estatal');
        $this->assertSame([$this->ticcad, 8, 10, 125.0, 10], [$estatal['filas'][0]['tema'], $estatal['filas'][0]['meta'], $estatal['filas'][0]['logro'], $estatal['filas'][0]['pct'], $estatal['filas'][0]['modificada']]);
        $this->assertSame([2 => 3, 5 => 7], array_filter($estatal['filas'][0]['meses']));
        $acompanamiento = collect($d['secciones'])->firstWhere('clave', 'acompanamiento');
        $this->assertSame([10, 0, 8, -20.0], [$acompanamiento['meta'], $acompanamiento['logro'], $acompanamiento['modificada'], $acompanamiento['incremento']]);
        $this->assertSame([18, 18, 0.0], [$d['meta'], $d['modificada'], $d['incremento']]);
    }

    public function test_la_direccion_guarda_el_reporte_del_mes_y_lo_imprime(): void
    {
        $this->actingAs(User::factory()->direccion()->create());

        Livewire::test(ReporteAvances::class)->assertSet('mes', 11)
            ->set('mes', 10)->set("modificadas.{$this->balance}", 8)->set('justificacion', 'Se priorizaron las reuniones.')->set('elaboroNombre', 'Persona de prueba')
            ->call('guardar')->assertHasNoErrors();

        $reporte = ReporteAvance::sole();
        $this->assertSame([10, 8, 10, 'Persona de prueba'], [$reporte->mes, $reporte->metas_modificadas[$this->balance], $reporte->metas_modificadas[$this->ticcad], $reporte->elaboro_nombre]);
        $this->get(route('filament.admin.imprimir-reporte-avances', $reporte))->assertOk()
            ->assertSeeInOrder(['FORMATO PARA MODIFICAR METAS', 'METAS ESTATALES', 'Logro al mes de octubre', 'ACCIONES DE ACOMPAÑAMIENTO', 'Total general', 'Se priorizaron las reuniones.', 'Persona de prueba'], false);
        Livewire::test(ReporteAvances::class)->set('mes', 10)->assertSet('justificacion', 'Se priorizaron las reuniones.')
            ->callAction('word')->assertFileDownloaded('Reporte de avances PAEF 2026 - octubre.doc');
    }

    public function test_los_cargos_de_las_firmas_salen_de_apariencia_y_cada_reporte_guarda_los_suyos(): void
    {
        $this->actingAs(User::factory()->direccion()->create());
        Livewire::test(ReporteAvances::class)->assertSet('autorizoCargo', Apariencia::IDENTIDAD['cargo_autoriza']);

        Apariencia::query()->updateOrCreate(['id' => 1], Apariencia::INSTITUCIONAL + ['cargo_autoriza' => 'Directora General del IEEA de Oaxaca']);
        Livewire::test(ReporteAvances::class)->set('mes', 10)
            ->assertSet('autorizoCargo', 'Directora General del IEEA de Oaxaca')->assertSet('elaboroCargo', Apariencia::IDENTIDAD['cargo_elabora'])
            ->call('guardar')->assertHasNoErrors();

        Apariencia::query()->findOrFail(1)->update(['cargo_autoriza' => 'Otro cargo']);
        Livewire::test(ReporteAvances::class)->set('mes', 10)->assertSet('autorizoCargo', 'Directora General del IEEA de Oaxaca')
            ->set('mes', 11)->assertSet('autorizoCargo', 'Otro cargo');
    }

    public function test_solo_la_direccion_entra_al_reporte(): void
    {
        $reporte = ReporteAvance::create(['paef_id' => $this->paef->id, 'mes' => 10, 'fecha' => '2026-10-31']);
        $this->actingAs(User::factory()->coordinador(1)->create());

        $this->get('/admin/reporte-de-avances')->assertForbidden();
        $this->get(route('filament.admin.imprimir-reporte-avances', $reporte))->assertForbidden();
    }
}
