<?php

namespace App\Http\Controllers\Administrativo;

use App\Http\Controllers\Controller;
use App\Models\User;

class PanelController extends Controller
{
    public function dashboard()
    {
        return view('administrativo.dashboard', [
            'totalUsuarios' => User::managedAccounts()->count(),
            'totalProfesores' => $this->countByRole('Profesor'),
            'totalEstudiantes' => $this->countByRole('Estudiante'),
            'usuariosRecientes' => User::managedAccounts()->latest('id_users')->limit(6)->get(),
        ]);
    }

    private function countByRole(string $role): int
    {
        $normalizedRole = strtolower(trim($role));

        return User::managedAccounts()->where(function ($query) use ($normalizedRole) {
            $query->whereRaw('LOWER(TRIM(COALESCE(role, \'\'))) = ?', [$normalizedRole])
                ->orWhereRaw('LOWER(TRIM(COALESCE(nom_rol, \'\'))) = ?', [$normalizedRole]);
        })->count();
    }
}
