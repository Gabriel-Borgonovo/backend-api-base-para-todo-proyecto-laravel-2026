<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\UserRoleController;
use App\Http\Controllers\AuthController;

// Rutas públicas (por ahora, para probar)
// En el futuro, estas deberían ir dentro de un grupo con middleware 'auth:sanctum'
// Necesitas la ruta GET /sanctum/csrf-cookie antes de cualquier login POST
Route::get('/sanctum/csrf-cookie', function () {
    return response('CSRF cookie set'); // El middleware ya hace el trabajo
});

// Ruta de Login/Logout
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']); // <-- RUTA DE REGISTRO AÑADIDA
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

Route::group(['prefix' => 'admin', 'middleware' => 'auth:sanctum'], function () {
     // Obtener lista de usuarios y sus roles
    Route::get('/users', [UserRoleController::class, 'index']);
    
    // Obtener lista de roles disponibles (para los selectores del front)
    Route::get('/roles', [UserRoleController::class, 'getRoles']);
    
    // Asignar roles a un usuario específico
    Route::post('/users/{id}/roles', [UserRoleController::class, 'assignRole']);
});


// Route::prefix('admin')->group(function () {
//     // Obtener lista de usuarios y sus roles
//     Route::get('/users', [UserRoleController::class, 'index']);
    
//     // Obtener lista de roles disponibles (para los selectores del front)
//     Route::get('/roles', [UserRoleController::class, 'getRoles']);
    
//     // Asignar roles a un usuario específico
//     Route::post('/users/{id}/roles', [UserRoleController::class, 'assignRole']);
// });