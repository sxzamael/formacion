<?php

namespace Tests\Feature\Formacion;

use App\Models\Figura;
use App\Models\User;
use Database\Seeders\UsuariosPruebaSeeder;

class UsuariosPruebaTest extends FormacionTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(UsuariosPruebaSeeder::class);
    }

    private function entra(string $correo, string $url): int
    {
        $this->flushSession();
        auth()->logout();

        return $this->actingAs(User::where('email', $correo)->firstOrFail())->get($url)->getStatusCode();
    }

    public function test_cada_cuenta_de_prueba_tiene_el_alcance_de_su_rol(): void
    {
        $this->assertSame(
            ['admin' => [200, 200], 'direccion' => [200, 200], 'coordinador' => [200, 403], 'formador' => [200, 403], 'inactivo' => [403, 403], 'sinrol' => [403, 403]],
            collect(['admin' => 'admin@sefe.test', 'direccion' => 'direccion@sefe.test', 'coordinador' => 'coordinador.cz1@sefe.test',
                'formador' => 'formador.cz1@sefe.test', 'inactivo' => 'inactivo@sefe.test', 'sinrol' => 'sinrol@sefe.test'])
                ->map(fn (string $correo) => [$this->entra($correo, '/admin'), $this->entra($correo, '/admin/apariencia')])->all()
        );
    }

    public function test_cada_coordinacion_solo_ve_las_figuras_de_su_zona(): void
    {
        Figura::create(['rfc' => 'AAAA800101AA1', 'nombre' => 'ANA', 'paterno' => 'ALFA', 'coordinacion_zona_id' => 1]);
        Figura::create(['rfc' => 'CCCC800101CC3', 'nombre' => 'CARLA', 'paterno' => 'GAMA', 'coordinacion_zona_id' => 3]);

        $this->actingAs(User::where('email', 'coordinador.cz3@sefe.test')->firstOrFail());

        $this->assertSame(['CCCC800101CC3'], Figura::pluck('rfc')->all());
    }

    public function test_volver_a_sembrar_no_duplica_cuentas(): void
    {
        $this->seed(UsuariosPruebaSeeder::class);

        $this->assertSame(count(UsuariosPruebaSeeder::USUARIOS), User::count());
    }
}
