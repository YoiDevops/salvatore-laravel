<?php

namespace Tests\Feature\Profesor;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CalificacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_creates_activity_saves_grades_and_updates_the_student_bulletin(): void
    {
        [$profesor, $profesorId] = $this->createProfessorUser();
        $context = $this->createAcademicContext();
        $carga = $this->createCarga($profesorId, $context['curso'], $context['asignatura']);
        $route = route('profesor.cursos.cargas.actividades.store', [
            'curso' => $context['curso'],
            'carga' => $carga,
        ]);

        $this->actingAs($profesor)
            ->post($route, [
                'periodo' => $context['periodo'],
                'nombre' => 'Taller de suma',
                'descripcion' => 'Ejercicios prácticos',
                'porcentaje' => '100',
                'id_indicador' => $context['indicador'],
            ])
            ->assertRedirect();

        $actividadId = (int) DB::table('actividad')->value('id_actividad');
        $this->put(route('profesor.cursos.cargas.planilla.update', [
            'curso' => $context['curso'],
            'carga' => $carga,
        ]), [
            'periodo' => $context['periodo'],
            'notas' => [
                $actividadId => [
                    $context['estudiante'] => '3.8',
                ],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('nota_actividad', [
            'id_actividad' => $actividadId,
            'id_estudiante' => $context['estudiante'],
            'nota' => '3.80',
        ]);
        $this->assertDatabaseHas('calificacion', [
            'id_estudiante' => $context['estudiante'],
            'id_indicador' => $context['indicador'],
            'id_escala' => $context['escalas']['Basico'],
            'nota' => '3.80',
            'es_derivada' => true,
        ]);

        $this->get(route('profesor.cursos.actividades.index', [
            'curso' => $context['curso'],
            'carga' => $carga,
            'periodo' => $context['periodo'],
        ]))->assertOk()->assertSee('Taller de suma');
        $this->get(route('profesor.cursos.cargas.actividades.edit', [
            'curso' => $context['curso'],
            'carga' => $carga,
            'actividad' => $actividadId,
        ]))->assertOk()->assertSee('Editar actividad');
        $this->get(route('profesor.cursos.cargas.planilla', [
            'curso' => $context['curso'],
            'carga' => $carga,
            'periodo' => $context['periodo'],
        ]))->assertOk()->assertSee('Planilla de notas');

        $this->actingAs($context['usuarioEstudiante'])
            ->get(route('estudiante.boletin'))
            ->assertOk()
            ->assertSee('Taller de suma')
            ->assertSee('3.80')
            ->assertSee('Básico');
    }

    public function test_activity_with_grades_requires_explicit_confirmation_to_delete_and_removes_derived_grade(): void
    {
        [$profesor, $profesorId] = $this->createProfessorUser();
        $context = $this->createAcademicContext();
        $carga = $this->createCarga($profesorId, $context['curso'], $context['asignatura']);
        $this->actingAs($profesor)
            ->post(route('profesor.cursos.cargas.actividades.store', [
                'curso' => $context['curso'],
                'carga' => $carga,
            ]), [
                'periodo' => $context['periodo'],
                'nombre' => 'Actividad para borrar',
                'porcentaje' => 100,
                'id_indicador' => $context['indicador'],
            ])->assertRedirect();
        $actividadId = (int) DB::table('actividad')->value('id_actividad');
        $this->put(route('profesor.cursos.cargas.planilla.update', [
            'curso' => $context['curso'],
            'carga' => $carga,
        ]), [
            'periodo' => $context['periodo'],
            'notas' => [$actividadId => [$context['estudiante'] => '4.2']],
        ])->assertRedirect();

        $deleteRoute = route('profesor.cursos.cargas.actividades.destroy', [
            'curso' => $context['curso'],
            'carga' => $carga,
            'actividad' => $actividadId,
        ]);
        $this->delete($deleteRoute)->assertSessionHasErrors('confirmar');
        $this->delete($deleteRoute, ['confirmar' => '1'])->assertRedirect();

        $this->assertDatabaseMissing('actividad', ['id_actividad' => $actividadId]);
        $this->assertDatabaseMissing('nota_actividad', ['id_actividad' => $actividadId]);
        $this->assertDatabaseMissing('calificacion', [
            'id_estudiante' => $context['estudiante'],
            'id_indicador' => $context['indicador'],
        ]);
    }

    public function test_changing_activity_weight_recalculates_derived_indicator_grade(): void
    {
        [$profesor, $profesorId] = $this->createProfessorUser();
        $context = $this->createAcademicContext();
        $carga = $this->createCarga($profesorId, $context['curso'], $context['asignatura']);
        $this->actingAs($profesor);
        $route = route('profesor.cursos.cargas.actividades.store', [
            'curso' => $context['curso'],
            'carga' => $carga,
        ]);
        foreach ([
            ['Actividad A', 50],
            ['Actividad B', 50],
        ] as [$nombre, $porcentaje]) {
            $this->post($route, [
                'periodo' => $context['periodo'],
                'nombre' => $nombre,
                'porcentaje' => $porcentaje,
                'id_indicador' => $context['indicador'],
            ])->assertRedirect();
        }
        $actividades = DB::table('actividad')->orderBy('id_actividad')->pluck('id_actividad');
        $this->put(route('profesor.cursos.cargas.planilla.update', [
            'curso' => $context['curso'],
            'carga' => $carga,
        ]), [
            'periodo' => $context['periodo'],
            'notas' => [
                $actividades[0] => [$context['estudiante'] => '4.0'],
                $actividades[1] => [$context['estudiante'] => '2.0'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('calificacion', [
            'id_estudiante' => $context['estudiante'],
            'id_indicador' => $context['indicador'],
            'nota' => '3.00',
        ]);

        $this->put(route('profesor.cursos.cargas.actividades.update', [
            'curso' => $context['curso'],
            'carga' => $carga,
            'actividad' => $actividades[0],
        ]), [
            'periodo' => $context['periodo'],
            'nombre' => 'Actividad A',
            'porcentaje' => 40,
            'id_indicador' => $context['indicador'],
        ])->assertRedirect();

        $this->assertDatabaseHas('calificacion', [
            'id_estudiante' => $context['estudiante'],
            'id_indicador' => $context['indicador'],
            'nota' => '2.90',
        ]);
    }

    public function test_teacher_without_own_load_cannot_create_an_activity(): void
    {
        [$owner, $ownerId] = $this->createProfessorUser();
        [$otherTeacher] = $this->createProfessorUser();
        $context = $this->createAcademicContext();
        $carga = $this->createCarga($ownerId, $context['curso'], $context['asignatura']);

        $this->actingAs($otherTeacher)
            ->post(route('profesor.cursos.cargas.actividades.store', [
                'curso' => $context['curso'],
                'carga' => $carga,
            ]), [
                'periodo' => $context['periodo'],
                'nombre' => 'Actividad no autorizada',
                'porcentaje' => 100,
                'id_indicador' => $context['indicador'],
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('actividad', 0);
    }

    public function test_activity_must_use_indicator_from_its_load_and_period(): void
    {
        [$profesor, $profesorId] = $this->createProfessorUser();
        $context = $this->createAcademicContext();
        $carga = $this->createCarga($profesorId, $context['curso'], $context['asignatura']);
        $otraAsignatura = DB::table('asignatura')->insertGetId([
            'id_area' => $context['area'],
            'nombre_asignatura' => 'Ciencias',
            'intensidad_horaria' => 3,
            'porcentaje_area' => 50,
        ]);
        $indicadorOtraAsignatura = $this->createIndicator(
            $otraAsignatura,
            $context['periodo'],
            $context['escalas']['Superior'],
        );
        $otroPeriodo = DB::table('periodo')->insertGetId([
            'nombre_periodo' => 'Segundo periodo',
            'porcentaje_periodo' => 25,
            'anio_lectivo' => 2026,
            'fecha_inicio' => '2026-01-20',
            'fecha_cierre' => '2026-04-05',
        ]);
        $indicadorOtroPeriodo = $this->createIndicator(
            $context['asignatura'],
            $otroPeriodo,
            $context['escalas']['Superior'],
        );
        $route = route('profesor.cursos.cargas.actividades.store', [
            'curso' => $context['curso'],
            'carga' => $carga,
        ]);

        $this->actingAs($profesor)
            ->post($route, [
                'periodo' => $context['periodo'],
                'nombre' => 'Indicador ajeno',
                'porcentaje' => 50,
                'id_indicador' => $indicadorOtraAsignatura,
            ])
            ->assertForbidden();

        $this->post($route, [
            'periodo' => $context['periodo'],
            'nombre' => 'Indicador de otro periodo',
            'porcentaje' => 50,
            'id_indicador' => $indicadorOtroPeriodo,
        ])->assertForbidden();

        $this->assertDatabaseCount('actividad', 0);
    }

    public function test_activity_percentages_cannot_exceed_one_hundred(): void
    {
        [$profesor, $profesorId] = $this->createProfessorUser();
        $context = $this->createAcademicContext();
        $carga = $this->createCarga($profesorId, $context['curso'], $context['asignatura']);
        $route = route('profesor.cursos.cargas.actividades.store', [
            'curso' => $context['curso'],
            'carga' => $carga,
        ]);

        $this->actingAs($profesor)->post($route, [
            'periodo' => $context['periodo'],
            'nombre' => 'Primera actividad',
            'porcentaje' => 60,
            'id_indicador' => $context['indicador'],
        ])->assertRedirect();

        $this->post($route, [
            'periodo' => $context['periodo'],
            'nombre' => 'Segunda actividad',
            'porcentaje' => 50,
            'id_indicador' => $context['indicador'],
        ])->assertSessionHasErrors('porcentaje');

        $this->assertDatabaseCount('actividad', 1);
    }

    public function test_teacher_cannot_create_activities_in_a_closed_period(): void
    {
        [$profesor, $profesorId] = $this->createProfessorUser();
        $context = $this->createAcademicContext();
        $carga = $this->createCarga($profesorId, $context['curso'], $context['asignatura']);
        DB::table('periodo')->where('id_periodo', $context['periodo'])->update([
            'fecha_inicio' => '2025-01-01',
            'fecha_cierre' => '2025-12-31',
        ]);

        $this->actingAs($profesor)
            ->post(route('profesor.cursos.cargas.actividades.store', [
                'curso' => $context['curso'],
                'carga' => $carga,
            ]), [
                'periodo' => $context['periodo'],
                'nombre' => 'Periodo cerrado',
                'porcentaje' => 100,
                'id_indicador' => $context['indicador'],
            ])
            ->assertSessionHasErrors('periodo');

        $this->assertDatabaseCount('actividad', 0);
    }

    public function test_student_cannot_view_another_students_bulletin(): void
    {
        $context = $this->createAcademicContext();
        $otherStudent = $this->createAcademicContext(2);

        $this->actingAs($context['usuarioEstudiante'])
            ->get(route('estudiante.boletin', $otherStudent['estudiante']))
            ->assertForbidden();
    }

    public function test_teacher_dashboard_and_lists_include_only_their_assigned_course_data(): void
    {
        [$profesorA, $profesorAId] = $this->createProfessorUser();
        [$profesorB, $profesorBId] = $this->createProfessorUser();
        $contextA = $this->createAcademicContext(1);
        $contextB = $this->createAcademicContext(2);
        $this->createCarga($profesorAId, $contextA['curso'], $contextA['asignatura']);
        $this->createCarga($profesorBId, $contextB['curso'], $contextB['asignatura']);

        $this->actingAs($profesorB)
            ->get(route('profesor.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', [
                'cursos' => 1,
                'estudiantes' => 1,
                'asignaturas' => 1,
                'grados' => 1,
            ]);

        $this->get(route('profesor.cursos.index'))
            ->assertOk()
            ->assertSee('102')
            ->assertDontSee('101');
        $this->get(route('profesor.estudiantes.index'))
            ->assertOk()
            ->assertSee('Estudiante 2')
            ->assertDontSee('Estudiante 1');
        $this->get(route('profesor.asignaturas.index'))
            ->assertOk()
            ->assertSee('Matemáticas 2')
            ->assertDontSee('Matemáticas 1');
        $this->actingAs($profesorA)
            ->get(route('profesor.cursos.show', $contextA['curso']))
            ->assertOk()
            ->assertSee('Actividades por asignatura')
            ->assertSee('Gestionar actividades');
        $this->get(route('profesor.cursos.show', $contextB['curso']))->assertNotFound();
    }

    public function test_professor_role_without_a_professor_profile_is_forbidden(): void
    {
        $usuario = User::factory()->create([
            'role' => 'Profesor',
            'nom_rol' => 'Profesor',
        ]);

        $this->actingAs($usuario)
            ->get(route('profesor.dashboard'))
            ->assertForbidden();
    }

    private function createProfessorUser(): array
    {
        $usuario = User::factory()->create([
            'role' => 'Profesor',
            'nom_rol' => 'Profesor',
        ]);
        $profesorId = DB::table('profesor')->insertGetId([
            'id_usuario' => $usuario->id_users,
            'tipo_documento' => 'CC',
            'documento_profesor' => '900'.$usuario->id_users,
            'nombres_profesor' => 'Profesor',
            'apellidos_profesor' => 'Prueba '.$usuario->id_users,
            'estado_profesor' => 'Activo',
        ]);

        return [$usuario, $profesorId];
    }

    private function createCarga(int $profesorId, int $cursoId, int $asignaturaId): int
    {
        return (int) DB::table('carga_academica')->insertGetId([
            'id_curso' => $cursoId,
            'id_asignatura' => $asignaturaId,
            'id_profesor' => $profesorId,
            'intensidad_horaria' => 5,
        ]);
    }

    private function createAcademicContext(int $suffix = 1): array
    {
        Carbon::setTestNow('2026-02-01 12:00:00');
        DB::table('institucion')->insert([
            'nit' => '900000001-'.$suffix,
            'nombre_institucion' => 'Institución de prueba',
            'direccion_principal' => 'Calle de prueba',
        ]);
        $sede = DB::table('sede')->insertGetId([
            'nit' => '900000001-'.$suffix,
            'nombre_sede' => 'Sede de prueba',
        ]);
        $grado = DB::table('grado')->insertGetId(['nombre_grado' => 'Primero '.$suffix]);
        $curso = DB::table('curso')->insertGetId([
            'id_sede' => $sede,
            'id_grado' => $grado,
            'nombre_curso' => '10'.$suffix,
            'cupo_maximo' => '30',
            'jornada' => 'Mañana',
            'ano_lectivo' => '2026',
        ]);
        $acudiente = DB::table('acudiente')->insertGetId([
            'tipo_documento' => 'CC',
            'documento_identidad' => '1000000'.$suffix,
            'nombres_acudiente' => 'Acudiente',
            'apellidos_acudiente' => 'Prueba',
            'genero' => 'Femenino',
            'parentesco_estudiante' => 'Madre',
        ]);
        $usuarioEstudiante = User::factory()->create([
            'role' => 'Estudiante',
            'nom_rol' => 'Estudiante',
        ]);
        $estudiante = DB::table('estudiante')->insertGetId([
            'id_usuario' => $usuarioEstudiante->id_users,
            'id_curso' => $curso,
            'id_acudiente' => $acudiente,
            'tipo_documento' => 'TI',
            'documento_identidad' => '1000000'.$suffix,
            'nombres_estudiante' => 'Estudiante '.$suffix,
            'apellidos_estudiante' => 'Prueba',
            'fecha_nacimiento' => '2015-01-01',
            'genero' => 'Femenino',
            'tipo_sangre' => 'O+',
            'estado_estudiante' => 'Activo',
        ]);
        $area = DB::table('area')->insertGetId(['nombre_area' => 'Matemáticas '.$suffix]);
        $asignatura = DB::table('asignatura')->insertGetId([
            'id_area' => $area,
            'nombre_asignatura' => 'Matemáticas '.$suffix,
            'intensidad_horaria' => 5,
            'porcentaje_area' => 100,
        ]);
        $periodo = DB::table('periodo')->insertGetId([
            'nombre_periodo' => 'Primer periodo '.$suffix,
            'porcentaje_periodo' => 25,
            'anio_lectivo' => 2026,
            'fecha_inicio' => '2026-01-20',
            'fecha_cierre' => '2026-04-05',
        ]);
        $escalas = [];
        foreach ([
            'Superior' => [4.6, 5],
            'Alto' => [4, 4.5],
            'Basico' => [3, 3.9],
            'Bajo' => [1, 2.9],
        ] as $desempeno => [$minima, $maxima]) {
            $escalas[$desempeno] = DB::table('escala_valoracion')->insertGetId([
                'nombre_desempeno' => $desempeno,
                'nota_minima' => $minima,
                'nota_maxima' => $maxima,
            ]);
        }
        $indicador = $this->createIndicator($asignatura, $periodo, $escalas['Superior']);

        return compact(
            'curso',
            'estudiante',
            'usuarioEstudiante',
            'area',
            'asignatura',
            'periodo',
            'indicador',
            'escalas',
        );
    }

    private function createIndicator(int $asignaturaId, int $periodoId, int $escalaId): int
    {
        return (int) DB::table('indicador_logro')->insertGetId([
            'id_asignatura' => $asignaturaId,
            'id_periodo' => $periodoId,
            'id_escala' => $escalaId,
            'codigo_logro' => 'MAT-'.uniqid(),
            'descripcion_logro' => 'Indicador de suma',
            'tipo_logro' => 'Cognitivo',
        ]);
    }
}
