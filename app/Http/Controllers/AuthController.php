<?php

namespace App\Http\Controllers;
use App\Models\User; // Asumo que tu modelo de usuario es App\Models\User
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;


class AuthController extends Controller
{
    /**
     * 1. Maneja el intento de login y genera el token de Sanctum.
     * Endpoint: POST /api/login
     */
   public function login(Request $request)
    {
        try {
            // Validamos que se envíen email y password
            $credentials = $request->validate([
                'email' => ['required', 'email'],
                'password' => ['required'],
            ]);
        } catch (ValidationException $e) {
            // Devolvemos errores de validación (código 422)
            return response()->json(['errors' => $e->errors()], 422);
        }

        // Intentamos autenticar al usuario
        if (!Auth::attempt($credentials)) {
            // Si las credenciales no son válidas
            return response()->json(['message' => 'Credenciales inválidas'], 401);
        }

        // Recuperamos el objeto User. Aquí $request->user() funciona correctamente.
        $user = $request->user(); 
        
        // Generamos el token. 'auth-token' es el nombre del token.
        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Login exitoso',
            'user' => $user, // Devolvemos el objeto del usuario
            'token' => $token, // Devolvemos el token en texto plano
        ], 200);
    }


    /**
     * 2. Maneja el registro de un nuevo usuario.
     * Endpoint: POST /api/register
     */
    public function register(Request $request)
    {
        try {
            // Validamos los campos necesarios
            $validatedData = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|unique:users,email|max:255',
                'password' => 'required|string|min:8|confirmed', // 'confirmed' busca el campo password_confirmation
            ]);
        } catch (ValidationException $e) {
            // Devolvemos errores de validación (código 422)
            return response()->json(['errors' => $e->errors()], 422);
        }

        // Crear el nuevo usuario
        $user = User::create([
            'name' => $validatedData['name'],
            'email' => $validatedData['email'],
            'password' => Hash::make($validatedData['password']),
        ]);

        // Opcional: Asignar un rol por defecto si usas Spatie (ej: 'user')
        // $user->assignRole('user'); 
        
        // Generamos el token e iniciamos la sesión
        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Registro exitoso. Sesión iniciada.',
            'user' => $user,
            'token' => $token, // Devolvemos el token
        ], 201); // 201 Created
    }

    /**
     * 3. Maneja el cierre de sesión (revoca el token actual).
     * Endpoint: POST /api/logout (requiere middleware auth:sanctum)
     */
    public function logout(Request $request)
    {
        // Revoca el token de autenticación actual
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => true,
            'message' => 'Sesión cerrada correctamente.'
        ], 200);
    }
}
