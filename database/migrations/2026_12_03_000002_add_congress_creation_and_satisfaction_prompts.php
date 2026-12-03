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
            $table->integer('creador_id')->nullable()->after('eje_tematico');
            $table->foreign('creador_id', 'fk_congresos_creador')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });

        DB::table('preguntas_satisfaccion')->insertOrIgnore([
            [
                'id' => 9001,
                'seccion' => 'Organización',
                'pregunta' => '¿Cómo calificarías la organización general del congreso?',
                'tipo' => 'Likert',
                'obligatoria' => true,
            ],
            [
                'id' => 9002,
                'seccion' => 'Experiencia',
                'pregunta' => '¿Qué tan probable es que recomiendes este congreso?',
                'tipo' => 'NPS',
                'obligatoria' => true,
            ],
            [
                'id' => 9003,
                'seccion' => 'Comentarios',
                'pregunta' => '¿Qué mejorarías para futuras ediciones?',
                'tipo' => 'Abierta',
                'obligatoria' => false,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::table('congresos', function (Blueprint $table): void {
            $table->dropForeign('fk_congresos_creador');
            $table->dropColumn('creador_id');
        });
    }
};
