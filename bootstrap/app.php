<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        // 💡 1. Manejar la falta de ROL/Permiso (403 Forbidden) - Spatie
        $exceptions->render(function (UnauthorizedException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => false,
                    'message' => 'Acceso denegado. No tienes el rol de administrador necesario para esta acción.',
                ], 403);
            }
        });

        // 💡 2. Manejar la falta de AUTENTICACIÓN (401 Unauthorized) - Sanctum
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => false,
                    'message' => 'No autenticado. Por favor, inicia sesión para acceder a este recurso.',
                ], 401); // 401 Unauthorized
            }
        });

        // 🚀 3. NUEVO: Manejar CUALQUIER otra EXCEPCIÓN (incluyendo el 500) como JSON para API
        $exceptions->render(function (\Throwable $e, Request $request) {
            if ($request->is('api/*')) {
                // Determina el código de estado HTTP. Por defecto 500 para un error no capturado.
                $statusCode = ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) 
                ? $e->getStatusCode() 
                : 500;

                // Si estamos en modo debug, mostramos el mensaje de la excepción para facilitar la depuración.
                $message = config('app.debug') ? $e->getMessage() : 'Error interno del servidor.';

                // Caso especial para 404s no encontrados
                if ($e instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
                    $statusCode = 404;
                    $message = 'El recurso solicitado no fue encontrado.';
                }

                // Asegura que el código de estado sea válido, como un 500 si la excepción no lo tiene.
                if ($statusCode < 100 || $statusCode >= 600) {
                    $statusCode = 500;
                }

                return response()->json([
                    'status' => false,
                    'message' => $message,
                    // Información adicional para la depuración en desarrollo
                    'exception_type' => config('app.debug') ? get_class($e) : null,
                ], $statusCode);
            }
        });

    })->create();
