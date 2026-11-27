<?php

namespace Database\Seeders;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public const TEST_ADMIN_EMAIL = 'admin@example.com';

    /**
     * Creates a temporary administrator with a random password, printed once.
     *
     * Hand it to the real administrator: they log in with it, create their own
     * admin account in Panel → Usuarios, log in with that one and delete this
     * test admin. (An admin cannot delete themselves, so it must be done from
     * the new account.)
     */
    public function run(): void
    {
        if (User::where('email', self::TEST_ADMIN_EMAIL)->exists()) {
            $this->command?->warn('El administrador de prueba ya existe: no se ha modificado.');

            return;
        }

        $password = Str::password(16);

        User::create([
            'name' => 'Administrador de prueba',
            'email' => self::TEST_ADMIN_EMAIL,
            'password' => $password, // hashed by the User model
            'role' => RoleEnum::ADMIN->value,
        ]);

        $this->command?->info('Administrador de prueba creado: ' . self::TEST_ADMIN_EMAIL);
        $this->command?->warn("Contraseña (guárdala, no se volverá a mostrar): {$password}");
    }
}
