<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Quiénes más estuvieron en la visita o reunión (coordinación de zona, técnico docente, DSE…), para el formato y sus firmas. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seguimientos', function (Blueprint $table) {
            $table->json('participantes')->nullable()->after('formador_id');
        });
    }

    public function down(): void
    {
        Schema::table('seguimientos', function (Blueprint $table) {
            $table->dropColumn('participantes');
        });
    }
};
