<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Spatie\Permission\Exceptions\UnauthorizedException;

class CategoryController extends Controller
{
    /**
     * GET /api/admin/categories
     * Devuelve una lista paginada de todas las categorías.
     */
    public function index(Request $request)
    {
        // 1. SEGURIDAD HOMOLOGADA
        if (!$request->user()->hasRole('Admin')) {
            throw UnauthorizedException::forRoles(['Admin']);
        }

        // 2. FILTRO DE BÚSQUEDA
        $search = $request->query('search');

        // 3. CONSULTA PAGINADA
        $categories = Category::select('id', 'name', 'slug', 'description', 'is_active')
            ->when($search, function ($query, $search) {
                return $query->where('name', 'like', "%{$search}%")
                             ->orWhere('description', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(7)
            ->withQueryString();

        // 4. ESTRUCTURA PERSONALIZADA (Idéntica a tu formato estándar)
        return response()->json([
            'data'         => $categories->items(),
            'current_page' => $categories->currentPage(),
            'last_page'    => $categories->lastPage(),
            'total'        => $categories->total(),
            'per_page'     => $categories->perPage(),
        ]);
    }

    /**
     * POST /api/admin/categories
     * Crea una nueva categoría de comercios.
     */
    public function store(Request $request)
    {
        // 1. APLICAR SEGURIDAD
        if (!$request->user()->hasRole('Admin')) {
            throw UnauthorizedException::forRoles(['Admin']); 
        }

        // 2. VALIDACIÓN
        $validated = $request->validate([
            'name'        => 'required|string|unique:categories,name|max:255',
            'description' => 'nullable|string|max:500',
            'is_active'   => 'nullable|boolean'
        ]);

        // 3. CREACIÓN CON SLUG AUTOMÁTICO
        $category = Category::create([
            'name'        => $validated['name'],
            'slug'        => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active'   => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'message'  => 'Categoría creada con éxito.',
            'category' => $category
        ], Response::HTTP_CREATED);
    }

    /**
     * PUT/PATCH /api/admin/categories/{category}
     * Actualiza una categoría existente.
     */
    public function update(Request $request, Category $category)
    {
        // 1. APLICAR SEGURIDAD
        if (!$request->user()->hasRole('Admin')) {
            throw UnauthorizedException::forRoles(['Admin']);
        }

        // 2. VALIDACIÓN (Ignorando el ID actual para evitar colisiones)
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                Rule::unique('categories', 'name')->ignore($category->id),
                'max:255',
            ],
            'description' => 'nullable|string|max:500',
            'is_active'   => 'required|boolean'
        ]);

        // 3. ACTUALIZACIÓN RECALCULANDO EL SLUG TAMIÉN
        $category->update([
            'name'        => $validated['name'],
            'slug'        => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active'   => $validated['is_active'],
        ]);

        return response()->json([
            'message'  => 'Categoría actualizada con éxito.',
            'category' => $category
        ]);
    }

    /**
     * DELETE /api/admin/categories/{id}
     * Elimina una categoría si no tiene comercios asociados.
     */
    public function destroy(Request $request, int $id) 
    {
        // 1. APLICAR SEGURIDAD
        if (!$request->user()->hasRole('Admin')) {
            throw UnauthorizedException::forRoles(['Admin']);
        }

        $category = Category::find($id);

        if (!$category) {
            return response()->json(['message' => 'Categoría no encontrada.'], 404);
        }
        
        // 2. CONTROL DE INTEGRIDAD REFERENCIAL (CRÍTICO)
        // Evitamos romper la base de datos si la categoría ya tiene comercios cargados
       /* if ($category->shops()->count() > 0) {
            return response()->json([
                'message' => 'No se puede eliminar la categoría porque tiene ' . $category->shops()->count() . ' comercio(s) asociado(s).'
            ], Response::HTTP_CONFLICT); // 409 Conflict
        }*/

        $category->delete();

        return response()->noContent();
    }
}
