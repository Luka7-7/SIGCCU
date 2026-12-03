<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('congresos', function (Blueprint $table): void {
            $table->string('convocatoria_url', 255)->nullable()->change();
            $table->string('anexo_tecnico_url', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        $longPathExists = DB::table('congresos')
            ->whereRaw('LENGTH(`convocatoria_url`) > 45')
            ->orWhereRaw('LENGTH(`anexo_tecnico_url`) > 45')
            ->exists();

        if ($longPathExists) {
            throw new RuntimeException(
                'No se pueden reducir las rutas de documentos a 45 caracteres sin truncar datos.'
            );
        }

        Schema::table('congresos', function (Blueprint $table): void {
            $table->string('convocatoria_url', 45)->nullable()->change();
            $table->string('anexo_tecnico_url', 45)->nullable()->change();
        });
    }
};
