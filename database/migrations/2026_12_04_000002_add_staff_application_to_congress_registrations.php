<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inscripciones_congresos', function (Blueprint $table): void {
            $table->boolean('postulacion_staff')->default(false)->after('aceptado');
        });
    }

    public function down(): void
    {
        Schema::table('inscripciones_congresos', function (Blueprint $table): void {
            $table->dropColumn('postulacion_staff');
        });
    }
};
