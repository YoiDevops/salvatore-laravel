<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CuentaPruebaProfesorSeeder extends Seeder
{
    public function run(): void
    {
        $usuario = DB::table('users')
            ->whereRaw('LOWER(TRIM(name)) = ?', ['yojhan'])
            ->where(function ($query): void {
                $query->whereRaw('LOWER(TRIM(role)) = ?', ['profesor'])
                    ->orWhereRaw('LOWER(TRIM(nom_rol)) = ?', ['profesor']);
            })
            ->first(['id_users', 'name', 'email']);

        if ($usuario === null) {
            return;
        }

        $profesorId = DB::table('profesor')
            ->where('id_usuario', $usuario->id_users)
            ->value('id_profesor');

        if ($profesorId === null) {
            $profesorId = DB::table('profesor')->insertGetId([
                'id_usuario' => $usuario->id_users,
                'tipo_documento' => 'CC',
                'documento_profesor' => 'TEST-'.$usuario->id_users,
                'nombres_profesor' => mb_convert_case($usuario->name, MB_CASE_TITLE, 'UTF-8'),
                'apellidos_profesor' => 'Cuenta de prueba',
                'correo_profesor' => $usuario->email,
                'tipo_contra' => 'Cuenta de prueba',
                'estado_profesor' => 'Activo',
            ]);
        }

        if (DB::table('curso')->where('id_curso', 1)->exists()
            && DB::table('asignatura')->where('id_asignatura', 1)->exists()) {
            DB::table('carga_academica')->updateOrInsert(
                [
                    'id_curso' => 1,
                    'id_asignatura' => 1,
                    'id_profesor' => $profesorId,
                ],
                ['intensidad_horaria' => null],
            );
        }
    }
}
