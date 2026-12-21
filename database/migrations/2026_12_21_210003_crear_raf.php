<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raf_importaciones', function (Blueprint $t) {
            $t->id();
            $t->string('archivo', 255);
            $t->string('ruta', 255)->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users');
            $t->unsignedInteger('filas')->default(0);
            $t->unsignedInteger('nuevas')->default(0);
            $t->unsignedInteger('actualizadas')->default(0);
            $t->unsignedInteger('sin_cambio')->default(0);
            $t->unsignedInteger('retiradas')->default(0);
            $t->unsignedInteger('eventos_nuevos')->default(0);
            $t->unsignedInteger('figuras_nuevas')->default(0);
            $t->json('avisos')->nullable();
            $t->timestamps();
        });

        // Una fila por ClaveEvento (vista por evento del reporte RAF).
        Schema::create('raf_eventos', function (Blueprint $t) {
            $t->id();
            $t->string('clave', 40)->unique();
            $t->string('nombre', 300);
            $t->unsignedInteger('ejercicio')->index();
            $t->unsignedInteger('trimestre')->nullable();
            $t->unsignedInteger('mes')->nullable();
            $t->date('fecha_inicio')->nullable();
            $t->date('fecha_fin')->nullable()->index();
            $t->unsignedInteger('coordinacion_zona_id')->nullable();
            $t->string('clasificacion', 40)->nullable();
            $t->string('etapa', 40)->nullable();
            $t->string('modalidad', 60)->nullable();
            $t->string('tipo_evento', 60)->nullable();
            $t->string('tematica', 120)->nullable();
            $t->unsignedInteger('duracion')->nullable();
            $t->unsignedInteger('status')->nullable(); // 1 programado | 2 cerrado | 9 cancelado
            $t->string('rfc_formador', 13)->nullable()->index();
            $t->string('nombre_formador', 250)->nullable();
            $t->foreignId('tema_paef_id')->nullable()->constrained('temas_paef');
            $t->boolean('tema_manual')->default(false);
            $t->timestamps();
        });

        // Copia fiel del reporte: mismas 54 columnas, llave ClaveEvento + RFC del participante.
        Schema::create('raf_registros', function (Blueprint $t) {
            $t->id();
            $t->foreignId('raf_evento_id')->constrained('raf_eventos')->cascadeOnDelete();
            $t->foreignId('raf_importacion_id')->nullable()->constrained('raf_importaciones');
            $t->unsignedInteger('evento_annio')->nullable();
            $t->unsignedInteger('icveie')->nullable();
            $t->string('ie', 60)->nullable();
            $t->unsignedInteger('icvecz')->nullable();
            $t->string('cz', 80)->nullable();
            $t->unsignedInteger('icvemr')->nullable();
            $t->string('mr', 80)->nullable();
            $t->string('clasificacion', 40)->nullable();
            $t->string('clave_evento', 40);
            $t->string('formacion', 60)->nullable();
            $t->string('dirigido', 120)->nullable();
            $t->string('proyecto', 120)->nullable();
            $t->string('figura_dirigido', 120)->nullable();
            $t->string('nivel_atencion', 120)->nullable();
            $t->string('nombre_evento', 300)->nullable();
            $t->string('etapa', 40)->nullable();
            $t->string('modalidad', 60)->nullable();
            $t->string('tematica', 120)->nullable();
            $t->string('registrado_stps', 10)->nullable();
            $t->string('fac_origen', 10)->nullable();
            $t->string('rol_facilitador', 160)->nullable();
            $t->string('crfc', 13)->nullable();
            $t->string('paterno_figura', 80)->nullable();
            $t->string('materno_figura', 80)->nullable();
            $t->string('nombre_figura', 120)->nullable();
            $t->string('tipo_evento', 60)->nullable();
            $t->dateTime('fecha_registro')->nullable();
            $t->date('fecha_inicio')->nullable();
            $t->date('fecha_fin')->nullable();
            $t->string('lugar_evento', 120)->nullable();
            $t->unsignedInteger('duracion')->nullable();
            $t->decimal('monto', 12, 2)->nullable();
            $t->unsignedInteger('participantes')->nullable();
            $t->unsignedInteger('sesiones')->nullable();
            $t->text('observaciones')->nullable();
            $t->unsignedInteger('status')->nullable();
            $t->string('par_origen', 10)->nullable();
            $t->unsignedInteger('icveie_participante')->nullable();
            $t->unsignedInteger('icvecz_participante')->nullable()->index();
            $t->unsignedInteger('id_tipo_rol_participante')->nullable();
            $t->unsignedInteger('id_rol_participante')->nullable();
            $t->string('rol_participante', 160)->nullable();
            $t->string('cdessubproyecto', 120)->nullable();
            $t->string('rfc_participante', 13)->default(''); // '' = evento sin participantes
            $t->string('nombre_participante', 120)->nullable();
            $t->string('paterno_participante', 80)->nullable();
            $t->string('materno_participante', 80)->nullable();
            $t->string('sexo_participante', 10)->nullable();
            $t->unsignedInteger('aprobado')->nullable();
            $t->string('material', 120)->nullable();
            $t->date('fecha_situacion')->nullable();
            $t->dateTime('fmodifica')->nullable();
            $t->string('nombre_curso_id', 40)->nullable();
            $t->date('f_alta')->nullable();
            $t->foreignId('figura_paef_id')->nullable()->constrained('figuras_paef');
            $t->boolean('vigente')->default(true); // false = ya no aparece en el reporte más reciente del evento
            $t->timestamps();
            $t->unique(['clave_evento', 'rfc_participante'], 'raf_registros_llave');
            $t->index('rfc_participante');
        });

        Schema::create('raf_cambios', function (Blueprint $t) {
            $t->id();
            $t->foreignId('raf_registro_id')->constrained('raf_registros')->cascadeOnDelete();
            $t->foreignId('raf_importacion_id')->nullable()->constrained('raf_importaciones');
            $t->string('campo', 60);
            $t->text('anterior')->nullable();
            $t->text('nuevo')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['raf_cambios', 'raf_registros', 'raf_eventos', 'raf_importaciones'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
