<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('propuestas', function (Blueprint $table): void {
            if (! Schema::hasColumn('propuestas', 'congreso_id')) {
                $table->integer('congreso_id')->nullable()->after('usuario_id');
            }
            if (! Schema::hasColumn('propuestas', 'tipo_actividad')) {
                $table->enum('tipo_actividad', ['conferencia', 'taller'])->nullable()->after('congreso_id');
            }
            if (! Schema::hasColumn('propuestas', 'titulo')) {
                $table->string('titulo', 150)->nullable()->after('tipo_actividad');
            }
        });

        Schema::table('propuestas', function (Blueprint $table): void {
            $table->integer('congreso_id')->nullable()->change();
        });

        $foreignKeyExists = collect(Schema::getForeignKeys('propuestas'))
            ->contains(fn (array $foreignKey): bool => in_array('congreso_id', $foreignKey['columns'], true));

        if (! $foreignKeyExists) {
            Schema::table('propuestas', function (Blueprint $table): void {
            $table->foreign('congreso_id', 'fk_propuestas_congresos')
                ->references('id')
                ->on('congresos')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            });
        }
    }

    public function down(): void
    {
        $foreignKeyExists = collect(Schema::getForeignKeys('propuestas'))
            ->contains(fn (array $foreignKey): bool => in_array('congreso_id', $foreignKey['columns'], true));

        Schema::table('propuestas', function (Blueprint $table) use ($foreignKeyExists): void {
            if ($foreignKeyExists) {
                $table->dropForeign('fk_propuestas_congresos');
            }
            $table->dropColumn(array_values(array_filter(
                ['congreso_id', 'tipo_actividad', 'titulo'],
                fn (string $column): bool => Schema::hasColumn('propuestas', $column)
            )));
        });
    }
};
