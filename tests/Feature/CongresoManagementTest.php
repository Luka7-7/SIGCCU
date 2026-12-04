<?php

namespace Tests\Feature;

use App\Models\Carrera;
use App\Models\Congreso;
use App\Models\InscripcionCongreso;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CongresoManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_docente_creates_a_congress_and_assigns_staff_roles(): void
    {
        Storage::fake('public');
        $creador = $this->createUser('docente');
        $organizador = $this->createUser('docente');
        $principal = $this->createUser('docente');
        $noPostulado = $this->createUser('docente');

        $this->actingAs($creador)
            ->get(route('docente.congresos.create'))
            ->assertOk()
            ->assertSee('Documento de convocatoria')
            ->assertDontSee('name="staff[');

        $response = $this->actingAs($creador)
            ->post(route('docente.congresos.store'), $this->congressData([
                'convocatoria' => UploadedFile::fake()->createWithContent(
                    'convocatoria.pdf',
                    "%PDF-1.4\nDocumento de prueba"
                ),
                'anexo_tecnico' => UploadedFile::fake()->createWithContent(
                    'anexo.pdf',
                    "%PDF-1.4\nAnexo de prueba"
                ),
                'logo' => UploadedFile::fake()->createWithContent(
                    'logo.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC')
                ),
            ]));

        $congreso = Congreso::query()->firstOrFail();
        $response->assertRedirect(route('docente.congresos.organizers', $congreso));
        $this->assertSame($creador->id, $congreso->creador_id);
        $this->assertNotNull($congreso->convocatoria_url);
        $this->assertNotNull($congreso->anexo_tecnico_url);
        $this->assertNotNull($congreso->logo_url);
        $this->assertGreaterThan(45, strlen($congreso->convocatoria_url));
        Storage::disk('public')->assertExists($congreso->convocatoria_url);
        Storage::disk('public')->assertExists($congreso->anexo_tecnico_url);
        Storage::disk('public')->assertExists($congreso->logo_url);
        $this->assertDatabaseHas('inscripciones_congresos', [
            'usuario_id' => $creador->id,
            'congreso_id' => $congreso->id,
            'rol_congreso' => 'organizador',
            'aceptado' => true,
        ]);

        InscripcionCongreso::query()->create([
            'usuario_id' => $organizador->id,
            'congreso_id' => $congreso->id,
            'fecha_hora_inscripcion' => now(),
            'aceptado' => true,
            'rol_congreso' => 'comite',
        ]);
        InscripcionCongreso::query()->create([
            'usuario_id' => $principal->id,
            'congreso_id' => $congreso->id,
            'fecha_hora_inscripcion' => now(),
            'aceptado' => true,
            'rol_congreso' => 'comite',
        ]);

        $this->actingAs($creador)
            ->get(route('docente.congresos.organizers', $congreso))
            ->assertOk()
            ->assertSee($organizador->correo_electronico)
            ->assertDontSee($noPostulado->correo_electronico)
            ->assertSee('Organizador principal');

        $this->actingAs($creador)
            ->put(route('docente.congresos.organizers.update', $congreso), [
                'staff' => [
                    $organizador->id => 'organizador',
                    $principal->id => 'organizador principal',
                ],
            ])
            ->assertRedirect(route('docente.congresos.activities', $congreso));

        $this->assertDatabaseHas('inscripciones_congresos', [
            'usuario_id' => $organizador->id,
            'congreso_id' => $congreso->id,
            'rol_congreso' => 'organizador',
        ]);
        $this->assertDatabaseHas('inscripciones_congresos', [
            'usuario_id' => $principal->id,
            'congreso_id' => $congreso->id,
            'rol_congreso' => 'organizador principal',
        ]);
    }

    public function test_docente_cannot_select_more_than_two_principal_organizers(): void
    {
        $creador = $this->createUser('docente');
        $docentes = [
            $this->createUser('docente'),
            $this->createUser('docente'),
            $this->createUser('docente'),
        ];
        $staff = [];
        foreach ($docentes as $docente) {
            $staff[$docente->id] = 'organizador principal';
        }

        $this->actingAs($creador)
            ->post(route('docente.congresos.store'), $this->congressData())
            ->assertRedirect();
        $congreso = Congreso::query()->firstOrFail();

        $this->actingAs($creador)
            ->from(route('docente.congresos.organizers', $congreso))
            ->put(route('docente.congresos.organizers.update', $congreso), ['staff' => $staff])
            ->assertRedirect(route('docente.congresos.organizers', $congreso))
            ->assertSessionHasErrors('staff');

        $this->assertDatabaseCount('congresos', 1);
        $this->assertDatabaseCount('inscripciones_congresos', 1);
    }

    private function congressData(array $overrides = []): array
    {
        return array_merge([
            'nombre' => 'Congreso de prueba',
            'siglas' => 'CDP',
            'edicion' => 1,
            'fecha_inicio' => '2027-03-10',
            'fecha_fin' => '2027-03-12',
            'registro_abre' => '2027-01-01T09:00',
            'registro_cierre' => '2027-02-01T18:00',
            'descripcion' => 'Descripción de prueba.',
            'minimo_talleres' => 0,
            'minimo_conferencias' => 0,
            'eje_tematico' => 'Innovación',
        ], $overrides);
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
}
