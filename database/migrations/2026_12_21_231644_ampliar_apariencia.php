<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('apariencia', function (Blueprint $t) {
            $t->string('menu_texto', 7)->nullable()->after('menu');
            $t->string('boton', 7)->nullable()->after('fondo');
            $t->string('boton_texto', 7)->nullable()->after('boton');
            $t->string('texto', 7)->nullable()->after('boton_texto');
            $t->boolean('alto_contraste')->default(false)->after('texto');
            $t->boolean('daltonismo')->default(false)->after('alto_contraste');
        });
    }

    public function down(): void
    {
        Schema::table('apariencia', function (Blueprint $t) {
            $t->dropColumn(['menu_texto', 'boton', 'boton_texto', 'texto', 'alto_contraste', 'daltonismo']);
        });
    }
};
