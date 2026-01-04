<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Exceptions\UnauthorizedException; // ⬅️ ¡Importante!
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * 1. Listar Usuarios con sus Roles
     * React usará esto para llenar la tabla principal de usuarios.
     * Muestra una lista de usuarios (solo para administradores).
     */
    public function index(Request $request)
    {
        // Seguridad
        if (!$request->user()->hasRole('Admin')) {
            throw UnauthorizedException::forRoles(['Admin']);
        }

        $search = $request->query('search');

        $users = User::with('roles:id,name') // Cargamos los roles de cada usuario
            ->select('id', 'name', 'email', 'created_at')
            ->when($search, function ($query, $search) {
                return $query->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(10);

        return response()->json([
            'data'         => $users->items(),
            'current_page' => $users->currentPage(),
            'last_page'    => $users->lastPage(),
            'total'        => $users->total(),
            'per_page'     => $users->perPage(),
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
     * 4. Crear un nuevo usuario y asignar roles
     */
    public function store(Request $request)
    {
        // Seguridad: Solo Admin
        if (!$request->user()->hasRole('Admin')) {
            throw UnauthorizedException::forRoles(['Admin']);
        }

        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'roles'    => 'required|array',
            'roles.*'  => 'exists:roles,name'
        ]);

        try {
            return DB::transaction(function () use ($request) {
                $user = User::create([
                    'name'     => $request->name,
                    'email'    => $request->email,
                    'password' => Hash::make($request->password),
                ]);

                // Sincronizar los roles seleccionados
                $user->syncRoles($request->roles);

                return response()->json([
                    'status'  => true,
                    'message' => 'Usuario creado exitosamente',
                    'user'    => $user->load('roles')
                ], 201);
            });
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error al crear el usuario'], 500);
        }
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

        // 1.Guardrail: Evitar que un administrador se elimine a sí mismo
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
