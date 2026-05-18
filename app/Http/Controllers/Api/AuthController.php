<?php

namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\User; // Asumo que tu modelo de usuario es App\Models\User
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Password;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;
use App\Mail\PasswordResetMail; // Usaremos un nuevo Mailable
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;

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

        // SOLUCIÓN CLAVE: Creamos un array asociativo con la estructura exacta que el frontend espera.
        $userResponseData = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            // Usamos getRoleNames()->toArray() para asegurarnos de que solo sean strings
            'roles' => $user->getRoleNames()->toArray(), 
            // CAMBIO: Forzamos asset() para evitar rutas relativas
            'profile_image_url' => $user->profile_image 
                ? asset('storage/' . $user->profile_image) 
                : "https://ui-avatars.com/api/?name=" . urlencode($user->name),
        ];

        return response()->json([
            'status' => true,
            'message' => 'Login exitoso',
            
            // Reemplazamos 'user' => $user (objeto completo) por el array estructurado
            'user' => $userResponseData, 
            
            'token' => $token,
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


    /**
     * 4. Maneja la solicitud de restablecimiento de contraseña.
     * Endpoint: POST /api/forgot-password
     */
    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        // 1. Verificar si el usuario existe
        $user = User::where('email', $request->email)->first();
        if (!$user) {
            // Devolvemos un mensaje genérico por seguridad (para evitar enumeración de usuarios)
            return response()->json(['message' => 'Se ha enviado un enlace a su correo si la dirección existe en nuestros registros.'], 200);
        }

        // 2. Crear el token de restablecimiento de contraseña
        $token = Str::random(64); // Generar un token único
        
        // Eliminar tokens antiguos para este usuario
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();

        // Insertar el nuevo token en la tabla
        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make($token), // El token debe estar hasheado en la base de datos
            'created_at' => now(),
        ]);

        // 3. Generar la URL completa del frontend (hardcodeada aquí por seguridad)
        $url = 'http://localhost:5173/reset-password?email=' . urlencode($user->email) . '&token=' . $token;

        // 4. Enviar el Mailable personalizado con la URL
        Mail::to($user->email)->send(new PasswordResetMail($url));

        return response()->json(['message' => 'Se ha enviado un enlace a su correo.'], 200);
    }

    /**
     * 5. Maneja el restablecimiento de la contraseña.
     * Endpoint: POST /api/reset-password
     */
    public function resetPassword(Request $request)
    {
        // 1. Validar los datos
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|confirmed|min:8',
        ]);

        // 2. Llamar al PasswordBroker de Laravel para resetear la contraseña
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60)); // Opcional, pero buena práctica

                $user->save();

                event(new PasswordReset($user)); // Notifica al sistema
            }
        );

        // 3. Manejar la respuesta
        if ($status === Password::PASSWORD_RESET) {
            return response()->json(['message' => __($status)], 200);
        }

        // 4. Si falla (ej. token inválido), devolver error
        throw ValidationException::withMessages([
            'email' => [__($status)],
        ]);
    }

        /**
     * Obtiene los datos del perfil del usuario autenticado.
     */
    public function profile(Request $request)
    {
        $user = $request->user();
        
        // Estructuramos igual que en el login
        $userArray = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->getRoleNames()->toArray(),
            'profile_image_url' => $user->profile_image 
                ? asset('storage/' . $user->profile_image) 
                : "https://ui-avatars.com/api/?name=" . urlencode($user->name),
        ];

        return response()->json([
            'status' => true,
            'user' => $userArray
        ], 200);
    }









    /**
     * Actualiza la información personal y la imagen de perfil (Especial Hostinger).
     */
    // public function updateProfile(Request $request)
    // {
    //     $user = $request->user();

    //     // 1. Validación
    //     $validatedData = $request->validate([
    //         'name' => 'required|string|max:255',
    //         'email' => [
    //             'required',
    //             'string',
    //             'email',
    //             'max:255',
    //             \Illuminate\Validation\Rule::unique('users')->ignore($user->id),
    //         ],
    //         'profile_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048', 
    //     ]);

    //     // 2. Gestión de la Imagen con Disco Personalizado
    //     if ($request->hasFile('profile_image')) {
    //         // Eliminar la imagen anterior del disco 'custom' si existe
    //         if ($user->profile_image) {
    //             \Illuminate\Support\Facades\Storage::disk('custom')->delete($user->profile_image);
    //         }

    //         // Guardar la nueva imagen directamente en public_html/avatars
    //         // El método store() devuelve la ruta relativa dentro del disco
    //         $path = $request->file('profile_image')->store('avatars', 'custom');
    //         $validatedData['profile_image'] = $path;
    //     }

    //     // 3. Actualización de la base de datos
    //    $user->update($validatedData);

    //     // 💡 IMPORTANTE: Obtenemos los nombres de los roles explícitamente
    //     $userArray = $user->toArray();
    //     $userArray['roles'] = $user->getRoleNames(); // Esto devuelve ['Admin', 'User']

    //     return response()->json([
    //         'status' => true,
    //         'message' => 'Perfil actualizado correctamente.',
    //         'user' => $userArray // Enviamos el array con los roles simplificados
    //     ], 200);
    // }

    /**
     * Update Profile - Estándar Laravel.
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required', 'string', 'email', 'max:255',
                \Illuminate\Validation\Rule::unique('users')->ignore($user->id),
            ],
            'profile_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048', 
        ]);

        if ($request->hasFile('profile_image')) {
            if ($user->profile_image) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($user->profile_image);
            }
            $path = $request->file('profile_image')->store('avatars', 'public');
            $validatedData['profile_image'] = $path;
        }

        $user->update($validatedData);

        // 🔥 CAMBIO CRÍTICO: Usamos asset() en lugar de Storage::url()
        $userArray = $user->toArray();
        $userArray['roles'] = $user->getRoleNames();
        $userArray['profile_image_url'] = $user->profile_image 
            ? asset('storage/' . $user->profile_image) 
            : "https://ui-avatars.com/api/?name=" . urlencode($user->name);

        return response()->json([
            'status' => true,
            'message' => 'Perfil actualizado correctamente.',
            'user' => $userArray
        ], 200);
    }











    public function updatePassword(Request $request)
    {
        // 1. Validación
        $request->validate([
            'current_password' => ['required', 'current_password'], // Valida contra la clave real del user
            'password' => [
                'required', 
                'confirmed', 
                \Illuminate\Validation\Rules\Password::min(8) // Mínimo 8 caracteres
            ],
        ], [
            // Mensajes personalizados opcionales
            'current_password' => 'La contraseña actual no es correcta.',
            'password.confirmed' => 'Las nuevas contraseñas no coinciden.',
        ]);

        // 2. Actualización
        $user = $request->user();
        $user->password = Hash::make($request->password);
        $user->save();

        // 3. Respuesta
        return response()->json([
            'status' => true,
            'message' => 'Contraseña actualizada correctamente.'
        ]);
    }

}
