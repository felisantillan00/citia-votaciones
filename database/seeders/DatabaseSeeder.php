<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Crea (o actualiza) el usuario administrador a partir de ADMIN_EMAIL / ADMIN_PASSWORD.
     * Es idempotente: se puede ejecutar en cada despliegue.
     */
    public function run(): void
    {
        $cfg = config('app.admin');
        $email = $cfg['email'];
        if (empty($cfg['password'])) {
            $this->command?->warn('ADMIN_PASSWORD vacío: no se crea el administrador.');

            return;
        }

        $admin = User::firstOrNew(['email' => $email]);
        if (! $admin->exists) {
            $admin->fill([
                'name' => $cfg['name'],
                'password' => $cfg['password'],
                'rol' => User::ROL_ADMIN,
                'activo' => true,
            ])->save();
            $this->command?->info("Administrador creado: {$email}");
        }
    }
}
