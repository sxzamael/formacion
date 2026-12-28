<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Logotipos e institución configurables, para cambiar la imagen o usar el sistema en otro estado. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('apariencia', function (Blueprint $table) {
            $table->string('logo')->nullable()->after('daltonismo');
            $table->string('icono')->nullable()->after('logo');
            $table->string('institucion', 200)->nullable()->after('icono');
            $table->string('entidad', 80)->nullable()->after('institucion');
        });
    }

    public function down(): void
    {
        Schema::table('apariencia', function (Blueprint $table) {
            $table->dropColumn(['logo', 'icono', 'institucion', 'entidad']);
        });
    }
};
