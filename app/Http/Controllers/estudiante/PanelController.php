<?php

namespace App\Http\Controllers\estudiante;

use App\Http\Controllers\Controller;
use App\Models\Academico\Asignatura;
use App\Models\Academico\Area;
use App\Models\Academico\Carga;
use App\Models\Estudiante\Estudiante;
use App\Models\Evaluacion\IndicadorLogro;
use App\Models\Evaluacion\Periodo;
use App\Services\Evaluacion\NotaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PanelController extends Controller
{
    public function dashboard(Request $request)
    {
        $estudiante = Estudiante::with(['curso.grado', 'curso.sede'])
            ->where('id_usuario', $request->user()->id_users)
            ->first();

        $asignaturas = $estudiante
            ? Asignatura::with('area')
                ->whereHas('cargas', fn ($query) => $query->where('id_curso', $estudiante->id_curso))
                ->orderBy('nombre_asignatura')
                ->get()
            : collect();

        return view('estudiante.dashboard', compact('estudiante', 'asignaturas'));
    }

    public function asignaturaShow(Request $request, Asignatura $asignatura): View
    {
        $estudiante = Estudiante::query()
            ->where('id_usuario', $request->user()->id_users)
            ->first();

        $calificacionesPorPeriodo = collect();

        if ($estudiante) {
            $calificacionesPorPeriodo = $estudiante->calificaciones()
                ->with(['indicador.periodo', 'escalaValoracion'])
                ->whereHas('indicador', fn ($query) => $query->where('id_asignatura', $asignatura->id_asignatura))
                ->orderBy('id_indicador')
                ->get()
                ->groupBy(fn ($calificacion) => $calificacion->indicador?->periodo?->id_periodo ?? 0)
                ->sortBy(fn ($calificaciones) => $calificaciones->first()?->indicador?->periodo?->id_periodo ?? 0);
        }

        return view('estudiante.asignatura-notas', [
            'asignatura' => $asignatura->load('area'),
            'estudiante' => $estudiante,
            'calificacionesPorPeriodo' => $calificacionesPorPeriodo,
        ]);
    }

    public function boletin(Request $request, NotaService $notaService, ?int $estudianteId = null): View
    {
        $estudiante = Estudiante::with('curso')
            ->where('id_usuario', $request->user()->id_users)
            ->first();

        abort_unless($estudiante, 403, 'No hay una ficha de estudiante asociada a esta cuenta.');
        abort_if($estudianteId !== null && (int) $estudiante->id_estudiante !== $estudianteId, 403);

        $anioLectivo = (int) $estudiante->curso?->ano_lectivo;
        $periodos = Periodo::query()
            ->where('anio_lectivo', $anioLectivo)
            ->orderBy('fecha_inicio')
            ->get();

        $seleccion = (string) $request->query('periodo', '');
        $esFinal = $seleccion === 'final';
        $periodoActual = $esFinal
            ? null
            : $periodos->firstWhere('id_periodo', (int) $seleccion);

        if (! $esFinal && ! $periodoActual) {
            $hoy = Carbon::today()->toDateString();
            $periodoActual = $periodos->first(fn (Periodo $periodo): bool =>
                $periodo->fecha_inicio <= $hoy && $periodo->fecha_cierre >= $hoy
            ) ?? $periodos->last();
        }

        $periodoIdsIndicadores = $esFinal
            ? $periodos->where('porcentaje_periodo', '>', 0)->pluck('id_periodo')
            : collect([$periodoActual?->id_periodo])->filter()->values();

        $cargas = Carga::query()
            ->where('id_curso', $estudiante->id_curso)
            ->with(['asignatura.area', 'profesor'])
            ->get();
        $asignaturas = $cargas->pluck('asignatura')
            ->filter()
            ->unique('id_asignatura')
            ->sortBy('nombre_asignatura')
            ->values();
        $cargasPorAsignatura = $cargas->groupBy('id_asignatura');

        $indicadoresPorAsignatura = $asignaturas->isNotEmpty() && $periodoIdsIndicadores->isNotEmpty()
            ? IndicadorLogro::query()
                ->whereIn('id_asignatura', $asignaturas->pluck('id_asignatura'))
                ->whereIn('id_periodo', $periodoIdsIndicadores)
                ->with([
                    'periodo',
                    'calificaciones' => fn ($query) => $query->where('id_estudiante', $estudiante->id_estudiante),
                    'actividades' => fn ($query) => $query
                        ->with([
                            'carga.profesor',
                            'notas' => fn ($notas) => $notas->where('id_estudiante', $estudiante->id_estudiante),
                        ])
                        ->orderBy('id_actividad'),
                ])
                ->orderBy('id_periodo')
                ->orderBy('id_indicador')
                ->get()
                ->groupBy('id_asignatura')
            : collect();

        foreach ($asignaturas as $asignatura) {
            $asignatura->setRelation(
                'indicadoresLogro',
                $indicadoresPorAsignatura->get($asignatura->id_asignatura, collect()),
            );
        }

        $notasAsignaturas = $esFinal
            ? $notaService->definitivasAsignaturas($asignaturas, $estudiante, $anioLectivo)
            : $asignaturas->mapWithKeys(fn (Asignatura $asignatura): array => [
                $asignatura->id_asignatura => $periodoActual
                    ? $notaService->notaAsignaturaPeriodo($estudiante, $asignatura, $periodoActual)
                    : [
                        'nota' => null,
                        'desempeno' => null,
                        'escala' => null,
                        'incompleto' => true,
                        'faltantes' => 0,
                    ],
            ]);

        $areas = $asignaturas->pluck('area')->filter()->unique('id_area')->values();
        $notasAreas = $esFinal
            ? $notaService->definitivasAreas($areas, $estudiante, $anioLectivo)
            : ($periodoActual
                ? $notaService->notasArea($areas, $estudiante, $periodoActual)
                : collect());

        return view('estudiante.boletin', [
            'estudiante' => $estudiante,
            'periodos' => $periodos,
            'periodoActual' => $periodoActual,
            'esFinal' => $esFinal,
            'asignaturas' => $asignaturas,
            'cargasPorAsignatura' => $cargasPorAsignatura,
            'notasAsignaturas' => $notasAsignaturas,
            'notasAreas' => $notasAreas,
        ]);
    }
}
