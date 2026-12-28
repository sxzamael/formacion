<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Reporte mensual de avances del PAEF, que también sirve para solicitar la modificación de metas a la Dirección Nacional. */
    public function up(): void
    {
        Schema::create('reportes_avance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paef_id')->constrained('paefs')->cascadeOnDelete();
            $table->unsignedTinyInteger('mes');
            $table->date('fecha');
            $table->boolean('por_mes')->default(false);
            $table->json('metas_modificadas')->nullable();
            $table->text('justificacion')->nullable();
            $table->string('elaboro_nombre', 160)->nullable();
            $table->string('elaboro_cargo', 160)->nullable();
            $table->string('autorizo_nombre', 160)->nullable();
            $table->string('autorizo_cargo', 160)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['paef_id', 'mes']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reportes_avance');
    }
};
