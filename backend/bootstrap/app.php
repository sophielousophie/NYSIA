<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureEmailIsVerified;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(null);
        $middleware->alias([
            'account.active' => EnsureAccountIsActive::class,
            'account.verified' => EnsureEmailIsVerified::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['token', 'current_password']);
        $exceptions->shouldRenderJsonWhen(fn (Request $request): bool => true);
        $exceptions->render(function (Throwable $exception, Request $request): JsonResponse {
            if ($exception instanceof ValidationException) {
                return response()->json([
                    'message' => 'Les données transmises sont invalides.',
                    'code' => 'validation_failed',
                    'errors' => $exception->errors(),
                ], 422);
            }

            $status = $exception instanceof AuthenticationException ? 401
                : ($exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500);
            $code = match ($status) {
                401 => 'unauthenticated',
                403 => in_array($exception->getMessage(), ['email_not_verified', 'account_disabled'], true)
                    ? $exception->getMessage() : 'forbidden',
                404 => 'not_found',
                405 => 'method_not_allowed',
                413 => 'payload_too_large',
                429 => 'rate_limited',
                default => 'server_error',
            };
            $message = match ($code) {
                'unauthenticated' => 'Authentification requise ou identifiants incorrects.',
                'email_not_verified' => 'Vérifie ton adresse email pour accéder à tes documents.',
                'account_disabled' => 'Ce compte est désactivé.',
                'forbidden' => 'Accès refusé.',
                'not_found' => 'Ressource introuvable.',
                'method_not_allowed' => 'Cette méthode n’est pas autorisée.',
                'payload_too_large' => 'Le fichier transmis est trop volumineux.',
                'rate_limited' => 'Trop de tentatives. Réessaie dans quelques instants.',
                default => 'Une erreur est survenue. Réessaie plus tard.',
            };

            return response()->json(['message' => $message, 'code' => $code], $status,
                $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : []);
        });
    })->create();
