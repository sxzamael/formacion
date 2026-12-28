<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Más datos del volcado de SASA y de la base de Acreditación: domicilio, adscripción y círculo de estudio. */
    public function up(): void
    {
        Schema::table('figuras', function (Blueprint $table) {
            $table->string('domicilio', 250)->nullable()->after('localidad');
            $table->string('colonia', 160)->nullable()->after('domicilio');
            $table->string('codigo_postal', 10)->nullable()->after('colonia');
            $table->string('microregion', 120)->nullable()->after('codigo_postal');
            $table->string('unidad_operativa', 160)->nullable()->after('microregion');
            $table->string('circulo_estudio', 40)->nullable()->after('unidad_operativa');
            $table->string('situacion_circulo', 80)->nullable()->after('circulo_estudio');
            $table->unsignedInteger('educandos_circulo')->nullable()->after('situacion_circulo');
            $table->string('motivo_situacion', 160)->nullable()->after('fecha_situacion');
            $table->unsignedTinyInteger('hijos')->nullable()->after('fecha_nacimiento');
            $table->timestamp('actualizado_sasa_at')->nullable()->after('origen');
        });
    }

    public function down(): void
    {
        Schema::table('figuras', function (Blueprint $table) {
            $table->dropColumn(['domicilio', 'colonia', 'codigo_postal', 'microregion', 'unidad_operativa', 'circulo_estudio', 'situacion_circulo', 'educandos_circulo', 'motivo_situacion', 'hijos', 'actualizado_sasa_at']);
        });
    }
};
