<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('figuras', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('id_figura_sasa')->nullable()->index();
            $t->string('rfc', 13)->unique();
            $t->string('curp', 18)->nullable()->index();
            $t->string('paterno', 80)->nullable();
            $t->string('materno', 80)->nullable();
            $t->string('nombre', 120)->nullable();
            $t->string('nombre_completo', 250)->index();
            $t->string('sexo', 10)->nullable();
            $t->date('fecha_nacimiento')->nullable();
            $t->string('escolaridad', 120)->nullable();
            $t->string('telefono', 60)->nullable();
            $t->string('email', 160)->nullable();
            $t->string('municipio', 120)->nullable();
            $t->string('localidad', 160)->nullable();
            $t->unsignedInteger('coordinacion_zona_id')->nullable()->index();
            $t->foreignId('rol_operativo_id')->nullable()->constrained('roles_operativos');
            $t->date('fecha_registro')->nullable();
            $t->date('fecha_rol')->nullable();
            $t->string('subproyecto', 120)->nullable();
            $t->string('dependencia', 200)->nullable();
            $t->string('situacion', 120)->nullable();
            $t->date('fecha_situacion')->nullable();
            $t->string('tipo_vinculacion', 80)->nullable();
            $t->string('convocatoria', 60)->nullable();
            $t->string('folio', 40)->nullable();
            $t->boolean('activa')->default(true)->index();
            $t->string('origen', 20)->default('manual'); // sasa | relacion | raf | manual
            $t->longText('datos_sasa')->nullable(); // renglón completo de ViewFiguras, cifrado
            $t->unsignedBigInteger('formador_id')->nullable()->index();

            // Perfil formativo (lo captura el formador; las importaciones nunca lo tocan)
            $t->string('area_estudios', 160)->nullable();
            $t->unsignedInteger('anios_experiencia')->nullable();
            $t->json('niveles_atiende')->nullable();
            $t->string('nivel_digital', 20)->nullable();
            $t->json('equipamiento')->nullable();
            $t->json('modalidad_preferida')->nullable();
            $t->json('dias_disponibles')->nullable();
            $t->string('horario_preferido', 40)->nullable();
            $t->string('lengua_indigena', 80)->nullable();
            $t->json('certificaciones')->nullable();
            $t->boolean('interes_replicar')->default(false);
            $t->text('experiencia')->nullable();
            $t->text('notas_perfil')->nullable();
            $t->timestamp('perfil_actualizado_at')->nullable();
            $t->timestamps();

            $t->foreign('coordinacion_zona_id')->references('id')->on('coordinaciones_zona');
        });

        Schema::table('users', function (Blueprint $t) {
            $t->unsignedInteger('coordinacion_zona_id')->nullable();
            $t->foreignId('figura_id')->nullable()->constrained('figuras');
            $t->boolean('activo')->default(true);
            $t->foreign('coordinacion_zona_id')->references('id')->on('coordinaciones_zona');
        });

        // dominio = lo sabe y puede compartir; interes = quiere tomarlo; necesidad = detectado en seguimiento
        Schema::create('figura_tema', function (Blueprint $t) {
            $t->id();
            $t->foreignId('figura_id')->constrained('figuras')->cascadeOnDelete();
            $t->foreignId('tema_paef_id')->constrained('temas_paef');
            $t->string('tipo', 20);
            $t->timestamps();
            $t->unique(['figura_id', 'tema_paef_id', 'tipo']);
        });

        Schema::create('paefs', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('ejercicio')->unique();
            $t->string('estatus', 20)->default('borrador'); // borrador | vigente | cerrado
            $t->text('estrategias')->nullable();
            $t->text('tematicas')->nullable();
            $t->text('fortalezas')->nullable();
            $t->text('debilidades')->nullable();
            $t->string('elaboro', 160)->nullable();
            $t->string('visto_bueno', 160)->nullable();
            $t->unsignedInteger('meta_distancia_asesoria')->nullable();
            $t->json('observaciones_importacion')->nullable();
            $t->timestamps();
        });

        // trimestre 0 = meta anual sin calendarizar (certificación ECE)
        Schema::create('paef_metas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('paef_id')->constrained('paefs')->cascadeOnDelete();
            $t->foreignId('tema_paef_id')->constrained('temas_paef');
            $t->foreignId('figura_paef_id')->constrained('figuras_paef');
            $t->unsignedInteger('trimestre');
            $t->unsignedInteger('meta')->default(0);
            $t->timestamps();
            $t->unique(['paef_id', 'tema_paef_id', 'figura_paef_id', 'trimestre'], 'paef_metas_unica');
        });

        Schema::create('metas_zona', function (Blueprint $t) {
            $t->id();
            $t->foreignId('paef_id')->constrained('paefs')->cascadeOnDelete();
            $t->unsignedInteger('coordinacion_zona_id');
            $t->foreignId('tema_paef_id')->constrained('temas_paef');
            $t->foreignId('figura_paef_id')->constrained('figuras_paef');
            $t->unsignedInteger('trimestre');
            $t->unsignedInteger('meta')->default(0);
            $t->timestamps();
            $t->unique(['paef_id', 'coordinacion_zona_id', 'tema_paef_id', 'figura_paef_id', 'trimestre'], 'metas_zona_unica');
            $t->foreign('coordinacion_zona_id')->references('id')->on('coordinaciones_zona');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('metas_zona');
        Schema::dropIfExists('paef_metas');
        Schema::dropIfExists('paefs');
        Schema::dropIfExists('figura_tema');
        Schema::table('users', function (Blueprint $t) {
            $t->dropForeign(['figura_id']);
            $t->dropForeign(['coordinacion_zona_id']);
            $t->dropColumn(['coordinacion_zona_id', 'figura_id', 'activo']);
        });
        Schema::dropIfExists('figuras');
    }
};
