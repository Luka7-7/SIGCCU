<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $unmatchedActivities = DB::table('conferencias_talleres as ct')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('propuestas as p')
                    ->whereColumn('p.congreso_id', 'ct.congreso_id');
            })
            ->count();

        if ($unmatchedActivities > 0) {
            throw new RuntimeException(
                'No se pueden vincular todas las actividades a una propuesta del mismo congreso. '
                .'Asigna una propuesta válida a cada actividad antes de migrar.'
            );
        }

        Schema::table('conferencias_talleres', function (Blueprint $table): void {
            $table->unsignedInteger('propuestas_id')->nullable()->after('qr_link');
        });

        $activityProposals = DB::table('conferencias_talleres as ct')
            ->join('propuestas as p', 'p.congreso_id', '=', 'ct.congreso_id')
            ->groupBy('ct.id')
            ->select('ct.id', DB::raw('MIN(p.id) as propuestas_id'))
            ->get();

        foreach ($activityProposals as $activityProposal) {
            DB::table('conferencias_talleres')
                ->where('id', $activityProposal->id)
                ->update(['propuestas_id' => $activityProposal->propuestas_id]);
        }

        $this->dropForeignKeys();

        Schema::table('inscripciones_congresos', function (Blueprint $table): void {
            $table->enum('rol_congreso', [
                'organizador',
                'organizador principal',
                'asistente',
                ' ponente',
                'comite',
                'asistente y/o ponente',
            ])->nullable()->change();
        });

        DB::table('inscripciones_congresos')
            ->where('rol_congreso', 'comite')
            ->update(['rol_congreso' => 'organizador principal']);
        DB::table('inscripciones_congresos')
            ->whereIn('rol_congreso', ['asistente y/o ponente'])
            ->orWhereNull('rol_congreso')
            ->update(['rol_congreso' => 'asistente']);

        Schema::table('inscripciones_congresos', function (Blueprint $table): void {
            $table->enum('rol_congreso', [
                'organizador',
                'organizador principal',
                'asistente',
                ' ponente',
            ])->nullable(false)->change();
        });

        Schema::table('conferencias_talleres', function (Blueprint $table): void {
            $table->integer('propuestas_id')->nullable(false)->change();
        });

        Schema::table('congresos', function (Blueprint $table): void {
            $table->dropColumn(['solicitante_id', 'solicitud_pdf', 'solicitada_en']);
        });

        Schema::table('propuestas', function (Blueprint $table): void {
            $table->dropColumn([
                'congreso_id',
                'evaluador_id',
                'evaluador_aceptado',
            ]);
        });

        foreach ([
            'Unidad Académica de Ciencias Básicas e Ingenierías' => 'Unidad Académica de Ciencias Básicas e Ing.',
            'Unidad Académica de Ciencias Químico, Biológicas y Farmacéuticas' => 'U.A. Ciencias Químico-Bio. y Farmacéuticas',
            'Unidad Académica de Contaduría y Administración' => 'Unidad Académica de Contaduría y Admón.',
            'Unidad Académica de Medicina Veterinaria y Zootecnia' => 'Unidad Académica de Medicina Vet. y Zootecnia',
        ] as $oldUnit => $shortUnit) {
            DB::table('Carrera')
                ->where('unidad_academica', $oldUnit)
                ->update(['unidad_academica' => $shortUnit]);
        }

        DB::table('Carrera')->update([
            'nombre_carrera' => DB::raw($this->truncateExpression('nombre_carrera', 90)),
            'unidad_academica' => DB::raw($this->truncateExpression('unidad_academica', 45)),
        ]);

        Schema::table('Carrera', function (Blueprint $table): void {
            $table->string('nombre_carrera', 90)->change();
            $table->string('unidad_academica', 45)->change();
            $table->unique('id', 'id_UNIQUE');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `Carrera` MODIFY `id` INT NOT NULL');
            DB::statement('ALTER TABLE `Comentarios_propuestas` MODIFY `Id` INT NOT NULL');
            $this->alignSignedIntegerColumns();
        }

        Schema::table('Comentarios_propuestas', function (Blueprint $table): void {
            $table->foreign('propuestas_id', 'fk_Comentarios_propuestas_propuestas1')
                ->references('id')
                ->on('propuestas')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });

        Schema::table('usuarios', function (Blueprint $table): void {
            $table->foreign('Carrera_id', 'fk_usuarios_Carrera1')
                ->references('id')
                ->on('Carrera')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });

        Schema::table('congresos_sedes', function (Blueprint $table): void {
            $table->foreign('congreso_id', 'fk_congresos_sedes_congresos')
                ->references('id')
                ->on('congresos')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('sede_id', 'fk_congresos_sedes_sedes')
                ->references('id')
                ->on('sedes')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::table('conferencias_talleres', function (Blueprint $table): void {
            $table->foreign('congreso_id', 'fk_conferencias_talleres_congresos')
                ->references('id')
                ->on('congresos')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('propuestas_id', 'fk_conferencias_talleres_propuestas1')
                ->references('id')
                ->on('propuestas')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });

        Schema::table('inscripciones_congresos', function (Blueprint $table): void {
            $table->foreign('usuario_id', 'fk_inscripciones_congresos_usuarios')
                ->references('id')
                ->on('usuarios')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('congreso_id', 'fk_inscripciones_congresos_congresos')
                ->references('id')
                ->on('congresos')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::table('inscripciones_conferencias_talleres', function (Blueprint $table): void {
            $table->foreign('usuario_id', 'fk_inscripciones_ct_usuarios')
                ->references('id')
                ->on('usuarios')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('conferencia_taller_id', 'fk_inscripciones_ct_conferencias_talleres')
                ->references('id')
                ->on('conferencias_talleres')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::table('asistencias', function (Blueprint $table): void {
            $table->foreign(['usuario_id', 'conferencia_taller_id'], 'fk_asistencias_inscripciones')
                ->references(['usuario_id', 'conferencia_taller_id'])
                ->on('inscripciones_conferencias_talleres')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::table('constancias', function (Blueprint $table): void {
            $table->foreign('congreso_id', 'fk_constancias_congresos')
                ->references('id')
                ->on('congresos')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('conferencia_taller_id', 'fk_constancias_conferencias_talleres')
                ->references('id')
                ->on('conferencias_talleres')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('usuario_id', 'fk_constancias_usuarios')
                ->references('id')
                ->on('usuarios')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::table('propuestas', function (Blueprint $table): void {
            $table->foreign('usuario_id', 'fk_propuestas_usuarios')
                ->references('id')
                ->on('usuarios')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        $this->createSatisfactionTables();
    }

    public function down(): void
    {
        throw new RuntimeException(
            'This migration removes application data and cannot be safely rolled back.'
        );
    }

    private function dropForeignKeys(): void
    {
        foreach ([
            ['Comentarios_propuestas', 'fk_Comentarios_propuestas_propuestas1', ['propuestas_id']],
            ['usuarios', 'fk_usuarios_Carrera1', ['Carrera_id']],
            ['congresos', 'fk_congresos_solicitante', ['solicitante_id']],
            ['congresos_sedes', 'fk_congresos_sedes_congresos', ['congreso_id']],
            ['congresos_sedes', 'fk_congresos_sedes_sedes', ['sede_id']],
            ['conferencias_talleres', 'fk_conferencias_talleres_congresos', ['congreso_id']],
            ['inscripciones_congresos', 'fk_inscripciones_congresos_usuarios', ['usuario_id']],
            ['inscripciones_congresos', 'fk_inscripciones_congresos_congresos', ['congreso_id']],
            ['inscripciones_conferencias_talleres', 'fk_inscripciones_ct_usuarios', ['usuario_id']],
            ['inscripciones_conferencias_talleres', 'fk_inscripciones_ct_conferencias_talleres', ['conferencia_taller_id']],
            ['asistencias', 'fk_asistencias_inscripciones', ['usuario_id', 'conferencia_taller_id']],
            ['constancias', 'fk_constancias_congresos', ['congreso_id']],
            ['constancias', 'fk_constancias_conferencias_talleres', ['conferencia_taller_id']],
            ['constancias', 'fk_constancias_usuarios', ['usuario_id']],
            ['evaluadores', 'fk_evaluadores_usuarios', ['usuario_id']],
            ['propuestas', 'fk_propuestas_usuarios', ['usuario_id']],
            ['propuestas', 'fk_propuestas_congresos', ['congreso_id']],
            ['propuestas', 'fk_propuestas_evaluadores', ['evaluador_id']],
        ] as [$tableName, $foreignKey, $columns]) {
            $foreignKeyIdentifier = DB::getDriverName() === 'sqlite' ? $columns : $foreignKey;

            Schema::table($tableName, function (Blueprint $table) use ($foreignKeyIdentifier): void {
                $table->dropForeign($foreignKeyIdentifier);
            });
        }

        Schema::dropIfExists('congresos_programas');
        Schema::dropIfExists('evaluadores');
    }

    private function createSatisfactionTables(): void
    {
        Schema::create('preguntas_satisfaccion', function (Blueprint $table): void {
            $table->integer('id')->primary();
            $table->string('seccion', 80);
            $table->string('pregunta', 400);
            $table->enum('tipo', ['Likert', 'NPS', 'Opcion unica', 'Opcion multiple', 'Abierta']);
            $table->boolean('obligatoria')->default(true);
        });

        Schema::create('respuestas_satisfaccion', function (Blueprint $table): void {
            $table->integer('id', true);
            if (DB::getDriverName() !== 'sqlite') {
                $table->primary('id');
            }
            $table->integer('usuario_id');
            $table->integer('congreso_id');
            $table->integer('pregunta_id');
            $table->tinyInteger('valor_num')->nullable();
            $table->string('opcion', 255)->default('');
            $table->text('texto_abierto')->nullable();
            $table->dateTime('fecha_hora')->useCurrent();

            $table->unique(
                ['usuario_id', 'congreso_id', 'pregunta_id', 'opcion'],
                'uq_respuesta'
            );
            $table->foreign(['usuario_id', 'congreso_id'], 'fk_resp_sat_inscripcion')
                ->references(['usuario_id', 'congreso_id'])
                ->on('inscripciones_congresos')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('pregunta_id', 'fk_resp_sat_preguntas')
                ->references('id')
                ->on('preguntas_satisfaccion')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `respuestas_satisfaccion` MODIFY `id` INT NOT NULL AUTO_INCREMENT');
        }
    }

    private function alignSignedIntegerColumns(): void
    {
        foreach ([
            ['usuarios', 'id', 'INT NOT NULL AUTO_INCREMENT'],
            ['usuarios', 'Carrera_id', 'INT NOT NULL'],
            ['congresos', 'id', 'INT NOT NULL AUTO_INCREMENT'],
            ['sedes', 'id', 'INT NOT NULL AUTO_INCREMENT'],
            ['congresos_sedes', 'congreso_id', 'INT NOT NULL'],
            ['congresos_sedes', 'sede_id', 'INT NOT NULL'],
            ['conferencias_talleres', 'id', 'INT NOT NULL AUTO_INCREMENT'],
            ['conferencias_talleres', 'congreso_id', 'INT NOT NULL'],
            ['conferencias_talleres', 'propuestas_id', 'INT NOT NULL'],
            ['inscripciones_congresos', 'usuario_id', 'INT NOT NULL'],
            ['inscripciones_congresos', 'congreso_id', 'INT NOT NULL'],
            ['inscripciones_conferencias_talleres', 'usuario_id', 'INT NOT NULL'],
            ['inscripciones_conferencias_talleres', 'conferencia_taller_id', 'INT NOT NULL'],
            ['asistencias', 'usuario_id', 'INT NOT NULL'],
            ['asistencias', 'conferencia_taller_id', 'INT NOT NULL'],
            ['constancias', 'id', 'INT NOT NULL AUTO_INCREMENT'],
            ['constancias', 'usuario_id', 'INT NOT NULL'],
            ['constancias', 'congreso_id', 'INT NULL'],
            ['constancias', 'conferencia_taller_id', 'INT NULL'],
            ['propuestas', 'id', 'INT NOT NULL AUTO_INCREMENT'],
            ['propuestas', 'usuario_id', 'INT NOT NULL'],
            ['Comentarios_propuestas', 'propuestas_id', 'INT NOT NULL'],
        ] as [$table, $column, $definition]) {
            DB::statement(sprintf(
                'ALTER TABLE `%s` MODIFY `%s` %s',
                $table,
                $column,
                $definition
            ));
        }
    }

    private function truncateExpression(string $column, int $length): string
    {
        return DB::getDriverName() === 'sqlite'
            ? sprintf('SUBSTR(%s, 1, %d)', $column, $length)
            : sprintf('LEFT(%s, %d)', $column, $length);
    }
};
