<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Color del texto de los títulos de sección («Botones y textos», «Datos generales»…). */
    public function up(): void
    {
        Schema::table('apariencia', function (Blueprint $table) {
            $table->string('encabezado', 7)->nullable()->after('texto');
        });
    }

    public function down(): void
    {
        Schema::table('apariencia', function (Blueprint $table) {
            $table->dropColumn('encabezado');
        });
    }
};
