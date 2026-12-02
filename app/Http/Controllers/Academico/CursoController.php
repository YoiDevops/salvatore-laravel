<?php

namespace App\Http\Controllers\Academico;

use App\Http\Controllers\Controller;
use App\Models\Academico\Curso;
use App\Models\Academico\Grado;
use App\Models\Institucional\Sede;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CursoController extends Controller
{
    public function index(Request $request)
    {
        $query = Curso::with('sede', 'grado');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($query) use ($search) {
                $query->where('nombre_curso', 'like', "%{$search}%")
                    ->orWhere('jornada', 'like', "%{$search}%")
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

        $cursos = $query->paginate(15)->withQueryString();
        $jornadas = Curso::whereNotNull('jornada')->distinct()->orderBy('jornada')->pluck('jornada', 'jornada');
        $anios = Curso::whereNotNull('ano_lectivo')->distinct()->orderByDesc('ano_lectivo')->pluck('ano_lectivo', 'ano_lectivo');

        return view('cursos.index', compact('cursos', 'jornadas', 'anios'));
    }

    public function create()
    {
        $sedes = Sede::all();
        $grados = Grado::all();

        return view('cursos.create', compact('sedes', 'grados'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_sede' => 'required|integer|exists:sede,id_sede',
            'id_grado' => 'required|integer|exists:grado,id_grado',
            'nombre_curso' => ['required', 'string', 'max:15', Rule::unique('curso', 'nombre_curso')->where(fn ($query) => $query->where('id_sede', $request->input('id_sede'))->where('id_grado', $request->input('id_grado'))->where('ano_lectivo', $request->input('ano_lectivo')))],
            'cupo_maximo' => 'nullable|integer|min:1|max:100',
            'jornada' => 'nullable|string|max:10',
            'ano_lectivo' => 'required|digits:4',
        ]);

        Curso::create($validated);

        return redirect()->route('cursos.index')->with('success', 'Curso creado correctamente.');
    }

    public function show(string $id)
    {
        $curso = Curso::with('sede', 'grado', 'estudiantes')->findOrFail($id);

        return view('cursos.show', compact('curso'));
    }

    public function edit(string $id)
    {
        $curso = Curso::findOrFail($id);
        $sedes = Sede::all();
        $grados = Grado::all();

        return view('cursos.edit', compact('curso', 'sedes', 'grados'));
    }

    public function update(Request $request, string $id)
    {
        $curso = Curso::findOrFail($id);

        $validated = $request->validate([
            'id_sede' => 'required|integer|exists:sede,id_sede',
            'id_grado' => 'required|integer|exists:grado,id_grado',
            'nombre_curso' => ['required', 'string', 'max:15', Rule::unique('curso', 'nombre_curso')->where(fn ($query) => $query->where('id_sede', $request->input('id_sede'))->where('id_grado', $request->input('id_grado'))->where('ano_lectivo', $request->input('ano_lectivo')))->ignore($curso->id_curso, 'id_curso')],
            'cupo_maximo' => 'nullable|integer|min:1|max:100',
            'jornada' => 'nullable|string|max:10',
            'ano_lectivo' => 'required|digits:4',
        ]);

        $curso->update($validated);

        return redirect()->route('cursos.index')->with('success', 'Curso actualizado correctamente.');
    }

    public function destroy(string $id)
    {
        $curso = Curso::findOrFail($id);
        if ($curso->estudiantes()->exists() || $curso->cargas()->exists()) {
            return back()->with('error', 'No se puede eliminar el curso porque tiene estudiantes o cargas académicas asociadas.');
        }
        $curso->delete();

        return redirect()->route('cursos.index')->with('success', 'Curso eliminado correctamente.');
    }
}
