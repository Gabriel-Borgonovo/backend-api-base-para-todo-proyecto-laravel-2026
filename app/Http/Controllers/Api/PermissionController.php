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

        $search = $request->query('search');

        $permissions = Permission::select('id', 'name', 'guard_name')
            ->when($search, function ($query, $search) {
                return $query->where('name', 'like', "%{$search}%")
                            ->orWhere('guard_name', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(7)
            ->withQueryString();

        // Si quieres estar 100% seguro de lo que envías:
        return response()->json([
            'data'         => $permissions->items(),
            'current_page' => $permissions->currentPage(),
            'last_page'    => $permissions->lastPage(),
            'total'        => $permissions->total(),
        ]);
    }

    public function listAll() 
    {
        // Devolvemos solo ID y Nombre, sin paginación
        return response()->json(Permission::select('id', 'name')->get());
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
     * Actualizar un permiso existente.
     */
    public function update(Request $request, $id)
    {
        if (!$request->user()->hasRole('Admin')) {
            throw UnauthorizedException::forRoles(['Admin']);
        }

        $permission = Permission::findOrFail($id);

        $validated = $request->validate([
            // Validamos que sea único pero ignoramos el ID del permiso actual
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('permissions', 'name')->ignore($permission->id),
            ],
        ]);

        $permission->update([
            'name' => $validated['name'],
        ]);

        return response()->json([
            'message' => 'Permiso actualizado con éxito.',
            'permission' => $permission
        ]);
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
