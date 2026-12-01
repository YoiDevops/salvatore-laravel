<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('auditoria')) {
            Schema::create('auditoria', function (Blueprint $table): void {
                $table->increments('id_auditoria');
                $table->unsignedInteger('id_usuario')->nullable();
                $table->string('accion', 50);
                $table->string('entidad', 50);
                $table->unsignedBigInteger('id_entidad')->nullable();
                $table->json('detalle')->nullable();
                $table->string('ip', 45)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria');
    }
};
