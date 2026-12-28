<?php

namespace Tests\Feature\Formacion;

use App\Enums\EstatusEvento;
use App\Filament\Pages\VisitasPorAtender;
use App\Filament\Resources\FiguraResource\Pages\ListFiguras;
use App\Filament\Resources\FiguraResource\Pages\ViewFigura;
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
use Livewire\Livewire;

class EstatusYVisitasTest extends FormacionTestCase
{
    private User $coordinadora;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-22 10:00:00');
        $this->coordinadora = User::factory()->coordinador(1)->create();
    }

    /** @param  array<string, mixed>  $datos */
    private function figura(string $rfc, string $nombre, array $datos = []): Figura
    {
        return Figura::create($datos + ['rfc' => $rfc, 'nombre_completo' => $nombre, 'coordinacion_zona_id' => 1, 'activa' => true, 'origen' => 'sasa',
            'rol_operativo_id' => RolOperativo::where('id_rol', 155)->value('id')]);
    }

    public function test_la_zona_registra_baja_por_tramitar_y_la_figura_deja_de_programarse(): void
    {
        $ana = $this->figura('AAAA800101AA1', 'ALFA ANA');
        $evento = Evento::create(['coordinacion_zona_id' => 1, 'tema_paef_id' => TemaPaef::where('codigo', 'E07')->value('id'), 'nombre' => 'E07', 'etapa' => 'Continua', 'tipo_evento' => 'Curso',
            'modalidad' => 'A distancia', 'fecha_inicio' => '2027-01-15', 'fecha_fin' => '2027-01-15', 'estatus' => EstatusEvento::Programado]);
        $evento->figuras()->attach($ana->id);
        $this->actingAs($this->coordinadora);

        Livewire::test(ViewFigura::class, ['record' => $ana->id])
            ->callAction('estatus', ['estatus_operativo' => 'baja_por_tramitar', 'estatus_operativo_nota' => null])
            ->assertHasFormErrors(['estatus_operativo_nota' => 'required'])
            ->fillForm(['estatus_operativo_nota' => 'No asiste desde octubre'])->callMountedAction()
            ->assertHasNoFormErrors();

        $ana->refresh();
        $this->assertSame(['baja_por_tramitar', 'No asiste desde octubre', $this->coordinadora->id], [$ana->estatus_operativo, $ana->estatus_operativo_nota, $ana->estatus_operativo_por]);
        $this->assertTrue($ana->activa, 'El estatus de SASA no se toca.');
        $this->assertFalse(Figura::disponibles()->whereKey($ana->id)->exists());
        $this->assertSame([], $evento->figuras()->pluck('figuras.id')->all());
        Livewire::test(ListFiguras::class)->filterTable('estatus_operativo', 'baja_por_tramitar')->assertCanSeeTableRecords([$ana])
            ->assertTableColumnFormattedStateSet('estatus_operativo', 'Baja por tramitar en SASA', $ana);
    }

    public function test_el_estatus_se_pone_a_varias_figuras_y_sasa_cierra_la_baja_pendiente(): void
    {
        $ana = $this->figura('AAAA800101AA1', 'ALFA ANA');
        $bea = $this->figura('BBBB800101BB2', 'BETA BEA');
        $this->actingAs($this->coordinadora);
        Livewire::test(ListFiguras::class)->selectTableRecords([$ana, $bea])
            ->callAction(TestAction::make('estatus')->table()->bulk(), ['estatus_operativo' => 'baja_por_tramitar', 'estatus_operativo_nota' => 'Dejaron el círculo']);
        $this->assertSame(2, Figura::where('estatus_operativo', 'baja_por_tramitar')->count());

        $cuenta = app(ImportadorFiguras::class)->importar($this->excel(['Figuras' => [
            ['RFC', 'CZ', 'PATERNO', 'NOMBRE', 'DESCSITUACION'], ['AAAA800101AA1', 1, 'ALFA', 'ANA', 'BAJA'], ['BBBB800101BB2', 1, 'BETA', 'BEA', 'ACTIVO'],
        ]]));

        $this->assertSame(1, $cuenta['bajas_tramitadas']);
        $this->assertSame([false, null], [$ana->fresh()->activa, $ana->fresh()->estatus_operativo]);
        $this->assertSame([true, 'baja_por_tramitar'], [$bea->fresh()->activa, $bea->fresh()->estatus_operativo], 'Si SASA aún la tiene activa, la baja sigue pendiente.');
    }

    public function test_visitas_por_atender_agrupa_por_microrregion_y_lista_a_quien_falta_visitar(): void
    {
        $this->figura('AAAA800101AA1', 'ALFA ANA', ['microregion' => 'MR NORTE', 'circulo_estudio' => '101']);
        $bea = $this->figura('BBBB800101BB2', 'BETA BEA', ['microregion' => 'MR NORTE', 'circulo_estudio' => '102']);
        $cami = $this->figura('CCCC800101CC3', 'CAMI CRUZ', ['microregion' => 'MR SUR']);
        $this->figura('DDDD800101DD4', 'DORA DIAZ', ['microregion' => 'MR SUR', 'estatus_operativo' => 'sin_actividad']);
        $this->figura('EEEE800101EE5', 'EVA ESPINO');
        $this->figura('FFFF800101FF6', 'FER FUENTES', ['microregion' => 'MR OTRA ZONA', 'coordinacion_zona_id' => 2]);
        app(ImportadorRaf::class)->importar($this->reporteRaf([['ClaveEvento' => 'CZ-17-01-020-26', 'FechaInicio' => '10/05/2026', 'FechaFin' => '10/05/2026']]));
        RafEvento::query()->update(['tema_paef_id' => TemaPaef::where('accion', 'visita')->value('id')]);
        Seguimiento::create(['tipo' => 'visita', 'coordinacion_zona_id' => 1, 'formador_id' => $this->coordinadora->id, 'figura_id' => $cami->id, 'fecha' => '2026-11-20']);
        $this->actingAs($this->coordinadora);

        $pagina = Livewire::test(VisitasPorAtender::class)->set('periodo', 'a4');
        $grupos = collect($pagina->viewData('grupos'))->keyBy('grupo');

        $this->assertSame(['MR NORTE', 'MR SUR', 'Sin dato en el padrón'], $grupos->keys()->all(), 'Otra zona no aparece; lo que no tiene dato va al final.');
        $this->assertSame([2, 1, 1, '2026-05-10'], [$grupos['MR NORTE']['figuras'], $grupos['MR NORTE']['visitadas'], $grupos['MR NORTE']['pendientes'], $grupos['MR NORTE']['ultima']]);
        $this->assertSame([$bea->id], array_column($grupos['MR NORTE']['por_visitar'], 'id'));
        $this->assertSame([1, 1, 0, 100], [$grupos['MR SUR']['figuras'], $grupos['MR SUR']['visitadas'], $grupos['MR SUR']['pendientes'], $grupos['MR SUR']['cobertura']], 'La visita de SEFE cuenta y la figura sin actividad no.');
        $pagina->assertSee('BETA BEA')->assertSee('CE 102');

        $pagina->set('periodo', 't4');
        $this->assertSame(0, collect($pagina->viewData('grupos'))->firstWhere('grupo', 'MR NORTE')['visitadas'], 'La visita de mayo no cuenta en el 4.º trimestre.');
        $pagina->set('agrupar', 'circulo_estudio')->assertSee('101')->assertSee('102');
    }
}
