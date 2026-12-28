<?php

namespace Tests\Feature\Formacion;

use App\Filament\Resources\CoordinacionZonaResource\Pages\AdministrarCoordinacionZona;
use App\Filament\Resources\CursoResource\Pages\AdministrarCurso;
use App\Filament\Resources\FiguraPaefResource\Pages\AdministrarFiguraPaef;
use App\Models\CoordinacionZona;
use App\Models\Curso;
use App\Models\FiguraPaef;
use App\Models\TemaPaef;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

class CatalogosTest extends FormacionTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->direccion()->create());
    }

    public function test_la_clave_de_una_zona_no_cambia_al_editarla(): void
    {
        $zona = CoordinacionZona::findOrFail(2);

        Livewire::test(AdministrarCoordinacionZona::class)
            ->callAction(TestAction::make(EditAction::class)->table($zona), ['id' => 9, 'nombre' => 'YAUTEPEC NORTE', 'activa' => false])
            ->assertHasNoFormErrors();

        $this->assertSame(['YAUTEPEC NORTE', false], [$zona->fresh()->nombre, (bool) $zona->fresh()->activa]);
        $this->assertNull(CoordinacionZona::find(9));
    }

    public function test_no_se_pueden_agregar_renglones_del_paef_pero_si_ajustar_sus_requisitos(): void
    {
        $renglon = FiguraPaef::where('clave', 'otras_pvs')->firstOrFail();

        $pagina = Livewire::test(AdministrarFiguraPaef::class);

        $pagina->assertActionDoesNotExist(CreateAction::class);
        $pagina->callAction(TestAction::make(EditAction::class)->table($renglon), ['clave' => 'otra_clave', 'requiere_visita' => true])->assertHasNoFormErrors();
        $this->assertSame(['otras_pvs', true], [$renglon->fresh()->clave, $renglon->fresh()->requiere_visita]);
    }

    public function test_un_curso_con_expresion_invalida_no_se_guarda(): void
    {
        $datos = ['nombre' => 'CURSO NUEVO', 'nombre_corto' => 'Nuevo', 'orden' => 20, 'tema_paef_id' => TemaPaef::where('apartado', 'nacional')->value('id')];

        Livewire::test(AdministrarCurso::class)
            ->callAction(CreateAction::class, $datos + ['patron' => 'CURSO (NUEVO'])
            ->assertHasFormErrors(['patron']);

        $this->assertDatabaseMissing('cursos', ['nombre' => 'CURSO NUEVO']);
        Livewire::test(AdministrarCurso::class)->callAction(CreateAction::class, $datos + ['patron' => 'CURSO NUEVO|NUEVO CURSO'])->assertHasNoFormErrors();
        $this->assertSame('Nuevo', Curso::reconocer('nuevo curso de prueba')?->nombre_corto);
    }
}
