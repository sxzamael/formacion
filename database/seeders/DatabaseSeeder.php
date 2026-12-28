<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Catálogos base del módulo y, fuera de producción, una cuenta por rol para pruebas.
     */
    public function run(): void
    {
        $this->call([CatalogosSeeder::class, UsuariosPruebaSeeder::class]);
    }
}
