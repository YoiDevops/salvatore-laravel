<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class RehashLegacyPasswords extends Command
{
    protected $signature = 'users:rehash-legacy-passwords {--dry-run : Solo informa cuántas contraseñas encontraron}';

    protected $description = 'Convierte contraseñas legibles o desconocidas a hashes seguros';

    public function handle(): int
    {
        $count = 0;
        User::query()->whereNotNull('password')->chunkById(200, function ($users) use (&$count): void {
            foreach ($users as $user) {
                $stored = (string) $user->getRawOriginal('password');
                $unknown = true;
                try {
                    $unknown = Hash::info($stored)['algoName'] === 'unknown';
                } catch (\Throwable) {
                    $unknown = true;
                }
                if (! $unknown) {
                    continue;
                }
                $count++;
                if (! $this->option('dry-run')) {
                    $user->forceFill(['password' => Hash::make($stored)])->save();
                }
            }
        }, 'id_users');

        if ($this->option('dry-run')) {
            $this->info("Se encontraron {$count} contraseñas que requieren rehash. No se modificó ninguna.");
        } else {
            $this->info("Se convirtieron {$count} contraseñas a hash seguro.");
        }

        return self::SUCCESS;
    }
}
