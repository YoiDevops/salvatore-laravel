<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nota_actividad', function (Blueprint $table): void {
            $table->increments('id_nota_actividad');
            $table->unsignedInteger('id_actividad');
            $table->unsignedInteger('id_estudiante');
            $table->decimal('nota', 4, 2);
            $table->text('observacion')->nullable();
            $table->timestamps();

            $table->foreign('id_actividad')->references('id_actividad')->on('actividad')->cascadeOnDelete();
            $table->foreign('id_estudiante')->references('id_estudiante')->on('estudiante')->cascadeOnDelete();
            $table->unique(['id_actividad', 'id_estudiante'], 'nota_actividad_actividad_estudiante_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nota_actividad');
    }
};
