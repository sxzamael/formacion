<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jornada Nacional de Formación en Línea: la figura se inscribe a cursos del catálogo en línea
        Schema::create('jornadas', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('ejercicio');
            $t->unsignedTinyInteger('numero');
            $t->string('nombre', 160);
            $t->date('inscripcion_inicio');
            $t->date('inscripcion_fin');
            $t->date('inicio')->nullable();
            $t->date('fin')->nullable();
            $t->unsignedTinyInteger('max_cursos')->default(2);
            $t->timestamps();
            $t->unique(['ejercicio', 'numero']);
        });

        Schema::create('curso_jornada', function (Blueprint $t) {
            $t->foreignId('jornada_id')->constrained('jornadas')->cascadeOnDelete();
            $t->foreignId('curso_id')->constrained('cursos');
            $t->primary(['jornada_id', 'curso_id']);
        });

        // Cada archivo que se envía a la Dirección Nacional; el 2.º curso se pide hasta concluir el 1.º
        Schema::create('jornada_solicitudes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('jornada_id')->constrained('jornadas')->cascadeOnDelete();
            $t->unsignedTinyInteger('orden');
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedInteger('registros')->default(0);
            $t->timestamps();
        });

        Schema::create('jornada_inscripciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('jornada_id')->constrained('jornadas')->cascadeOnDelete();
            $t->foreignId('figura_id')->constrained('figuras');
            $t->foreignId('curso_id')->constrained('cursos');
            $t->unsignedTinyInteger('orden');
            $t->string('correo', 160)->nullable();
            $t->string('origen', 10)->default('figura');
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('jornada_solicitud_id')->nullable()->constrained('jornada_solicitudes')->nullOnDelete();
            $t->timestamps();
            $t->unique(['jornada_id', 'figura_id', 'curso_id']);
            $t->unique(['jornada_id', 'figura_id', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jornada_inscripciones');
        Schema::dropIfExists('jornada_solicitudes');
        Schema::dropIfExists('curso_jornada');
        Schema::dropIfExists('jornadas');
    }
};
