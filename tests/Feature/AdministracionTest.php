<?php

namespace Tests\Feature;

use App\Models\Carrera;
use App\Models\Congreso;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdministracionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_deactivate_and_reactivate_users(): void
    {
        $admin = $this->createUser('administrador');
        $usuario = $this->createUser('alumno');

        $this->actingAs($admin)
            ->get(route('administracion.index'))
            ->assertOk()
            ->assertSee($usuario->correo_electronico)
            ->assertSee('Dar de baja');

        $this->actingAs($admin)
            ->patch(route('administracion.usuarios.estado', $usuario), ['activo' => false])
            ->assertRedirect(route('administracion.index'));

        $this->assertDatabaseHas('usuarios', [
            'id' => $usuario->id,
            'activo' => false,
        ]);

        $usuario->refresh();
        $this->actingAs($usuario)
            ->get(route('profile'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->actingAs($admin)
            ->patch(route('administracion.usuarios.estado', $usuario), ['activo' => true])
            ->assertRedirect(route('administracion.index'));

        $this->assertDatabaseHas('usuarios', [
            'id' => $usuario->id,
            'activo' => true,
        ]);
    }

    public function test_admin_cannot_deactivate_their_own_account(): void
    {
        $admin = $this->createUser('administrador');

        $this->actingAs($admin)
            ->from(route('administracion.index'))
            ->patch(route('administracion.usuarios.estado', $admin), ['activo' => false])
            ->assertRedirect(route('administracion.index'))
            ->assertSessionHasErrors('usuario');

        $this->assertDatabaseHas('usuarios', [
            'id' => $admin->id,
            'activo' => true,
        ]);
    }

    public function test_admin_can_soft_delete_and_restore_congresses(): void
    {
        $admin = $this->createUser('administrador');
        $congreso = $this->createCongress($admin);

        $this->actingAs($admin)
            ->delete(route('administracion.congresos.delete', $congreso))
            ->assertRedirect(route('administracion.index'));

        $this->assertSoftDeleted('congresos', ['id' => $congreso->id]);
        $this->assertNull(Congreso::query()->find($congreso->id));
        $this->assertDatabaseHas('congresos', [
            'id' => $congreso->id,
            'nombre' => $congreso->nombre,
        ]);

        $this->actingAs($admin)
            ->get(route('administracion.index'))
            ->assertOk()
            ->assertSee($congreso->nombre)
            ->assertSee('Dar de alta');

        $this->actingAs($admin)
            ->patch(route('administracion.congresos.restore', $congreso->id))
            ->assertRedirect(route('administracion.index'));

        $this->assertNotSoftDeleted('congresos', ['id' => $congreso->id]);
        $this->assertNotNull(Congreso::query()->find($congreso->id));
    }

    public function test_admin_can_create_soft_delete_and_restore_careers(): void
    {
        $admin = $this->createUser('administrador');

        $this->actingAs($admin)
            ->post(route('administracion.carreras.store'), [
                'nombre_carrera' => 'Ingeniería en Sistemas',
                'unidad_academica' => 'Unidad Académica de Ingeniería',
                'area' => 'ciencias basicas e ingenierias',
                'institucion' => 'Universidad Autónoma de Nayarit',
            ])
            ->assertRedirect(route('administracion.index'));

        $carrera = Carrera::query()
            ->where('nombre_carrera', 'Ingeniería en Sistemas')
            ->firstOrFail();

        $this->actingAs($admin)
            ->get(route('administracion.index'))
            ->assertOk()
            ->assertSee('Crear carrera')
            ->assertSee('Ingeniería en Sistemas')
            ->assertSee('Dar de baja');

        $this->actingAs($admin)
            ->delete(route('administracion.carreras.delete', $carrera))
            ->assertRedirect(route('administracion.index'));

        $this->assertSoftDeleted('Carrera', ['id' => $carrera->id]);
        $this->assertNull(Carrera::query()->find($carrera->id));

        $this->actingAs($admin)
            ->get(route('administracion.index'))
            ->assertOk()
            ->assertSee('Ingeniería en Sistemas')
            ->assertSee('Dar de alta');

        $this->actingAs($admin)
            ->patch(route('administracion.carreras.restore', $carrera->id))
            ->assertRedirect(route('administracion.index'));

        $this->assertNotSoftDeleted('Carrera', ['id' => $carrera->id]);
        $this->assertNotNull(Carrera::query()->find($carrera->id));
    }

    public function test_only_admins_can_open_the_administration_panel(): void
    {
        $usuario = $this->createUser('alumno');

        $this->actingAs($usuario)
            ->get(route('administracion.index'))
            ->assertForbidden();
    }

    public function test_admin_can_search_and_filter_users_and_congresses(): void
    {
        $admin = $this->createUser('administrador');
        $usuarioActivo = $this->createUser('alumno');
        $usuarioActivo->update([
            'nombres' => 'Ana',
            'apellidos' => 'García',
            'correo_electronico' => 'ana.garcia@test.local',
        ]);
        $usuarioInactivo = $this->createUser('alumno');
        $usuarioInactivo->update([
            'nombres' => 'Ana',
            'apellidos' => 'López',
            'correo_electronico' => 'ana.lopez@test.local',
            'activo' => false,
        ]);
        $congresoActivo = $this->createCongress($admin, [
            'nombre' => 'Congreso de Computación',
            'siglas' => 'CC',
        ]);
        $congresoBaja = $this->createCongress($admin, [
            'nombre' => 'Congreso de Biología',
            'siglas' => 'CB',
        ]);
        $congresoBaja->delete();

        $this->actingAs($admin)
            ->get(route('administracion.index', [
                'usuarios_buscar' => 'ana',
                'usuarios_rol' => 'alumno',
                'usuarios_estado' => 'activos',
                'congresos_buscar' => 'CB',
                'congresos_estado' => 'baja',
            ]))
            ->assertOk()
            ->assertViewHas('usuarios', fn ($usuarios) => $usuarios->total() === 1
                && $usuarios->first()->id === $usuarioActivo->id)
            ->assertViewHas('congresos', fn ($congresos) => $congresos->total() === 1
                && $congresos->first()->id === $congresoBaja->id)
            ->assertSee('ana.garcia@test.local')
            ->assertDontSee('ana.lopez@test.local')
            ->assertSee('Congreso de Biología')
            ->assertDontSee('Congreso de Computación');

        $this->get(route('administracion.index', [
            'congresos_buscar' => 'computación',
            'congresos_estado' => 'activos',
        ]))
            ->assertOk()
            ->assertViewHas('congresos', fn ($congresos) => $congresos->total() === 1
                && $congresos->first()->id === $congresoActivo->id);
    }

    private function createUser(string $rol): Usuario
    {
        $carrera = Carrera::query()->create([
            'id' => ((int) Carrera::query()->max('id')) + 1,
            'nombre_carrera' => 'Ingeniería en Computación',
            'unidad_academica' => 'Unidad Académica de Ciencias Básicas e Ing.',
            'area' => 'ciencias basicas e ingenierias',
            'institucion' => 'Universidad Autónoma de Nayarit',
        ]);

        return Usuario::query()->create([
            'correo_electronico' => fake()->unique()->safeEmail(),
            'contrasena' => Hash::make('password'),
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName(),
            'rol' => $rol,
            'matricula_numtrabajador' => (string) random_int(10000000, 99999999),
            'Carrera_id' => $carrera->id,
            'activo' => true,
        ]);
    }

    private function createCongress(Usuario $creador, array $overrides = []): Congreso
    {
        return Congreso::query()->create(array_merge([
            'nombre' => 'Congreso administrado',
            'siglas' => 'CA',
            'edicion' => 1,
            'fecha_inicio' => '2027-03-10',
            'fecha_fin' => '2027-03-12',
            'registro_abre' => '2027-01-01 09:00',
            'registro_cierre' => '2027-02-01 18:00',
            'descripcion' => 'Congreso para probar la administración.',
            'minimo_talleres' => 0,
            'minimo_conferencias' => 0,
            'eje_tematico' => 'Innovación',
            'creador_id' => $creador->id,
        ], $overrides));
    }
}
