<?php

namespace App\Http\Controllers\Usuarios;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Usuarios\Rol;
use Illuminate\Http\Request;

class RolController extends Controller
{
    public function index(Request $request)
    {
        $roles = Rol::when($request->filled('search'), fn ($query) => $query->where('nombre_rol', 'like', '%'.$request->input('search').'%'))->paginate(15)->withQueryString();

        return view('roles.index', compact('roles'));
    }

    public function create()
    {
        return view('roles.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre_rol' => ['required', 'string', 'max:80'],
        ]);

        if ($this->esRolDelSistema($validated['nombre_rol'])) {
            return back()->withErrors(['nombre_rol' => 'Ese nombre está reservado para un rol del sistema.'])->withInput();
        }

        if (Rol::whereRaw('LOWER(TRIM(nombre_rol)) = ?', [mb_strtolower(trim($validated['nombre_rol']))])->exists()) {
            return back()->withErrors(['nombre_rol' => 'Ese rol ya existe.'])->withInput();
        }

        Rol::create($validated);

        return redirect()->route('roles.index')->with('success', 'Rol creado correctamente.');
    }

    public function show(string $id)
    {
        $rol = Rol::findOrFail($id);

        return view('roles.show', compact('rol'));
    }

    public function edit(string $id)
    {
        $rol = Rol::findOrFail($id);

        return view('roles.edit', compact('rol'));
    }

    public function update(Request $request, string $id)
    {
        $rol = Rol::findOrFail($id);

        $validated = $request->validate([
            'nombre_rol' => ['required', 'string', 'max:80'],
        ]);

        if ($this->esRolDelSistema($validated['nombre_rol'])) {
            return back()->withErrors(['nombre_rol' => 'Ese nombre está reservado para un rol del sistema.'])->withInput();
        }

        if (User::query()->where(function ($query) use ($rol): void {
            $query->whereRaw('LOWER(TRIM(role)) = ?', [mb_strtolower($rol->nombre_rol)])
                ->orWhereRaw('LOWER(TRIM(nom_rol)) = ?', [mb_strtolower($rol->nombre_rol)]);
        })->exists()) {
            return back()->with('error', 'No se puede renombrar un rol que tiene usuarios asociados.');
        }
        if (Rol::where('id_rol', '<>', $rol->id_rol)->whereRaw('LOWER(TRIM(nombre_rol)) = ?', [mb_strtolower(trim($validated['nombre_rol']))])->exists()) {
            return back()->withErrors(['nombre_rol' => 'Ese rol ya existe.'])->withInput();
        }

        $rol->update($validated);

        return redirect()->route('roles.index')->with('success', 'Rol actualizado correctamente.');
    }

    public function destroy(string $id)
    {
        $rol = Rol::findOrFail($id);
        if (User::query()->where(function ($query) use ($rol): void {
            $query->whereRaw('LOWER(TRIM(role)) = ?', [mb_strtolower($rol->nombre_rol)])
                ->orWhereRaw('LOWER(TRIM(nom_rol)) = ?', [mb_strtolower($rol->nombre_rol)]);
        })->exists()) {
            return back()->with('error', 'No se puede eliminar un rol que tiene usuarios asociados.');
        }
        $rol->delete();

        return redirect()->route('roles.index')->with('success', 'Rol eliminado correctamente.');
    }

    private function esRolDelSistema(string $nombre): bool
    {
        return in_array(mb_strtolower(trim($nombre)), ['administrador', 'administrativo', 'profesor', 'estudiante'], true);
    }
}
