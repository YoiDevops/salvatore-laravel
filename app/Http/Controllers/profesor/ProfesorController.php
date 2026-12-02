<?php

namespace App\Http\Controllers\profesor;

use App\Concerns\PasswordValidationRules;
use App\Http\Controllers\Controller;
use App\Models\Profesor\Profesor;
use App\Services\Cuentas\CrearProfesor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfesorController extends Controller
{
    use PasswordValidationRules;

    public function index(Request $request)
    {
        $query = Profesor::with('usuario');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($query) use ($search) {
                $query->where('documento_profesor', 'like', "%{$search}%")
                    ->orWhere('nombres_profesor', 'like', "%{$search}%")
                    ->orWhere('apellidos_profesor', 'like', "%{$search}%")
                    ->orWhere('correo_profesor', 'like', "%{$search}%");
            });
        }

        if ($filter = $request->string('filter')->trim()->toString()) {
            $query->where('estado_profesor', $filter);
        }

        $profesores = $query->paginate(15)->withQueryString();

        return view('profesores.index', compact('profesores'));
    }

    public function create()
    {
        return view('profesores.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            // Datos de la cuenta de usuario asociada
            'name' => 'required|string|max:30|unique:users,name',
            'email' => 'required|email|max:100|unique:users,email',
            'password' => $this->passwordRules(),

            // Datos del profesor
            'tipo_documento' => 'required|in:CC,CE,PASAPORTE,PPT',
            'documento_profesor' => 'required|string|max:20|unique:profesor,documento_profesor',
            'nombres_profesor' => 'required|string|max:50',
            'apellidos_profesor' => 'required|string|max:50',
            'telefono_profesor' => 'nullable|string|max:20',
            'correo_profesor' => 'nullable|email|max:100',
            'direccion_residencia' => 'nullable|string|max:150',
            'fecha_ingreso_colegio' => 'nullable|date',
            'tipo_contra' => 'nullable|string|max:50', // <-- Agregado
            'estado_profesor' => 'nullable|in:Activo,Inactivo,Licencia',
        ]);

        app(CrearProfesor::class)->create($validated);

        return redirect()->route('profesores.index')->with('success', 'Profesor creado correctamente.');
    }

    public function show(string $id)
    {
        $profesor = Profesor::with('usuario')->findOrFail($id);

        return view('profesores.show', compact('profesor'));
    }

    public function edit(string $id)
    {
        $profesor = Profesor::findOrFail($id);

        return view('profesores.edit', compact('profesor'));
    }

    public function update(Request $request, string $id)
    {
        $profesor = Profesor::findOrFail($id);

        $validated = $request->validate([
            'tipo_documento' => 'required|in:CC,CE,PASAPORTE,PPT',
            'documento_profesor' => 'required|string|max:20|unique:profesor,documento_profesor,'.$id.',id_profesor',
            'nombres_profesor' => 'required|string|max:50',
            'apellidos_profesor' => 'required|string|max:50',
            'telefono_profesor' => 'nullable|string|max:20',
            'correo_profesor' => 'nullable|email|max:100',
            'direccion_residencia' => 'nullable|string|max:150',
            'fecha_ingreso_colegio' => 'nullable|date',
            'tipo_contra' => 'nullable|string|max:50', // <-- Agregado
            'estado_profesor' => 'nullable|in:Activo,Inactivo,Licencia',
        ]);

        DB::transaction(function () use ($profesor, $validated): void {
            $profesor->update($validated);
            $status = ($validated['estado_profesor'] ?? 'Activo') === 'Activo' ? 'Activo' : 'Inactivo';
            $profesor->usuario()->update(['status' => $status, 'estado' => $status]);
        });

        return redirect()->route('profesores.index')->with('success', 'Profesor actualizado correctamente.');
    }

    public function destroy(string $id)
    {
        $profesor = Profesor::findOrFail($id);
        if ($profesor->cargas()->exists()) {
            return back()->with('error', 'No se puede eliminar el profesor porque tiene cargas académicas. Inactívalo en su lugar.');
        }
        DB::transaction(function () use ($profesor): void {
            $profesor->usuario()->delete();
            $profesor->delete();
        });

        return redirect()->route('profesores.index')->with('success', 'Profesor eliminado correctamente.');
    }
}
