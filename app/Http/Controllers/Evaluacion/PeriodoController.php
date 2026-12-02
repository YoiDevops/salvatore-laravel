<?php

namespace App\Http\Controllers\Evaluacion;

use App\Http\Controllers\Controller;
use App\Models\Evaluacion\Periodo;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PeriodoController extends Controller
{
    public function index(Request $request)
    {
        $periodos = Periodo::when($request->filled('search'), function ($query) use ($request) {
            $search = $request->input('search');
            $query->where('nombre_periodo', 'like', "%{$search}%")
                ->orWhere('anio_lectivo', 'like', "%{$search}%");
        })->paginate(15)->withQueryString();

        return view('periodos.index', compact('periodos'));
    }

    public function create()
    {
        return view('periodos.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre_periodo' => 'required|string|max:30',
            'porcentaje_periodo' => 'required|numeric|min:0|max:100',
            'anio_lectivo' => 'required|digits:4|integer',
            'fecha_inicio' => 'required|date',
            'fecha_cierre' => 'required|date|after_or_equal:fecha_inicio',
        ]);

        $this->ensurePercentagesAndDates($validated);

        Periodo::create($validated);

        return redirect()->route('periodos.index')->with('success', 'Periodo creado correctamente.');
    }

    public function show(string $id)
    {
        $periodo = Periodo::with('indicadoresLogro')->findOrFail($id);

        return view('periodos.show', compact('periodo'));
    }

    public function edit(string $id)
    {
        $periodo = Periodo::findOrFail($id);

        return view('periodos.edit', compact('periodo'));
    }

    public function update(Request $request, string $id)
    {
        $periodo = Periodo::findOrFail($id);

        $validated = $request->validate([
            'nombre_periodo' => 'required|string|max:30',
            'porcentaje_periodo' => 'required|numeric|min:0|max:100',
            'anio_lectivo' => 'required|digits:4|integer',
            'fecha_inicio' => 'required|date',
            'fecha_cierre' => 'required|date|after_or_equal:fecha_inicio',
        ]);

        $this->ensurePercentagesAndDates($validated, (int) $id);

        $periodo->update($validated);

        return redirect()->route('periodos.index')->with('success', 'Periodo actualizado correctamente.');
    }

    public function destroy(string $id)
    {
        $periodo = Periodo::findOrFail($id);
        if ($periodo->indicadoresLogro()->exists()) {
            return back()->with('error', 'No se puede eliminar el período porque tiene indicadores asociados.');
        }
        $periodo->delete();

        return redirect()->route('periodos.index')->with('success', 'Periodo eliminado correctamente.');
    }

    private function ensurePercentagesAndDates(array $data, ?int $ignore = null): void
    {
        $query = Periodo::query()->where('anio_lectivo', $data['anio_lectivo'])->when($ignore, fn ($query) => $query->where('id_periodo', '<>', $ignore));
        $total = (float) $query->sum('porcentaje_periodo') + (float) $data['porcentaje_periodo'];
        if ($total > 100.0001) {
            throw ValidationException::withMessages(['porcentaje_periodo' => 'La suma de los porcentajes del año no puede superar 100.']);
        }

        $overlap = Periodo::query()
            ->where('anio_lectivo', $data['anio_lectivo'])
            ->when($ignore, fn ($query) => $query->where('id_periodo', '<>', $ignore))
            ->whereDate('fecha_inicio', '<=', $data['fecha_cierre'])
            ->whereDate('fecha_cierre', '>=', $data['fecha_inicio'])
            ->exists();
        if ($overlap) {
            throw ValidationException::withMessages(['fecha_inicio' => 'Las fechas del período se solapan con otro período del mismo año.']);
        }
    }
}
