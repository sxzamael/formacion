<?php

namespace Tests\Feature\Formacion;

use App\Filament\Widgets\AvancePorTema;
use App\Filament\Widgets\AvanceZonasGrafica;
use App\Filament\Widgets\Problematicas;
use App\Models\FiguraPaef;
use App\Models\Paef;
use App\Models\TemaPaef;
use App\Models\User;
use App\Services\Avance;
use App\Services\ImportadorRaf;
use Livewire\Livewire;

class TableroTest extends FormacionTestCase
{
    private Paef $paef;

    protected function setUp(): void
    {
        parent::setUp();
        $tema = TemaPaef::where('codigo', 'E07')->value('id');
        $this->paef = Paef::create(['ejercicio' => 2026, 'estatus' => 'vigente']);
        foreach (['asesoria_hh' => 10, 'tecnico' => 2] as $clave => $meta) {
            foreach ([1, 2, 3, 4] as $t) {
                $this->paef->metas()->create(['tema_paef_id' => $tema, 'figura_paef_id' => FiguraPaef::where('clave', $clave)->value('id'), 'trimestre' => $t, 'meta' => $meta]);
            }
        }

        // Solo asesoría en Cuernavaca: 14 en febrero, 5 en mayo, 3 en julio y 2 en agosto (corte del RAF: 10 de agosto)
        $filas = [];
        foreach (['02' => 14, '05' => 5, '07' => 3, '08' => 2] as $mes => $n) {
            for ($i = 1; $i <= $n; $i++) {
                $filas[] = ['ClaveEvento' => "CZ-17-01-0{$mes}-26", 'FechaInicio' => "10/{$mes}/2026", 'FechaFin' => "10/{$mes}/2026", 'RfcParticipante' => sprintf('PART8001%02d%03d', (int) $mes, $i)];
            }
        }
        app(ImportadorRaf::class)->importar($this->reporteRaf($filas));
    }

    public function test_lo_esperado_son_los_meses_del_periodo_transcurridos_al_corte(): void
    {
        $avance = app(Avance::class);

        $this->assertSame([66.7, 66.7, 0.0], [$avance->esperado(2026), $avance->esperado(2026, [3]), $avance->esperado(2026, [4])]);
        $this->assertSame(['ok', 'alerta', 'mal', 'sin'], [Avance::semaforo(70.0, 66.7), Avance::semaforo(55.0, 66.7), Avance::semaforo(50.0, 66.7), Avance::semaforo(null, 66.7)]);
    }

    public function test_el_ritmo_mensual_reparte_la_meta_del_trimestre_en_sus_meses(): void
    {
        $this->assertSame(['real' => [0, 14, 0, 0, 5, 0, 3, 2, 0, 0, 0, 0], 'meta' => array_fill(0, 12, 4)], app(Avance::class)->porMes($this->paef));
    }

    public function test_el_avance_por_tema_no_deja_que_un_rol_cubra_a_otro(): void
    {
        $tema = app(Avance::class)->porTema($this->paef)[0];

        $this->assertSame([48, 24, 24, 50.0], [$tema['meta'], $tema['real'], $tema['efectivo'], $tema['pct']]);
    }

    public function test_la_comparacion_por_zona_incluye_oficinas_estatales_al_final(): void
    {
        $zonas = array_map(fn (array $z) => $z['zona']->nombre, app(Avance::class)->porZona($this->paef));

        $this->assertSame('OFICINAS ESTATALES', end($zonas));
        $this->assertContains('CUERNAVACA', $zonas);
    }

    public function test_el_tablero_muestra_graficas_y_problematicas(): void
    {
        $this->actingAs(User::factory()->direccion()->create());

        $this->get('/admin')->assertOk();
        $anio = ['pageFilters' => ['periodo' => 'a4']];
        Livewire::test(Problematicas::class, $anio)->assertSee('1 tema muy por debajo de lo esperado (66.7 %)')->assertSee('E07 50 %');
        Livewire::test(AvancePorTema::class, $anio)->assertSee('debería llevarse 66.7 %');
        Livewire::test(AvanceZonasGrafica::class, $anio)->assertOk();
    }
}
