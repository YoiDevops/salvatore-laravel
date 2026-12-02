<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('indicador_logro', function (Blueprint $table): void {
            $table->unsignedInteger('id_escala')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('indicador_logro', function (Blueprint $table): void {
            $table->unsignedInteger('id_escala')->nullable(false)->change();
        });
    }
};
