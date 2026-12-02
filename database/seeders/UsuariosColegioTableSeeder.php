<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UsuariosColegioTableSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('No se permite ejecutar este seeder en producción.');
            /*
                $this->command?->error('No se permite ejecutar este seeder en producción.');

                return;
            */
        }

        $password = (string) env('SEED_DEFAULT_PASSWORD');
        if ($password === '') {
            throw new \RuntimeException('Define SEED_DEFAULT_PASSWORD antes de ejecutar los seeders de usuarios.');
        }

        $rows = [[
            'id_users' => 1,
            'name' => 'admin',
            'email' => 'admin@example.test',
            'role' => 'Administrador',
        ], [
            'id_users' => 2,
            'name' => 'administrativo',
            'email' => 'administrativo@example.test',
            'role' => 'Administrativo',
        ]];

        foreach (range(4, 23) as $id) {
            $rows[] = ['id_users' => $id, 'name' => "estudiante{$id}", 'email' => "estudiante{$id}@example.test", 'role' => 'Estudiante'];
        }
        foreach (range(24, 43) as $id) {
            $rows[] = ['id_users' => $id, 'name' => "profesor{$id}", 'email' => "profesor{$id}@example.test", 'role' => 'Profesor'];
        }

        DB::table('users')->upsert(array_map(static fn (array $row): array => [
            ...$row,
            'status' => 'Activo',
            'password' => Hash::make($password),
            'nom_rol' => $row['role'],
            'estado' => 'Activo',
        ], $rows), ['id_users'], ['name', 'email', 'role', 'status', 'password', 'nom_rol', 'estado']);
    }
}
