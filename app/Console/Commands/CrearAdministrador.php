<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CrearAdministrador extends Command
{
    protected $signature = 'app:crear-administrador
        {name? : Nombre de usuario del administrador}
        {email? : Correo electrónico del administrador}
        {password? : Contraseña; si se omite se solicita de forma oculta}';

    protected $description = 'Crea el primer administrador del portal';

    public function handle(): int
    {
        $name = (string) ($this->argument('name') ?: $this->ask('Nombre de usuario'));
        $email = (string) ($this->argument('email') ?: $this->ask('Correo electrónico'));
        $password = (string) ($this->argument('password') ?: $this->secret('Contraseña'));

        $validator = Validator::make(compact('name', 'email', 'password'), [
            'name' => ['required', 'string', 'max:30', 'unique:users,name'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(10)->letters()->numbers()],
        ], [
            'name.unique' => 'Ese nombre de usuario ya existe.',
            'email.unique' => 'Ese correo ya existe.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'Administrador',
            'nom_rol' => 'Administrador',
            'status' => 'Activo',
            'estado' => 'Activo',
        ]);

        $this->info("Administrador creado con ID {$user->getKey()}.");

        return self::SUCCESS;
    }
}
