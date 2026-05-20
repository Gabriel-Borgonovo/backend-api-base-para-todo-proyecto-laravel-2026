<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\CategoryController; // <-- NUEVO CONTROLADOR DE CATEGORÍAS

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

// Rutas protegidas para la administración de usuarios y roles
Route::group([
    'prefix' => 'admin',
    'middleware' => ['auth:sanctum']
], function () {

    // --- SECCIÓN USUARIOS ---
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::delete('/users/{user}', [UserController::class, 'destroyUser']);
    
    // Movida para que coincida con tu frontend: /api/admin/users/roles
    Route::get('/users/roles', [UserController::class, 'getRoles']); 
    
    // Asignar roles
    Route::post('/users/{id}/roles', [UserController::class, 'assignRole']);


    // --- SECCIÓN ROLES (CRUD) ---
    // Nota: Mantienes 'all-roles' para no chocar con el prefijo anterior
    Route::get('all-roles', [RoleController::class, 'index']);
    Route::get('all-roles/list-all', [RoleController::class, 'listAll']); // Sugerido: añadir listAll aquí también
    Route::post('all-roles', [RoleController::class, 'store']);
    Route::put('all-roles/{role}', [RoleController::class, 'update']);
    Route::delete('all-roles/{id}', [RoleController::class, 'destroy']);
    Route::post('all-roles/{id}/permissions', [RoleController::class, 'givePermissions']);

    // --- SECCIÓN PERMISOS ---
    Route::get('permissions', [PermissionController::class, 'index']);
    Route::get('permissions/list-all', [PermissionController::class, 'listAll']);
    Route::post('permissions', [PermissionController::class, 'store']);
    Route::put('permissions/{id}', [PermissionController::class, 'update']);
    Route::delete('permissions/{id}', [PermissionController::class, 'destroy']);

    // ---NUEVA SECCIÓN: CATEGORÍAS DE COMERCIOS ---
    // URLs resultantes: /api/admin/categories...
    Route::get('categories', [CategoryController::class, 'index']);
    Route::post('categories', [CategoryController::class, 'store']);
    Route::put('categories/{category}', [CategoryController::class, 'update']); // Usa Route Model Binding para mayor claridad  
    Route::delete('categories/{id}', [CategoryController::class, 'destroy']);    
});


