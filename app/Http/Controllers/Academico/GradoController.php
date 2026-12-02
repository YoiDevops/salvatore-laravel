<?php

namespace App\Http\Controllers\Academico;

use App\Http\Controllers\Controller;
use App\Models\Academico\Grado;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GradoController extends Controller
{
    public function index(Request $request)
    {
        $grados = Grado::when($request->filled('search'), fn ($query) => $query->where('nombre_grado', 'like', '%'.$request->input('search').'%'))
            ->when($request->input('filter') === 'con_cursos', fn ($query) => $query->has('cursos'))
            ->when($request->input('filter') === 'sin_cursos', fn ($query) => $query->doesntHave('cursos'))
            ->paginate(15)->withQueryString();

        return view('grados.index', compact('grados'));
    }

    public function create()
    {
        return view('grados.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre_grado' => 'required|string|max:25|unique:grado,nombre_grado',
        ]);

        Grado::create($validated);

        return redirect()->route('grados.index')->with('success', 'Grado creado correctamente.');
    }

    public function show(string $id)
    {
        $grado = Grado::with('cursos')->findOrFail($id);

        return view('grados.show', compact('grado'));
    }

    public function edit(string $id)
    {
        $grado = Grado::findOrFail($id);

        return view('grados.edit', compact('grado'));
    }

    public function update(Request $request, string $id)
    {
        $grado = Grado::findOrFail($id);

        $validated = $request->validate([
            'nombre_grado' => ['required', 'string', 'max:25', Rule::unique('grado', 'nombre_grado')->ignore($grado->id_grado, 'id_grado')],
        ]);

        $grado->update($validated);

        return redirect()->route('grados.index')->with('success', 'Grado actualizado correctamente.');
    }

    public function destroy(string $id)
    {
        $grado = Grado::findOrFail($id);
        if ($grado->cursos()->exists()) {
            return back()->with('error', 'No se puede eliminar el grado porque tiene cursos asociados.');
        }
        $grado->delete();

        return redirect()->route('grados.index')->with('success', 'Grado eliminado correctamente.');
    }
}
