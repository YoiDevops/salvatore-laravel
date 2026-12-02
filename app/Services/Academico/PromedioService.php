<?php

namespace App\Services\Academico;

use Illuminate\Support\Collection;

class PromedioService
{
    /** @return array{porAsignaturaPeriodo: Collection, finalAsignatura: Collection, finalArea: Collection} */
    public function calcular(Collection $calificaciones): array
    {
        $porPeriodo = $calificaciones->groupBy(fn ($calificacion) => $calificacion->indicador->id_asignatura.'-'.$calificacion->indicador->id_periodo)
            ->map(fn (Collection $items) => [
                'asignatura' => $items->first()->indicador->asignatura,
                'periodo' => $items->first()->indicador->periodo,
                'promedio' => round($items->avg(fn ($item) => (float) $item->nota), 2),
            ]);

        $finalAsignatura = $porPeriodo->groupBy(fn (array $item) => $item['asignatura']->id_asignatura)->map(function (Collection $items): array {
            $asignatura = $items->first()['asignatura'];

            return [
                'asignatura' => $asignatura,
                'nota' => round($items->sum(fn (array $item) => $item['promedio'] * ((float) $item['periodo']->porcentaje_periodo / 100)), 2),
                'periodos' => $items,
            ];
        });

        $finalArea = $finalAsignatura->groupBy(fn (array $item) => $item['asignatura']->id_area)->map(fn (Collection $items) => [
            'area' => $items->first()['asignatura']->area,
            'nota' => round($items->sum(fn (array $item) => $item['nota'] * ((float) ($item['asignatura']->porcentaje_area ?? 0) / 100)), 2),
        ]);

        return compact('porPeriodo', 'finalAsignatura', 'finalArea') + ['porAsignaturaPeriodo' => $porPeriodo];
    }
}
