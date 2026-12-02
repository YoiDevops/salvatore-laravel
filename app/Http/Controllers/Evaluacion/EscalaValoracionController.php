<?php

namespace App\Http\Controllers\Evaluacion;

use App\Http\Controllers\Controller;
use App\Models\Evaluacion\EscalaValoracion;
use Illuminate\Http\Request;

class EscalaValoracionController extends Controller
{
    public function index(Request $request)
    {
        $escalas = EscalaValoracion::when($request->filled('search'), function ($query) use ($request) {
            $search = $request->input('search');
            $query->where('nombre_desempeno', 'like', "%{$search}%")
                ->orWhere('definicion_escala', 'like', "%{$search}%");
        })->when($request->filled('filter'), fn ($query) => $query->where('nombre_desempeno', $request->input('filter')))->get();
        return view('escalas.index', compact('escalas'));
    }

    public function create()
    {
        return view('escalas.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre_desempeno' => 'required|in:Superior,Alto,Basico,Bajo',
            'nota_minima' => 'required|numeric|decimal:0,1|min:1|max:5|lte:nota_maxima',
            'nota_maxima' => 'required|numeric|decimal:0,1|min:1|max:5|gte:nota_minima',
            'definicion_escala' => 'nullable|string',
        ]);

        EscalaValoracion::create($validated);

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
            'nombre_desempeno' => 'required|in:Superior,Alto,Basico,Bajo',
            'nota_minima' => 'required|numeric|decimal:0,1|min:1|max:5|lte:nota_maxima',
            'nota_maxima' => 'required|numeric|decimal:0,1|min:1|max:5|gte:nota_minima',
            'definicion_escala' => 'nullable|string',
        ]);

        $escala->update($validated);

        return redirect()->route('escalas.index')->with('success', 'Escala de valoración actualizada correctamente.');
    }

    public function destroy(string $id)
    {
        $escala = EscalaValoracion::findOrFail($id);
        $escala->delete();

        return redirect()->route('escalas.index')->with('success', 'Escala de valoración eliminada correctamente.');
    }
}
