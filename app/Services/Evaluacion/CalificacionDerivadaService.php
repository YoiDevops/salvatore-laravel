<?php

namespace App\Services\Evaluacion;

use App\Models\Estudiante\Estudiante;
use App\Models\Evaluacion\Calificacion;
use App\Models\Evaluacion\IndicadorLogro;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CalificacionDerivadaService
{
    public function __construct(private readonly NotaService $notaService) {}

    /**
     * Recalcula solo filas derivadas y conserva las calificaciones históricas manuales.
     *
     * @param  Collection<int, int|string>  $indicadorIds
     */
    public function recalcularCurso(int $cursoId, Collection $indicadorIds): void
    {
        $indicadorIds = $indicadorIds->unique()->values();
        if ($indicadorIds->isEmpty()) {
            return;
        }

        $estudiantes = Estudiante::query()
            ->where('id_curso', $cursoId)
            ->where('estado_estudiante', 'Activo')
            ->get();

        if ($estudiantes->isEmpty()) {
            return;
        }

        $indicadores = IndicadorLogro::query()
            ->whereIn('id_indicador', $indicadorIds)
            ->with(['actividades' => function ($query) use ($cursoId, $estudiantes): void {
                $query->whereHas('carga', fn ($loads) => $loads->where('id_curso', $cursoId))
                    ->with(['notas' => fn ($grades) => $grades->whereIn('id_estudiante', $estudiantes->pluck('id_estudiante'))]);
            }])
            ->get();

        DB::transaction(function () use ($estudiantes, $indicadores): void {
            $estudianteIds = $estudiantes->pluck('id_estudiante');
            $indicadorIds = $indicadores->pluck('id_indicador');
            $calificaciones = Calificacion::query()
                ->whereIn('id_estudiante', $estudianteIds)
                ->whereIn('id_indicador', $indicadorIds)
                ->get()
                ->keyBy(fn (Calificacion $calificacion): string =>
                    $calificacion->id_estudiante.':'.$calificacion->id_indicador
                );
            $filas = [];
            $paresCalificados = [];

            foreach ($indicadores as $indicador) {
                foreach ($estudiantes as $estudiante) {
                    $clave = $estudiante->id_estudiante.':'.$indicador->id_indicador;
                    $calificacion = $calificaciones->get($clave);
                    $resultado = $this->notaService->notaIndicador(
                        $estudiante,
                        $indicador,
                        $indicador->actividades,
                    );

                    if ($resultado['nota'] === null || $resultado['escala'] === null) {
                        continue;
                    }

                    $paresCalificados[] = $clave;
                    $filas[] = [
                        'id_estudiante' => $estudiante->id_estudiante,
                        'id_indicador' => $indicador->id_indicador,
                        'id_escala' => $resultado['escala']->id_escala,
                        'nota' => $resultado['nota'],
                        'es_derivada' => true,
                        'created_at' => $calificacion?->created_at ?? now(),
                        'updated_at' => now(),
                    ];
                }
            }

            $idsParaEliminar = $calificaciones
                ->filter(fn (Calificacion $calificacion): bool =>
                    $calificacion->es_derivada
                    && ! in_array(
                        $calificacion->id_estudiante.':'.$calificacion->id_indicador,
                        $paresCalificados,
                        true,
                    )
                )
                ->pluck('id_calificacion');
            if ($idsParaEliminar->isNotEmpty()) {
                Calificacion::query()->whereIn('id_calificacion', $idsParaEliminar)->delete();
            }

            if ($filas !== []) {
                Calificacion::query()->upsert(
                    $filas,
                    ['id_estudiante', 'id_indicador'],
                    ['id_escala', 'nota', 'es_derivada', 'updated_at'],
                );
            }
        });
    }
}
