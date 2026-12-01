<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $users = DB::table('users')->get(['id_users', 'role', 'nom_rol', 'status', 'estado']);
        foreach ($users as $user) {
            $role = trim((string) ($user->role ?: $user->nom_rol));
            if ($role === '' || strtolower($role) === 'usuario') {
                $role = trim((string) $user->nom_rol);
            }
            $status = trim((string) ($user->status ?: $user->estado));
            if ($status === '') {
                $status = 'Activo';
            }
            DB::table('users')->where('id_users', $user->id_users)->update([
                'role' => $role !== '' ? $role : 'Usuario',
                'nom_rol' => $role !== '' ? $role : 'Usuario',
                'status' => $status,
                'estado' => $status,
            ]);
        }
    }

    public function down(): void {}
};
