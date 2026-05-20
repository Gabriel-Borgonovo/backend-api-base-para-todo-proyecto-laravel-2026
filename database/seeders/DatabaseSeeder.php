<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    //use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
   public function run(): void
    {
        // 1. Crear Roles (guardamos el de Admin en una variable)
        $adminRole = \Spatie\Permission\Models\Role::create(['name' => 'Admin']);
        \Spatie\Permission\Models\Role::create(['name' => 'Editor']);
        \Spatie\Permission\Models\Role::create(['name' => 'Visitante']);

        // 2. Crear tu usuario administrador MANUALMENTE
        $user = \App\Models\User::create([
            'name' => 'Gabriel',
            'email' => 'gabriel@gmail.com',
            'password' => bcrypt('12345678'),
            'email_verified_at' => now(),
        ]);

        // 3. ASIGNAR EL ROL (Paso clave)
        $user->assignRole($adminRole);

        $this->call([
            CategorySeeder::class,
        ]);
    }
}
