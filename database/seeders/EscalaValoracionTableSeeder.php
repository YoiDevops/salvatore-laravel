<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EscalaValoracionTableSeeder extends Seeder
{
    public function run(): void
    {
        // Estos rangos deben revisarse para que coincidan con el SIEE vigente del colegio.
        $levels = [
            'Bajo' => [
                'min' => 1.0,
                'max' => 2.9,
                'definition' => 'Presenta dificultades persistentes en los procesos de aprendizaje.',
            ],
            'Basico' => [
                'min' => 3.0,
                'max' => 3.9,
                'definition' => 'Consigue desarrollar las competencias mínimas de lectoescritura y cálculo.',
            ],
            'Alto' => [
                'min' => 4.0,
                'max' => 4.5,
                'definition' => 'Alcanza los objetivos propuestos con apoyo ocasional del docente.',
            ],
            'Superior' => [
                'min' => 4.6,
                'max' => 5.0,
                'definition' => 'Demuestra un dominio completo y autónomo de los conocimientos básicos.',
            ],
        ];
        $descriptions = [
            'Demuestra creatividad, liderazgo y autonomía en sus actividades.',
            'Cumple satisfactoriamente con la totalidad de los compromisos académicos.',
            'Supera las dificultades con ayuda del plan de mejoramiento.',
            'No alcanza las competencias mínimas esperadas para el grado.',
            'Muestra excelencia académica y convive pacíficamente con sus pares.',
            'Participa activamente en clase y entrega puntualmente las tareas.',
            'Muestra un desempeño regular que requiere refuerzo constante.',
            'Requiere acompañamiento permanente del acudiente y docentes.',
            'Aplica de manera destacada lo aprendido en contextos reales.',
            'Evidencia buen nivel de razonamiento y hábitos de estudio.',
            'Demuestra comprensión parcial de los contenidos del periodo.',
            'Muestra desinterés o serias limitaciones no recuperadas.',
            'Desempeño sobresaliente en pruebas saber e internas.',
            'Buen desempeño en evaluaciones escritas y orales.',
            'Logra pasar los criterios mínimos de evaluación institucional.',
            'Reprueba los indicadores mínimos del periodo académico.',
        ];
        $rows = [];

        for ($id = 1; $id <= 20; $id++) {
            $levelName = ['Superior', 'Alto', 'Basico', 'Bajo'][($id - 1) % 4];
            $level = $levels[$levelName];
            $rows[] = [
                'id_escala' => $id,
                'nombre_desempeno' => $levelName,
                'nota_minima' => $level['min'],
                'nota_maxima' => $level['max'],
                'definicion_escala' => $id <= 4 ? $level['definition'] : $descriptions[$id - 5],
            ];
        }

        DB::table('escala_valoracion')->upsert($rows, ['id_escala'], ['nombre_desempeno', 'nota_minima', 'nota_maxima', 'definicion_escala']);
    }
}
