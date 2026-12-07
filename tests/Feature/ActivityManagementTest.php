<?php

namespace Tests\Feature;

use App\Models\Carrera;
use App\Models\ConferenciaTaller;
use App\Models\Congreso;
use App\Models\InscripcionCongreso;
use App\Models\Propuesta;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ActivityManagementTest extends TestCase
{
    use RefreshDatabase;

    private Congreso $congreso;

    private Propuesta $propuesta;

    protected function setUp(): void
    {
        parent::setUp();

        $carrera = Carrera::create([
            'id' => 1,
            'nombre_carrera' => 'Ingeniería en Computación',
            'unidad_academica' => 'Ciencias e Ingenierías',
            'area' => 'ciencias basicas e ingenierias',
            'institucion' => 'Universidad Autónoma de Nayarit',
        ]);
        $docente = Usuario::create([
            'correo_electronico' => 'docente@test.local',
            'contrasena' => Hash::make('password'),
            'nombres' => 'Docente',
            'apellidos' => 'Prueba',
            'rol' => 'docente',
            'Carrera_id' => $carrera->id,
            'activo' => true,
        ]);
        $this->congreso = Congreso::create([
            'nombre' => 'Congreso de prueba',
            'siglas' => 'CP',
            'edicion' => 1,
            'descripcion' => 'Congreso de prueba.',
            'fecha_inicio' => '2027-03-10',
            'fecha_fin' => '2027-03-12',
            'registro_abre' => '2027-01-01 09:00',
            'registro_cierre' => '2027-02-01 18:00',
            'minimo_talleres' => 0,
            'minimo_conferencias' => 0,
            'eje_tematico' => 'Innovación',
            'creador_id' => $docente->id,
        ]);
        $this->propuesta = Propuesta::create([
            'resumen_url' => 'propuestas/actividad.pdf',
            'resumen_estado' => 'Aceptado',
            'usuario_id' => $docente->id,
            'congreso_id' => $this->congreso->id,
            'tipo_actividad' => 'conferencia',
            'titulo' => 'Propuesta de prueba',
        ]);
        $this->actingAs($docente);
    }

    public function test_activities_paginate_and_summary_is_not_limited_to_current_page(): void
    {
        foreach (range(1, 8) as $numero) {
            $this->createActivity(['descripcion' => 'Actividad '.$numero, 'tipo' => $numero > 5 ? 'taller' : 'conferencia']);
        }

        $this->get(route('docente.congresos.activities', $this->congreso))
            ->assertOk()
            ->assertViewHas('actividades', fn ($items) => $items->total() === 8 && $items->count() === 6)
            ->assertViewHas('totales', fn ($totales) => (int) $totales->get('conferencia') === 5 && (int) $totales->get('taller') === 3)
            ->assertSee('Actividad 1')
            ->assertDontSee('Actividad 8')
            ->assertSee('Paginación de actividades');

        $this->get(route('docente.congresos.activities', [$this->congreso, 'actividades_page' => 2]))
            ->assertOk()
            ->assertViewHas('actividades', fn ($items) => $items->count() === 2)
            ->assertSee('Actividad 8')
            ->assertDontSee('Actividad 1');
    }

    public function test_filters_combine_without_leaking_other_congresses_and_keep_summary_totals(): void
    {
        $this->createActivity(['descripcion' => 'Actividad visible', 'ubicacion' => 'Laboratorio', 'tipo' => 'taller']);
        $this->createActivity(['descripcion' => 'Otra conferencia', 'ubicacion' => 'Laboratorio']);
        $otroCongreso = $this->congreso->replicate();
        $otroCongreso->nombre = 'Otro congreso';
        $otroCongreso->save();
        $this->createActivity(['congreso_id' => $otroCongreso->id, 'descripcion' => 'Actividad ajena', 'ubicacion' => 'Laboratorio', 'tipo' => 'taller']);

        $this->get(route('docente.congresos.activities', [$this->congreso, 'buscar' => 'Laboratorio', 'tipo' => 'taller']))
            ->assertOk()
            ->assertViewHas('actividades', fn ($items) => $items->total() === 1
                && str_contains($items->url(2), 'buscar=Laboratorio')
                && str_contains($items->url(2), 'tipo=taller'))
            ->assertViewHas('totales', fn ($totales) => $totales->sum() === 2)
            ->assertSee('Actividad visible')
            ->assertDontSee('Otra conferencia')
            ->assertDontSee('Actividad ajena');

        $this->get(route('docente.congresos.activities', [$this->congreso, 'buscar' => 'Inexistente']))
            ->assertOk()
            ->assertSee('No se encontraron actividades.');
    }

    public function test_invalid_activity_returns_to_open_modal_with_old_values_and_field_errors(): void
    {
        $url = route('docente.congresos.activities', $this->congreso);

        $this->from($url)->post(route('docente.congresos.activities.store', $this->congreso), [
            'tipo' => 'taller',
            'nombre' => 'Taller conservado',
            'descripcion' => 'Descripción conservada',
            'ubicacion' => 'Aula 1',
            'cupo' => 0,
            'fecha' => '2027-03-11',
            'hora_inicio' => '11:00',
            'hora_fin' => '10:00',
            'propuestas_id' => $this->propuesta->id,
        ])->assertRedirect($url)->assertSessionHasErrors(['cupo', 'hora_fin']);

        $this->get($url)
            ->assertOk()
            ->assertSee('data-reopen="true"', false)
            ->assertSee('Taller conservado')
            ->assertSee('Descripción conservada')
            ->assertSee('activity-error-cupo')
            ->assertSee('activity-error-hora_fin');

        $this->assertDatabaseCount('conferencias_talleres', 0);
    }

    public function test_congress_creator_can_create_an_activity_without_any_proposal(): void
    {
        Propuesta::query()->delete();
        $url = route('docente.congresos.activities', $this->congreso);

        $this->get($url)
            ->assertOk()
            ->assertSee('Crear sin propuesta')
            ->assertDontSee('Necesitas una propuesta aceptada')
            ->assertSee('name="nombre"', false)
            ->assertSee('name="descripcion"', false);

        $this->post(route('docente.congresos.activities.store', $this->congreso), [
            'nombre' => 'Conferencia directa',
            'descripcion' => 'Descripción de conferencia directa',
            'tipo' => 'conferencia',
            'cupo' => 40,
            'ubicacion' => 'Auditorio',
            'fecha' => '2027-03-10',
            'hora_inicio' => '09:00',
            'hora_fin' => '10:00',
        ])->assertRedirect($url);

        $this->assertDatabaseHas('conferencias_talleres', [
            'congreso_id' => $this->congreso->id,
            'nombre' => 'Conferencia directa',
            'descripcion' => 'Descripción de conferencia directa',
            'propuestas_id' => null,
        ]);

        $this->get($url)
            ->assertOk()
            ->assertSee('Conferencia directa')
            ->assertSee('Descripción de conferencia directa');
    }

    public function test_principal_organizer_can_create_an_activity_without_a_proposal(): void
    {
        $principal = $this->createDocente();
        InscripcionCongreso::query()->create([
            'usuario_id' => $principal->id,
            'congreso_id' => $this->congreso->id,
            'fecha_hora_inscripcion' => now(),
            'aceptado' => true,
            'rol_congreso' => 'organizador principal',
        ]);

        $this->actingAs($principal)
            ->get(route('docente.congresos.activities', $this->congreso))
            ->assertOk()
            ->assertSee('Crear sin propuesta')
            ->assertSee('Propuesta relacionada (opcional)')
            ->assertSessionHasNoErrors();

        $this->actingAs($principal)
            ->post(route('docente.congresos.activities.store', $this->congreso), [
                'nombre' => 'Taller organizado directamente',
                'descripcion' => 'Descripción del taller',
                'tipo' => 'taller',
                'cupo' => 20,
                'ubicacion' => 'Laboratorio',
                'fecha' => '2027-03-11',
                'hora_inicio' => '11:00',
                'hora_fin' => '12:00',
            ])
            ->assertRedirect(route('docente.congresos.activities', $this->congreso));

        $this->assertDatabaseHas('conferencias_talleres', [
            'congreso_id' => $this->congreso->id,
            'nombre' => 'Taller organizado directamente',
            'descripcion' => 'Descripción del taller',
            'propuestas_id' => null,
        ]);
    }

    public function test_other_docentes_still_need_an_accepted_proposal_to_create_an_activity(): void
    {
        $docente = $this->createDocente();

        $this->actingAs($docente)
            ->from(route('docente.congresos.activities', $this->congreso))
            ->post(route('docente.congresos.activities.store', $this->congreso), [
                'nombre' => 'Actividad sin propuesta',
                'descripcion' => 'Actividad sin propuesta',
                'tipo' => 'conferencia',
                'cupo' => 20,
                'ubicacion' => 'Auditorio',
                'fecha' => '2027-03-11',
                'hora_inicio' => '11:00',
                'hora_fin' => '12:00',
            ])
            ->assertRedirect(route('docente.congresos.activities', $this->congreso))
            ->assertSessionHasErrors('propuestas_id');

        $this->assertDatabaseCount('conferencias_talleres', 0);
    }

    public function test_congress_creator_can_accept_or_reject_submitted_proposals(): void
    {
        $postulante = $this->createDocente();
        $aceptar = $this->createSubmittedProposal($postulante, 'Conferencia de prueba');
        $rechazar = $this->createSubmittedProposal($postulante, 'Taller de prueba');

        $this->get(route('docente.congresos.activities', $this->congreso))
            ->assertOk()
            ->assertSee($aceptar->titulo)
            ->assertSee($postulante->nombre_completo)
            ->assertSee('Aceptar')
            ->assertSee('Rechazar');

        $this->post(route('docente.congresos.propuestas.review', [$this->congreso, $aceptar]), [
            'decision' => 'Aceptado',
        ])->assertRedirect(route('docente.congresos.activities', $this->congreso));

        $this->post(route('docente.congresos.activities.store', $this->congreso), [
            'nombre' => 'Actividad aprobada',
            'descripcion' => 'Descripción de la actividad aprobada',
            'tipo' => 'conferencia',
            'cupo' => 25,
            'ubicacion' => 'Auditorio',
            'fecha' => '2027-03-10',
            'hora_inicio' => '09:00',
            'hora_fin' => '10:00',
            'propuestas_id' => $aceptar->id,
        ])->assertRedirect(route('docente.congresos.activities', $this->congreso));

        $this->post(route('docente.congresos.propuestas.review', [$this->congreso, $rechazar]), [
            'decision' => 'Rechazado',
        ])->assertRedirect(route('docente.congresos.activities', $this->congreso));

        $this->assertDatabaseHas('propuestas', [
            'id' => $aceptar->id,
            'resumen_estado' => 'Aceptado',
        ]);
        $this->assertDatabaseHas('propuestas', [
            'id' => $rechazar->id,
            'resumen_estado' => 'Rechazado',
        ]);
        $this->assertDatabaseHas('conferencias_talleres', [
            'congreso_id' => $this->congreso->id,
            'propuestas_id' => $aceptar->id,
            'nombre' => 'Actividad aprobada',
            'descripcion' => 'Descripción de la actividad aprobada',
        ]);
    }

    public function test_only_congress_creator_can_review_submitted_proposals(): void
    {
        $postulante = $this->createDocente();
        $propuesta = $this->createSubmittedProposal($postulante, 'Propuesta restringida');
        $otroDocente = $this->createDocente();

        $this->actingAs($otroDocente)
            ->post(route('docente.congresos.propuestas.review', [$this->congreso, $propuesta]), [
                'decision' => 'Aceptado',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('propuestas', [
            'id' => $propuesta->id,
            'resumen_estado' => 'Enviado',
        ]);
    }

    private function createDocente(): Usuario
    {
        return Usuario::create([
            'correo_electronico' => fake()->unique()->safeEmail(),
            'contrasena' => Hash::make('password'),
            'nombres' => 'Docente',
            'apellidos' => 'Postulante',
            'rol' => 'docente',
            'Carrera_id' => 1,
            'activo' => true,
        ]);
    }

    private function createSubmittedProposal(Usuario $usuario, string $titulo): Propuesta
    {
        return Propuesta::create([
            'resumen_url' => 'propuestas/'.uniqid().'.pdf',
            'resumen_estado' => 'Enviado',
            'usuario_id' => $usuario->id,
            'congreso_id' => $this->congreso->id,
            'tipo_actividad' => 'conferencia',
            'titulo' => $titulo,
        ]);
    }

    private function createActivity(array $overrides = []): void
    {
        ConferenciaTaller::create(array_merge([
            'congreso_id' => $this->congreso->id,
            'descripcion' => 'Actividad de prueba',
            'tipo' => 'conferencia',
            'cupo' => 30,
            'ubicacion' => 'Auditorio',
            'fecha' => '2027-03-11',
            'hora_inicio' => '09:00',
            'hora_fin' => '10:00',
            'propuestas_id' => $this->propuesta->id,
        ], $overrides));
    }
}
