<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Imagen, colores y texto de la página de inscripción, y la invitación por correo de cada jornada. */
    public function up(): void
    {
        Schema::table('jornadas', function (Blueprint $table) {
            $table->string('logo')->nullable()->after('max_cursos');
            $table->string('imagen')->nullable()->after('logo');
            $table->string('color', 7)->nullable()->after('imagen');
            $table->string('color_fondo', 7)->nullable()->after('color');
            $table->text('bienvenida')->nullable()->after('color_fondo');
            $table->string('invitacion_asunto', 200)->nullable()->after('bienvenida');
            $table->text('invitacion_mensaje')->nullable()->after('invitacion_asunto');
            $table->json('mensajes_zona')->nullable()->after('invitacion_mensaje');
        });
    }

    public function down(): void
    {
        Schema::table('jornadas', function (Blueprint $table) {
            $table->dropColumn(['logo', 'imagen', 'color', 'color_fondo', 'bienvenida', 'invitacion_asunto', 'invitacion_mensaje', 'mensajes_zona']);
        });
    }
};
