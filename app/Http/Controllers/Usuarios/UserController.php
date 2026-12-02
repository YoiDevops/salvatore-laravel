<?php

namespace App\Http\Controllers\Usuarios;

use App\Concerns\PasswordValidationRules;
use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Estudiante\Acudiente;
use App\Models\Estudiante\CaracterizacionDiscapacidad;
use App\Models\Estudiante\Estudiante;
use App\Models\User;
use App\Models\Usuarios\Rol;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    use PasswordValidationRules;

    public function index(Request $request)
    {
        $query = User::query();

        if ($search = $request->input('search')) {
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('filter')) {
            $query->where('status', $request->input('filter'));
        }

        if ($request->filled('role') && in_array($request->input('role'), $this->allowedRoles(), true)) {
            $role = $request->input('role');
            $query->where(function ($query) use ($role) {
                $query->whereRaw('TRIM(role) = ?', [$role])
                    ->orWhereRaw('TRIM(nom_rol) = ?', [$role]);
            });
        }

        $usuarios = $query->paginate(10)->withQueryString();

        return view($this->viewPath('index'), [
            'usuarios' => $usuarios,
            'rolesPermitidos' => $this->allowedRoles(),
        ]);
    }

    public function create()
    {
        $roles = collect($this->allowedRoles())
            ->map(fn (string $role) => (object) ['nombre_rol' => $role]);
        $rolInicial = request()->input('role');
        $rolInicial = in_array($rolInicial, $this->allowedRoles(), true) ? $rolInicial : null;

        return view($this->viewPath('create'), compact('roles', 'rolInicial'));
    }

    public function show($id)
    {
        $usuario = User::findOrFail($id);

        return view($this->viewPath('show'), compact('usuario'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:30|unique:users,name',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => $this->passwordRules(),
            'role' => ['required', 'string', Rule::in($this->allowedRoles())],
            'status' => ['required', Rule::in(['Activo', 'Inactivo'])],
        ]);

        $usuario = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'nom_rol' => $validated['role'],
            'status' => $validated['status'],
            'estado' => $validated['status'],
        ]);
        Auditoria::registrar('crear', 'usuario', $usuario->id_users, ['role' => $usuario->effective_role]);

        return redirect()->route($this->routeName('index'))->with('success', 'Usuario creado exitosamente.');
    }

    public function edit($id)
    {
        $usuario = User::findOrFail($id);
        $roles = collect($this->allowedRoles())
            ->map(fn (string $role) => (object) ['nombre_rol' => $role]);

        return view($this->viewPath('edit'), compact('usuario', 'roles'));
    }

    public function update(Request $request, $id)
    {
        $usuario = User::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:30', Rule::unique('users', 'name')->ignore($usuario->id_users, 'id_users')],
            'email' => 'required|string|email|max:255|unique:users,email,'.$id.',id_users',
            'password' => $this->nullablePasswordRules(),
            'role' => ['required', 'string', Rule::in($this->allowedRoles())],
            'status' => ['required', Rule::in(['Activo', 'Inactivo'])],
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'nom_rol' => $validated['role'],
            'status' => $validated['status'],
            'estado' => $validated['status'],
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->input('password'));
        }

        $usuario->update($data);
        if ($usuario->profesor) {
            if ($validated['status'] === 'Inactivo' && $usuario->profesor->estado_profesor === 'Activo') {
                $usuario->profesor->update(['estado_profesor' => 'Inactivo']);
            } elseif ($usuario->profesor->estado_profesor === 'Inactivo') {
                $usuario->profesor->update(['estado_profesor' => 'Activo']);
            }
        }
        if ($usuario->estudiante) {
            if ($validated['status'] === 'Inactivo' && $usuario->estudiante->estado_estudiante === 'Activo') {
                $usuario->estudiante->update(['estado_estudiante' => 'Suspendido']);
            } elseif ($usuario->estudiante->estado_estudiante === 'Suspendido') {
                $usuario->estudiante->update(['estado_estudiante' => 'Activo']);
            }
        }
        Auditoria::registrar('actualizar', 'usuario', $usuario->id_users, ['role' => $usuario->effective_role]);

        return redirect()->route($this->routeName('index'))->with('success', 'Usuario actualizado exitosamente.');
    }

    public function destroy($id)
    {
        $usuario = User::findOrFail($id);
        if ($usuario->estudiante?->calificaciones()->exists()) {
            return back()->with('error', 'No se puede eliminar la cuenta porque el estudiante tiene calificaciones. Inactiva la cuenta en su lugar.');
        }
        if ($usuario->profesor?->cargas()->exists()) {
            return back()->with('error', 'No se puede eliminar la cuenta porque el profesor tiene cargas académicas. Inactiva la cuenta en su lugar.');
        }
        DB::transaction(function () use ($usuario): void {
            $estudiante = $usuario->estudiante()->first();
            $profesor = $usuario->profesor()->first();
            if ($estudiante) {
                $idAcudiente = $estudiante->id_acudiente;
                $idCaracterizacion = $estudiante->id_caracterizacion;
                $estudiante->delete();
                if ($idAcudiente && ! Estudiante::where('id_acudiente', $idAcudiente)->exists()) {
                    Acudiente::whereKey($idAcudiente)->delete();
                }
                if ($idCaracterizacion && ! Estudiante::where('id_caracterizacion', $idCaracterizacion)->exists()) {
                    CaracterizacionDiscapacidad::whereKey($idCaracterizacion)->delete();
                }
            }
            $profesor?->delete();
            $usuario->delete();
        });
        Auditoria::registrar('eliminar', 'usuario', (int) $id, ['message' => 'Cuenta eliminada']);

        return redirect()->route($this->routeName('index'))->with('success', 'Usuario eliminado exitosamente.');
    }

    public function updatePassword(Request $request, $id)
    {
        $validated = $request->validate([
            'password' => [...$this->passwordRules(), 'confirmed'],
        ]);

        User::findOrFail($id)->update([
            'password' => Hash::make($validated['password']),
        ]);
        Auditoria::registrar('cambio_contrasena', 'usuario', (int) $id, []);

        return redirect()->route($this->routeName('index'))->with('success', 'Contraseña actualizada exitosamente.');
    }

    private function allowedRoles(): array
    {
        return Rol::query()->orderBy('nombre_rol')->pluck('nombre_rol')
            ->map(fn (string $role) => trim($role))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function viewPath(string $view): string
    {
        return 'administrador.usuarios.'.$view;
    }

    private function routeName(string $route): string
    {
        return 'usuarios.'.$route;
    }
}
