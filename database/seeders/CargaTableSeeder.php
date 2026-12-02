<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CargaTableSeeder extends Seeder
{
    public function run(): void
    {
        $cargas = [];

        for ($id = 1; $id <= 20; $id++) {
            $cargas[] = [
                'id_curso' => $id,
                'id_asignatura' => $id,
                'id_profesor' => $id,
                'intensidad_horaria' => null,
            ];
        }

        DB::table('carga_academica')->upsert(
            $cargas,
            ['id_curso', 'id_asignatura', 'id_profesor'],
            ['intensidad_horaria'],
        );
    }
}
