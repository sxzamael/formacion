<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Estatus que registra el formador, la coordinación de zona o la DSE, aparte del de SASA:
     * SASA puede decir ACTIVO aunque la figura ya no colabore y su baja no se haya tramitado.
     */
    public function up(): void
    {
        Schema::table('figuras', function (Blueprint $table) {
            $table->string('estatus_operativo', 30)->nullable()->after('situacion');
            $table->string('estatus_operativo_nota', 500)->nullable()->after('estatus_operativo');
            $table->timestamp('estatus_operativo_at')->nullable()->after('estatus_operativo_nota');
            $table->foreignId('estatus_operativo_por')->nullable()->after('estatus_operativo_at')->constrained('users')->nullOnDelete();
            $table->index('estatus_operativo');
        });
    }

    public function down(): void
    {
        Schema::table('figuras', function (Blueprint $table) {
            $table->dropConstrainedForeignId('estatus_operativo_por');
            $table->dropIndex(['estatus_operativo']);
            $table->dropColumn(['estatus_operativo', 'estatus_operativo_nota', 'estatus_operativo_at']);
        });
    }
};
