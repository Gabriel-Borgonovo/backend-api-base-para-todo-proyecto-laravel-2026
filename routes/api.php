<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\UserRoleController;

// Rutas públicas (por ahora, para probar)
// En el futuro, estas deberían ir dentro de un grupo con middleware 'auth:sanctum'

Route::prefix('admin')->group(function () {
    // Obtener lista de usuarios y sus roles
    Route::get('/users', [UserRoleController::class, 'index']);
    
    // Obtener lista de roles disponibles (para los selectores del front)
    Route::get('/roles', [UserRoleController::class, 'getRoles']);
    
    // Asignar roles a un usuario específico
    Route::post('/users/{id}/roles', [UserRoleController::class, 'assignRole']);
});