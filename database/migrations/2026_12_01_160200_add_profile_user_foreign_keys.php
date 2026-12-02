<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('estudiante') && Schema::hasColumn('estudiante', 'id_usuario')) {
            $orphans = DB::table('estudiante')->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))->from('users')->whereColumn('users.id_users', 'estudiante.id_usuario');
            })->pluck('id_estudiante')->all();
            if ($orphans !== []) {
                throw new RuntimeException('No se puede agregar la FK de estudiante.id_usuario; huérfanos: '.implode(', ', $orphans));
            }
            if (! $this->hasForeignKey('estudiante', 'id_usuario')) {
                Schema::table('estudiante', function (Blueprint $table): void {
                    $table->foreign('id_usuario')->references('id_users')->on('users')->restrictOnDelete();
                });
            }
        }

        if (Schema::hasTable('profesor') && Schema::hasColumn('profesor', 'id_usuario')) {
            $orphans = DB::table('profesor')->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))->from('users')->whereColumn('users.id_users', 'profesor.id_usuario');
            })->pluck('id_profesor')->all();
            if ($orphans !== []) {
                throw new RuntimeException('No se puede agregar la FK de profesor.id_usuario; huérfanos: '.implode(', ', $orphans));
            }
            if (! $this->hasForeignKey('profesor', 'id_usuario')) {
                Schema::table('profesor', function (Blueprint $table): void {
                    $table->foreign('id_usuario')->references('id_users')->on('users')->restrictOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('estudiante') && $this->hasForeignKey('estudiante', 'id_usuario')) {
            Schema::table('estudiante', fn (Blueprint $table) => $table->dropForeign(['id_usuario']));
        }
        if (Schema::hasTable('profesor') && $this->hasForeignKey('profesor', 'id_usuario')) {
            Schema::table('profesor', fn (Blueprint $table) => $table->dropForeign(['id_usuario']));
        }
    }

    private function hasForeignKey(string $table, string $column): bool
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            $foreignKeys = DB::select("PRAGMA foreign_key_list('".$table."')");
            foreach ($foreignKeys as $foreignKey) {
                if (($foreignKey->from ?? null) === $column) {
                    return true;
                }
            }

            return false;
        }
        $database = DB::getDatabaseName();
        $rows = DB::select(
            'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$database, $table, $column],
        );

        return count($rows) > 0;
    }
};
