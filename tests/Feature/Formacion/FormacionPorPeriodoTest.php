<?php

namespace Tests\Feature\Formacion;

use App\Filament\Pages\FormacionPorPeriodo as Pagina;
use App\Models\User;
use App\Services\FormacionPorPeriodo;
use App\Services\ImportadorRaf;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

class FormacionPorPeriodoTest extends FormacionTestCase
{
    private const ANA = 'AAAA800101AA1';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-03-15');
        $marzo = ['FechaInicio' => '10/03/2026', 'FechaFin' => '10/03/2026'];
        $reunion = ['ClaveEvento' => 'CZ-17-01-002-26', 'Nombre del evento' => 'REUNION DE BALANCE MENSUAL', 'TipoEvento' => 'Reunión', 'FechaInicio' => '12/03/2026', 'FechaFin' => '12/03/2026'];
        app(ImportadorRaf::class)->importar($this->reporteRaf([
            $marzo + ['RfcParticipante' => self::ANA],
            $marzo + ['RfcParticipante' => 'TTTT800101TT1', 'nombreParticipante' => 'TERE', 'idRolParticipante' => 1, 'rolParticipante' => 'TECNICO DOCENTE'],
            $reunion + ['RfcParticipante' => self::ANA],
            $reunion + ['RfcParticipante' => 'VVVV800101VV1', 'nombreParticipante' => 'VERO', 'idRolParticipante' => 3, 'rolParticipante' => 'ASESOR EDUCATIVO'],
            ['ClaveEvento' => 'CZ-17-01-003-26', 'FechaInicio' => '10/02/2026', 'FechaFin' => '10/02/2026', 'RfcParticipante' => 'BBBB800101BB2', 'nombreParticipante' => 'BETO'],
            ['ClaveEvento' => 'CZ-17-02-004-26', 'icvecz' => 2, 'icveczParticipante' => 2, 'FechaInicio' => '05/03/2026', 'FechaFin' => '05/03/2026', 'RfcParticipante' => 'CCCC800101CC3', 'nombreParticipante' => 'CARLA'],
        ]));
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private function marzo(): array
    {
        return [CarbonImmutable::parse('2026-03-01'), CarbonImmutable::parse('2026-03-31')];
    }

    public function test_cuenta_a_cada_persona_una_vez_en_su_grupo_y_solo_lo_concluido_en_el_periodo(): void
    {
        $figuras = app(FormacionPorPeriodo::class)->figuras(...[...$this->marzo(), 1]);

        $this->assertSame(['pvs' => [self::ANA], 'tecnicos' => ['TTTT800101TT1'], 'voluntarias' => ['VVVV800101VV1']],
            $figuras->groupBy('grupo')->map(fn ($g) => $g->pluck('rfc')->all())->sortKeys()->all());
        $this->assertSame([2, 'A01, E07'], [$figuras->firstWhere('rfc', self::ANA)['participaciones'], $figuras->firstWhere('rfc', self::ANA)['temas']]);
    }

    public function test_filtra_por_tipo_de_formacion_y_calcula_la_parte_del_padron(): void
    {
        $reporte = app(FormacionPorPeriodo::class);

        $this->assertEqualsCanonicalizing([self::ANA, 'VVVV800101VV1'], $reporte->figuras(...[...$this->marzo(), 1, 'reunion'])->pluck('rfc')->all());
        $pvs = collect($reporte->resumen($reporte->figuras(...[...$this->marzo(), 1]), 1))->firstWhere('grupo', 'pvs');
        $this->assertSame([1, 2, 50.0], [$pvs['formadas_padron'], $pvs['padron'], $pvs['pct']]);
    }

    public function test_por_defecto_muestra_el_mes_actual_y_cada_coordinacion_ve_su_zona(): void
    {
        $this->actingAs(User::factory()->coordinador(2)->create());

        Livewire::test(Pagina::class)
            ->assertSet('desde', '2026-03-01')->assertSet('hasta', '2026-03-31')
            ->set('zona', '1')
            ->assertSee('CCCC800101CC3')->assertDontSee(self::ANA)
            ->callAction('excel')->assertFileDownloaded('Figuras con formación 2026-03-01 a 2026-03-31.xlsx');
    }

    public function test_fechas_al_reves_se_ordenan(): void
    {
        $this->actingAs(User::factory()->direccion()->create());

        Livewire::test(Pagina::class)->set('desde', '2026-03-31')->set('hasta', '2026-02-01')
            ->assertSee('BBBB800101BB2')->assertSee(self::ANA);
    }
}
