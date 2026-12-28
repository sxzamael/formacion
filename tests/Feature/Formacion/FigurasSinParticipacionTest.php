<?php

namespace Tests\Feature\Formacion;

use App\Filament\Pages\FigurasSinParticipacion;
use App\Models\Constancia;
use App\Models\Curso;
use App\Models\Figura;
use App\Models\RolOperativo;
use App\Models\User;
use App\Services\ImportadorRaf;
use Livewire\Livewire;

class FigurasSinParticipacionTest extends FormacionTestCase
{
    /** @var array<string, Figura> */
    private array $figuras = [];

    private Curso $curso;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-22 10:00:00');
        $rol = RolOperativo::where('id_rol', 155)->value('id');
        foreach (['anterior' => ['AAAA800101AA1', 1], 'nunca' => ['BBBB800101BB2', 1], 'este_anio' => ['CCCC800101CC3', 1], 'otra_zona' => ['DDDD800101DD4', 2]] as $clave => [$rfc, $zona]) {
            $this->figuras[$clave] = Figura::create(['rfc' => $rfc, 'nombre_completo' => mb_strtoupper($clave), 'coordinacion_zona_id' => $zona, 'rol_operativo_id' => $rol, 'activa' => true,
                'telefono' => '777 123 4567', 'email' => "{$clave}@example.com"]);
        }
        app(ImportadorRaf::class)->importar($this->reporteRaf([
            ['ClaveEvento' => 'CZ-17-01-001-24', 'EventoAnnio' => 2024, 'FechaInicio' => '09/05/2024', 'FechaFin' => '10/05/2024', 'RfcParticipante' => 'AAAA800101AA1'],
            ['ClaveEvento' => 'CZ-17-01-002-26', 'FechaInicio' => '09/03/2026', 'FechaFin' => '10/03/2026', 'RfcParticipante' => 'CCCC800101CC3'],
        ]));
        $this->curso = Curso::orderBy('orden')->firstOrFail();
        Constancia::create(['figura_id' => $this->figuras['anterior']->id, 'curso_id' => $this->curso->id, 'ejercicio' => 2025, 'fecha' => '2025-06-15', 'situacion' => 'APROBADO']);
    }

    public function test_la_coordinacion_ve_a_sus_figuras_sin_formacion_en_el_anio_con_su_historial_de_otros_anios(): void
    {
        $this->actingAs(User::factory()->coordinador(1)->create());

        Livewire::test(FigurasSinParticipacion::class)
            ->assertCanSeeTableRecords([$this->figuras['anterior'], $this->figuras['nunca']])
            ->assertCanNotSeeTableRecords([$this->figuras['este_anio'], $this->figuras['otra_zona']])
            ->assertTableColumnStateSet('ultima', '2025-06-15', $this->figuras['anterior'])
            ->assertTableColumnStateSet('anios', '2024, 2025', $this->figuras['anterior'])
            ->assertTableColumnStateSet('cursos', [$this->curso->nombre], $this->figuras['anterior'])
            ->assertTableColumnStateSet('ultima', null, $this->figuras['nunca'])
            ->filterTable('historial', 'previa')
            ->assertCanSeeTableRecords([$this->figuras['anterior']])
            ->assertCanNotSeeTableRecords([$this->figuras['nunca']]);
    }

    public function test_la_fecha_del_filtro_cambia_quien_cuenta_como_sin_participacion(): void
    {
        $this->actingAs(User::factory()->direccion()->create());

        Livewire::test(FigurasSinParticipacion::class)
            ->assertCanSeeTableRecords([$this->figuras['otra_zona']])
            ->filterTable('desde', ['sin_desde' => '2025-01-01'])
            ->assertCanNotSeeTableRecords([$this->figuras['anterior'], $this->figuras['este_anio']])
            ->filterTable('desde', ['sin_desde' => '2026-04-01'])
            ->assertCanSeeTableRecords([$this->figuras['anterior'], $this->figuras['este_anio']]);
    }

    public function test_la_coordinacion_descarga_la_lista_con_datos_de_contacto(): void
    {
        $this->actingAs(User::factory()->coordinador(1)->create());

        Livewire::test(FigurasSinParticipacion::class)->callAction('excel')->assertFileDownloaded('Figuras sin participación 2026-12-22.xlsx');

        $this->assertDatabaseHas('bitacora', ['accion' => 'descargo', 'cambios' => json_encode(['figuras' => 2])]);
    }
}
