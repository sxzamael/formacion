<?php

namespace Database\Seeders;

use App\Enums\RolUsuario;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Una cuenta por rol para probar permisos y alcance por zona. Contraseña de todas: «password».
 * No corre en producción: ahí las cuentas se dan de alta en Administración → Usuarios.
 */
class UsuariosPruebaSeeder extends Seeder
{
    public const CONTRASENA = 'password';

    /** correo => [nombre, rol (null = sin rol), zona, activo] */
    public const USUARIOS = [
        'admin@sefe.test' => ['Administración del sistema', 'super_admin', null, true],
        'direccion@sefe.test' => ['Dirección de Servicios Educativos', RolUsuario::Direccion, null, true],
        'coordinador.cz1@sefe.test' => ['Coordinación Cuernavaca', RolUsuario::Coordinador, 1, true],
        'coordinador.cz3@sefe.test' => ['Coordinación Cuautla', RolUsuario::Coordinador, 3, true],
        'formador.cz1@sefe.test' => ['Formador Cuernavaca', RolUsuario::Formador, 1, true],
        'formador.cz3@sefe.test' => ['Formadora Cuautla', RolUsuario::Formador, 3, true],
        'inactivo@sefe.test' => ['Formador dado de baja', RolUsuario::Formador, 1, false],
        'sinrol@sefe.test' => ['Cuenta registrada sin rol', null, null, true],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('UsuariosPruebaSeeder no corre en producción.');

            return;
        }

        foreach ([User::superAdmin(), ...array_map(fn (RolUsuario $r) => $r->value, RolUsuario::cases())] as $rol) {
            Role::findOrCreate($rol, 'web');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::USUARIOS as $correo => [$nombre, $rol, $zona, $activo]) {
            $usuario = User::updateOrCreate(['email' => $correo], [
                'name' => $nombre, 'password' => self::CONTRASENA, 'coordinacion_zona_id' => $zona, 'activo' => $activo,
            ]);
            $usuario->forceFill(['email_verified_at' => now()])->save();
            match (true) {
                $rol instanceof RolUsuario => $usuario->asignarRol($rol),
                is_string($rol) => $usuario->syncRoles([$rol]),
                default => $usuario->syncRoles([]),
            };
        }
    }
}
