<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calificacion', function (Blueprint $table): void {
            $table->boolean('es_derivada')->default(false)->after('nota');
        });
    }

    public function down(): void
    {
        Schema::table('calificacion', function (Blueprint $table): void {
            $table->dropColumn('es_derivada');
        });
    }
};
