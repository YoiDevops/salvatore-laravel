<?php

namespace Tests\Unit\Evaluacion;

use App\Models\Academico\Area;
use App\Models\Academico\Asignatura;
use App\Models\Academico\Carga;
use App\Models\Estudiante\Estudiante;
use App\Models\Evaluacion\IndicadorLogro;
use App\Models\Evaluacion\Periodo;
use App\Models\User;
use App\Services\Evaluacion\EscalaService;
use App\Services\Evaluacion\NotaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotaServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_indicator_and_subject_average_activities_using_their_weights(): void
    {
        $context = $this->context(['Aprobado' => [0, 10]]);
        $carga = $this->carga($context['asignatura'], $context);
        $indicador = $this->indicador($context['asignatura'], $context['periodo']);
        $this->actividad($carga, $indicador, $context['periodo'], 60, 8.0, $context['estudiante']);
        $this->actividad($carga, $indicador, $context['periodo'], 40, 6.0, $context['estudiante']);
        $service = app(NotaService::class);
        $estudiante = Estudiante::findOrFail($context['estudiante']);
        $indicadorModel = IndicadorLogro::findOrFail($indicador);
        $periodo = Periodo::findOrFail($context['periodo']);

        $notaIndicador = $service->notaIndicador($estudiante, $indicadorModel);
        $notaAsignatura = $service->notaAsignaturaPeriodo(
            $estudiante,
            Carga::findOrFail($carga),
            $periodo,
        );

        $this->assertSame(7.2, $notaIndicador['nota']);
        $this->assertFalse($notaIndicador['incompleto']);
        $this->assertSame(7.2, $notaAsignatura['nota']);
        $this->assertFalse($notaAsignatura['incompleto']);
    }

    public function test_assignment_average_is_partial_when_some_activity_marks_are_missing(): void
    {
        $context = $this->context(['Aprobado' => [0, 10]]);
        $carga = $this->carga($context['asignatura'], $context);
        $indicador = $this->indicador($context['asignatura'], $context['periodo']);
        $this->actividad($carga, $indicador, $context['periodo'], 60, 8.0, $context['estudiante']);
        $this->actividad($carga, $indicador, $context['periodo'], 40);

        $resultado = app(NotaService::class)->notaAsignaturaPeriodo(
            Estudiante::findOrFail($context['estudiante']),
            Carga::findOrFail($carga),
            Periodo::findOrFail($context['periodo']),
        );

        $this->assertSame(8.0, $resultado['nota']);
        $this->assertTrue($resultado['incompleto']);
        $this->assertSame(40.0, $resultado['porcentaje_faltante']);
    }

    public function test_area_average_uses_eighty_ten_ten_weights_and_rounds_to_one_decimal(): void
    {
        $context = $this->context(['Aprobado' => [0, 10]]);
        foreach ([
            ['Lenguaje', 80, 8.3],
            ['Lectura', 10, 9.0],
            ['Escritura', 10, 8.5],
        ] as [$nombre, $peso, $nota]) {
            $asignatura = $this->asignatura($context['area'], $nombre, $peso);
            $carga = $this->carga($asignatura, $context);
            $indicador = $this->indicador($asignatura, $context['periodo']);
            $this->actividad($carga, $indicador, $context['periodo'], 100, $nota, $context['estudiante']);
        }

        $resultado = app(NotaService::class)->notaArea(
            Estudiante::findOrFail($context['estudiante']),
            Area::findOrFail($context['area']),
            Periodo::findOrFail($context['periodo']),
        );

        $this->assertSame(8.4, $resultado['nota']);
    }

    public function test_final_grade_excludes_zero_weight_periods_and_is_partial_if_a_weighted_period_is_ungraded(): void
    {
        $context = $this->context([
            'Superior' => [4.6, 5],
            'Alto' => [4.0, 4.5],
            'Basico' => [3.0, 3.9],
            'Bajo' => [1.0, 2.9],
        ]);
        DB::table('periodo')->where('id_periodo', $context['periodo'])->update(['porcentaje_periodo' => 0]);
        $asignatura = $this->asignatura($context['area'], 'Matemáticas', 100);
        $carga = $this->carga($asignatura, $context);
        $periodos = [];
        foreach ([30, 30, 30, 10, 0] as $index => $peso) {
            $periodos[] = DB::table('periodo')->insertGetId([
                'nombre_periodo' => 'Periodo final '.$index,
                'porcentaje_periodo' => $peso,
                'anio_lectivo' => 2026,
                'fecha_inicio' => '2026-01-01',
                'fecha_cierre' => '2026-12-31',
            ]);
        }

        foreach ([4.0, 5.0, null, 3.0, 1.0] as $index => $nota) {
            $indicador = $this->indicador($asignatura, $periodos[$index]);
            $this->actividad($carga, $indicador, $periodos[$index], 100, $nota, $context['estudiante']);
        }

        $resultado = app(NotaService::class)->definitivaAsignatura(
            Estudiante::findOrFail($context['estudiante']),
            Asignatura::findOrFail($asignatura),
            2026,
        );

        $this->assertSame(4.3, $resultado['nota']);
        $this->assertTrue($resultado['incompleto']);
        $this->assertSame(1, $resultado['faltantes']);
    }

    public function test_scale_classification_includes_range_edges_and_rounds_half_up_before_matching(): void
    {
        $this->context([
            'Bajo' => [1.0, 2.9],
            'Basico' => [3.0, 3.9],
            'Alto' => [4.0, 4.5],
            'Superior' => [4.6, 5.0],
        ]);
        $service = new EscalaService();

        foreach ([
            [1.0, 'Bajo'],
            [2.9, 'Bajo'],
            [2.95, 'Basico'],
            [3.0, 'Basico'],
            [3.9, 'Basico'],
            [4.0, 'Alto'],
            [4.5, 'Alto'],
            [4.55, 'Superior'],
            [4.6, 'Superior'],
            [5.0, 'Superior'],
        ] as [$nota, $desempeno]) {
            $this->assertSame($desempeno, $service->clasificar((float) $nota)->nombre_desempeno);
        }
    }

    private function context(array $rangos): array
    {
        DB::table('institucion')->insert([
            'nit' => '900000001',
            'nombre_institucion' => 'Institución de prueba',
            'direccion_principal' => 'Calle de prueba',
        ]);
        $sede = DB::table('sede')->insertGetId([
            'nit' => '900000001',
            'nombre_sede' => 'Sede de prueba',
        ]);
        $grado = DB::table('grado')->insertGetId(['nombre_grado' => 'Primero']);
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
        $usuario = User::factory()->create(['role' => 'Estudiante', 'nom_rol' => 'Estudiante']);
        $estudiante = DB::table('estudiante')->insertGetId([
            'id_usuario' => $usuario->id_users,
            'id_curso' => $curso,
            'id_acudiente' => $acudiente,
            'tipo_documento' => 'TI',
            'documento_identidad' => '10000001',
            'nombres_estudiante' => 'Estudiante',
            'apellidos_estudiante' => 'Prueba',
            'fecha_nacimiento' => '2015-01-01',
            'genero' => 'Femenino',
            'tipo_sangre' => 'O+',
            'estado_estudiante' => 'Activo',
        ]);
        $area = DB::table('area')->insertGetId(['nombre_area' => 'Ciencias']);
        $asignatura = $this->asignatura($area, 'Asignatura de prueba', 100);
        $periodo = DB::table('periodo')->insertGetId([
            'nombre_periodo' => 'Primer periodo',
            'porcentaje_periodo' => 100,
            'anio_lectivo' => 2026,
            'fecha_inicio' => '2026-01-01',
            'fecha_cierre' => '2026-12-31',
        ]);
        $escalaIds = [];
        foreach ($rangos as $nombre => [$minima, $maxima]) {
            $escalaIds[$nombre] = DB::table('escala_valoracion')->insertGetId([
                'nombre_desempeno' => $nombre,
                'nota_minima' => $minima,
                'nota_maxima' => $maxima,
            ]);
        }
        $profesorUsuario = User::factory()->create(['role' => 'Profesor', 'nom_rol' => 'Profesor']);
        $profesor = DB::table('profesor')->insertGetId([
            'id_usuario' => $profesorUsuario->id_users,
            'tipo_documento' => 'CC',
            'documento_profesor' => '900'.$profesorUsuario->id_users,
            'nombres_profesor' => 'Profesor',
            'apellidos_profesor' => 'Prueba',
            'estado_profesor' => 'Activo',
        ]);

        return compact('curso', 'estudiante', 'area', 'asignatura', 'periodo', 'escalaIds', 'profesor')
            + ['escalas' => $escalaIds];
    }

    private function asignatura(int $areaId, string $nombre, float $porcentaje): int
    {
        return (int) DB::table('asignatura')->insertGetId([
            'id_area' => $areaId,
            'nombre_asignatura' => $nombre,
            'intensidad_horaria' => 4,
            'porcentaje_area' => $porcentaje,
        ]);
    }

    private function carga(int $asignaturaId, array $context): int
    {
        return (int) DB::table('carga_academica')->insertGetId([
            'id_curso' => $context['curso'],
            'id_asignatura' => $asignaturaId,
            'id_profesor' => $context['profesor'],
        ]);
    }

    private function indicador(int $asignaturaId, int $periodoId): int
    {
        return (int) DB::table('indicador_logro')->insertGetId([
            'id_asignatura' => $asignaturaId,
            'id_periodo' => $periodoId,
            'id_escala' => DB::table('escala_valoracion')->value('id_escala'),
            'codigo_logro' => 'LOG-'.uniqid(),
            'descripcion_logro' => 'Indicador de prueba',
            'tipo_logro' => 'Cognitivo',
        ]);
    }

    private function actividad(
        int $cargaId,
        int $indicadorId,
        int $periodoId,
        float $porcentaje,
        ?float $nota = null,
        ?int $estudianteId = null,
    ): int {
        $actividadId = (int) DB::table('actividad')->insertGetId([
            'id_carga' => $cargaId,
            'id_periodo' => $periodoId,
            'id_indicador' => $indicadorId,
            'nombre' => 'Actividad de prueba',
            'porcentaje' => $porcentaje,
        ]);

        if ($nota !== null && $estudianteId !== null) {
            DB::table('nota_actividad')->insert([
                'id_actividad' => $actividadId,
                'id_estudiante' => $estudianteId,
                'nota' => $nota,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $actividadId;
    }
}
