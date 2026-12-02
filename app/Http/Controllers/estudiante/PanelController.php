<?php

namespace App\Http\Controllers\estudiante;

use App\Http\Controllers\Controller;
use App\Models\Academico\Asignatura;
use App\Models\Estudiante\Estudiante;
use App\Models\Evaluacion\Calificacion;
use App\Services\Academico\PromedioService;
use Illuminate\Http\Request;

class PanelController extends Controller
{
    public function dashboard(Request $request)
    {
        $estudiante = Estudiante::with(['curso.grado', 'curso.sede'])
            ->where('id_usuario', $request->user()->id_users)
            ->first();

        $asignaturas = $estudiante
            ? Asignatura::with('area')->whereHas('cargas', fn ($query) => $query->where('id_curso', $estudiante->id_curso))->orderBy('nombre_asignatura')->get()
            : collect();
        $calificaciones = $estudiante
            ? Calificacion::with(['indicador.asignatura.area', 'indicador.periodo', 'escalaValoracion'])->where('id_estudiante', $estudiante->id_estudiante)->get()
            : collect();
        $promedios = app(PromedioService::class)->calcular($calificaciones);

        return view('estudiante.dashboard', compact('estudiante', 'asignaturas', 'calificaciones', 'promedios'));
    }
}
