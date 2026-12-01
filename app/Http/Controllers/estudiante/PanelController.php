<?php

namespace App\Http\Controllers\estudiante;

use App\Http\Controllers\Controller;
use App\Models\Academico\Asignatura;
use App\Models\Estudiante\Estudiante;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PanelController extends Controller
{
    public function dashboard(Request $request)
    {
        $estudiante = Estudiante::with(['curso.grado', 'curso.sede'])
            ->where('id_usuario', $request->user()->id_users)
            ->first();

        $asignaturas = Asignatura::with('area')->orderBy('nombre_asignatura')->get();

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
}
