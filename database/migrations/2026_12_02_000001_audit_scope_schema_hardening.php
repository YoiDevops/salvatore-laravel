<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('solicitudes')) {
            Schema::table('solicitudes', function (Blueprint $table): void {
                if (! Schema::hasColumn('solicitudes', 'acepta_tratamiento_datos_at')) {
                    $table->timestamp('acepta_tratamiento_datos_at')->nullable();
                }
                if (! Schema::hasColumn('solicitudes', 'acepta_tratamiento_datos_ip')) {
                    $table->string('acepta_tratamiento_datos_ip', 45)->nullable();
                }
            });
        }

        if (Schema::hasTable('curso') && Schema::hasColumn('curso', 'cupo_maximo')) {
            foreach (DB::table('curso')->get(['id_curso', 'cupo_maximo']) as $curso) {
                $value = trim((string) $curso->cupo_maximo);
                if ($value !== '' && ! ctype_digit($value)) {
                    DB::table('curso')->where('id_curso', $curso->id_curso)->update(['cupo_maximo' => null]);
                    echo "Aviso: cupo_maximo no numérico en curso {$curso->id_curso}; se convirtió a NULL.\n";
                }
            }
            Schema::table('curso', fn (Blueprint $table) => $table->unsignedSmallInteger('cupo_maximo')->nullable()->change());
        }

        if (Schema::hasTable('escala_valoracion')) {
            Schema::table('escala_valoracion', function (Blueprint $table): void {
                $table->decimal('nota_minima', 4, 2)->change();
                $table->decimal('nota_maxima', 4, 2)->change();
            });
            foreach (DB::table('escala_valoracion')->select('nombre_desempeno')->distinct()->pluck('nombre_desempeno') as $name) {
                $ids = DB::table('escala_valoracion')->where('nombre_desempeno', $name)->orderBy('id_escala')->pluck('id_escala');
                $canonical = $ids->first();
                foreach ($ids->skip(1) as $duplicate) {
                    if (Schema::hasTable('calificacion')) {
                        DB::table('calificacion')->where('id_escala', $duplicate)->update(['id_escala' => $canonical]);
                    }
                    if (Schema::hasTable('indicador_logro')) {
                        DB::table('indicador_logro')->where('id_escala', $duplicate)->update(['id_escala' => $canonical]);
                    }
                    DB::table('escala_valoracion')->where('id_escala', $duplicate)->delete();
                }
            }
        }

        if (Schema::hasTable('calificacion')) {
            if (! Schema::hasColumn('calificacion', 'id_profesor')) {
                Schema::table('calificacion', fn (Blueprint $table) => $table->unsignedInteger('id_profesor')->nullable()->index());
            }
            if (! $this->hasForeignKey('calificacion', 'id_profesor') && Schema::hasTable('profesor')) {
                Schema::table('calificacion', fn (Blueprint $table) => $table->foreign('id_profesor')->references('id_profesor')->on('profesor')->restrictOnDelete());
            }
            if (! $this->hasForeignKey('calificacion', 'id_estudiante')) {
                Schema::table('calificacion', fn (Blueprint $table) => $table->foreign('id_estudiante')->references('id_estudiante')->on('estudiante')->restrictOnDelete());
            }
        }

        if (! Schema::hasTable('calificacion_historial')) {
            Schema::create('calificacion_historial', function (Blueprint $table): void {
                $table->id('id_historial');
                $table->unsignedInteger('id_calificacion');
                $table->decimal('nota_anterior', 4, 2)->nullable();
                $table->decimal('nota_nueva', 4, 2);
                $table->unsignedInteger('id_usuario')->nullable();
                $table->timestamp('fecha')->useCurrent();
                $table->foreign('id_calificacion')->references('id_calificacion')->on('calificacion')->cascadeOnDelete();
                $table->foreign('id_usuario')->references('id_users')->on('users')->nullOnDelete();
            });
        }

        if (Schema::hasTable('carga_academica')) {
            $duplicates = DB::table('carga_academica')
                ->select('id_curso', 'id_asignatura', DB::raw('COUNT(*) as total'))
                ->groupBy('id_curso', 'id_asignatura')
                ->having('total', '>', 1)
                ->get();
            if ($duplicates->isNotEmpty()) {
                throw new RuntimeException('Cargas duplicadas para curso/asignatura: '.$duplicates->map(fn ($row) => "{$row->id_curso}/{$row->id_asignatura}")->implode(', '));
            }
            if (! $this->hasIndex('carga_academica', ['id_curso', 'id_asignatura'])) {
                Schema::table('carga_academica', fn (Blueprint $table) => $table->unique(['id_curso', 'id_asignatura']));
            }
        }

        $this->addUnique('curso', ['id_sede', 'id_grado', 'ano_lectivo'], 'curso_sede_grado_ano_unique');
        $this->addUnique('asignatura', ['id_area', 'nombre_asignatura'], 'asignatura_area_nombre_unique');
        $this->addUnique('indicador_logro', ['id_asignatura', 'id_periodo', 'codigo_logro'], 'indicador_codigo_unique');
    }

    public function down(): void
    {
        Schema::dropIfExists('calificacion_historial');
    }

    private function addUnique(string $table, array $columns, string $name): void
    {
        if (! Schema::hasTable($table) || $this->hasIndex($table, $columns)) {
            return;
        }

        $duplicates = DB::table($table)->select($columns)->selectRaw('COUNT(*) as total')->groupBy($columns)->having('total', '>', 1)->get();
        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException("Datos duplicados en {$table}: ".json_encode($duplicates->all(), JSON_UNESCAPED_UNICODE));
        }

        Schema::table($table, fn (Blueprint $blueprint) => $blueprint->unique($columns, $name));
    }

    private function hasIndex(string $table, array $columns): bool
    {
        if (DB::getDriverName() === 'sqlite') {
            foreach (DB::select("PRAGMA index_list('{$table}')") as $index) {
                foreach (DB::select("PRAGMA index_info('{$index->name}')") as $info) {
                    $indexed[$index->name][] = $info->name;
                }
            }
            foreach ($indexed ?? [] as $indexedColumns) {
                if ($indexedColumns === $columns) {
                    return true;
                }
            }

            return false;
        }

        $rows = DB::select('SELECT INDEX_NAME, COLUMN_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? ORDER BY INDEX_NAME, SEQ_IN_INDEX', [DB::getDatabaseName(), $table]);
        $indexes = [];
        foreach ($rows as $row) {
            $indexes[$row->INDEX_NAME][] = $row->COLUMN_NAME;
        }

        return in_array($columns, array_values($indexes), true);
    }

    private function hasForeignKey(string $table, string $column): bool
    {
        if (DB::getDriverName() === 'sqlite') {
            return collect(DB::select("PRAGMA foreign_key_list('{$table}')"))->contains(fn ($foreignKey) => ($foreignKey->from ?? null) === $column);
        }

        return DB::table('information_schema.KEY_COLUMN_USAGE')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', $table)
            ->where('COLUMN_NAME', $column)
            ->exists();
    }
};
