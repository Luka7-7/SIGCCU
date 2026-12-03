<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('congresos', function (Blueprint $table): void {
            $table->dropColumn('dictamen');
            $table->string('convocatoria_url', 45)->nullable();
            $table->string('anexo_tecnico_url', 45)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('congresos', function (Blueprint $table): void {
            $table->dropColumn(['convocatoria_url', 'anexo_tecnico_url']);
            $table->enum('dictamen', ['aceptada', 'con observaciones', 'rechazada'])->nullable();
        });
    }
};
