<?php

namespace App\Http\Controllers\estudiante;

use App\Http\Controllers\Controller;
use App\Models\Estudiante\Acudiente;
use Illuminate\Http\Request;

class AcudienteController extends Controller
{
    public function index(Request $request)
    {
        $query = Acudiente::query();

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($query) use ($search) {
                $query->where('documento_identidad', 'like', "%{$search}%")
                    ->orWhere('nombres_acudiente', 'like', "%{$search}%")
                    ->orWhere('apellidos_acudiente', 'like', "%{$search}%")
                    ->orWhere('correo_acudiente', 'like', "%{$search}%");
            });
        }

        if ($filter = $request->string('filter')->trim()->toString()) {
            $query->where('parentesco_estudiante', $filter);
        }

        $acudientes = $query->paginate(15)->withQueryString();
        $parentescos = Acudiente::query()
            ->whereNotNull('parentesco_estudiante')
            ->where('parentesco_estudiante', '<>', '')
            ->distinct()
            ->orderBy('parentesco_estudiante')
            ->pluck('parentesco_estudiante');

        return view('acudientes.index', compact('acudientes', 'parentescos'));
    }

    public function create()
    {
        return view('acudientes.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tipo_documento' => 'required|in:CC,TI,CE,PASAPORTE,PEP,PPT',
            'documento_identidad' => 'required|string|max:20',
            'nombres_acudiente' => 'required|string|max:50',
            'apellidos_acudiente' => 'required|string|max:50',
            'fecha_nacimiento' => ['required', 'date', 'before_or_equal:'.now()->subYears(18)->format('Y-m-d'), 'after:'.now()->subYears(150)->format('Y-m-d')],
            'genero' => 'required|in:Masculino,Femenino,Otro',
            'parentesco_estudiante' => 'required|in:Padre,Madre,Tutor Legal,Abuelo/a,Tío/a,Otro',
            'direccion_residencia' => 'required|string|max:150',
            'telefono_acudiente' => 'required|string|max:20',
            'correo_acudiente' => 'required|email|max:100',
            'lugar_trabajo' => 'nullable|string|max:100',
            'ocupacion' => 'nullable|string|max:60',
        ]);

        Acudiente::create($validated);

        return redirect()->route('acudientes.index')->with('success', 'Acudiente creado correctamente.');
    }

    public function show(string $id)
    {
        $acudiente = Acudiente::with('estudiantes')->findOrFail($id);

        return view('acudientes.show', compact('acudiente'));
    }

    public function edit(string $id)
    {
        $acudiente = Acudiente::findOrFail($id);

        return view('acudientes.edit', compact('acudiente'));
    }

    public function update(Request $request, string $id)
    {
        $acudiente = Acudiente::findOrFail($id);

        $validated = $request->validate([
            'tipo_documento' => 'required|in:CC,TI,CE,PASAPORTE,PEP,PPT',
            'documento_identidad' => 'required|string|max:20|unique:acudiente,documento_identidad,'.$id.',id_acudiente',
            'nombres_acudiente' => 'required|string|max:50',
            'apellidos_acudiente' => 'required|string|max:50',
            'fecha_nacimiento' => ['required', 'date', 'before_or_equal:'.now()->subYears(18)->format('Y-m-d'), 'after:'.now()->subYears(150)->format('Y-m-d')],
            'genero' => 'required|in:Masculino,Femenino,Otro',
            'parentesco_estudiante' => 'required|in:Padre,Madre,Tutor Legal,Abuelo/a,Tío/a,Otro',
            'direccion_residencia' => 'required|string|max:150',
            'telefono_acudiente' => 'required|string|max:20',
            'correo_acudiente' => 'required|email|max:100',
            'lugar_trabajo' => 'nullable|string|max:100',
            'ocupacion' => 'nullable|string|max:60',
        ]);

        $acudiente->update($validated);

        return redirect()->route('acudientes.index')->with('success', 'Acudiente actualizado correctamente.');
    }

    public function destroy(string $id)
    {
        $acudiente = Acudiente::findOrFail($id);
        if ($acudiente->estudiantes()->exists()) {
            return back()->with('error', 'No se puede eliminar el acudiente porque tiene estudiantes asociados.');
        }
        $acudiente->delete();

        return redirect()->route('acudientes.index')->with('success', 'Acudiente eliminado correctamente.');
    }
}
