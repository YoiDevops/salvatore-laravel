<?php

namespace App\Http\Controllers\profesor;

use App\Concerns\ResuelveProfesorAutenticado;
use App\Http\Controllers\Controller;
use App\Models\Academico\Area;
use App\Models\Academico\Asignatura;
use App\Models\Academico\Curso;
use App\Models\Academico\Grado;
use App\Models\Estudiante\Estudiante;
use App\Models\Evaluacion\EscalaValoracion;
use App\Models\Evaluacion\IndicadorLogro;
use App\Models\Evaluacion\Periodo;
use Illuminate\Http\Request;

class PanelController extends Controller
{
    use ResuelveProfesorAutenticado;

    /**
     * Panel docente con información limitada a sus cargas académicas.
     */
    public function dashboard()
    {
        $profesor = $this->profesorAutenticado();
        $cargas = $profesor->cargas()->get(['id_curso', 'id_asignatura']);
        $cursoIds = $cargas->pluck('id_curso')->unique()->values();
        $asignaturaIds = $cargas->pluck('id_asignatura')->unique()->values();

        $stats = [
            'cursos' => $cursoIds->count(),
            'estudiantes' => Estudiante::whereIn('id_curso', $cursoIds)->count(),
            'asignaturas' => $asignaturaIds->count(),
            'grados' => Curso::whereIn('id_curso', $cursoIds)->distinct()->count('id_grado'),
        ];
        $tieneCargas = $stats['cursos'] > 0;

        return view('profesor.dashboard', compact('stats', 'tieneCargas'));
    }

    public function cursos(Request $request)
    {
        $profesor = $this->profesorAutenticado();
        $cargas = $profesor->cargas()->get(['id_curso', 'id_asignatura']);
        $cursoIds = $cargas->pluck('id_curso')->unique()->values();
        $query = Curso::with(['grado', 'sede', 'estudiantes'])
            ->whereIn('id_curso', $cursoIds)
            ->orderBy('nombre_curso');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($query) use ($search) {
                $query->where('nombre_curso', 'like', "%{$search}%")
                    ->orWhereHas('grado', fn ($query) => $query->where('nombre_grado', 'like', "%{$search}%"))
                    ->orWhereHas('sede', fn ($query) => $query->where('nombre_sede', 'like', "%{$search}%"));
            });
        }

        if ($filter = $request->string('filter')->trim()->toString()) {
            $query->where('jornada', $filter);
        }

        if ($request->filled('ano_lectivo')) {
            $query->where('ano_lectivo', $request->input('ano_lectivo'));
        }

        $cursos = $query->get();
        $jornadas = $cursos->pluck('jornada')->filter()->unique()->sort()
            ->mapWithKeys(fn ($jornada) => [$jornada => $jornada]);
        $anios = $cursos->pluck('ano_lectivo')->filter()->unique()->sortDesc()
            ->mapWithKeys(fn ($anio) => [$anio => $anio]);

        return view('profesor.cursos.index', compact('cursos', 'jornadas', 'anios'));
    }

    public function cursoShow(string $id)
    {
        $profesor = $this->profesorAutenticado();
        $cargas = $profesor->cargas()
            ->with('asignatura')
            ->where('id_curso', $id)
            ->get();
        abort_if($cargas->isEmpty(), 404);

        $curso = Curso::with(['grado', 'sede', 'estudiantes' => function ($query) {
            $query->orderBy('apellidos_estudiante');
        }])->findOrFail($id);
        $asignaturas = $cargas->pluck('asignatura')->filter();

        return view('profesor.cursos.show', compact('curso', 'asignaturas'));
    }

    public function estudiantes(Request $request)
    {
        $profesor = $this->profesorAutenticado();
        $cargas = $profesor->cargas()->get(['id_curso', 'id_asignatura']);
        $cursoIds = $cargas->pluck('id_curso')->unique()->values();
        $cursos = Curso::whereIn('id_curso', $cursoIds)->orderBy('nombre_curso')->get(['id_curso', 'id_grado', 'nombre_curso']);
        $gradoIds = $cursos->pluck('id_grado')->unique()->values();
        $query = Estudiante::with(['curso.grado'])
            ->whereIn('id_curso', $cursoIds)
            ->orderBy('apellidos_estudiante');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($query) use ($search) {
                $query->where('nombres_estudiante', 'like', "%{$search}%")
                    ->orWhere('apellidos_estudiante', 'like', "%{$search}%")
                    ->orWhere('documento_identidad', 'like', "%{$search}%")
                    ->orWhereHas('curso', fn ($query) => $query->where('nombre_curso', 'like', "%{$search}%"));
            });
        }

        if ($filter = $request->string('filter')->trim()->toString()) {
            $query->where('estado_estudiante', $filter);
        }

        if ($request->filled('curso')) {
            $query->where('id_curso', $request->input('curso'));
        }

        if ($request->filled('genero')) {
            $query->where('genero', $request->input('genero'));
        }

        if ($request->filled('grado')) {
            $query->whereHas('curso', fn ($query) => $query
                ->whereIn('id_curso', $cursoIds)
                ->whereIn('id_grado', $gradoIds)
                ->where('id_grado', $request->input('grado')));
        }

        $estudiantes = $query->get();
        $grados = Grado::whereIn('id_grado', $gradoIds)->orderBy('nombre_grado')->get(['id_grado', 'nombre_grado']);

        return view('profesor.estudiantes.index', compact('estudiantes', 'cursos', 'grados'));
    }

    public function estudianteShow(string $id)
    {
        $profesor = $this->profesorAutenticado();
        $cursoIds = $profesor->cargas()->pluck('id_curso')->unique();
        $estudiante = Estudiante::with(['curso.grado', 'curso.sede', 'acudiente'])
            ->whereIn('id_curso', $cursoIds)
            ->findOrFail($id);

        return view('profesor.estudiantes.show', compact('estudiante'));
    }

    public function asignaturas(Request $request)
    {
        $profesor = $this->profesorAutenticado();
        $asignaturaIds = $profesor->cargas()->pluck('id_asignatura')->unique();
        $query = Asignatura::with('area', 'indicadoresLogro')
            ->whereIn('id_asignatura', $asignaturaIds)
            ->orderBy('nombre_asignatura');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($query) use ($search) {
                $query->where('nombre_asignatura', 'like', "%{$search}%")
                    ->orWhere('descripcion', 'like', "%{$search}%")
                    ->orWhereHas('area', fn ($query) => $query->where('nombre_area', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('area')) {
            $query->where('id_area', $request->input('area'));
        }

        $asignaturas = $query->get();
        $areas = Area::whereHas('asignaturas', fn ($query) => $query->whereIn('id_asignatura', $asignaturaIds))
            ->orderBy('nombre_area')
            ->get(['id_area', 'nombre_area']);

        return view('profesor.asignaturas.index', compact('asignaturas', 'areas'));
    }

    public function asignaturaShow(string $id)
    {
        $profesor = $this->profesorAutenticado();
        $asignaturaIds = $profesor->cargas()->pluck('id_asignatura')->unique();
        $asignatura = Asignatura::with(['area', 'indicadoresLogro.periodo', 'indicadoresLogro.escalaValoracion'])
            ->whereIn('id_asignatura', $asignaturaIds)
            ->findOrFail($id);

        return view('profesor.asignaturas.show', compact('asignatura'));
    }

    public function grados(Request $request)
    {
        $profesor = $this->profesorAutenticado();
        $cursoIds = $profesor->cargas()->pluck('id_curso')->unique();
        $query = Grado::withCount(['cursos' => fn ($query) => $query->whereIn('id_curso', $cursoIds)])
            ->whereHas('cursos', fn ($query) => $query->whereIn('id_curso', $cursoIds))
            ->orderBy('nombre_grado');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where('nombre_grado', 'like', "%{$search}%");
        }

        if ($request->input('filter') === 'con_cursos') {
            $query->has('cursos', '>=', 1);
        } elseif ($request->input('filter') === 'sin_cursos') {
            $query->whereDoesntHave('cursos', fn ($query) => $query->whereIn('id_curso', $cursoIds));
        }

        $grados = $query->get();

        return view('profesor.grados.index', compact('grados'));
    }

    public function gradoShow(string $id)
    {
        $profesor = $this->profesorAutenticado();
        $cursoIds = $profesor->cargas()->pluck('id_curso')->unique();
        $grado = Grado::with(['cursos' => fn ($query) => $query
            ->whereIn('id_curso', $cursoIds)
            ->withCount('estudiantes')])
            ->whereHas('cursos', fn ($query) => $query->whereIn('id_curso', $cursoIds))
            ->findOrFail($id);

        return view('profesor.grados.show', compact('grado'));
    }

    public function escalas(Request $request)
    {
        $this->profesorAutenticado();
        $query = EscalaValoracion::orderByDesc('nota_maxima');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($query) use ($search) {
                $query->where('nombre_desempeno', 'like', "%{$search}%")
                    ->orWhere('definicion_escala', 'like', "%{$search}%");
            });
        }

        if ($request->filled('filter')) {
            $query->where('nombre_desempeno', $request->input('filter'));
        }

        $escalas = $query->get();

        return view('profesor.escalas.index', compact('escalas'));
    }

    public function escalaShow(string $id)
    {
        $this->profesorAutenticado();
        $escala = EscalaValoracion::with('indicadoresLogro.asignatura')->findOrFail($id);

        return view('profesor.escalas.show', compact('escala'));
    }

    public function indicadores(Request $request)
    {
        $profesor = $this->profesorAutenticado();
        $asignaturaIds = $profesor->cargas()->pluck('id_asignatura')->unique();
        $query = IndicadorLogro::with(['asignatura', 'periodo', 'escalaValoracion'])
            ->whereIn('id_asignatura', $asignaturaIds)
            ->orderByDesc('id_indicador');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($query) use ($search) {
                $query->where('codigo_logro', 'like', "%{$search}%")
                    ->orWhere('descripcion_logro', 'like', "%{$search}%")
                    ->orWhereHas('asignatura', fn ($query) => $query->where('nombre_asignatura', 'like', "%{$search}%"))
                    ->orWhereHas('periodo', fn ($query) => $query->where('nombre_periodo', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('periodo')) {
            $query->where('id_periodo', $request->input('periodo'));
        }

        if ($request->filled('escala')) {
            $query->where('id_escala', $request->input('escala'));
        }

        $indicadores = $query->get();
        $periodos = Periodo::orderBy('anio_lectivo')->orderBy('nombre_periodo')->get(['id_periodo', 'nombre_periodo']);
        $escalas = EscalaValoracion::orderBy('nombre_desempeno')->get(['id_escala', 'nombre_desempeno']);

        return view('profesor.indicadores.index', compact('indicadores', 'periodos', 'escalas'));
    }

    public function indicadorShow(string $id)
    {
        $profesor = $this->profesorAutenticado();
        $asignaturaIds = $profesor->cargas()->pluck('id_asignatura')->unique();
        $indicador = IndicadorLogro::with(['asignatura', 'periodo', 'escalaValoracion'])
            ->whereIn('id_asignatura', $asignaturaIds)
            ->findOrFail($id);

        return view('profesor.indicadores.show', compact('indicador'));
    }
}
