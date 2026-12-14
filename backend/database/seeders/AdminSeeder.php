<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('INITIAL_ADMIN_EMAIL');
        $password = env('INITIAL_ADMIN_PASSWORD');

        if (!$email && !$password) {
            $this->command?->warn('No se creó el administrador inicial: configura INITIAL_ADMIN_EMAIL e INITIAL_ADMIN_PASSWORD.');
            return;
        }

        if (!$email || !$password || strlen($password) < 12) {
            throw new \RuntimeException('Configura un correo y una contraseña inicial de al menos 12 caracteres.');
        }

        User::firstOrCreate(
            ['email' => $email],
            [
                'name' => env('INITIAL_ADMIN_NAME', 'Administrador'),
                'password' => Hash::make($password),
                'rol' => 'admin',
                'activo' => true,
                'email_verified_at' => now(),
            ]
        );

        $this->command?->info('Administrador inicial configurado.');
    }
}
