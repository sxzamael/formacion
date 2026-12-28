<?php

namespace Tests\Feature\Formacion;

use App\Filament\Resources\RafEventoResource\Pages\ListRafEventos;
use App\Filament\Resources\RafImportacionResource\Widgets\PendientesRaf;
use App\Filament\Widgets\Problematicas;
use App\Models\FiguraPaef;
use App\Models\RafEvento;
use App\Models\RolOperativo;
use App\Models\User;
use App\Services\ImportadorRaf;
use Livewire\Livewire;

class PendientesRafTest extends FormacionTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-21 10:00:00');
        app(ImportadorRaf::class)->importar($this->reporteRaf([
            ['ClaveEvento' => 'CZ-17-01-001-26'],
            ['ClaveEvento' => 'CZ-17-01-001-26', 'RfcParticipante' => 'BBBB800101BB2', 'idRolParticipante' => 999, 'rolParticipante' => 'ROL DESCONOCIDO'],
            ['ClaveEvento' => 'CZ-17-01-002-26', 'Status' => 1],
            ['ClaveEvento' => 'CZ-17-01-003-26', 'Status' => 1, 'FechaInicio' => '28/12/2026', 'FechaFin' => '28/12/2026'],
            ['ClaveEvento' => 'CZ-17-01-004-26', 'RfcParticipante' => ''],
            ['ClaveEvento' => 'CZ-17-01-005-26', 'RfcParticipante' => '', 'Etapa' => 'Inducción'],
            ['ClaveEvento' => 'CZ-17-01-006-26', 'FechaInicio' => '18/03/2023'],
            ['ClaveEvento' => 'CZ-17-01-007-26', 'Nombre del evento' => 'ZZZ EVENTO QUE NINGUNA REGLA RECONOCE'],
        ]));
    }

    public function test_cada_pendiente_reconoce_solo_los_eventos_que_le_tocan(): void
    {
        $claves = fn (string $scope) => RafEvento::query()->{$scope}()->orderBy('clave')->pluck('clave')->all();

        $this->assertSame(['CZ-17-01-007-26'], $claves('sinTema'));
        $this->assertSame(['CZ-17-01-002-26'], $claves('sinCerrar'));
        $this->assertSame(['CZ-17-01-004-26'], $claves('cerradosSinLista'));
        $this->assertSame(['CZ-17-01-006-26'], $claves('fechaDeOtroAnio'));
    }

    public function test_el_pendiente_desaparece_en_cuanto_se_corrige(): void
    {
        $this->actingAs(User::factory()->direccion()->create());
        Livewire::test(PendientesRaf::class)->assertSee('Roles sin renglón del PAEF')->assertSee('ROL DESCONOCIDO');

        RolOperativo::where('id_rol', 999)->firstOrFail()->update(['figura_paef_id' => FiguraPaef::where('clave', 'otras_pvs')->value('id')]);

        Livewire::test(PendientesRaf::class)->assertDontSee('Roles sin renglón del PAEF')->assertSee('Eventos que ya pasaron y siguen sin cerrar');
    }

    public function test_el_enlace_del_pendiente_abre_la_lista_ya_filtrada(): void
    {
        $this->actingAs(User::factory()->direccion()->create());

        $lista = Livewire::withQueryParams(['filters' => ['sin_cerrar' => ['isActive' => true]]])->test(ListRafEventos::class);

        $lista->assertCanSeeTableRecords(RafEvento::where('clave', 'CZ-17-01-002-26')->get())
            ->assertCanNotSeeTableRecords(RafEvento::where('clave', '<>', 'CZ-17-01-002-26')->get());
    }

    public function test_ocultar_un_aviso_heredado_solo_deja_avisar_lo_que_llegue_despues(): void
    {
        $this->actingAs(User::factory()->direccion()->create());
        Livewire::test(PendientesRaf::class)->assertSee('Fecha de inicio de otro año')->assertSee('CZ-17-01-006-26')
            ->call('ocultar', 'otro_anio')
            ->assertDontSee('CZ-17-01-006-26')->assertSee('Volver a mostrar');

        $this->assertDatabaseHas('bitacora', ['accion' => 'aviso', 'descripcion' => 'Ocultó 1 en «Fecha de inicio de otro año» de Pendientes del RAF']);
        $this->assertSame(1, RafEvento::fechaDeOtroAnio()->count(), 'ocultar no cambia los datos ni los conteos');

        RafEvento::where('clave', 'CZ-17-01-001-26')->update(['fecha_inicio' => '2023-05-02']);
        Livewire::test(PendientesRaf::class)->assertSee('CZ-17-01-001-26')->assertDontSee('CZ-17-01-006-26')->assertSee('Además hay 1 ya ocultos.')
            ->call('mostrar', 'otro_anio')
            ->assertSee('CZ-17-01-006-26')->assertDontSee('Volver a mostrar');
    }

    public function test_lo_oculto_tampoco_se_avisa_en_el_tablero(): void
    {
        $this->actingAs(User::factory()->direccion()->create());
        $this->assertSame(1, PendientesRaf::vigentes('sin_cerrar')->count());

        Livewire::test(PendientesRaf::class)->call('ocultar', 'sin_cerrar')->call('ocultar', 'sin_tema');

        $this->assertSame(0, PendientesRaf::vigentes('sin_cerrar')->count());
        Livewire::test(Problematicas::class)->assertDontSee('Eventos del RAF que no cuentan todavía');
    }

    public function test_solo_direccion_oculta_avisos(): void
    {
        $this->actingAs(User::factory()->coordinador(1)->create());

        Livewire::test(PendientesRaf::class)->assertForbidden();
    }
}
