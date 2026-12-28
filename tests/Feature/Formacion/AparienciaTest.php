<?php

namespace Tests\Feature\Formacion;

use App\Filament\Pages\Apariencia as Pagina;
use App\Models\Apariencia;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Support\Colors\Color;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

class AparienciaTest extends FormacionTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->direccion()->create());
    }

    /** @param  array<string, string|bool>  $colores */
    private function guardar(array $colores): Testable
    {
        $pagina = Livewire::test(Pagina::class);
        foreach ($colores as $campo => $valor) {
            $pagina->set("data.{$campo}", $valor);
        }

        return $pagina->call('guardar');
    }

    public function test_los_juegos_predefinidos_tienen_contraste_suficiente(): void
    {
        $this->assertSame([[], []], [Apariencia::problemas(Apariencia::INSTITUCIONAL), Apariencia::problemas(Apariencia::ALTO_CONTRASTE)]);
    }

    public function test_sin_personalizar_el_panel_usa_los_colores_institucionales(): void
    {
        $this->get('/admin/apariencia')->assertOk()
            ->assertSee('--sf-menu:#343B2B', false)->assertSee('--sf-boton:#5C6449', false)->assertSee('images/logo_horizontal.png', false)
            ->assertDontSee('--gray-500:'.Color::Stone[700], false);
    }

    public function test_alto_contraste_y_daltonismo_cambian_botones_textos_y_colores_de_estado(): void
    {
        $this->guardar(Apariencia::ALTO_CONTRASTE)->assertHasNoErrors();

        $this->assertSame(Apariencia::ALTO_CONTRASTE, Apariencia::colores());
        $this->assertSame('#BC4C00', Apariencia::estado('mal'));
        $this->get('/admin/apariencia')
            ->assertSee('--sf-boton:#3A4030;--sf-boton-texto:#FFFFFF', false)
            ->assertSee('--gray-950:#0C0A09;--gray-400:'.Color::Stone[600], false)
            ->assertSee(Color::Blue[600], false);
    }

    public function test_rechaza_combinaciones_que_no_se_leerian(): void
    {
        $this->guardar(['boton' => '#5C6449', 'boton_texto' => '#6B7356', 'menu_texto' => '#3A4030', 'fondo' => '#333333'])
            ->assertHasErrors(['data.boton_texto', 'data.menu_texto', 'data.fondo']);

        $this->assertSame(0, Apariencia::count());
    }

    public function test_solo_direccion_cambia_la_apariencia(): void
    {
        $this->actingAs(User::factory()->coordinador(1)->create())->get('/admin/apariencia')->assertForbidden();
    }

    public function test_el_color_de_los_titulos_de_seccion_se_configura_con_contraste_suficiente(): void
    {
        $this->guardar(['encabezado' => '#EEEEEE'])->assertHasErrors(['data.encabezado']);

        $this->guardar(['encabezado' => '#7A1F3D'])->assertHasNoErrors();

        $this->assertSame('#7A1F3D', Apariencia::colores()['encabezado']);
        $this->get('/admin/apariencia')->assertSee('--sf-encabezado:#7A1F3D', false)->assertSee('Títulos de sección');
    }

    public function test_el_logotipo_el_icono_y_la_institucion_se_configuran_y_vuelven_a_los_de_origen(): void
    {
        Storage::fake('public');

        Livewire::test(Pagina::class)->fillForm([
            'logo' => UploadedFile::fake()->image('logo.png', 600, 150), 'icono' => UploadedFile::fake()->image('icono.png', 64, 64),
            'institucion' => 'Instituto Estatal de Educación para Adultos de Oaxaca', 'entidad' => 'Oaxaca',
        ])->call('guardar')->assertHasNoErrors();

        $guardado = Apariencia::identidadGuardada();
        Storage::disk('public')->assertExists([(string) $guardado['logo'], (string) $guardado['icono']]);
        $identidad = Apariencia::identidad();
        $this->assertSame([Storage::disk('public')->url((string) $guardado['logo']), 'Estado de Oaxaca'], [$identidad['logo'], Apariencia::ambitoEstatal()]);
        $this->get('/admin/apariencia')->assertSee($identidad['logo'], false)->assertSee($identidad['icono'], false)->assertDontSee('images/logo_horizontal.png', false);
        $this->get('/jornada')->assertSee($identidad['logo'], false)->assertSee($identidad['icono'], false);

        Livewire::test(Pagina::class)->callAction(TestAction::make('altoContraste')->schemaComponent('juegos'))->call('guardar')->assertHasNoErrors();
        $this->assertSame([$guardado, Apariencia::ALTO_CONTRASTE['boton']], [Apariencia::identidadGuardada(), Apariencia::colores()['boton']]);

        Livewire::test(Pagina::class)->fillForm(['logo' => null, 'icono' => null, 'institucion' => '', 'entidad' => ''])->call('guardar')->assertHasNoErrors();

        Storage::disk('public')->assertMissing([(string) $guardado['logo'], (string) $guardado['icono']]);
        $this->assertSame([asset(Apariencia::IDENTIDAD['logo']), Apariencia::IDENTIDAD['institucion'], 'Estado de Morelos'],
            [Apariencia::identidad()['logo'], Apariencia::identidad()['institucion'], Apariencia::ambitoEstatal()]);
    }
}
