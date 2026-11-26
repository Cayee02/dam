<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = 'Crear un usuario administrador de forma segura para esta instalación';

    public function handle(): int
    {
        if (User::query()->where('role', UserRole::Admin->value)->exists()) {
            if (! $this->confirm('Ya existe al menos un administrador. ¿Crear otro?', false)) {
                $this->info('No se realizaron cambios.');

                return self::SUCCESS;
            }
        }

        $name = trim((string) $this->ask('Nombre del administrador'));
        $email = trim((string) $this->ask('Correo electrónico'));

        $validator = Validator::make(
            ['name' => $name, 'email' => $email],
            [
                'name' => ['required', 'string', 'max:100'],
                'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            ],
            [],
            [
                'name' => 'nombre',
                'email' => 'correo electrónico',
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $password = (string) $this->secret('Contraseña (mínimo 8 caracteres)');
        $confirmation = (string) $this->secret('Confirmar contraseña');

        $passwordValidator = Validator::make(
            ['password' => $password],
            ['password' => ['required', 'string', 'min:8']],
            [],
            ['password' => 'contraseña'],
        );

        if ($passwordValidator->fails()) {
            foreach ($passwordValidator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        if ($password !== $confirmation) {
            $this->error('Las contraseñas no coinciden.');

            return self::FAILURE;
        }

        $user = User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->newLine();
        $this->info('Administrador creado correctamente.');
        $this->line('Correo: '.$user->email);
        $this->line('Rol: '.$user->role->label());
        $this->warn('Guarda la contraseña en un lugar seguro. No está guardada en el repositorio.');

        return self::SUCCESS;
    }
}
