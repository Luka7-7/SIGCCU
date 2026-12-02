<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CarrerasSeeder::class,
            UsuariosSeeder::class,
            CongresosSeeder::class,
            SedesSeeder::class,
            CongresosSedesSeeder::class,
            PropuestasSeeder::class,
            ConferenciasTalleresSeeder::class,
            InscripcionesCongresosSeeder::class,
            InscripcionesConferenciasTalleresSeeder::class,
            AsistenciasSeeder::class,
            ConstanciasSeeder::class,
            ComentariosPropuestasSeeder::class,
        ]);
    }
}
