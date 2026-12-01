<?php

namespace Tests\Feature\Profesor;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CalificacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_professor_can_open_the_grade_form_from_a_course_student_row(): void
    {
        [$profesor, $profesorId] = $this->createProfessorUser();
        $context = $this->createAcademicContext();
        $this->createCarga($profesorId, $context['curso'], $context['asignatura']);

        $this->actingAs($profesor)
            ->get(route('profesor.cursos.show', $context['curso']))
            ->assertOk()
            ->assertSee('Poner nota')
            ->assertSee('Matemáticas')
            ->assertSee(route('profesor.cursos.estudiantes.calificaciones.create', [
                $context['curso'],
                $context['estudiante'],
            ]), false);

        $this->get(route('profesor.cursos.estudiantes.calificaciones.create', [
            $context['curso'],
            $context['estudiante'],
        ]))
            ->assertOk()
            ->assertSee('Asignatura e indicador de logro')
            ->assertSee('Matemáticas')
            ->assertSee('Indicador de suma');
    }

    public function test_professor_can_save_and_update_a_decimal_grade_with_its_scale_level(): void
    {
        [$profesor, $profesorId] = $this->createProfessorUser();
        $context = $this->createAcademicContext();
        $this->createCarga($profesorId, $context['curso'], $context['asignatura']);
        $route = route('profesor.cursos.estudiantes.calificaciones.store', [
            $context['curso'],
            $context['estudiante'],
        ]);

        $this->actingAs($profesor)
            ->post($route, [
                'id_indicador' => $context['indicador'],
                'nota' => '3.8',
            ])
            ->assertRedirect(route('profesor.cursos.estudiantes.calificaciones.create', [
                'curso' => $context['curso'],
                'estudiante' => $context['estudiante'],
                'indicador' => $context['indicador'],
            ]));

        $this->assertDatabaseHas('calificacion', [
            'id_estudiante' => $context['estudiante'],
            'id_indicador' => $context['indicador'],
            'id_escala' => $context['escalas']['Basico'],
            'nota' => '3.80',
        ]);

        $this->get(route('profesor.cursos.estudiantes.calificaciones.create', [
            'curso' => $context['curso'],
            'estudiante' => $context['estudiante'],
        ]))
            ->assertOk()
            ->assertSee('3.80')
            ->assertSee('Básico')
            ->assertSee(route('profesor.cursos.estudiantes.calificaciones.create', [
                'curso' => $context['curso'],
                'estudiante' => $context['estudiante'],
                'indicador' => $context['indicador'],
            ]), false);

        $this->post($route, [
            'id_indicador' => $context['indicador'],
            'nota' => '4.3',
        ])->assertRedirect();

        $this->assertDatabaseCount('calificacion', 1);
        $this->assertDatabaseHas('calificacion', [
            'id_estudiante' => $context['estudiante'],
            'id_indicador' => $context['indicador'],
            'id_escala' => $context['escalas']['Alto'],
            'nota' => '4.30',
        ]);
    }

    public function test_professor_cannot_save_a_grade_outside_the_configured_scale(): void
    {
        [$profesor, $profesorId] = $this->createProfessorUser();
        $context = $this->createAcademicContext();
        $this->createCarga($profesorId, $context['curso'], $context['asignatura']);

        $this->actingAs($profesor)
            ->post(route('profesor.cursos.estudiantes.calificaciones.store', [
                $context['curso'],
                $context['estudiante'],
            ]), [
                'id_indicador' => $context['indicador'],
                'nota' => '5.1',
            ])
            ->assertSessionHasErrors('nota');

        $this->assertDatabaseCount('calificacion', 0);
    }

    public function test_professor_without_a_load_cannot_open_another_course_or_its_grade_form(): void
    {
        [$profesor] = $this->createProfessorUser();
        $context = $this->createAcademicContext();

        $this->actingAs($profesor)
            ->get(route('profesor.cursos.show', $context['curso']))
            ->assertNotFound();

        $this->get(route('profesor.cursos.estudiantes.calificaciones.create', [
            $context['curso'],
            $context['estudiante'],
        ]))->assertNotFound();
    }

    public function test_professor_cannot_grade_an_indicator_for_an_unassigned_subject(): void
    {
        [$profesor, $profesorId] = $this->createProfessorUser();
        $context = $this->createAcademicContext();
        $otraAsignatura = DB::table('asignatura')->insertGetId([
            'id_area' => $context['area'],
            'nombre_asignatura' => 'Ciencias',
            'intensidad_horaria' => 3,
        ]);
        $otroIndicador = DB::table('indicador_logro')->insertGetId([
            'id_asignatura' => $otraAsignatura,
            'id_periodo' => $context['periodo'],
            'id_escala' => $context['escalas']['Superior'],
            'codigo_logro' => 'CIE-P1-01',
            'descripcion_logro' => 'Indicador de ciencias',
            'tipo_logro' => 'Cognitivo',
        ]);
        $this->createCarga($profesorId, $context['curso'], $otraAsignatura);

        $this->actingAs($profesor)
            ->post(route('profesor.cursos.estudiantes.calificaciones.store', [
                $context['curso'],
                $context['estudiante'],
            ]), [
                'id_indicador' => $context['indicador'],
                'nota' => '4.0',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('calificacion', [
            'id_estudiante' => $context['estudiante'],
            'id_indicador' => $context['indicador'],
        ]);
    }

    public function test_professor_only_sees_courses_students_and_subjects_from_own_loads(): void
    {
        [$profesorA, $profesorAId] = $this->createProfessorUser();
        [$profesorB, $profesorBId] = $this->createProfessorUser();
        $contextA = $this->createAcademicContext(1);
        $contextB = $this->createAcademicContext(2);
        $this->createCarga($profesorAId, $contextA['curso'], $contextA['asignatura']);
        $this->createCarga($profesorBId, $contextB['curso'], $contextB['asignatura']);

        $this->actingAs($profesorB)
            ->get(route('profesor.cursos.index'))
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
            ->get(route('profesor.cursos.show', $contextB['curso']))
            ->assertNotFound();
    }

    public function test_professor_without_a_profile_receives_forbidden_response(): void
    {
        $user = User::factory()->create([
            'role' => 'Profesor',
            'nom_rol' => 'Profesor',
        ]);

        $this->actingAs($user)
            ->get(route('profesor.dashboard'))
            ->assertForbidden();
    }

    public function test_dashboard_counts_only_the_authenticated_professors_loads(): void
    {
        [$profesorA, $profesorAId] = $this->createProfessorUser();
        [, $profesorBId] = $this->createProfessorUser();
        $contextA = $this->createAcademicContext(1);
        $contextB = $this->createAcademicContext(2);
        $this->createCarga($profesorAId, $contextA['curso'], $contextA['asignatura']);
        $this->createCarga($profesorBId, $contextB['curso'], $contextB['asignatura']);

        $this->actingAs($profesorA)
            ->get(route('profesor.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', [
                'cursos' => 1,
                'estudiantes' => 1,
                'asignaturas' => 1,
                'grados' => 1,
            ])
            ->assertViewHas('tieneCargas', true);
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

    private function createCarga(int $profesorId, int $cursoId, int $asignaturaId): void
    {
        DB::table('carga_academica')->insert([
            'id_curso' => $cursoId,
            'id_asignatura' => $asignaturaId,
            'id_profesor' => $profesorId,
        ]);
    }

    private function createAcademicContext(int $suffix = 1): array
    {
        DB::table('institucion')->insert([
            'nit' => '900000001-'.$suffix,
            'nombre_institucion' => 'Institución de prueba',
            'direccion_principal' => 'Calle de prueba',
        ]);

        $sede = DB::table('sede')->insertGetId([
            'nit' => '900000001-'.$suffix,
            'nombre_sede' => 'Sede de prueba',
        ]);

        $grado = DB::table('grado')->insertGetId([
            'nombre_grado' => 'Primero '.$suffix,
        ]);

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
        ]);

        $area = DB::table('area')->insertGetId([
            'nombre_area' => 'Matemáticas '.$suffix,
        ]);

        $asignatura = DB::table('asignatura')->insertGetId([
            'id_area' => $area,
            'nombre_asignatura' => 'Matemáticas '.$suffix,
            'intensidad_horaria' => 5,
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
            'Superior' => [5, 5],
            'Alto' => [4, 4],
            'Basico' => [3, 3],
            'Bajo' => [1, 2],
        ] as $desempeno => [$minima, $maxima]) {
            $escalas[$desempeno] = DB::table('escala_valoracion')->insertGetId([
                'nombre_desempeno' => $desempeno,
                'nota_minima' => $minima,
                'nota_maxima' => $maxima,
            ]);
        }

        $indicador = DB::table('indicador_logro')->insertGetId([
            'id_asignatura' => $asignatura,
            'id_periodo' => $periodo,
            'id_escala' => $escalas['Superior'],
            'codigo_logro' => 'MAT-P1-0'.$suffix,
            'descripcion_logro' => 'Indicador de suma '.$suffix,
            'tipo_logro' => 'Cognitivo',
        ]);

        return [
            'curso' => $curso,
            'estudiante' => $estudiante,
            'area' => $area,
            'asignatura' => $asignatura,
            'periodo' => $periodo,
            'indicador' => $indicador,
            'escalas' => $escalas,
        ];
    }
}
