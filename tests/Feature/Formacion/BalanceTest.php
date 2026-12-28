<?php

namespace Tests\Feature\Formacion;

use App\Filament\Pages\Balance;
use App\Models\FiguraPaef;
use App\Models\Paef;
use App\Models\TemaPaef;
use App\Models\User;
use App\Services\Avance;
use App\Services\ImportadorRaf;
use Livewire\Livewire;

class BalanceTest extends FormacionTestCase
{
    private Paef $paef;

    private int $tema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tema = TemaPaef::where('codigo', 'E07')->value('id');
        $this->paef = Paef::create(['ejercicio' => 2026, 'estatus' => 'vigente']);
        $renglones = ['asesoria_hh' => 10, 'tecnico' => 2];
        foreach ($renglones as $clave => $meta) {
            $renglon = FiguraPaef::where('clave', $clave)->value('id');
            foreach ([1, 2, 3, 4] as $t) {
                $fila = ['tema_paef_id' => $this->tema, 'figura_paef_id' => $renglon, 'trimestre' => $t, 'meta' => $meta];
                $this->paef->metas()->create($fila);
                $this->paef->metasZona()->create($fila + ['coordinacion_zona_id' => 1]);
            }
        }

        // Cuernavaca, solo asesoría: 14 en febrero, 5 en mayo, 3 en julio y 2 en agosto. Técnicos docentes: ninguno.
        $filas = [];
        foreach (['02' => 14, '05' => 5, '07' => 3, '08' => 2] as $mes => $n) {
            for ($i = 1; $i <= $n; $i++) {
                $filas[] = ['ClaveEvento' => "CZ-17-01-0{$mes}-26", 'FechaInicio' => "10/{$mes}/2026", 'FechaFin' => "10/{$mes}/2026", 'RfcParticipante' => sprintf('PART8001%02d%03d', (int) $mes, $i)];
            }
        }
        app(ImportadorRaf::class)->importar($this->reporteRaf($filas));
    }

    public function test_la_meta_del_trimestre_suma_lo_que_falto_antes_por_renglon_y_resta_lo_adelantado(): void
    {
        $celda = app(Avance::class)->balance($this->paef, 8)['celdas'][$this->tema][1];

        $this->assertSame(['plan' => 12, 'ajuste' => 5, 'meta' => 17, 'mes' => 2, 'acum' => 5, 'falta' => 12, 'meta_mes' => 7], $celda);
    }

    public function test_la_meta_del_mes_reparte_lo_pendiente_entre_los_meses_que_quedan(): void
    {
        $metaDelMes = fn (int $mes) => app(Avance::class)->balance($this->paef, $mes)['celdas'][$this->tema][1]['meta_mes'];

        $this->assertSame([6, 7, 12], [$metaDelMes(7), $metaDelMes(8), $metaDelMes(9)]);
    }

    public function test_el_balance_muestra_el_rezago_y_la_meta_del_mes(): void
    {
        $this->actingAs(User::factory()->direccion()->create());

        Livewire::test(Balance::class)->set('mes', '8')->assertOk()->assertSeeText('5 / 17')->assertSeeText('incluye 5 de rezago')->assertSeeText('meta del mes 7');
    }
}
