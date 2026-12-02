<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EscalaValoracionTableSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $canonical = [];
            foreach ([
                ['Bajo', 1.00, 2.99, 'Presenta dificultades persistentes en los procesos de aprendizaje.'],
                ['Basico', 3.00, 3.99, 'Consigue desarrollar las competencias mínimas esperadas.'],
                ['Alto', 4.00, 4.59, 'Alcanza los objetivos propuestos con apoyo ocasional.'],
                ['Superior', 4.60, 5.00, 'Demuestra un dominio completo y autónomo.'],
            ] as $index => [$name, $minimum, $maximum, $definition]) {
                $existing = DB::table('escala_valoracion')->where('nombre_desempeno', $name)->orderBy('id_escala')->first();
                $id = $existing?->id_escala ?? DB::table('escala_valoracion')->insertGetId([
                    'nombre_desempeno' => $name,
                    'nota_minima' => $minimum,
                    'nota_maxima' => $maximum,
                    'definicion_escala' => $definition,
                ]);
                $canonical[$name] = $id;
                DB::table('escala_valoracion')->where('id_escala', $id)->update([
                    'nota_minima' => $minimum,
                    'nota_maxima' => $maximum,
                    'definicion_escala' => $definition,
                ]);
            }

            foreach (DB::table('escala_valoracion')->whereNotIn('id_escala', array_values($canonical))->get(['id_escala', 'nombre_desempeno']) as $duplicate) {
                $target = $canonical[$duplicate->nombre_desempeno] ?? null;
                if (! $target) {
                    continue;
                }
                DB::table('calificacion')->where('id_escala', $duplicate->id_escala)->update(['id_escala' => $target]);
                DB::table('indicador_logro')->where('id_escala', $duplicate->id_escala)->update(['id_escala' => $target]);
                DB::table('escala_valoracion')->where('id_escala', $duplicate->id_escala)->delete();
            }
        });
    }
}
