<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('escala_valoracion', function (Blueprint $table): void {
            $table->decimal('nota_minima', 4, 2)->change();
            $table->decimal('nota_maxima', 4, 2)->change();
        });

        foreach ([
            'Bajo' => [1.00, 2.90],
            'Basico' => [3.00, 3.90],
            'Alto' => [4.00, 4.50],
            'Superior' => [4.60, 5.00],
        ] as $desempeno => [$minima, $maxima]) {
            DB::table('escala_valoracion')
                ->where('nombre_desempeno', $desempeno)
                ->update(['nota_minima' => $minima, 'nota_maxima' => $maxima]);
        }
    }

    public function down(): void
    {
        Schema::table('escala_valoracion', function (Blueprint $table): void {
            $table->decimal('nota_minima', 1, 0)->change();
            $table->decimal('nota_maxima', 5, 0)->change();
        });
    }
};
