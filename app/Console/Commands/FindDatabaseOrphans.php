<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FindDatabaseOrphans extends Command
{
    protected $signature = 'db:orphans';

    protected $description = 'Lista perfiles que no tienen una cuenta de usuario asociada';

    public function handle(): int
    {
        $found = false;
        foreach ([
            'estudiante' => 'id_estudiante',
            'profesor' => 'id_profesor',
        ] as $table => $key) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'id_usuario')) {
                continue;
            }

            $ids = DB::table($table)->whereNotExists(function ($query) use ($table): void {
                $query->select(DB::raw(1))->from('users')->whereColumn('users.id_users', "{$table}.id_usuario");
            })->pluck($key);

            if ($ids->isNotEmpty()) {
                $found = true;
                $this->warn("{$table}: ".implode(', ', $ids->all()));
            }
        }

        if (! $found) {
            $this->info('No se encontraron huérfanos en perfiles de estudiantes o profesores.');
        }

        return self::SUCCESS;
    }
}
