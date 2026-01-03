<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\PermissionController;

// Rutas públicas (por ahora, para probar)

// Necesitas la ruta GET /sanctum/csrf-cookie antes de cualquier login POST
Route::get('/sanctum/csrf-cookie', function () {
    return response('CSRF cookie set'); // El middleware ya hace el trabajo
});

// routes/api.php (Temporalmente)
Route::get('/check-env', function () {
    $frontend = env('FRONTEND_URL');
    $auth_url = config('auth.passwords.users.url');
    $api_url = env('APP_URL') . '/api/reset-password';

    return response()->json([
        'env_frontend_url' => $frontend,
        'config_auth_url' => $auth_url,
        'api_reset_password_url' => $api_url,
        'message' => 'El enlace del correo debe usar config_auth_url, no la ruta API.'
    ]);
});

// Ruta de Login/Logout
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']); // <-- RUTA DE REGISTRO AÑADIDA
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
// 🔑 RUTAS PARA RECUPERACIÓN DE CONTRASEÑA 🔑

// 1. Solicitar el enlace (POST al email)
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);

// 2. Restablecer la contraseña (POST con token y nueva contraseña)
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.reset');

// Rutas protegidas para el perfil del usuario
Route::group(['middleware' => ['auth:sanctum']], function () {
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    // Nueva ruta para la contraseña vinculada al AuthController
    Route::put('/profile/password', [AuthController::class, 'updatePassword']);
});


// Rutas protegidas para la administración de usuarios y roles

Route::group([
    'prefix' => 'admin',
    'middleware' => ['auth:sanctum']
], function () {
    // Obtener lista de usuarios y sus roles
    Route::get('/users', [UserController::class, 'index']);

    // Obtener lista de roles disponibles (para los selectores del front)
    Route::get('/roles', [UserController::class, 'getRoles']);

    // Asignar roles a un usuario específico
    Route::post('/users/{id}/roles', [UserController::class, 'assignRole']);

    // NUEVA RUTA: Eliminación
    Route::delete('/users/{user}', [UserController::class, 'destroyUser']);


    // RUTAS DE ROLES (CRUD)
    // ----------------------------------------------------

    // GET (Listar)
    Route::get('all-roles', [RoleController::class, 'index']);

    // POST (Crear)
    Route::post('all-roles', [RoleController::class, 'store']);

    // PUT/PATCH (Editar) - Usamos {role} como parámetro
    Route::put('all-roles/{role}', [RoleController::class, 'update']);

    // DELETE (Eliminar) - Usamos {role} como parámetro
    Route::delete('all-roles/{id}', [RoleController::class, 'destroy']);

    // Asignar permisos a un rol específico
    Route::post('all-roles/{id}/permissions', [RoleController::class, 'givePermissions']);

    // RUTAS DE PERMISOS (CRUD)
    // ----------------------------------------------------
    Route::get('permissions', [PermissionController::class, 'index']);
    Route::post('permissions', [PermissionController::class, 'store']);
    Route::delete('permissions/{id}', [PermissionController::class, 'destroy']);

});


