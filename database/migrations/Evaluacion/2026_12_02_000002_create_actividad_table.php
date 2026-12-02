<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('actividad', function (Blueprint $table): void {
            $table->increments('id_actividad');
            $table->unsignedInteger('id_carga');
            $table->unsignedInteger('id_periodo');
            $table->unsignedInteger('id_indicador');
            $table->string('nombre', 160);
            $table->text('descripcion')->nullable();
            $table->date('fecha')->nullable();
            $table->decimal('porcentaje', 5, 2);
            $table->timestamps();

            $table->foreign('id_carga')->references('id_carga')->on('carga_academica')->cascadeOnDelete();
            $table->foreign('id_periodo')->references('id_periodo')->on('periodo')->cascadeOnDelete();
            $table->foreign('id_indicador')->references('id_indicador')->on('indicador_logro')->cascadeOnDelete();
            $table->index(['id_carga', 'id_periodo'], 'actividad_carga_periodo_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('actividad');
    }
};
