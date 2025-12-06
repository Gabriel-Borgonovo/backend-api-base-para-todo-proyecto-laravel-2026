<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Exceptions\UnauthorizedException; // ⬅️ ¡Importante!

class UserController extends Controller
{
    /**
     * 1. Listar Usuarios con sus Roles
     * React usará esto para llenar la tabla principal de usuarios.
     * Muestra una lista de usuarios (solo para administradores).
     */
    public function index(Request $request)
    {
        // 1. Verificar el rol en el controlador
        if (!$request->user()->hasRole('Admin')) {
            // 2. Lanzar la excepción de Spatie manualmente.
            // Esto asegura que tu lógica en bootstrap/app.php la capture correctamente.
            throw UnauthorizedException::forRoles(['Admin']);
        }
        
        // --- Lógica de negocio (Solo si el usuario es 'admin') ---
        $users = User::with('roles')->get();
        
        return response()->json([
            'status' => true,
            'users' => $users
        ]);
    }


    /**
     * 2. Listar todos los Roles disponibles
     * React usará esto para llenar los <select> o checkboxes para asignar roles.
     */
   public function getRoles(Request $request)
    {
        //VERIFICACIÓN DE ROL: SOLO ADMIN
        if (!$request->user()->hasRole('Admin')) {
            throw UnauthorizedException::forRoles(['Admin']);
        }
        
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
        //VERIFICACIÓN DE ROL: SOLO ADMIN
        if (!$request->user()->hasRole('Admin')) {
            throw UnauthorizedException::forRoles(['Admin']);
        }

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
        $user->syncRoles($request->roles);

        return response()->json([
            'status' => true,
            'message' => 'Roles actualizados correctamente',
            'user' => $user->load('roles') // Devolvemos el usuario actualizado
        ], 200);
    }



    /**
     * [DELETE /admin/users/{user}] Elimina un usuario (CRUD).
     * Usa Route Model Binding para inyectar la instancia de User.
     */
    public function destroyUser(Request $request, User $user)
    {
        //VERIFICACIÓN DE ROL: SOLO ADMIN
        if (!$request->user()->hasRole('Admin')) {
            throw UnauthorizedException::forRoles(['Admin']);
        }

        // 1. 🛡️ Guardrail: Evitar que un administrador se elimine a sí mismo
        if (Auth::check() && Auth::id() === $user->id) {
            return response()->json([
                'message' => 'Prohibido: No puedes eliminar tu propia cuenta de administrador.',
            ], 403); // 403 Forbidden
        }

        // 2. Ejecutar la eliminación
        $user->delete();

        // 3. Respuesta RESTful estándar para eliminación exitosa (204 No Content)
        return response()->noContent();
    }

}
