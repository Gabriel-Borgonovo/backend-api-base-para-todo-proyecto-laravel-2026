<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class UserRoleController extends Controller
{
    /**
     * 1. Listar Usuarios con sus Roles
     * React usará esto para llenar la tabla principal de usuarios.
     */
    public function index()
    {
        // Usamos 'with' para traer los roles en la misma consulta (Eager Loading)
        // Esto evita hacer mil consultas a la base de datos.
        $users = User::with('roles')->get();

        return response()->json([
            'status' => true,
            'users' => $users
        ], 200);
    }

    /**
     * 2. Listar todos los Roles disponibles
     * React usará esto para llenar los <select> o checkboxes para asignar roles.
     */
    public function getRoles()
    {
        $roles = Role::all();

        return response()->json([
            'status' => true,
            'roles' => $roles
        ], 200);
    }

    /**
     * 3. Asignar/Sincronizar Roles a un Usuario
     * Recibimos un ID de usuario y una lista de roles desde React.
     */
    public function assignRole(Request $request, $id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json(['message' => 'Usuario no encontrado'], 404);
        }

        // Validamos que nos envíen un array de roles, ej: ["admin", "editor"]
        $request->validate([
            'roles' => 'required|array',
            'roles.*' => 'exists:roles,name' // Validar que los roles existan
        ]);

        // syncRoles borra los roles anteriores y pone los nuevos.
        // Ideal para formularios de edición en React.
        $user->syncRoles($request->roles);

        return response()->json([
            'status' => true,
            'message' => 'Roles actualizados correctamente',
            'user' => $user->load('roles') // Devolvemos el usuario actualizado
        ], 200);
    }
}
