<?php

namespace Tests\Feature\Formacion;

use App\Filament\Resources\ReglaClasificacionResource\Pages\AdministrarReglaClasificacion;
use App\Models\ReglaClasificacion;
use App\Models\TemaPaef;
use App\Models\User;
use App\Services\Clasificador;
use App\Services\ImportadorRaf;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

class ReglasClasificacionTest extends FormacionTestCase
{
    public function test_gana_la_primera_regla_por_prioridad_y_respeta_el_tipo_de_evento(): void
    {
        $tema = TemaPaef::where('codigo', 'E07')->value('id');
        ReglaClasificacion::create(['prioridad' => 1, 'patron' => 'PRUEBA ESPECIAL', 'tipo_evento' => 'Taller', 'tema_paef_id' => $tema, 'activa' => true]);
        $clasificador = app(Clasificador::class);

        $this->assertSame($tema, $clasificador->reglaPara('Prueba especial: reunión de balance', 'Taller')?->tema_paef_id);
        $this->assertSame('REUNION.*(BA?LANCE|ANALISIS)', $clasificador->reglaPara('Prueba especial: reunión de balance', 'Curso')?->patron);
    }

    public function test_la_vista_previa_cuenta_los_eventos_importados_que_reconoce(): void
    {
        app(ImportadorRaf::class)->importar($this->reporteRaf([[], ['ClaveEvento' => 'CZ-17-01-002-26', 'Nombre del evento' => 'E07. Uso de las TICCAD (2a. edición)']]));

        $this->assertSame(2, app(Clasificador::class)->coincidencias('TICCAD')['total']);
        $this->assertSame(['total' => 1, 'ejemplos' => ['E07. Uso de las TICCAD (2a. edición)']], app(Clasificador::class)->coincidencias('2A EDICION'));
        $this->assertSame(0, app(Clasificador::class)->coincidencias('TICCAD', 'Taller')['total']);
        $this->assertSame(0, app(Clasificador::class)->coincidencias('TICCAD(')['total']);
    }

    public function test_probar_un_nombre_dice_en_que_tema_cuenta(): void
    {
        $this->actingAs(User::factory()->direccion()->create());

        Livewire::test(AdministrarReglaClasificacion::class)
            ->callAction(TestAction::make('probar')->table(), ['nombre' => 'Reunión de análisis de resultados'])
            ->assertNotified('Cuenta como '.TemaPaef::where('codigo', 'A01')->firstOrFail()->etiqueta)
            ->callAction(TestAction::make('probar')->table(), ['nombre' => 'Convivencia de fin de año'])
            ->assertNotified('Ninguna regla lo reconoce');
    }
}
