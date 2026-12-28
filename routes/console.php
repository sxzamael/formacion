<?php

use App\Enums\RolUsuario;
use App\Filament\Resources\UserResource;
use App\Models\Bitacora;
use App\Models\User;
use App\Services\Clasificador;
use App\Services\ImportadorFiguras;
use App\Services\ImportadorPaef;
use App\Services\ImportadorRaf;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('paef:importar {archivo} {--ejercicio=}', function (ImportadorPaef $s) {
    $paef = $s->importar($this->argument('archivo'), $this->option('ejercicio') ? (int) $this->option('ejercicio') : null);
    $this->info("PAEF {$paef->ejercicio}: ".number_format($paef->metas()->sum('meta')).' acciones programadas.');
    foreach ($paef->observaciones_importacion ?? [] as $aviso) {
        $this->warn('• '.$aviso);
    }
})->purpose('Carga las metas del Anexo 1 del PAEF');

Artisan::command('raf:importar {archivo}', function (ImportadorRaf $s) {
    $i = $s->importar($this->argument('archivo'));
    $this->table(['Filas', 'Nuevas', 'Actualizadas', 'Sin cambio', 'Retiradas', 'Eventos nuevos', 'Figuras nuevas'],
        [[$i->filas, $i->nuevas, $i->actualizadas, $i->sin_cambio, $i->retiradas, $i->eventos_nuevos, $i->figuras_nuevas]]);
    foreach ($i->avisos ?? [] as $aviso) {
        $this->warn('• '.$aviso);
    }
})->purpose('Carga incremental del reporte RAF');

Artisan::command('sefe:direccion {correo} {--nombre=Dirección de Servicios Educativos}', function () {
    Role::findOrCreate(RolUsuario::Direccion->value);
    if ($usuario = User::where('email', $this->argument('correo'))->first()) {
        $usuario->asignarRol(RolUsuario::Direccion)->update(['activo' => true]);
        $this->info('La cuenta ya existía: se le dio el rol de Dirección y conserva su contraseña.');

        return 0;
    }
    $clave = (string) $this->secret('Contraseña para la cuenta nueva');
    $v = Validator::make(['correo' => $this->argument('correo'), 'clave' => $clave], ['correo' => 'required|email', 'clave' => ['required', Password::default()]]);
    if ($v->fails()) {
        $this->error(implode(' ', $v->errors()->all()));

        return 1;
    }
    UserResource::guardar(['name' => $this->option('nombre'), 'email' => $this->argument('correo'), 'password' => $clave, 'activo' => true, 'rol' => RolUsuario::Direccion]);
    $this->info('Cuenta lista. Entra con '.$this->argument('correo').'.');

    return 0;
})->purpose('Da el rol de Dirección a una cuenta, y la crea si no existe');

Artisan::command('raf:reclasificar', fn (Clasificador $s) => $this->info($s->reclasificar().' eventos cambiaron de tema.'))
    ->purpose('Vuelve a aplicar las reglas de clasificación');

Artisan::command('figuras:importar {archivo}', fn (ImportadorFiguras $s) => $this->info(json_encode($s->importar($this->argument('archivo')))))
    ->purpose('Carga el padrón desde Excel (SASA, relación de PVS o BD FORMACIÓN)');

Artisan::command('figuras:sincronizar {--conexion=sasa} {--tabla=} {--revisar : Solo muestra qué columnas se reconocen}', function (ImportadorFiguras $s) {
    $tabla = $this->option('tabla') ?: config('sefe.tabla_figuras');
    if ($this->option('revisar')) {
        $this->table(['Dato', 'Columna en SASA'], collect($s->revisarColumnas($this->option('conexion'), $tabla))->map(fn ($c, $k) => [$k, $c ?? '— no encontrada —'])->values()->all());

        return;
    }
    $this->info(json_encode($s->sincronizar($this->option('conexion'), $tabla)));
})->purpose('Actualiza el padrón directo desde la tabla de figuras de SASA en SQL Server');

Schedule::command('model:prune', ['--model' => [Bitacora::class]])->dailyAt('03:15');

// Los correos a figuras se envían en cola: si el servidor no tiene un «queue:work» permanente, el cron los despacha cada minuto
if (config('sefe.cola_por_cron')) {
    Schedule::command('queue:work', ['--stop-when-empty', '--tries=3', '--max-time=50'])->everyMinute()->withoutOverlapping()->runInBackground();
}

if (config('sefe.sasa_habilitado')) {
    Schedule::command('figuras:sincronizar')->dailyAt('05:40');
}
