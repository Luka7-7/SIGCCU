<?php

namespace Tests\Feature;

use App\Models\Carrera;
use App\Models\Congreso;
use App\Models\Propuesta;
use App\Models\Usuario;
use Database\Seeders\CarrerasSeeder;
use Database\Seeders\UsuariosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DocenteDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CarrerasSeeder::class);
    }

    public function test_carrera_and_user_seeders_create_valid_carrera_relationships(): void
    {
        $this->seed(UsuariosSeeder::class);

        $usuario = Usuario::query()->findOrFail(2);

        $this->assertSame('Ingeniería en Computación', $usuario->carrera->nombre_carrera);
        $this->assertDatabaseHas('usuarios', [
            'id' => $usuario->id,
            'Carrera_id' => $usuario->carrera->id,
        ]);
    }

    public function test_user_can_update_academic_details_to_an_existing_carrera(): void
    {
        $usuario = $this->createUser('alumno');

        $this->actingAs($usuario)
            ->put(route('settings.update.academic'), [
                'matricula' => '87654321',
                'area' => 'ciencias basicas e ingenierias',
                'unidad_academica' => 'Unidad Académica de Ciencias Básicas e Ing.',
                'nombre_carrera' => 'Ingeniería en Electrónica',
            ])
            ->assertRedirect(route('settings.academic'));

        $usuario->refresh();

        $this->assertSame('Ingeniería en Electrónica', $usuario->carrera->nombre_carrera);
        $this->assertSame('87654321', $usuario->matricula_numtrabajador);
    }

    public function test_docente_dashboard_lists_only_their_own_proposals(): void
    {
        $docente = $this->createUser('docente');
        $otroDocente = $this->createUser('docente');
        $propuesta = $this->createProposal($docente);
        $otraPropuesta = $this->createProposal($otroDocente);

        $this->actingAs($docente)
            ->get(route('docente.dashboard'))
            ->assertOk()
            ->assertSee('Mis propuestas')
            ->assertSee('Propuesta #'.$propuesta->id)
            ->assertDontSee('Propuesta #'.$otraPropuesta->id);
    }

    public function test_docente_can_create_an_activity_linked_to_their_proposal(): void
    {
        $docente = $this->createUser('docente');
        $congreso = $this->createCongress();
        $propuesta = $this->createProposal($docente);
        $propuesta->update([
            'congreso_id' => $congreso->id,
            'resumen_estado' => 'Aceptado',
        ]);

        $this->actingAs($docente)
            ->post(route('docente.congresos.activities.store', $congreso), [
                'nombre' => 'Conferencia de prueba',
                'descripcion' => 'Descripción de la conferencia de prueba',
                'tipo' => 'conferencia',
                'cupo' => 30,
                'ubicacion' => 'Auditorio',
                'fecha' => '2027-03-11',
                'hora_inicio' => '10:00',
                'hora_fin' => '11:00',
                'propuestas_id' => $propuesta->id,
            ])
            ->assertRedirect(route('docente.congresos.activities', $congreso));

        $this->assertDatabaseHas('conferencias_talleres', [
            'congreso_id' => $congreso->id,
            'propuestas_id' => $propuesta->id,
            'nombre' => 'Conferencia de prueba',
            'descripcion' => 'Descripción de la conferencia de prueba',
        ]);
    }

    public function test_docente_cannot_link_activity_to_another_users_proposal(): void
    {
        $docente = $this->createUser('docente');
        $otroDocente = $this->createUser('docente');
        $congreso = $this->createCongress();
        $propuesta = $this->createProposal($otroDocente);

        $this->actingAs($docente)
            ->from(route('docente.congresos.activities', $congreso))
            ->post(route('docente.congresos.activities.store', $congreso), [
                'nombre' => 'Actividad sin autorización',
                'descripcion' => 'Actividad sin autorización',
                'tipo' => 'conferencia',
                'cupo' => 30,
                'ubicacion' => 'Auditorio',
                'fecha' => '2027-03-11',
                'hora_inicio' => '10:00',
                'hora_fin' => '11:00',
                'propuestas_id' => $propuesta->id,
            ])
            ->assertRedirect(route('docente.congresos.activities', $congreso))
            ->assertSessionHasErrors('propuestas_id');

        $this->assertDatabaseCount('conferencias_talleres', 0);
    }

    public function test_docente_profile_and_login_redirect_to_the_docente_dashboard(): void
    {
        $docente = $this->createUser('docente');

        $this->actingAs($docente)
            ->get(route('profile'))
            ->assertRedirect(route('docente.dashboard'));

        auth()->logout();
        $this->withSession(['url.intended' => route('dashboard')])
            ->post(route('login.store'), [
                'email' => $docente->correo_electronico,
                'password' => 'password',
            ])
            ->assertRedirect(route('docente.dashboard'));
    }

    public function test_only_docentes_can_open_the_docente_dashboard(): void
    {
        $this->actingAs($this->createUser('alumno'))
            ->get(route('docente.dashboard'))
            ->assertForbidden();
    }

    private function createUser(string $rol): Usuario
    {
        $carrera = Carrera::query()
            ->where('nombre_carrera', 'Ingeniería en Computación')
            ->firstOrFail();

        return Usuario::create([
            'correo_electronico' => fake()->unique()->safeEmail(),
            'contrasena' => Hash::make('password'),
            'nombres' => 'Usuario',
            'apellidos' => 'Prueba',
            'rol' => $rol,
            'matricula_numtrabajador' => '12345678',
            'Carrera_id' => $carrera->id,
            'activo' => true,
        ]);
    }

    private function createProposal(Usuario $usuario): Propuesta
    {
        return Propuesta::create([
            'resumen_url' => 'propuestas/resumen-'.$usuario->id.'.pdf',
            'resumen_estado' => 'Enviado',
            'usuario_id' => $usuario->id,
        ]);
    }

    private function createCongress(): Congreso
    {
        return Congreso::create([
            'nombre' => 'Congreso de prueba',
            'siglas' => 'CP',
            'edicion' => 1,
            'fecha_inicio' => '2027-03-10',
            'fecha_fin' => '2027-03-12',
            'registro_abre' => '2027-01-01 09:00',
            'registro_cierre' => '2027-02-01 18:00',
            'descripcion' => 'Congreso de prueba.',
            'minimo_talleres' => 0,
            'minimo_conferencias' => 0,
            'eje_tematico' => 'Innovación',
        ]);
    }
}
