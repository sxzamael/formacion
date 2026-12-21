<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cursos en línea de la Dirección Académica (Jornada Nacional de Formación)
        Schema::create('cursos', function (Blueprint $t) {
            $t->id();
            $t->string('nombre', 160)->unique();
            $t->string('nombre_corto', 40);
            $t->string('patron', 255);
            $t->foreignId('tema_paef_id')->constrained('temas_paef');
            $t->unsignedInteger('orden')->default(0);
            $t->timestamps();
        });

        Schema::table('raf_eventos', function (Blueprint $t) {
            $t->foreignId('curso_id')->nullable()->constrained('cursos');
        });

        // Constancia obtenida en plataforma; no cuenta para metas hasta que el evento esté en el RAF
        Schema::create('constancias', function (Blueprint $t) {
            $t->id();
            $t->foreignId('figura_id')->constrained('figuras')->cascadeOnDelete();
            $t->foreignId('curso_id')->constrained('cursos');
            $t->unsignedInteger('ejercicio');
            $t->string('situacion', 80)->nullable();
            $t->date('fecha')->nullable();
            $t->timestamps();
            $t->unique(['figura_id', 'curso_id', 'ejercicio']);
        });

        Schema::create('anotaciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('figura_id')->constrained('figuras')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users');
            $t->string('tipo', 20)->index(); // no_participo | objetivo | necesidad | interes | nota
            $t->string('motivo', 40)->nullable();
            $t->foreignId('tema_paef_id')->nullable()->constrained('temas_paef');
            $t->foreignId('curso_id')->nullable()->constrained('cursos');
            $t->date('para_fecha')->nullable();
            $t->text('texto')->nullable();
            $t->boolean('atendida')->default(false);
            $t->timestamps();
        });

        Schema::create('fechas_clave', function (Blueprint $t) {
            $t->id();
            $t->string('titulo', 160);
            $t->date('inicio')->index();
            $t->date('fin')->nullable();
            $t->string('detalle', 400)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fechas_clave');
        Schema::dropIfExists('anotaciones');
        Schema::dropIfExists('constancias');
        Schema::table('raf_eventos', function (Blueprint $t) {
            $t->dropForeign(['curso_id']);
            $t->dropColumn('curso_id');
        });
        Schema::dropIfExists('cursos');
    }
};
