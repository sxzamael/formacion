<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // La clave es la misma icvecz del RAF (0 = oficinas estatales / "TODAS").
        Schema::create('coordinaciones_zona', function (Blueprint $t) {
            $t->unsignedInteger('id')->primary();
            $t->string('nombre', 80);
            $t->boolean('activa')->default(true);
            $t->timestamps();
        });

        // Renglones del Anexo 1 del PAEF.
        Schema::create('figuras_paef', function (Blueprint $t) {
            $t->id();
            $t->string('clave', 30)->unique();
            $t->string('nombre', 160);
            $t->boolean('requiere_curso')->default(true);
            $t->boolean('requiere_reunion')->default(false);
            $t->boolean('requiere_visita')->default(false);
            $t->boolean('requiere_presencial')->default(false);
            $t->boolean('es_asesoria')->default(false);
            $t->unsignedInteger('orden')->default(0);
            $t->timestamps();
        });

        // Roles operativos RAF/SASA -> renglón del PAEF.
        Schema::create('roles_operativos', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('id_tipo_rol')->default(1);
            $t->unsignedInteger('id_rol');
            $t->string('nombre', 160);
            $t->foreignId('figura_paef_id')->nullable()->constrained('figuras_paef');
            $t->timestamps();
            $t->unique(['id_tipo_rol', 'id_rol']);
        });

        // Columnas del Anexo 1 del PAEF.
        Schema::create('temas_paef', function (Blueprint $t) {
            $t->id();
            $t->string('codigo', 10)->unique();
            $t->string('nombre', 200);
            $t->string('nombre_corto', 80);
            $t->string('apartado', 20)->index(); // nacional | estatal | acompanamiento | certificacion
            $t->string('accion', 10)->default('curso'); // curso | reunion | visita
            $t->boolean('con_meta')->default(true);
            $t->string('patron_excel', 255)->nullable(); // reconoce el encabezado del Anexo 1
            $t->unsignedInteger('orden')->default(0);
            $t->timestamps();
        });

        Schema::create('reglas_clasificacion', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('prioridad')->index();
            $t->string('patron', 255);
            $t->string('tipo_evento', 60)->nullable();
            $t->foreignId('tema_paef_id')->constrained('temas_paef');
            $t->string('nota', 255)->nullable();
            $t->boolean('activa')->default(true);
            $t->timestamps();
        });

        // "Catálogo de criterios para la captura de eventos en el RAF".
        Schema::create('catalogo_raf', function (Blueprint $t) {
            $t->id();
            $t->string('nombre', 200)->unique();
            $t->string('etapa', 20);
            $t->string('tipo_evento', 60);
            $t->string('tematica', 120);
            $t->string('modalidad', 60);
            $t->unsignedInteger('horas')->nullable();
            $t->unsignedInteger('sesiones')->nullable();
            $t->boolean('requiere_formador')->default(true);
            $t->string('origen', 20)->default('nacional'); // nacional | estatal
            $t->foreignId('tema_paef_id')->nullable()->constrained('temas_paef');
            $t->boolean('activo')->default(true);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['catalogo_raf', 'reglas_clasificacion', 'temas_paef', 'roles_operativos', 'figuras_paef', 'coordinaciones_zona'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
