<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Agrupa los renglones del PAEF para los reportes: PVS, personas voluntarias, técnicos docentes, personal
        Schema::table('figuras_paef', function (Blueprint $t) {
            $t->string('grupo', 20)->default('pvs')->after('nombre');
        });
        DB::table('figuras_paef')->where('clave', 'aliadas')->update(['grupo' => 'voluntarias']);
        DB::table('figuras_paef')->where('clave', 'tecnico')->update(['grupo' => 'tecnicos']);
        DB::table('figuras_paef')->whereIn('clave', ['personal_cz', 'personal_ie'])->update(['grupo' => 'personal']);

        Schema::create('apariencia', function (Blueprint $t) {
            $t->id();
            $t->string('primario', 7);
            $t->string('acento', 7);
            $t->string('menu', 7);
            $t->string('fondo', 7);
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apariencia');
        Schema::table('figuras_paef', function (Blueprint $t) {
            $t->dropColumn('grupo');
        });
    }
};
