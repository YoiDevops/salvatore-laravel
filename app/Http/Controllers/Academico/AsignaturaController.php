<?php

namespace App\Http\Controllers\Academico;

use App\Http\Controllers\Controller;
use App\Models\Academico\Area;
use App\Models\Academico\Asignatura;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AsignaturaController extends Controller
{
    public function index(Request $request)
    {
        $query = Asignatura::with('area');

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

        $asignaturas = $query->paginate(15)->withQueryString();
        $areas = Area::all();

        return view('asignaturas.index', compact('asignaturas', 'areas'));
    }

    public function create()
    {
        $areas = Area::all();

        return view('asignaturas.create', compact('areas'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_area' => 'required|integer|exists:area,id_area',
            'nombre_asignatura' => ['required', 'string', 'max:80', Rule::unique('asignatura', 'nombre_asignatura')->where('id_area', $request->input('id_area'))],
            'intensidad_horaria' => 'required|integer|min:0|max:255',
            'porcentaje_area' => 'nullable|numeric|min:0|max:100',
            'descripcion' => 'nullable|string',
        ]);

        $this->ensureAreaPercentage($validated['id_area'], (float) ($validated['porcentaje_area'] ?? 0));

        Asignatura::create($validated);

        return redirect()->route('asignaturas.index')->with('success', 'Asignatura creada correctamente.');
    }

    public function show(string $id)
    {
        $asignatura = Asignatura::with('area', 'indicadoresLogro')->findOrFail($id);

        return view('asignaturas.show', compact('asignatura'));
    }

    public function edit(string $id)
    {
        $asignatura = Asignatura::findOrFail($id);
        $areas = Area::all();

        return view('asignaturas.edit', compact('asignatura', 'areas'));
    }

    public function update(Request $request, string $id)
    {
        $asignatura = Asignatura::findOrFail($id);

        $validated = $request->validate([
            'id_area' => 'required|integer|exists:area,id_area',
            'nombre_asignatura' => ['required', 'string', 'max:80', Rule::unique('asignatura', 'nombre_asignatura')->where('id_area', $request->input('id_area'))->ignore($asignatura->id_asignatura, 'id_asignatura')],
            'intensidad_horaria' => 'required|integer|min:0|max:255',
            'porcentaje_area' => 'nullable|numeric|min:0|max:100',
            'descripcion' => 'nullable|string',
        ]);

        $this->ensureAreaPercentage($validated['id_area'], (float) ($validated['porcentaje_area'] ?? 0), $asignatura->id_asignatura);

        $asignatura->update($validated);

        return redirect()->route('asignaturas.index')->with('success', 'Asignatura actualizada correctamente.');
    }

    public function destroy(string $id)
    {
        $asignatura = Asignatura::findOrFail($id);
        if ($asignatura->indicadoresLogro()->exists() || $asignatura->cargas()->exists()) {
            return back()->with('error', 'No se puede eliminar la asignatura porque tiene indicadores o cargas asociadas.');
        }
        $asignatura->delete();

        return redirect()->route('asignaturas.index')->with('success', 'Asignatura eliminada correctamente.');
    }

    private function ensureAreaPercentage(int $area, float $percentage, ?int $ignore = null): void
    {
        $total = (float) Asignatura::where('id_area', $area)->when($ignore, fn ($query) => $query->where('id_asignatura', '<>', $ignore))->sum('porcentaje_area') + $percentage;
        if ($total > 100.0001) {
            abort(422, 'La suma de los porcentajes del área no puede superar 100.');
        }
    }
}
