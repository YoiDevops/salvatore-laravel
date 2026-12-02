<?php

namespace App\Http\Controllers\profesor;

use App\Http\Controllers\Controller;
use App\Models\Academico\Asignatura;
use App\Models\Academico\Curso;
use App\Models\Auditoria;
use App\Models\Estudiante\Estudiante;
use App\Models\Evaluacion\Calificacion;
use App\Models\Evaluacion\EscalaValoracion;
use App\Models\Evaluacion\IndicadorLogro;
use App\Models\Profesor\Profesor;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CalificacionController extends Controller
{
    public function create(Curso $curso, Estudiante $estudiante): View
    {
        $profesor = $this->ensureStudentBelongsToCourse($curso, $estudiante);

        $asignaturas = Asignatura::query()
            ->with(['indicadoresLogro' => function ($query) {
                $query->with('periodo')
                    ->orderBy('id_periodo')
                    ->orderBy('id_indicador');
            }])
            ->whereHas('cargas', fn ($query) => $query->where('id_profesor', $profesor->id_profesor)->where('id_curso', $curso->id_curso))
            ->orderBy('nombre_asignatura')
            ->get();

        $calificaciones = Calificacion::query()
            ->with(['indicador.asignatura', 'indicador.periodo', 'escalaValoracion'])
            ->where('id_estudiante', $estudiante->id_estudiante)
            ->orderByDesc('updated_at')
            ->get();

        return view('profesor.calificaciones.create', [
            'curso' => $curso,
            'estudiante' => $estudiante,
            'asignaturas' => $asignaturas,
            'calificaciones' => $calificaciones,
            'calificacionesPorIndicador' => $calificaciones->keyBy('id_indicador'),
            'indicadorSeleccionado' => (int) request()->query('indicador'),
            'notaMinima' => config('academico.nota_minima'),
            'notaMaxima' => config('academico.nota_maxima'),
        ]);
    }

    public function store(Request $request, Curso $curso, Estudiante $estudiante): RedirectResponse
    {
        $profesor = $this->ensureStudentBelongsToCourse($curso, $estudiante);

        $notaMinima = config('academico.nota_minima');
        $notaMaxima = config('academico.nota_maxima');

        if ($notaMinima === null || $notaMaxima === null) {
            throw ValidationException::withMessages([
                'nota' => 'No hay una escala de valoración configurada para registrar notas.',
            ]);
        }

        $validated = $request->validate([
            'id_indicador' => ['required', 'integer', 'exists:indicador_logro,id_indicador'],
            'nota' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:'.$notaMinima,
                'max:'.$notaMaxima,
            ],
        ], [], [
            'id_indicador' => 'indicador de logro',
            'nota' => 'nota',
        ]);

        $indicador = IndicadorLogro::query()
            ->whereHas('asignatura.cargas', fn ($query) => $query->where('id_profesor', $profesor->id_profesor)->where('id_curso', $curso->id_curso))
            ->whereHas('periodo')
            ->whereKey($validated['id_indicador'])
            ->firstOrFail();

        $nota = (float) $validated['nota'];
        $escala = EscalaValoracion::query()
            ->where('nota_minima', '<=', $nota)
            ->where('nota_maxima', '>=', $nota)
            ->orderByDesc('nota_minima')
            ->orderBy('id_escala')
            ->first();

        if ($escala === null) {
            throw ValidationException::withMessages([
                'nota' => 'La nota no corresponde a ningún nivel de la escala de valoración.',
            ]);
        }

        if ($estudiante->estado_estudiante !== 'Activo') {
            throw ValidationException::withMessages(['id_estudiante' => 'No se puede calificar a un estudiante retirado, suspendido o graduado.']);
        }

        if (! Auth::user()?->effective_role || strtolower(Auth::user()->effective_role) !== 'administrador') {
            $periodo = $indicador->periodo;
            if (! $periodo || ! Carbon::today()->betweenIncluded($periodo->fecha_inicio, $periodo->fecha_cierre)) {
                throw ValidationException::withMessages(['nota' => 'El período no está abierto para registrar calificaciones.']);
            }
        }

        DB::transaction(function () use ($estudiante, $indicador, $escala, $nota, $profesor): void {
            $calificacion = Calificacion::query()->firstOrNew(
                [
                    'id_estudiante' => $estudiante->id_estudiante,
                    'id_indicador' => $indicador->id_indicador,
                ],
            );
            $anterior = $calificacion->exists ? (float) $calificacion->nota : null;
            $calificacion->fill(['id_escala' => $escala->id_escala, 'nota' => $nota, 'id_profesor' => $profesor->id_profesor]);
            $calificacion->save();
            Auditoria::registrar($anterior === null ? 'crear' : 'actualizar', 'calificacion', $calificacion->id_calificacion, ['nota' => $nota, 'id_indicador' => $indicador->id_indicador]);
            if ($anterior === null || $anterior !== $nota) {
                DB::table('calificacion_historial')->insert([
                    'id_calificacion' => $calificacion->id_calificacion,
                    'nota_anterior' => $anterior,
                    'nota_nueva' => $nota,
                    'id_usuario' => Auth::id(),
                    'fecha' => now(),
                ]);
            }
        });

        return to_route('profesor.cursos.estudiantes.calificaciones.create', [
            'curso' => $curso->id_curso,
            'estudiante' => $estudiante->id_estudiante,
            'indicador' => $indicador->id_indicador,
        ])->with('success', 'La nota se guardó correctamente.');
    }

    private function ensureStudentBelongsToCourse(Curso $curso, Estudiante $estudiante): Profesor
    {
        abort_unless((int) $estudiante->id_curso === (int) $curso->id_curso, 404);
        $profesor = request()->user()?->profesor;
        abort_unless($profesor instanceof Profesor, 403);
        abort_unless($curso->cargas()->where('id_profesor', $profesor->id_profesor)->exists(), 403);

        return $profesor;
    }
}
