<?php

namespace App\Http\Controllers\estudiante;

use App\Http\Controllers\Controller;
use App\Models\Estudiante\CaracterizacionDiscapacidad;
use Illuminate\Http\Request;

class CaracterizacionDiscapacidadController extends Controller
{
    public function index(Request $request)
    {
        $caracterizaciones = CaracterizacionDiscapacidad::when($request->filled('search'), function ($query) use ($request) {
            $search = $request->input('search');
            $query->where('tipo_discapacidad', 'like', "%{$search}%")
                ->orWhere('diagnostico', 'like', "%{$search}%")
                ->orWhere('grado_atencion', 'like', "%{$search}%");
        })->when($request->filled('filter'), fn ($query) => $query->where('grado_discapacidad', $request->input('filter')))->withCount('estudiantes')->paginate(15)->withQueryString();

        return view('caracterizaciones.index', compact('caracterizaciones'));
    }

    public function create()
    {
        return view('caracterizaciones.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tipo_discapacidad' => 'required|string|max:60',
            'diagnostico' => 'nullable|string',
            'grado_discapacidad' => 'required|in:Leve,Moderada,Severa',
            'permanencia' => 'required|in:Temporal,Permanente',
            'grado_atencion' => 'nullable|string|max:80',
        ]);

        CaracterizacionDiscapacidad::create($validated);

        return redirect()->route('caracterizaciones.index')->with('success', 'Caracterización creada correctamente.');
    }

    public function show(string $id)
    {
        $caracterizacion = CaracterizacionDiscapacidad::with('estudiantes')->findOrFail($id);

        return view('caracterizaciones.show', compact('caracterizacion'));
    }

    public function edit(string $id)
    {
        $caracterizacion = CaracterizacionDiscapacidad::findOrFail($id);

        return view('caracterizaciones.edit', compact('caracterizacion'));
    }

    public function update(Request $request, string $id)
    {
        $caracterizacion = CaracterizacionDiscapacidad::findOrFail($id);

        $validated = $request->validate([
            'tipo_discapacidad' => 'required|string|max:60',
            'diagnostico' => 'nullable|string',
            'grado_discapacidad' => 'required|in:Leve,Moderada,Severa',
            'permanencia' => 'required|in:Temporal,Permanente',
            'grado_atencion' => 'nullable|string|max:80',
        ]);

        $caracterizacion->update($validated);

        return redirect()->route('caracterizaciones.index')->with('success', 'Caracterización actualizada correctamente.');
    }

    public function destroy(string $id)
    {
        $caracterizacion = CaracterizacionDiscapacidad::findOrFail($id);
        if ($caracterizacion->estudiantes()->exists()) {
            return back()->with('error', 'No se puede eliminar la caracterización porque está siendo utilizada por uno o más estudiantes.');
        }
        $caracterizacion->delete();

        return redirect()->route('caracterizaciones.index')->with('success', 'Caracterización eliminada correctamente.');
    }
}
