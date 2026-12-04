<?php

namespace Tests\Feature;

use App\Models\Carrera;
use App\Models\ConferenciaTaller;
use App\Models\Congreso;
use App\Models\InscripcionConferenciaTaller;
use App\Models\Propuesta;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InscripcionCongresoTest extends TestCase
{
    use RefreshDatabase;

    public function test_alumno_can_view_and_register_for_an_approved_congress(): void
    {
        $alumno = $this->createUser('alumno');
        $congreso = $this->createCongress();

        $this->actingAs($alumno)
            ->get(route('congresos.index'))
            ->assertOk()
            ->assertSee($congreso->nombre)
            ->assertSee('Seleccionar actividades');

        $this->actingAs($alumno)
            ->get(route('congresos.activities', $congreso))
            ->assertOk()
            ->assertSee('Confirmar inscripción al congreso');

        $this->actingAs($alumno)
            ->post(route('congresos.inscripcion.store', $congreso), ['actividades' => []])
            ->assertRedirect(route('congresos.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('inscripciones_congresos', [
            'usuario_id' => $alumno->id,
            'congreso_id' => $congreso->id,
            'rol_congreso' => 'asistente',
            'aceptado' => false,
        ]);
    }

    public function test_activity_form_does_not_preselect_every_available_activity(): void
    {
        $alumno = $this->createUser('alumno');
        $congreso = $this->createCongress();
        $this->createActivity($congreso, 'conferencia');
        $this->createActivity($congreso, 'taller');

        $response = $this->actingAs($alumno)
            ->get(route('congresos.activities', $congreso))
            ->assertOk()
            ->assertViewHas('actividadesInscritas', []);

        $this->assertDoesNotMatchRegularExpression(
            '/name="actividades\[\]"[^>]*\bchecked\b/',
            $response->getContent()
        );
    }

    public function test_registration_does_not_duplicate_a_preexisting_activity_enrollment(): void
    {
        $alumno = $this->createUser('alumno');
        $congreso = $this->createCongress();
        $actividad = $this->createActivity($congreso, 'conferencia', ['cupo' => 1]);
        InscripcionConferenciaTaller::query()->create([
            'usuario_id' => $alumno->id,
            'conferencia_taller_id' => $actividad->id,
        ]);

        $this->actingAs($alumno)
            ->post(route('congresos.inscripcion.store', $congreso), [
                'actividades' => [$actividad->id],
            ])
            ->assertRedirect(route('congresos.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('inscripciones_congresos', [
            'usuario_id' => $alumno->id,
            'congreso_id' => $congreso->id,
        ]);
        $this->assertDatabaseCount('inscripciones_conferencias_talleres', 1);
    }

    public function test_docente_can_register_for_an_approved_congress(): void
    {
        $docente = $this->createUser('docente');
        $congreso = $this->createCongress();

        $this->actingAs($docente)
            ->post(route('congresos.inscripcion.store', $congreso), ['actividades' => []])
            ->assertRedirect(route('congresos.index'));

        $this->assertDatabaseHas('inscripciones_congresos', [
            'usuario_id' => $docente->id,
            'congreso_id' => $congreso->id,
            'rol_congreso' => 'asistente',
        ]);
    }

    public function test_docente_is_not_required_to_reach_activity_minimums(): void
    {
        $docente = $this->createUser('docente');
        $congreso = $this->createCongress([
            'minimo_conferencias' => 2,
            'minimo_talleres' => 1,
        ]);
        $this->createActivity($congreso, 'conferencia');

        $this->actingAs($docente)
            ->post(route('congresos.inscripcion.store', $congreso), ['actividades' => []])
            ->assertRedirect(route('congresos.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('inscripciones_congresos', [
            'usuario_id' => $docente->id,
            'congreso_id' => $congreso->id,
        ]);
    }

    public function test_docente_sees_staff_and_activity_buttons_after_registration(): void
    {
        $docente = $this->createUser('docente');
        $congreso = $this->createCongress();

        $this->actingAs($docente)
            ->post(route('congresos.inscripcion.store', $congreso), ['actividades' => []])
            ->assertRedirect(route('congresos.index'));

        $this->actingAs($docente)
            ->get(route('congresos.index'))
            ->assertOk()
            ->assertSee('Postularme como organizador')
            ->assertSee('Enviar propuesta de conferencia o taller');

        $this->actingAs($docente)
            ->post(route('congresos.postulacion-staff.store', $congreso))
            ->assertRedirect(route('congresos.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('inscripciones_congresos', [
            'usuario_id' => $docente->id,
            'congreso_id' => $congreso->id,
            'postulacion_staff' => true,
        ]);

        $this->actingAs($docente)
            ->get(route('congresos.index'))
            ->assertSee('Postulación como organizador enviada');
    }

    public function test_docente_can_submit_a_conference_or_workshop_proposal_with_registration(): void
    {
        Storage::fake('public');
        $docente = $this->createUser('docente');
        $congreso = $this->createCongress();

        $this->actingAs($docente)
            ->post(route('congresos.inscripcion.store', $congreso), [
                'actividades' => [],
                'enviar_propuesta' => '1',
                'tipo_propuesta' => 'taller',
                'titulo_propuesta' => 'Introducción a Laravel',
                'resumen_propuesta' => UploadedFile::fake()->create('resumen.pdf', 20, 'application/pdf'),
                'extenso_propuesta' => UploadedFile::fake()->create('extenso.pdf', 30, 'application/pdf'),
            ])
            ->assertRedirect(route('congresos.index'))
            ->assertSessionHas('status');

        $propuesta = Propuesta::query()
            ->where('usuario_id', $docente->id)
            ->where('congreso_id', $congreso->id)
            ->firstOrFail();

        $this->assertSame('taller', $propuesta->tipo_actividad);
        $this->assertSame('Introducción a Laravel', $propuesta->titulo);
        Storage::disk('public')->assertExists($propuesta->resumen_url);
        Storage::disk('public')->assertExists($propuesta->extenso_url);
    }

    public function test_docente_can_submit_a_proposal_after_congress_registration(): void
    {
        Storage::fake('public');
        $docente = $this->createUser('docente');
        $congreso = $this->createCongress();

        $this->actingAs($docente)
            ->post(route('congresos.inscripcion.store', $congreso), ['actividades' => []])
            ->assertRedirect(route('congresos.index'));

        $this->actingAs($docente)
            ->get(route('congresos.activities', $congreso))
            ->assertOk()
            ->assertSee('Enviar propuesta');

        $this->actingAs($docente)
            ->post(route('congresos.propuestas.store', $congreso), [
                'tipo_actividad' => 'conferencia',
                'titulo' => 'Métodos modernos de investigación',
                'resumen_propuesta' => UploadedFile::fake()->create('resumen.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect(route('congresos.activities', $congreso))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('propuestas', [
            'usuario_id' => $docente->id,
            'congreso_id' => $congreso->id,
            'tipo_actividad' => 'conferencia',
            'titulo' => 'Métodos modernos de investigación',
        ]);
    }

    public function test_registration_is_rejected_outside_the_registration_period(): void
    {
        $alumno = $this->createUser('alumno');
        $congreso = $this->createCongress([
            'registro_abre' => now()->subDays(3)->format('Y-m-d H:i:s'),
            'registro_cierre' => now()->subDay()->format('Y-m-d H:i:s'),
        ]);

        $this->actingAs($alumno)
            ->from(route('congresos.index'))
            ->post(route('congresos.inscripcion.store', $congreso), ['actividades' => []])
            ->assertRedirect(route('congresos.index'))
            ->assertSessionHasErrors('congreso');

        $this->assertDatabaseCount('inscripciones_congresos', 0);
    }

    public function test_listing_shows_available_congresses(): void
    {
        $alumno = $this->createUser('alumno');
        $firstApproved = $this->createCongress();
        $secondApproved = $this->createCongress(['nombre' => 'Congreso de otra carrera']);
        $third = $this->createCongress(['nombre' => 'Congreso adicional']);

        $this->actingAs($alumno)
            ->get(route('congresos.index'))
            ->assertOk()
            ->assertSee($firstApproved->nombre)
            ->assertSee($secondApproved->nombre)
            ->assertSee($third->nombre);
    }

    public function test_other_roles_cannot_access_congress_registration(): void
    {
        $externo = $this->createUser('externo');

        $this->actingAs($externo)
            ->get(route('congresos.index'))
            ->assertForbidden();
    }

    public function test_registration_requires_the_minimum_number_of_conferences_and_workshops(): void
    {
        $alumno = $this->createUser('alumno');
        $congreso = $this->createCongress([
            'minimo_conferencias' => 2,
            'minimo_talleres' => 1,
        ]);
        $conferenciaUno = $this->createActivity($congreso, 'conferencia');
        $conferenciaDos = $this->createActivity($congreso, 'conferencia');
        $taller = $this->createActivity($congreso, 'taller');
        $noSeleccionada = $this->createActivity($congreso, 'conferencia', [
            'descripcion' => 'Conferencia no seleccionada',
        ]);

        $this->actingAs($alumno)
            ->from(route('congresos.activities', $congreso))
            ->post(route('congresos.inscripcion.store', $congreso), [
                'actividades' => [$conferenciaUno->id, $conferenciaDos->id],
            ])
            ->assertRedirect(route('congresos.activities', $congreso))
            ->assertSessionHasErrors('actividades');

        $this->actingAs($alumno)
            ->post(route('congresos.inscripcion.store', $congreso), [
                'actividades' => [$conferenciaUno->id, $conferenciaDos->id, $taller->id],
            ])
            ->assertRedirect(route('congresos.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('inscripciones_congresos', [
            'usuario_id' => $alumno->id,
            'congreso_id' => $congreso->id,
            'rol_congreso' => 'asistente',
        ]);
        $this->assertDatabaseCount('inscripciones_conferencias_talleres', 3);

        $this->actingAs($alumno)
            ->get(route('congresos.activities', $congreso))
            ->assertOk()
            ->assertSee($conferenciaUno->descripcion)
            ->assertDontSee($noSeleccionada->descripcion)
            ->assertSee('no se puede modificar');
    }

    public function test_registration_is_rejected_if_a_selected_activity_is_full(): void
    {
        $alumno = $this->createUser('alumno');
        $otroAlumno = $this->createUser('alumno');
        $congreso = $this->createCongress();
        $actividad = $this->createActivity($congreso, 'conferencia', ['cupo' => 1]);
        InscripcionConferenciaTaller::query()->create([
            'usuario_id' => $otroAlumno->id,
            'conferencia_taller_id' => $actividad->id,
        ]);

        $this->actingAs($alumno)
            ->from(route('congresos.activities', $congreso))
            ->post(route('congresos.inscripcion.store', $congreso), [
                'actividades' => [$actividad->id],
            ])
            ->assertRedirect(route('congresos.activities', $congreso))
            ->assertSessionHasErrors('actividades');

        $this->assertDatabaseCount('inscripciones_congresos', 0);
    }

    public function test_user_cannot_select_an_activity_from_another_congress(): void
    {
        $alumno = $this->createUser('alumno');
        $congreso = $this->createCongress();
        $otroCongreso = $this->createCongress();
        $actividadAjena = $this->createActivity($otroCongreso, 'conferencia');

        $this->actingAs($alumno)
            ->from(route('congresos.activities', $congreso))
            ->post(route('congresos.inscripcion.store', $congreso), [
                'actividades' => [$actividadAjena->id],
            ])
            ->assertRedirect(route('congresos.activities', $congreso))
            ->assertSessionHasErrors('actividades.0');

        $this->assertDatabaseCount('inscripciones_congresos', 0);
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
            'nombres' => 'Usuario',
            'apellidos' => 'Prueba',
            'rol' => $rol,
            'Carrera_id' => $carrera->id,
            'activo' => true,
        ]);
    }

    private function createCongress(array $overrides = []): Congreso
    {
        return Congreso::query()->create(array_merge([
            'nombre' => 'Congreso compatible',
            'siglas' => 'CC',
            'edicion' => 1,
            'fecha_inicio' => now()->addMonth()->toDateString(),
            'fecha_fin' => now()->addMonth()->addDays(2)->toDateString(),
            'registro_abre' => now()->subDay()->format('Y-m-d H:i:s'),
            'registro_cierre' => now()->addDay()->format('Y-m-d H:i:s'),
            'descripcion' => 'Congreso de prueba.',
            'minimo_talleres' => 0,
            'minimo_conferencias' => 0,
            'eje_tematico' => 'Pruebas',
        ], $overrides));
    }

    private function createActivity(
        Congreso $congreso,
        string $tipo,
        array $overrides = []
    ): ConferenciaTaller {
        $usuario = Usuario::query()->firstOrFail();
        $propuesta = Propuesta::query()->create([
            'resumen_url' => 'propuestas/actividad-'.$congreso->id.'-'.uniqid().'.pdf',
            'resumen_estado' => 'Enviado',
            'usuario_id' => $usuario->id,
        ]);

        return $congreso->conferenciasTalleres()->create(array_merge([
            'propuestas_id' => $propuesta->id,
            'descripcion' => 'Actividad de prueba',
            'tipo' => $tipo,
            'cupo' => 25,
            'ubicacion' => 'Auditorio',
            'fecha' => now()->addMonth()->toDateString(),
            'hora_inicio' => '09:00:00',
            'hora_fin' => '10:00:00',
        ], $overrides));
    }
}
