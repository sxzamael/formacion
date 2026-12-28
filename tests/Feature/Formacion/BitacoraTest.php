<?php

namespace Tests\Feature\Formacion;

use App\Enums\RolUsuario;
use App\Filament\Resources\RafImportacionResource\Pages\ListImportaciones;
use App\Filament\Resources\UserResource;
use App\Models\Bitacora;
use App\Models\Figura;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

class BitacoraTest extends FormacionTestCase
{
    private User $direccion;

    protected function setUp(): void
    {
        parent::setUp();
        $this->direccion = User::factory()->direccion()->create();
    }

    public function test_una_edicion_guarda_quien_y_el_valor_anterior_y_el_nuevo(): void
    {
        $this->actingAs($this->direccion);
        $figura = Figura::create(['rfc' => 'AAAA800101AA1', 'nombre_completo' => 'ANA ALFA', 'telefono' => '7770000000', 'coordinacion_zona_id' => 1]);

        $figura->update(['telefono' => '7771111111']);

        $edicion = Bitacora::where('accion', 'edito')->sole();
        $this->assertSame([$this->direccion->id, 'Figura', $figura->id, 'Figura «ANA ALFA»'], [$edicion->user_id, $edicion->modelo, $edicion->modelo_id, $edicion->descripcion]);
        $this->assertSame(['telefono' => ['7770000000', '7771111111']], $edicion->cambios);
        $this->assertSame(1, Bitacora::where('accion', 'creo')->count());
    }

    public function test_no_guarda_contrasenas_ni_ediciones_sin_cambios_y_anota_el_cambio_de_rol(): void
    {
        $this->actingAs($this->direccion);
        $usuario = UserResource::guardar(['name' => 'Nueva', 'email' => 'nueva@example.com', 'password' => 'una-clave-larga', 'activo' => true, 'rol' => RolUsuario::Formador]);

        $usuario->update(['password' => 'otra-clave-larga']);
        $usuario->update(['name' => 'Nueva']);
        $usuario->asignarRol(RolUsuario::Coordinador);

        $this->assertArrayNotHasKey('password', Bitacora::where('accion', 'creo')->sole()->cambios ?? []);
        $this->assertSame(0, Bitacora::where('accion', 'edito')->count());
        $this->assertSame([[null, 'formador'], ['formador', 'coordinador']], Bitacora::where('accion', 'permiso')->orderBy('id')->get()->map(fn (Bitacora $b) => $b->cambios['rol'])->all());
    }

    public function test_una_importacion_deja_un_solo_renglon_con_el_archivo(): void
    {
        Storage::fake('local');
        $this->actingAs($this->direccion);
        $archivo = UploadedFile::fake()->createWithContent('raf enero.xlsx', file_get_contents($this->reporteRaf([[], ['RfcParticipante' => 'BBBB800101BB2']])));

        Livewire::test(ListImportaciones::class)->callAction('importar', ['archivo' => $archivo])->assertNotified('Reporte importado');

        $this->assertSame(1, Figura::withoutGlobalScopes()->where('rfc', 'BBBB800101BB2')->count());
        $importo = Bitacora::sole();
        $this->assertSame(['importo', 'Importó «raf enero.xlsx»', 'RafImportacion'], [$importo->accion, $importo->descripcion, $importo->modelo]);
    }

    public function test_entradas_fallidas_salidas_y_procesos_sin_sesion(): void
    {
        Figura::create(['rfc' => 'AAAA800101AA1', 'nombre_completo' => 'ANA ALFA', 'coordinacion_zona_id' => 1]);
        $this->assertSame(0, Bitacora::count());

        Auth::attempt(['email' => $this->direccion->email, 'password' => 'incorrecta']);

        $fallo = Bitacora::sole();
        $this->assertSame(['fallo', $this->direccion->id], [$fallo->accion, $fallo->user_id]);

        $this->actingAs($this->direccion);
        auth()->logout();
        auth()->logout();
        $this->assertSame(1, Bitacora::where('accion', 'salio')->where('user_id', $this->direccion->id)->count());
    }

    public function test_se_depuran_los_movimientos_mas_viejos_que_el_plazo(): void
    {
        $this->actingAs($this->direccion);
        $viejo = Bitacora::registrar('descargo', 'Descargó «viejo.xlsx»');
        $viejo?->forceFill(['created_at' => now()->subDays(731)])->save();
        Bitacora::registrar('descargo', 'Descargó «nuevo.xlsx»');

        $this->artisan('model:prune', ['--model' => [Bitacora::class]])->assertSuccessful();

        $this->assertSame(['Descargó «nuevo.xlsx»'], Bitacora::pluck('descripcion')->all());
    }
}
