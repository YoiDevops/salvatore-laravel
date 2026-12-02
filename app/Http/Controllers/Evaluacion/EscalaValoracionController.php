<?php

namespace App\Http\Controllers\Evaluacion;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Evaluacion\EscalaValoracion;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EscalaValoracionController extends Controller
{
    public function index(Request $request)
    {
        $escalas = EscalaValoracion::when($request->filled('search'), function ($query) use ($request) {
            $search = $request->input('search');
            $query->where('nombre_desempeno', 'like', "%{$search}%")
                ->orWhere('definicion_escala', 'like', "%{$search}%");
        })->when($request->filled('filter'), fn ($query) => $query->where('nombre_desempeno', $request->input('filter')))->paginate(15)->withQueryString();

        return view('escalas.index', compact('escalas'));
    }

    public function create()
    {
        return view('escalas.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre_desempeno' => ['required', Rule::in(['Superior', 'Alto', 'Basico', 'Bajo']), Rule::unique('escala_valoracion', 'nombre_desempeno')],
            'nota_minima' => ['required', 'numeric', 'decimal:0,2', 'min:'.config('academico.nota_minima'), 'max:'.config('academico.nota_maxima')],
            'nota_maxima' => ['required', 'numeric', 'decimal:0,2', 'min:'.config('academico.nota_minima'), 'max:'.config('academico.nota_maxima'), 'gte:nota_minima'],
            'definicion_escala' => 'nullable|string',
        ]);

        $this->ensureNoOverlap($validated['nota_minima'], $validated['nota_maxima']);

        $escala = EscalaValoracion::create($validated);
        Auditoria::registrar('crear', 'escala_valoracion', $escala->id_escala, ['nombre' => $escala->nombre_desempeno]);

        return redirect()->route('escalas.index')->with('success', 'Escala de valoración creada correctamente.');
    }

    public function show(string $id)
    {
        $escala = EscalaValoracion::with('indicadoresLogro')->findOrFail($id);

        return view('escalas.show', compact('escala'));
    }

    public function edit(string $id)
    {
        $escala = EscalaValoracion::findOrFail($id);

        return view('escalas.edit', compact('escala'));
    }

    public function update(Request $request, string $id)
    {
        $escala = EscalaValoracion::findOrFail($id);

        $validated = $request->validate([
            'nombre_desempeno' => ['required', Rule::in(['Superior', 'Alto', 'Basico', 'Bajo']), Rule::unique('escala_valoracion', 'nombre_desempeno')->ignore($escala->id_escala, 'id_escala')],
            'nota_minima' => ['required', 'numeric', 'decimal:0,2', 'min:'.config('academico.nota_minima'), 'max:'.config('academico.nota_maxima')],
            'nota_maxima' => ['required', 'numeric', 'decimal:0,2', 'min:'.config('academico.nota_minima'), 'max:'.config('academico.nota_maxima'), 'gte:nota_minima'],
            'definicion_escala' => 'nullable|string',
        ]);

        $this->ensureNoOverlap($validated['nota_minima'], $validated['nota_maxima'], $escala->id_escala);

        $escala->update($validated);
        Auditoria::registrar('actualizar', 'escala_valoracion', $escala->id_escala, ['nombre' => $escala->nombre_desempeno]);

        return redirect()->route('escalas.index')->with('success', 'Escala de valoración actualizada correctamente.');
    }

    public function destroy(string $id)
    {
        $escala = EscalaValoracion::findOrFail($id);
        if ($escala->indicadoresLogro()->exists()) {
            return back()->with('error', 'No se puede eliminar la escala porque tiene indicadores asociados.');
        }
        $escala->delete();

        return redirect()->route('escalas.index')->with('success', 'Escala de valoración eliminada correctamente.');
    }

    private function ensureNoOverlap(float|string $minima, float|string $maxima, ?int $ignore = null): void
    {
        $overlap = EscalaValoracion::query()
            ->when($ignore, fn ($query) => $query->where('id_escala', '<>', $ignore))
            ->where('nota_minima', '<=', $maxima)
            ->where('nota_maxima', '>=', $minima)
            ->exists();

        if ($overlap) {
            abort(422, 'El rango de la escala se solapa con otra escala existente.');
        }
    }
}
