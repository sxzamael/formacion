<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eventos', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('coordinacion_zona_id')->index(); // 0 = estatal
            $t->foreignId('formador_id')->nullable()->constrained('users');
            $t->foreignId('tema_paef_id')->constrained('temas_paef');
            $t->foreignId('catalogo_raf_id')->nullable()->constrained('catalogo_raf');
            $t->string('nombre', 200);
            $t->string('etapa', 20);
            $t->string('tipo_evento', 60);
            $t->string('tematica', 120)->nullable();
            $t->string('modalidad', 60);
            $t->date('fecha_inicio')->index();
            $t->date('fecha_fin');
            $t->string('hora_inicio', 8)->nullable();
            $t->unsignedInteger('duracion')->nullable();
            $t->unsignedInteger('sesiones')->nullable();
            $t->string('lugar', 120)->nullable();
            $t->string('sede', 200)->nullable();
            $t->string('enlace', 255)->nullable();
            $t->unsignedInteger('cupo')->nullable();
            $t->string('estatus', 20)->default('programado')->index(); // programado|realizado|capturado|conciliado|cancelado
            $t->string('clave_raf', 40)->nullable()->index();
            $t->json('evidencias')->nullable();
            $t->json('archivos')->nullable();
            $t->text('objetivo')->nullable();
            $t->text('observaciones')->nullable();
            $t->foreignId('creado_por')->nullable()->constrained('users');
            $t->timestamps();
            $t->foreign('coordinacion_zona_id')->references('id')->on('coordinaciones_zona');
        });

        Schema::create('evento_figura', function (Blueprint $t) {
            $t->id();
            $t->foreignId('evento_id')->constrained('eventos')->cascadeOnDelete();
            $t->foreignId('figura_id')->constrained('figuras')->cascadeOnDelete();
            $t->boolean('asistio')->default(false);
            $t->boolean('aprobado')->default(false);
            $t->timestamps();
            $t->unique(['evento_id', 'figura_id']);
        });

        Schema::create('seguimientos', function (Blueprint $t) {
            $t->id();
            $t->string('tipo', 20)->index(); // visita | balance | analisis
            $t->unsignedInteger('coordinacion_zona_id')->index();
            $t->foreignId('formador_id')->nullable()->constrained('users');
            $t->foreignId('evento_id')->nullable()->constrained('eventos')->nullOnDelete();
            $t->foreignId('figura_id')->nullable()->constrained('figuras');
            $t->date('fecha');
            $t->string('lugar', 200)->nullable();
            $t->unsignedInteger('educandos')->nullable();
            $t->unsignedInteger('asistentes')->nullable();
            $t->text('fortalezas')->nullable();
            $t->json('observacion')->nullable(); // guía de observación
            $t->text('dificultades')->nullable();
            $t->text('acuerdos')->nullable();
            $t->date('fecha_compromiso')->nullable();
            $t->string('estatus', 20)->default('pendiente'); // pendiente | atendido
            $t->text('respuesta')->nullable(); // retroalimentación de la Dirección / coordinación
            $t->json('archivos')->nullable();
            $t->timestamps();
            $t->foreign('coordinacion_zona_id')->references('id')->on('coordinaciones_zona');
        });

        Schema::create('seguimiento_tema', function (Blueprint $t) {
            $t->foreignId('seguimiento_id')->constrained('seguimientos')->cascadeOnDelete();
            $t->foreignId('tema_paef_id')->constrained('temas_paef');
            $t->primary(['seguimiento_id', 'tema_paef_id']);
        });
    }

    public function down(): void
    {
        foreach (['seguimiento_tema', 'seguimientos', 'evento_figura', 'eventos'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
