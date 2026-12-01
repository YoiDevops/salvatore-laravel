<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class GradoTableSeeder extends Seeder
{
    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {

        \DB::table('grado')->delete();

        \DB::table('grado')->insert([
            0 => [
                'id_grado' => 1,
                'nombre_grado' => 'Primero A',
            ],
            1 => [
                'id_grado' => 2,
                'nombre_grado' => 'Primero B',
            ],
            2 => [
                'id_grado' => 3,
                'nombre_grado' => 'Primero C',
            ],
            3 => [
                'id_grado' => 4,
                'nombre_grado' => 'Segundo A',
            ],
            4 => [
                'id_grado' => 5,
                'nombre_grado' => 'Segundo B',
            ],
            5 => [
                'id_grado' => 6,
                'nombre_grado' => 'Segundo C',
            ],
            6 => [
                'id_grado' => 7,
                'nombre_grado' => 'Tercero A',
            ],
            7 => [
                'id_grado' => 8,
                'nombre_grado' => 'Tercero B',
            ],
            8 => [
                'id_grado' => 9,
                'nombre_grado' => 'Tercero C',
            ],
            9 => [
                'id_grado' => 10,
                'nombre_grado' => 'Cuarto A',
            ],
            10 => [
                'id_grado' => 11,
                'nombre_grado' => 'Cuarto B',
            ],
            11 => [
                'id_grado' => 12,
                'nombre_grado' => 'Cuarto C',
            ],
            12 => [
                'id_grado' => 13,
                'nombre_grado' => 'Quinto A',
            ],
            13 => [
                'id_grado' => 14,
                'nombre_grado' => 'Quinto B',
            ],
            14 => [
                'id_grado' => 15,
                'nombre_grado' => 'Quinto C',
            ],
            15 => [
                'id_grado' => 16,
                'nombre_grado' => 'Transición A',
            ],
            16 => [
                'id_grado' => 17,
                'nombre_grado' => 'Transición B',
            ],
            17 => [
                'id_grado' => 18,
                'nombre_grado' => 'Jardín A',
            ],
            18 => [
                'id_grado' => 19,
                'nombre_grado' => 'Jardín B',
            ],
            19 => [
                'id_grado' => 20,
                'nombre_grado' => 'Aceleración Primary',
            ],
        ]);

    }
}
