<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentSubjectGradesTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_open_a_subject_sheet_with_only_their_grades_for_that_subject(): void
    {
        $studentUser = User::factory()->estudiante()->create();
        $otherStudentUser = User::factory()->estudiante()->create();
        $context = $this->createAcademicContext($studentUser, $otherStudentUser);

        $this->actingAs($studentUser)
            ->get(route('estudiante.dashboard'))
            ->assertOk()
            ->assertSee(route('estudiante.asignaturas.show', $context['asignatura']), false)
            ->assertSee('Ver mis notas');

        $this->get(route('estudiante.asignaturas.show', $context['asignatura']))
            ->assertOk()
            ->assertSee('Matemáticas')
            ->assertSee('Primer período')
            ->assertSee('Indicador de suma')
            ->assertSee('3.80')
            ->assertSee('Básico')
            ->assertDontSee('1.50')
            ->assertDontSee('4.80');
    }

    private function createAcademicContext(User $studentUser, User $otherStudentUser): array
    {
        DB::table('institucion')->insert([
            'nit' => '900000001-1',
            'nombre_institucion' => 'Institución de prueba',
            'direccion_principal' => 'Calle de prueba',
        ]);

        $sede = DB::table('sede')->insertGetId([
            'nit' => '900000001-1',
            'nombre_sede' => 'Sede de prueba',
        ]);

        $grado = DB::table('grado')->insertGetId([
            'nombre_grado' => 'Primero A',
        ]);

        $curso = DB::table('curso')->insertGetId([
            'id_sede' => $sede,
            'id_grado' => $grado,
            'nombre_curso' => '101',
            'cupo_maximo' => '30',
            'jornada' => 'Mañana',
            'ano_lectivo' => '2026',
        ]);

        $acudiente = DB::table('acudiente')->insertGetId([
            'tipo_documento' => 'CC',
            'documento_identidad' => '10000001',
            'nombres_acudiente' => 'Acudiente',
            'apellidos_acudiente' => 'Prueba',
            'genero' => 'Femenino',
            'parentesco_estudiante' => 'Madre',
        ]);

        $estudiante = $this->createStudent($studentUser, $curso, $acudiente, '10000002');
        $otroEstudiante = $this->createStudent($otherStudentUser, $curso, $acudiente, '10000003');

        $area = DB::table('area')->insertGetId([
            'nombre_area' => 'Matemáticas',
        ]);

        $asignatura = DB::table('asignatura')->insertGetId([
            'id_area' => $area,
            'nombre_asignatura' => 'Matemáticas',
            'intensidad_horaria' => 5,
        ]);
        $profesorUsuario = User::factory()->profesor()->create();
        $profesor = DB::table('profesor')->insertGetId([
            'id_usuario' => $profesorUsuario->id_users,
            'tipo_documento' => 'CC',
            'documento_profesor' => '900'.$profesorUsuario->id_users,
            'nombres_profesor' => 'Profesor',
            'apellidos_profesor' => 'Prueba',
            'estado_profesor' => 'Activo',
        ]);
        DB::table('carga_academica')->insert([
            'id_curso' => $curso,
            'id_asignatura' => $asignatura,
            'id_profesor' => $profesor,
            'intensidad_horaria' => 5,
        ]);

        $otraAsignatura = DB::table('asignatura')->insertGetId([
            'id_area' => $area,
            'nombre_asignatura' => 'Ciencias',
            'intensidad_horaria' => 4,
        ]);

        $periodo = DB::table('periodo')->insertGetId([
            'nombre_periodo' => 'Primer período',
            'porcentaje_periodo' => 25,
            'anio_lectivo' => 2026,
            'fecha_inicio' => '2026-01-20',
            'fecha_cierre' => '2026-04-05',
        ]);

        $basico = DB::table('escala_valoracion')->insertGetId([
            'nombre_desempeno' => 'Basico',
            'nota_minima' => 3,
            'nota_maxima' => 3.9,
        ]);

        $bajo = DB::table('escala_valoracion')->insertGetId([
            'nombre_desempeno' => 'Bajo',
            'nota_minima' => 1,
            'nota_maxima' => 2.9,
        ]);

        $alto = DB::table('escala_valoracion')->insertGetId([
            'nombre_desempeno' => 'Alto',
            'nota_minima' => 4,
            'nota_maxima' => 4.9,
        ]);

        $indicadorMatematicas = DB::table('indicador_logro')->insertGetId([
            'id_asignatura' => $asignatura,
            'id_periodo' => $periodo,
            'id_escala' => $basico,
            'codigo_logro' => 'MAT-P1-01',
            'descripcion_logro' => 'Indicador de suma',
            'tipo_logro' => 'Cognitivo',
        ]);

        $indicadorCiencias = DB::table('indicador_logro')->insertGetId([
            'id_asignatura' => $otraAsignatura,
            'id_periodo' => $periodo,
            'id_escala' => $alto,
            'codigo_logro' => 'CIE-P1-01',
            'descripcion_logro' => 'Indicador de ciencias',
            'tipo_logro' => 'Cognitivo',
        ]);

        DB::table('calificacion')->insert([
            [
                'id_estudiante' => $estudiante,
                'id_indicador' => $indicadorMatematicas,
                'id_escala' => $basico,
                'nota' => '3.80',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id_estudiante' => $otroEstudiante,
                'id_indicador' => $indicadorMatematicas,
                'id_escala' => $bajo,
                'nota' => '1.50',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id_estudiante' => $estudiante,
                'id_indicador' => $indicadorCiencias,
                'id_escala' => $alto,
                'nota' => '4.80',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        return [
            'asignatura' => $asignatura,
        ];
    }

    private function createStudent(User $user, int $curso, int $acudiente, string $documento): int
    {
        return DB::table('estudiante')->insertGetId([
            'id_usuario' => $user->id_users,
            'id_curso' => $curso,
            'id_acudiente' => $acudiente,
            'tipo_documento' => 'TI',
            'documento_identidad' => $documento,
            'nombres_estudiante' => 'Estudiante',
            'apellidos_estudiante' => 'Prueba',
            'fecha_nacimiento' => '2015-01-01',
            'genero' => 'Femenino',
            'tipo_sangre' => 'O+',
        ]);
    }
}
