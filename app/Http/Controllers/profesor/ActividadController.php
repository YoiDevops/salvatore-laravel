<?php

namespace App\Http\Controllers\profesor;

use App\Concerns\ResuelveProfesorAutenticado;
use App\Http\Controllers\Controller;
use App\Models\Academico\Carga;
use App\Models\Academico\Curso;
use App\Models\Estudiante\Estudiante;
use App\Models\Evaluacion\Actividad;
use App\Models\Evaluacion\IndicadorLogro;
use App\Models\Evaluacion\NotaActividad;
use App\Models\Evaluacion\Periodo;
use App\Models\Profesor\Profesor;
use App\Services\Evaluacion\CalificacionDerivadaService;
use App\Services\Evaluacion\EscalaService;
use App\Services\Evaluacion\NotaService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class ActividadController extends Controller
{
    use ResuelveProfesorAutenticado;

    public function index(Curso $curso, Request $request): View
    {
        $profesor = $this->profesorAutenticado();
        $cargas = $profesor->cargas()
            ->where('id_curso', $curso->id_curso)
            ->with('asignatura')
            ->get();
        abort_if($cargas->isEmpty(), 404);

        $periodos = $this->periodosVigentes($curso);
        $periodo = $periodos->firstWhere('id_periodo', $request->integer('periodo'))
            ?? $periodos->first();
        $carga = $cargas->firstWhere('id_carga', $request->integer('carga'))
            ?? $cargas->first();
        $indicadores = $periodo && $carga
            ? $this->indicadoresDeCarga($carga, $periodo)
            : collect();

        $actividades = $periodo && $carga
            ? Actividad::query()
                ->where('id_carga', $carga->id_carga)
                ->where('id_periodo', $periodo->id_periodo)
                ->with('indicador')
                ->withCount('notas')
                ->orderBy('fecha')
                ->orderBy('id_actividad')
                ->get()
            : collect();
        $porcentajeAsignado = (float) $actividades->sum(fn (Actividad $actividad): float => (float) $actividad->porcentaje);
        $porcentajePendiente = max(0, 100 - $porcentajeAsignado);

        return view('profesor.actividades.index', compact(
            'curso',
            'cargas',
            'carga',
            'periodos',
            'periodo',
            'indicadores',
            'actividades',
            'porcentajeAsignado',
            'porcentajePendiente',
        ));
    }

    public function create(Curso $curso, Carga $carga, Request $request): View
    {
        $this->assertCargaPropia($curso, $carga);
        $periodo = $this->periodoVigenteSeleccionado($curso, $request->input('periodo'));
        $indicadores = $this->indicadoresDeCarga($carga, $periodo);

        return view('profesor.actividades.form', [
            'curso' => $curso,
            'carga' => $carga->load('asignatura'),
            'periodo' => $periodo,
            'indicadores' => $indicadores,
            'actividad' => null,
        ]);
    }

    public function store(
        Request $request,
        Curso $curso,
        Carga $carga,
        CalificacionDerivadaService $derivadaService,
    ): RedirectResponse {
        $this->assertCargaPropia($curso, $carga);
        $validated = $this->validatedActividad($request, $curso, $carga);

        DB::transaction(function () use ($validated, $carga, $curso, $derivadaService): void {
            $this->verificarPorcentaje($carga, $validated['id_periodo'], (float) $validated['porcentaje']);
            Actividad::query()->create($validated + ['id_carga' => $carga->id_carga]);
            $derivadaService->recalcularCurso($curso->id_curso, collect([$validated['id_indicador']]));
        });

        return $this->volverAActividades($curso, $carga, (int) $validated['id_periodo'])
            ->with('success', 'La actividad se creó correctamente.');
    }

    public function edit(Curso $curso, Carga $carga, Actividad $actividad): View
    {
        $this->assertCargaPropia($curso, $carga);
        abort_unless((int) $actividad->id_carga === (int) $carga->id_carga, 404);
        $periodo = $this->periodoVigenteSeleccionado($curso, $actividad->id_periodo);

        return view('profesor.actividades.form', [
            'curso' => $curso,
            'carga' => $carga->load('asignatura'),
            'periodo' => $periodo,
            'indicadores' => $this->indicadoresDeCarga($carga, $periodo),
            'actividad' => $actividad,
        ]);
    }

    public function update(
        Request $request,
        Curso $curso,
        Carga $carga,
        Actividad $actividad,
        CalificacionDerivadaService $derivadaService,
    ): RedirectResponse {
        $this->assertCargaPropia($curso, $carga);
        abort_unless((int) $actividad->id_carga === (int) $carga->id_carga, 404);
        $periodoOriginal = $this->periodoVigenteSeleccionado($curso, $actividad->id_periodo);
        $validated = $this->validatedActividad($request, $curso, $carga);
        if ((int) $validated['id_periodo'] !== (int) $periodoOriginal->id_periodo) {
            throw ValidationException::withMessages([
                'periodo' => 'No puedes trasladar una actividad a otro periodo.',
            ]);
        }
        $indicadorAnterior = (int) $actividad->id_indicador;

        DB::transaction(function () use ($validated, $carga, $curso, $actividad, $indicadorAnterior, $derivadaService): void {
            $this->verificarPorcentaje(
                $carga,
                $validated['id_periodo'],
                (float) $validated['porcentaje'],
                $actividad->id_actividad,
            );
            $actividad->update($validated);
            $derivadaService->recalcularCurso(
                $curso->id_curso,
                collect([$indicadorAnterior, $validated['id_indicador']]),
            );
        });

        return $this->volverAActividades($curso, $carga, (int) $validated['id_periodo'])
            ->with('success', 'La actividad se actualizó correctamente.');
    }

    public function destroy(
        Request $request,
        Curso $curso,
        Carga $carga,
        Actividad $actividad,
        CalificacionDerivadaService $derivadaService,
    ): RedirectResponse {
        $this->assertCargaPropia($curso, $carga);
        abort_unless((int) $actividad->id_carga === (int) $carga->id_carga, 404);
        $this->periodoVigenteSeleccionado($curso, $actividad->id_periodo);
        $request->validate(['confirmar' => ['required', 'accepted']]);
        $indicadorId = (int) $actividad->id_indicador;
        $periodoId = (int) $actividad->id_periodo;

        DB::transaction(function () use ($actividad, $curso, $carga, $indicadorId, $derivadaService): void {
            $actividad->delete();
            $derivadaService->recalcularCurso($curso->id_curso, collect([$indicadorId]));
        });

        return $this->volverAActividades($curso, $carga, $periodoId)
            ->with('success', 'La actividad se eliminó correctamente.');
    }

    public function planilla(
        Curso $curso,
        Carga $carga,
        Request $request,
        NotaService $notaService,
        EscalaService $escalaService,
    ): View {
        $this->assertCargaPropia($curso, $carga);
        $periodo = $this->periodoVigenteSeleccionado($curso, $request->input('periodo'));
        $estudiantes = $this->estudiantesActivos($curso);
        $actividades = Actividad::query()
            ->where('id_carga', $carga->id_carga)
            ->where('id_periodo', $periodo->id_periodo)
            ->with([
                'indicador',
                'notas' => fn ($query) => $query->whereIn('id_estudiante', $estudiantes->pluck('id_estudiante')),
            ])
            ->orderBy('fecha')
            ->orderBy('id_actividad')
            ->get();

        $resumen = [];
        foreach ($estudiantes as $estudiante) {
            $resumen[$estudiante->id_estudiante] = [
                'asignatura' => $notaService->notaAsignaturaPeriodo($estudiante, $carga, $periodo, $actividades),
                'indicadores' => $actividades->groupBy('id_indicador')->mapWithKeys(
                    fn (Collection $actividadesIndicador, $indicadorId): array => [
                        $indicadorId => $notaService->notaIndicador(
                            $estudiante,
                            $actividadesIndicador->first()->indicador,
                            $actividadesIndicador,
                        ),
                    ],
                ),
            ];
        }

        $limites = $escalaService->limites();

        return view('profesor.actividades.planilla', [
            'curso' => $curso,
            'carga' => $carga->load('asignatura'),
            'periodo' => $periodo,
            'estudiantes' => $estudiantes,
            'actividades' => $actividades,
            'resumen' => $resumen,
            'porcentajeAsignado' => (float) $actividades->sum(fn (Actividad $actividad): float => (float) $actividad->porcentaje),
            'notaMinima' => $limites['minima'],
            'notaMaxima' => $limites['maxima'],
        ]);
    }

    public function guardarPlanilla(
        Request $request,
        Curso $curso,
        Carga $carga,
        CalificacionDerivadaService $derivadaService,
        EscalaService $escalaService,
    ): RedirectResponse {
        $this->assertCargaPropia($curso, $carga);
        $periodo = $this->periodoVigenteSeleccionado($curso, $request->input('periodo'));
        $limites = $escalaService->limites();

        if ($limites['minima'] === null || $limites['maxima'] === null) {
            throw ValidationException::withMessages(['notas' => 'No hay una escala de valoración configurada.']);
        }

        $validated = $request->validate([
            'periodo' => ['required', 'integer'],
            'notas' => ['nullable', 'array'],
            'notas.*' => ['array'],
            'notas.*.*' => [
                'nullable',
                'numeric',
                'decimal:0,2',
                'min:'.$limites['minima'],
                'max:'.$limites['maxima'],
            ],
        ]);
        $notas = $validated['notas'] ?? [];
        $actividadIds = collect(array_keys($notas))->map(fn ($id): int => (int) $id)->unique()->values();
        $actividades = Actividad::query()
            ->where('id_carga', $carga->id_carga)
            ->where('id_periodo', $periodo->id_periodo)
            ->whereIn('id_actividad', $actividadIds)
            ->get()
            ->keyBy('id_actividad');

        abort_unless($actividades->count() === $actividadIds->count(), 403, 'La planilla contiene actividades que no pertenecen a tu carga.');

        $estudianteIds = collect($notas)
            ->flatMap(fn (array $porEstudiante): array => collect($porEstudiante)
                ->filter(fn ($nota): bool => $nota !== null && $nota !== '')
                ->keys()
                ->all())
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values();
        $estudiantesValidos = Estudiante::query()
            ->where('id_curso', $curso->id_curso)
            ->where('estado_estudiante', 'Activo')
            ->whereIn('id_estudiante', $estudianteIds)
            ->pluck('id_estudiante')
            ->map(fn ($id): int => (int) $id);

        abort_unless($estudiantesValidos->count() === $estudianteIds->count(), 403, 'La planilla incluye estudiantes que no están activos en este curso.');

        $indicadorIds = $actividades->pluck('id_indicador')->unique()->values();
        DB::transaction(function () use ($notas, $actividades, $escalaService, $curso, $indicadorIds, $derivadaService): void {
            foreach ($notas as $actividadId => $porEstudiante) {
                $actividad = $actividades->get((int) $actividadId);
                foreach ($porEstudiante as $estudianteId => $nota) {
                    if ($nota === null || $nota === '') {
                        continue;
                    }

                    try {
                        $escalaService->clasificar((float) $nota);
                    } catch (InvalidArgumentException) {
                        throw ValidationException::withMessages([
                            "notas.{$actividadId}.{$estudianteId}" => 'La nota no pertenece a ningún rango de la escala configurada.',
                        ]);
                    }

                    NotaActividad::query()->updateOrCreate(
                        [
                            'id_actividad' => $actividad->id_actividad,
                            'id_estudiante' => (int) $estudianteId,
                        ],
                        ['nota' => $nota],
                    );
                }
            }

            $derivadaService->recalcularCurso($curso->id_curso, $indicadorIds);
        });

        return to_route('profesor.cursos.cargas.planilla', [
            'curso' => $curso->id_curso,
            'carga' => $carga->id_carga,
            'periodo' => $periodo->id_periodo,
        ])->with('success', 'La planilla de notas se guardó correctamente.');
    }

    private function assertCargaPropia(Curso $curso, Carga $carga): void
    {
        $profesor = $this->profesorAutenticado();
        abort_unless(
            (int) $carga->id_curso === (int) $curso->id_curso
            && (int) $carga->id_profesor === (int) $profesor->id_profesor,
            403,
            'No tienes permiso para gestionar esta carga académica.',
        );
    }

    private function periodosVigentes(Curso $curso): Collection
    {
        $hoy = Carbon::today()->toDateString();

        return Periodo::query()
            ->where('anio_lectivo', (int) $curso->ano_lectivo)
            ->whereDate('fecha_inicio', '<=', $hoy)
            ->whereDate('fecha_cierre', '>=', $hoy)
            ->orderBy('fecha_inicio')
            ->get();
    }

    private function periodoVigenteSeleccionado(Curso $curso, mixed $periodoId): Periodo
    {
        $periodos = $this->periodosVigentes($curso);
        $periodo = $periodos->firstWhere('id_periodo', (int) $periodoId)
            ?? ($periodoId === null ? $periodos->first() : null);

        if (! $periodo) {
            throw ValidationException::withMessages([
                'periodo' => 'Selecciona un periodo vigente para el año lectivo de este curso.',
            ]);
        }

        return $periodo;
    }

    private function indicadoresDeCarga(Carga $carga, Periodo $periodo): Collection
    {
        return IndicadorLogro::query()
            ->where('id_asignatura', $carga->id_asignatura)
            ->where('id_periodo', $periodo->id_periodo)
            ->orderBy('codigo_logro')
            ->orderBy('id_indicador')
            ->get();
    }

    private function validatedActividad(Request $request, Curso $curso, Carga $carga): array
    {
        $validated = $request->validate([
            'periodo' => ['required', 'integer', 'exists:periodo,id_periodo'],
            'nombre' => ['required', 'string', 'max:160'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
            'fecha' => ['nullable', 'date'],
            'porcentaje' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'lte:100'],
            'id_indicador' => ['required', 'integer', 'exists:indicador_logro,id_indicador'],
        ]);

        $periodo = $this->periodoVigenteSeleccionado($curso, $validated['periodo']);
        $indicadorPertenece = IndicadorLogro::query()
            ->where('id_indicador', $validated['id_indicador'])
            ->where('id_asignatura', $carga->id_asignatura)
            ->where('id_periodo', $periodo->id_periodo)
            ->exists();

        abort_unless($indicadorPertenece, 403, 'El indicador debe pertenecer a la asignatura de la carga y al periodo seleccionado.');

        return [
            'id_periodo' => $periodo->id_periodo,
            'id_indicador' => (int) $validated['id_indicador'],
            'nombre' => $validated['nombre'],
            'descripcion' => $validated['descripcion'] ?? null,
            'fecha' => $validated['fecha'] ?? null,
            'porcentaje' => $validated['porcentaje'],
        ];
    }

    private function verificarPorcentaje(Carga $carga, int $periodoId, float $nuevoPorcentaje, ?int $actividadActualId = null): void
    {
        Carga::query()->whereKey($carga->id_carga)->lockForUpdate()->firstOrFail();
        $query = Actividad::query()
            ->where('id_carga', $carga->id_carga)
            ->where('id_periodo', $periodoId);

        if ($actividadActualId !== null) {
            $query->where('id_actividad', '!=', $actividadActualId);
        }

        $total = (float) $query->sum('porcentaje');
        if ($total + $nuevoPorcentaje > 100.0001) {
            throw ValidationException::withMessages([
                'porcentaje' => 'El total de actividades de esta carga y periodo no puede superar el 100%.',
            ]);
        }
    }

    private function estudiantesActivos(Curso $curso): Collection
    {
        return Estudiante::query()
            ->where('id_curso', $curso->id_curso)
            ->where('estado_estudiante', 'Activo')
            ->orderBy('apellidos_estudiante')
            ->orderBy('nombres_estudiante')
            ->get();
    }

    private function volverAActividades(Curso $curso, Carga $carga, int $periodoId): RedirectResponse
    {
        return to_route('profesor.cursos.actividades.index', [
            'curso' => $curso->id_curso,
            'carga' => $carga->id_carga,
            'periodo' => $periodoId,
        ]);
    }
}
