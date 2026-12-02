<?php

namespace App\Services\Evaluacion;

use App\Models\Academico\Area;
use App\Models\Academico\Asignatura;
use App\Models\Academico\Carga;
use App\Models\Estudiante\Estudiante;
use App\Models\Evaluacion\Actividad;
use App\Models\Evaluacion\IndicadorLogro;
use App\Models\Evaluacion\Periodo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class NotaService
{
    public function __construct(private readonly EscalaService $escalaService) {}

    /**
     * @return array{nota: float|null, desempeno: string|null, escala: mixed, incompleto: bool, faltantes: int, porcentaje_faltante: float}
     */
    public function notaIndicador(
        Estudiante $estudiante,
        IndicadorLogro $indicador,
        ?Collection $actividades = null,
    ): array {
        if ($actividades === null) {
            $actividades = Actividad::query()
                ->where('id_indicador', $indicador->id_indicador)
                ->whereHas('carga', fn (Builder $query) => $query->where('id_curso', $estudiante->id_curso))
                ->with(['notas' => fn ($query) => $query->where('id_estudiante', $estudiante->id_estudiante)])
                ->get();
        }

        return $this->promedioActividades(
            $actividades->where('id_indicador', $indicador->id_indicador)->values(),
            $estudiante,
            false,
        );
    }

    /**
     * The assignment form averages distinct teacher loads if a course has co-teachers.
     *
     * @param  Carga|Asignatura  $cargaOAsignatura
     * @param  Collection<int, Actividad>|null  $actividades
     * @return array{nota: float|null, desempeno: string|null, escala: mixed, incompleto: bool, faltantes: int, porcentaje_faltante: float}
     */
    public function notaAsignaturaPeriodo(
        Estudiante $estudiante,
        Carga|Asignatura $cargaOAsignatura,
        Periodo $periodo,
        ?Collection $actividades = null,
    ): array {
        if ($cargaOAsignatura instanceof Carga) {
            if ((int) $cargaOAsignatura->id_curso !== (int) $estudiante->id_curso) {
                return $this->resultado(null, true, 0, 100);
            }

            if ($actividades === null && $cargaOAsignatura->relationLoaded('actividades')) {
                $actividades = $cargaOAsignatura->getRelation('actividades');
            }

            if ($actividades === null) {
                $actividades = $this->actividades([$cargaOAsignatura->id_carga], [$periodo->id_periodo], [$estudiante->id_estudiante]);
            }

            return $this->promedioActividades(
                $actividades->where('id_periodo', $periodo->id_periodo)->values(),
                $estudiante,
                true,
            );
        }

        $cargas = Carga::query()
            ->where('id_curso', $estudiante->id_curso)
            ->where('id_asignatura', $cargaOAsignatura->id_asignatura)
            ->get();

        if ($cargas->isEmpty()) {
            return $this->resultado(null, true, 0, 100);
        }

        if ($actividades === null) {
            $actividades = $this->actividades(
                $cargas->pluck('id_carga'),
                [$periodo->id_periodo],
                [$estudiante->id_estudiante],
            );
        }

        return $this->promedioCargas($cargas, $actividades, $estudiante, $periodo);
    }

    /**
     * @param  Collection<int, Asignatura>  $asignaturas
     * @return Collection<int, array{nota: float|null, desempeno: string|null, escala: mixed, incompleto: bool, faltantes: int, porcentaje_faltante: float}>
     */
    public function notasAsignaturasPeriodo(Collection $asignaturas, Estudiante $estudiante, Periodo $periodo): Collection
    {
        $cargas = Carga::query()
            ->where('id_curso', $estudiante->id_curso)
            ->whereIn('id_asignatura', $asignaturas->pluck('id_asignatura'))
            ->get();
        $actividades = $this->actividades(
            $cargas->pluck('id_carga'),
            [$periodo->id_periodo],
            [$estudiante->id_estudiante],
        );

        return $asignaturas->mapWithKeys(fn (Asignatura $asignatura): array => [
            $asignatura->id_asignatura => $this->promedioCargas(
                $cargas->where('id_asignatura', $asignatura->id_asignatura),
                $actividades,
                $estudiante,
                $periodo,
            ),
        ]);
    }

    /**
     * @return array{nota: float|null, desempeno: string|null, escala: mixed, incompleto: bool, faltantes: int, porcentaje_faltante: float}
     */
    public function notaArea(Estudiante $estudiante, Area $area, Periodo $periodo): array
    {
        return $this->notasArea(collect([$area]), $estudiante, $periodo)->get(
            $area->id_area,
            $this->resultado(null, true, 0, 100),
        );
    }

    /**
     * @param  Collection<int, Area>  $areas
     * @return Collection<int, array{nota: float|null, desempeno: string|null, escala: mixed, incompleto: bool, faltantes: int, porcentaje_faltante: float}>
     */
    public function notasArea(Collection $areas, Estudiante $estudiante, Periodo $periodo): Collection
    {
        $cargas = Carga::query()
            ->where('id_curso', $estudiante->id_curso)
            ->whereHas('asignatura', fn (Builder $query) => $query->whereIn('id_area', $areas->pluck('id_area')))
            ->with('asignatura')
            ->get();
        $actividades = $this->actividades(
            $cargas->pluck('id_carga'),
            [$periodo->id_periodo],
            [$estudiante->id_estudiante],
        );

        return $areas->mapWithKeys(function (Area $area) use ($cargas, $actividades, $estudiante, $periodo): array {
            $cargasArea = $cargas->filter(fn (Carga $carga): bool =>
                (int) $carga->asignatura?->id_area === (int) $area->id_area
            );
            $materias = $cargasArea->groupBy('id_asignatura')->map(function (Collection $materiaCargas) use ($actividades, $estudiante, $periodo): array {
                $resultado = $this->promedioCargas($materiaCargas, $actividades, $estudiante, $periodo);

                return [
                    'nota' => $resultado['nota'],
                    'peso' => $materiaCargas->first()->asignatura?->porcentaje_area,
                    'faltantes' => $resultado['faltantes'],
                    'porcentaje_faltante' => $resultado['porcentaje_faltante'],
                    'incompleto' => $resultado['incompleto'],
                ];
            });

            return [$area->id_area => $this->promedioPonderado($materias)];
        });
    }

    /**
     * @return array{nota: float|null, desempeno: string|null, escala: mixed, incompleto: bool, faltantes: int, porcentaje_faltante: float}
     */
    public function definitivaAsignatura(Estudiante $estudiante, Asignatura $asignatura, int|string $anioLectivo): array
    {
        return $this->definitivasAsignaturas(collect([$asignatura]), $estudiante, $anioLectivo)
            ->get($asignatura->id_asignatura, $this->resultado(null, true, 0, 100));
    }

    /**
     * @param  Collection<int, Asignatura>  $asignaturas
     * @return Collection<int, array{nota: float|null, desempeno: string|null, escala: mixed, incompleto: bool, faltantes: int, porcentaje_faltante: float}>
     */
    public function definitivasAsignaturas(Collection $asignaturas, Estudiante $estudiante, int|string $anioLectivo): Collection
    {
        $periodos = Periodo::query()
            ->where('anio_lectivo', $anioLectivo)
            ->where('porcentaje_periodo', '>', 0)
            ->orderBy('fecha_inicio')
            ->get();
        $cargas = Carga::query()
            ->where('id_curso', $estudiante->id_curso)
            ->whereIn('id_asignatura', $asignaturas->pluck('id_asignatura'))
            ->get();
        $actividades = $this->actividades($cargas->pluck('id_carga'), $periodos->pluck('id_periodo'), [$estudiante->id_estudiante]);

        return $asignaturas->mapWithKeys(function (Asignatura $asignatura) use ($cargas, $actividades, $estudiante, $periodos): array {
            $cargasMateria = $cargas->where('id_asignatura', $asignatura->id_asignatura);
            $resultadosPeriodo = $periodos->map(function (Periodo $periodo) use ($cargasMateria, $actividades, $estudiante): array {
                $resultado = $this->promedioCargas($cargasMateria, $actividades, $estudiante, $periodo);

                return [
                    'nota' => $resultado['nota'],
                    'peso' => $periodo->porcentaje_periodo,
                    'faltantes' => max(
                        $resultado['faltantes'],
                        $resultado['nota'] === null ? 1 : 0,
                    ),
                    'porcentaje_faltante' => $resultado['porcentaje_faltante'],
                    'incompleto' => $resultado['incompleto'] || $resultado['nota'] === null,
                ];
            });

            return [$asignatura->id_asignatura => $this->promedioPonderado($resultadosPeriodo)];
        });
    }

    /**
     * @return array{nota: float|null, desempeno: string|null, escala: mixed, incompleto: bool, faltantes: int, porcentaje_faltante: float}
     */
    public function definitivaArea(Estudiante $estudiante, Area $area, int|string $anioLectivo): array
    {
        return $this->definitivasAreas(collect([$area]), $estudiante, $anioLectivo)
            ->get($area->id_area, $this->resultado(null, true, 0, 100));
    }

    /**
     * @param  Collection<int, Area>  $areas
     * @return Collection<int, array{nota: float|null, desempeno: string|null, escala: mixed, incompleto: bool, faltantes: int, porcentaje_faltante: float}>
     */
    public function definitivasAreas(Collection $areas, Estudiante $estudiante, int|string $anioLectivo): Collection
    {
        $asignaturas = Asignatura::query()
            ->whereIn('id_area', $areas->pluck('id_area'))
            ->whereHas('cargas', fn (Builder $query) => $query->where('id_curso', $estudiante->id_curso))
            ->get();
        $definitivas = $this->definitivasAsignaturas($asignaturas, $estudiante, $anioLectivo);

        return $areas->mapWithKeys(function (Area $area) use ($asignaturas, $definitivas): array {
            $materias = $asignaturas->where('id_area', $area->id_area)->map(fn (Asignatura $asignatura): array => [
                'nota' => $definitivas->get($asignatura->id_asignatura)['nota'],
                'peso' => $asignatura->porcentaje_area,
                'faltantes' => $definitivas->get($asignatura->id_asignatura)['faltantes'],
                'porcentaje_faltante' => $definitivas->get($asignatura->id_asignatura)['porcentaje_faltante'],
                'incompleto' => $definitivas->get($asignatura->id_asignatura)['incompleto'],
            ]);

            return [$area->id_area => $this->promedioPonderado($materias)];
        });
    }

    /**
     * @param  iterable<int|string>|Collection<int, int|string>  $cargaIds
     * @param  iterable<int|string>|Collection<int, int|string>  $periodoIds
     * @param  iterable<int|string>|Collection<int, int|string>  $estudianteIds
     * @return Collection<int, Actividad>
     */
    private function actividades(iterable $cargaIds, iterable $periodoIds, iterable $estudianteIds): Collection
    {
        return Actividad::query()
            ->whereIn('id_carga', $cargaIds)
            ->whereIn('id_periodo', $periodoIds)
            ->with(['notas' => fn ($query) => $query->whereIn('id_estudiante', $estudianteIds)])
            ->get();
    }

    /**
     * @param  Collection<int, Carga>  $cargas
     * @param  Collection<int, Actividad>  $actividades
     * @return array{nota: float|null, desempeno: string|null, escala: mixed, incompleto: bool, faltantes: int, porcentaje_faltante: float}
     */
    private function promedioCargas(
        Collection $cargas,
        Collection $actividades,
        Estudiante $estudiante,
        Periodo $periodo,
    ): array {
        if ($cargas->isEmpty()) {
            return $this->resultado(null, true, 0, 100);
        }

        $resultados = $cargas->map(fn (Carga $carga): array => $this->promedioActividades(
            $actividades->where('id_carga', $carga->id_carga)
                ->where('id_periodo', $periodo->id_periodo)
                ->values(),
            $estudiante,
            true,
        ));

        if ($resultados->count() === 1) {
            return $resultados->first();
        }

        return $this->promedioPonderado($resultados->map(fn (array $resultado): array => [
            'nota' => $resultado['nota'],
            'peso' => 1,
            'faltantes' => $resultado['faltantes'],
            'porcentaje_faltante' => $resultado['porcentaje_faltante'],
            'incompleto' => $resultado['incompleto'],
        ]));
    }

    /**
     * @param  Collection<int, Actividad>  $actividades
     * @return array{nota: float|null, desempeno: string|null, escala: mixed, incompleto: bool, faltantes: int, porcentaje_faltante: float}
     */
    private function promedioActividades(Collection $actividades, Estudiante $estudiante, bool $requiereCienPorCiento): array
    {
        $calificadas = $actividades->map(function (Actividad $actividad) use ($estudiante): ?array {
            $nota = $actividad->relationLoaded('notas')
                ? $actividad->getRelation('notas')->firstWhere('id_estudiante', $estudiante->id_estudiante)
                : $actividad->notas()->where('id_estudiante', $estudiante->id_estudiante)->first();

            return $nota ? [
                'nota' => (float) $nota->nota,
                'peso' => (float) $actividad->porcentaje,
            ] : null;
        });
        $notas = $calificadas->filter()->values();
        $pesoCalificado = $notas->sum('peso');
        $pesoAsignado = $actividades->sum(fn (Actividad $actividad): float => (float) $actividad->porcentaje);
        $sinNota = $actividades->count() - $notas->count();
        $porcentajeFaltante = $requiereCienPorCiento
            ? max(0, 100 - $pesoCalificado)
            : $actividades->filter(fn (Actividad $actividad): bool =>
                ! $actividad->relationLoaded('notas')
                || ! $actividad->getRelation('notas')->contains('id_estudiante', $estudiante->id_estudiante)
            )->sum(fn (Actividad $actividad): float => (float) $actividad->porcentaje);
        $incompleto = $sinNota > 0 || ($requiereCienPorCiento && $pesoAsignado < 100);

        if ($notas->isEmpty() || $pesoCalificado <= 0) {
            return $this->resultado(null, true, $sinNota, $porcentajeFaltante ?: 100);
        }

        $nota = $notas->sum(fn (array $item): float => $item['nota'] * $item['peso']) / $pesoCalificado;

        return $this->resultado($nota, $incompleto, $sinNota, $porcentajeFaltante);
    }

    /**
     * @param  iterable<array{nota: float|null, peso: float|int|string|null, faltantes: int, porcentaje_faltante?: float, incompleto: bool}>  $filas
     * @return array{nota: float|null, desempeno: string|null, escala: mixed, incompleto: bool, faltantes: int, porcentaje_faltante: float}
     */
    private function promedioPonderado(iterable $filas): array
    {
        $filas = collect($filas)->values();
        $calificadas = $filas->whereNotNull('nota')->values();
        $faltantes = (int) $filas->sum('faltantes');
        $porcentajeFaltante = (float) $filas->max('porcentaje_faltante');
        $incompleto = $filas->contains(fn (array $fila): bool => $fila['incompleto'])
            || $calificadas->count() < $filas->count();

        if ($calificadas->isEmpty()) {
            return $this->resultado(null, true, $faltantes, $porcentajeFaltante ?: 100);
        }

        $pesos = $calificadas->map(fn (array $fila): float => (float) ($fila['peso'] ?? 0));
        if ($pesos->every(fn (float $peso): bool => $peso > 0)) {
            $denominador = $pesos->sum();
            $nota = $calificadas->values()
                ->map(fn (array $fila, int $index): float => (float) $fila['nota'] * $pesos->get($index))
                ->sum() / $denominador;
        } else {
            $nota = $calificadas->avg('nota');
        }

        return $this->resultado($nota, $incompleto, $faltantes, $porcentajeFaltante);
    }

    /**
     * @return array{nota: float|null, desempeno: string|null, escala: mixed, incompleto: bool, faltantes: int, porcentaje_faltante: float}
     */
    private function resultado(?float $nota, bool $incompleto, int $faltantes, float $porcentajeFaltante): array
    {
        $notaRedondeada = $nota === null
            ? null
            : (float) number_format($nota, EscalaService::DECIMALES, '.', '');
        $escala = $notaRedondeada === null ? null : $this->escalaService->clasificar($notaRedondeada);

        return [
            'nota' => $notaRedondeada,
            'desempeno' => $escala?->nombre_desempeno,
            'escala' => $escala,
            'incompleto' => $incompleto || $nota === null,
            'faltantes' => $faltantes,
            'porcentaje_faltante' => $porcentajeFaltante,
        ];
    }
}
