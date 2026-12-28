<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Datos de identificación y necesidades de formación de la «Guía de observación para la visita al círculo de estudio». */
    public function up(): void
    {
        Schema::table('seguimientos', function (Blueprint $table) {
            $table->string('municipio', 120)->nullable()->after('lugar');
            $table->string('horario', 160)->nullable()->after('municipio');
            $table->unsignedInteger('educandos_alfabetizacion')->nullable()->after('educandos');
            $table->unsignedInteger('educandos_primaria')->nullable()->after('educandos_alfabetizacion');
            $table->unsignedInteger('educandos_secundaria')->nullable()->after('educandos_primaria');
            $table->json('necesidades')->nullable()->after('observacion');
        });
    }

    public function down(): void
    {
        Schema::table('seguimientos', function (Blueprint $table) {
            $table->dropColumn(['municipio', 'horario', 'educandos_alfabetizacion', 'educandos_primaria', 'educandos_secundaria', 'necesidades']);
        });
    }
};
