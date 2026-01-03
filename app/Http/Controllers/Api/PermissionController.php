<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpFoundation\Response;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Illuminate\Validation\Rule;

class PermissionController extends Controller
{
    /**
     * Listar todos los permisos.
     */
    public function index(Request $request)
    {
        if (!$request->user()->hasRole('Admin')) {
            throw UnauthorizedException::forRoles(['Admin']);
        }

        $permissions = Permission::select('id', 'name', 'guard_name')->get();
        return response()->json($permissions);
    }

    /**
     * Crear un nuevo permiso.
     */
    public function store(Request $request)
    {
        if (!$request->user()->hasRole('Admin')) {
            throw UnauthorizedException::forRoles(['Admin']);
        }

        $validated = $request->validate([
            'name' => 'required|string|unique:permissions,name|max:255',
        ]);

        $permission = Permission::create([
            'name' => $validated['name'],
            'guard_name' => 'web' 
        ]);

        return response()->json([
            'message' => 'Permiso creado con éxito.',
            'permission' => $permission
        ], Response::HTTP_CREATED);
    }

    /**
     * Eliminar un permiso.
     */
    public function destroy(Request $request, $id)
    {
        if (!$request->user()->hasRole('Admin')) {
            throw UnauthorizedException::forRoles(['Admin']);
        }

        $permission = Permission::find($id);

        if (!$permission) {
            return response()->json(['message' => 'Permiso no encontrado.'], 404);
        }

        // Importante: Spatie maneja la desvinculación de roles automáticamente al borrar
        $permission->delete();

        return response()->noContent();
    }
}
