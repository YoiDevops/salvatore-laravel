<?php

namespace App\Services\Cuentas;

use App\Models\Auditoria;
use App\Models\Profesor\Profesor;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CrearProfesor
{
    /** @param array<string, mixed> $data */
    public function create(array $data): Profesor
    {
        return DB::transaction(function () use ($data): Profesor {
            $estado = $data['estado_profesor'] ?? 'Activo';
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'Profesor',
                'nom_rol' => 'Profesor',
                'status' => $estado === 'Activo' ? 'Activo' : 'Inactivo',
                'estado' => $estado === 'Activo' ? 'Activo' : 'Inactivo',
            ]);

            $profesor = Profesor::create([
                ...$data,
                'id_usuario' => $user->id_users,
                'estado_profesor' => $estado,
            ]);

            Auditoria::registrar('crear', 'profesor', $profesor->id_profesor, [
                'id_usuario' => $user->id_users,
            ]);

            return $profesor;
        });
    }
}
