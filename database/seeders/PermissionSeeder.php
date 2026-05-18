<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Limpiar caché de permisos (Recomendado por Spatie)
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Definir lista de permisos base
        $permissions = [
            // Gestión de Usuarios
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',

            // Gestión de Roles
            'roles.view',
            'roles.create',
            'roles.edit',
            'roles.delete',

            // Gestión de Permisos
            'permissions.view',
            'permissions.manage', // Un permiso general para crear/borrar
        ];

        foreach ($permissions as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web'
            ]);
        }

        // OPCIONAL: Asignar todos estos permisos al rol Admin automáticamente
        $adminRole = Role::where('name', 'Admin')->first();
        if ($adminRole) {
            $adminRole->syncPermissions(Permission::all());
        }
    }
}