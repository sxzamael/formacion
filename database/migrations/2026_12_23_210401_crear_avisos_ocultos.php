<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Avisos de «Pendientes del RAF» que Dirección dio por vistos, uno por evento o rol: los nuevos siguen apareciendo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('avisos_ocultos', function (Blueprint $table) {
            $table->id();
            $table->string('aviso', 20);
            $table->unsignedBigInteger('modelo_id');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['aviso', 'modelo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avisos_ocultos');
    }
};
