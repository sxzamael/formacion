<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cargos que firman el reporte de avances, para no dejar fijo el del INEEA Morelos. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('apariencia', function (Blueprint $table) {
            $table->string('cargo_elabora', 150)->nullable()->after('entidad');
            $table->string('cargo_autoriza', 150)->nullable()->after('cargo_elabora');
        });
    }

    public function down(): void
    {
        Schema::table('apariencia', function (Blueprint $table) {
            $table->dropColumn(['cargo_elabora', 'cargo_autoriza']);
        });
    }
};
