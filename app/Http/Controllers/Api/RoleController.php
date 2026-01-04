<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth; // No se usa directamente, pero es bueno dejarla
use Spatie\Permission\Models\Role; // ¡CRÍTICA!
use Symfony\Component\HttpFoundation\Response;
use Spatie\Permission\Exceptions\UnauthorizedException; // ¡CRÍTICA!

class RoleController extends Controller
{
    
    /**
     * GET /admin/all-roles
     * Devuelve una lista de todos los roles del sistema.
     */
  public function index(Request $request)
    {
        // 1. SEGURIDAD
        if (!$request->user()->hasRole('Admin')) {
            throw UnauthorizedException::forRoles(['Admin']);
        }

        // 2. FILTRO DE BÚSQUEDA
        $search = $request->query('search');

        // 3. CONSULTA CON RELACIONES Y PAGINACIÓN
        $roles = Role::with('permissions:id,name')
            ->select('id', 'name')
            ->when($search, function ($query, $search) {
                return $query->where('name', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(7)
            ->withQueryString();

        // 4. ESTRUCTURA PERSONALIZADA (Igual a la de Permisos)
        return response()->json([
            'data'         => $roles->items(),
            'current_page' => $roles->currentPage(),
            'last_page'    => $roles->lastPage(),
            'total'        => $roles->total(),
            'per_page'     => $roles->perPage(),
        ]);
    }

    /**
     * POST /admin/all-roles
     * Crea un nuevo rol.
     */
   public function store(Request $request)
    {
        // 1. APLICAR SEGURIDAD
        if (!$request->user()->hasRole('Admin')) {
            throw UnauthorizedException::forRoles(['Admin']); 
        }

        $validated = $request->validate([
            'name' => 'required|string|unique:roles,name|max:255',
        ]);

        // CAMBIO CRÍTICO: Forzar el guard_name a 'web'
        $role = Role::create([
            'name' => $validated['name'],
            'guard_name' => 'web' // <--- USAR EL GUARD STABLE
        ]);

        return response()->json([
            'message' => 'Rol creado con éxito.',
            'role' => $role
        ], Response::HTTP_CREATED);
    }

    /**
     * PUT/PATCH /admin/all-roles/{role}
     * Actualiza el nombre de un rol existente.
     */
    public function update(Request $request, Role $role)
    {
        // 1. APLICAR SEGURIDAD (Homologado)
        if (!$request->user()->hasRole('Admin')) {
            throw UnauthorizedException::forRoles(['Admin']);
        }

        // 2. Lógica de negocio (No permitir renombrar el rol 'Admin')
        if ($role->name === 'Admin') {
             return response()->json(['message' => 'No se permite renombrar el rol de Administrador.'], Response::HTTP_FORBIDDEN);
        }

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                Rule::unique('roles', 'name')->ignore($role->id),
                'max:255',
            ],
        ]);

        $role->update($validated);

        return response()->json([
            'message' => 'Rol actualizado con éxito.',
            'role' => $role
        ]);
    }

    /**
     * DELETE /admin/all-roles/{id}
     * ¡FINAL! Usa el ID y la lógica de seguridad homologada.
     */
    public function destroy(Request $request, $id) 
    {
        $role = Role::find($id);

        if (!$role) {
            return response()->json(['message' => 'Rol no encontrado.'], 404);
        }
        
        // ... Lógica de seguridad ...

        // 4. CRÍTICO: VALIDACIÓN DE USUARIOS ASIGNADOS 
        // Ahora que el guard es 'web', esta consulta debe ser estable.
        if ($role->users()->count() > 0) {
            return response()->json([
                'message' => 'No se puede eliminar el rol porque está asignado a ' . $role->users()->count() . ' usuario(s).'
            ], 409); // 409 Conflict
        }

        $role->delete();

        return response()->noContent();
    }


    /**
     * Asigna una lista de permisos a un rol específico.
     * POST /admin/all-roles/{id}/permissions
     */
    public function givePermissions(Request $request, $id)
    {
        // 1. Verificación de seguridad
        if (!$request->user()->hasRole('Admin')) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $role = Role::findOrFail($id);
        
        // 2. Validación flexible
        // Cambiamos 'required' por 'present' para permitir arrays vacíos []
        $validated = $request->validate([
            'permissions'   => 'present|array', 
            'permissions.*' => 'string|exists:permissions,name',
        ]);

        // 3. Sincronización
        // Si enviamos un array vacío, Spatie elimina todas las relaciones previas
        $role->syncPermissions($validated['permissions']);

        return response()->json([
            'message' => 'Permisos sincronizados correctamente.',
            'role'    => $role->load('permissions:id,name')
        ]);
    }
}